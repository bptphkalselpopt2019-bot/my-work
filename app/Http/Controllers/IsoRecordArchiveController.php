<?php

namespace App\Http\Controllers;

use App\Models\IsoPersonnel;
use App\Models\IsoRecordArchive;
use App\Models\IsoTestRecord;
use App\Models\IsoTestRequest;
use App\Support\AuditLogger;
use App\Support\IsoAuthorization;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class IsoRecordArchiveController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['lengkap', 'belum_lengkap'])],
        ]);

        $rows = IsoTestRequest::query()
            ->with([
                'samples.testRecords:id,iso_sample_id,iso_test_method_id',
                'samples.testRecords.sample:id,sample_code',
                'samples.testRecords.method:id,code,name',
                'samples.testRecords.archives:id,iso_test_record_id,record_type,version',
                'archives.uploader:id,name',
            ])
            ->where(function ($query) {
                $query->whereHas('samples.testRecords')
                    ->orWhereHas('archives')
                    ->orWhereNotNull('lhu_number');
            })
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('request_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('lhu_number', 'like', "%{$search}%");
                });
            })
            ->latest('received_on')
            ->latest('id')
            ->get()
            ->map(function (IsoTestRequest $item) {
                $records = $item->samples->flatMap(fn ($sample) => $sample->testRecords);
                $uploadedRecords = $records->filter(fn (IsoTestRecord $record) => $record->archives
                    ->contains('record_type', IsoRecordArchive::TYPE_WORKSHEET));

                $lhu = $item->archives->firstWhere('record_type', IsoRecordArchive::TYPE_LHU);
                $receipt = $item->archives->firstWhere('record_type', IsoRecordArchive::TYPE_RECEIPT);
                $hasLhu = $lhu !== null || (bool) $item->lhu_file_path;

                return [
                    'id' => $item->id,
                    'request_number' => $item->request_number,
                    'customer_name' => $item->customer_name,
                    'status' => $item->status,
                    'status_label' => $item->status_label,
                    'lhu_number' => $item->lhu_number,
                    'total_records' => $records->count(),
                    'uploaded_records' => $uploadedRecords->count(),
                    'missing_records' => $records->reject(fn (IsoTestRecord $record) => $record->archives
                        ->contains('record_type', IsoRecordArchive::TYPE_WORKSHEET))
                        ->map(fn (IsoTestRecord $record) => $record->sample->sample_code.' · '.$record->method->name)
                        ->values()
                        ->all(),
                    'has_lhu' => $hasLhu,
                    'lhu_version' => $lhu?->version ?? ($hasLhu ? 1 : null),
                    'has_receipt' => $receipt !== null,
                    'receipt_version' => $receipt?->version,
                    'is_complete' => $records->isNotEmpty()
                        && $uploadedRecords->count() === $records->count()
                        && $hasLhu
                        && $receipt !== null,
                    'latest_upload_at' => $item->archives->max('created_at')?->toIso8601String(),
                    'show_url' => route('iso-17025.test-requests.show', $item),
                ];
            });

        $filtered = $rows->filter(function (array $row) use ($filters) {
            $status = $filters['status'] ?? null;

            if ($status === 'lengkap') {
                return $row['is_complete'];
            }

            if ($status === 'belum_lengkap') {
                return ! $row['is_complete'];
            }

            return true;
        })->values();

        $perPage = 12;
        $currentPage = max(1, (int) $request->input('page', 1));
        $requests = new LengthAwarePaginator(
            $filtered->forPage($currentPage, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return Inertia::render('iso-17025/record-archives/index', [
            'requests' => $requests,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'types' => IsoRecordArchive::TYPES,
            'actorPosition' => $this->actorPosition($request),
            'stats' => [
                'total' => $rows->count(),
                'complete' => $rows->filter(fn (array $row) => $row['is_complete'])->count(),
                'missing_worksheet' => $rows->filter(fn (array $row) => $row['uploaded_records'] < $row['total_records'])->count(),
                'missing_lhu' => $rows->filter(fn (array $row) => ! $row['has_lhu'])->count(),
                'missing_receipt' => $rows->filter(fn (array $row) => ! $row['has_receipt'])->count(),
            ],
        ]);
    }

    public function storeWorksheet(Request $request, IsoTestRecord $isoTestRecord)
    {
        $isoTestRecord->load('sample.testRequest:id,request_number,status');
        $testRequest = $isoTestRecord->sample->testRequest;

        abort_unless($testRequest instanceof IsoTestRequest, 404);

        abort_unless(
            IsoAuthorization::canUploadArchive(
                $request->user(),
                $testRequest,
                $isoTestRecord,
                IsoRecordArchive::TYPE_WORKSHEET,
            ),
            403,
            'Anda tidak memiliki hak akses untuk mengarsipkan berkas pada permohonan ini.',
        );

        $data = $this->validateUpload($request);

        $archive = $this->archiveFile(
            $request,
            $testRequest,
            IsoRecordArchive::TYPE_WORKSHEET,
            $isoTestRecord->id,
            $data,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Lembar kerja analis berhasil diarsipkan sebagai versi '.$archive->version.'.']);

        return back();
    }

    public function storeDocument(Request $request, IsoTestRequest $isoTestRequest, string $recordType)
    {
        abort_unless(in_array($recordType, [
            IsoRecordArchive::TYPE_LHU,
            IsoRecordArchive::TYPE_RECEIPT,
            IsoRecordArchive::TYPE_SIGNED_FORM,
            IsoRecordArchive::TYPE_HANDOVER_PROOF,
        ], true), 404);

        $allowedStatuses = $recordType === IsoRecordArchive::TYPE_SIGNED_FORM
            ? [
                IsoTestRequest::STATUS_DRAFT,
                IsoTestRequest::STATUS_AWAITING_SIGNATURE,
                IsoTestRequest::STATUS_PENDING_REVIEW,
                IsoTestRequest::STATUS_NEEDS_REQUEST_REVISION,
            ]
            : ($recordType === IsoRecordArchive::TYPE_HANDOVER_PROOF
                ? [IsoTestRequest::STATUS_HANDED_OVER, IsoTestRequest::STATUS_COMPLETED]
                : [
                    IsoTestRequest::STATUS_LHU_PENDING_APPROVAL,
                    IsoTestRequest::STATUS_LHU_ISSUED,
                    IsoTestRequest::STATUS_HANDED_OVER,
                    IsoTestRequest::STATUS_COMPLETED,
                ]);

        abort_unless(in_array($isoTestRequest->status, $allowedStatuses, true), 404);

        abort_unless(
            IsoAuthorization::canUploadArchive(
                $request->user(),
                $isoTestRequest,
                null,
                $recordType,
            ),
            403,
            'Anda tidak memiliki hak akses untuk mengarsipkan berkas pada permohonan ini.',
        );

        $data = $this->validateUpload($request);

        $archive = $this->archiveFile($request, $isoTestRequest, $recordType, null, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => IsoRecordArchive::TYPES[$recordType].' berhasil diarsipkan sebagai versi '.$archive->version.'.']);

        return back();
    }

    public function download(Request $request, IsoRecordArchive $isoRecordArchive)
    {
        $this->authorizeArchiveAccess($request, $isoRecordArchive);

        return Storage::disk('local')->download(
            $isoRecordArchive->file_path,
            $isoRecordArchive->original_name ?: basename($isoRecordArchive->file_path),
        );
    }

    /**
     * Menampilkan berkas arsip secara inline (iframe/tab baru) untuk keperluan
     * penelaahan, tanpa mengunduhnya. Diperlukan verifikator untuk meninjau
     * lembar kerja analis sebelum memutuskan hasil.
     */
    public function preview(Request $request, IsoRecordArchive $isoRecordArchive)
    {
        $this->authorizeArchiveAccess($request, $isoRecordArchive);

        return Storage::disk('local')->response(
            $isoRecordArchive->file_path,
            $isoRecordArchive->original_name ?: basename($isoRecordArchive->file_path),
            ['Content-Disposition' => 'inline'],
        );
    }

    private function authorizeArchiveAccess(Request $request, IsoRecordArchive $isoRecordArchive): void
    {
        abort_unless(
            IsoAuthorization::canAccessArchive($request->user(), $isoRecordArchive),
            403,
            'Anda tidak memiliki hak akses untuk berkas arsip ini.',
        );

        abort_unless(Storage::disk('local')->exists($isoRecordArchive->file_path), 404);
    }

    private function validateUpload(Request $request): array
    {
        return $request->validate([
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'pdf_file.required' => 'Berkas PDF wajib diunggah.',
            'pdf_file.file' => 'Berkas harus berupa file.',
            'pdf_file.mimes' => 'Berkas harus berformat PDF.',
            'pdf_file.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);
    }

    private function archiveFile(
        Request $request,
        IsoTestRequest $testRequest,
        string $recordType,
        ?int $recordId,
        array $data,
    ): IsoRecordArchive {
        $query = IsoRecordArchive::query()
            ->where('iso_test_request_id', $testRequest->id)
            ->where('record_type', $recordType)
            ->when($recordId, fn ($query) => $query->where('iso_test_record_id', $recordId))
            ->when(! $recordId, fn ($query) => $query->whereNull('iso_test_record_id'));

        $version = (int) $query->max('version') + 1;
        $file = $request->file('pdf_file');
        $path = $file->store('iso-17025/arsip', 'local');

        return DB::transaction(function () use ($request, $testRequest, $recordType, $recordId, $data, $path, $file, $version) {
            $archive = IsoRecordArchive::create([
                'iso_test_request_id' => $testRequest->id,
                'iso_test_record_id' => $recordId,
                'record_type' => $recordType,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'sha256' => hash_file('sha256', $file->getRealPath()),
                'version' => $version,
                'notes' => $data['notes'] ?? null,
                'uploaded_by' => $request->user()->id,
            ]);

            $testRequest->events()->create([
                'stage' => 'arsip',
                'action' => 'Berkas PDF diarsipkan',
                'description' => IsoRecordArchive::TYPES[$recordType].' versi '.$version.' diarsipkan.',
                'user_id' => $request->user()->id,
            ]);

            AuditLogger::log(
                'iso_record_archive.uploaded',
                'Mengarsipkan '.IsoRecordArchive::TYPES[$recordType].' '.$testRequest->request_number.' versi '.$version,
                $archive,
            );

            return $archive;
        });
    }

    private function actorPosition(Request $request): string
    {
        return $request->user()->isAdmin()
            ? 'admin'
            : (string) IsoPersonnel::query()
                ->where('user_id', $request->user()->id)
                ->value('position');
    }
}

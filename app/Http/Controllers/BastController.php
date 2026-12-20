<?php

namespace App\Http\Controllers;

use App\Models\BastDocument;
use App\Models\BastHistory;
use App\Models\BastUpload;
use App\Models\PesticideRequest;
use App\Support\AuditLogger;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class BastController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $auth = app(\App\Support\Authorization\AuthorizationService::class);
        $canViewAll = $auth->can($user, 'requests.pesticide_request.view_all');
        $canViewScope = $auth->can($user, 'requests.pesticide_request.view_scope');
        $filters = $request->only(['search', 'status']);

        $base = BastDocument::query()
            ->whereHas('request', fn ($query) => $query->visibleTo($user, $canViewAll, $canViewScope));

        $documents = (clone $base)
            ->with('request.user', 'distribution', 'latestUpload')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhereHas('request', fn ($q) => $q->where('number', 'like', "%{$search}%"))
                        ->orWhereHas('request.user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('date')->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('bridage/bast/index', [
            'documents' => $documents,
            'filters' => $filters,
            'statuses' => BastDocument::STATUSES,
            'stats' => [
                'total' => (clone $base)->count(),
                'pending_upload' => (clone $base)->where('status', BastDocument::STATUS_PENDING_UPLOAD)->count(),
                'pending_verify' => (clone $base)->where('status', BastDocument::STATUS_UPLOADED)->count(),
                'verified' => (clone $base)->whereIn('status', [BastDocument::STATUS_VERIFIED, BastDocument::STATUS_COMPLETED])->count(),
            ],
        ]);
    }

    public function show(Request $request, BastDocument $bast): Response
    {
        $this->authorize('view', $bast);

        $bast->load([
            'request.user', 'request.commodity', 'request.optTarget',
            'distribution.details.pesticide', 'distribution.details.batch', 'distribution.creator',
            'uploads.uploader', 'histories.user', 'verifier',
        ]);

        return Inertia::render('bridage/bast/show', [
            'bast' => $bast,
            'canUpload' => $request->user()->can('upload', $bast),
            'canVerify' => $request->user()->can('verify', $bast),
        ]);
    }

    public function print(BastDocument $bast)
    {
        $this->authorize('view', $bast);

        $bast->load([
            'request.user', 'request.commodity', 'request.optTarget',
            'distribution.details.pesticide', 'distribution.details.batch',
        ]);

        return response()->view('print.bast', [
            'bast' => $bast,
            'items' => $bast->distribution->details,
            'requestModel' => $bast->request,
        ]);
    }

    public function upload(Request $request, BastDocument $bast)
    {
        $this->authorize('upload', $bast);

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $bast) {
            $bast = BastDocument::query()->lockForUpdate()->findOrFail($bast->id);
            abort_unless(
                in_array($bast->status, [
                    BastDocument::STATUS_PENDING_UPLOAD,
                    BastDocument::STATUS_REVISION,
                ], true),
                409,
                'Dokumen BAST tidak dapat diunggah pada status saat ini.',
            );

            $file = $request->file('file');
            $path = $file->store('bast', 'local');

            BastUpload::create([
                'bast_document_id' => $bast->id,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'uploaded_by' => $request->user()->id,
                'status' => 'menunggu_verifikasi',
                'admin_notes' => null,
            ]);

            $bast->update([
                'status' => BastDocument::STATUS_UPLOADED,
                'admin_notes' => null,
            ]);

            BastHistory::create([
                'bast_document_id' => $bast->id,
                'status' => BastDocument::STATUS_UPLOADED,
                'notes' => $request->input('notes') ?: 'Petugas mengunggah dokumen BAST bertanda tangan.',
                'user_id' => $request->user()->id,
            ]);

            Notify::admins(
                'BAST menunggu verifikasi',
                'BAST '.$bast->number.' telah diunggah oleh '.$request->user()->name.'.',
                'info',
                '/bast/'.$bast->id,
            );
        });

        AuditLogger::log('bast.uploaded', 'Mengunggah dokumen BAST '.$bast->number, $bast);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dokumen BAST berhasil diunggah dan menunggu verifikasi admin.']);

        return back();
    }

    public function verify(Request $request, BastDocument $bast)
    {
        $this->authorize('verify', $bast);
        $request->validate(['admin_notes' => ['nullable', 'string', 'max:2000']]);

        DB::transaction(function () use ($request, $bast) {
            $bast = BastDocument::query()->lockForUpdate()->findOrFail($bast->id);
            abort_unless(
                $bast->status === BastDocument::STATUS_UPLOADED,
                409,
                'BAST hanya dapat diverifikasi setelah dokumen bertanda tangan diunggah.',
            );
            $pesticideRequest = PesticideRequest::query()
                ->lockForUpdate()
                ->findOrFail($bast->pesticide_request_id);
            abort_unless(
                $pesticideRequest->status === PesticideRequest::STATUS_PROCESSING,
                409,
                'Permohonan tidak lagi berada pada tahap penyerahan.',
            );

            $bast->update([
                'status' => BastDocument::STATUS_VERIFIED,
                'verified_at' => now(),
                'verified_by' => $request->user()->id,
                'admin_notes' => $request->input('admin_notes'),
            ]);

            $bast->uploads()->where('status', 'menunggu_verifikasi')->latest('id')->first()?->update([
                'status' => 'terverifikasi',
                'admin_notes' => $request->input('admin_notes'),
            ]);

            $pesticideRequest->update(['status' => PesticideRequest::STATUS_COMPLETED]);

            BastHistory::create([
                'bast_document_id' => $bast->id,
                'status' => BastDocument::STATUS_VERIFIED,
                'notes' => $request->input('admin_notes') ?: 'Dokumen BAST diverifikasi oleh admin.',
                'user_id' => $request->user()->id,
            ]);

            Notify::send(
                $pesticideRequest->user_id,
                'BAST terverifikasi',
                'BAST '.$bast->number.' telah diverifikasi. Bantuan pestisida dinyatakan selesai.',
                'success',
                '/riwayat-bantuan/'.$bast->id,
            );
        });

        AuditLogger::log('bast.verified', 'Memverifikasi BAST '.$bast->number, $bast);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'BAST berhasil diverifikasi dan permohonan dinyatakan selesai.']);

        return back();
    }

    public function revision(Request $request, BastDocument $bast)
    {
        $this->authorize('verify', $bast);
        $data = $request->validate([
            'admin_notes' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $bast, $data) {
            $bast = BastDocument::query()->lockForUpdate()->findOrFail($bast->id);
            abort_unless(
                $bast->status === BastDocument::STATUS_UPLOADED,
                409,
                'Perbaikan BAST hanya dapat diminta setelah dokumen bertanda tangan diunggah.',
            );

            $bast->update([
                'status' => BastDocument::STATUS_REVISION,
                'admin_notes' => $data['admin_notes'],
            ]);

            $bast->uploads()->latest('id')->first()?->update([
                'status' => 'perlu_perbaikan',
                'admin_notes' => $data['admin_notes'],
            ]);

            BastHistory::create([
                'bast_document_id' => $bast->id,
                'status' => BastDocument::STATUS_REVISION,
                'notes' => $data['admin_notes'],
                'user_id' => $request->user()->id,
            ]);

            Notify::send(
                $bast->request->user_id,
                'BAST perlu perbaikan',
                'Dokumen BAST '.$bast->number.' memerlukan perbaikan: '.$data['admin_notes'],
                'warning',
                '/bast/'.$bast->id,
            );
        });

        AuditLogger::log('bast.revision', 'Meminta perbaikan BAST '.$bast->number, $bast);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permintaan perbaikan BAST dikirim ke petugas.']);

        return back();
    }

    public function download(Request $request, BastDocument $bast, BastUpload $upload)
    {
        $this->authorize('view', $bast);
        abort_unless($upload->bast_document_id === $bast->id, 404);
        abort_unless(Storage::disk('local')->exists($upload->file_path), 404);

        return Storage::disk('local')->download($upload->file_path, $upload->original_name);
    }
}

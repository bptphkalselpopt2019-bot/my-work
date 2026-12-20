<?php

namespace App\Http\Controllers;

use App\Models\IsoEquipment;
use App\Models\IsoPersonnel;
use App\Models\IsoRecordArchive;
use App\Models\IsoTestRecord;
use App\Models\IsoTestRequest;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class IsoTestRecordController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(array_keys(IsoTestRecord::STATUSES))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $records = IsoTestRecord::query()
            ->with([
                'sample:id,iso_test_request_id,sample_code,sample_name',
                'sample.testRequest:id,request_number,customer_name,status',
                'method:id,code,name,revision',
                'analyst:id,name',
            ])
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->whereHas('sample', fn (Builder $sample) => $sample
                        ->where('sample_code', 'like', "%{$search}%")
                        ->orWhere('sample_name', 'like', "%{$search}%"))
                        ->orWhereHas('method', fn (Builder $method) => $method
                            ->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%"))
                        ->orWhereHas('sample.testRequest', fn (Builder $testRequest) => $testRequest
                            ->where('request_number', 'like', "%{$search}%")
                            ->orWhere('customer_name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('tested_on', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('tested_on', '<=', $to))
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (IsoTestRecord $record) => [
                'id' => $record->id,
                'sample_code' => $record->sample->sample_code,
                'sample_name' => $record->sample->sample_name,
                'request_number' => $record->sample->testRequest->request_number,
                'customer_name' => $record->sample->testRequest->customer_name,
                'method_code' => $record->method->code,
                'method_name' => $record->method->name,
                'analyst_name' => $record->analyst?->name,
                'tested_on' => $record->tested_on?->format('Y-m-d'),
                'status' => $record->status,
                'status_label' => IsoTestRecord::STATUSES[$record->status] ?? $record->status,
            ]);

        return Inertia::render('iso-17025/test-records/index', [
            'records' => $records,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            'statuses' => IsoTestRecord::STATUSES,
            'canVerify' => $request->user()->isAdmin() || $this->hasPosition($request, 'koordinator_teknis'),
            'verificationUrl' => route('iso-17025.test-records.verification'),
        ]);
    }

    /**
     * Antrean khusus verifikasi teknis. Analis mencatat hasil di Rekaman
     * Pengujian; Koordinator Teknis memeriksa dan menyetujui dari menu ini.
     */
    public function verificationQueue(Request $request): Response
    {
        $statuses = [
            IsoTestRecord::STATUS_RECORDED,
            IsoTestRecord::STATUS_VERIFIED,
            IsoTestRecord::STATUS_REVISION,
            IsoTestRecord::STATUS_APPROVED,
        ];
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in($statuses)],
        ]);

        $queue = IsoTestRecord::query()
            ->with([
                'sample:id,iso_test_request_id,sample_code,sample_name',
                'sample.testRequest:id,request_number,customer_name,status',
                'method:id,code,name,revision',
                'analyst:id,name',
                'verifier:id,name',
                'approver:id,name',
                'results',
                'archives.uploader:id,name',
            ])
            ->whereIn('status', $statuses)
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->whereHas('sample', fn (Builder $sample) => $sample
                        ->where('sample_code', 'like', "%{$search}%")
                        ->orWhere('sample_name', 'like', "%{$search}%"))
                        ->orWhereHas('method', fn (Builder $method) => $method
                            ->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%"))
                        ->orWhereHas('sample.testRequest', fn (Builder $testRequest) => $testRequest
                            ->where('request_number', 'like', "%{$search}%")
                            ->orWhere('customer_name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->orderByRaw(
                'CASE status WHEN ? THEN 0 WHEN ? THEN 1 WHEN ? THEN 2 ELSE 3 END',
                [
                    IsoTestRecord::STATUS_RECORDED,
                    IsoTestRecord::STATUS_VERIFIED,
                    IsoTestRecord::STATUS_REVISION,
                ],
            )
            ->latest('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (IsoTestRecord $record) => [
                'id' => $record->id,
                'sample_code' => $record->sample->sample_code,
                'sample_name' => $record->sample->sample_name,
                'request_number' => $record->sample->testRequest->request_number,
                'customer_name' => $record->sample->testRequest->customer_name,
                'method_code' => $record->method->code,
                'method_name' => $record->method->name,
                'analyst_name' => $record->analyst?->name,
                'tested_on' => $record->tested_on?->format('Y-m-d'),
                'technical_notes' => $record->technical_notes,
                'status' => $record->status,
                'status_label' => IsoTestRecord::STATUSES[$record->status] ?? $record->status,
                'verifier_name' => $record->verifier?->name,
                'verified_at' => $record->verified_at?->toIso8601String(),
                'verification_notes' => $record->verification_notes,
                'approver_name' => $record->approver?->name,
                'approved_at' => $record->approved_at?->toIso8601String(),
                'approval_notes' => $record->approval_notes,
                'results' => $record->results->map(fn ($result) => [
                    'parameter_name' => $result->parameter_name,
                    'result_value' => $result->result_value,
                    'unit' => $result->unit,
                    'calculation' => $result->calculation,
                ])->values(),
                'worksheets' => $record->archives->map(fn (IsoRecordArchive $archive) => [
                    'id' => $archive->id,
                    'version' => $archive->version,
                    'original_name' => $archive->original_name,
                    'notes' => $archive->notes,
                    'uploaded_by_name' => $archive->uploader?->name,
                    'uploaded_at' => $archive->created_at?->toIso8601String(),
                    'preview_url' => route('iso-17025.record-archives.preview', $archive),
                    'download_url' => route('iso-17025.record-archives.download', $archive),
                ])->values(),
                'url' => route('iso-17025.test-records.show', $record),
                'request_url' => route('iso-17025.test-requests.show', $record->sample->testRequest),
            ]);

        return Inertia::render('iso-17025/test-records/verification', [
            'records' => $queue,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'statuses' => collect(IsoTestRecord::STATUSES)
                ->only($statuses)
                ->all(),
            'coordinators' => IsoPersonnel::query()
                ->where('is_active', true)
                ->where('position', 'koordinator_teknis')
                ->orderBy('name')
                ->get(['id', 'name', 'position']),
            'actorPosition' => $this->actorPosition($request),
            'actorPersonnelId' => $request->user()->isAdmin()
                ? null
                : $this->authenticatedPersonnelId($request, 'koordinator_teknis'),
            'stats' => [
                'pending' => IsoTestRecord::where('status', IsoTestRecord::STATUS_RECORDED)->count(),
                'approval' => IsoTestRecord::where('status', IsoTestRecord::STATUS_VERIFIED)->count(),
                'approved' => IsoTestRecord::where('status', IsoTestRecord::STATUS_APPROVED)->count(),
                'revision' => IsoTestRecord::where('status', IsoTestRecord::STATUS_REVISION)->count(),
            ],
        ]);
    }

    public function show(Request $request, IsoTestRecord $isoTestRecord): Response
    {
        $isoTestRecord->load([
            'sample.testRequest:id,request_number,customer_name,status',
            'method:id,code,name,revision,description',
            'analyst:id,name,position',
            'verifier:id,name,position',
            'approver:id,name,position',
            'results',
            'reagents.reagent:id,code,name,specification',
            'equipment:id,code,name,status,next_calibration_on',
            'events.user:id,name',
            'events.personnel:id,name',
            'archives.uploader:id,name',
        ]);

        $personnel = IsoPersonnel::query()
            ->where('is_active', true)
            ->whereIn('position', ['analis', 'koordinator_teknis'])
            ->orderBy('name')
            ->get(['id', 'name', 'position']);
        $isAdmin = $request->user()->isAdmin();
        $actorPersonnelId = IsoPersonnel::query()
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->value('id');
        $canEdit = $isoTestRecord->sample->testRequest->status === IsoTestRequest::STATUS_TESTING
            && in_array($isoTestRecord->status, [IsoTestRecord::STATUS_PENDING, IsoTestRecord::STATUS_REVISION], true)
            && ($isAdmin || $isoTestRecord->analyst_personnel_id === $actorPersonnelId);

        return Inertia::render('iso-17025/test-records/show', [
            'record' => [
                'id' => $isoTestRecord->id,
                'status' => $isoTestRecord->status,
                'status_label' => IsoTestRecord::STATUSES[$isoTestRecord->status] ?? $isoTestRecord->status,
                'tested_on' => $isoTestRecord->tested_on?->format('Y-m-d'),
                'analyst_personnel_id' => $isoTestRecord->analyst_personnel_id,
                'analyst_name' => $isoTestRecord->analyst?->name,
                'technical_notes' => $isoTestRecord->technical_notes,
                'sample' => [
                    'id' => $isoTestRecord->sample->id,
                    'sample_code' => $isoTestRecord->sample->sample_code,
                    'sample_name' => $isoTestRecord->sample->sample_name,
                    'request_number' => $isoTestRecord->sample->testRequest->request_number,
                    'customer_name' => $isoTestRecord->sample->testRequest->customer_name,
                    'request_status' => $isoTestRecord->sample->testRequest->status,
                    'url' => route('iso-17025.test-requests.show', $isoTestRecord->sample->testRequest),
                ],
                'method' => [
                    'id' => $isoTestRecord->method->id,
                    'code' => $isoTestRecord->method->code,
                    'name' => $isoTestRecord->method->name,
                    'revision' => $isoTestRecord->method->revision,
                    'description' => $isoTestRecord->method->description,
                ],
                'results' => $isoTestRecord->results->map(fn ($result) => [
                    'id' => $result->id,
                    'parameter_name' => $result->parameter_name,
                    'result_value' => $result->result_value,
                    'unit' => $result->unit,
                    'calculation' => $result->calculation,
                ])->values(),
                'reagents' => $isoTestRecord->reagents->map(fn ($usage) => [
                    'id' => $usage->id,
                    'reagent_id' => $usage->iso_reagent_id,
                    'code' => $usage->reagent->code,
                    'name' => $usage->reagent->name,
                    'specification' => $usage->reagent->specification,
                    'used' => $usage->used,
                    'lot_number' => $usage->lot_number,
                    'quantity_used' => $usage->quantity_used,
                    'unit' => $usage->unit,
                    'notes' => $usage->notes,
                ])->values(),
                'equipment' => $isoTestRecord->equipment->map(fn (IsoEquipment $equipment) => [
                    'id' => $equipment->id,
                    'code' => $equipment->code,
                    'name' => $equipment->name,
                    'usage_notes' => $equipment->pivot->usage_notes,
                ])->values(),
                'verified_by_name' => $isoTestRecord->verifier?->name,
                'verified_at' => $isoTestRecord->verified_at?->toIso8601String(),
                'verification_notes' => $isoTestRecord->verification_notes,
                'approved_by_name' => $isoTestRecord->approver?->name,
                'approved_at' => $isoTestRecord->approved_at?->toIso8601String(),
                'approval_notes' => $isoTestRecord->approval_notes,
                'can_edit' => $canEdit,
                'can_verify' => ($isAdmin || $this->hasPosition($request, 'koordinator_teknis'))
                    && $isoTestRecord->status === IsoTestRecord::STATUS_RECORDED,
                'can_approve' => ($isAdmin || $this->hasPosition($request, 'koordinator_teknis'))
                    && $isoTestRecord->status === IsoTestRecord::STATUS_VERIFIED,
                'can_archive' => $isAdmin || $this->hasPosition($request, 'analis'),
                'archive_upload_url' => route('iso-17025.test-records.archives.store', $isoTestRecord),
                'archives' => $isoTestRecord->archives->map(fn (IsoRecordArchive $archive) => [
                    'id' => $archive->id,
                    'type_label' => $archive->type_label,
                    'version' => $archive->version,
                    'original_name' => $archive->original_name,
                    'file_size' => $archive->file_size,
                    'notes' => $archive->notes,
                    'uploaded_by_name' => $archive->uploader?->name,
                    'uploaded_at' => $archive->created_at?->toIso8601String(),
                    'download_url' => route('iso-17025.record-archives.download', $archive),
                ])->values(),
            ],
            'analysts' => $personnel->where('position', 'analis')->values(),
            'actorPosition' => $this->actorPosition($request),
            'verificationUrl' => route('iso-17025.test-records.verification'),
            'equipmentOptions' => IsoEquipment::query()
                ->where('status', 'aktif')
                ->where('suitability_status', '!=', 'tidak_layak')
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'next_calibration_on', 'suitability_status']),
            'events' => $isoTestRecord->events->map(fn ($event) => [
                'id' => $event->id,
                'action' => $event->action,
                'description' => $event->description,
                'old_values' => $event->old_values,
                'new_values' => $event->new_values,
                'user_name' => $event->user?->name,
                'personnel_name' => $event->personnel?->name,
                'created_at' => $event->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function update(Request $request, IsoTestRecord $isoTestRecord): RedirectResponse
    {
        $isoTestRecord->load(['sample.testRequest', 'results', 'reagents']);
        abort_unless(
            $isoTestRecord->sample->testRequest->status === IsoTestRequest::STATUS_TESTING
                && in_array($isoTestRecord->status, [IsoTestRecord::STATUS_PENDING, IsoTestRecord::STATUS_REVISION], true),
            403,
        );

        $personnelId = $request->user()->isAdmin()
            ? $isoTestRecord->analyst_personnel_id
            : $this->authenticatedPersonnelId($request, 'analis');
        abort_unless($request->user()->isAdmin() || $isoTestRecord->analyst_personnel_id === $personnelId, 403);

        $data = $request->validate([
            'analyst_personnel_id' => ['required', 'integer', Rule::exists('iso_personnel', 'id')->where('position', 'analis')->where('is_active', true)],
            'tested_on' => ['required', 'date', 'after_or_equal:'.($isoTestRecord->sample->testRequest->test_started_on?->format('Y-m-d') ?? today()->format('Y-m-d'))],
            'technical_notes' => ['nullable', 'string', 'max:5000'],
            'results' => ['required', 'array', 'min:1', 'max:30'],
            'results.*.parameter_name' => ['required', 'string', 'max:255'],
            'results.*.result_value' => ['required', 'string', 'max:1000'],
            'results.*.unit' => ['nullable', 'string', 'max:80'],
            'results.*.calculation' => ['nullable', 'string', 'max:3000'],
            'equipment_ids' => ['nullable', 'array'],
            'equipment_ids.*' => ['required', 'integer', Rule::exists('iso_equipment', 'id')->where('status', 'aktif')],
            'equipment_notes' => ['nullable', 'array'],
            'equipment_notes.*' => ['nullable', 'string', 'max:1000'],
            'reagents' => ['nullable', 'array'],
            'reagents.*.reagent_id' => ['required', 'integer', Rule::exists('iso_reagents', 'id')],
            'reagents.*.used' => ['required', 'boolean'],
            'reagents.*.lot_number' => ['nullable', 'string', 'max:120', 'required_if:reagents.*.used,1'],
            'reagents.*.quantity_used' => ['nullable', 'numeric', 'gt:0', 'required_if:reagents.*.used,1'],
            'reagents.*.unit' => ['nullable', 'string', 'max:80', 'required_if:reagents.*.used,1'],
            'reagents.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $request->user()->isAdmin()) {
            $data['analyst_personnel_id'] = $personnelId;
        }

        // Bahan/reagen tidak lagi dipilih saat penerimaan. Rekaman lama yang
        // masih memiliki daftar rencana tetap diverifikasi ketat, sedangkan
        // rekaman baru mencatat bahan yang benar-benar digunakan analis.
        $expectedReagentIds = $isoTestRecord->reagents->pluck('iso_reagent_id')->sort()->values()->all();
        $submittedReagentIds = collect($data['reagents'] ?? [])->pluck('reagent_id')->sort()->values()->all();
        if ($expectedReagentIds !== [] && $expectedReagentIds !== $submittedReagentIds) {
            throw ValidationException::withMessages(['reagents' => 'Daftar reagen harus sesuai dengan bahan yang direncanakan pada rekaman uji.']);
        }

        $equipmentIds = $data['equipment_ids'] ?? [];
        $notSuitable = IsoEquipment::query()
            ->whereIn('id', $equipmentIds)
            ->where('suitability_status', 'tidak_layak')
            ->exists();
        if ($notSuitable) {
            throw ValidationException::withMessages(['equipment_ids' => 'Peralatan dengan status kelayakan Tidak Layak tidak dapat digunakan untuk pengujian.']);
        }

        $outOfCalibration = IsoEquipment::query()
            ->whereIn('id', $equipmentIds)
            ->whereNotNull('next_calibration_on')
            ->whereDate('next_calibration_on', '<', $data['tested_on'])
            ->exists();
        if ($outOfCalibration) {
            throw ValidationException::withMessages(['equipment_ids' => 'Pilih peralatan yang berstatus aktif dan masih dalam masa kalibrasi pada tanggal pengujian.']);
        }

        $oldValues = $this->snapshot($isoTestRecord);
        DB::transaction(function () use ($isoTestRecord, $data, $equipmentIds, $request, $oldValues) {
            $isoTestRecord->update([
                'analyst_personnel_id' => $data['analyst_personnel_id'],
                'tested_on' => $data['tested_on'],
                'technical_notes' => $data['technical_notes'] ?? null,
                'status' => IsoTestRecord::STATUS_RECORDED,
                'verified_by_personnel_id' => null,
                'verified_at' => null,
                'verification_notes' => null,
                'approved_by_personnel_id' => null,
                'approved_at' => null,
                'approval_notes' => null,
            ]);

            $isoTestRecord->results()->delete();
            foreach ($data['results'] as $index => $result) {
                $isoTestRecord->results()->create([
                    'parameter_name' => $result['parameter_name'],
                    'result_value' => $result['result_value'],
                    'unit' => $result['unit'] ?? null,
                    'calculation' => $result['calculation'] ?? null,
                    'sort_order' => $index,
                ]);
            }

            foreach ($data['reagents'] ?? [] as $reagent) {
                $values = [
                    'used' => $reagent['used'],
                    'lot_number' => $reagent['used'] ? ($reagent['lot_number'] ?? null) : null,
                    'quantity_used' => $reagent['used'] ? ($reagent['quantity_used'] ?? null) : null,
                    'unit' => $reagent['used'] ? ($reagent['unit'] ?? null) : null,
                    'notes' => $reagent['notes'] ?? null,
                ];

                $isoTestRecord->reagents()->updateOrCreate(
                    ['iso_reagent_id' => $reagent['reagent_id']],
                    $values,
                );
            }

            $equipmentSync = [];
            foreach ($equipmentIds as $equipmentId) {
                $equipmentSync[$equipmentId] = ['usage_notes' => $data['equipment_notes'][$equipmentId] ?? null];
            }
            $isoTestRecord->equipment()->sync($equipmentSync);

            $isoTestRecord->events()->create([
                'action' => 'Hasil pengujian dicatat',
                'description' => 'Analis menyimpan hasil dan mengajukan rekaman untuk verifikasi teknis.',
                'old_values' => $oldValues,
                'new_values' => $this->snapshot($isoTestRecord->fresh()),
                'user_id' => $request->user()->id,
                'personnel_id' => $data['analyst_personnel_id'],
            ]);

            AuditLogger::log(
                'iso_test_record.recorded',
                'Mencatat hasil rekaman pengujian '.$isoTestRecord->id,
                $isoTestRecord,
                $oldValues,
                $this->snapshot($isoTestRecord->fresh()),
            );
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hasil tersimpan dan menunggu verifikasi teknis.']);

        return back();
    }

    public function verify(Request $request, IsoTestRecord $isoTestRecord): RedirectResponse
    {
        abort_unless($isoTestRecord->status === IsoTestRecord::STATUS_RECORDED, 403);
        abort_if(
            $isoTestRecord->analyst()->where('user_id', $request->user()->id)->exists(),
            403,
            'Analis tidak dapat memverifikasi rekaman pengujiannya sendiri.',
        );

        $data = $request->validate([
            'decision' => ['required', Rule::in(['verifikasi', 'perbaikan'])],
            'personnel_id' => ['nullable', 'integer', Rule::exists('iso_personnel', 'id')->where('position', 'koordinator_teknis')->where('is_active', true), Rule::requiredIf($request->user()->isAdmin())],
            'notes' => ['nullable', 'string', 'max:3000', Rule::requiredIf(fn () => $request->input('decision') === 'perbaikan')],
        ]);
        $personnelId = $request->user()->isAdmin()
            ? $data['personnel_id']
            : $this->authenticatedPersonnelId($request, 'koordinator_teknis');
        abort_if(
            (int) $isoTestRecord->analyst_personnel_id === $personnelId,
            403,
            'Analis tidak dapat memverifikasi rekaman pengujiannya sendiri.',
        );
        $oldValues = $this->snapshot($isoTestRecord);
        $status = $data['decision'] === 'verifikasi' ? IsoTestRecord::STATUS_VERIFIED : IsoTestRecord::STATUS_REVISION;

        DB::transaction(function () use ($isoTestRecord, $data, $personnelId, $status, $oldValues, $request) {
            $isoTestRecord->update([
                'status' => $status,
                'verified_by_personnel_id' => $data['decision'] === 'verifikasi' ? $personnelId : null,
                'verified_at' => $data['decision'] === 'verifikasi' ? now() : null,
                'verification_notes' => $data['notes'] ?? null,
                'approved_by_personnel_id' => null,
                'approved_at' => null,
                'approval_notes' => null,
            ]);
            $this->recordWorkflowEvent(
                $isoTestRecord,
                $data['decision'] === 'verifikasi' ? 'Verifikasi teknis selesai' : 'Dikembalikan untuk perbaikan',
                $data['notes'] ?? null,
                $oldValues,
                $this->snapshot($isoTestRecord->fresh()),
                $request,
                $personnelId,
            );
        });

        AuditLogger::log(
            'iso_test_record.verified',
            $data['decision'] === 'verifikasi' ? 'Memverifikasi rekaman pengujian '.$isoTestRecord->id : 'Mengembalikan rekaman pengujian '.$isoTestRecord->id,
            $isoTestRecord,
            $oldValues,
            $this->snapshot($isoTestRecord->fresh()),
        );
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $data['decision'] === 'verifikasi' ? 'Verifikasi teknis berhasil.' : 'Rekaman dikembalikan kepada analis untuk perbaikan.',
        ]);

        return back();
    }

    public function approve(Request $request, IsoTestRecord $isoTestRecord): RedirectResponse
    {
        abort_unless($isoTestRecord->status === IsoTestRecord::STATUS_VERIFIED, 403);
        abort_if(
            $isoTestRecord->verifier()->where('user_id', $request->user()->id)->exists(),
            403,
            'Verifikator tidak dapat menyetujui rekaman pengujiannya sendiri.',
        );

        $data = $request->validate([
            'personnel_id' => ['nullable', 'integer', Rule::exists('iso_personnel', 'id')->where('position', 'koordinator_teknis')->where('is_active', true), Rule::requiredIf($request->user()->isAdmin())],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
        $personnelId = $request->user()->isAdmin()
            ? $data['personnel_id']
            : $this->authenticatedPersonnelId($request, 'koordinator_teknis');
        abort_if(
            (int) $isoTestRecord->verified_by_personnel_id === $personnelId,
            403,
            'Verifikator tidak dapat menyetujui rekaman pengujiannya sendiri.',
        );
        $oldValues = $this->snapshot($isoTestRecord);

        DB::transaction(function () use ($isoTestRecord, $data, $personnelId, $oldValues, $request) {
            $isoTestRecord->update([
                'status' => IsoTestRecord::STATUS_APPROVED,
                'approved_by_personnel_id' => $personnelId,
                'approved_at' => now(),
                'approval_notes' => $data['notes'] ?? null,
            ]);
            $this->recordWorkflowEvent(
                $isoTestRecord,
                'Hasil pengujian disetujui',
                $data['notes'] ?? null,
                $oldValues,
                $this->snapshot($isoTestRecord->fresh()),
                $request,
                $personnelId,
            );
            $this->completeRequestWhenAllRecordsApproved($isoTestRecord);
        });

        AuditLogger::log(
            'iso_test_record.approved',
            'Menyetujui rekaman pengujian '.$isoTestRecord->id,
            $isoTestRecord,
            $oldValues,
            $this->snapshot($isoTestRecord->fresh()),
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hasil rekaman pengujian disetujui.']);

        return back();
    }

    private function completeRequestWhenAllRecordsApproved(IsoTestRecord $record): void
    {
        $request = $record->sample->testRequest;
        $recordQuery = IsoTestRecord::query()->whereHas('sample', fn (Builder $sample) => $sample
            ->where('iso_test_request_id', $request->id));

        if (! $recordQuery->exists() || (clone $recordQuery)->where('status', '!=', IsoTestRecord::STATUS_APPROVED)->exists()) {
            return;
        }

        $records = $recordQuery->with(['sample', 'method', 'results'])->orderBy('id')->get();
        $summary = $records->map(fn (IsoTestRecord $item) => $item->sample->sample_code.' · '.$item->method->name.': '
            .$item->results->map(fn ($result) => $result->parameter_name.' '.$result->result_value.($result->unit ? ' '.$result->unit : ''))->implode('; ')
        )->implode("\n");
        $completedOn = $records->max(fn (IsoTestRecord $item) => $item->tested_on);

        $request->update([
            'status' => IsoTestRequest::STATUS_TESTED,
            'test_completed_on' => $completedOn,
            'test_result' => $summary,
        ]);
        $request->events()->create([
            'stage' => 'pengujian',
            'action' => 'Seluruh rekaman pengujian disetujui',
            'description' => 'Semua hasil pada permohonan telah melalui verifikasi dan persetujuan teknis.',
            'user_id' => auth()->id(),
            'personnel_id' => $record->approved_by_personnel_id,
        ]);
        AuditLogger::log('iso_test_request.test_completed', 'Semua rekaman pengujian disetujui untuk '.$request->request_number, $request);
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(IsoTestRecord $record): array
    {
        $record->loadMissing(['results', 'reagents.reagent', 'equipment']);

        return [
            'status' => $record->status,
            'analyst_personnel_id' => $record->analyst_personnel_id,
            'tested_on' => $record->tested_on?->format('Y-m-d'),
            'technical_notes' => $record->technical_notes,
            'results' => $record->results->map(fn ($result) => [
                'parameter_name' => $result->parameter_name,
                'result_value' => $result->result_value,
                'unit' => $result->unit,
                'calculation' => $result->calculation,
            ])->all(),
            'reagents' => $record->reagents->map(fn ($usage) => [
                'code' => $usage->reagent->code,
                'used' => $usage->used,
                'lot_number' => $usage->lot_number,
                'quantity_used' => $usage->quantity_used,
                'unit' => $usage->unit,
                'notes' => $usage->notes,
            ])->all(),
            'equipment' => $record->equipment->map(fn (IsoEquipment $equipment) => [
                'code' => $equipment->code,
                'name' => $equipment->name,
                'usage_notes' => $equipment->pivot->usage_notes,
            ])->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    private function recordWorkflowEvent(
        IsoTestRecord $record,
        string $action,
        ?string $description,
        array $oldValues,
        array $newValues,
        Request $request,
        int $personnelId,
    ): void {
        $record->events()->create([
            'action' => $action,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'user_id' => $request->user()->id,
            'personnel_id' => $personnelId,
        ]);
    }

    private function authenticatedPersonnelId(Request $request, string $position): int
    {
        return IsoPersonnel::query()
            ->where('user_id', $request->user()->id)
            ->where('position', $position)
            ->where('is_active', true)
            ->valueOrFail('id');
    }

    private function hasPosition(Request $request, string $position): bool
    {
        return IsoPersonnel::query()
            ->where('user_id', $request->user()->id)
            ->where('position', $position)
            ->where('is_active', true)
            ->exists();
    }

    private function actorPosition(Request $request): string
    {
        return $request->user()->isAdmin()
            ? 'admin'
            : (string) IsoPersonnel::query()
                ->where('user_id', $request->user()->id)
                ->where('is_active', true)
                ->value('position');
    }
}

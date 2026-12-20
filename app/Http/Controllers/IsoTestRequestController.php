<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\IsoLhuAmendment;
use App\Models\IsoPersonnel;
use App\Models\IsoRecordArchive;
use App\Models\IsoSample;
use App\Models\IsoTestMethod;
use App\Models\IsoTestParameter;
use App\Models\IsoTestRecord;
use App\Models\IsoTestRequest;
use App\Models\IsoTestRequestEvent;
use App\Models\Region;
use App\Support\AuditLogger;
use App\Support\DocumentNumber;
use App\Support\IsoAuthorization;
use App\Support\MasterData\MasterIntegration;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class IsoTestRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(array_keys(IsoTestRequest::STATUSES))],
        ]);

        $actorPosition = $this->actorPosition($request);
        $canManageRequests = $request->user()->isAdmin()
            || $actorPosition === 'pelayanan_konsumen';

        $requests = IsoTestRequest::query()
            ->with(['receivedBy:id,name', 'reviewer:id,name', 'analyst:id,name', 'samples.commodity:id,name'])
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('request_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhereHas('samples', fn ($samples) => $samples
                            ->where('sample_code', 'like', "%{$search}%")
                            ->orWhere('sample_name', 'like', "%{$search}%"))
                        ->orWhere('lhu_number', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('received_on')
            ->latest('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (IsoTestRequest $item) => [
                'id' => $item->id,
                'request_number' => $item->request_number,
                'customer_name' => $item->customer_name,
                'sample_count' => $item->samples->sum('sample_count'),
                'samples' => $item->samples->map(fn (IsoSample $sample) => [
                    'sample_code' => $sample->sample_code,
                    'sample_name' => $sample->sample_name,
                    'sample_type' => $sample->sample_type,
                ])->values(),
                'received_on' => $item->received_on?->format('Y-m-d'),
                'target_completion_on' => $item->target_completion_on?->format('Y-m-d'),
                'status' => $item->status,
                'status_label' => $item->status_label,
                'received_by_name' => $item->receivedBy?->name,
                'reviewer_name' => $item->reviewer?->name,
                'analyst_name' => $item->analyst?->name,
                'lhu_number' => $item->lhu_number,
                'can_manage_form' => in_array($item->status, [
                    IsoTestRequest::STATUS_DRAFT,
                    IsoTestRequest::STATUS_AWAITING_SIGNATURE,
                    IsoTestRequest::STATUS_PENDING_REVIEW,
                    IsoTestRequest::STATUS_NEEDS_REQUEST_REVISION,
                    IsoTestRequest::STATUS_REVIEWED,
                ], true),
                'can_upload_signed_form' => $canManageRequests && $item->canUploadSignedForm(),
                'has_signed_form' => (bool) $item->signed_form_path,
                'signed_form_original_name' => $item->signed_form_original_name,
                'signed_form_download_url' => $item->signed_form_path
                    ? route('iso-17025.test-requests.signed-form.download', $item)
                    : null,
                'print_request_form_url' => route('iso-17025.test-requests.request-form.print', $item),
                'print_request_form_with_labels_url' => route('iso-17025.test-requests.request-form-labels.print', $item),
                'upload_signed_form_url' => route('iso-17025.test-requests.signed-form.store', $item),
            ]);

        return Inertia::render('iso-17025/test-requests/index', [
            'requests' => $requests,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'statuses' => IsoTestRequest::STATUSES,
            'canCreate' => $canManageRequests,
            'stats' => [
                'total' => IsoTestRequest::count(),
                'pending_review' => IsoTestRequest::where('status', IsoTestRequest::STATUS_PENDING_REVIEW)->count(),
                'in_progress' => IsoTestRequest::whereIn('status', [
                    IsoTestRequest::STATUS_REVIEWED,
                    IsoTestRequest::STATUS_TESTING,
                    IsoTestRequest::STATUS_TESTED,
                ])->count(),
                'lhu' => IsoTestRequest::whereIn('status', [
                    IsoTestRequest::STATUS_LHU_ISSUED,
                    IsoTestRequest::STATUS_HANDED_OVER,
                ])->count(),
            ],
            ...MasterIntegration::props($request, [
                'regions',
                'commodities',
                'users',
                'measurement-units',
            ]),
        ]);
    }

    public function reviewQueue(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in([
                IsoTestRequest::STATUS_PENDING_REVIEW,
                IsoTestRequest::STATUS_REVIEWED,
                IsoTestRequest::STATUS_REJECTED,
            ])],
        ]);

        $queue = IsoTestRequest::query()
            ->with(['receivedBy:id,name', 'reviewer:id,name'])
            ->withCount('samples')
            ->whereIn('status', [
                IsoTestRequest::STATUS_PENDING_REVIEW,
                IsoTestRequest::STATUS_REVIEWED,
                IsoTestRequest::STATUS_REJECTED,
            ])
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('request_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('test_method', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('received_on')
            ->latest('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (IsoTestRequest $item) => [
                'id' => $item->id,
                'request_number' => $item->request_number,
                'customer_name' => $item->customer_name,
                'sample_count' => $item->samples_count,
                'received_on' => $item->received_on?->format('Y-m-d'),
                'test_method' => $item->test_method,
                'status' => $item->status,
                'status_label' => $item->status_label,
                'received_by_name' => $item->receivedBy?->name,
                'reviewer_name' => $item->reviewer?->name,
                'reviewed_at' => $item->reviewed_at?->toIso8601String(),
                'review_notes' => $item->review_notes,
                'can_review' => $item->canBeReviewed(),
            ]);

        return Inertia::render('iso-17025/test-requests/review', [
            'requests' => $queue,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'statuses' => [
                IsoTestRequest::STATUS_PENDING_REVIEW => IsoTestRequest::STATUSES[IsoTestRequest::STATUS_PENDING_REVIEW],
                IsoTestRequest::STATUS_REVIEWED => IsoTestRequest::STATUSES[IsoTestRequest::STATUS_REVIEWED],
                IsoTestRequest::STATUS_REJECTED => IsoTestRequest::STATUSES[IsoTestRequest::STATUS_REJECTED],
            ],
            'reviewers' => $this->personnelOptions()
                ->where('position', 'koordinator_teknis')
                ->values(),
            'actorPosition' => $this->actorPosition($request),
            'actorPersonnelId' => $request->user()->isAdmin()
                ? null
                : $this->authenticatedPersonnelId($request),
            'stats' => [
                'pending' => IsoTestRequest::where('status', IsoTestRequest::STATUS_PENDING_REVIEW)->count(),
                'approved' => IsoTestRequest::whereNotNull('reviewer_personnel_id')
                    ->where('status', '!=', IsoTestRequest::STATUS_REJECTED)
                    ->count(),
                'rejected' => IsoTestRequest::where('status', IsoTestRequest::STATUS_REJECTED)->count(),
            ],
        ]);
    }

    public function lhuPrintQueue(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in([
                IsoTestRequest::STATUS_LHU_ISSUED,
                IsoTestRequest::STATUS_HANDED_OVER,
            ])],
        ]);

        $queue = IsoTestRequest::query()
            ->with(['lhuPreparedBy:id,name', 'handoverBy:id,name'])
            ->withCount('samples')
            ->whereIn('status', [
                IsoTestRequest::STATUS_LHU_ISSUED,
                IsoTestRequest::STATUS_HANDED_OVER,
            ])
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('request_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('lhu_number', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('lhu_issued_on')
            ->latest('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (IsoTestRequest $item) => [
                'id' => $item->id,
                'request_number' => $item->request_number,
                'customer_name' => $item->customer_name,
                'sample_count' => $item->samples_count,
                'lhu_number' => $item->lhu_number,
                'lhu_issued_on' => $item->lhu_issued_on?->format('Y-m-d'),
                'lhu_prepared_by_name' => $item->lhuPreparedBy?->name,
                'status' => $item->status,
                'status_label' => $item->status_label,
                'handover_on' => $item->handover_on?->format('Y-m-d'),
                'handover_recipient' => $item->handover_recipient,
                'handover_by_name' => $item->handoverBy?->name,
                'print_lhu_url' => route('iso-17025.test-requests.lhu.print', $item),
                'print_receipt_url' => route('iso-17025.test-requests.lhu.receipt.print', $item),
                'print_combined_url' => route('iso-17025.test-requests.lhu.combined.print', $item),
                'request_url' => route('iso-17025.test-requests.show', $item),
            ]);

        return Inertia::render('iso-17025/test-requests/lhu-print', [
            'requests' => $queue,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'statuses' => [
                IsoTestRequest::STATUS_LHU_ISSUED => IsoTestRequest::STATUSES[IsoTestRequest::STATUS_LHU_ISSUED],
                IsoTestRequest::STATUS_HANDED_OVER => IsoTestRequest::STATUSES[IsoTestRequest::STATUS_HANDED_OVER],
            ],
            'actorPosition' => $this->actorPosition($request),
            'stats' => [
                'issued' => IsoTestRequest::where('status', IsoTestRequest::STATUS_LHU_ISSUED)->count(),
                'handed_over' => IsoTestRequest::where('status', IsoTestRequest::STATUS_HANDED_OVER)->count(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('iso-17025/test-requests/create', [
            'personnel' => $this->personnelOptions(),
            'commodities' => Commodity::query()->active()->orderBy('name')->get(['id', 'name']),
            'regions' => $this->regionOptions(),
            'parameters' => IsoTestParameter::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name', 'unit', 'method', 'instruction_number', 'work_form']),
            ...MasterIntegration::props($request, [
                'regions',
                'commodities',
                'users',
                'measurement-units',
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_contact' => ['nullable', 'string', 'max:80'],
            'customer_address' => ['nullable', 'string', 'max:2000'],
            'samples' => ['required', 'array', 'min:1'],
            'samples.*.sample_name' => ['required', 'string', 'max:255'],
            'samples.*.sample_type' => ['required', 'string', 'max:80'],
            'samples.*.sample_condition' => ['nullable', 'string', 'max:80'],
            'samples.*.sample_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'samples.*.commodity_id' => [
                'nullable',
                'integer',
                Rule::exists('commodities', 'id')->where('is_active', true),
            ],
            'samples.*.sampling_region_id' => [
                'nullable',
                'integer',
                Rule::exists('regions', 'id')->where('is_active', true),
            ],
            'samples.*.sampling_location_detail' => ['nullable', 'string', 'max:255'],
            'samples.*.parameter_ids' => ['required', 'array', 'min:1'],
            'samples.*.parameter_ids.*' => [
                'required',
                'integer',
                Rule::exists('iso_test_parameters', 'id')->where('is_active', true),
            ],
            'received_on' => ['required', 'date'],
            'test_parameters' => ['nullable', 'string', 'max:3000'],
            'mode' => ['nullable', Rule::in(['draft', 'ajukan', 'kirim'])],
            'received_by_personnel_id' => [
                'required',
                Rule::exists('iso_personnel', 'id')->where('position', 'pelayanan_konsumen'),
            ],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        foreach ($data['samples'] as $index => $sampleData) {
            if (count($sampleData['parameter_ids']) !== count(array_unique($sampleData['parameter_ids']))) {
                throw ValidationException::withMessages(["samples.{$index}.parameter_ids" => 'Parameter pengujian tidak boleh dipilih lebih dari sekali.']);
            }
        }

        if (! $request->user()->isAdmin()) {
            $data['received_by_personnel_id'] = $this->authenticatedPersonnelId($request, 'pelayanan_konsumen');
        }

        $mode = $data['mode'] ?? 'kirim';
        unset($data['mode']);

        $samples = $data['samples'];
        unset($data['samples']);

        $parameterIds = collect($samples)
            ->flatMap(fn (array $sample) => $sample['parameter_ids'])
            ->unique()
            ->values()
            ->all();
        $parametersById = IsoTestParameter::query()
            ->whereIn('id', $parameterIds)
            ->get()
            ->keyBy('id');

        // Target penyelesaian dan metode mengikuti data parameter yang dipilih,
        // bukan lagi menjadi pilihan manual saat penerimaan sampel.
        $data['target_completion_on'] = Carbon::parse($data['received_on'])
            ->addDays(15)
            ->toDateString();
        $data['test_method'] = $parametersById->values()
            ->pluck('method')
            ->filter()
            ->unique()
            ->implode(', ');
        if ($data['test_method'] === '') {
            $data['test_method'] = $parametersById->values()
                ->pluck('name')
                ->unique()
                ->implode(', ');
        }
        if (empty($data['test_parameters'])) {
            $data['test_parameters'] = $parametersById->values()
                ->pluck('name')
                ->unique()
                ->implode(', ');
        }
        $parameterCodes = $parametersById->values()
            ->sortBy('code')
            ->pluck('code')
            ->implode(', ');

        $data['request_number'] = DocumentNumber::make('PU', new IsoTestRequest, 'request_number', 'received_on');
        $data['status'] = match ($mode) {
            'draft' => IsoTestRequest::STATUS_DRAFT,
            'ajukan' => IsoTestRequest::STATUS_AWAITING_SIGNATURE,
            default => IsoTestRequest::STATUS_PENDING_REVIEW,
        };
        $data['created_by'] = $request->user()->id;

        $testRequest = DB::transaction(function () use ($data, $samples, $parametersById, $parameterCodes, $request, $mode) {
            $testRequest = IsoTestRequest::create($data);
            $sampleCodes = [];

            foreach ($samples as $sampleData) {
                $parameterIds = $sampleData['parameter_ids'];
                unset($sampleData['parameter_ids']);

                // Kode sampel seluruhnya dibuat sistem dan bersifat unik.
                $sampleData['sample_code'] = DocumentNumber::make('SMP', new IsoSample, 'sample_code');
                $sample = $testRequest->samples()->create($sampleData);
                $sampleCodes[] = $sample->sample_code;

                AuditLogger::log(
                    'iso_sample.created',
                    'Mendaftarkan sampel '.$sample->sample_code.' pada permohonan '.$testRequest->request_number,
                    $sample,
                );

                foreach ($parameterIds as $parameterId) {
                    $parameter = $parametersById->get($parameterId);
                    if (! $parameter) {
                        continue;
                    }

                    $testRequest->parameters()->attach($parameterId, ['iso_sample_id' => $sample->id]);

                    $method = $this->resolveTestMethod($parameter);
                    $testRecord = $sample->testRecords()->firstOrCreate(
                        ['iso_test_method_id' => $method->id],
                        ['status' => IsoTestRecord::STATUS_PENDING],
                    );

                    $testRecord->events()->create([
                        'action' => 'Rekaman uji direncanakan',
                        'description' => 'Rekaman dibuat dari parameter '.$parameter->code.' yang dipilih pada sampel '.$sample->sample_code.'. Metode dan bahan/reagen ditetapkan pada tahap kaji ulang.',
                        'user_id' => $request->user()->id,
                        'personnel_id' => $testRequest->received_by_personnel_id,
                        'new_values' => [
                            'status' => IsoTestRecord::STATUS_PENDING,
                            'iso_test_parameter_id' => $parameter->id,
                            'iso_test_method_id' => $method->id,
                        ],
                    ]);
                }
            }

            $this->logEvent(
                $testRequest,
                'permohonan',
                $mode === 'draft' ? 'Draft permohonan disimpan' : 'Permohonan diterima',
                'Sampel '.implode(', ', $sampleCodes).' diterima dari '.$testRequest->customer_name.'. Parameter uji: '.$parameterCodes.'.',
                $request,
                $testRequest->received_by_personnel_id,
            );

            return $testRequest;
        });

        AuditLogger::log(
            'iso_test_request.created',
            'Membuat permohonan pengujian '.$testRequest->request_number,
            $testRequest,
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => match ($mode) {
            'draft' => 'Draft permohonan berhasil disimpan. Lengkapi dan ajukan setelah siap.',
            'ajukan' => 'Permohonan diajukan. Unggah formulir yang telah bertanda tangan untuk melanjutkan.',
            default => 'Permohonan pengujian berhasil dibuat dan menunggu kaji ulang.',
        }]);

        return to_route('iso-17025.test-requests.show', $testRequest);
    }

    /**
     * Draft dan permohonan yang dikembalikan dapat diubah sampai diajukan.
     */
    public function edit(Request $request, IsoTestRequest $isoTestRequest): Response
    {
        $this->abortIfReadOnlyPetugas($request, true);

        abort_unless($isoTestRequest->canBeEdited(), 404, 'Permohonan ini tidak dapat diedit.');

        $isoTestRequest->load('samples.parameters');

        return Inertia::render('iso-17025/test-requests/create', [
            'personnel' => $this->personnelOptions(),
            'commodities' => Commodity::query()->active()->orderBy('name')->get(['id', 'name']),
            'regions' => $this->regionOptions(),
            'parameters' => IsoTestParameter::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name', 'unit', 'method', 'instruction_number', 'work_form']),
            'testRequest' => [
                'id' => $isoTestRequest->id,
                'request_number' => $isoTestRequest->request_number,
                'status' => $isoTestRequest->status,
                'status_label' => $isoTestRequest->status_label,
                'customer_name' => $isoTestRequest->customer_name,
                'customer_contact' => $isoTestRequest->customer_contact,
                'customer_address' => $isoTestRequest->customer_address,
                'received_on' => $isoTestRequest->received_on?->format('Y-m-d'),
                'received_by_personnel_id' => $isoTestRequest->received_by_personnel_id,
                'notes' => $isoTestRequest->notes,
                'samples' => $isoTestRequest->samples->map(fn (IsoSample $sample) => [
                    'id' => $sample->id,
                    'sample_code' => $sample->sample_code,
                    'sample_name' => $sample->sample_name,
                    'sample_type' => $sample->sample_type,
                    'sample_condition' => $sample->sample_condition,
                    'sample_count' => $sample->sample_count,
                    'commodity_id' => $sample->commodity_id,
                    'sampling_region_id' => $sample->sampling_region_id,
                    'sampling_location_detail' => $sample->sampling_location_detail,
                    'parameter_ids' => $sample->parameters->pluck('id')->map(fn ($id) => (string) $id)->all(),
                ])->values(),
            ],
        ]);
    }

    /**
     * Menyimpan perubahan draft tanpa mengubah statusnya.
     */
    public function update(Request $request, IsoTestRequest $isoTestRequest)
    {
        $this->abortIfReadOnlyPetugas($request, true);

        if (! $isoTestRequest->canBeEdited()) {
            return $this->invalidStage('Permohonan yang sudah diajukan tidak dapat diubah.');
        }

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_contact' => ['nullable', 'string', 'max:80'],
            'customer_address' => ['nullable', 'string', 'max:2000'],
            'samples' => ['required', 'array', 'min:1'],
            'samples.*.id' => ['nullable', 'integer'],
            'samples.*.sample_name' => ['required', 'string', 'max:255'],
            'samples.*.sample_type' => ['required', 'string', 'max:80'],
            'samples.*.sample_condition' => ['nullable', 'string', 'max:80'],
            'samples.*.sample_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'samples.*.commodity_id' => [
                'nullable',
                'integer',
                Rule::exists('commodities', 'id')->where('is_active', true),
            ],
            'samples.*.sampling_region_id' => [
                'nullable',
                'integer',
                Rule::exists('regions', 'id')->where('is_active', true),
            ],
            'samples.*.sampling_location_detail' => ['nullable', 'string', 'max:255'],
            'samples.*.parameter_ids' => ['required', 'array', 'min:1'],
            'samples.*.parameter_ids.*' => [
                'required',
                'integer',
                Rule::exists('iso_test_parameters', 'id')->where('is_active', true),
            ],
            'received_on' => ['required', 'date'],
            'test_parameters' => ['nullable', 'string', 'max:3000'],
            'received_by_personnel_id' => [
                'required',
                Rule::exists('iso_personnel', 'id')->where('position', 'pelayanan_konsumen'),
            ],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $existingIds = $isoTestRequest->samples()->pluck('id')->all();
        foreach ($data['samples'] as $index => $sampleData) {
            if (count($sampleData['parameter_ids']) !== count(array_unique($sampleData['parameter_ids']))) {
                throw ValidationException::withMessages(["samples.{$index}.parameter_ids" => 'Parameter pengujian tidak boleh dipilih lebih dari sekali.']);
            }
            if (! empty($sampleData['id']) && ! in_array((int) $sampleData['id'], $existingIds, true)) {
                throw ValidationException::withMessages(["samples.{$index}.id" => 'Sampel tidak terdaftar pada permohonan ini.']);
            }
        }

        if (! $request->user()->isAdmin()) {
            $data['received_by_personnel_id'] = $this->authenticatedPersonnelId($request, 'pelayanan_konsumen');
        }

        $samples = $data['samples'];
        unset($data['samples']);

        $parameterIds = collect($samples)
            ->flatMap(fn (array $sample) => $sample['parameter_ids'])
            ->unique()
            ->values()
            ->all();
        $parametersById = IsoTestParameter::query()
            ->whereIn('id', $parameterIds)
            ->get()
            ->keyBy('id');

        $data['target_completion_on'] = Carbon::parse($data['received_on'])
            ->addDays(15)
            ->toDateString();
        $data['test_method'] = $parametersById->values()
            ->pluck('method')
            ->filter()
            ->unique()
            ->implode(', ');
        if ($data['test_method'] === '') {
            $data['test_method'] = $parametersById->values()
                ->pluck('name')
                ->unique()
                ->implode(', ');
        }
        if (empty($data['test_parameters'])) {
            $data['test_parameters'] = $parametersById->values()
                ->pluck('name')
                ->unique()
                ->implode(', ');
        }
        $parameterCodes = $parametersById->values()
            ->sortBy('code')
            ->pluck('code')
            ->implode(', ');

        $oldValues = $this->requestSnapshot($isoTestRequest);

        DB::transaction(function () use ($isoTestRequest, $data, $samples, $parametersById, $parameterCodes, $request) {
            $isoTestRequest->update($data);
            $keptIds = [];

            foreach ($samples as $sampleData) {
                $parameterIdsForSample = $sampleData['parameter_ids'];
                $sampleId = $sampleData['id'] ?? null;
                unset($sampleData['parameter_ids'], $sampleData['id']);

                if ($sampleId) {
                    $sample = $isoTestRequest->samples()->findOrFail($sampleId);
                    $sample->update($sampleData);
                } else {
                    // Kode sampel baru tetap dibuat sistem saat sampel ditambahkan.
                    $sampleData['sample_code'] = DocumentNumber::make('SMP', new IsoSample, 'sample_code');
                    $sample = $isoTestRequest->samples()->create($sampleData);
                    AuditLogger::log(
                        'iso_sample.created',
                        'Mendaftarkan sampel '.$sample->sample_code.' pada permohonan '.$isoTestRequest->request_number,
                        $sample,
                    );
                }
                $keptIds[] = $sample->id;

                // Susun ulang parameter dan rekaman uji sesuai pilihan terbaru.
                DB::table('iso_test_request_parameter')
                    ->where('iso_test_request_id', $isoTestRequest->id)
                    ->where('iso_sample_id', $sample->id)
                    ->delete();
                $sample->testRecords()->delete();

                foreach ($parameterIdsForSample as $parameterId) {
                    $parameter = $parametersById->get($parameterId);
                    if (! $parameter) {
                        continue;
                    }

                    $isoTestRequest->parameters()->attach($parameterId, ['iso_sample_id' => $sample->id]);

                    $method = $this->resolveTestMethod($parameter);
                    $testRecord = $sample->testRecords()->create([
                        'iso_test_method_id' => $method->id,
                        'status' => IsoTestRecord::STATUS_PENDING,
                    ]);
                    $testRecord->events()->create([
                        'action' => 'Rekaman uji direncanakan',
                        'description' => 'Rekaman dibuat dari parameter '.$parameter->code.' yang dipilih pada sampel '.$sample->sample_code.'. Metode dan bahan/reagen ditetapkan pada tahap kaji ulang.',
                        'user_id' => $request->user()->id,
                        'personnel_id' => $isoTestRequest->received_by_personnel_id,
                        'new_values' => [
                            'status' => IsoTestRecord::STATUS_PENDING,
                            'iso_test_parameter_id' => $parameter->id,
                            'iso_test_method_id' => $method->id,
                        ],
                    ]);
                }
            }

            foreach ($isoTestRequest->samples()->whereNotIn('id', $keptIds)->get() as $removedSample) {
                DB::table('iso_test_request_parameter')
                    ->where('iso_test_request_id', $isoTestRequest->id)
                    ->where('iso_sample_id', $removedSample->id)
                    ->delete();
                AuditLogger::log(
                    'iso_sample.deleted',
                    'Menghapus sampel '.$removedSample->sample_code.' dari permohonan '.$isoTestRequest->request_number,
                    $removedSample,
                );
                $removedSample->delete();
            }

            $this->logEvent(
                $isoTestRequest,
                'permohonan',
                'Draft permohonan diperbarui',
                'Data permohonan dan sampel diperbarui. Parameter uji: '.$parameterCodes.'.',
                $request,
                $isoTestRequest->received_by_personnel_id,
            );
        });

        AuditLogger::log(
            'iso_test_request.updated',
            'Memperbarui permohonan pengujian '.$isoTestRequest->request_number,
            $isoTestRequest,
            $oldValues,
            $this->requestSnapshot($isoTestRequest->fresh()),
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perubahan permohonan berhasil disimpan.']);

        return to_route('iso-17025.test-requests.show', $isoTestRequest);
    }

    /**
     * Mengajukan draft (atau permohonan yang dikembalikan) ke tahap berikutnya.
     */
    public function submit(Request $request, IsoTestRequest $isoTestRequest)
    {
        $this->abortIfReadOnlyPetugas($request, true);

        if (! $isoTestRequest->canBeSubmitted()) {
            return $this->invalidStage('Permohonan ini tidak berada pada tahap draft atau perbaikan.');
        }

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $nextStatus = $isoTestRequest->signed_form_path
            ? IsoTestRequest::STATUS_PENDING_REVIEW
            : IsoTestRequest::STATUS_AWAITING_SIGNATURE;

        $oldValues = $this->requestSnapshot($isoTestRequest);

        DB::transaction(function () use ($isoTestRequest, $data, $request, $nextStatus) {
            $isoTestRequest->update(['status' => $nextStatus]);
            $this->logEvent(
                $isoTestRequest,
                'permohonan',
                'Permohonan diajukan',
                $data['notes'] ?? 'Permohonan diajukan oleh Pelayanan Konsumen.',
                $request,
                $isoTestRequest->received_by_personnel_id,
            );
        });

        AuditLogger::log(
            'iso_test_request.submitted',
            'Mengajukan permohonan '.$isoTestRequest->request_number,
            $isoTestRequest,
            $oldValues,
            $this->requestSnapshot($isoTestRequest->fresh()),
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => $nextStatus === IsoTestRequest::STATUS_PENDING_REVIEW
            ? 'Permohonan diajukan kembali dan menunggu kaji ulang.'
            : 'Permohonan diajukan. Silakan unggah formulir bertanda tangan.']);

        return back();
    }

    /**
     * Formulir permohonan yang sudah ditandatangani pelanggan disimpan sebagai
     * arsip berversi dan menjadi syarat masuk ke tahap kaji ulang.
     */
    public function uploadSignedForm(Request $request, IsoTestRequest $isoTestRequest)
    {
        $this->abortIfReadOnlyPetugas($request, true);

        if (! $isoTestRequest->canUploadSignedForm()) {
            return $this->invalidStage('Formulir bertanda tangan hanya dapat diunggah sebelum kaji ulang.');
        }

        $data = $request->validate([
            'signed_form_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! $request->user()->isAdmin()) {
            $signerId = $this->authenticatedPersonnelId($request, 'pelayanan_konsumen');
        } else {
            $signerId = $isoTestRequest->received_by_personnel_id;
        }

        $oldValues = $this->requestSnapshot($isoTestRequest);
        $file = $data['signed_form_file'];
        $path = $file->store('iso-17025/formulir-bertanda-tangan', 'local');

        DB::transaction(function () use ($isoTestRequest, $path, $file, $data, $request, $signerId) {
            $isoTestRequest->update([
                'signed_form_path' => $path,
                'signed_form_original_name' => $file->getClientOriginalName(),
                'signed_form_uploaded_at' => now(),
                'signed_form_by_personnel_id' => $signerId,
                'status' => IsoTestRequest::STATUS_PENDING_REVIEW,
            ]);

            $this->archivePdf(
                $isoTestRequest,
                IsoRecordArchive::TYPE_SIGNED_FORM,
                $path,
                $file->getClientOriginalName(),
                $data['notes'] ?? 'Formulir permohonan yang telah ditandatangani pelanggan.',
            );

            $this->logEvent(
                $isoTestRequest,
                'permohonan',
                'Formulir bertanda tangan diunggah',
                $data['notes'] ?? 'Formulir permohonan bertanda tangan diterima dan diteruskan untuk kaji ulang.',
                $request,
                $signerId,
            );
        });

        AuditLogger::log(
            'iso_test_request.signed_form_uploaded',
            'Mengunggah formulir bertanda tangan '.$isoTestRequest->request_number,
            $isoTestRequest,
            $oldValues,
            $this->requestSnapshot($isoTestRequest->fresh()),
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Formulir bertanda tangan tersimpan. Permohonan menunggu kaji ulang.']);

        return back();
    }

    public function show(Request $request, IsoTestRequest $isoTestRequest): Response
    {
        $readOnly = ! $request->user()->isAdmin()
            && $this->actorPosition($request) === 'pelayanan_konsumen';

        $isoTestRequest->load([
            'creator:id,name',
            'receivedBy:id,name,position',
            'reviewer:id,name,position',
            'analyst:id,name,position',
            'lhuPreparedBy:id,name,position',
            'lhuApprover:id,name,position',
            'signedFormBy:id,name,position',
            'handoverBy:id,name,position',
            'parameters',
            'lhuAmendments.approver:id,name',
            'samples.commodity:id,name',
            'samples.parameters',
            'samples.samplingRegion:id,name,level,parent_id',
            'samples.samplingRegion.parent:id,name,level,parent_id',
            'samples.samplingRegion.parent.parent:id,name,level,parent_id',
            'samples.testRecords.method:id,code,name,revision',
            'events.user:id,name',
            'events.personnel:id,name',
            'archives.uploader:id,name',
        ]);

        return Inertia::render('iso-17025/test-requests/show', [
            'testRequest' => [
                'id' => $isoTestRequest->id,
                'request_number' => $isoTestRequest->request_number,
                'customer_name' => $isoTestRequest->customer_name,
                'customer_contact' => $isoTestRequest->customer_contact,
                'customer_address' => $isoTestRequest->customer_address,
                'samples' => $isoTestRequest->samples->map(fn (IsoSample $sample) => [
                    'id' => $sample->id,
                    'sample_code' => $sample->sample_code,
                    'sample_name' => $sample->sample_name,
                    'sample_type' => $sample->sample_type,
                    'sample_condition' => $sample->sample_condition,
                    'sample_count' => $sample->sample_count,
                    'commodity' => $sample->commodity?->name,
                    'sampling_location' => collect([
                        $sample->samplingRegion?->parent?->parent?->name,
                        $sample->samplingRegion?->parent?->name,
                        $sample->samplingRegion?->name,
                        $sample->sampling_location_detail,
                    ])->filter()->implode(', '),
                    'parameters' => $sample->parameters->map(fn (IsoTestParameter $parameter) => [
                        'id' => $parameter->id,
                        'pivot_id' => $parameter->pivot->id,
                        'code' => $parameter->code,
                        'name' => $parameter->name,
                        'unit' => $parameter->unit,
                        'method' => $parameter->method,
                        'instruction_number' => $parameter->instruction_number,
                        'work_form' => $parameter->work_form,
                        'analyst_personnel_id' => $parameter->pivot->analyst_personnel_id,
                        'analyst_name' => $parameter->pivot->analyst?->name,
                        'target_completion_on' => $parameter->pivot->target_completion_on?->format('Y-m-d'),
                    ])->values(),
                    'test_records' => $sample->testRecords->map(fn (IsoTestRecord $record) => [
                        'id' => $record->id,
                        'method' => $record->method->name,
                        'method_code' => $record->method->code,
                        'status' => $record->status,
                        'status_label' => IsoTestRecord::STATUSES[$record->status] ?? $record->status,
                    ])->values(),
                ])->values(),
                'received_on' => $isoTestRequest->received_on?->format('Y-m-d'),
                'target_completion_on' => $isoTestRequest->target_completion_on?->format('Y-m-d'),
                'test_method' => $isoTestRequest->test_method,
                'test_parameters' => $isoTestRequest->test_parameters,
                'parameters' => $isoTestRequest->parameters->map(fn (IsoTestParameter $parameter) => [
                    'id' => $parameter->id,
                    'pivot_id' => $parameter->pivot->id,
                    'sample_code' => $parameter->pivot->sample?->sample_code,
                    'sample_name' => $parameter->pivot->sample?->sample_name,
                    'code' => $parameter->code,
                    'name' => $parameter->name,
                    'unit' => $parameter->unit,
                    'method' => $parameter->method,
                    'instruction_number' => $parameter->instruction_number,
                    'work_form' => $parameter->work_form,
                    'analyst_personnel_id' => $parameter->pivot->analyst_personnel_id,
                    'analyst_name' => $parameter->pivot->analyst?->name,
                    'target_completion_on' => $parameter->pivot->target_completion_on?->format('Y-m-d'),
                ])->values(),
                'review_decision' => $isoTestRequest->review_decision,
                'decision_history' => $isoTestRequest->decision_history ?? [],
                'has_signed_form' => (bool) $isoTestRequest->signed_form_path,
                'signed_form_original_name' => $isoTestRequest->signed_form_original_name,
                'signed_form_uploaded_at' => $isoTestRequest->signed_form_uploaded_at?->toIso8601String(),
                'signed_form_by_name' => $isoTestRequest->signedFormBy?->name,
                'status' => $isoTestRequest->status,
                'status_label' => $isoTestRequest->status_label,
                'notes' => $isoTestRequest->notes,
                'received_by_name' => $isoTestRequest->receivedBy?->name,
                'reviewer_name' => $isoTestRequest->reviewer?->name,
                'reviewed_at' => $isoTestRequest->reviewed_at?->toIso8601String(),
                'review_notes' => $isoTestRequest->review_notes,
                'analyst_name' => $isoTestRequest->analyst?->name,
                'test_started_on' => $isoTestRequest->test_started_on?->format('Y-m-d'),
                'test_completed_on' => $isoTestRequest->test_completed_on?->format('Y-m-d'),
                'test_result' => $isoTestRequest->test_result,
                'lhu_number' => $isoTestRequest->lhu_number,
                'lhu_issued_on' => $isoTestRequest->lhu_issued_on?->format('Y-m-d'),
                'lhu_conclusion' => $isoTestRequest->lhu_conclusion,
                'lhu_notes' => $isoTestRequest->lhu_notes,
                'lhu_prepared_by_name' => $isoTestRequest->lhuPreparedBy?->name,
                'lhu_revision' => $isoTestRequest->lhu_revision,
                'lhu_amendment_reason' => $isoTestRequest->lhu_amendment_reason,
                'lhu_approved_by_name' => $isoTestRequest->lhuApprover?->name,
                'lhu_approved_at' => $isoTestRequest->lhu_approved_at?->toIso8601String(),
                'lhu_approval_notes' => $isoTestRequest->lhu_approval_notes,
                'lhu_amendments' => $isoTestRequest->lhuAmendments->map(fn (IsoLhuAmendment $amendment) => [
                    'id' => $amendment->id,
                    'amendment_number' => $amendment->amendment_number,
                    'lhu_number' => $amendment->lhu_number,
                    'previous_lhu_number' => $amendment->previous_lhu_number,
                    'reason' => $amendment->reason,
                    'original_name' => $amendment->original_name,
                    'created_at' => $amendment->created_at?->toIso8601String(),
                    'download_url' => route('iso-17025.test-requests.lhu.amendment.download', [$isoTestRequest, $amendment]),
                ])->values(),
                'has_lhu_file' => (bool) $isoTestRequest->lhu_file_path,
                'lhu_file_url' => $isoTestRequest->lhu_file_path
                    ? route('iso-17025.test-requests.lhu.download', $isoTestRequest)
                    : null,
                'handover_on' => $isoTestRequest->handover_on?->format('Y-m-d'),
                'handover_recipient' => $isoTestRequest->handover_recipient,
                'handover_method' => $isoTestRequest->handover_method,
                'handover_notes' => $isoTestRequest->handover_notes,
                'has_handover_receipt' => (bool) $isoTestRequest->handover_receipt_path,
                'handover_receipt_original_name' => $isoTestRequest->handover_receipt_original_name,
                'handover_by_name' => $isoTestRequest->handoverBy?->name,
                'completed_at' => $isoTestRequest->completed_at?->toIso8601String(),
                'created_by_name' => $isoTestRequest->creator?->name,
                'created_at' => $isoTestRequest->created_at?->toIso8601String(),
                'can_submit' => ! $readOnly && $isoTestRequest->canBeSubmitted(),
                'can_edit' => ! $readOnly && $isoTestRequest->canBeEdited(),
                'edit_url' => route('iso-17025.test-requests.edit', $isoTestRequest),
                'can_upload_signed_form' => ! $readOnly && $isoTestRequest->canUploadSignedForm(),
                'can_review' => ! $readOnly && $isoTestRequest->canBeReviewed(),
                'can_assign_parameters' => ! $readOnly && $isoTestRequest->status === IsoTestRequest::STATUS_REVIEWED,
                'can_start_test' => ! $readOnly && $isoTestRequest->canStartTest(),
                'can_complete_test' => ! $readOnly
                    && $isoTestRequest->canCompleteTest()
                    && $isoTestRequest->samples->every(fn (IsoSample $sample) => $sample->testRecords->isEmpty()),
                'has_test_records' => $isoTestRequest->samples->contains(fn (IsoSample $sample) => $sample->testRecords->isNotEmpty()),
                'can_issue_lhu' => ! $readOnly && $isoTestRequest->canIssueLhu(),
                'can_prepare_lhu' => ! $readOnly && $isoTestRequest->canPrepareLhu(),
                'can_submit_lhu' => ! $readOnly && $isoTestRequest->canSubmitLhuForApproval(),
                'can_approve_lhu' => ! $readOnly && $isoTestRequest->canApproveLhu(),
                'can_amend_lhu' => ! $readOnly && $isoTestRequest->canAmendLhu(),
                'can_handover' => $isoTestRequest->canBeHandedOver(),
                'can_complete' => ! $readOnly && $isoTestRequest->canBeCompleted(),
                'print_lhu_draft_url' => route('iso-17025.test-requests.lhu.draft.print', $isoTestRequest),
                'print_lhu_url' => route('iso-17025.test-requests.lhu.print', $isoTestRequest),
                'print_lhu_receipt_url' => route('iso-17025.test-requests.lhu.receipt.print', $isoTestRequest),
                'print_lhu_combined_url' => route('iso-17025.test-requests.lhu.combined.print', $isoTestRequest),
                'print_labels_url' => route('iso-17025.test-requests.labels.print', $isoTestRequest),
                'print_request_form_url' => route('iso-17025.test-requests.request-form.print', $isoTestRequest),
                'print_request_form_with_labels_url' => route('iso-17025.test-requests.request-form-labels.print', $isoTestRequest),
                'can_archive' => ! $readOnly
                    && ($request->user()->isAdmin() || $this->actorPosition($request) === 'koordinator_administrasi'),
                'archives' => $isoTestRequest->archives->map(fn (IsoRecordArchive $archive) => [
                    'id' => $archive->id,
                    'record_type' => $archive->record_type,
                    'type_label' => $archive->type_label,
                    'version' => $archive->version,
                    'original_name' => $archive->original_name,
                    'file_size' => $archive->file_size,
                    'notes' => $archive->notes,
                    'uploaded_by_name' => $archive->uploader?->name,
                    'uploaded_at' => $archive->created_at?->toIso8601String(),
                    'download_url' => route('iso-17025.record-archives.download', $archive),
                ])->values(),
                'signed_form_download_url' => $isoTestRequest->signed_form_path
                    ? route('iso-17025.test-requests.signed-form.download', $isoTestRequest)
                    : null,
                'archive_upload_urls' => [
                    IsoRecordArchive::TYPE_SIGNED_FORM => route('iso-17025.test-requests.archives.store', [$isoTestRequest, IsoRecordArchive::TYPE_SIGNED_FORM]),
                    IsoRecordArchive::TYPE_LHU => route('iso-17025.test-requests.archives.store', [$isoTestRequest, IsoRecordArchive::TYPE_LHU]),
                    IsoRecordArchive::TYPE_RECEIPT => route('iso-17025.test-requests.archives.store', [$isoTestRequest, IsoRecordArchive::TYPE_RECEIPT]),
                    IsoRecordArchive::TYPE_HANDOVER_PROOF => route('iso-17025.test-requests.archives.store', [$isoTestRequest, IsoRecordArchive::TYPE_HANDOVER_PROOF]),
                ],
            ],
            'isReadOnly' => $readOnly,
            'actorPosition' => $this->actorPosition($request),
            'events' => $isoTestRequest->events->map(fn (IsoTestRequestEvent $event) => [
                'id' => $event->id,
                'stage' => $event->stage,
                'action' => $event->action,
                'description' => $event->description,
                'decision' => $event->decision,
                'old_values' => $event->old_values,
                'new_values' => $event->new_values,
                'user_name' => $event->user?->name,
                'personnel_name' => $event->personnel?->name,
                'created_at' => $event->created_at?->toIso8601String(),
            ])->values(),
            'personnel' => $this->personnelOptions(),
        ]);
    }

    public function review(Request $request, IsoTestRequest $isoTestRequest)
    {
        $this->abortIfReadOnlyPetugas($request);

        if (! $isoTestRequest->canBeReviewed()) {
            return $this->invalidStage('Permohonan ini tidak berada pada tahap kaji ulang.');
        }

        $data = $request->validate([
            'decision' => ['required', Rule::in(['terima', 'disetujui', 'dikembalikan', 'tidak_dapat_dilaksanakan', 'tolak'])],
            'reviewer_personnel_id' => [
                'required',
                Rule::exists('iso_personnel', 'id')->where('position', 'koordinator_teknis'),
            ],
            'review_notes' => [
                'nullable',
                'string',
                'max:3000',
                Rule::requiredIf(fn () => in_array($request->input('decision'), ['dikembalikan', 'tidak_dapat_dilaksanakan', 'tolak'], true)),
            ],
        ]);
        if (! $request->user()->isAdmin()) {
            $data['reviewer_personnel_id'] = $this->authenticatedPersonnelId($request, 'koordinator_teknis');
        }

        $decision = $data['decision'] === 'terima' ? 'disetujui' : $data['decision'];
        $status = match ($decision) {
            'disetujui' => IsoTestRequest::STATUS_REVIEWED,
            'dikembalikan' => IsoTestRequest::STATUS_NEEDS_REQUEST_REVISION,
            'tidak_dapat_dilaksanakan' => IsoTestRequest::STATUS_CANNOT_PERFORM,
            default => IsoTestRequest::STATUS_REJECTED,
        };
        $decisionLabel = IsoTestRequest::STATUSES[$status];
        $oldValues = $this->requestSnapshot($isoTestRequest);

        DB::transaction(function () use ($isoTestRequest, $data, $request, $status, $decision, $decisionLabel, $oldValues) {
            $history = $isoTestRequest->decision_history ?? [];
            $history[] = [
                'stage' => 'kaji_ulang',
                'decision' => $decision,
                'label' => $decisionLabel,
                'notes' => $data['review_notes'] ?? null,
                'reviewer_personnel_id' => $data['reviewer_personnel_id'],
                'decided_at' => now()->toIso8601String(),
            ];

            $isoTestRequest->update([
                'status' => $status,
                'review_decision' => $decision,
                'reviewer_personnel_id' => $data['reviewer_personnel_id'],
                'reviewed_at' => now(),
                'review_notes' => $data['review_notes'] ?? null,
                'decision_history' => $history,
            ]);

            $this->logEvent(
                $isoTestRequest,
                'kaji_ulang',
                'Kaji ulang: '.$decisionLabel,
                $data['review_notes'] ?? null,
                $request,
                $data['reviewer_personnel_id'],
                $decision,
                $oldValues,
                $this->requestSnapshot($isoTestRequest->fresh()),
            );
        });

        AuditLogger::log(
            'iso_test_request.reviewed',
            'Kaji ulang '.$isoTestRequest->request_number.': '.$decisionLabel,
            $isoTestRequest,
            $oldValues,
            $this->requestSnapshot($isoTestRequest->fresh()),
        );
        Inertia::flash('toast', [
            'type' => $decision === 'disetujui' ? 'success' : 'info',
            'message' => 'Kaji ulang selesai: '.$decisionLabel.'.',
        ]);

        return back();
    }

    /**
     * Penunjukan analis dan target penyelesaian untuk setiap parameter uji.
     */
    public function assignParameters(Request $request, IsoTestRequest $isoTestRequest)
    {
        $this->abortIfReadOnlyPetugas($request);

        if ($isoTestRequest->status !== IsoTestRequest::STATUS_REVIEWED) {
            return $this->invalidStage('Penunjukan analis hanya dapat dilakukan setelah kaji ulang disetujui.');
        }

        $data = $request->validate([
            'assignments' => ['required', 'array', 'min:1'],
            'assignments.*.pivot_id' => ['nullable', 'integer'],
            'assignments.*.parameter_id' => ['required', 'integer'],
            'assignments.*.analyst_personnel_id' => [
                'required',
                'integer',
                Rule::exists('iso_personnel', 'id')->where('position', 'analis'),
            ],
            'assignments.*.target_completion_on' => ['nullable', 'date'],
        ]);

        $attachedIds = $isoTestRequest->parameters()->pluck('iso_test_parameters.id')->all();

        DB::transaction(function () use ($isoTestRequest, $data, $request, $attachedIds) {
            foreach ($data['assignments'] as $assignment) {
                abort_unless(in_array((int) $assignment['parameter_id'], $attachedIds, true), 422, 'Parameter tidak terdaftar pada permohonan ini.');

                $values = [
                    'analyst_personnel_id' => $assignment['analyst_personnel_id'],
                    'target_completion_on' => $assignment['target_completion_on'] ?? null,
                ];

                if (! empty($assignment['pivot_id'])) {
                    DB::table('iso_test_request_parameter')
                        ->where('id', $assignment['pivot_id'])
                        ->where('iso_test_request_id', $isoTestRequest->id)
                        ->update($values);
                } else {
                    $isoTestRequest->parameters()->updateExistingPivot($assignment['parameter_id'], $values);
                }
            }

            $this->logEvent(
                $isoTestRequest,
                'kaji_ulang',
                'Analis dan target parameter ditetapkan',
                'Penunjukan analis per parameter uji dan target penyelesaian disimpan.',
                $request,
                $data['assignments'][0]['analyst_personnel_id'] ?? null,
            );
        });

        AuditLogger::log(
            'iso_test_request.parameters_assigned',
            'Menetapkan analis per parameter untuk '.$isoTestRequest->request_number,
            $isoTestRequest,
            [],
            $data['assignments'],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Penunjukan analis dan target penyelesaian berhasil disimpan.']);

        return back();
    }

    public function startTest(Request $request, IsoTestRequest $isoTestRequest)
    {
        $this->abortIfReadOnlyPetugas($request);

        if (! $isoTestRequest->canStartTest()) {
            return $this->invalidStage('Pengujian hanya dapat dimulai setelah kaji ulang disetujui.');
        }

        $data = $request->validate([
            'analyst_personnel_id' => [
                'required',
                Rule::exists('iso_personnel', 'id')->where('position', 'analis'),
            ],
            'test_started_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if (! $request->user()->isAdmin()) {
            $data['analyst_personnel_id'] = $this->authenticatedPersonnelId($request, 'analis');
        }

        $assignmentsByMethod = $isoTestRequest->parameters()
            ->get()
            ->filter(fn ($parameter) => $parameter->pivot->analyst_personnel_id && $parameter->method)
            ->mapWithKeys(fn ($parameter) => [mb_strtolower($parameter->method) => (int) $parameter->pivot->analyst_personnel_id]);
        $oldValues = $this->requestSnapshot($isoTestRequest);

        DB::transaction(function () use ($isoTestRequest, $data, $request, $assignmentsByMethod) {
            $isoTestRequest->update([
                'status' => IsoTestRequest::STATUS_TESTING,
                'analyst_personnel_id' => $data['analyst_personnel_id'],
                'test_started_on' => $data['test_started_on'],
            ]);

            $isoTestRequest->samples()
                ->with('testRecords.method')
                ->get()
                ->flatMap(fn (IsoSample $sample) => $sample->testRecords)
                ->each(function (IsoTestRecord $record) use ($data, $request, $assignmentsByMethod) {
                    $analystId = $assignmentsByMethod[mb_strtolower((string) $record->method?->name)]
                        ?? $data['analyst_personnel_id'];

                    $record->update([
                        'analyst_personnel_id' => $analystId,
                        'tested_on' => $data['test_started_on'],
                    ]);

                    $record->events()->create([
                        'action' => 'Analis ditugaskan',
                        'description' => 'Analis dan tanggal mulai ditetapkan pada permulaan pengujian.',
                        'new_values' => [
                            'analyst_personnel_id' => $analystId,
                            'tested_on' => $data['test_started_on'],
                        ],
                        'user_id' => $request->user()->id,
                        'personnel_id' => $analystId,
                    ]);
                });

            $this->logEvent(
                $isoTestRequest,
                'pengujian',
                'Pengujian dimulai',
                $data['notes'] ?? null,
                $request,
                $data['analyst_personnel_id'],
            );
        });

        AuditLogger::log(
            'iso_test_request.test_started',
            'Memulai pengujian '.$isoTestRequest->request_number,
            $isoTestRequest,
            $oldValues,
            $this->requestSnapshot($isoTestRequest->fresh()),
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pelaksanaan pengujian dimulai.']);

        return back();
    }

    public function completeTest(Request $request, IsoTestRequest $isoTestRequest)
    {
        $this->abortIfReadOnlyPetugas($request);

        if (! $isoTestRequest->canCompleteTest()) {
            return $this->invalidStage('Pengujian belum dimulai atau sudah diselesaikan.');
        }

        if ($isoTestRequest->samples()->whereHas('testRecords')->exists()) {
            return $this->invalidStage('Hasil pengujian harus dicatat, diverifikasi, dan disetujui melalui Rekaman Pengujian.');
        }

        $startedOn = $isoTestRequest->test_started_on?->format('Y-m-d') ?? today()->format('Y-m-d');
        $oldValues = $this->requestSnapshot($isoTestRequest);

        $data = $request->validate([
            'test_completed_on' => ['required', 'date', 'after_or_equal:'.$startedOn],
            'test_result' => ['required', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($isoTestRequest, $data, $request) {
            $isoTestRequest->update([
                'status' => IsoTestRequest::STATUS_TESTED,
                'test_completed_on' => $data['test_completed_on'],
                'test_result' => $data['test_result'],
            ]);

            $this->logEvent(
                $isoTestRequest,
                'pengujian',
                'Pengujian selesai',
                $data['notes'] ?? 'Hasil pengujian telah dicatat.',
                $request,
                $isoTestRequest->analyst_personnel_id,
            );
        });

        AuditLogger::log(
            'iso_test_request.test_completed',
            'Menyelesaikan pengujian '.$isoTestRequest->request_number,
            $isoTestRequest,
            $oldValues,
            $this->requestSnapshot($isoTestRequest->fresh()),
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hasil pengujian tersimpan. LHU dapat disiapkan.']);

        return back();
    }

    /**
     * Draft LHU disiapkan Administrasi Laboratorium dari data permohonan yang
     * hasil pengujiannya telah disetujui.
     */
    public function prepareLhu(Request $request, IsoTestRequest $isoTestRequest)
    {
        $this->abortIfReadOnlyPetugas($request);

        if (! $isoTestRequest->canPrepareLhu()) {
            return $this->invalidStage('Draft LHU hanya dapat disiapkan setelah hasil pengujian disetujui.');
        }

        $data = $request->validate([
            'lhu_number' => ['nullable', 'string', 'max:80', Rule::unique('iso_test_requests', 'lhu_number')->ignore($isoTestRequest->id)],
            'lhu_conclusion' => ['required', 'string', 'max:5000'],
            'lhu_notes' => ['nullable', 'string', 'max:3000'],
            'lhu_prepared_by_personnel_id' => [
                'required',
                Rule::exists('iso_personnel', 'id')->where('position', 'koordinator_administrasi'),
            ],
        ]);
        if (! $request->user()->isAdmin()) {
            $data['lhu_prepared_by_personnel_id'] = $this->authenticatedPersonnelId($request, 'koordinator_administrasi');
        }
        if (empty($data['lhu_number'])) {
            $data['lhu_number'] = DocumentNumber::make('LHU', new IsoTestRequest, 'lhu_number', 'lhu_issued_on');
        }

        $oldValues = $this->requestSnapshot($isoTestRequest);
        $data['status'] = IsoTestRequest::STATUS_AWAITING_LHU;

        DB::transaction(function () use ($isoTestRequest, $data, $request, $oldValues) {
            $isoTestRequest->update($data);
            $this->logEvent(
                $isoTestRequest,
                'lhu',
                'Draft LHU disiapkan',
                'Draft LHU '.$data['lhu_number'].' disiapkan oleh Administrasi Laboratorium.',
                $request,
                $data['lhu_prepared_by_personnel_id'],
                'draft_lhu',
                $oldValues,
                $this->requestSnapshot($isoTestRequest->fresh()),
            );
        });

        AuditLogger::log('iso_test_request.lhu_drafted', 'Menyiapkan draft LHU '.$data['lhu_number'], $isoTestRequest, $oldValues, $this->requestSnapshot($isoTestRequest->fresh()));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Draft LHU tersimpan. Cetak draft untuk ditinjau sebelum pengesahan.']);

        return back();
    }

    public function submitLhuForApproval(Request $request, IsoTestRequest $isoTestRequest)
    {
        $this->abortIfReadOnlyPetugas($request);

        if (! $isoTestRequest->canSubmitLhuForApproval()) {
            return $this->invalidStage('Draft LHU belum disiapkan atau sudah dikirim untuk pengesahan.');
        }

        abort_unless(
            ! $isoTestRequest->samples()->whereHas('testRecords', fn ($query) => $query->where('status', '!=', IsoTestRecord::STATUS_APPROVED))->exists(),
            422,
            'Seluruh hasil pengujian harus disetujui sebelum LHU diajukan.',
        );

        $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $oldValues = $this->requestSnapshot($isoTestRequest);

        DB::transaction(function () use ($isoTestRequest, $request, $oldValues) {
            $isoTestRequest->update(['status' => IsoTestRequest::STATUS_LHU_PENDING_APPROVAL]);
            $this->logEvent(
                $isoTestRequest,
                'lhu',
                'LHU diajukan untuk pengesahan',
                'Draft LHU '.$isoTestRequest->lhu_number.' diajukan kepada Kepala Laboratorium.',
                $request,
                $isoTestRequest->lhu_prepared_by_personnel_id,
                'submit_lhu',
                $oldValues,
                $this->requestSnapshot($isoTestRequest->fresh()),
            );
        });

        AuditLogger::log('iso_test_request.lhu_submitted', 'Mengajukan LHU '.$isoTestRequest->lhu_number.' untuk pengesahan', $isoTestRequest, $oldValues, $this->requestSnapshot($isoTestRequest->fresh()));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'LHU diajukan untuk pengesahan Kepala Laboratorium.']);

        return back();
    }

    /**
     * Pengesahan final oleh Kepala Laboratorium. Berkas PDF final dapat
     * diunggah pada tahap ini dan tidak dapat ditimpa oleh proses biasa.
     */
    public function approveLhu(Request $request, IsoTestRequest $isoTestRequest)
    {
        if (! $isoTestRequest->canApproveLhu()) {
            return $this->invalidStage('LHU tidak berada pada tahap pengesahan.');
        }

        $data = $request->validate([
            'approved_by_personnel_id' => [
                'required',
                Rule::exists('iso_personnel', 'id')
                    ->where('position', 'kepala_laboratorium')
                    ->where('is_active', true),
            ],
            'lhu_approval_notes' => ['nullable', 'string', 'max:3000'],
            'lhu_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);
        if (! $request->user()->isAdmin()) {
            $data['approved_by_personnel_id'] = $this->authenticatedPersonnelId($request, 'kepala_laboratorium');
        }

        $oldValues = $this->requestSnapshot($isoTestRequest);

        DB::transaction(function () use ($isoTestRequest, $data, $request, $oldValues) {
            if ($request->hasFile('lhu_file')) {
                $file = $request->file('lhu_file');
                $path = $file->store('iso-17025/lhu', 'local');
                $isoTestRequest->update([
                    'lhu_file_path' => $path,
                    'lhu_original_name' => $file->getClientOriginalName(),
                ]);
                $this->archivePdf($isoTestRequest, IsoRecordArchive::TYPE_LHU, $path, $file->getClientOriginalName(), 'LHU final hasil pengesahan Kepala Laboratorium.');
            }

            $isoTestRequest->update([
                'status' => IsoTestRequest::STATUS_LHU_ISSUED,
                'lhu_issued_on' => $isoTestRequest->lhu_issued_on ?? now(),
                'lhu_approved_by_personnel_id' => $data['approved_by_personnel_id'],
                'lhu_approved_at' => now(),
                'lhu_approval_notes' => $data['lhu_approval_notes'] ?? null,
            ]);

            $this->logEvent(
                $isoTestRequest,
                'lhu',
                'LHU disetujui dan diterbitkan',
                'LHU '.$isoTestRequest->lhu_number.' disetujui oleh Kepala Laboratorium.',
                $request,
                $data['approved_by_personnel_id'],
                'approve_lhu',
                $oldValues,
                $this->requestSnapshot($isoTestRequest->fresh()),
            );
        });

        AuditLogger::log('iso_test_request.lhu_approved', 'Mengesahkan LHU '.$isoTestRequest->lhu_number, $isoTestRequest, $oldValues, $this->requestSnapshot($isoTestRequest->fresh()));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'LHU disetujui dan diterbitkan.']);

        return back();
    }

    /**
     * Koreksi LHU final dilakukan dengan menerbitkan amandemen/versi baru,
     * bukan menimpa berkas atau nomor LHU sebelumnya.
     */
    public function amendLhu(Request $request, IsoTestRequest $isoTestRequest)
    {
        $this->abortIfReadOnlyPetugas($request);

        if (! $isoTestRequest->canAmendLhu()) {
            return $this->invalidStage('Amandemen hanya dapat dilakukan pada LHU yang sudah terbit.');
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'lhu_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $file = $request->file('lhu_file');
        $path = $file->store('iso-17025/lhu/amandemen', 'local');
        $nextNumber = (int) $isoTestRequest->lhuAmendments()->max('amendment_number') + 1;
        $amendedNumber = $isoTestRequest->lhu_number.'-A'.$nextNumber;

        DB::transaction(function () use ($isoTestRequest, $data, $path, $file, $nextNumber, $amendedNumber, $request) {
            IsoLhuAmendment::create([
                'iso_test_request_id' => $isoTestRequest->id,
                'amendment_number' => $nextNumber,
                'previous_lhu_number' => $isoTestRequest->lhu_number,
                'lhu_number' => $amendedNumber,
                'reason' => $data['reason'],
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'sha256' => hash_file('sha256', $file->getRealPath()),
                'created_by' => $request->user()->id,
            ]);

            $isoTestRequest->update([
                'lhu_revision' => $nextNumber + 1,
                'lhu_number' => $amendedNumber,
                'lhu_amendment_reason' => $data['reason'],
            ]);

            $this->archivePdf($isoTestRequest, IsoRecordArchive::TYPE_LHU, $path, $file->getClientOriginalName(), 'Amandemen '.$nextNumber.': '.$data['reason']);
            $this->logEvent(
                $isoTestRequest,
                'lhu',
                'LHU diamandemen',
                'Amandemen '.$nextNumber.' ('.$amendedNumber.'): '.$data['reason'],
                $request,
                $isoTestRequest->lhu_approved_by_personnel_id,
            );
        });

        AuditLogger::log('iso_test_request.lhu_amended', 'Menerbitkan amandemen '.$amendedNumber, $isoTestRequest, [], [
            'amendment_number' => $nextNumber,
            'reason' => $data['reason'],
            'previous_lhu_number' => $isoTestRequest->getOriginal('lhu_number'),
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Amandemen LHU berhasil diterbitkan dan versi sebelumnya tetap tersimpan.']);

        return back();
    }

    public function issueLhu(Request $request, IsoTestRequest $isoTestRequest)
    {
        // P0.1: jalur legacy sengaja dinonaktifkan. Metode dipertahankan hanya
        // sebagai catatan historis dan menolak semua pemanggilan, termasuk
        // pemanggilan internal, agar tidak ada publish tanpa pengesahan.
        abort(404, 'Jalur penerbitan LHU singkat sudah dinonaktifkan.');

        $this->abortIfReadOnlyPetugas($request);

        if (! $isoTestRequest->canIssueLhu()) {
            return $this->invalidStage('LHU hanya dapat diterbitkan setelah pengujian selesai.');
        }

        $data = $request->validate([
            'lhu_number' => ['nullable', 'string', 'max:80', Rule::unique('iso_test_requests', 'lhu_number')->ignore($isoTestRequest->id)],
            'lhu_issued_on' => ['required', 'date'],
            'lhu_conclusion' => ['required', 'string', 'max:5000'],
            'lhu_notes' => ['nullable', 'string', 'max:3000'],
            'lhu_prepared_by_personnel_id' => [
                'required',
                Rule::exists('iso_personnel', 'id')->where('position', 'koordinator_administrasi'),
            ],
            'lhu_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);
        if (! $request->user()->isAdmin()) {
            $data['lhu_prepared_by_personnel_id'] = $this->authenticatedPersonnelId($request, 'koordinator_administrasi');
        }

        $oldValues = $this->requestSnapshot($isoTestRequest);

        if ($request->hasFile('lhu_file')) {
            $file = $request->file('lhu_file');
            $data['lhu_file_path'] = $file->store('iso-17025/lhu', 'local');
            $data['lhu_original_name'] = $file->getClientOriginalName();
        }

        unset($data['lhu_file']);

        if (empty($data['lhu_number'])) {
            $data['lhu_number'] = DocumentNumber::make('LHU', new IsoTestRequest, 'lhu_number', 'lhu_issued_on');
        }

        $data['status'] = IsoTestRequest::STATUS_LHU_ISSUED;

        DB::transaction(function () use ($isoTestRequest, $data, $request) {
            $isoTestRequest->update($data);

            $this->logEvent(
                $isoTestRequest,
                'lhu',
                'LHU diterbitkan',
                'LHU '.$data['lhu_number'].' diterbitkan.',
                $request,
                $data['lhu_prepared_by_personnel_id'],
            );
        });

        AuditLogger::log(
            'iso_test_request.lhu_issued',
            'Menerbitkan LHU '.$data['lhu_number'].' untuk '.$isoTestRequest->request_number,
            $isoTestRequest,
            $oldValues,
            $this->requestSnapshot($isoTestRequest->fresh()),
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'LHU berhasil diterbitkan dan siap diserahkan.']);

        return back();
    }

    public function handover(Request $request, IsoTestRequest $isoTestRequest)
    {
        // Penyerahan LHU menjadi tugas Pelayanan Konsumen, sehingga tahap ini
        // merupakan pengecualian dari pembatasan "hanya memantau".
        $this->abortIfReadOnlyPetugas($request, true);

        if (! $isoTestRequest->canBeHandedOver()) {
            return $this->invalidStage('LHU belum diterbitkan atau sudah diserahkan.');
        }

        $data = $request->validate([
            'handover_on' => ['required', 'date'],
            'handover_recipient' => ['required', 'string', 'max:255'],
            'handover_method' => ['nullable', Rule::in(['langsung', 'elektronik'])],
            'handover_by_personnel_id' => [
                'required',
                Rule::exists('iso_personnel', 'id')->where('position', 'pelayanan_konsumen'),
            ],
            'handover_notes' => ['nullable', 'string', 'max:3000'],
            'handover_receipt_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);
        if (! $request->user()->isAdmin()) {
            $data['handover_by_personnel_id'] = $this->authenticatedPersonnelId($request, 'pelayanan_konsumen');
        }

        $receipt = $request->file('handover_receipt_file');
        unset($data['handover_receipt_file']);
        $data['handover_method'] ??= 'langsung';
        $oldValues = $this->requestSnapshot($isoTestRequest);

        DB::transaction(function () use ($isoTestRequest, $data, $request, $receipt, $oldValues) {
            if ($receipt) {
                $path = $receipt->store('iso-17025/bukti-penyerahan', 'local');
                $data['handover_receipt_path'] = $path;
                $data['handover_receipt_original_name'] = $receipt->getClientOriginalName();
            }

            $data['status'] = IsoTestRequest::STATUS_HANDED_OVER;
            $isoTestRequest->update($data);

            if ($receipt) {
                $this->archivePdf($isoTestRequest, IsoRecordArchive::TYPE_HANDOVER_PROOF, $data['handover_receipt_path'], $data['handover_receipt_original_name'], 'Bukti penyerahan LHU ('.$data['handover_method'].').');
            }

            $this->logEvent(
                $isoTestRequest,
                'serah_terima',
                'LHU diserahkan',
                'LHU '.$isoTestRequest->lhu_number.' diserahkan kepada '.$data['handover_recipient'].' secara '.$data['handover_method'].'.',
                $request,
                $data['handover_by_personnel_id'],
                'handover',
                $oldValues,
                $this->requestSnapshot($isoTestRequest->fresh()),
            );
        });

        AuditLogger::log('iso_test_request.handed_over', 'Menyerahkan LHU '.$isoTestRequest->lhu_number.' kepada '.$data['handover_recipient'], $isoTestRequest, $oldValues, $this->requestSnapshot($isoTestRequest->fresh()));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Serah terima LHU berhasil dicatat.']);

        return back();
    }

    /**
     * Penutupan permohonan setelah bukti penyerahan lengkap.
     */
    public function complete(Request $request, IsoTestRequest $isoTestRequest)
    {
        $this->abortIfReadOnlyPetugas($request);

        if (! $isoTestRequest->canBeCompleted()) {
            return $this->invalidStage('Permohonan hanya dapat diselesaikan setelah LHU diserahkan.');
        }

        $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $oldValues = $this->requestSnapshot($isoTestRequest);

        DB::transaction(function () use ($isoTestRequest, $request, $oldValues) {
            $isoTestRequest->update([
                'status' => IsoTestRequest::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            $this->logEvent(
                $isoTestRequest,
                'serah_terima',
                'Permohonan selesai',
                'Permohonan dinyatakan selesai setelah LHU diserahkan.',
                $request,
                $isoTestRequest->handover_by_personnel_id,
                'complete',
                $oldValues,
                $this->requestSnapshot($isoTestRequest->fresh()),
            );
        });

        AuditLogger::log('iso_test_request.completed', 'Menyelesaikan permohonan '.$isoTestRequest->request_number, $isoTestRequest, $oldValues, $this->requestSnapshot($isoTestRequest->fresh()));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permohonan dinyatakan selesai dan arsip lengkap.']);

        return back();
    }

    /**
     * Label sampel dicetak setelah permohonan diajukan dan sebelum sampel
     * fisik diserahkan kepada Koordinator Teknis untuk kaji ulang.
     */
    public function printSampleLabels(Request $request, IsoTestRequest $isoTestRequest)
    {
        abort_unless(IsoAuthorization::canAccessRequest($request->user(), $isoTestRequest, 'request'), 403);
        abort_unless(
            in_array($isoTestRequest->status, [
                IsoTestRequest::STATUS_DRAFT,
                IsoTestRequest::STATUS_AWAITING_SIGNATURE,
                IsoTestRequest::STATUS_PENDING_REVIEW,
                IsoTestRequest::STATUS_NEEDS_REQUEST_REVISION,
            ], true),
            404,
        );

        return view('print.sample-labels', [
            'testRequest' => $this->loadRequestPrintRelations($isoTestRequest),
        ]);
    }

    /**
     * Formulir permohonan dicetak untuk diserahkan dan ditandatangani pelanggan.
     */
    public function printRequestForm(Request $request, IsoTestRequest $isoTestRequest)
    {
        abort_unless(IsoAuthorization::canAccessRequest($request->user(), $isoTestRequest, 'request'), 403);

        return view('print.request-form', [
            'testRequest' => $this->loadRequestPrintRelations($isoTestRequest),
        ]);
    }

    /**
     * Formulir permohonan disertai label sampel dalam satu sesi cetak.
     * Tersedia sejak permohonan masih draft sampai kaji ulang selesai,
     * mengikuti tombol yang ditampilkan pada halaman detail permohonan.
     */
    public function printRequestFormWithLabels(Request $request, IsoTestRequest $isoTestRequest)
    {
        abort_unless(IsoAuthorization::canAccessRequest($request->user(), $isoTestRequest, 'request'), 403);
        abort_unless(in_array($isoTestRequest->status, [
            IsoTestRequest::STATUS_DRAFT,
            IsoTestRequest::STATUS_AWAITING_SIGNATURE,
            IsoTestRequest::STATUS_PENDING_REVIEW,
            IsoTestRequest::STATUS_NEEDS_REQUEST_REVISION,
            IsoTestRequest::STATUS_REVIEWED,
        ], true), 404);

        return view('print.request-form-with-labels', [
            'testRequest' => $this->loadRequestPrintRelations($isoTestRequest),
        ]);
    }

    private function loadRequestPrintRelations(IsoTestRequest $isoTestRequest): IsoTestRequest
    {
        $isoTestRequest->load([
            'receivedBy:id,name,position',
            'reviewer:id,name,position',
            'samples.commodity:id,name',
            'samples.samplingRegion.parent.parent:id,name,level,parent_id',
        ]);

        return $isoTestRequest;
    }

    public function printLhu(Request $request, IsoTestRequest $isoTestRequest)
    {
        abort_unless(IsoAuthorization::canAccessRequest($request->user(), $isoTestRequest, 'lhu'), 403);
        $this->abortUnlessLhuIssued($isoTestRequest);

        return view('print.lhu', [
            'testRequest' => $this->loadLhuPrintRelations($isoTestRequest),
        ]);
    }

    /**
     * Draft LHU dapat dicetak untuk ditinjau sebelum pengesahan final.
     */
    public function printLhuDraft(Request $request, IsoTestRequest $isoTestRequest)
    {
        abort_unless(IsoAuthorization::canAccessRequest($request->user(), $isoTestRequest, 'lhu'), 403);
        abort_unless(in_array($isoTestRequest->status, [
            IsoTestRequest::STATUS_TESTED,
            IsoTestRequest::STATUS_AWAITING_LHU,
            IsoTestRequest::STATUS_LHU_PENDING_APPROVAL,
        ], true), 404);

        return view('print.lhu', [
            'testRequest' => $this->loadLhuPrintRelations($isoTestRequest),
            'isDraft' => true,
        ]);
    }

    /**
     * Tanda terima dicetak oleh Koordinator Administrasi, baik sebelum
     * penyerahan (kolom penerima masih kosong) maupun sesudahnya.
     */
    public function printLhuReceipt(Request $request, IsoTestRequest $isoTestRequest)
    {
        abort_unless(IsoAuthorization::canAccessRequest($request->user(), $isoTestRequest, 'lhu'), 403);
        $this->abortUnlessLhuIssued($isoTestRequest);

        return view('print.lhu-receipt', [
            'testRequest' => $this->loadLhuPrintRelations($isoTestRequest),
        ]);
    }

    public function printLhuWithReceipt(Request $request, IsoTestRequest $isoTestRequest)
    {
        abort_unless(IsoAuthorization::canAccessRequest($request->user(), $isoTestRequest, 'lhu'), 403);
        $this->abortUnlessLhuIssued($isoTestRequest);

        return view('print.lhu-with-receipt', [
            'testRequest' => $this->loadLhuPrintRelations($isoTestRequest),
        ]);
    }

    private function abortUnlessLhuIssued(IsoTestRequest $isoTestRequest): void
    {
        abort_unless(in_array($isoTestRequest->status, [
            IsoTestRequest::STATUS_LHU_ISSUED,
            IsoTestRequest::STATUS_HANDED_OVER,
        ], true), 404);
    }

    private function loadLhuPrintRelations(IsoTestRequest $isoTestRequest): IsoTestRequest
    {
        $isoTestRequest->load([
            'reviewer',
            'analyst',
            'lhuPreparedBy',
            'lhuApprover',
            'receivedBy',
            'handoverBy',
            'parameters',
            'samples.commodity',
            'samples.samplingRegion.parent.parent',
            'samples.testRecords.method',
            'samples.testRecords.analyst',
            'samples.testRecords.results',
        ]);

        return $isoTestRequest;
    }

    public function downloadLhu(Request $request, IsoTestRequest $isoTestRequest)
    {
        abort_unless(IsoAuthorization::canAccessRequest($request->user(), $isoTestRequest, 'lhu'), 403);
        abort_unless(
            $isoTestRequest->lhu_file_path
                && Storage::disk('local')->exists($isoTestRequest->lhu_file_path),
            404,
        );

        return Storage::disk('local')->download(
            $isoTestRequest->lhu_file_path,
            $isoTestRequest->lhu_original_name ?: basename($isoTestRequest->lhu_file_path),
        );
    }

    public function downloadSignedForm(Request $request, IsoTestRequest $isoTestRequest)
    {
        abort_unless(IsoAuthorization::canAccessRequest($request->user(), $isoTestRequest, 'signed_form'), 403);
        abort_unless(
            $isoTestRequest->signed_form_path
                && Storage::disk('local')->exists($isoTestRequest->signed_form_path),
            404,
        );

        return Storage::disk('local')->download(
            $isoTestRequest->signed_form_path,
            $isoTestRequest->signed_form_original_name ?: basename($isoTestRequest->signed_form_path),
        );
    }

    public function downloadAmendment(Request $request, IsoTestRequest $isoTestRequest, IsoLhuAmendment $isoLhuAmendment)
    {
        abort_unless(IsoAuthorization::canAccessAmendment($request->user(), $isoTestRequest, $isoLhuAmendment), 403);
        abort_unless($isoLhuAmendment->iso_test_request_id === $isoTestRequest->id, 404);
        abort_unless(Storage::disk('local')->exists($isoLhuAmendment->file_path), 404);

        return Storage::disk('local')->download(
            $isoLhuAmendment->file_path,
            $isoLhuAmendment->original_name ?: basename($isoLhuAmendment->file_path),
        );
    }

    private function personnelOptions()
    {
        return IsoPersonnel::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'position'])
            ->map(fn (IsoPersonnel $person) => [
                'id' => $person->id,
                'name' => $person->name,
                'position' => $person->position,
                'position_label' => $person->position_label,
            ]);
    }

    private function regionOptions()
    {
        return Region::query()
            ->active()
            ->whereIn('level', [
                Region::LEVEL_KABUPATEN,
                Region::LEVEL_KECAMATAN,
                Region::LEVEL_DESA,
            ])
            ->orderByRaw(Region::levelOrderSql())
            ->orderBy('name')
            ->get(['id', 'parent_id', 'level', 'name'])
            ->map(fn (Region $region) => [
                'id' => $region->id,
                'parent_id' => $region->parent_id,
                'level' => $region->level,
                'name' => $region->name,
            ]);
    }

    /**
     * Metode uji tidak lagi dipilih saat penerimaan. Metode diambil dari data
     * parameter aktif; bila belum tersedia, dibuatkan katalog metode agar
     * rekaman uji tetap memiliki acuan yang dapat dikaji ulang.
     */
    private function resolveTestMethod(IsoTestParameter $parameter): IsoTestMethod
    {
        $methodName = $parameter->method ?: $parameter->name;

        $method = IsoTestMethod::query()
            ->where('is_active', true)
            ->where(function ($query) use ($parameter, $methodName) {
                $query->where('name', $methodName)
                    ->orWhere('code', $methodName)
                    ->orWhere('name', $parameter->name)
                    ->orWhere('code', $parameter->code);
            })
            ->first();

        if ($method) {
            return $method;
        }

        $base = 'MET-'.Str::upper(Str::slug($parameter->code ?: $parameter->name));
        $code = $base;
        $suffix = 1;

        while (IsoTestMethod::query()->where('code', $code)->exists()) {
            $code = $base.'-'.$suffix++;
        }

        return IsoTestMethod::query()->create([
            'code' => $code,
            'name' => $methodName,
            'description' => 'Metode turunan dari parameter '.$parameter->code.'.',
            'is_active' => true,
        ]);
    }

    private function abortIfReadOnlyPetugas(Request $request, bool $allowPetugas = false): void
    {
        if ($request->user()->isAdmin() || $allowPetugas) {
            return;
        }

        abort_if(
            $this->actorPosition($request) === 'pelayanan_konsumen',
            403,
            'Pelayanan Konsumen hanya dapat memantau alur permohonan setelah sampel diterima.',
        );
    }

    private function authenticatedPersonnelId(Request $request, ?string $position = null): int
    {
        return IsoPersonnel::query()
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->when($position, fn ($query) => $query->where('position', $position))
            ->valueOrFail('id');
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

    private function logEvent(
        IsoTestRequest $testRequest,
        string $stage,
        string $action,
        ?string $description,
        Request $request,
        ?int $personnelId = null,
        ?string $decision = null,
        array $oldValues = [],
        array $newValues = [],
    ): void {
        $testRequest->events()->create([
            'stage' => $stage,
            'action' => $action,
            'description' => $description,
            'decision' => $decision,
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'user_id' => $request->user()?->id,
            'personnel_id' => $personnelId,
        ]);
    }

    private function requestSnapshot(IsoTestRequest $testRequest): array
    {
        return [
            'status' => $testRequest->status,
            'review_decision' => $testRequest->review_decision,
            'reviewer_personnel_id' => $testRequest->reviewer_personnel_id,
            'review_notes' => $testRequest->review_notes,
            'analyst_personnel_id' => $testRequest->analyst_personnel_id,
            'lhu_number' => $testRequest->lhu_number,
            'lhu_issued_on' => $testRequest->lhu_issued_on?->format('Y-m-d'),
            'lhu_approved_by_personnel_id' => $testRequest->lhu_approved_by_personnel_id,
            'lhu_approved_at' => $testRequest->lhu_approved_at?->toIso8601String(),
            'signed_form_path' => $testRequest->signed_form_path,
            'handover_on' => $testRequest->handover_on?->format('Y-m-d'),
            'handover_recipient' => $testRequest->handover_recipient,
            'handover_method' => $testRequest->handover_method,
            'completed_at' => $testRequest->completed_at?->toIso8601String(),
        ];
    }

    private function archivePdf(
        IsoTestRequest $testRequest,
        string $recordType,
        string $path,
        string $originalName,
        ?string $notes = null,
    ): void {
        $version = (int) $testRequest->archives()->where('record_type', $recordType)->max('version') + 1;

        $archive = $testRequest->archives()->create([
            'iso_test_record_id' => null,
            'record_type' => $recordType,
            'file_path' => $path,
            'original_name' => $originalName,
            'mime_type' => 'application/pdf',
            'file_size' => Storage::disk('local')->size($path),
            'sha256' => hash_file('sha256', Storage::disk('local')->path($path)),
            'version' => $version,
            'notes' => $notes,
            'uploaded_by' => auth()->id(),
        ]);

        $testRequest->events()->create([
            'stage' => 'arsip',
            'action' => 'Berkas PDF diarsipkan',
            'description' => $archive->type_label.' (versi '.$version.') tersimpan: '.$originalName,
            'user_id' => auth()->id(),
            'new_values' => [
                'archive_id' => $archive->id,
                'record_type' => $recordType,
                'version' => $version,
                'sha256' => $archive->sha256,
            ],
        ]);

        AuditLogger::log(
            'iso_record_archived',
            'Mengarsipkan '.$archive->type_label.' untuk '.$testRequest->request_number,
            $archive,
        );
    }

    private function invalidStage(string $message)
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

        return back();
    }
}

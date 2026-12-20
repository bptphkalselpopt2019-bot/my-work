<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\IsoPersonnel;
use App\Models\IsoSample;
use App\Models\IsoTestRequest;
use App\Models\Region;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class IsoSampleController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(array_keys(IsoTestRequest::STATUSES))],
            'sample_type' => ['nullable', 'string', 'max:80'],
            'commodity_id' => ['nullable', 'integer', 'exists:commodities,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $canManage = $this->canManage($request);
        $samples = IsoSample::query()
            ->with([
                'commodity:id,name',
                'testRequest:id,request_number,customer_name,status,received_on,received_by_personnel_id',
                'testRequest.receivedBy:id,name',
                'samplingRegion:id,name,parent_id',
                'samplingRegion.parent:id,name,parent_id',
                'samplingRegion.parent.parent:id,name,parent_id',
            ])
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('sample_code', 'like', "%{$search}%")
                        ->orWhere('sample_name', 'like', "%{$search}%")
                        ->orWhereHas('commodity', fn (Builder $commodity) => $commodity->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('testRequest', function (Builder $request) use ($search) {
                            $request->where('request_number', 'like', "%{$search}%")
                                ->orWhere('customer_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['sample_type'] ?? null, fn (Builder $query, string $type) => $query->where('sample_type', $type))
            ->when($filters['commodity_id'] ?? null, fn (Builder $query, int $commodityId) => $query->where('commodity_id', $commodityId))
            ->whereHas('testRequest', function (Builder $query) use ($filters) {
                $query
                    ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
                    ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('received_on', '>=', $from))
                    ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('received_on', '<=', $to));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (IsoSample $sample) => [
                'id' => $sample->id,
                'sample_code' => $sample->sample_code,
                'sample_name' => $sample->sample_name,
                'sample_type' => $sample->sample_type,
                'sample_count' => $sample->sample_count,
                'commodity' => $sample->commodity?->name,
                'sampling_location' => $this->locationLabel($sample),
                'customer_name' => $sample->testRequest->customer_name,
                'request_number' => $sample->testRequest->request_number,
                'received_on' => $sample->testRequest->received_on?->format('Y-m-d'),
                'received_by_name' => $sample->testRequest->receivedBy?->name,
                'status' => $sample->testRequest->status,
                'status_label' => $sample->testRequest->status_label,
                'can_edit' => $canManage && $sample->testRequest->canBeReviewed(),
            ]);

        return Inertia::render('iso-17025/samples/index', [
            'samples' => $samples,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
                'sample_type' => $filters['sample_type'] ?? '',
                'commodity_id' => $filters['commodity_id'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            'statuses' => IsoTestRequest::STATUSES,
            'sampleTypes' => IsoSample::query()->whereNotNull('sample_type')->distinct()->orderBy('sample_type')->pluck('sample_type'),
            'commodities' => Commodity::query()->orderBy('name')->get(['id', 'name']),
            'canCreate' => $canManage,
        ]);
    }

    public function show(IsoSample $isoSample): Response
    {
        $isoSample->load([
            'commodity:id,name',
            'samplingRegion:id,name,level,parent_id',
            'samplingRegion.parent:id,name,level,parent_id',
            'samplingRegion.parent.parent:id,name,level,parent_id',
            'testRequest.receivedBy:id,name',
            'testRequest.events.user:id,name',
            'testRequest.events.personnel:id,name',
        ]);

        $testRequest = $isoSample->testRequest;

        return Inertia::render('iso-17025/samples/show', [
            'sample' => [
                'id' => $isoSample->id,
                'sample_code' => $isoSample->sample_code,
                'sample_name' => $isoSample->sample_name,
                'sample_type' => $isoSample->sample_type,
                'sample_condition' => $isoSample->sample_condition,
                'sample_count' => $isoSample->sample_count,
                'commodity' => $isoSample->commodity?->name,
                'sampling_location' => $this->locationLabel($isoSample),
            ],
            'testRequest' => [
                'id' => $testRequest->id,
                'request_number' => $testRequest->request_number,
                'customer_name' => $testRequest->customer_name,
                'customer_contact' => $testRequest->customer_contact,
                'customer_address' => $testRequest->customer_address,
                'received_on' => $testRequest->received_on?->format('Y-m-d'),
                'received_by_name' => $testRequest->receivedBy?->name,
                'status' => $testRequest->status,
                'status_label' => $testRequest->status_label,
                'test_method' => $testRequest->test_method,
                'test_parameters' => $testRequest->test_parameters,
                'can_edit' => $this->canManage(request()) && $testRequest->canBeReviewed(),
                'url' => route('iso-17025.test-requests.show', $testRequest),
            ],
            'events' => $testRequest->events->map(fn ($event) => [
                'id' => $event->id,
                'stage' => $event->stage,
                'action' => $event->action,
                'description' => $event->description,
                'user_name' => $event->user?->name,
                'personnel_name' => $event->personnel?->name,
                'created_at' => $event->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function edit(IsoSample $isoSample): Response
    {
        $isoSample->load(['testRequest.receivedBy:id,name']);
        abort_unless($this->canManage(request()) && $isoSample->testRequest->canBeReviewed(), 403);

        return Inertia::render('iso-17025/samples/edit', [
            'sample' => [
                'id' => $isoSample->id,
                'sample_code' => $isoSample->sample_code,
                'sample_name' => $isoSample->sample_name,
                'sample_type' => $isoSample->sample_type,
                'sample_condition' => $isoSample->sample_condition,
                'sample_count' => $isoSample->sample_count,
                'commodity_id' => $isoSample->commodity_id,
                'sampling_region_id' => $isoSample->sampling_region_id,
                'sampling_location_detail' => $isoSample->sampling_location_detail,
            ],
            'testRequest' => [
                'id' => $isoSample->testRequest->id,
                'request_number' => $isoSample->testRequest->request_number,
                'customer_name' => $isoSample->testRequest->customer_name,
                'customer_contact' => $isoSample->testRequest->customer_contact,
                'customer_address' => $isoSample->testRequest->customer_address,
                'received_on' => $isoSample->testRequest->received_on?->format('Y-m-d'),
                'received_by_personnel_id' => $isoSample->testRequest->received_by_personnel_id,
                'target_completion_on' => $isoSample->testRequest->target_completion_on?->format('Y-m-d'),
                'test_parameters' => $isoSample->testRequest->test_parameters,
                'notes' => $isoSample->testRequest->notes,
            ],
            'personnel' => $this->personnelOptions(),
            'commodities' => Commodity::query()->active()->orderBy('name')->get(['id', 'name']),
            'regions' => $this->regionOptions(),
        ]);
    }

    public function update(Request $request, IsoSample $isoSample): RedirectResponse
    {
        $isoSample->load('testRequest');
        abort_unless($this->canManage($request) && $isoSample->testRequest->canBeReviewed(), 403);

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_contact' => ['nullable', 'string', 'max:80'],
            'customer_address' => ['nullable', 'string', 'max:2000'],
            'received_on' => ['required', 'date'],
            'target_completion_on' => ['nullable', 'date', 'after_or_equal:received_on'],
            'received_by_personnel_id' => [
                'required',
                Rule::exists('iso_personnel', 'id')->where('position', 'pelayanan_konsumen'),
            ],
            'test_parameters' => ['nullable', 'string', 'max:3000'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'sample_name' => ['required', 'string', 'max:255'],
            'sample_type' => ['required', 'string', 'max:80'],
            'sample_condition' => ['nullable', 'string', 'max:80'],
            'sample_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'commodity_id' => [
                'required',
                'integer',
                Rule::exists('commodities', 'id')->where('is_active', true),
            ],
            'sampling_region_id' => [
                'required',
                'integer',
                Rule::exists('regions', 'id')->where('is_active', true),
            ],
            'sampling_location_detail' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $request->user()->isAdmin()) {
            $data['received_by_personnel_id'] = $this->authenticatedPersonnelId($request);
        }

        $testRequest = $isoSample->testRequest;
        $requestFields = [
            'customer_name',
            'customer_contact',
            'customer_address',
            'received_on',
            'target_completion_on',
            'received_by_personnel_id',
            'test_parameters',
            'notes',
        ];
        $sampleFields = [
            'sample_name',
            'sample_type',
            'sample_condition',
            'sample_count',
            'commodity_id',
            'sampling_region_id',
            'sampling_location_detail',
        ];
        $oldRequest = $testRequest->only($requestFields);
        $oldSample = $isoSample->only($sampleFields);
        $requestData = array_intersect_key($data, array_flip($requestFields));
        $sampleData = array_intersect_key($data, array_flip($sampleFields));

        DB::transaction(function () use ($testRequest, $isoSample, $requestData, $sampleData, $oldRequest, $oldSample, $request) {
            $testRequest->update($requestData);
            $isoSample->update($sampleData);

            $testRequest->events()->create([
                'stage' => 'permohonan',
                'action' => 'Data sampel diperbarui',
                'description' => 'Pembaruan data '.$isoSample->sample_code.'; data pemohon dan penerimaan berlaku untuk seluruh sampel pada permohonan ini.',
                'user_id' => $request->user()->id,
                'personnel_id' => $testRequest->received_by_personnel_id,
            ]);

            AuditLogger::log(
                'iso_sample.updated',
                'Memperbarui data sampel '.$isoSample->sample_code,
                $isoSample,
                $oldSample,
                $isoSample->only(array_keys($oldSample)),
            );
            AuditLogger::log(
                'iso_test_request.updated',
                'Memperbarui data pemohon/penerimaan pada permohonan '.$testRequest->request_number,
                $testRequest,
                $oldRequest,
                $testRequest->only(array_keys($oldRequest)),
            );
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data sampel dan permohonan berhasil diperbarui.']);

        return to_route('iso-17025.samples.show', $isoSample);
    }

    private function canManage(Request $request): bool
    {
        return $request->user()->isAdmin() || IsoPersonnel::query()
            ->where('user_id', $request->user()->id)
            ->where('position', 'pelayanan_konsumen')
            ->where('is_active', true)
            ->exists();
    }

    private function authenticatedPersonnelId(Request $request): int
    {
        return IsoPersonnel::query()
            ->where('user_id', $request->user()->id)
            ->where('position', 'pelayanan_konsumen')
            ->where('is_active', true)
            ->valueOrFail('id');
    }

    private function personnelOptions()
    {
        return IsoPersonnel::query()
            ->where('position', 'pelayanan_konsumen')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'position'])
            ->map(fn (IsoPersonnel $person) => [
                'id' => $person->id,
                'name' => $person->name,
            ]);
    }

    private function regionOptions()
    {
        return Region::query()
            ->active()
            ->whereIn('level', [Region::LEVEL_KABUPATEN, Region::LEVEL_KECAMATAN, Region::LEVEL_DESA])
            ->orderByRaw(Region::levelOrderSql())
            ->orderBy('name')
            ->get(['id', 'parent_id', 'level', 'name']);
    }

    private function locationLabel(IsoSample $sample): string
    {
        return collect([
            $sample->samplingRegion?->parent?->parent?->name,
            $sample->samplingRegion?->parent?->name,
            $sample->samplingRegion?->name,
            $sample->sampling_location_detail,
        ])->filter()->implode(', ');
    }
}

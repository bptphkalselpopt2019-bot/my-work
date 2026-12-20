<?php

namespace App\Http\Controllers;

use App\Models\IsoPersonnel;
use App\Models\IsoQualityControlEvent;
use App\Models\IsoQualityControlPlan;
use App\Models\IsoQualityControlRecord;
use App\Models\IsoTestMethod;
use App\Models\IsoTestRecord;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class IsoQualityControlController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(array_keys(IsoQualityControlRecord::CONFORMITY_STATUSES))],
            'type' => ['nullable', Rule::in(array_keys(IsoQualityControlPlan::CONTROL_TYPES))],
        ]);

        $plans = IsoQualityControlPlan::query()
            ->with('method:id,code,name,revision')
            ->withCount('records')
            ->orderByDesc('is_active')
            ->orderBy('parameter_name')
            ->get()
            ->map(fn (IsoQualityControlPlan $plan) => [
                'id' => $plan->id,
                'method_id' => $plan->iso_test_method_id,
                'method_code' => $plan->method->code,
                'method_name' => $plan->method->name,
                'method_revision' => $plan->method->revision,
                'parameter_name' => $plan->parameter_name,
                'scope' => $plan->scope,
                'control_type' => $plan->control_type,
                'control_type_label' => $plan->control_type_label,
                'frequency' => $plan->frequency,
                'acceptance_criteria' => $plan->acceptance_criteria,
                'is_active' => $plan->is_active,
                'records_count' => $plan->records_count,
            ]);

        $records = IsoQualityControlRecord::query()
            ->with([
                'plan.method:id,code,name,revision',
                'analyst:id,name',
                'comparisonAnalyst:id,name',
                'testRecord.sample:id,iso_test_request_id,sample_code,sample_name',
                'testRecord.sample.testRequest:id,request_number',
            ])
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('parameter_name', 'like', "%{$search}%")
                        ->orWhere('scope', 'like', "%{$search}%")
                        ->orWhereHas('plan.method', fn (Builder $method) => $method
                            ->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%"))
                        ->orWhereHas('testRecord.sample', fn (Builder $sample) => $sample
                            ->where('sample_code', 'like', "%{$search}%")
                            ->orWhere('sample_name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('conformity_status', $status))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('control_type', $type))
            ->latest('performed_on')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (IsoQualityControlRecord $record) => [
                'id' => $record->id,
                'control_type' => $record->control_type,
                'control_type_label' => IsoQualityControlPlan::CONTROL_TYPES[$record->control_type] ?? $record->control_type,
                'parameter_name' => $record->parameter_name,
                'scope' => $record->scope,
                'method_code' => $record->plan->method->code,
                'method_name' => $record->plan->method->name,
                'performed_on' => $record->performed_on?->format('Y-m-d'),
                'conformity_status' => $record->conformity_status,
                'conformity_status_label' => $record->conformity_status_label,
                'analyst_name' => $record->analyst?->name,
                'sample_code' => $record->testRecord?->sample?->sample_code,
            ]);

        $methods = IsoTestMethod::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'revision']);
        $analysts = IsoPersonnel::query()
            ->where('is_active', true)
            ->where('position', 'analis')
            ->orderBy('name')
            ->get(['id', 'name']);
        $sourceResults = IsoTestRecord::query()
            ->with([
                'sample:id,sample_code',
                'method:id,code,name',
                'analyst:id,name',
                'results',
            ])
            ->whereIn('status', [
                IsoTestRecord::STATUS_RECORDED,
                IsoTestRecord::STATUS_VERIFIED,
                IsoTestRecord::STATUS_APPROVED,
            ])
            ->whereHas('results')
            ->latest('id')
            ->limit(100)
            ->get()
            ->flatMap(fn (IsoTestRecord $record) => $record->results->map(fn ($result) => [
                'test_record_id' => $record->id,
                'method_id' => $record->iso_test_method_id,
                'parameter_name' => $result->parameter_name,
                'result_value' => $result->result_value,
                'unit' => $result->unit,
                'sample_code' => $record->sample->sample_code,
                'method_code' => $record->method->code,
                'method_name' => $record->method->name,
                'analyst_personnel_id' => $record->analyst_personnel_id,
                'analyst_name' => $record->analyst?->name,
            ]))
            ->values();

        return Inertia::render('iso-17025/quality-control/index', [
            'plans' => $plans,
            'records' => $records,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
                'type' => $filters['type'] ?? '',
            ],
            'controlTypes' => IsoQualityControlPlan::CONTROL_TYPES,
            'conformityStatuses' => IsoQualityControlRecord::CONFORMITY_STATUSES,
            'methods' => $methods,
            'analysts' => $analysts,
            'sourceResults' => $sourceResults,
            'canManage' => $this->canManage($request),
            'stats' => [
                'active_plans' => IsoQualityControlPlan::where('is_active', true)->count(),
                'records' => IsoQualityControlRecord::count(),
                'nonconforming' => IsoQualityControlRecord::where('conformity_status', 'tidak_sesuai')->count(),
                'conforming' => IsoQualityControlRecord::where('conformity_status', 'sesuai')->count(),
            ],
        ]);
    }

    public function show(Request $request, IsoQualityControlRecord $isoQualityControlRecord): Response
    {
        $isoQualityControlRecord->load([
            'plan.method:id,code,name,revision,description',
            'testRecord.sample.testRequest:id,request_number',
            'analyst:id,name,position',
            'comparisonAnalyst:id,name,position',
            'evaluator:id,name',
            'creator:id,name',
            'events.user:id,name',
        ]);

        return Inertia::render('iso-17025/quality-control/show', [
            'record' => [
                'id' => $isoQualityControlRecord->id,
                'control_type' => $isoQualityControlRecord->control_type,
                'control_type_label' => IsoQualityControlPlan::CONTROL_TYPES[$isoQualityControlRecord->control_type] ?? $isoQualityControlRecord->control_type,
                'parameter_name' => $isoQualityControlRecord->parameter_name,
                'scope' => $isoQualityControlRecord->scope,
                'performed_on' => $isoQualityControlRecord->performed_on?->format('Y-m-d'),
                'method' => [
                    'code' => $isoQualityControlRecord->plan->method->code,
                    'name' => $isoQualityControlRecord->plan->method->name,
                    'revision' => $isoQualityControlRecord->plan->method->revision,
                ],
                'plan' => [
                    'id' => $isoQualityControlRecord->plan->id,
                    'frequency' => $isoQualityControlRecord->plan->frequency,
                ],
                'test_record' => $isoQualityControlRecord->testRecord ? [
                    'id' => $isoQualityControlRecord->testRecord->id,
                    'sample_code' => $isoQualityControlRecord->testRecord->sample->sample_code,
                    'request_number' => $isoQualityControlRecord->testRecord->sample->testRequest->request_number,
                    'url' => route('iso-17025.test-records.show', $isoQualityControlRecord->testRecord),
                ] : null,
                'analyst_name' => $isoQualityControlRecord->analyst?->name,
                'comparison_analyst_name' => $isoQualityControlRecord->comparisonAnalyst?->name,
                'provider' => $isoQualityControlRecord->provider,
                'result_value' => $isoQualityControlRecord->result_value,
                'comparison_value' => $isoQualityControlRecord->comparison_value,
                'reference_value' => $isoQualityControlRecord->reference_value,
                'unit' => $isoQualityControlRecord->unit,
                'z_score' => $isoQualityControlRecord->z_score,
                'acceptance_criteria' => $isoQualityControlRecord->acceptance_criteria,
                'analysis' => $isoQualityControlRecord->analysis,
                'conformity_status' => $isoQualityControlRecord->conformity_status,
                'conformity_status_label' => $isoQualityControlRecord->conformity_status_label,
                'follow_up' => $isoQualityControlRecord->follow_up,
                'evaluated_by_name' => $isoQualityControlRecord->evaluator?->name,
                'evaluated_at' => $isoQualityControlRecord->evaluated_at?->toIso8601String(),
                'created_by_name' => $isoQualityControlRecord->creator?->name,
            ],
            'events' => $isoQualityControlRecord->events->map(fn (IsoQualityControlEvent $event) => [
                'id' => $event->id,
                'action' => $event->action,
                'description' => $event->description,
                'old_values' => $event->old_values,
                'new_values' => $event->new_values,
                'user_name' => $event->user?->name,
                'created_at' => $event->created_at?->toIso8601String(),
            ])->values(),
            'conformityStatuses' => IsoQualityControlRecord::CONFORMITY_STATUSES,
            'canEvaluate' => $this->canManage($request),
        ]);
    }

    public function storePlan(Request $request): RedirectResponse
    {
        $this->authorizeManager($request);

        $data = $request->validate([
            'iso_test_method_id' => ['required', 'integer', Rule::exists('iso_test_methods', 'id')->where('is_active', true)],
            'parameter_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('iso_quality_control_plans', 'parameter_name')
                    ->where('iso_test_method_id', $request->input('iso_test_method_id'))
                    ->where('scope', $request->input('scope'))
                    ->where('control_type', $request->input('control_type')),
            ],
            'scope' => ['required', 'string', 'max:255'],
            'control_type' => ['required', Rule::in(array_keys(IsoQualityControlPlan::CONTROL_TYPES))],
            'frequency' => ['required', 'string', 'max:120'],
            'acceptance_criteria' => ['required', 'string', 'max:3000'],
        ]);
        $data['iso_test_method_id'] = (int) $data['iso_test_method_id'];
        $data['created_by'] = $request->user()->id;
        $plan = IsoQualityControlPlan::query()->create($data);

        AuditLogger::log('iso_quality_control_plan.created', 'Membuat rencana pengendalian mutu '.$plan->method->code.' / '.$plan->parameter_name, $plan);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rencana pengendalian mutu berhasil dibuat.']);

        return back();
    }

    public function updatePlan(Request $request, IsoQualityControlPlan $isoQualityControlPlan): RedirectResponse
    {
        $this->authorizeManager($request);

        $data = $request->validate([
            'iso_test_method_id' => ['required', 'integer', Rule::exists('iso_test_methods', 'id')->where('is_active', true)],
            'parameter_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('iso_quality_control_plans', 'parameter_name')
                    ->where('iso_test_method_id', $request->input('iso_test_method_id'))
                    ->where('scope', $request->input('scope'))
                    ->where('control_type', $request->input('control_type'))
                    ->ignore($isoQualityControlPlan->id),
            ],
            'scope' => ['required', 'string', 'max:255'],
            'control_type' => ['required', Rule::in(array_keys(IsoQualityControlPlan::CONTROL_TYPES))],
            'frequency' => ['required', 'string', 'max:120'],
            'acceptance_criteria' => ['required', 'string', 'max:3000'],
            'is_active' => ['required', 'boolean'],
        ]);
        $data['iso_test_method_id'] = (int) $data['iso_test_method_id'];

        if ($isoQualityControlPlan->records()->exists()
            && collect(['iso_test_method_id', 'parameter_name', 'scope', 'control_type'])
                ->contains(fn (string $key) => $data[$key] !== $isoQualityControlPlan->{$key})) {
            throw ValidationException::withMessages([
                'parameter_name' => 'Metode, parameter, ruang lingkup, dan jenis rencana yang sudah memiliki rekaman tidak dapat diubah. Buat rencana baru untuk perubahan tersebut.',
            ]);
        }

        $oldValues = $isoQualityControlPlan->only(array_keys($data));
        $isoQualityControlPlan->update($data);
        AuditLogger::log(
            'iso_quality_control_plan.updated',
            'Memperbarui rencana pengendalian mutu '.$isoQualityControlPlan->method->code.' / '.$isoQualityControlPlan->parameter_name,
            $isoQualityControlPlan,
            $oldValues,
            $isoQualityControlPlan->only(array_keys($data)),
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rencana pengendalian mutu berhasil diperbarui.']);

        return back();
    }

    public function storeRecord(Request $request): RedirectResponse
    {
        $this->authorizeManager($request);

        $data = $request->validate([
            'iso_quality_control_plan_id' => ['required', 'integer', 'exists:iso_quality_control_plans,id'],
            'iso_test_record_id' => ['nullable', 'integer', 'exists:iso_test_records,id'],
            'performed_on' => ['required', 'date'],
            'analyst_personnel_id' => ['nullable', 'integer', Rule::exists('iso_personnel', 'id')->where('position', 'analis')->where('is_active', true)],
            'comparison_analyst_personnel_id' => ['nullable', 'integer', Rule::exists('iso_personnel', 'id')->where('position', 'analis')->where('is_active', true)],
            'provider' => ['nullable', 'string', 'max:255'],
            'result_value' => ['required', 'string', 'max:1000'],
            'comparison_value' => ['nullable', 'string', 'max:1000'],
            'reference_value' => ['nullable', 'string', 'max:1000'],
            'unit' => ['nullable', 'string', 'max:80'],
            'z_score' => ['nullable', 'numeric', 'between:-99999999,99999999'],
            'analysis' => ['required', 'string', 'max:5000'],
            'conformity_status' => ['required', Rule::in(array_keys(IsoQualityControlRecord::CONFORMITY_STATUSES))],
            'follow_up' => ['nullable', 'string', 'max:5000', 'required_if:conformity_status,tidak_sesuai'],
        ]);

        $plan = IsoQualityControlPlan::query()->with('method')->findOrFail($data['iso_quality_control_plan_id']);
        if (! $plan->is_active) {
            throw ValidationException::withMessages(['iso_quality_control_plan_id' => 'Rencana yang dipilih sudah tidak aktif.']);
        }

        $this->validateRecordInputs($data, $plan);
        $sourceResult = $this->sourceResult($data, $plan);
        $data['iso_test_record_id'] = $sourceResult['record']?->id;
        if ($data['conformity_status'] === 'sesuai') {
            $data['follow_up'] = null;
        }
        if ($plan->control_type === 'pengujian_ulang') {
            $data['comparison_value'] = $sourceResult['result']->result_value;
            $data['unit'] = $data['unit'] ?: $sourceResult['result']->unit;
        }

        $now = now();
        $record = DB::transaction(function () use ($request, $data, $plan, $now) {
            $record = IsoQualityControlRecord::query()->create([
                'iso_quality_control_plan_id' => $plan->id,
                'iso_test_record_id' => $data['iso_test_record_id'],
                'control_type' => $plan->control_type,
                'parameter_name' => $plan->parameter_name,
                'scope' => $plan->scope,
                'performed_on' => $data['performed_on'],
                'analyst_personnel_id' => $data['analyst_personnel_id'] ?? null,
                'comparison_analyst_personnel_id' => $data['comparison_analyst_personnel_id'] ?? null,
                'provider' => $data['provider'] ?? null,
                'result_value' => $data['result_value'],
                'comparison_value' => $data['comparison_value'] ?? null,
                'reference_value' => $data['reference_value'] ?? null,
                'unit' => $data['unit'] ?? null,
                'z_score' => $data['z_score'] ?? null,
                'acceptance_criteria' => $plan->acceptance_criteria,
                'analysis' => $data['analysis'],
                'conformity_status' => $data['conformity_status'],
                'follow_up' => $data['follow_up'] ?? null,
                'evaluated_by' => $request->user()->id,
                'evaluated_at' => $now,
                'created_by' => $request->user()->id,
            ]);

            $this->recordEvent(
                $record,
                $request,
                'created',
                'Merekam hasil '.$plan->control_type_label.' dan evaluasi awal.',
                [],
                $this->evaluationSnapshot($record),
            );
            AuditLogger::log(
                'iso_quality_control_record.created',
                'Merekam pengendalian mutu '.$plan->method->code.' / '.$plan->parameter_name,
                $record,
                [],
                $this->evaluationSnapshot($record),
            );

            return $record;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rekaman dan evaluasi pengendalian mutu berhasil disimpan.']);

        return to_route('iso-17025.quality-control.show', $record);
    }

    public function reevaluate(Request $request, IsoQualityControlRecord $isoQualityControlRecord): RedirectResponse
    {
        $this->authorizeManager($request);

        $data = $request->validate([
            'analysis' => ['required', 'string', 'max:5000'],
            'conformity_status' => ['required', Rule::in(array_keys(IsoQualityControlRecord::CONFORMITY_STATUSES))],
            'follow_up' => ['nullable', 'string', 'max:5000', 'required_if:conformity_status,tidak_sesuai'],
        ]);
        if ($data['conformity_status'] === 'sesuai') {
            $data['follow_up'] = null;
        }

        $oldValues = $this->evaluationSnapshot($isoQualityControlRecord);
        DB::transaction(function () use ($request, $isoQualityControlRecord, $data, $oldValues) {
            $isoQualityControlRecord->update([
                ...$data,
                'evaluated_by' => $request->user()->id,
                'evaluated_at' => now(),
            ]);
            $newValues = $this->evaluationSnapshot($isoQualityControlRecord->refresh());
            $this->recordEvent(
                $isoQualityControlRecord,
                $request,
                'reevaluated',
                'Memperbarui analisis dan evaluasi kesesuaian.',
                $oldValues,
                $newValues,
            );
            AuditLogger::log(
                'iso_quality_control_record.reevaluated',
                'Mengevaluasi ulang rekaman pengendalian mutu #'.$isoQualityControlRecord->id,
                $isoQualityControlRecord,
                $oldValues,
                $newValues,
            );
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evaluasi pengendalian mutu berhasil diperbarui dan dicatat dalam riwayat.']);

        return back();
    }

    private function validateRecordInputs(array $data, IsoQualityControlPlan $plan): void
    {
        $errors = [];

        if (in_array($plan->control_type, ['pemeriksaan_internal', 'pengujian_ulang', 'perbandingan_analis'], true)
            && empty($data['analyst_personnel_id'])) {
            $errors['analyst_personnel_id'] = 'Pilih analis yang melaksanakan pemeriksaan.';
        }
        if ($plan->control_type === 'pemeriksaan_internal' && empty($data['reference_value'])) {
            $errors['reference_value'] = 'Nilai acuan wajib diisi untuk pemeriksaan internal.';
        }
        if ($plan->control_type === 'pengujian_ulang' && empty($data['iso_test_record_id'])) {
            $errors['iso_test_record_id'] = 'Pilih rekaman pengujian yang akan diuji ulang.';
        }
        if ($plan->control_type === 'perbandingan_analis') {
            if (empty($data['comparison_analyst_personnel_id'])) {
                $errors['comparison_analyst_personnel_id'] = 'Pilih analis pembanding.';
            } elseif ((int) $data['comparison_analyst_personnel_id'] === (int) $data['analyst_personnel_id']) {
                $errors['comparison_analyst_personnel_id'] = 'Analis pembanding harus berbeda dari analis pertama.';
            }
            if (empty($data['comparison_value'])) {
                $errors['comparison_value'] = 'Hasil analis pembanding wajib diisi.';
            }
        }
        if ($plan->control_type === 'uji_profisiensi') {
            if (empty($data['provider'])) {
                $errors['provider'] = 'Penyelenggara uji profisiensi wajib diisi.';
            }
            if (empty($data['reference_value'])) {
                $errors['reference_value'] = 'Nilai target dari penyelenggara wajib diisi.';
            }
            if (! isset($data['z_score']) || $data['z_score'] === '') {
                $errors['z_score'] = 'Nilai z-score wajib diisi untuk uji profisiensi.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function sourceResult(array $data, IsoQualityControlPlan $plan): array
    {
        if (empty($data['iso_test_record_id'])) {
            return ['record' => null, 'result' => null];
        }

        $sourceRecord = IsoTestRecord::query()
            ->with('results')
            ->findOrFail($data['iso_test_record_id']);
        if ($sourceRecord->iso_test_method_id !== $plan->iso_test_method_id) {
            throw ValidationException::withMessages(['iso_test_record_id' => 'Rekaman sumber harus menggunakan metode yang sama dengan rencana pengendalian mutu.']);
        }

        $sourceResult = $sourceRecord->results->firstWhere('parameter_name', $plan->parameter_name);
        if (! $sourceResult) {
            throw ValidationException::withMessages(['iso_test_record_id' => 'Parameter pada rekaman sumber tidak sesuai dengan parameter rencana.']);
        }

        return ['record' => $sourceRecord, 'result' => $sourceResult];
    }

    private function evaluationSnapshot(IsoQualityControlRecord $record): array
    {
        return [
            'analysis' => $record->analysis,
            'conformity_status' => $record->conformity_status,
            'follow_up' => $record->follow_up,
            'evaluated_by' => $record->evaluated_by,
            'evaluated_at' => $record->evaluated_at?->toIso8601String(),
        ];
    }

    private function recordEvent(
        IsoQualityControlRecord $record,
        Request $request,
        string $action,
        string $description,
        array $oldValues,
        array $newValues,
    ): void {
        $record->events()->create([
            'action' => $action,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'user_id' => $request->user()->id,
        ]);
    }

    private function canManage(Request $request): bool
    {
        return $request->user()->isAdmin() || IsoPersonnel::query()
            ->where('user_id', $request->user()->id)
            ->where('position', 'koordinator_teknis')
            ->where('is_active', true)
            ->exists();
    }

    private function authorizeManager(Request $request): void
    {
        abort_unless($this->canManage($request), 403);
    }
}

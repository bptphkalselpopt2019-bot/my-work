<?php

namespace App\Http\Controllers;

use App\Models\IsoEquipment;
use App\Models\IsoEquipmentAssessment;
use App\Models\IsoEquipmentHistory;
use App\Models\IsoPersonnel;
use App\Support\AuditLogger;
use App\Support\MasterData\MasterIntegration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class IsoEquipmentController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(array_keys(IsoEquipment::STATUSES))],
        ]);

        $equipment = IsoEquipment::query()
            ->with('responsiblePersonnel:id,name,position')
            ->withCount('histories')
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (IsoEquipment $item) => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'brand' => $item->brand,
                'model' => $item->model,
                'serial_number' => $item->serial_number,
                'manufacturer' => $item->manufacturer,
                'location' => $item->location,
                'acquired_on' => $item->acquired_on?->format('Y-m-d'),
                'last_calibrated_on' => $item->last_calibrated_on?->format('Y-m-d'),
                'next_calibration_on' => $item->next_calibration_on?->format('Y-m-d'),
                'last_interim_check_on' => $item->last_interim_check_on?->format('Y-m-d'),
                'next_interim_check_on' => $item->next_interim_check_on?->format('Y-m-d'),
                'status' => $item->status,
                'status_label' => $item->status_label,
                'suitability_status' => $item->suitability_status,
                'suitability_status_label' => $item->suitability_status_label,
                'condition' => $item->condition,
                'condition_label' => $item->condition_label,
                'responsible_personnel_id' => $item->responsible_personnel_id,
                'responsible_personnel_name' => $item->responsiblePersonnel?->name,
                'notes' => $item->notes,
                'histories_count' => $item->histories_count,
                'calibration_due' => $item->calibrationDue(),
            ]);

        return Inertia::render('iso-17025/equipment/index', [
            'equipment' => $equipment,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'statuses' => IsoEquipment::STATUSES,
            'conditions' => IsoEquipment::CONDITIONS,
            'personnel' => $this->personnelOptions(),
            'stats' => [
                'total' => IsoEquipment::count(),
                'active' => IsoEquipment::where('status', 'aktif')->count(),
                'calibration_due' => IsoEquipment::whereNotNull('next_calibration_on')
                    ->whereDate('next_calibration_on', '<=', today()->addDays(30))
                    ->count(),
                'interim_check_due' => IsoEquipment::whereNotNull('next_interim_check_on')
                    ->whereDate('next_interim_check_on', '<=', today()->addDays(30))
                    ->count(),
                'broken' => IsoEquipment::whereIn('status', ['rusak', 'nonaktif'])->count(),
            ],
            ...MasterIntegration::props($request, [
                'users',
                'work-units',
                'measurement-units',
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateEquipment($request);

        $equipment = IsoEquipment::create($data);

        AuditLogger::log('iso_equipment.created', 'Menambahkan peralatan ISO '.$equipment->code.' - '.$equipment->name, $equipment);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data peralatan berhasil ditambahkan.']);

        return back();
    }

    public function update(Request $request, IsoEquipment $isoEquipment)
    {
        $data = $this->validateEquipment($request, $isoEquipment);

        $isoEquipment->update($data);

        AuditLogger::log('iso_equipment.updated', 'Memperbarui peralatan ISO '.$isoEquipment->code, $isoEquipment);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data peralatan berhasil diperbarui.']);

        return back();
    }

    public function show(IsoEquipment $isoEquipment): Response
    {
        $isoEquipment->load([
            'responsiblePersonnel:id,name,position',
            'histories.performedByPersonnel:id,name',
            'histories.creator:id,name',
            'assessments.evaluator:id,name',
            'assessments.creator:id,name',
        ]);

        return Inertia::render('iso-17025/equipment/show', [
            'equipment' => [
                'id' => $isoEquipment->id,
                'code' => $isoEquipment->code,
                'name' => $isoEquipment->name,
                'brand' => $isoEquipment->brand,
                'model' => $isoEquipment->model,
                'serial_number' => $isoEquipment->serial_number,
                'manufacturer' => $isoEquipment->manufacturer,
                'location' => $isoEquipment->location,
                'acquired_on' => $isoEquipment->acquired_on?->format('Y-m-d'),
                'last_calibrated_on' => $isoEquipment->last_calibrated_on?->format('Y-m-d'),
                'next_calibration_on' => $isoEquipment->next_calibration_on?->format('Y-m-d'),
                'last_interim_check_on' => $isoEquipment->last_interim_check_on?->format('Y-m-d'),
                'next_interim_check_on' => $isoEquipment->next_interim_check_on?->format('Y-m-d'),
                'status' => $isoEquipment->status,
                'status_label' => $isoEquipment->status_label,
                'suitability_status' => $isoEquipment->suitability_status,
                'suitability_status_label' => $isoEquipment->suitability_status_label,
                'suitability_evaluated_at' => $isoEquipment->suitability_evaluated_at?->toIso8601String(),
                'condition' => $isoEquipment->condition,
                'condition_label' => $isoEquipment->condition_label,
                'responsible_personnel_id' => $isoEquipment->responsible_personnel_id,
                'responsible_personnel_name' => $isoEquipment->responsiblePersonnel?->name,
                'notes' => $isoEquipment->notes,
                'histories' => $isoEquipment->histories->map(fn (IsoEquipmentHistory $history) => [
                    'id' => $history->id,
                    'type' => $history->type,
                    'type_label' => $history->type_label,
                    'performed_on' => $history->performed_on?->format('Y-m-d'),
                    'performed_by_name' => $history->performed_by_name,
                    'description' => $history->description,
                    'result' => $history->result,
                    'next_due_on' => $history->next_due_on?->format('Y-m-d'),
                    'duration_minutes' => $history->duration_minutes,
                    'created_by_name' => $history->creator?->name,
                    'created_at' => $history->created_at?->toIso8601String(),
                ])->values(),
                'assessments' => $isoEquipment->assessments->map(fn (IsoEquipmentAssessment $assessment) => [
                    'id' => $assessment->id,
                    'type' => $assessment->type,
                    'type_label' => $assessment->type_label,
                    'performed_on' => $assessment->performed_on?->format('Y-m-d'),
                    'provider' => $assessment->provider,
                    'certificate_number' => $assessment->certificate_number,
                    'certificate_url' => $assessment->certificate_path
                        ? route('iso-17025.equipment-assessments.certificate', $assessment)
                        : null,
                    'result' => $assessment->result,
                    'acceptance_criteria' => $assessment->acceptance_criteria,
                    'evaluation' => $assessment->evaluation,
                    'evaluation_label' => $assessment->evaluation_label,
                    'evaluation_notes' => $assessment->evaluation_notes,
                    'next_due_on' => $assessment->next_due_on?->format('Y-m-d'),
                    'evaluator_name' => $assessment->evaluator?->name,
                    'evaluated_at' => $assessment->evaluated_at?->toIso8601String(),
                    'created_by_name' => $assessment->creator?->name,
                ])->values(),
                'calibration_due' => $isoEquipment->calibrationDue(),
                'interim_check_due' => $isoEquipment->next_interim_check_on !== null
                    && $isoEquipment->next_interim_check_on->lte(today()->addDays(30)),
            ],
            'historyTypes' => IsoEquipmentHistory::TYPES,
            'assessmentTypes' => IsoEquipmentAssessment::TYPES,
            'evaluations' => IsoEquipmentAssessment::EVALUATIONS,
            'personnel' => $this->personnelOptions(),
        ]);
    }

    public function storeHistory(Request $request, IsoEquipment $isoEquipment)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_diff(array_keys(IsoEquipmentHistory::TYPES), ['kalibrasi']))],
            'performed_on' => ['required', 'date'],
            'performed_by_personnel_id' => ['nullable', 'exists:iso_personnel,id'],
            'performed_by_name' => ['nullable', 'string', 'max:255', 'required_without:performed_by_personnel_id'],
            'description' => ['required', 'string', 'max:2000'],
            'result' => ['nullable', 'string', 'max:2000'],
            'next_due_on' => ['nullable', 'date', 'after_or_equal:performed_on'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $data['created_by'] = $request->user()->id;

        DB::transaction(function () use ($isoEquipment, $data) {
            $history = $isoEquipment->histories()->create($data);

            AuditLogger::log(
                'iso_equipment_history.created',
                'Mencatat riwayat '.IsoEquipmentHistory::TYPES[$data['type']].' peralatan '.$isoEquipment->code,
                $history,
            );
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Riwayat peralatan berhasil dicatat.']);

        return back();
    }

    private function validateEquipment(Request $request, ?IsoEquipment $equipment = null): array
    {
        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:80',
                Rule::unique('iso_equipment', 'code')->ignore($equipment?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'acquired_on' => ['nullable', 'date'],
            'last_calibrated_on' => ['nullable', 'date'],
            'next_calibration_on' => ['nullable', 'date', 'after_or_equal:last_calibrated_on'],
            'status' => ['required', Rule::in(array_keys(IsoEquipment::STATUSES))],
            'condition' => ['nullable', Rule::in(array_keys(IsoEquipment::CONDITIONS))],
            'responsible_personnel_id' => ['nullable', 'exists:iso_personnel,id'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
    }

    private function personnelOptions()
    {
        return IsoPersonnel::query()
            ->orderBy('name')
            ->get(['id', 'name', 'position'])
            ->map(fn (IsoPersonnel $person) => [
                'id' => $person->id,
                'name' => $person->name,
                'position_label' => $person->position_label,
            ]);
    }
}

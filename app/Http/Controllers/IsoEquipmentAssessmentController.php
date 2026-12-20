<?php

namespace App\Http\Controllers;

use App\Models\IsoEquipment;
use App\Models\IsoEquipmentAssessment;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class IsoEquipmentAssessmentController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(array_keys(IsoEquipment::SUITABILITY_STATUSES))],
        ]);

        $equipment = IsoEquipment::query()
            ->with('latestAssessment:id,iso_equipment_id,type,evaluation,performed_on,next_due_on')
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('suitability_status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (IsoEquipment $item) => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'serial_number' => $item->serial_number,
                'status' => $item->status,
                'status_label' => $item->status_label,
                'suitability_status' => $item->suitability_status,
                'suitability_status_label' => $item->suitability_status_label,
                'last_calibrated_on' => $item->last_calibrated_on?->format('Y-m-d'),
                'next_calibration_on' => $item->next_calibration_on?->format('Y-m-d'),
                'last_interim_check_on' => $item->last_interim_check_on?->format('Y-m-d'),
                'next_interim_check_on' => $item->next_interim_check_on?->format('Y-m-d'),
                'calibration_due' => $this->isDue($item->next_calibration_on),
                'interim_check_due' => $this->isDue($item->next_interim_check_on),
                'latest_assessment' => $item->latestAssessment ? [
                    'type_label' => $item->latestAssessment->type_label,
                    'evaluation_label' => $item->latestAssessment->evaluation_label,
                    'performed_on' => $item->latestAssessment->performed_on?->format('Y-m-d'),
                ] : null,
            ]);

        return Inertia::render('iso-17025/equipment-calibrations/index', [
            'equipment' => $equipment,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'suitabilityStatuses' => IsoEquipment::SUITABILITY_STATUSES,
            'stats' => [
                'total' => IsoEquipment::count(),
                'calibration_due' => IsoEquipment::whereNotNull('next_calibration_on')
                    ->whereDate('next_calibration_on', '<=', today()->addDays(30))
                    ->count(),
                'interim_check_due' => IsoEquipment::whereNotNull('next_interim_check_on')
                    ->whereDate('next_interim_check_on', '<=', today()->addDays(30))
                    ->count(),
                'not_suitable' => IsoEquipment::where('suitability_status', 'tidak_layak')->count(),
            ],
        ]);
    }

    public function store(Request $request, IsoEquipment $isoEquipment)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['kalibrasi', 'pengecekan_antara'])],
            'performed_on' => ['required', 'date'],
            'provider' => ['nullable', 'string', 'max:255', 'required_if:type,kalibrasi'],
            'certificate_number' => ['nullable', 'string', 'max:120'],
            'certificate' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'result' => ['required', 'string', 'max:5000'],
            'acceptance_criteria' => ['required', 'string', 'max:3000'],
            'evaluation' => ['required', Rule::in(array_keys(IsoEquipmentAssessment::EVALUATIONS))],
            'evaluation_notes' => ['required', 'string', 'max:3000'],
            'next_due_on' => ['required', 'date', 'after_or_equal:performed_on'],
        ]);

        $certificate = $data['certificate'] ?? null;
        unset($data['certificate']);
        $certificatePath = $certificate?->store('iso-17025/equipment-certificates', 'local');
        $evaluatedAt = now();

        DB::transaction(function () use ($request, $isoEquipment, $data, $certificate, $certificatePath, $evaluatedAt) {
            $assessment = $isoEquipment->assessments()->create([
                ...$data,
                'certificate_path' => $certificatePath,
                'certificate_original_name' => $certificate?->getClientOriginalName(),
                'evaluated_by' => $request->user()->id,
                'evaluated_at' => $evaluatedAt,
                'created_by' => $request->user()->id,
            ]);

            $equipmentUpdates = [
                'suitability_status' => $data['evaluation'],
                'suitability_evaluated_at' => $evaluatedAt,
            ];

            if ($data['type'] === 'kalibrasi') {
                $equipmentUpdates['last_calibrated_on'] = $data['performed_on'];
                $equipmentUpdates['next_calibration_on'] = $data['next_due_on'];
            } else {
                $equipmentUpdates['last_interim_check_on'] = $data['performed_on'];
                $equipmentUpdates['next_interim_check_on'] = $data['next_due_on'];
            }

            $previousSuitability = $isoEquipment->suitability_status;
            $isoEquipment->update($equipmentUpdates);

            AuditLogger::log(
                'iso_equipment.assessment.created',
                'Mencatat '.$assessment->type_label.' dan evaluasi '.$assessment->evaluation_label.' untuk peralatan '.$isoEquipment->code,
                $assessment,
                ['suitability_status' => $previousSuitability],
                ['suitability_status' => $assessment->evaluation, 'next_due_on' => $assessment->next_due_on->format('Y-m-d')],
            );
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rekaman kalibrasi / pengecekan dan evaluasi berhasil disimpan.']);

        return back();
    }

    public function downloadCertificate(IsoEquipmentAssessment $isoEquipmentAssessment)
    {
        abort_unless(
            $isoEquipmentAssessment->certificate_path
                && Storage::disk('local')->exists($isoEquipmentAssessment->certificate_path),
            404,
        );

        return Storage::disk('local')->download(
            $isoEquipmentAssessment->certificate_path,
            basename($isoEquipmentAssessment->certificate_original_name ?? $isoEquipmentAssessment->certificate_path),
        );
    }

    private function isDue(?\Carbon\CarbonInterface $date): bool
    {
        return $date !== null && $date->lte(today()->addDays(30));
    }
}

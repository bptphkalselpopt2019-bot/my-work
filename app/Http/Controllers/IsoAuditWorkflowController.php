<?php

namespace App\Http\Controllers;

use App\Models\IsoAuditAssignmentLetter;
use App\Models\IsoAuditAssignmentLetterItem;
use App\Models\IsoAuditPlanItem;
use App\Models\IsoInternalAudit;
use App\Models\IsoPersonnel;
use App\Support\AuditLogger;
use App\Support\IsoAuthorization;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class IsoAuditWorkflowController extends Controller
{
    public function assignment(Request $request, IsoInternalAudit $isoInternalAudit): Response
    {
        abort_unless($this->canManageQuality($request), 403);
        $isoInternalAudit->load(['program:id,name,year', 'auditor:id,name,position', 'assignmentLetter.items']);
        $letter = $isoInternalAudit->assignmentLetter;

        return Inertia::render('iso-17025/internal-audits/assignment', [
            'audit' => $this->auditSummary($isoInternalAudit),
            'letter' => $letter ? [
                'id' => $letter->id,
                'letter_number' => $letter->letter_number,
                'issued_on' => $letter->issued_on->format('Y-m-d'),
                'notes' => $letter->notes,
                'items' => $letter->items->map(fn (IsoAuditAssignmentLetterItem $item) => [
                    'id' => $item->id,
                    'iso_personnel_id' => $item->iso_personnel_id,
                    'name' => $item->name,
                    'employee_number' => $item->employee_number,
                    'position' => $item->position,
                    'team' => $item->team,
                    'is_lead' => $item->is_lead,
                ])->values(),
            ] : null,
            'personnel' => IsoPersonnel::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'employee_number', 'position'])
                ->map(fn (IsoPersonnel $person) => [
                    'id' => $person->id,
                    'name' => $person->name,
                    'employee_number' => $person->employee_number,
                    'position' => $person->position_label,
                ]),
            'canManage' => true,
        ]);
    }

    public function storeAssignment(Request $request, IsoInternalAudit $isoInternalAudit): RedirectResponse
    {
        abort_unless($this->canManageQuality($request), 403);

        $data = $request->validate([
            'letter_number' => ['nullable', 'string', 'max:80'],
            'issued_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.iso_personnel_id' => ['nullable', 'integer', 'exists:iso_personnel,id'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.employee_number' => ['nullable', 'string', 'max:60'],
            'items.*.position' => ['nullable', 'string', 'max:120'],
            'items.*.team' => ['nullable', 'string', 'max:120'],
            'items.*.is_lead' => ['nullable', 'boolean'],
        ]);

        if (filled($data['letter_number'] ?? null)) {
            $exists = IsoAuditAssignmentLetter::query()
                ->where('letter_number', $data['letter_number'])
                ->when($isoInternalAudit->assignmentLetter, fn ($query, $letter) => $query->whereKeyNot($letter->id))
                ->exists();
            abort_if($exists, 422, 'Nomor surat tugas sudah digunakan.');
        }

        $letter = DB::transaction(function () use ($request, $isoInternalAudit, $data) {
            $letter = $isoInternalAudit->assignmentLetter()->updateOrCreate([], [
                'letter_number' => $data['letter_number'] ?? null,
                'issued_on' => $data['issued_on'],
                'notes' => $data['notes'] ?? null,
                'issued_by' => $request->user()->id,
            ]);
            if (! $letter->letter_number) {
                $letter->update(['letter_number' => sprintf('ST-AUD-%d-%04d', $letter->issued_on->year, $letter->id)]);
            }

            $letter->items()->delete();
            foreach (array_values($data['items']) as $index => $item) {
                $letter->items()->create([...$item, 'is_lead' => (bool) ($item['is_lead'] ?? false), 'sort_order' => $index + 1]);
            }

            return $letter;
        });

        AuditLogger::log('iso_audit_assignment.updated', 'Menyusun surat tugas '.$letter->letter_number.' untuk '.$isoInternalAudit->audit_code, $letter);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Surat tugas audit berhasil disimpan.']);

        return back();
    }

    public function plan(Request $request, IsoInternalAudit $isoInternalAudit): Response
    {
        abort_unless($this->canWorkOnAudit($request, $isoInternalAudit), 403);
        $isoInternalAudit->load(['program:id,name,year', 'auditor:id,name,position', 'planItems', 'checklistItems']);

        return Inertia::render('iso-17025/internal-audits/plan', [
            'audit' => $this->auditSummary($isoInternalAudit),
            'planItems' => $isoInternalAudit->planItems->map(fn (IsoAuditPlanItem $item) => [
                'id' => $item->id,
                'day_date' => $item->day_date->format('Y-m-d'),
                'time_start' => $item->time_start,
                'time_end' => $item->time_end,
                'area' => $item->area,
                'activity' => $item->activity,
                'auditee_pic' => $item->auditee_pic,
                'auditor' => $item->auditor,
                'auditor_origin_function' => $item->auditor_origin_function,
            ])->values(),
            'clauseOptions' => $isoInternalAudit->checklistItems
                ->pluck('clause')
                ->filter()
                ->unique()
                ->values(),
            'canManage' => $this->canManageQuality($request),
        ]);
    }

    public function storePlanItem(Request $request, IsoInternalAudit $isoInternalAudit): RedirectResponse
    {
        abort_unless($this->canWorkOnAudit($request, $isoInternalAudit), 403);
        $data = $this->validatePlanItem($request);
        $data['sort_order'] = (int) ($isoInternalAudit->planItems()->max('sort_order') ?? 0) + 1;
        $item = $isoInternalAudit->planItems()->create($data);

        AuditLogger::log('iso_audit_plan.created', 'Menambah jadwal audit '.$isoInternalAudit->audit_code, $item);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal audit berhasil ditambahkan.']);

        return back();
    }

    public function updatePlanItem(Request $request, IsoInternalAudit $isoInternalAudit, IsoAuditPlanItem $item): RedirectResponse
    {
        abort_unless($this->canWorkOnAudit($request, $isoInternalAudit), 403);
        abort_unless($item->iso_internal_audit_id === $isoInternalAudit->id, 404);
        $oldValues = $item->only(['day_date', 'time_start', 'time_end', 'area', 'activity', 'auditee_pic', 'auditor', 'auditor_origin_function']);
        $item->update($this->validatePlanItem($request));

        AuditLogger::log('iso_audit_plan.updated', 'Memperbarui jadwal audit '.$isoInternalAudit->audit_code, $item, $oldValues, $item->only(['day_date', 'time_start', 'time_end', 'area', 'activity', 'auditee_pic', 'auditor', 'auditor_origin_function']));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal audit berhasil diperbarui.']);

        return back();
    }

    public function destroyPlanItem(Request $request, IsoInternalAudit $isoInternalAudit, IsoAuditPlanItem $item): RedirectResponse
    {
        abort_unless($this->canWorkOnAudit($request, $isoInternalAudit), 403);
        abort_unless($item->iso_internal_audit_id === $isoInternalAudit->id, 404);
        $item->delete();

        AuditLogger::log('iso_audit_plan.deleted', 'Menghapus jadwal audit '.$isoInternalAudit->audit_code, $isoInternalAudit);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal audit berhasil dihapus.']);

        return back();
    }

    public function printAssignment(Request $request, IsoInternalAudit $isoInternalAudit): View
    {
        abort_unless(IsoAuthorization::canAccessAudit($request->user(), $isoInternalAudit), 403);
        $isoInternalAudit->load(['program:id,name,year', 'auditor:id,name,employee_number,position', 'assignmentLetter.items.personnel']);
        $letter = $isoInternalAudit->assignmentLetter;
        abort_if(! $letter, 404);

        return view('print.iso-audit-assignment', [
            'audit' => $isoInternalAudit,
            'letter' => $letter,
        ]);
    }

    public function printPlan(Request $request, IsoInternalAudit $isoInternalAudit): View
    {
        abort_unless(IsoAuthorization::canAccessAudit($request->user(), $isoInternalAudit), 403);
        $isoInternalAudit->load(['program:id,name,year', 'auditor:id,name,position', 'planItems']);

        return view('print.iso-audit-plan', [
            'audit' => $isoInternalAudit,
            'items' => $isoInternalAudit->planItems,
        ]);
    }

    public function printChecklist(Request $request, IsoInternalAudit $isoInternalAudit): View
    {
        abort_unless(IsoAuthorization::canAccessAudit($request->user(), $isoInternalAudit), 403);
        $isoInternalAudit->load(['program:id,name,year', 'auditor:id,name,position', 'checklistItems']);

        return view('print.iso-audit-checklist', [
            'audit' => $isoInternalAudit,
            'items' => $isoInternalAudit->checklistItems,
        ]);
    }

    public function printReport(Request $request, IsoInternalAudit $isoInternalAudit): View
    {
        abort_unless(IsoAuthorization::canAccessAudit($request->user(), $isoInternalAudit), 403);
        $isoInternalAudit->load([
            'program:id,name,year,audit_type,criteria,objectives,method,responsibility',
            'auditor:id,name,employee_number,position',
            'assignmentLetter.items.personnel',
            'checklistItems',
            'findings.nonconformity:id,iso_internal_audit_finding_id,number,due_on',
        ]);
        $team = $isoInternalAudit->assignmentLetter?->items
            ->map(fn (IsoAuditAssignmentLetterItem $item) => [
                'name' => $item->name,
                'position' => $item->position ?: $item->personnel?->position_label,
                'team' => $item->team ?: 'Tim Audit Internal',
                'is_lead' => $item->is_lead,
            ])
            ->values();
        $findings = $isoInternalAudit->findings->map(fn ($finding) => [
            'clause' => $finding->clause,
            'title' => $finding->title,
            'description' => $finding->description,
            'classification' => $finding->classification,
            'auditor_name' => $isoInternalAudit->auditor->name,
            'auditee_name' => $isoInternalAudit->auditee_representative,
            'due_on' => $finding->nonconformity?->due_on,
        ])->values();
        $category1 = $findings->filter(fn (array $finding) => $finding['classification'] === 'mayor')->count();
        $category2 = $findings->filter(fn (array $finding) => $finding['classification'] === 'minor')->count();

        return view('print.iso-audit-report', [
            'audit' => $isoInternalAudit,
            'findings' => $findings,
            'team' => $team,
            'category1' => $category1,
            'category2' => $category2,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function auditSummary(IsoInternalAudit $audit): array
    {
        return [
            'id' => $audit->id,
            'audit_code' => $audit->audit_code,
            'status' => $audit->status,
            'status_label' => $audit->status_label,
            'scheduled_on' => $audit->scheduled_on->format('Y-m-d'),
            'date_to' => $audit->date_to?->format('Y-m-d'),
            'scope' => $audit->scope,
            'lab_name' => $audit->lab_name,
            'standard' => $audit->standard,
            'program' => [
                'name' => $audit->program->name,
                'year' => $audit->program->year,
                'audit_type' => $audit->program->audit_type,
            ],
            'auditor' => [
                'id' => $audit->auditor->id,
                'name' => $audit->auditor->name,
                'position' => $audit->auditor->position_label,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePlanItem(Request $request): array
    {
        return $request->validate([
            'day_date' => ['required', 'date'],
            'time_start' => ['nullable', 'string', 'max:20'],
            'time_end' => ['nullable', 'string', 'max:20'],
            'area' => ['required', 'string', 'max:5000'],
            'activity' => ['required', 'string', 'max:5000'],
            'auditee_pic' => ['nullable', 'string', 'max:255'],
            'auditor' => ['nullable', 'string', 'max:255'],
            'auditor_origin_function' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function canManageQuality(Request $request): bool
    {
        return $request->user()->isAdmin() || IsoPersonnel::query()
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->whereIn('position', ['penanggung_jawab_mutu', 'koordinator_mutu', 'kepala_laboratorium'])
            ->exists();
    }

    private function canWorkOnAudit(Request $request, IsoInternalAudit $audit): bool
    {
        return $this->canManageQuality($request)
            || $audit->auditor()->where('user_id', $request->user()->id)->where('is_active', true)->exists();
    }
}

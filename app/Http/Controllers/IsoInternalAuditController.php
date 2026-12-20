<?php

namespace App\Http\Controllers;

use App\Models\IsoInternalAudit;
use App\Models\IsoInternalAuditChecklistItem;
use App\Models\IsoInternalAuditFinding;
use App\Models\IsoInternalAuditProgram;
use App\Models\IsoNonconformity;
use App\Models\IsoPersonnel;
use App\Support\AuditLogger;
use App\Support\IsoAuthorization;
use App\Support\MasterData\MasterIntegration;
use App\Support\Notify;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class IsoInternalAuditController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(array_keys(IsoInternalAudit::STATUSES))],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $audits = IsoInternalAudit::query()
            ->with(['program:id,name,year', 'auditor:id,name'])
            ->withCount(['checklistItems', 'findings'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('audit_code', 'like', "%{$search}%")
                        ->orWhere('scope', 'like', "%{$search}%")
                        ->orWhereHas('program', fn (Builder $program) => $program->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('auditor', fn (Builder $auditor) => $auditor->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['year'] ?? null, fn (Builder $query, int $year) => $query->whereYear('scheduled_on', $year))
            ->latest('scheduled_on')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (IsoInternalAudit $audit) => [
                'id' => $audit->id,
                'audit_code' => $audit->audit_code,
                'program_name' => $audit->program->name,
                'year' => $audit->program->year,
                'scheduled_on' => $audit->scheduled_on->format('Y-m-d'),
                'scope' => $audit->scope,
                'auditor_name' => $audit->auditor->name,
                'status' => $audit->status,
                'status_label' => $audit->status_label,
                'checklist_items_count' => $audit->checklist_items_count,
                'findings_count' => $audit->findings_count,
            ]);

        return Inertia::render('iso-17025/internal-audits/index', [
            'programs' => IsoInternalAuditProgram::query()
                ->where('status', 'aktif')
                ->orderByDesc('year')
                ->orderBy('name')
                ->get(),
            'auditors' => IsoPersonnel::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'employee_number', 'position'])
                ->map(fn (IsoPersonnel $person) => [
                    'id' => $person->id,
                    'name' => $person->name,
                    'employee_number' => $person->employee_number,
                    'position' => $person->position_label,
                ]),
            'audits' => $audits,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
                'year' => $filters['year'] ?? '',
            ],
            'auditStatuses' => IsoInternalAudit::STATUSES,
            'canManage' => $this->canManageQuality($request),
            'stats' => [
                'programs' => IsoInternalAuditProgram::where('status', 'aktif')->count(),
                'scheduled' => IsoInternalAudit::where('status', 'terjadwal')->count(),
                'in_progress' => IsoInternalAudit::where('status', 'berlangsung')->count(),
                'open_findings' => IsoNonconformity::whereIn('status', IsoNonconformity::ACTIVE_STATUSES)->count(),
            ],
            ...MasterIntegration::props($request, ['users', 'work-units']),
        ]);
    }

    public function show(Request $request, IsoInternalAudit $isoInternalAudit): Response
    {
        $isoInternalAudit->load([
            'program:id,name,year,objectives,audit_type,criteria,method,responsibility',
            'auditor:id,name,position,employee_number',
            'assignmentLetter:id,iso_internal_audit_id,letter_number',
            'checklistItems',
            'findings.checklistItem:id,clause,requirement',
            'findings.nonconformity:id,number,status,due_on',
        ]);

        return Inertia::render('iso-17025/internal-audits/show', [
            'audit' => [
                'id' => $isoInternalAudit->id,
                'audit_code' => $isoInternalAudit->audit_code,
                'status' => $isoInternalAudit->status,
                'status_label' => $isoInternalAudit->status_label,
                'scheduled_on' => $isoInternalAudit->scheduled_on->format('Y-m-d'),
                'date_to' => $isoInternalAudit->date_to?->format('Y-m-d'),
                'completed_on' => $isoInternalAudit->completed_on?->format('Y-m-d'),
                'scope' => $isoInternalAudit->scope,
                'lab_name' => $isoInternalAudit->lab_name,
                'standard' => $isoInternalAudit->standard,
                'audit_type' => $isoInternalAudit->audit_type ?: $isoInternalAudit->program->audit_type,
                'criteria' => $isoInternalAudit->criteria ?: $isoInternalAudit->program->criteria,
                'audit_objectives' => $isoInternalAudit->audit_objectives ?? [],
                'observation_count' => $isoInternalAudit->observation_count,
                'observation_notes' => $isoInternalAudit->observation_notes,
                'nc_category1_due_on' => $isoInternalAudit->nc_category1_due_on?->format('Y-m-d'),
                'nc_category2_due_on' => $isoInternalAudit->nc_category2_due_on?->format('Y-m-d'),
                'auditee_representative' => $isoInternalAudit->auditee_representative,
                'auditee_paraf' => $isoInternalAudit->auditee_paraf,
                'auditor_paraf' => $isoInternalAudit->auditor_paraf,
                'report_signed_on' => $isoInternalAudit->report_signed_on?->format('Y-m-d'),
                'assignment_letter' => $isoInternalAudit->assignmentLetter ? [
                    'id' => $isoInternalAudit->assignmentLetter->id,
                    'letter_number' => $isoInternalAudit->assignmentLetter->letter_number,
                ] : null,
                'program' => [
                    'name' => $isoInternalAudit->program->name,
                    'year' => $isoInternalAudit->program->year,
                    'objectives' => $isoInternalAudit->program->objectives,
                    'audit_type' => $isoInternalAudit->program->audit_type,
                    'criteria' => $isoInternalAudit->program->criteria,
                    'method' => $isoInternalAudit->program->method,
                    'responsibility' => $isoInternalAudit->program->responsibility,
                ],
                'auditor' => [
                    'id' => $isoInternalAudit->auditor->id,
                    'name' => $isoInternalAudit->auditor->name,
                    'position' => $isoInternalAudit->auditor->position_label,
                ],
                'report_number' => $isoInternalAudit->report_number,
                'report_summary' => $isoInternalAudit->report_summary,
                'report_conclusion' => $isoInternalAudit->report_conclusion,
                'report_original_name' => $isoInternalAudit->report_original_name,
                'report_url' => $isoInternalAudit->report_path
                    ? route('iso-17025.internal-audits.report', $isoInternalAudit)
                    : null,
            ],
            'printUrls' => [
                'assignment' => route('iso-17025.internal-audits.assignment.print', $isoInternalAudit),
                'plan' => route('iso-17025.internal-audits.plan.print', $isoInternalAudit),
                'checklist' => route('iso-17025.internal-audits.checklist.print', $isoInternalAudit),
                'report' => route('iso-17025.internal-audits.report.print', $isoInternalAudit),
            ],
            'checklistItems' => $isoInternalAudit->checklistItems->map(fn (IsoInternalAuditChecklistItem $item) => [
                'id' => $item->id,
                'parent_id' => $item->parent_id,
                'kind' => $item->kind,
                'sort_order' => $item->sort_order,
                'clause' => $item->clause,
                'requirement' => $item->requirement,
                'considerations' => $item->considerations,
                'status' => $item->status,
                'status_label' => IsoInternalAuditChecklistItem::STATUSES[$item->status] ?? $item->status,
                'notes' => $item->notes,
                'evidence' => $item->evidence,
                'evidence_original_name' => $item->evidence_original_name,
                'evidence_url' => $item->evidence_path
                    ? route('iso-17025.internal-audits.checklist-evidence', $item)
                    : null,
            ])->values(),
            'findings' => $isoInternalAudit->findings->map(fn (IsoInternalAuditFinding $finding) => [
                'id' => $finding->id,
                'classification' => $finding->classification,
                'classification_label' => IsoInternalAuditFinding::CLASSIFICATIONS[$finding->classification] ?? $finding->classification,
                'clause' => $finding->clause,
                'title' => $finding->title,
                'description' => $finding->description,
                'evidence' => $finding->evidence,
                'recommendation' => $finding->recommendation,
                'checklist_requirement' => $finding->checklistItem?->requirement,
                'nonconformity' => $finding->nonconformity ? [
                    'number' => $finding->nonconformity->number,
                    'status' => $finding->nonconformity->status,
                    'status_label' => $finding->nonconformity->status_label,
                    'due_on' => $finding->nonconformity->due_on->format('Y-m-d'),
                    'url' => route('iso-17025.nonconformities.show', $finding->nonconformity),
                ] : null,
            ])->values(),
            'checklistStatuses' => IsoInternalAuditChecklistItem::STATUSES,
            'findingClassifications' => IsoInternalAuditFinding::CLASSIFICATIONS,
            'auditors' => IsoPersonnel::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'canManage' => $this->canManageQuality($request),
            'canWork' => $this->canWorkOnAudit($request, $isoInternalAudit),
        ]);
    }

    public function storeProgram(Request $request): RedirectResponse
    {
        $this->authorizeQualityManager($request);

        $data = $request->validate([
            'number' => ['required', 'string', 'max:40', 'unique:iso_internal_audit_programs,number'],
            'name' => ['required', 'string', 'max:255'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'audit_type' => ['nullable', 'string', 'max:60'],
            'objectives' => ['nullable', 'string', 'max:5000'],
            'scope' => ['nullable', 'string', 'max:5000'],
            'criteria' => ['nullable', 'string', 'max:5000'],
            'frequency' => ['nullable', 'string', 'max:60'],
            'planned_on' => ['nullable', 'date'],
            'method' => ['nullable', 'string', 'max:5000'],
            'lead_auditor_personnel_id' => ['nullable', 'integer', 'exists:iso_personnel,id'],
            'audit_team' => ['nullable', 'string', 'max:5000'],
            'responsibility' => ['nullable', 'string', 'max:5000'],
            'planning_requirements' => ['nullable', 'string', 'max:5000'],
            'reporting' => ['nullable', 'string', 'max:5000'],
        ]);
        $program = IsoInternalAuditProgram::query()->create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        AuditLogger::log('iso_internal_audit_program.created', 'Membuat program audit internal '.$program->name.' tahun '.$program->year, $program);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Program audit internal berhasil dibuat.']);

        return back();
    }

    public function storeAudit(Request $request): RedirectResponse
    {
        $this->authorizeQualityManager($request);

        $data = $request->validate([
            'iso_internal_audit_program_id' => ['required', 'integer', Rule::exists('iso_internal_audit_programs', 'id')->where('status', 'aktif')],
            'scheduled_on' => ['required', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:scheduled_on'],
            'auditor_personnel_id' => ['required', 'integer', Rule::exists('iso_personnel', 'id')->where('is_active', true)],
            'scope' => ['required', 'string', 'max:5000'],
        ]);
        $program = IsoInternalAuditProgram::query()->whereKey($data['iso_internal_audit_program_id'])->firstOrFail();

        $audit = DB::transaction(function () use ($request, $data, $program) {
            $audit = IsoInternalAudit::query()->create([
                ...$data,
                'audit_type' => $program->audit_type,
                'criteria' => $program->criteria,
                'standard' => 'SNI ISO/IEC 17025:2017',
                'created_by' => $request->user()->id,
            ]);
            $audit->update([
                'audit_code' => sprintf('IA-%d-%04d', $audit->scheduled_on->year, $audit->id),
            ]);

            return $audit;
        });

        AuditLogger::log('iso_internal_audit.created', 'Menjadwalkan audit internal '.$audit->audit_code, $audit);
        $auditor = IsoPersonnel::query()->with('user')->whereKey($data['auditor_personnel_id'])->first();
        $this->notifyPersonnel(
            $auditor,
            'Jadwal audit internal',
            'Anda ditugaskan sebagai auditor '.$audit->audit_code.' pada '.$audit->scheduled_on->format('d-m-Y').'.',
            'info',
            route('iso-17025.internal-audits.show', $audit),
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal audit internal berhasil dibuat.']);

        return back();
    }

    public function start(Request $request, IsoInternalAudit $isoInternalAudit): RedirectResponse
    {
        $this->authorizeAuditWork($request, $isoInternalAudit);
        abort_unless($isoInternalAudit->status === 'terjadwal', 422, 'Audit tidak berstatus terjadwal.');

        $oldValues = ['status' => $isoInternalAudit->status];
        $isoInternalAudit->update(['status' => 'berlangsung']);
        AuditLogger::log('iso_internal_audit.started', 'Memulai audit internal '.$isoInternalAudit->audit_code, $isoInternalAudit, $oldValues, ['status' => $isoInternalAudit->status]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Audit internal dimulai.']);

        return back();
    }

    public function storeChecklistItem(Request $request, IsoInternalAudit $isoInternalAudit): RedirectResponse
    {
        $this->authorizeAuditWork($request, $isoInternalAudit);
        $this->ensureAuditEditable($isoInternalAudit);

        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('iso_internal_audit_checklist_items', 'id')->where('iso_internal_audit_id', $isoInternalAudit->id)],
            'kind' => ['nullable', Rule::in(array_keys(IsoInternalAuditChecklistItem::KINDS))],
            'clause' => ['nullable', 'string', 'max:80'],
            'requirement' => ['required', 'string', 'max:2000'],
            'considerations' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['sort_order'] ??= (int) ($isoInternalAudit->checklistItems()->max('sort_order') ?? 0) + 1;
        $item = $isoInternalAudit->checklistItems()->create($data);
        // Target the durable parent audit, not a checklist item that may later
        // be deleted: a removed item must not leave a dangling log reference.
        AuditLogger::log('iso_internal_audit.checklist.created', 'Menambahkan butir checklist untuk '.$isoInternalAudit->audit_code, $isoInternalAudit, [], [
            'checklist_item_id' => $item->id,
            'requirement' => $item->requirement,
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Butir checklist ditambahkan.']);

        return back();
    }

    public function manageChecklist(Request $request): Response
    {
        $canManage = $this->canManageQuality($request);
        $audits = $this->availableChecklistAudits($request)
            ->with(['program:id,name,year', 'auditor:id,name'])
            ->latest('scheduled_on')
            ->latest('id')
            ->limit(50)
            ->get()
            ->toArray();

        $auditOptions = [];
        foreach ($audits as $audit) {
            $auditOptions[] = [
                'id' => $audit['id'],
                'audit_code' => $audit['audit_code'],
                'status' => $audit['status'],
                'status_label' => IsoInternalAudit::STATUSES[$audit['status']] ?? $audit['status'],
                'program_name' => $audit['program']['name'],
                'year' => $audit['program']['year'],
                'scope' => $audit['scope'],
                'auditor_name' => $audit['auditor']['name'],
            ];
        }

        $filters = $request->validate([
            'audit' => ['nullable', 'integer'],
        ]);
        $requestedAuditId = $filters['audit'] ?? ($auditOptions[0]['id'] ?? null);

        $selectedAudit = null;
        $checklistItems = [];
        if ($requestedAuditId !== null) {
            $audit = $this->availableChecklistAudits($request)
                ->with(['program:id,name,year', 'auditor:id,name'])
                ->whereKey($requestedAuditId)
                ->first();

            if ($audit instanceof IsoInternalAudit) {
                $selectedAudit = [
                    'id' => $audit->id,
                    'audit_code' => $audit->audit_code,
                    'status' => $audit->status,
                    'status_label' => $audit->status_label,
                    'program_name' => data_get($audit, 'program.name'),
                    'year' => data_get($audit, 'program.year'),
                    'scope' => $audit->scope,
                    'auditor_name' => data_get($audit, 'auditor.name'),
                ];

                foreach ($audit->checklistItems()->get()->toArray() as $item) {
                    $checklistItems[] = [
                        'id' => $item['id'],
                        'parent_id' => $item['parent_id'],
                        'kind' => $item['kind'],
                        'sort_order' => $item['sort_order'],
                        'clause' => $item['clause'],
                        'requirement' => $item['requirement'],
                        'considerations' => $item['considerations'],
                        'status' => $item['status'],
                        'status_label' => IsoInternalAuditChecklistItem::STATUSES[$item['status']] ?? $item['status'],
                        'notes' => $item['notes'],
                        'evidence' => $item['evidence'],
                    ];
                }
            }
        }

        return Inertia::render('iso-17025/internal-audits/checklist', [
            'audits' => $auditOptions,
            'selectedAudit' => $selectedAudit,
            'selectedAuditId' => $selectedAudit['id'] ?? null,
            'checklistItems' => $checklistItems,
            'checklistStatuses' => IsoInternalAuditChecklistItem::STATUSES,
            'checklistKinds' => IsoInternalAuditChecklistItem::KINDS,
            'checkResults' => IsoInternalAuditChecklistItem::CHECK_RESULTS,
            'printUrl' => $selectedAudit
                ? route('iso-17025.internal-audits.checklist.print', $selectedAudit['id'])
                : null,
            'canManage' => $canManage,
        ]);
    }

    public function updateChecklistDefinition(Request $request, IsoInternalAudit $isoInternalAudit, IsoInternalAuditChecklistItem $item): RedirectResponse
    {
        $this->authorizeAuditWork($request, $isoInternalAudit);
        $this->ensureAuditEditable($isoInternalAudit);
        abort_unless($item->iso_internal_audit_id === $isoInternalAudit->id, 404);

        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('iso_internal_audit_checklist_items', 'id')->where('iso_internal_audit_id', $isoInternalAudit->id)->whereNot('id', $item->id)],
            'kind' => ['nullable', Rule::in(array_keys(IsoInternalAuditChecklistItem::KINDS))],
            'clause' => ['nullable', 'string', 'max:80'],
            'requirement' => ['required', 'string', 'max:2000'],
            'considerations' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
        $fields = ['checklist_item_id', 'parent_id', 'kind', 'clause', 'requirement', 'considerations', 'sort_order'];
        $oldValues = ['checklist_item_id' => $item->id] + $item->only(array_slice($fields, 1));
        $item->update($data);

        AuditLogger::log('iso_internal_audit.checklist.definition_updated', 'Memperbarui butir checklist '.$isoInternalAudit->audit_code, $isoInternalAudit, $oldValues, ['checklist_item_id' => $item->id] + $item->only(array_slice($fields, 1)));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Butir checklist berhasil diperbarui.']);

        return back();
    }

    public function destroyChecklistItem(Request $request, IsoInternalAudit $isoInternalAudit, IsoInternalAuditChecklistItem $item): RedirectResponse
    {
        $this->authorizeAuditWork($request, $isoInternalAudit);
        $this->ensureAuditEditable($isoInternalAudit);
        abort_unless($item->iso_internal_audit_id === $isoInternalAudit->id, 404);

        $evidencePath = $item->evidence_path;
        $item->delete();
        if ($evidencePath) {
            Storage::disk('local')->delete($evidencePath);
        }

        AuditLogger::log('iso_internal_audit.checklist.deleted', 'Menghapus butir checklist '.$isoInternalAudit->audit_code, $isoInternalAudit, [
            'checklist_item_id' => $item->id,
            'requirement' => $item->requirement,
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Butir checklist berhasil dihapus.']);

        return back();
    }

    public function updateChecklistItem(Request $request, IsoInternalAudit $isoInternalAudit, IsoInternalAuditChecklistItem $item): RedirectResponse
    {
        $this->authorizeAuditWork($request, $isoInternalAudit);
        $this->ensureAuditInProgress($isoInternalAudit);
        abort_unless($item->iso_internal_audit_id === $isoInternalAudit->id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(IsoInternalAuditChecklistItem::STATUSES))],
            'notes' => ['nullable', 'string', 'max:3000'],
            'evidence' => ['nullable', 'string', 'max:5000'],
            'evidence_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);
        $file = $data['evidence_file'] ?? null;
        unset($data['evidence_file']);
        $oldValues = $item->only(['status', 'notes', 'evidence']);
        $previousEvidencePath = $item->evidence_path;
        if ($file) {
            $data['evidence_path'] = $file->store('iso-17025/audit-evidence', 'local');
            $data['evidence_original_name'] = $file->getClientOriginalName();
        }
        $data['completed_by'] = $request->user()->id;
        $data['completed_at'] = now();

        try {
            DB::transaction(fn () => $item->update($data));
        } catch (Throwable $exception) {
            if ($file && isset($data['evidence_path'])) {
                Storage::disk('local')->delete($data['evidence_path']);
            }
            throw $exception;
        }
        if ($file && $previousEvidencePath) {
            Storage::disk('local')->delete($previousEvidencePath);
        }

        AuditLogger::log('iso_internal_audit.checklist.updated', 'Memperbarui checklist audit '.$isoInternalAudit->audit_code, $item, $oldValues, $item->only(['status', 'notes', 'evidence']));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Checklist audit berhasil diperbarui.']);

        return back();
    }

    public function storeFinding(Request $request, IsoInternalAudit $isoInternalAudit): RedirectResponse
    {
        $this->authorizeAuditWork($request, $isoInternalAudit);
        $this->ensureAuditInProgress($isoInternalAudit);

        $data = $request->validate([
            'iso_internal_audit_checklist_item_id' => [
                'nullable',
                'integer',
                Rule::exists('iso_internal_audit_checklist_items', 'id')
                    ->where('iso_internal_audit_id', $isoInternalAudit->id),
            ],
            'classification' => ['required', Rule::in(array_keys(IsoInternalAuditFinding::CLASSIFICATIONS))],
            'clause' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'evidence' => ['required', 'string', 'max:5000'],
            'recommendation' => ['nullable', 'string', 'max:3000'],
        ]);
        $finding = $isoInternalAudit->findings()->create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        AuditLogger::log('iso_internal_audit.finding.created', 'Mencatat temuan audit '.$finding->title.' pada '.$isoInternalAudit->audit_code, $finding);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Temuan audit berhasil dicatat.']);

        return back();
    }

    public function complete(Request $request, IsoInternalAudit $isoInternalAudit): RedirectResponse
    {
        $this->authorizeAuditWork($request, $isoInternalAudit);
        $this->ensureAuditInProgress($isoInternalAudit);

        $data = $request->validate([
            'report_number' => ['required', 'string', 'max:80', Rule::unique('iso_internal_audits', 'report_number')->ignore($isoInternalAudit->id)],
            'report_summary' => ['required', 'string', 'max:8000'],
            'report_conclusion' => ['required', 'string', 'max:5000'],
            'lab_name' => ['nullable', 'string', 'max:255'],
            'standard' => ['nullable', 'string', 'max:120'],
            'date_to' => ['nullable', 'date', 'after_or_equal:scheduled_on'],
            'audit_type' => ['nullable', 'string', 'max:60'],
            'audit_objectives' => ['nullable', 'array'],
            'audit_objectives.*' => [Rule::in(['kesesuaian_sm', 'kinerja_peluang', 'efektivitas_sm'])],
            'observation_count' => ['nullable', 'integer', 'min:0'],
            'observation_notes' => ['nullable', 'string', 'max:5000'],
            'nc_category1_due_on' => ['nullable', 'date'],
            'nc_category2_due_on' => ['nullable', 'date'],
            'auditee_representative' => ['nullable', 'string', 'max:255'],
            'auditee_paraf' => ['nullable', 'string', 'max:255'],
            'auditor_paraf' => ['nullable', 'string', 'max:255'],
            'report_signed_on' => ['nullable', 'date'],
            'report_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:20480'],
        ]);
        $data['audit_objectives'] ??= [];
        $checklist = $isoInternalAudit->checklistItems();
        if (! $checklist->exists() || $checklist->where('status', 'belum_diperiksa')->exists()) {
            throw ValidationException::withMessages([
                'report_summary' => 'Lengkapi semua butir checklist sebelum menerbitkan laporan audit.',
            ]);
        }
        if ($isoInternalAudit->findings()
            ->whereIn('classification', ['mayor', 'minor'])
            ->whereDoesntHave('nonconformity')
            ->exists()) {
            throw ValidationException::withMessages([
                'report_summary' => 'Setiap temuan mayor/minor harus dihubungkan dengan rekaman ketidaksesuaian.',
            ]);
        }

        $file = $data['report_file'] ?? null;
        unset($data['report_file']);
        if ($file) {
            $data['report_path'] = $file->store('iso-17025/audit-reports', 'local');
            $data['report_original_name'] = $file->getClientOriginalName();
        }
        $data['status'] = 'selesai';
        $data['completed_on'] = today();

        try {
            DB::transaction(fn () => $isoInternalAudit->update($data));
        } catch (Throwable $exception) {
            if ($file && isset($data['report_path'])) {
                Storage::disk('local')->delete($data['report_path']);
            }
            throw $exception;
        }

        AuditLogger::log('iso_internal_audit.completed', 'Menerbitkan laporan audit '.$isoInternalAudit->audit_code, $isoInternalAudit);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Laporan audit diterbitkan dan audit ditandai selesai.']);

        return back();
    }

    public function downloadReport(Request $request, IsoInternalAudit $isoInternalAudit): StreamedResponse
    {
        abort_unless(IsoAuthorization::canAccessAudit($request->user(), $isoInternalAudit), 403);
        abort_unless($isoInternalAudit->report_path && Storage::disk('local')->exists($isoInternalAudit->report_path), 404);

        return Storage::disk('local')->download(
            $isoInternalAudit->report_path,
            basename($isoInternalAudit->report_original_name ?? $isoInternalAudit->report_path),
        );
    }

    public function downloadChecklistEvidence(Request $request, IsoInternalAuditChecklistItem $item): StreamedResponse
    {
        abort_unless(IsoAuthorization::canAccessAuditItem($request->user(), $item), 403);
        abort_unless($item->evidence_path && Storage::disk('local')->exists($item->evidence_path), 404);

        return Storage::disk('local')->download(
            $item->evidence_path,
            basename($item->evidence_original_name ?? $item->evidence_path),
        );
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

    private function authorizeQualityManager(Request $request): void
    {
        abort_unless($this->canManageQuality($request), 403);
    }

    private function authorizeAuditWork(Request $request, IsoInternalAudit $audit): void
    {
        abort_unless($this->canWorkOnAudit($request, $audit), 403);
    }

    private function ensureAuditInProgress(IsoInternalAudit $audit): void
    {
        abort_unless($audit->status === 'berlangsung', 422, 'Checklist dan temuan hanya dapat diperbarui saat audit berlangsung.');
    }

    /**
     * @return Builder<IsoInternalAudit>
     */
    private function availableChecklistAudits(Request $request): Builder
    {
        return IsoInternalAudit::query()
            ->whereIn('status', ['terjadwal', 'berlangsung'])
            ->when(! $this->canManageQuality($request), function (Builder $query) use ($request) {
                $query->whereHas('auditor', fn (Builder $auditor) => $auditor
                    ->where('user_id', $request->user()->id)
                    ->where('is_active', true));
            });
    }

    private function ensureAuditEditable(IsoInternalAudit $audit): void
    {
        abort_unless(in_array($audit->status, ['terjadwal', 'berlangsung'], true), 422, 'Daftar periksa hanya dapat diubah saat audit terjadwal atau berlangsung.');
    }

    private function notifyPersonnel(?IsoPersonnel $person, string $title, string $message, string $type, string $link): void
    {
        if ($person?->user?->is_active) {
            Notify::send($person->user_id, $title, $message, $type, $link);

            return;
        }

        Notify::admins($title, $message, $type, $link);
    }
}

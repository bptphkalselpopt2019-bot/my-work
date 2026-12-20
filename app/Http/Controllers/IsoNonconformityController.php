<?php

namespace App\Http\Controllers;

use App\Models\IsoInternalAuditFinding;
use App\Models\IsoNonconformity;
use App\Models\IsoNonconformityEvent;
use App\Models\IsoPersonnel;
use App\Support\AuditLogger;
use App\Support\IsoAuthorization;
use App\Support\Notify;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class IsoNonconformityController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(array_keys(IsoNonconformity::STATUSES))],
            'finding_id' => ['nullable', 'integer', 'exists:iso_internal_audit_findings,id'],
        ]);
        $items = IsoNonconformity::query()
            ->with(['responsible:id,name', 'finding.audit:id,audit_code'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('responsible', fn (Builder $person) => $person->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('finding.audit', fn (Builder $audit) => $audit->where('audit_code', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('due_on')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (IsoNonconformity $item) => [
                'id' => $item->id,
                'number' => $item->number,
                'title' => $item->title,
                'responsible_name' => $item->responsible->name,
                'due_on' => $item->due_on->format('Y-m-d'),
                'status' => $item->status,
                'status_label' => $item->status_label,
                'overdue' => $item->isOverdue(),
                'audit_code' => $item->finding?->audit?->audit_code,
                'ncr_date' => $item->ncr_date?->format('Y-m-d'),
                'category' => $item->category,
                'clause' => $item->clause,
            ]);

        return Inertia::render('iso-17025/nonconformities/index', [
            'nonconformities' => $items,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'statuses' => IsoNonconformity::STATUSES,
            'categories' => IsoNonconformity::CATEGORIES,
            'findings' => IsoInternalAuditFinding::query()
                ->with(['audit:id,audit_code', 'nonconformity:id,iso_internal_audit_finding_id'])
                ->whereIn('classification', ['mayor', 'minor'])
                ->whereDoesntHave('nonconformity')
                ->latest()
                ->limit(100)
                ->get()
                ->map(fn (IsoInternalAuditFinding $finding) => [
                    'id' => $finding->id,
                    'audit_code' => $finding->audit->audit_code,
                    'title' => $finding->title,
                    'description' => $finding->description,
                ]),
            'personnel' => IsoPersonnel::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'position'])
                ->map(fn (IsoPersonnel $person) => [
                    'id' => $person->id,
                    'name' => $person->name,
                    'position' => $person->position_label,
                ]),
            'canManage' => $this->canManageQuality($request),
            'initialFindingId' => isset($filters['finding_id']) ? (int) $filters['finding_id'] : null,
            'stats' => [
                'open' => IsoNonconformity::whereIn('status', IsoNonconformity::ACTIVE_STATUSES)->count(),
                'overdue' => IsoNonconformity::whereIn('status', IsoNonconformity::ACTIVE_STATUSES)
                    ->whereDate('due_on', '<', today())
                    ->count(),
                'awaiting_verification' => IsoNonconformity::where('status', 'menunggu_verifikasi')->count(),
                'closed' => IsoNonconformity::where('status', 'ditutup')->count(),
            ],
        ]);
    }

    public function show(Request $request, IsoNonconformity $isoNonconformity): Response
    {
        $isoNonconformity->load([
            'responsible:id,name,position,user_id',
            'finding.audit:id,audit_code',
            'creator:id,name',
            'verifier:id,name',
            'effectivenessEvaluator:id,name',
            'events.user:id,name',
        ]);

        return Inertia::render('iso-17025/nonconformities/show', [
            'item' => [
                'id' => $isoNonconformity->id,
                'number' => $isoNonconformity->number,
                'title' => $isoNonconformity->title,
                'problem_description' => $isoNonconformity->problem_description,
                'ncr_date' => $isoNonconformity->ncr_date?->format('Y-m-d'),
                'auditor_observer_name' => $isoNonconformity->auditor_observer_name,
                'auditor_function' => $isoNonconformity->auditor_function,
                'auditi_pic_name' => $isoNonconformity->auditi_pic_name,
                'auditi_function' => $isoNonconformity->auditi_function,
                'source_of_finding' => $isoNonconformity->source_of_finding,
                'criteria_violated' => $isoNonconformity->criteria_violated,
                'category' => $isoNonconformity->category,
                'clause' => $isoNonconformity->clause,
                'document_item' => $isoNonconformity->document_item,
                'root_cause_investigated_by' => $isoNonconformity->root_cause_investigated_by,
                'correction_by' => $isoNonconformity->correction_by,
                'corrective_action_by' => $isoNonconformity->corrective_action_by,
                'conclusion' => $isoNonconformity->conclusion,
                'update_risk_register' => (bool) $isoNonconformity->update_risk_register,
                'correction' => $isoNonconformity->correction,
                'root_cause' => $isoNonconformity->root_cause,
                'corrective_action' => $isoNonconformity->corrective_action,
                'action_evidence_original_name' => $isoNonconformity->action_evidence_original_name,
                'action_evidence_url' => $isoNonconformity->action_evidence_path
                    ? route('iso-17025.nonconformities.evidence', $isoNonconformity)
                    : null,
                'correction_evidence_original_name' => $isoNonconformity->correction_evidence_original_name,
                'correction_evidence_url' => $isoNonconformity->correction_evidence_path
                    ? route('iso-17025.nonconformities.correction-evidence', $isoNonconformity)
                    : null,
                'corrective_evidence_original_name' => $isoNonconformity->corrective_evidence_original_name,
                'corrective_evidence_url' => $isoNonconformity->corrective_evidence_path
                    ? route('iso-17025.nonconformities.corrective-evidence', $isoNonconformity)
                    : null,
                'print_url' => route('iso-17025.nonconformities.print', $isoNonconformity),
                'responsible_personnel_id' => $isoNonconformity->responsible_personnel_id,
                'responsible_name' => $isoNonconformity->responsible->name,
                'due_on' => $isoNonconformity->due_on->format('Y-m-d'),
                'status' => $isoNonconformity->status,
                'status_label' => $isoNonconformity->status_label,
                'overdue' => $isoNonconformity->isOverdue(),
                'audit_finding' => $isoNonconformity->finding ? [
                    'title' => $isoNonconformity->finding->title,
                    'classification' => $isoNonconformity->finding->classification,
                    'audit_code' => $isoNonconformity->finding->audit->audit_code,
                    'url' => route('iso-17025.internal-audits.show', $isoNonconformity->finding->audit),
                ] : null,
                'verification_result' => $isoNonconformity->verification_result,
                'verification_notes' => $isoNonconformity->verification_notes,
                'verified_by_name' => $isoNonconformity->verifier?->name,
                'verified_at' => $isoNonconformity->verified_at?->toIso8601String(),
                'effectiveness_result' => $isoNonconformity->effectiveness_result,
                'effectiveness_notes' => $isoNonconformity->effectiveness_notes,
                'effectiveness_evaluator_name' => $isoNonconformity->effectivenessEvaluator?->name,
                'effectiveness_evaluated_at' => $isoNonconformity->effectiveness_evaluated_at?->toIso8601String(),
                'created_by_name' => $isoNonconformity->creator?->name,
            ],
            'events' => $isoNonconformity->events->map(fn (IsoNonconformityEvent $event) => [
                'id' => $event->id,
                'action' => $event->action,
                'description' => $event->description,
                'old_values' => $event->old_values,
                'new_values' => $event->new_values,
                'user_name' => $event->user?->name,
                'created_at' => $event->created_at?->toIso8601String(),
            ])->values(),
            'personnel' => IsoPersonnel::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'position', 'employee_number'])
                ->map(fn (IsoPersonnel $person) => [
                    'id' => $person->id,
                    'name' => $person->name,
                    'position' => $person->position_label,
                    'employee_number' => $person->employee_number,
                ]),
            'categories' => IsoNonconformity::CATEGORIES,
            'canManage' => $this->canManageQuality($request),
            'canUpdateActions' => $this->canUpdateActions($request, $isoNonconformity),
            'canVerify' => $this->canManageQuality($request)
                && $isoNonconformity->status === 'menunggu_verifikasi'
                && $isoNonconformity->responsible->user_id !== $request->user()->id,
            'canEvaluateEffectiveness' => $this->canManageQuality($request)
                && $isoNonconformity->status === 'menunggu_efektivitas'
                && $isoNonconformity->responsible->user_id !== $request->user()->id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeQualityManager($request);

        $data = $request->validate([
            'iso_internal_audit_finding_id' => ['nullable', 'integer', 'exists:iso_internal_audit_findings,id'],
            'title' => ['required', 'string', 'max:255'],
            'problem_description' => ['required', 'string', 'max:5000'],
            'ncr_date' => ['nullable', 'date'],
            'auditor_observer_name' => ['nullable', 'string', 'max:255'],
            'auditor_function' => ['nullable', 'string', 'max:255'],
            'auditi_pic_name' => ['nullable', 'string', 'max:255'],
            'auditi_function' => ['nullable', 'string', 'max:255'],
            'source_of_finding' => ['nullable', 'string', 'max:5000'],
            'criteria_violated' => ['nullable', 'string', 'max:5000'],
            'category' => ['nullable', Rule::in(array_keys(IsoNonconformity::CATEGORIES))],
            'clause' => ['nullable', 'string', 'max:80'],
            'document_item' => ['nullable', 'string', 'max:120'],
            'update_risk_register' => ['nullable', 'boolean'],
            'responsible_personnel_id' => ['required', 'integer', Rule::exists('iso_personnel', 'id')->where('is_active', true)],
            'due_on' => ['required', 'date', 'after_or_equal:today'],
            'correction_evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'corrective_evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);
        $data['ncr_date'] ??= today()->format('Y-m-d');

        if (! empty($data['iso_internal_audit_finding_id'])) {
            $finding = IsoInternalAuditFinding::query()->with('nonconformity')->whereKey($data['iso_internal_audit_finding_id'])->firstOrFail();
            if (! in_array($finding->classification, ['mayor', 'minor'], true)) {
                throw ValidationException::withMessages(['iso_internal_audit_finding_id' => 'Hanya temuan mayor/minor yang menjadi ketidaksesuaian.']);
            }
            if ($finding->nonconformity) {
                throw ValidationException::withMessages(['iso_internal_audit_finding_id' => 'Temuan ini sudah terhubung dengan ketidaksesuaian.']);
            }
            $data['category'] ??= $finding->classification === 'mayor' ? 'kategori_1' : 'kategori_2';
            $data['clause'] ??= $finding->clause;
            $data['criteria_violated'] ??= $finding->clause;
            $data['source_of_finding'] ??= 'Audit Internal '.$finding->audit->audit_code;
        }

        $newPaths = [];
        $this->applyEvidenceFiles($data, $newPaths);

        try {
            $nonconformity = DB::transaction(function () use ($request, $data) {
                $nonconformity = IsoNonconformity::query()->create([
                    ...$data,
                    'created_by' => $request->user()->id,
                ]);
                $nonconformity->update([
                    'number' => sprintf('NC-%d-%04d', now()->year, $nonconformity->id),
                ]);
                $this->recordEvent(
                    $nonconformity,
                    $request,
                    'created',
                    'Membuat rekaman ketidaksesuaian.',
                    [],
                    $this->snapshot($nonconformity),
                );

                return $nonconformity;
            });
        } catch (Throwable $exception) {
            $this->deleteEvidencePaths($newPaths);
            throw $exception;
        }

        AuditLogger::log('iso_nonconformity.created', 'Membuat ketidaksesuaian '.$nonconformity->number, $nonconformity);
        $responsible = IsoPersonnel::query()->with('user')->whereKey($data['responsible_personnel_id'])->first();
        $this->notifyPersonnel(
            $responsible,
            'Ketidaksesuaian ditugaskan',
            $nonconformity->number.' ditugaskan kepada Anda dengan tenggat '.$nonconformity->due_on->format('d-m-Y').'.',
            route('iso-17025.nonconformities.show', $nonconformity),
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ketidaksesuaian berhasil dicatat.']);

        return to_route('iso-17025.nonconformities.show', $nonconformity);
    }

    public function updateAssignment(Request $request, IsoNonconformity $isoNonconformity): RedirectResponse
    {
        $this->authorizeQualityManager($request);
        abort_unless($isoNonconformity->status !== 'ditutup', 422, 'Ketidaksesuaian yang sudah ditutup tidak dapat diubah.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'problem_description' => ['required', 'string', 'max:5000'],
            'ncr_date' => ['nullable', 'date'],
            'auditor_observer_name' => ['nullable', 'string', 'max:255'],
            'auditor_function' => ['nullable', 'string', 'max:255'],
            'auditi_pic_name' => ['nullable', 'string', 'max:255'],
            'auditi_function' => ['nullable', 'string', 'max:255'],
            'source_of_finding' => ['nullable', 'string', 'max:5000'],
            'criteria_violated' => ['nullable', 'string', 'max:5000'],
            'category' => ['nullable', Rule::in(array_keys(IsoNonconformity::CATEGORIES))],
            'clause' => ['nullable', 'string', 'max:80'],
            'document_item' => ['nullable', 'string', 'max:120'],
            'responsible_personnel_id' => ['required', 'integer', Rule::exists('iso_personnel', 'id')->where('is_active', true)],
            'due_on' => ['required', 'date', 'after_or_equal:today'],
        ]);
        $oldValues = $this->snapshot($isoNonconformity);
        $oldResponsibleId = $isoNonconformity->responsible_personnel_id;
        $isoNonconformity->update([
            ...$data,
            'last_deadline_notification_at' => null,
        ]);
        $this->recordEvent($isoNonconformity, $request, 'assignment_updated', 'Memperbarui PIC atau tenggat ketidaksesuaian.', $oldValues, $this->snapshot($isoNonconformity));
        AuditLogger::log('iso_nonconformity.assignment_updated', 'Memperbarui penugasan ketidaksesuaian '.$isoNonconformity->number, $isoNonconformity, $oldValues, $this->snapshot($isoNonconformity));

        if ((int) $data['responsible_personnel_id'] !== $oldResponsibleId) {
            $responsible = IsoPersonnel::query()->with('user')->whereKey($data['responsible_personnel_id'])->first();
            $this->notifyPersonnel(
                $responsible,
                'Ketidaksesuaian ditugaskan',
                $isoNonconformity->number.' ditugaskan kepada Anda dengan tenggat '.$isoNonconformity->due_on->format('d-m-Y').'.',
                route('iso-17025.nonconformities.show', $isoNonconformity),
            );
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'PIC dan tenggat ketidaksesuaian diperbarui.']);

        return back();
    }

    public function updateActions(Request $request, IsoNonconformity $isoNonconformity): RedirectResponse
    {
        abort_unless($this->canUpdateActions($request, $isoNonconformity), 403);

        $data = $request->validate([
            'correction' => ['nullable', 'string', 'max:5000'],
            'root_cause' => ['nullable', 'string', 'max:5000'],
            'corrective_action' => ['nullable', 'string', 'max:5000'],
            'root_cause_investigated_by' => ['nullable', 'string', 'max:255'],
            'correction_by' => ['nullable', 'string', 'max:255'],
            'corrective_action_by' => ['nullable', 'string', 'max:255'],
            'action_evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'correction_evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'corrective_evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);
        $oldValues = $this->snapshot($isoNonconformity);
        $previousPaths = $this->previousEvidencePaths($isoNonconformity);
        $newPaths = [];
        $this->applyEvidenceFiles($data, $newPaths);
        if ($isoNonconformity->status === 'terbuka') {
            $data['status'] = 'dalam_tindakan';
        }

        try {
            DB::transaction(fn () => $isoNonconformity->update($data));
        } catch (Throwable $exception) {
            $this->deleteEvidencePaths($newPaths);
            throw $exception;
        }
        $this->deleteReplacedEvidence($previousPaths, $data);

        $this->recordEvent($isoNonconformity, $request, 'actions_updated', 'Menyimpan tindakan koreksi dan analisis akar penyebab.', $oldValues, $this->snapshot($isoNonconformity));
        AuditLogger::log('iso_nonconformity.actions_updated', 'Memperbarui tindakan ketidaksesuaian '.$isoNonconformity->number, $isoNonconformity, $oldValues, $this->snapshot($isoNonconformity));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tindakan ketidaksesuaian berhasil disimpan.']);

        return back();
    }

    public function submitForVerification(Request $request, IsoNonconformity $isoNonconformity): RedirectResponse
    {
        abort_unless($this->canUpdateActions($request, $isoNonconformity), 403);
        if (! in_array($isoNonconformity->status, ['terbuka', 'dalam_tindakan'], true)) {
            abort(422, 'Status ketidaksesuaian tidak dapat diajukan untuk verifikasi.');
        }

        $data = $request->validate([
            'correction' => ['required', 'string', 'max:5000'],
            'root_cause' => ['required', 'string', 'max:5000'],
            'corrective_action' => ['required', 'string', 'max:5000'],
            'root_cause_investigated_by' => ['nullable', 'string', 'max:255'],
            'correction_by' => ['nullable', 'string', 'max:255'],
            'corrective_action_by' => ['nullable', 'string', 'max:255'],
            'action_evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'correction_evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'corrective_evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);
        $oldValues = $this->snapshot($isoNonconformity);
        $previousPaths = $this->previousEvidencePaths($isoNonconformity);
        $newPaths = [];
        $this->applyEvidenceFiles($data, $newPaths);
        $data['status'] = 'menunggu_verifikasi';
        $data['verification_result'] = null;
        $data['verification_notes'] = null;
        $data['verified_by'] = null;
        $data['verified_at'] = null;
        $data['effectiveness_result'] = null;
        $data['effectiveness_notes'] = null;
        $data['effectiveness_evaluated_by'] = null;
        $data['effectiveness_evaluated_at'] = null;
        $data['closed_at'] = null;

        try {
            DB::transaction(fn () => $isoNonconformity->update($data));
        } catch (Throwable $exception) {
            $this->deleteEvidencePaths($newPaths);
            throw $exception;
        }
        $this->deleteReplacedEvidence($previousPaths, $data);

        $this->recordEvent($isoNonconformity, $request, 'submitted_for_verification', 'PIC mengajukan tindakan untuk verifikasi.', $oldValues, $this->snapshot($isoNonconformity));
        AuditLogger::log('iso_nonconformity.submitted', 'Mengajukan ketidaksesuaian '.$isoNonconformity->number.' untuk verifikasi', $isoNonconformity, $oldValues, $this->snapshot($isoNonconformity));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tindakan diajukan untuk verifikasi.']);

        return back();
    }

    public function verify(Request $request, IsoNonconformity $isoNonconformity): RedirectResponse
    {
        $this->authorizeQualityManager($request);
        abort_unless($isoNonconformity->status === 'menunggu_verifikasi', 422, 'Ketidaksesuaian belum menunggu verifikasi.');
        $this->preventSelfVerification($request, $isoNonconformity, 'verification_result');

        $data = $request->validate([
            'verification_result' => ['required', Rule::in(['diterima', 'perlu_perbaikan'])],
            'verification_notes' => ['required', 'string', 'max:5000'],
            'conclusion' => ['nullable', 'string', 'max:5000'],
        ]);
        $oldValues = $this->snapshot($isoNonconformity);
        $data['status'] = $data['verification_result'] === 'diterima' ? 'menunggu_efektivitas' : 'dalam_tindakan';
        $data['verified_by'] = $request->user()->id;
        $data['verified_at'] = now();
        $isoNonconformity->update($data);
        $this->recordEvent($isoNonconformity, $request, 'verified', 'Mencatat verifikasi tindakan korektif.', $oldValues, $this->snapshot($isoNonconformity));
        AuditLogger::log('iso_nonconformity.verified', 'Memverifikasi ketidaksesuaian '.$isoNonconformity->number, $isoNonconformity, $oldValues, $this->snapshot($isoNonconformity));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hasil verifikasi berhasil dicatat.']);

        return back();
    }

    public function evaluateEffectiveness(Request $request, IsoNonconformity $isoNonconformity): RedirectResponse
    {
        $this->authorizeQualityManager($request);
        abort_unless($isoNonconformity->status === 'menunggu_efektivitas', 422, 'Ketidaksesuaian belum menunggu evaluasi efektivitas.');
        $this->preventSelfVerification($request, $isoNonconformity, 'effectiveness_result');

        $data = $request->validate([
            'effectiveness_result' => ['required', Rule::in(['efektif', 'tidak_efektif'])],
            'effectiveness_notes' => ['required', 'string', 'max:5000'],
            'update_risk_register' => ['nullable', 'boolean'],
        ]);
        $oldValues = $this->snapshot($isoNonconformity);
        $isEffective = $data['effectiveness_result'] === 'efektif';
        $isoNonconformity->update([
            ...$data,
            'update_risk_register' => (bool) ($data['update_risk_register'] ?? false),
            'effectiveness_evaluated_by' => $request->user()->id,
            'effectiveness_evaluated_at' => now(),
            'status' => $isEffective ? 'ditutup' : 'dalam_tindakan',
            'closed_at' => $isEffective ? now() : null,
        ]);
        $this->recordEvent($isoNonconformity, $request, 'effectiveness_evaluated', 'Mengevaluasi efektivitas tindakan korektif.', $oldValues, $this->snapshot($isoNonconformity));
        AuditLogger::log('iso_nonconformity.effectiveness_evaluated', 'Mengevaluasi efektivitas ketidaksesuaian '.$isoNonconformity->number, $isoNonconformity, $oldValues, $this->snapshot($isoNonconformity));
        Inertia::flash('toast', [
            'type' => $isEffective ? 'success' : 'warning',
            'message' => $isEffective ? 'Tindakan efektif dan ketidaksesuaian ditutup.' : 'Tindakan belum efektif; ketidaksesuaian dikembalikan untuk tindakan lanjutan.',
        ]);

        return back();
    }

    public function downloadEvidence(Request $request, IsoNonconformity $isoNonconformity): StreamedResponse
    {
        abort_unless(IsoAuthorization::canAccessNonconformity($request->user(), $isoNonconformity), 403);
        abort_unless($isoNonconformity->action_evidence_path && Storage::disk('local')->exists($isoNonconformity->action_evidence_path), 404);

        return Storage::disk('local')->download(
            $isoNonconformity->action_evidence_path,
            basename($isoNonconformity->action_evidence_original_name ?? $isoNonconformity->action_evidence_path),
        );
    }

    public function downloadCorrectionEvidence(Request $request, IsoNonconformity $isoNonconformity): StreamedResponse
    {
        abort_unless(IsoAuthorization::canAccessNonconformity($request->user(), $isoNonconformity), 403);
        abort_unless($isoNonconformity->correction_evidence_path && Storage::disk('local')->exists($isoNonconformity->correction_evidence_path), 404);

        return Storage::disk('local')->download(
            $isoNonconformity->correction_evidence_path,
            basename($isoNonconformity->correction_evidence_original_name ?? $isoNonconformity->correction_evidence_path),
        );
    }

    public function downloadCorrectiveEvidence(Request $request, IsoNonconformity $isoNonconformity): StreamedResponse
    {
        abort_unless(IsoAuthorization::canAccessNonconformity($request->user(), $isoNonconformity), 403);
        abort_unless($isoNonconformity->corrective_evidence_path && Storage::disk('local')->exists($isoNonconformity->corrective_evidence_path), 404);

        return Storage::disk('local')->download(
            $isoNonconformity->corrective_evidence_path,
            basename($isoNonconformity->corrective_evidence_original_name ?? $isoNonconformity->corrective_evidence_path),
        );
    }

    public function print(Request $request, IsoNonconformity $isoNonconformity): View
    {
        abort_unless(IsoAuthorization::canAccessNonconformity($request->user(), $isoNonconformity), 403);
        $isoNonconformity->load([
            'responsible:id,name,position,employee_number',
            'finding.audit:id,audit_code,scope',
            'creator:id,name',
            'verifier:id,name',
            'effectivenessEvaluator:id,name',
        ]);

        return view('print.iso-nonconformity', ['item' => $isoNonconformity]);
    }

    private function canManageQuality(Request $request): bool
    {
        return $request->user()->isAdmin() || IsoPersonnel::query()
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->whereIn('position', ['penanggung_jawab_mutu', 'koordinator_mutu', 'kepala_laboratorium'])
            ->exists();
    }

    private function canUpdateActions(Request $request, IsoNonconformity $item): bool
    {
        if ($item->status === 'ditutup' || ! in_array($item->status, ['terbuka', 'dalam_tindakan'], true)) {
            return false;
        }

        return $this->canManageQuality($request)
            || $item->responsible()->where('user_id', $request->user()->id)->where('is_active', true)->exists();
    }

    private function authorizeQualityManager(Request $request): void
    {
        abort_unless($this->canManageQuality($request), 403);
    }

    private function preventSelfVerification(Request $request, IsoNonconformity $item, string $field): void
    {
        if ($item->responsible()->where('user_id', $request->user()->id)->exists()) {
            throw ValidationException::withMessages([
                $field => 'PIC tindakan tidak dapat memverifikasi atau mengevaluasi efektivitas tindakannya sendiri.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $newPaths
     *
     * @param-out  list<string>  $newPaths
     */
    private function applyEvidenceFiles(array &$data, array &$newPaths): void
    {
        $map = [
            'action_evidence' => ['action_evidence_path', 'action_evidence_original_name'],
            'correction_evidence' => ['correction_evidence_path', 'correction_evidence_original_name'],
            'corrective_evidence' => ['corrective_evidence_path', 'corrective_evidence_original_name'],
        ];
        foreach ($map as $input => [$pathColumn, $nameColumn]) {
            $file = $data[$input] ?? null;
            unset($data[$input]);
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $path = $file->store('iso-17025/nonconformity-evidence', 'local');
            if ($path === false) {
                continue;
            }
            $data[$pathColumn] = $path;
            $data[$nameColumn] = $file->getClientOriginalName();
            $newPaths[] = $path;
        }
    }

    /**
     * @return array<string, string>
     */
    private function previousEvidencePaths(IsoNonconformity $item): array
    {
        $paths = [];
        foreach (['action_evidence_path', 'correction_evidence_path', 'corrective_evidence_path'] as $column) {
            if ($item->{$column}) {
                $paths[$column] = $item->{$column};
            }
        }

        return $paths;
    }

    /**
     * @param  list<string>  $paths
     */
    private function deleteEvidencePaths(array $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk('local')->delete($path);
        }
    }

    /**
     * @param  array<string, string>  $previousPaths
     * @param  array<string, mixed>  $data
     */
    private function deleteReplacedEvidence(array $previousPaths, array $data): void
    {
        foreach (['action_evidence_path', 'correction_evidence_path', 'corrective_evidence_path'] as $column) {
            $previous = $previousPaths[$column] ?? null;
            $current = $data[$column] ?? null;
            if ($previous && $current && $previous !== $current) {
                Storage::disk('local')->delete($previous);
            }
        }
    }

    /** @return array<string, mixed> */
    private function snapshot(IsoNonconformity $item): array
    {
        return $item->only([
            'number',
            'title',
            'problem_description',
            'ncr_date',
            'category',
            'clause',
            'criteria_violated',
            'source_of_finding',
            'root_cause_investigated_by',
            'correction_by',
            'corrective_action_by',
            'conclusion',
            'update_risk_register',
            'correction',
            'root_cause',
            'corrective_action',
            'responsible_personnel_id',
            'due_on',
            'status',
            'verification_result',
            'verification_notes',
            'verified_by',
            'verified_at',
            'effectiveness_result',
            'effectiveness_notes',
            'effectiveness_evaluated_by',
            'effectiveness_evaluated_at',
            'closed_at',
        ]);
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    private function recordEvent(
        IsoNonconformity $item,
        Request $request,
        string $action,
        string $description,
        array $oldValues,
        array $newValues,
    ): void {
        $item->events()->create([
            'action' => $action,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'user_id' => $request->user()->id,
        ]);
    }

    private function notifyPersonnel(?IsoPersonnel $person, string $title, string $message, string $link): void
    {
        if ($person?->user?->is_active) {
            Notify::send($person->user_id, $title, $message, 'warning', $link);

            return;
        }

        Notify::admins($title, $message, 'warning', $link);
    }
}

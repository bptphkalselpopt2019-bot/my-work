import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Download,
    FileCheck2,
    Plus,
    ShieldAlert,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { InfoRow } from '@/components/domain';
import { Button } from '@/components/ui/button';
import { date } from '@/lib/format';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Audit = {
    id: number;
    audit_code: string;
    status: string;
    status_label: string;
    scheduled_on: string | null;
    date_to: string | null;
    completed_on: string | null;
    scope: string;
    lab_name: string | null;
    standard: string | null;
    audit_type: string | null;
    criteria: string | null;
    audit_objectives: string[];
    observation_count: number | null;
    observation_notes: string | null;
    nc_category1_due_on: string | null;
    nc_category2_due_on: string | null;
    auditee_representative: string | null;
    auditee_paraf: string | null;
    auditor_paraf: string | null;
    report_signed_on: string | null;
    assignment_letter: { id: number; letter_number: string | null } | null;
    program: {
        name: string;
        year: number;
        objectives: string | null;
        audit_type: string | null;
        criteria: string | null;
        method: string | null;
        responsibility: string | null;
    };
    auditor: { id: number; name: string; position: string };
    report_number: string | null;
    report_summary: string | null;
    report_conclusion: string | null;
    report_original_name: string | null;
    report_url: string | null;
};
type Checklist = {
    id: number;
    parent_id: number | null;
    kind: string;
    clause: string | null;
    requirement: string;
    considerations: string | null;
    status: string;
    status_label: string;
    notes: string | null;
    evidence: string | null;
    evidence_original_name: string | null;
    evidence_url: string | null;
};
type Finding = {
    id: number;
    classification: string;
    classification_label: string;
    clause: string | null;
    title: string;
    description: string;
    evidence: string | null;
    recommendation: string | null;
    checklist_requirement: string | null;
    nonconformity: {
        number: string;
        status: string;
        status_label: string;
        due_on: string | null;
        url: string;
    } | null;
};
type Auditor = { id: number; name: string };
type Props = {
    audit: Audit;
    checklistItems: Checklist[];
    findings: Finding[];
    checklistStatuses: Record<string, string>;
    findingClassifications: Record<string, string>;
    auditors: Auditor[];
    printUrls: {
        assignment: string;
        plan: string;
        checklist: string;
        report: string;
    };
    canManage: boolean;
    canWork: boolean;
};
type ChecklistFormData = {
    status: string;
    notes: string;
    evidence: string;
    evidence_file: File | null;
};

function ChecklistEditor({
    auditId,
    item,
    statuses,
    canWork,
}: {
    auditId: number;
    item: Checklist;
    statuses: Record<string, string>;
    canWork: boolean;
}) {
    const form = useForm<ChecklistFormData>({
        status: item.status,
        notes: item.notes || '',
        evidence: item.evidence || '',
        evidence_file: null,
    });
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.patch(
            `/iso-17025/audit-internal/${auditId}/checklist/${item.id}`,
            {
                forceFormData: true,
                preserveScroll: true,
            },
        );
    };

    return (
        <form
            onSubmit={submit}
            className="grid gap-3 rounded-lg border p-4 lg:grid-cols-[1fr_260px]"
        >
            <div className="space-y-2">
                <p className="text-sm font-semibold">
                    {item.clause ? (
                        <span className="mr-2 font-mono text-emerald-700">
                            {item.clause}
                        </span>
                    ) : null}
                    {item.requirement}
                </p>
                {item.considerations && (
                    <div className="rounded-md bg-muted/40 p-2 text-xs text-muted-foreground">
                        <span className="font-semibold">Pertimbangkan:</span>{' '}
                        {item.considerations}
                    </div>
                )}
                <Field label="Catatan pemeriksaan" error={form.errors.notes}>
                    <NativeTextarea
                        disabled={!canWork}
                        value={form.data.notes}
                        onChange={(event) =>
                            form.setData('notes', event.target.value)
                        }
                    />
                </Field>
                <Field label="Bukti / referensi" error={form.errors.evidence}>
                    <NativeTextarea
                        disabled={!canWork}
                        value={form.data.evidence}
                        onChange={(event) =>
                            form.setData('evidence', event.target.value)
                        }
                    />
                </Field>
                {item.evidence_url && (
                    <a
                        className="inline-flex items-center gap-1 text-xs text-emerald-700 hover:underline"
                        href={item.evidence_url}
                    >
                        <Download className="size-3" />{' '}
                        {item.evidence_original_name || 'Unduh bukti'}
                    </a>
                )}
            </div>
            <div className="space-y-3">
                <Field label="Hasil" required error={form.errors.status}>
                    <div className="flex flex-wrap gap-2">
                        {[
                            { value: 'sesuai', label: 'Yes' },
                            { value: 'tidak_sesuai', label: 'No' },
                            { value: 'tidak_berlaku', label: 'N.A.' },
                            { value: 'observasi', label: 'Observasi' },
                        ].map((option) => (
                            <label
                                key={option.value}
                                className={`flex items-center gap-1 rounded-md border px-2 py-1 text-xs ${
                                    form.data.status === option.value
                                        ? 'border-emerald-600 bg-emerald-50 font-semibold text-emerald-800'
                                        : ''
                                }`}
                            >
                                <input
                                    type="radio"
                                    name={`checklist-${item.id}-status`}
                                    value={option.value}
                                    checked={
                                        form.data.status === option.value
                                    }
                                    disabled={!canWork}
                                    onChange={() =>
                                        form.setData(
                                            'status',
                                            option.value,
                                        )
                                    }
                                />
                                {option.label}
                            </label>
                        ))}
                    </div>
                    <p className="mt-1 text-xs text-muted-foreground">
                        {statuses[form.data.status] || form.data.status}
                    </p>
                </Field>
                <Field label="Lampiran Bukti" error={form.errors.evidence_file}>
                    <input
                        className={inputClass}
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                        disabled={!canWork}
                        onChange={(event) =>
                            form.setData(
                                'evidence_file',
                                event.target.files?.[0] || null,
                            )
                        }
                    />
                </Field>
                {canWork && (
                    <Button
                        type="submit"
                        size="sm"
                        className="w-full"
                        disabled={form.processing}
                    >
                        Simpan Hasil
                    </Button>
                )}
            </div>
        </form>
    );
}

export default function InternalAuditShow({
    audit,
    checklistItems,
    findings,
    checklistStatuses,
    findingClassifications,
    printUrls,
    canWork,
}: Props) {
    const { t } = useI18n();
    const [showChecklistForm, setShowChecklistForm] = useState(false);
    const [showFindingForm, setShowFindingForm] = useState(false);
    const checklistForm = useForm({ clause: '', requirement: '' });
    const findingForm = useForm({
        iso_internal_audit_checklist_item_id: '',
        classification: 'minor',
        clause: '',
        title: '',
        description: '',
        evidence: '',
        recommendation: '',
    });
    const reportForm = useForm({
        report_number: audit.report_number || '',
        report_summary: audit.report_summary || '',
        report_conclusion: audit.report_conclusion || '',
        lab_name: audit.lab_name || '',
        standard: audit.standard || 'SNI ISO/IEC 17025:2017',
        date_to: audit.date_to || '',
        audit_type: audit.audit_type || 'Audit Internal',
        audit_objectives: audit.audit_objectives || [],
        observation_count:
            audit.observation_count === null
                ? ''
                : String(audit.observation_count),
        observation_notes: audit.observation_notes || '',
        nc_category1_due_on: audit.nc_category1_due_on || '',
        nc_category2_due_on: audit.nc_category2_due_on || '',
        auditee_representative: audit.auditee_representative || '',
        auditee_paraf: audit.auditee_paraf || '',
        auditor_paraf: audit.auditor_paraf || '',
        report_signed_on: audit.report_signed_on || '',
        report_file: null as File | null,
    });
    const submitChecklist = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        checklistForm.post(`/iso-17025/audit-internal/${audit.id}/checklist`, {
            preserveScroll: true,
            onSuccess: () => {
                checklistForm.reset();
                setShowChecklistForm(false);
            },
        });
    };
    const submitFinding = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        findingForm.post(`/iso-17025/audit-internal/${audit.id}/temuan`, {
            preserveScroll: true,
            onSuccess: () => {
                findingForm.reset();
                setShowFindingForm(false);
            },
        });
    };
    const completeAudit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        reportForm.post(`/iso-17025/audit-internal/${audit.id}/laporan`, {
            forceFormData: true,
            preserveScroll: true,
        });
    };
    const startAudit = () => {
        router.post(
            `/iso-17025/audit-internal/${audit.id}/mulai`,
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title={`Audit ${audit.audit_code}`} />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Audit Internal"
                    title={audit.audit_code}
                    description={`${audit.program.name} · Program ${audit.program.year}`}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/audit-internal">
                                    <ArrowLeft className="size-4" /> Daftar
                                    Audit
                                </Link>
                            </Button>
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/ketidaksesuaian">
                                    <ShieldAlert className="size-4" />{' '}
                                    Ketidaksesuaian
                                </Link>
                            </Button>
                            <Button asChild size="sm" variant="outline">
                                <Link
                                    href={`/iso-17025/audit-internal/${audit.id}/surat-tugas`}
                                >
                                    Surat Tugas
                                </Link>
                            </Button>
                            <Button asChild size="sm" variant="outline">
                                <Link
                                    href={`/iso-17025/audit-internal/${audit.id}/audit-plan`}
                                >
                                    Audit Plan
                                </Link>
                            </Button>
                            <Button asChild size="sm" variant="outline">
                                <a
                                    href={printUrls.checklist}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    Cetak Checklist
                                </a>
                            </Button>
                            <Button asChild size="sm" variant="outline">
                                <a
                                    href={printUrls.report}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    Cetak Laporan
                                </a>
                            </Button>
                        </div>
                    }
                />
                <SectionCard
                    title="Informasi Audit"
                    actions={
                        <StatusBadge
                            value={audit.status}
                            label={audit.status_label}
                        />
                    }
                >
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        <InfoRow
                            label={t('common.schedule')}
                            value={`${date(audit.scheduled_on)}${audit.date_to ? ` s.d. ${date(audit.date_to)}` : ''}`}
                        />
                        <InfoRow
                            label={t('common.auditor')}
                            value={`${audit.auditor.name} · ${audit.auditor.position}`}
                        />
                        <InfoRow label="Ruang Lingkup" value={audit.scope} />
                        <InfoRow
                            label="Nama Lab./Instansi"
                            value={audit.lab_name || '—'}
                        />
                        <InfoRow
                            label="Standar Acuan"
                            value={audit.standard || '—'}
                        />
                        <InfoRow
                            label="Tipe Audit"
                            value={audit.audit_type || '—'}
                        />
                        <InfoRow
                            label="Tujuan Audit"
                            value={
                                audit.audit_objectives.length > 0
                                    ? audit.audit_objectives.join(', ')
                                    : audit.program.objectives || '—'
                            }
                        />
                        <InfoRow
                            label="Observasi"
                            value={
                                audit.observation_count === null
                                    ? '—'
                                    : String(audit.observation_count)
                            }
                        />
                        <InfoRow
                            label="Rencana NC Kategori 1"
                            value={date(audit.nc_category1_due_on)}
                        />
                        <InfoRow
                            label="Rencana NC Kategori 2"
                            value={date(audit.nc_category2_due_on)}
                        />
                        {audit.assignment_letter && (
                            <InfoRow
                                label="Surat Tugas"
                                value={audit.assignment_letter.letter_number || '—'}
                            />
                        )}
                    </div>
                    {audit.status === 'terjadwal' && canWork && (
                        <div className="mt-4">
                            <Button onClick={startAudit}>
                                <FileCheck2 className="size-4" /> Mulai Audit
                            </Button>
                        </div>
                    )}
                </SectionCard>

                <SectionCard
                    title={`Checklist (${checklistItems.length})`}
                    subtitle="Catat pemenuhan setiap persyaratan, bukti, dan hasil pemeriksaan."
                    actions={
                        audit.status === 'berlangsung' && canWork ? (
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    setShowChecklistForm((value) => !value)
                                }
                            >
                                <Plus className="size-4" /> Tambah Butir
                            </Button>
                        ) : undefined
                    }
                >
                    {showChecklistForm && (
                        <form
                            onSubmit={submitChecklist}
                            className="mb-4 grid gap-3 rounded-lg border bg-muted/20 p-4 md:grid-cols-[180px_1fr_auto]"
                        >
                            <Field
                                label="Klausul"
                                error={checklistForm.errors.clause}
                            >
                                <input
                                    className={inputClass}
                                    value={checklistForm.data.clause}
                                    onChange={(event) =>
                                        checklistForm.setData(
                                            'clause',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Contoh: 7.2.1"
                                />
                            </Field>
                            <Field
                                label="Persyaratan / pertanyaan"
                                required
                                error={checklistForm.errors.requirement}
                            >
                                <NativeTextarea
                                    value={checklistForm.data.requirement}
                                    onChange={(event) =>
                                        checklistForm.setData(
                                            'requirement',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Button
                                className="self-end"
                                type="submit"
                                disabled={checklistForm.processing}
                            >{t('common.save')}</Button>
                        </form>
                    )}
                    {checklistItems.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                            Checklist belum diisi.
                        </p>
                    ) : (
                        <div className="space-y-3">
                            {checklistItems.map((item) => (
                                <ChecklistEditor
                                    key={item.id}
                                    auditId={audit.id}
                                    item={item}
                                    statuses={checklistStatuses}
                                    canWork={
                                        canWork &&
                                        audit.status === 'berlangsung'
                                    }
                                />
                            ))}
                        </div>
                    )}
                </SectionCard>

                <SectionCard
                    title={`Temuan (${findings.length})`}
                    subtitle="Temuan mayor/minor dapat langsung dihubungkan dengan rekaman ketidaksesuaian."
                    actions={
                        audit.status === 'berlangsung' && canWork ? (
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    setShowFindingForm((value) => !value)
                                }
                            >
                                <Plus className="size-4" /> Catat Temuan
                            </Button>
                        ) : undefined
                    }
                >
                    {showFindingForm && (
                        <form
                            onSubmit={submitFinding}
                            className="mb-5 grid gap-3 rounded-lg border bg-muted/20 p-4 md:grid-cols-2"
                        >
                            <Field
                                label="Klasifikasi"
                                required
                                error={findingForm.errors.classification}
                            >
                                <NativeSelect
                                    value={findingForm.data.classification}
                                    onChange={(event) =>
                                        findingForm.setData(
                                            'classification',
                                            event.target.value,
                                        )
                                    }
                                >
                                    {Object.entries(findingClassifications).map(
                                        ([key, label]) => (
                                            <option key={key} value={key}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Butir Checklist"
                                error={
                                    findingForm.errors
                                        .iso_internal_audit_checklist_item_id
                                }
                            >
                                <NativeSelect
                                    value={
                                        findingForm.data
                                            .iso_internal_audit_checklist_item_id
                                    }
                                    onChange={(event) =>
                                        findingForm.setData(
                                            'iso_internal_audit_checklist_item_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">
                                        Tidak terkait butir tertentu
                                    </option>
                                    {checklistItems.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.clause
                                                ? `${item.clause} · `
                                                : ''}
                                            {item.requirement.slice(0, 100)}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Klausul"
                                error={findingForm.errors.clause}
                            >
                                <input
                                    className={inputClass}
                                    value={findingForm.data.clause}
                                    onChange={(event) =>
                                        findingForm.setData(
                                            'clause',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Judul Temuan"
                                required
                                error={findingForm.errors.title}
                            >
                                <input
                                    className={inputClass}
                                    value={findingForm.data.title}
                                    onChange={(event) =>
                                        findingForm.setData(
                                            'title',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Uraian Temuan"
                                required
                                error={findingForm.errors.description}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    value={findingForm.data.description}
                                    onChange={(event) =>
                                        findingForm.setData(
                                            'description',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Bukti Objektif"
                                required
                                error={findingForm.errors.evidence}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    value={findingForm.data.evidence}
                                    onChange={(event) =>
                                        findingForm.setData(
                                            'evidence',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Rekomendasi"
                                error={findingForm.errors.recommendation}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    value={findingForm.data.recommendation}
                                    onChange={(event) =>
                                        findingForm.setData(
                                            'recommendation',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <div className="md:col-span-2 md:text-right">
                                <Button
                                    type="submit"
                                    disabled={findingForm.processing}
                                >
                                    Simpan Temuan
                                </Button>
                            </div>
                        </form>
                    )}
                    {findings.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                            Belum ada temuan audit yang dicatat.
                        </p>
                    ) : (
                        <div className="space-y-3">
                            {findings.map((finding) => (
                                <article
                                    key={finding.id}
                                    className="rounded-lg border p-4"
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p className="font-semibold">
                                                {finding.title}
                                            </p>
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {finding.classification_label}
                                                {finding.clause
                                                    ? ` · Klausul ${finding.clause}`
                                                    : ''}
                                            </p>
                                        </div>
                                        <StatusBadge
                                            value={finding.classification}
                                            label={finding.classification_label}
                                        />
                                    </div>
                                    <p className="mt-3 text-sm whitespace-pre-wrap">
                                        {finding.description}
                                    </p>
                                    <div className="mt-3 grid gap-3 text-xs md:grid-cols-2">
                                        <p>
                                            <span className="font-semibold">
                                                Bukti:{' '}
                                            </span>
                                            {finding.evidence || '—'}
                                        </p>
                                        <p>
                                            <span className="font-semibold">
                                                Checklist:{' '}
                                            </span>
                                            {finding.checklist_requirement ||
                                                '—'}
                                        </p>
                                    </div>
                                    {finding.nonconformity ? (
                                        <div className="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-md bg-muted/40 p-3">
                                            <div>
                                                <p className="text-xs font-semibold">
                                                    Ketidaksesuaian{' '}
                                                    {
                                                        finding.nonconformity
                                                            .number
                                                    }
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    Tenggat{' '}
                                                    {date(
                                                        finding.nonconformity
                                                            .due_on,
                                                    )}
                                                </p>
                                            </div>
                                            <Button
                                                asChild
                                                size="sm"
                                                variant="outline"
                                            >
                                                <Link
                                                    href={
                                                        finding.nonconformity
                                                            .url
                                                    }
                                                >
                                                    <ShieldAlert className="size-4" />{' '}
                                                    {
                                                        finding.nonconformity
                                                            .status_label
                                                    }
                                                </Link>
                                            </Button>
                                        </div>
                                    ) : (
                                        ['mayor', 'minor'].includes(
                                            finding.classification,
                                        ) && (
                                            <div className="mt-4">
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    variant="outline"
                                                >
                                                    <Link
                                                        href={`/iso-17025/ketidaksesuaian?finding_id=${finding.id}`}
                                                    >
                                                        <Plus className="size-4" />{' '}
                                                        Buat Ketidaksesuaian
                                                    </Link>
                                                </Button>
                                            </div>
                                        )
                                    )}
                                </article>
                            ))}
                        </div>
                    )}
                </SectionCard>

                <SectionCard
                    title="Laporan Audit"
                    subtitle="Kesimpulan audit dan file laporan resmi."
                >
                    {audit.status === 'selesai' ? (
                        <div className="grid gap-4 md:grid-cols-2">
                            <InfoRow
                                label="Nomor Laporan"
                                value={audit.report_number || '—'}
                            />
                            <InfoRow
                                label="Tanggal Selesai"
                                value={date(audit.completed_on)}
                            />
                            <InfoRow
                                label="Ringkasan"
                                value={audit.report_summary || '—'}
                            />
                            <InfoRow
                                label="Kesimpulan"
                                value={audit.report_conclusion || '—'}
                            />
                            <InfoRow
                                label="Wakil Lab / Auditi"
                                value={audit.auditee_representative || '—'}
                            />
                            <InfoRow
                                label="Observasi"
                                value={audit.observation_notes || '—'}
                            />
                            {audit.report_url && (
                                <a
                                    className="inline-flex items-center gap-2 text-sm font-medium text-emerald-700 hover:underline"
                                    href={audit.report_url}
                                >
                                    <Download className="size-4" />{' '}
                                    {audit.report_original_name ||
                                        'Unduh laporan'}
                                </a>
                            )}
                        </div>
                    ) : audit.status === 'berlangsung' && canWork ? (
                        <form
                            onSubmit={completeAudit}
                            className="grid gap-3 md:grid-cols-2"
                        >
                            <Field
                                label="Nomor Laporan"
                                required
                                error={reportForm.errors.report_number}
                            >
                                <input
                                    className={inputClass}
                                    value={reportForm.data.report_number}
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'report_number',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Nama Lab./Instansi (Auditi)"
                                error={reportForm.errors.lab_name}
                            >
                                <input
                                    className={inputClass}
                                    value={reportForm.data.lab_name}
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'lab_name',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Standar Acuan / Kriteria"
                                error={reportForm.errors.standard}
                            >
                                <input
                                    className={inputClass}
                                    value={reportForm.data.standard}
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'standard',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Tanggal Selesai Audit"
                                error={reportForm.errors.date_to}
                            >
                                <DatePicker
                                    className={inputClass}
                                    
                                    value={reportForm.data.date_to}
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'date_to',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Tipe Audit"
                                error={reportForm.errors.audit_type}
                            >
                                <NativeSelect
                                    value={reportForm.data.audit_type}
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'audit_type',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="Audit Internal">
                                        Audit Internal
                                    </option>
                                    <option value="Audit Penyedia Eksternal">
                                        Audit Penyedia Eksternal
                                    </option>
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Tujuan Audit"
                                error={reportForm.errors.audit_objectives}
                                className="md:col-span-2"
                            >
                                <div className="space-y-1">
                                    {[
                                        {
                                            value: 'kesesuaian_sm',
                                            label: 'Kesesuaian SM',
                                        },
                                        {
                                            value: 'kinerja_peluang',
                                            label: 'Kinerja & Identifikasi Peluang',
                                        },
                                        {
                                            value: 'efektivitas_sm',
                                            label: 'Evaluasi efektivitas SM',
                                        },
                                    ].map((objective) => (
                                        <label
                                            key={objective.value}
                                            className="flex items-center gap-2 text-sm"
                                        >
                                            <input
                                                type="checkbox"
                                                checked={reportForm.data.audit_objectives.includes(
                                                    objective.value,
                                                )}
                                                onChange={(event) => {
                                                    const values =
                                                        reportForm.data
                                                            .audit_objectives;
                                                    reportForm.setData(
                                                        'audit_objectives',
                                                        event.target.checked
                                                            ? [
                                                                  ...values,
                                                                  objective.value,
                                                              ]
                                                            : values.filter(
                                                                  (value) =>
                                                                      value !==
                                                                      objective.value,
                                                              ),
                                                    );
                                                }}
                                            />
                                            {objective.label}
                                        </label>
                                    ))}
                                </div>
                            </Field>
                            <Field
                                label="Jumlah Observasi"
                                error={reportForm.errors.observation_count}
                            >
                                <input
                                    className={inputClass}
                                    type="number"
                                    min="0"
                                    value={reportForm.data.observation_count}
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'observation_count',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Rencana Selesai NC Kategori 1"
                                error={reportForm.errors.nc_category1_due_on}
                            >
                                <DatePicker
                                    className={inputClass}
                                    
                                    value={
                                        reportForm.data.nc_category1_due_on
                                    }
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'nc_category1_due_on',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Rencana Selesai NC Kategori 2"
                                error={reportForm.errors.nc_category2_due_on}
                            >
                                <DatePicker
                                    className={inputClass}
                                    
                                    value={
                                        reportForm.data.nc_category2_due_on
                                    }
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'nc_category2_due_on',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Tanggal Tanda Tangan Laporan"
                                error={reportForm.errors.report_signed_on}
                            >
                                <DatePicker
                                    className={inputClass}
                                    
                                    value={reportForm.data.report_signed_on}
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'report_signed_on',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Wakil Lab / Auditi"
                                error={reportForm.errors.auditee_representative}
                            >
                                <input
                                    className={inputClass}
                                    value={
                                        reportForm.data.auditee_representative
                                    }
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'auditee_representative',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Paraf Auditor"
                                error={reportForm.errors.auditor_paraf}
                            >
                                <input
                                    className={inputClass}
                                    value={reportForm.data.auditor_paraf}
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'auditor_paraf',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Paraf Auditi"
                                error={reportForm.errors.auditee_paraf}
                            >
                                <input
                                    className={inputClass}
                                    value={reportForm.data.auditee_paraf}
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'auditee_paraf',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Observasi"
                                error={reportForm.errors.observation_notes}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    value={reportForm.data.observation_notes}
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'observation_notes',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="File Laporan (PDF/DOC)"
                                error={reportForm.errors.report_file}
                            >
                                <input
                                    className={inputClass}
                                    type="file"
                                    accept=".pdf,.doc,.docx"
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'report_file',
                                            event.target.files?.[0] || null,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Ringkasan Audit"
                                required
                                error={reportForm.errors.report_summary}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    value={reportForm.data.report_summary}
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'report_summary',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Kesimpulan Audit"
                                required
                                error={reportForm.errors.report_conclusion}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    value={reportForm.data.report_conclusion}
                                    onChange={(event) =>
                                        reportForm.setData(
                                            'report_conclusion',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <div className="md:col-span-2">
                                <Button
                                    type="submit"
                                    disabled={reportForm.processing}
                                >
                                    Terbitkan Laporan dan Selesaikan Audit
                                </Button>
                            </div>
                        </form>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Laporan tersedia setelah audit dimulai dan seluruh
                            checklist diselesaikan.
                        </p>
                    )}
                </SectionCard>
            </div>
        </>
    );
}


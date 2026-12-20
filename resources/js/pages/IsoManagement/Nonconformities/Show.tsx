import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Download, Printer, ShieldCheck } from 'lucide-react';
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
type Event = {
    id: number;
    action: string;
    description: string | null;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    user_name: string | null;
    created_at: string | null;
};
type Item = {
    id: number;
    number: string;
    title: string;
    problem_description: string;
    ncr_date: string | null;
    auditor_observer_name: string | null;
    auditor_function: string | null;
    auditi_pic_name: string | null;
    auditi_function: string | null;
    source_of_finding: string | null;
    criteria_violated: string | null;
    category: string | null;
    clause: string | null;
    document_item: string | null;
    root_cause_investigated_by: string | null;
    correction_by: string | null;
    corrective_action_by: string | null;
    conclusion: string | null;
    update_risk_register: boolean;
    correction: string | null;
    root_cause: string | null;
    corrective_action: string | null;
    action_evidence_original_name: string | null;
    action_evidence_url: string | null;
    correction_evidence_original_name: string | null;
    correction_evidence_url: string | null;
    corrective_evidence_original_name: string | null;
    corrective_evidence_url: string | null;
    print_url: string;
    responsible_personnel_id: number;
    responsible_name: string;
    due_on: string | null;
    status: string;
    status_label: string;
    overdue: boolean;
    audit_finding: {
        title: string;
        classification: string;
        audit_code: string;
        url: string;
    } | null;
    verification_result: string | null;
    verification_notes: string | null;
    verified_by_name: string | null;
    verified_at: string | null;
    effectiveness_result: string | null;
    effectiveness_notes: string | null;
    effectiveness_evaluator_name: string | null;
    effectiveness_evaluated_at: string | null;
    created_by_name: string | null;
};
type Person = { id: number; name: string; position: string; employee_number: string | null };
type Props = {
    item: Item;
    events: Event[];
    personnel: Person[];
    categories: Record<string, string>;
    canManage: boolean;
    canUpdateActions: boolean;
    canVerify: boolean;
    canEvaluateEffectiveness: boolean;
};
type AssignmentData = {
    title: string;
    problem_description: string;
    ncr_date: string;
    auditor_observer_name: string;
    auditor_function: string;
    auditi_pic_name: string;
    auditi_function: string;
    source_of_finding: string;
    criteria_violated: string;
    category: string;
    clause: string;
    document_item: string;
    responsible_personnel_id: string;
    due_on: string;
};
type ActionData = {
    correction: string;
    root_cause: string;
    corrective_action: string;
    root_cause_investigated_by: string;
    correction_by: string;
    corrective_action_by: string;
    action_evidence: File | null;
    correction_evidence: File | null;
    corrective_evidence: File | null;
};

export default function NonconformityShow({
    item,
    events,
    personnel,
    categories,
    canManage,
    canUpdateActions,
    canVerify,
    canEvaluateEffectiveness,
}: Props) {
    const { t } = useI18n();
    const assignmentForm = useForm<AssignmentData>({
        title: item.title,
        problem_description: item.problem_description,
        ncr_date: item.ncr_date || '',
        auditor_observer_name: item.auditor_observer_name || '',
        auditor_function: item.auditor_function || '',
        auditi_pic_name: item.auditi_pic_name || '',
        auditi_function: item.auditi_function || '',
        source_of_finding: item.source_of_finding || '',
        criteria_violated: item.criteria_violated || '',
        category: item.category || '',
        clause: item.clause || '',
        document_item: item.document_item || '',
        responsible_personnel_id: String(item.responsible_personnel_id),
        due_on: item.due_on || '',
    });
    const actionForm = useForm<ActionData>({
        correction: item.correction || '',
        root_cause: item.root_cause || '',
        corrective_action: item.corrective_action || '',
        root_cause_investigated_by: item.root_cause_investigated_by || '',
        correction_by: item.correction_by || '',
        corrective_action_by: item.corrective_action_by || '',
        action_evidence: null,
        correction_evidence: null,
        corrective_evidence: null,
    });
    const verificationForm = useForm({
        verification_result: 'diterima',
        verification_notes: item.verification_notes || '',
        conclusion: item.conclusion || '',
    });
    const effectivenessForm = useForm({
        effectiveness_result: 'efektif',
        effectiveness_notes: '',
        update_risk_register: item.update_risk_register,
    });
    const updateAssignment = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        assignmentForm.patch(
            `/iso-17025/ketidaksesuaian/${item.id}/penugasan`,
            {
                preserveScroll: true,
            },
        );
    };
    const saveActions = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        actionForm.patch(`/iso-17025/ketidaksesuaian/${item.id}/tindakan`, {
            forceFormData: true,
            preserveScroll: true,
        });
    };
    const submitForVerification = () => {
        actionForm.post(
            `/iso-17025/ketidaksesuaian/${item.id}/ajukan-verifikasi`,
            {
                forceFormData: true,
                preserveScroll: true,
            },
        );
    };
    const verify = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        verificationForm.post(
            `/iso-17025/ketidaksesuaian/${item.id}/verifikasi`,
            {
                preserveScroll: true,
            },
        );
    };
    const evaluateEffectiveness = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        effectivenessForm.post(
            `/iso-17025/ketidaksesuaian/${item.id}/efektivitas`,
            {
                preserveScroll: true,
            },
        );
    };

    return (
        <>
            <Head title={`Ketidaksesuaian ${item.number}`} />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Ketidaksesuaian ISO 17025"
                    title={item.number}
                    description={item.title}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/ketidaksesuaian">
                                    <ArrowLeft className="size-4" /> Daftar
                                </Link>
                            </Button>
                            {item.audit_finding && (
                                <Button asChild size="sm" variant="outline">
                                    <Link href={item.audit_finding.url}>
                                        <ShieldCheck className="size-4" /> Audit{' '}
                                        {item.audit_finding.audit_code}
                                    </Link>
                                </Button>
                            )}
                            <Button asChild size="sm" variant="outline">
                                <a
                                    href={item.print_url}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer className="size-4" /> Cetak Formulir
                                    NCR
                                </a>
                            </Button>
                        </div>
                    }
                />
                <SectionCard
                    title="Identifikasi Masalah"
                    actions={
                        <StatusBadge
                            value={item.status}
                            label={item.status_label}
                        />
                    }
                >
                    <div className="grid gap-4 md:grid-cols-2">
                        <InfoRow label="Judul" value={item.title} />
                        <InfoRow
                            label="Tanggal NCR"
                            value={date(item.ncr_date)}
                        />
                        <InfoRow label={t('common.pic')} value={item.responsible_name} />
                        <InfoRow
                            label={t('common.deadline')}
                            value={`${date(item.due_on)}${item.overdue ? ' · TERLAMBAT' : ''}`}
                            className={item.overdue ? 'text-rose-600' : undefined}
                        />
                        <InfoRow
                            label="Sumber"
                            value={
                                item.source_of_finding ||
                                (item.audit_finding
                                    ? `${item.audit_finding.audit_code} · ${item.audit_finding.classification}`
                                    : 'Non-audit')
                            }
                        />
                        <InfoRow
                            label="Kategori"
                            value={
                                (item.category && categories[item.category]) ||
                                item.category ||
                                '—'
                            }
                        />
                        <InfoRow label="Klausul ISO" value={item.clause || '—'} />
                        <InfoRow
                            label="Butir Dokumen"
                            value={item.document_item || '—'}
                        />
                        <InfoRow
                            label="Auditor / Observer"
                            value={item.auditor_observer_name || '—'}
                        />
                        <InfoRow
                            label="Fungsi Auditor"
                            value={item.auditor_function || '—'}
                        />
                        <InfoRow
                            label="Auditi / PIC"
                            value={item.auditi_pic_name || '—'}
                        />
                        <InfoRow
                            label="Fungsi Auditi"
                            value={item.auditi_function || '—'}
                        />
                        <InfoRow
                            label="Kriteria Dilanggar"
                            value={item.criteria_violated || '—'}
                            className="md:col-span-2"
                        />
                        <InfoRow
                            label="Uraian NC / Observasi"
                            value={item.problem_description}
                            className="md:col-span-2"
                        />
                    </div>
                </SectionCard>

                {canManage && item.status !== 'ditutup' && (
                    <SectionCard
                        title="Penanggung Jawab dan Tenggat"
                        subtitle="Perubahan PIC atau tenggat akan masuk dalam riwayat."
                    >
                        <form
                            onSubmit={updateAssignment}
                            className="grid gap-3 md:grid-cols-2"
                        >
                            <Field
                                label="Judul Masalah"
                                required
                                error={assignmentForm.errors.title}
                            >
                                <input
                                    className={inputClass}
                                    value={assignmentForm.data.title}
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'title',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Tanggal NCR"
                                error={assignmentForm.errors.ncr_date}
                            >
                                <DatePicker
                                    className={inputClass}
                                    
                                    value={assignmentForm.data.ncr_date}
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'ncr_date',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Kategori Temuan"
                                error={assignmentForm.errors.category}
                            >
                                <NativeSelect
                                    value={assignmentForm.data.category}
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'category',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">{t('common.selectCategory')}</option>
                                    {Object.entries(categories).map(
                                        ([key, label]) => (
                                            <option key={key} value={key}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Klausul ISO"
                                error={assignmentForm.errors.clause}
                            >
                                <input
                                    className={inputClass}
                                    value={assignmentForm.data.clause}
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'clause',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Butir Dokumen"
                                error={assignmentForm.errors.document_item}
                            >
                                <input
                                    className={inputClass}
                                    value={assignmentForm.data.document_item}
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'document_item',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Auditor / Observer"
                                error={
                                    assignmentForm.errors.auditor_observer_name
                                }
                            >
                                <input
                                    className={inputClass}
                                    value={
                                        assignmentForm.data.auditor_observer_name
                                    }
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'auditor_observer_name',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Fungsi Auditor"
                                error={assignmentForm.errors.auditor_function}
                            >
                                <input
                                    className={inputClass}
                                    value={assignmentForm.data.auditor_function}
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'auditor_function',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Auditi / PIC"
                                error={assignmentForm.errors.auditi_pic_name}
                            >
                                <input
                                    className={inputClass}
                                    value={assignmentForm.data.auditi_pic_name}
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'auditi_pic_name',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Fungsi Auditi"
                                error={assignmentForm.errors.auditi_function}
                            >
                                <input
                                    className={inputClass}
                                    value={assignmentForm.data.auditi_function}
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'auditi_function',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Sumber Temuan"
                                error={assignmentForm.errors.source_of_finding}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    value={assignmentForm.data.source_of_finding}
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'source_of_finding',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Kriteria yang Dilanggar"
                                error={assignmentForm.errors.criteria_violated}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    value={assignmentForm.data.criteria_violated}
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'criteria_violated',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label={t('common.pic')}
                                required
                                error={
                                    assignmentForm.errors
                                        .responsible_personnel_id
                                }
                            >
                                <NativeSelect
                                    value={
                                        assignmentForm.data
                                            .responsible_personnel_id
                                    }
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'responsible_personnel_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    {personnel.map((person) => (
                                        <option
                                            key={person.id}
                                            value={person.id}
                                        >
                                            {person.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Uraian Masalah"
                                required
                                error={
                                    assignmentForm.errors.problem_description
                                }
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    value={
                                        assignmentForm.data.problem_description
                                    }
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'problem_description',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label={t('common.deadline')}
                                required
                                error={assignmentForm.errors.due_on}
                            >
                                <DatePicker
                                    className={inputClass}
                                    
                                    min={new Date().toISOString().slice(0, 10)}
                                    value={assignmentForm.data.due_on}
                                    onChange={(event) =>
                                        assignmentForm.setData(
                                            'due_on',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <div className="self-end">
                                <Button
                                    type="submit"
                                    disabled={assignmentForm.processing}
                                >
                                    Perbarui Penugasan
                                </Button>
                            </div>
                        </form>
                    </SectionCard>
                )}

                <SectionCard title="Tindakan Koreksi dan Analisis Akar Penyebab">
                    {canUpdateActions ? (
                        <form
                            onSubmit={saveActions}
                            className="grid gap-3 md:grid-cols-2"
                        >
                            <Field
                                label="Tindakan Koreksi"
                                required
                                error={actionForm.errors.correction}
                            >
                                <NativeTextarea
                                    value={actionForm.data.correction}
                                    onChange={(event) =>
                                        actionForm.setData(
                                            'correction',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Analisis Akar Penyebab"
                                required
                                error={actionForm.errors.root_cause}
                            >
                                <NativeTextarea
                                    value={actionForm.data.root_cause}
                                    onChange={(event) =>
                                        actionForm.setData(
                                            'root_cause',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Tindakan Korektif"
                                required
                                error={actionForm.errors.corrective_action}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    value={actionForm.data.corrective_action}
                                    onChange={(event) =>
                                        actionForm.setData(
                                            'corrective_action',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Investigated by (Root Cause)"
                                error={
                                    actionForm.errors.root_cause_investigated_by
                                }
                            >
                                <input
                                    className={inputClass}
                                    value={
                                        actionForm.data.root_cause_investigated_by
                                    }
                                    onChange={(event) =>
                                        actionForm.setData(
                                            'root_cause_investigated_by',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Corrected by"
                                error={actionForm.errors.correction_by}
                            >
                                <input
                                    className={inputClass}
                                    value={actionForm.data.correction_by}
                                    onChange={(event) =>
                                        actionForm.setData(
                                            'correction_by',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Action taken by"
                                error={actionForm.errors.corrective_action_by}
                                className="md:col-span-2"
                            >
                                <input
                                    className={inputClass}
                                    value={
                                        actionForm.data.corrective_action_by
                                    }
                                    onChange={(event) =>
                                        actionForm.setData(
                                            'corrective_action_by',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Lampiran Bukti Koreksi"
                                error={actionForm.errors.correction_evidence}
                            >
                                <input
                                    className={inputClass}
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                    onChange={(event) =>
                                        actionForm.setData(
                                            'correction_evidence',
                                            event.target.files?.[0] || null,
                                        )
                                    }
                                />
                                {item.correction_evidence_url && (
                                    <a
                                        className="mt-1 inline-flex items-center gap-1 text-xs text-emerald-700 hover:underline"
                                        href={item.correction_evidence_url}
                                    >
                                        <Download className="size-3" />{' '}
                                        {item.correction_evidence_original_name ||
                                            'Unduh bukti koreksi'}
                                    </a>
                                )}
                            </Field>
                            <Field
                                label="Lampiran Bukti Tindakan Korektif"
                                error={actionForm.errors.corrective_evidence}
                            >
                                <input
                                    className={inputClass}
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                    onChange={(event) =>
                                        actionForm.setData(
                                            'corrective_evidence',
                                            event.target.files?.[0] || null,
                                        )
                                    }
                                />
                                {item.corrective_evidence_url && (
                                    <a
                                        className="mt-1 inline-flex items-center gap-1 text-xs text-emerald-700 hover:underline"
                                        href={item.corrective_evidence_url}
                                    >
                                        <Download className="size-3" />{' '}
                                        {item.corrective_evidence_original_name ||
                                            'Unduh bukti tindakan'}
                                    </a>
                                )}
                            </Field>
                            <Field
                                label="Bukti Pelaksanaan (PDF/gambar/dokumen)"
                                error={actionForm.errors.action_evidence}
                                className="md:col-span-2"
                            >
                                <input
                                    className={inputClass}
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                    onChange={(event) =>
                                        actionForm.setData(
                                            'action_evidence',
                                            event.target.files?.[0] || null,
                                        )
                                    }
                                />
                                {item.action_evidence_url && (
                                    <a
                                        className="mt-1 inline-flex items-center gap-1 text-xs text-emerald-700 hover:underline"
                                        href={item.action_evidence_url}
                                    >
                                        <Download className="size-3" />{' '}
                                        {item.action_evidence_original_name ||
                                            'Unduh bukti'}
                                    </a>
                                )}
                            </Field>
                            <div className="flex flex-wrap gap-2 md:col-span-2">
                                <Button
                                    type="submit"
                                    variant="outline"
                                    disabled={actionForm.processing}
                                >
                                    Simpan Draf
                                </Button>
                                <Button
                                    type="button"
                                    disabled={actionForm.processing}
                                    onClick={submitForVerification}
                                >
                                    Ajukan Verifikasi
                                </Button>
                            </div>
                        </form>
                    ) : (
                        <div className="grid gap-4 md:grid-cols-2">
                            <InfoRow
                                label="Tindakan Koreksi"
                                value={item.correction || 'Belum dicatat.'}
                            />
                            <InfoRow
                                label="Analisis Akar Penyebab"
                                value={item.root_cause || 'Belum dicatat.'}
                            />
                            <InfoRow
                                label="Tindakan Korektif"
                                value={
                                    item.corrective_action || 'Belum dicatat.'
                                }
                                className="md:col-span-2"
                            />
                            <InfoRow
                                label="Investigated by"
                                value={
                                    item.root_cause_investigated_by || '—'
                                }
                            />
                            <InfoRow
                                label="Corrected by"
                                value={item.correction_by || '—'}
                            />
                            <InfoRow
                                label="Action taken by"
                                value={item.corrective_action_by || '—'}
                            />
                            {item.correction_evidence_url && (
                                <a
                                    className="inline-flex items-center gap-2 text-sm text-emerald-700 hover:underline"
                                    href={item.correction_evidence_url}
                                >
                                    <Download className="size-4" /> Bukti Koreksi
                                </a>
                            )}
                            {item.corrective_evidence_url && (
                                <a
                                    className="inline-flex items-center gap-2 text-sm text-emerald-700 hover:underline"
                                    href={item.corrective_evidence_url}
                                >
                                    <Download className="size-4" /> Bukti Tindakan
                                    Korektif
                                </a>
                            )}
                            {item.action_evidence_url && (
                                <a
                                    className="inline-flex items-center gap-2 text-sm text-emerald-700 hover:underline"
                                    href={item.action_evidence_url}
                                >
                                    <Download className="size-4" />{' '}
                                    {item.action_evidence_original_name ||
                                        'Unduh bukti pelaksanaan'}
                                </a>
                            )}
                        </div>
                    )}
                </SectionCard>

                {item.verification_result && (
                    <SectionCard title="Verifikasi Tindakan">
                        <div className="grid gap-4 md:grid-cols-2">
                            <InfoRow
                                label="Hasil Verifikasi"
                                value={
                                    item.verification_result === 'diterima'
                                        ? 'Diterima'
                                        : 'Perlu Perbaikan'
                                }
                            />
                            <InfoRow
                                label="Diverifikasi Oleh"
                                value={`${item.verified_by_name || '—'}${item.verified_at ? ` · ${new Date(item.verified_at).toLocaleString('id-ID')}` : ''}`}
                            />
                            <InfoRow
                                label="Catatan Verifikasi"
                                value={item.verification_notes || '—'}
                                className="md:col-span-2"
                            />
                            <InfoRow
                                label="Kesimpulan"
                                value={item.conclusion || '—'}
                                className="md:col-span-2"
                            />
                        </div>
                    </SectionCard>
                )}
                {canVerify && (
                    <SectionCard
                        title="Verifikasi Tindakan Korektif"
                        subtitle="Verifikasi wajib dilakukan oleh personel selain PIC."
                    >
                        <form
                            onSubmit={verify}
                            className="grid gap-3 md:grid-cols-2"
                        >
                            <Field
                                label="Hasil Verifikasi"
                                required
                                error={
                                    verificationForm.errors.verification_result
                                }
                            >
                                <NativeSelect
                                    value={
                                        verificationForm.data
                                            .verification_result
                                    }
                                    onChange={(event) =>
                                        verificationForm.setData(
                                            'verification_result',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="diterima">{t('common.received')}</option>
                                    <option value="perlu_perbaikan">
                                        Perlu Perbaikan
                                    </option>
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Catatan Verifikasi"
                                required
                                error={
                                    verificationForm.errors.verification_notes
                                }
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    value={
                                        verificationForm.data.verification_notes
                                    }
                                    onChange={(event) =>
                                        verificationForm.setData(
                                            'verification_notes',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Kesimpulan?"
                                error={verificationForm.errors.conclusion}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    value={verificationForm.data.conclusion}
                                    onChange={(event) =>
                                        verificationForm.setData(
                                            'conclusion',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Button
                                type="submit"
                                disabled={verificationForm.processing}
                            >
                                Simpan Verifikasi
                            </Button>
                        </form>
                    </SectionCard>
                )}

                {item.effectiveness_result && (
                    <SectionCard title="Evaluasi Efektivitas">
                        <div className="grid gap-4 md:grid-cols-2">
                            <InfoRow
                                label="Hasil Efektivitas"
                                value={
                                    item.effectiveness_result === 'efektif'
                                        ? 'Efektif'
                                        : 'Tidak Efektif'
                                }
                            />
                            <InfoRow
                                label="Dievaluasi Oleh"
                                value={`${item.effectiveness_evaluator_name || '—'}${item.effectiveness_evaluated_at ? ` · ${new Date(item.effectiveness_evaluated_at).toLocaleString('id-ID')}` : ''}`}
                            />
                            <InfoRow
                                label="Catatan Evaluasi"
                                value={item.effectiveness_notes || '—'}
                                className="md:col-span-2"
                            />
                            <InfoRow
                                label="Mutakhirkan Register Risiko & Peluang"
                                value={item.update_risk_register ? 'Ya' : 'Tidak'}
                            />
                        </div>
                    </SectionCard>
                )}
                {canEvaluateEffectiveness && (
                    <SectionCard
                        title="Evaluasi Efektivitas"
                        subtitle="Ketidaksesuaian hanya ditutup setelah tindakan dinyatakan efektif."
                    >
                        <form
                            onSubmit={evaluateEffectiveness}
                            className="grid gap-3 md:grid-cols-2"
                        >
                            <Field
                                label="Hasil Efektivitas"
                                required
                                error={
                                    effectivenessForm.errors
                                        .effectiveness_result
                                }
                            >
                                <NativeSelect
                                    value={
                                        effectivenessForm.data
                                            .effectiveness_result
                                    }
                                    onChange={(event) =>
                                        effectivenessForm.setData(
                                            'effectiveness_result',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="efektif">{t('common.effective')}</option>
                                    <option value="tidak_efektif">
                                        Tidak Efektif
                                    </option>
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Catatan Evaluasi"
                                required
                                error={
                                    effectivenessForm.errors.effectiveness_notes
                                }
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    value={
                                        effectivenessForm.data
                                            .effectiveness_notes
                                    }
                                    onChange={(event) =>
                                        effectivenessForm.setData(
                                            'effectiveness_notes',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <label className="flex items-center gap-2 text-sm md:col-span-2">
                                <input
                                    type="checkbox"
                                    checked={
                                        effectivenessForm.data
                                            .update_risk_register
                                    }
                                    onChange={(event) =>
                                        effectivenessForm.setData(
                                            'update_risk_register',
                                            event.target.checked,
                                        )
                                    }
                                />
                                Mutakhirkan Register Risiko &amp; Peluang?
                            </label>
                            <Button
                                type="submit"
                                disabled={effectivenessForm.processing}
                            >
                                Simpan Evaluasi
                            </Button>
                        </form>
                    </SectionCard>
                )}

                <SectionCard
                    title="Riwayat Penyelesaian"
                    subtitle="Setiap perubahan tindakan, verifikasi, efektivitas, dan status direkam."
                >
                    {events.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Belum ada riwayat.
                        </p>
                    ) : (
                        <ol className="space-y-4">
                            {events.map((event) => (
                                <li
                                    key={event.id}
                                    className="relative border-l pl-4"
                                >
                                    <span className="absolute top-1 -left-1.5 size-3 rounded-full border-2 border-background bg-emerald-500" />
                                    <div className="flex flex-wrap items-baseline justify-between gap-2">
                                        <p className="text-sm font-semibold">
                                            {event.description || event.action}
                                        </p>
                                        <time className="text-xs text-muted-foreground">
                                            {event.created_at
                                                ? new Date(
                                                      event.created_at,
                                                  ).toLocaleString('id-ID')
                                                : '—'}
                                        </time>
                                    </div>
                                    <p className="text-xs text-muted-foreground">
                                        {event.user_name || 'Sistem'}
                                    </p>
                                    {event.old_values?.status !==
                                        event.new_values?.status && (
                                        <p className="mt-1 text-xs">
                                            Status:{' '}
                                            {typeof event.old_values?.status ===
                                            'string'
                                                ? event.old_values.status
                                                : '—'}{' '}
                                            →{' '}
                                            {typeof event.new_values?.status ===
                                            'string'
                                                ? event.new_values.status
                                                : '—'}
                                        </p>
                                    )}
                                </li>
                            ))}
                        </ol>
                    )}
                </SectionCard>
            </div>
        </>
    );
}


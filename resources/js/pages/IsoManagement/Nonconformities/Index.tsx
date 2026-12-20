import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Clock3,
    Plus,
    Search,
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
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { date } from '@/lib/format';
import { DatePicker, FileUpload } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Nonconformity = {
    id: number;
    number: string;
    title: string;
    responsible_name: string;
    due_on: string | null;
    status: string;
    status_label: string;
    overdue: boolean;
    audit_code: string | null;
    ncr_date: string | null;
    category: string | null;
    clause: string | null;
};
type Finding = {
    id: number;
    audit_code: string;
    title: string;
    description: string;
};
type Person = { id: number; name: string; position: string };
type Props = {
    nonconformities: Paginator<Nonconformity>;
    filters: { search: string; status: string };
    statuses: Record<string, string>;
    categories: Record<string, string>;
    findings: Finding[];
    personnel: Person[];
    canManage: boolean;
    initialFindingId: number | null;
    stats: {
        open: number;
        overdue: number;
        awaiting_verification: number;
        closed: number;
    };
};
type FormData = {
    iso_internal_audit_finding_id: string;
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
    update_risk_register: boolean;
    correction_evidence: File | null;
    corrective_evidence: File | null;
};

const toLocalDate = (value: Date) =>
    `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, '0')}-${String(value.getDate()).padStart(2, '0')}`;
const defaultDueDate = () => {
    const due = new Date();
    due.setDate(due.getDate() + 14);
    return toLocalDate(due);
};

export default function NonconformitiesIndex({
    nonconformities,
    filters,
    statuses,
    categories,
    findings,
    personnel,
    canManage,
    initialFindingId,
    stats,
}: Props) {
    const { t } = useI18n();
    const initialFinding = findings.find(
        (finding) => finding.id === initialFindingId,
    );
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [createOpen, setCreateOpen] = useState(Boolean(initialFinding));
    const form = useForm<FormData>({
        iso_internal_audit_finding_id: initialFinding
            ? String(initialFinding.id)
            : '',
        title: initialFinding?.title || '',
        problem_description: initialFinding?.description || '',
        ncr_date: toLocalDate(new Date()),
        auditor_observer_name: '',
        auditor_function: '',
        auditi_pic_name: '',
        auditi_function: '',
        source_of_finding: initialFinding
            ? `Audit Internal ${initialFinding.audit_code}`
            : '',
        criteria_violated: '',
        category: '',
        clause: '',
        document_item: '',
        responsible_personnel_id: '',
        due_on: defaultDueDate(),
        update_risk_register: false,
        correction_evidence: null,
        corrective_evidence: null,
    });

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/iso-17025/ketidaksesuaian',
            { search: search || undefined, status: status || undefined },
            { preserveState: true, replace: true },
        );
    };
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/iso-17025/ketidaksesuaian', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setCreateOpen(false);
                form.reset();
            },
        });
    };
    const selectFinding = (id: string) => {
        const selected = findings.find((finding) => String(finding.id) === id);
        form.setData((current) => ({
            ...current,
            iso_internal_audit_finding_id: id,
            title: selected?.title || current.title,
            problem_description:
                selected?.description || current.problem_description,
        }));
    };

    return (
        <>
            <Head title="Ketidaksesuaian ISO 17025" />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Laboratorium ISO 17025"
                    title="Ketidaksesuaian"
                    description="Tindakan koreksi, akar penyebab, tindakan korektif, verifikasi, dan efektivitas."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/audit-internal">
                                    <ShieldAlert className="size-4" /> Audit
                                    Internal
                                </Link>
                            </Button>
                            {canManage && (
                                <Button
                                    size="sm"
                                    onClick={() => setCreateOpen(true)}
                                >
                                    <Plus className="size-4" /> Catat
                                    Ketidaksesuaian
                                </Button>
                            )}
                        </div>
                    }
                />
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard
                        label="Belum Ditutup"
                        value={String(stats.open)}
                        icon={ShieldAlert}
                    />
                    <StatCard
                        label="Melewati Tenggat"
                        value={String(stats.overdue)}
                        icon={AlertTriangle}
                    />
                    <StatCard
                        label="Menunggu Verifikasi"
                        value={String(stats.awaiting_verification)}
                        icon={Clock3}
                    />
                    <StatCard
                        label="Ditutup"
                        value={String(stats.closed)}
                        icon={CheckCircle2}
                    />
                </div>
                <SectionCard title="Daftar Ketidaksesuaian">
                    <form
                        onSubmit={applyFilters}
                        className="mb-4 grid gap-2 md:grid-cols-[1fr_240px_auto]"
                    >
                        <div className="relative">
                            <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
                            <input
                                className={`${inputClass} pl-9`}
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Cari nomor, masalah, PIC, atau kode audit..."
                            />
                        </div>
                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                        >
                            <option value="">{t('common.allStatus')}</option>
                            {Object.entries(statuses).map(([key, label]) => (
                                <option key={key} value={key}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>
                        <Button type="submit" variant="outline">{t('common.filter')}</Button>
                    </form>
                    {nonconformities.data.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                            Belum ada ketidaksesuaian yang tercatat.
                        </p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-190 text-sm">
                                <thead>
                                    <tr className="border-b text-left text-xs text-muted-foreground">
                                        <th className="px-3 py-2">
                                            Nomor / Masalah
                                        </th>
                                        <th className="px-3 py-2">
                                            Sumber Audit
                                        </th>
                                        <th className="px-3 py-2">{t('common.pic')}</th>
                                        <th className="px-3 py-2">{t('common.deadline')}</th>
                                        <th className="px-3 py-2">{t('common.status')}</th>
                                        <th className="px-3 py-2"></th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {nonconformities.data.map((item) => (
                                        <tr key={item.id}>
                                            <td className="px-3 py-3">
                                                <p className="font-semibold">
                                                    {item.number}
                                                </p>
                                                <p className="max-w-sm truncate text-xs text-muted-foreground">
                                                    {item.title}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3">
                                                {item.audit_code || 'Non-audit'}
                                            </td>
                                            <td className="px-3 py-3">
                                                {item.responsible_name}
                                            </td>
                                            <td
                                                className={`px-3 py-3 ${item.overdue ? 'font-semibold text-rose-600' : ''}`}
                                            >
                                                {date(item.due_on)}
                                                {item.overdue
                                                    ? ' · Terlambat'
                                                    : ''}
                                            </td>
                                            <td className="px-3 py-3">
                                                <StatusBadge
                                                    value={item.status}
                                                    label={item.status_label}
                                                />
                                            </td>
                                            <td className="px-3 py-3 text-right">
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    variant="outline"
                                                >
                                                    <Link
                                                        href={`/iso-17025/ketidaksesuaian/${item.id}`}
                                                    >{t('common.detail')}</Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    <Pagination paginator={nonconformities} />
                </SectionCard>
            </div>
            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Catat Ketidaksesuaian</DialogTitle>
                        <DialogDescription>
                            Catat sumber masalah, PIC, dan tenggat. Temuan
                            mayor/minor audit dapat dipilih untuk menghubungkan
                            rekaman.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submit} className="space-y-4">
                        <Field
                            label="Temuan Audit (opsional)"
                            error={form.errors.iso_internal_audit_finding_id}
                        >
                            <NativeSelect
                                value={form.data.iso_internal_audit_finding_id}
                                onChange={(event) =>
                                    selectFinding(event.target.value)
                                }
                            >
                                <option value="">
                                    Bukan dari temuan audit
                                </option>
                                {findings.map((finding) => (
                                    <option key={finding.id} value={finding.id}>
                                        {finding.audit_code} · {finding.title}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field
                            label="Judul Masalah"
                            required
                            error={form.errors.title}
                        >
                            <input
                                className={inputClass}
                                value={form.data.title}
                                onChange={(event) =>
                                    form.setData('title', event.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Identifikasi Masalah"
                            required
                            error={form.errors.problem_description}
                        >
                            <NativeTextarea
                                value={form.data.problem_description}
                                onChange={(event) =>
                                    form.setData(
                                        'problem_description',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <div className="grid gap-3 md:grid-cols-2">
                            <Field
                                label="Tanggal NCR"
                                error={form.errors.ncr_date}
                            >
                                <DatePicker
                                    className={inputClass}
                                    
                                    value={form.data.ncr_date}
                                    onChange={(event) =>
                                        form.setData(
                                            'ncr_date',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Kategori Temuan"
                                error={form.errors.category}
                            >
                                <NativeSelect
                                    value={form.data.category}
                                    onChange={(event) =>
                                        form.setData(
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
                            <Field label="Klausul ISO" error={form.errors.clause}>
                                <input
                                    className={inputClass}
                                    value={form.data.clause}
                                    onChange={(event) =>
                                        form.setData(
                                            'clause',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Butir Dokumen"
                                error={form.errors.document_item}
                            >
                                <input
                                    className={inputClass}
                                    value={form.data.document_item}
                                    onChange={(event) =>
                                        form.setData(
                                            'document_item',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Auditor / Observer"
                                error={form.errors.auditor_observer_name}
                            >
                                <input
                                    className={inputClass}
                                    value={form.data.auditor_observer_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'auditor_observer_name',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Fungsi Auditor"
                                error={form.errors.auditor_function}
                            >
                                <input
                                    className={inputClass}
                                    value={form.data.auditor_function}
                                    onChange={(event) =>
                                        form.setData(
                                            'auditor_function',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Auditi / PIC"
                                error={form.errors.auditi_pic_name}
                            >
                                <input
                                    className={inputClass}
                                    value={form.data.auditi_pic_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'auditi_pic_name',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Fungsi Auditi"
                                error={form.errors.auditi_function}
                            >
                                <input
                                    className={inputClass}
                                    value={form.data.auditi_function}
                                    onChange={(event) =>
                                        form.setData(
                                            'auditi_function',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </div>
                        <Field
                            label="Sumber Temuan"
                            error={form.errors.source_of_finding}
                        >
                            <NativeTextarea
                                value={form.data.source_of_finding}
                                onChange={(event) =>
                                    form.setData(
                                        'source_of_finding',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Kriteria yang Dilanggar"
                            error={form.errors.criteria_violated}
                        >
                            <NativeTextarea
                                value={form.data.criteria_violated}
                                onChange={(event) =>
                                    form.setData(
                                        'criteria_violated',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t('common.pic')}
                            required
                            error={form.errors.responsible_personnel_id}
                        >
                            <NativeSelect
                                value={form.data.responsible_personnel_id}
                                onChange={(event) =>
                                    form.setData(
                                        'responsible_personnel_id',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">{t('common.selectPic')}</option>
                                {personnel.map((person) => (
                                    <option key={person.id} value={person.id}>
                                        {person.name} · {person.position}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field
                            label="Tenggat Tindakan"
                            required
                            error={form.errors.due_on}
                        >
                            <DatePicker
                                className={inputClass}
                                
                                min={toLocalDate(new Date())}
                                value={form.data.due_on}
                                onChange={(event) =>
                                    form.setData('due_on', event.target.value)
                                }
                            />
                        </Field>
                        <div className="grid gap-3 md:grid-cols-2">
                            <Field
                                label="Lampiran Bukti Koreksi"
                                error={form.errors.correction_evidence}
                            >
                                <FileUpload
                                    label="Pilih berkas bukti"
                                    hint="PDF, JPG, PNG, DOC, atau DOCX"
                                    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                    onChange={(event) =>
                                        form.setData(
                                            'correction_evidence',
                                            event.target.files?.[0] || null,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Lampiran Bukti Tindakan Korektif"
                                error={form.errors.corrective_evidence}
                            >
                                <FileUpload
                                    label="Pilih berkas bukti"
                                    hint="PDF, JPG, PNG, DOC, atau DOCX"
                                    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                    onChange={(event) =>
                                        form.setData(
                                            'corrective_evidence',
                                            event.target.files?.[0] || null,
                                        )
                                    }
                                />
                            </Field>
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setCreateOpen(false)}
                            >{t('common.cancel')}</Button>
                            <Button type="submit" disabled={form.processing}>{t('common.save')}</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

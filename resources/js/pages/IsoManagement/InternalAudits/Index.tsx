import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    CalendarDays,
    ClipboardCheck,
    Eye,
    FileText,
    ListChecks,
    Plus,
    Search,
    ShieldCheck,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import {
    MasterDataReferenceBar,
    type MasterDataLink,
} from '@/components/master-data';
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
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Program = {
    id: number;
    number: string | null;
    name: string;
    year: number;
    audit_type: string | null;
    objectives: string | null;
    scope: string | null;
    criteria: string | null;
    frequency: string | null;
    planned_on: string | null;
    method: string | null;
    lead_auditor_personnel_id: number | null;
    audit_team: string | null;
    responsibility: string | null;
    planning_requirements: string | null;
    reporting: string | null;
};
type Auditor = {
    id: number;
    name: string;
    employee_number: string | null;
    position: string;
};
type Audit = {
    id: number;
    audit_code: string;
    program_name: string;
    year: number;
    scheduled_on: string | null;
    scope: string;
    auditor_name: string;
    status: string;
    status_label: string;
    checklist_items_count: number;
    findings_count: number;
};
type Filters = { search: string; status: string; year: number | '' };
type Props = {
    programs: Program[];
    auditors: Auditor[];
    audits: Paginator<Audit>;
    filters: Filters;
    auditStatuses: Record<string, string>;
    canManage: boolean;
    stats: {
        programs: number;
        scheduled: number;
        in_progress: number;
        open_findings: number;
    };
    masterLinks?: MasterDataLink[];
    canManageMaster?: boolean;
};
type ProgramForm = {
    number: string;
    name: string;
    year: string;
    audit_type: string;
    objectives: string;
    scope: string;
    criteria: string;
    frequency: string;
    planned_on: string;
    method: string;
    lead_auditor_personnel_id: string;
    audit_team: string;
    responsibility: string;
    planning_requirements: string;
    reporting: string;
};
type AuditForm = {
    iso_internal_audit_program_id: string;
    scheduled_on: string;
    date_to: string;
    auditor_personnel_id: string;
    scope: string;
};

const localDate = (value: Date) =>
    `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, '0')}-${String(value.getDate()).padStart(2, '0')}`;
const today = localDate(new Date());

export default function InternalAuditsIndex({
    programs,
    auditors,
    audits,
    filters,
    auditStatuses,
    canManage,
    stats,
    masterLinks = [],
    canManageMaster = false,
}: Props) {
    const { t } = useI18n();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [year, setYear] = useState(String(filters.year || ''));
    const [programOpen, setProgramOpen] = useState(false);
    const [auditOpen, setAuditOpen] = useState(false);
    const programForm = useForm<ProgramForm>({
        number: '',
        name: '',
        year: String(new Date().getFullYear()),
        audit_type: 'Audit Internal',
        objectives: '',
        scope: '',
        criteria: 'SNI ISO/IEC 17025:2017',
        frequency: '',
        planned_on: '',
        method: '',
        lead_auditor_personnel_id: '',
        audit_team: '',
        responsibility: '',
        planning_requirements: '',
        reporting: '',
    });
    const auditForm = useForm<AuditForm>({
        iso_internal_audit_program_id: '',
        scheduled_on: today,
        date_to: '',
        auditor_personnel_id: '',
        scope: '',
    });

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/iso-17025/audit-internal',
            {
                search: search || undefined,
                status: status || undefined,
                year: year || undefined,
            },
            { preserveState: true, replace: true },
        );
    };
    const submitProgram = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        programForm.post('/iso-17025/audit-internal/program', {
            preserveScroll: true,
            onSuccess: () => {
                setProgramOpen(false);
                programForm.reset();
            },
        });
    };
    const submitAudit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        auditForm.post('/iso-17025/audit-internal/jadwal', {
            preserveScroll: true,
            onSuccess: () => {
                setAuditOpen(false);
                auditForm.reset();
            },
        });
    };

    return (
        <>
            <Head title="Audit Internal ISO 17025" />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Laboratorium ISO 17025"
                    title="Audit Internal"
                    description="Program, jadwal, checklist, temuan, dan laporan audit laboratorium."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/ketidaksesuaian">
                                    <ShieldCheck className="size-4" />{' '}
                                    Ketidaksesuaian
                                </Link>
                            </Button>
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/audit-internal/daftar-periksa">
                                    <ListChecks className="size-4" /> Daftar
                                    Periksa
                                </Link>
                            </Button>
                            {canManage && (
                                <>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => setProgramOpen(true)}
                                    >
                                        <Plus className="size-4" /> Program
                                    </Button>
                                    <Button
                                        size="sm"
                                        onClick={() => setAuditOpen(true)}
                                        disabled={
                                            programs.length === 0 ||
                                            auditors.length === 0
                                        }
                                    >
                                        <CalendarDays className="size-4" />{' '}
                                        Jadwalkan Audit
                                    </Button>
                                </>
                            )}
                        </div>
                    }
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard
                        label="Program Aktif"
                        value={String(stats.programs)}
                        icon={ClipboardCheck}
                    />
                    <StatCard
                        label="Audit Terjadwal"
                        value={String(stats.scheduled)}
                        icon={CalendarDays}
                    />
                    <StatCard
                        label="Audit Berlangsung"
                        value={String(stats.in_progress)}
                        icon={Eye}
                    />
                    <StatCard
                        label="Ketidaksesuaian Terbuka"
                        value={String(stats.open_findings)}
                        icon={ShieldCheck}
                    />
                </div>

                <SectionCard title="Jadwal dan Rekaman Audit">
                    <form
                        onSubmit={applyFilters}
                        className="mb-4 grid gap-2 md:grid-cols-[1fr_180px_140px_auto]"
                    >
                        <div className="relative">
                            <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
                            <input
                                className={`${inputClass} pl-9`}
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Cari kode, ruang lingkup, auditor..."
                            />
                        </div>
                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                        >
                            <option value="">{t('common.allStatus')}</option>
                            {Object.entries(auditStatuses).map(
                                ([key, label]) => (
                                    <option key={key} value={key}>
                                        {label}
                                    </option>
                                ),
                            )}
                        </NativeSelect>
                        <input
                            className={inputClass}
                            type="number"
                            min="2000"
                            max="2100"
                            value={year}
                            onChange={(event) => setYear(event.target.value)}
                            placeholder={t('common.year')}
                        />
                        <Button type="submit" variant="outline">{t('common.filter')}</Button>
                    </form>

                    {audits.data.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                            Belum ada jadwal audit yang sesuai. Buat program dan
                            jadwalkan audit untuk memulai.
                        </p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-190 text-sm">
                                <thead>
                                    <tr className="border-b text-left text-xs text-muted-foreground">
                                        <th className="px-3 py-2">
                                            Audit / Program
                                        </th>
                                        <th className="px-3 py-2">{t('common.schedule')}</th>
                                        <th className="px-3 py-2">{t('common.auditor')}</th>
                                        <th className="px-3 py-2">
                                            Checklist / Temuan
                                        </th>
                                        <th className="px-3 py-2">{t('common.status')}</th>
                                        <th className="px-3 py-2"></th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {audits.data.map((audit) => (
                                        <tr key={audit.id}>
                                            <td className="px-3 py-3">
                                                <p className="font-semibold">
                                                    {audit.audit_code}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {audit.program_name} ·{' '}
                                                    {audit.year}
                                                </p>
                                                <p className="mt-1 max-w-md truncate text-xs">
                                                    {audit.scope}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3">
                                                {date(audit.scheduled_on)}
                                            </td>
                                            <td className="px-3 py-3">
                                                {audit.auditor_name}
                                            </td>
                                            <td className="px-3 py-3">
                                                {audit.checklist_items_count}{' '}
                                                butir · {audit.findings_count}{' '}
                                                temuan
                                            </td>
                                            <td className="px-3 py-3">
                                                <StatusBadge
                                                    value={audit.status}
                                                    label={audit.status_label}
                                                />
                                            </td>
                                            <td className="px-3 py-3 text-right">
                                                <div className="flex flex-wrap justify-end gap-1">
                                                    <Button
                                                        asChild
                                                        size="sm"
                                                        variant="outline"
                                                    >
                                                        <Link
                                                            href={`/iso-17025/audit-internal/${audit.id}/surat-tugas`}
                                                            title="Surat Tugas"
                                                        >
                                                            <FileText className="size-4" />{' '}
                                                            Surat Tugas
                                                        </Link>
                                                    </Button>
                                                    <Button
                                                        asChild
                                                        size="sm"
                                                        variant="outline"
                                                    >
                                                        <Link
                                                            href={`/iso-17025/audit-internal/${audit.id}/audit-plan`}
                                                            title="Audit Plan"
                                                        >
                                                            <CalendarDays className="size-4" />{' '}
                                                            Audit Plan
                                                        </Link>
                                                    </Button>
                                                    <Button
                                                        asChild
                                                        size="sm"
                                                        variant="outline"
                                                    >
                                                        <Link
                                                            href={`/iso-17025/audit-internal/${audit.id}`}
                                                        >
                                                            <Eye className="size-4" />{' '}
                                                            Detail
                                                        </Link>
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    <Pagination paginator={audits} />
                </SectionCard>
            </div>

            <Dialog open={programOpen} onOpenChange={setProgramOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Program Audit Internal</DialogTitle>
                        <DialogDescription>
                            Isi formulir program audit secara manual sesuai
                            format perencanaan audit laboratorium.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitProgram} className="space-y-4">
                        <div className="grid gap-3 md:grid-cols-2">
                            <Field
                                label="No"
                                required
                                error={programForm.errors.number}
                            >
                                <input
                                    className={inputClass}
                                    value={programForm.data.number}
                                    onChange={(event) =>
                                        programForm.setData(
                                            'number',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Contoh: 01/IA/2026"
                                />
                            </Field>
                            <Field
                                label="Program Audit"
                                required
                                error={programForm.errors.name}
                            >
                                <input
                                    className={inputClass}
                                    value={programForm.data.name}
                                    onChange={(event) =>
                                        programForm.setData(
                                            'name',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label={t('common.year')}
                                required
                                error={programForm.errors.year}
                            >
                                <input
                                    className={inputClass}
                                    type="number"
                                    min="2000"
                                    max="2100"
                                    value={programForm.data.year}
                                    onChange={(event) =>
                                        programForm.setData(
                                            'year',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Jenis Audit"
                                error={programForm.errors.audit_type}
                            >
                                <NativeSelect
                                    value={programForm.data.audit_type}
                                    onChange={(event) =>
                                        programForm.setData(
                                            'audit_type',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">{t('common.selectType')}</option>
                                    <option value="Audit Internal">
                                        Audit Internal
                                    </option>
                                    <option value="Audit Penyedia Eksternal">
                                        Audit Penyedia Eksternal
                                    </option>
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Frekuensi"
                                error={programForm.errors.frequency}
                            >
                                <input
                                    className={inputClass}
                                    value={programForm.data.frequency}
                                    onChange={(event) =>
                                        programForm.setData(
                                            'frequency',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Contoh: 1 kali per tahun"
                                />
                            </Field>
                            <Field
                                label="Rencana Pelaksanaan"
                                error={programForm.errors.planned_on}
                            >
                                <DatePicker
                                    className={inputClass}
                                    
                                    value={programForm.data.planned_on}
                                    onChange={(event) =>
                                        programForm.setData(
                                            'planned_on',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Lead Auditor"
                                error={programForm.errors.lead_auditor_personnel_id}
                            >
                                <NativeSelect
                                    value={
                                        programForm.data.lead_auditor_personnel_id
                                    }
                                    onChange={(event) =>
                                        programForm.setData(
                                            'lead_auditor_personnel_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">{t('common.selectAuditor')}</option>
                                    {auditors.map((auditor) => (
                                        <option
                                            key={auditor.id}
                                            value={auditor.id}
                                        >
                                            {auditor.name} · {auditor.position}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                        </div>
                        <Field
                            label="Tujuan"
                            error={programForm.errors.objectives}
                        >
                            <NativeTextarea
                                value={programForm.data.objectives}
                                onChange={(event) =>
                                    programForm.setData(
                                        'objectives',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Lingkup"
                            error={programForm.errors.scope}
                        >
                            <NativeTextarea
                                value={programForm.data.scope}
                                onChange={(event) =>
                                    programForm.setData(
                                        'scope',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Kriteria"
                            error={programForm.errors.criteria}
                        >
                            <NativeTextarea
                                value={programForm.data.criteria}
                                onChange={(event) =>
                                    programForm.setData(
                                        'criteria',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Metode"
                            error={programForm.errors.method}
                        >
                            <NativeTextarea
                                value={programForm.data.method}
                                onChange={(event) =>
                                    programForm.setData(
                                        'method',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Tim Audit"
                            error={programForm.errors.audit_team}
                        >
                            <NativeTextarea
                                value={programForm.data.audit_team}
                                onChange={(event) =>
                                    programForm.setData(
                                        'audit_team',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Tanggung Jawab"
                            error={programForm.errors.responsibility}
                        >
                            <NativeTextarea
                                value={programForm.data.responsibility}
                                onChange={(event) =>
                                    programForm.setData(
                                        'responsibility',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Persyaratan Perencanaan"
                            error={programForm.errors.planning_requirements}
                        >
                            <NativeTextarea
                                value={programForm.data.planning_requirements}
                                onChange={(event) =>
                                    programForm.setData(
                                        'planning_requirements',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Pelaporan"
                            error={programForm.errors.reporting}
                        >
                            <NativeTextarea
                                value={programForm.data.reporting}
                                onChange={(event) =>
                                    programForm.setData(
                                        'reporting',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setProgramOpen(false)}
                            >{t('common.cancel')}</Button>
                            <Button
                                type="submit"
                                disabled={programForm.processing}
                            >
                                Simpan Program
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={auditOpen} onOpenChange={setAuditOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Jadwalkan Audit</DialogTitle>
                        <DialogDescription>
                            Tetapkan auditor, ruang lingkup, dan jadwal
                            berdasarkan program aktif.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitAudit} className="space-y-4">
                        <Field
                            label="Program"
                            required
                            error={
                                auditForm.errors.iso_internal_audit_program_id
                            }
                        >
                            <NativeSelect
                                value={
                                    auditForm.data.iso_internal_audit_program_id
                                }
                                onChange={(event) =>
                                    auditForm.setData(
                                        'iso_internal_audit_program_id',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">{t('common.selectProgram')}</option>
                                {programs.map((program) => (
                                    <option key={program.id} value={program.id}>
                                        {program.number} · {program.name} ·{' '}
                                        {program.year}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field
                            label="Tanggal Audit"
                            required
                            error={auditForm.errors.scheduled_on}
                        >
                            <DatePicker
                                className={inputClass}
                                
                                value={auditForm.data.scheduled_on}
                                onChange={(event) =>
                                    auditForm.setData(
                                        'scheduled_on',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Tanggal Selesai"
                            error={auditForm.errors.date_to}
                        >
                            <DatePicker
                                className={inputClass}
                                
                                value={auditForm.data.date_to}
                                onChange={(event) =>
                                    auditForm.setData(
                                        'date_to',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t('common.auditor')}
                            required
                            error={auditForm.errors.auditor_personnel_id}
                        >
                            <NativeSelect
                                value={auditForm.data.auditor_personnel_id}
                                onChange={(event) =>
                                    auditForm.setData(
                                        'auditor_personnel_id',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">{t('common.selectAuditor')}</option>
                                {auditors.map((auditor) => (
                                    <option key={auditor.id} value={auditor.id}>
                                        {auditor.name} · {auditor.position}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field
                            label="Ruang Lingkup"
                            required
                            error={auditForm.errors.scope}
                        >
                            <NativeTextarea
                                value={auditForm.data.scope}
                                onChange={(event) =>
                                    auditForm.setData(
                                        'scope',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setAuditOpen(false)}
                            >{t('common.cancel')}</Button>
                            <Button
                                type="submit"
                                disabled={auditForm.processing}
                            >
                                Simpan Jadwal
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

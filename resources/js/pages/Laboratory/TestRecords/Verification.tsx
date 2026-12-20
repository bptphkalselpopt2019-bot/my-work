import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Check,
    ClipboardCheck,
    Download,
    ExternalLink,
    FileText,
    Search,
    ShieldCheck,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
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
import { date, dateTime } from '@/lib/format';

import { useI18n } from '@/hooks/use-i18n';
type TestResult = {
    parameter_name: string;
    result_value: string;
    unit: string | null;
    calculation: string | null;
};

type Worksheet = {
    id: number;
    version: number;
    original_name: string;
    notes: string | null;
    uploaded_by_name: string | null;
    uploaded_at: string | null;
    preview_url: string;
    download_url: string;
};

type VerificationRow = {
    id: number;
    sample_code: string;
    sample_name: string;
    request_number: string;
    customer_name: string;
    method_code: string;
    method_name: string;
    analyst_name: string | null;
    tested_on: string | null;
    technical_notes: string | null;
    status: string;
    status_label: string;
    verifier_name: string | null;
    verified_at: string | null;
    verification_notes: string | null;
    approver_name: string | null;
    approved_at: string | null;
    approval_notes: string | null;
    results: TestResult[];
    worksheets: Worksheet[];
    url: string;
    request_url: string;
};

type Coordinator = {
    id: number;
    name: string;
    position: string;
};

type Props = {
    records: Paginator<VerificationRow>;
    filters: { search: string; status: string };
    statuses: Record<string, string>;
    coordinators: Coordinator[];
    actorPosition: string;
    actorPersonnelId: number | null;
    stats: {
        pending: number;
        approval: number;
        approved: number;
        revision: number;
    };
};

const toneByStatus: Record<string, string> = {
    belum_dikerjakan: 'menunggu',
    tercatat: 'menunggu',
    terverifikasi: 'menunggu',
    disetujui: 'diterima',
    perlu_perbaikan: 'ditolak',
};

export default function TestRecordVerification({
    records,
    filters,
    statuses,
    coordinators,
    actorPosition,
    actorPersonnelId,
    stats,
}: Props) {
    const { t } = useI18n();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [selected, setSelected] = useState<VerificationRow | null>(null);

    const isAdmin = actorPosition === 'admin';
    const initialCoordinatorId = actorPersonnelId
        ? String(actorPersonnelId)
        : coordinators[0]
            ? String(coordinators[0].id)
            : '';

    const verification = useForm({
        decision: 'verifikasi',
        personnel_id: initialCoordinatorId,
        notes: '',
    });
    const approval = useForm({
        personnel_id: initialCoordinatorId,
        notes: '',
    });

    const closeDialog = () => {
        setSelected(null);
        verification.reset();
        approval.reset();
        verification.clearErrors();
        approval.clearErrors();
    };

    const openDecision = (row: VerificationRow) => {
        setSelected(row);
        verification.reset();
        approval.reset();
        verification.clearErrors();
        approval.clearErrors();
        verification.setData({
            decision: 'verifikasi',
            personnel_id: initialCoordinatorId,
            notes: row.verification_notes ?? '',
        });
        approval.setData({
            personnel_id: initialCoordinatorId,
            notes: row.approval_notes ?? '',
        });
    };

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            '/iso-17025/verifikasi-hasil-uji',
            {
                search: search || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const submitVerification = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (! selected) {
            return;
        }

        verification.post(
            `/iso-17025/rekaman-pengujian/${selected.id}/verifikasi`,
            { preserveScroll: true, onSuccess: closeDialog },
        );
    };

    const submitApproval = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (! selected) {
            return;
        }

        approval.post(
            `/iso-17025/rekaman-pengujian/${selected.id}/persetujuan`,
            { preserveScroll: true, onSuccess: closeDialog },
        );
    };

    const columns: Column<VerificationRow>[] = [
        {
            key: 'sample',
            label: 'Sampel / Permohonan',
            render: (row) => (
                <div className="min-w-52">
                    <Link
                        href={row.url}
                        className="font-semibold text-foreground hover:text-emerald-700"
                    >
                        {row.sample_code}
                    </Link>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {row.sample_name} · {row.request_number}
                    </p>
                </div>
            ),
        },
        {
            key: 'method',
            label: 'Metode / Analis',
            render: (row) => (
                <div className="max-w-56 text-xs">
                    <p>{row.method_name}</p>
                    <p className="text-muted-foreground">
                        {row.method_code} · {row.analyst_name || 'Belum ditugaskan'}
                    </p>
                </div>
            ),
        },
        {
            key: 'results',
            label: 'Ringkasan Hasil',
            render: (row) => (
                <div className="max-w-60 text-xs">
                    {row.results.length > 0 ? (
                        row.results.map((result, index) => (
                            <p key={index}>
                                {result.parameter_name}:{' '}
                                <strong>
                                    {result.result_value}
                                    {result.unit ? ` ${result.unit}` : ''}
                                </strong>
                            </p>
                        ))
                    ) : (
                        <p className="text-muted-foreground">Belum ada hasil.</p>
                    )}
                </div>
            ),
        },
        {
            key: 'status',
            label: 'Tahap Verifikasi',
            render: (row) => (
                <div className="text-xs">
                    <StatusBadge
                        value={toneByStatus[row.status] ?? row.status}
                        label={row.status_label}
                    />
                    <p className="mt-1 text-muted-foreground">
                        {date(row.tested_on)}
                    </p>
                </div>
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <div className="flex justify-end gap-1">
                    {(row.status === 'tercatat' ||
                        row.status === 'terverifikasi') && (
                        <Button
                            type="button"
                            size="sm"
                            data-test="open-verification"
                            className="h-8"
                            onClick={() => openDecision(row)}
                        >
                            <ShieldCheck className="size-4" />
                            {row.status === 'tercatat'
                                ? 'Verifikasi'
                                : 'Setujui'}
                        </Button>
                    )}
                    <Button asChild size="sm" variant="outline" className="h-8">
                        <Link href={row.url}>
                            <ExternalLink className="size-4" />
                            Rekaman
                        </Link>
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Verifikasi Hasil Uji ISO/IEC 17025" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Manajemen Mutu"
                    title="Verifikasi Hasil Uji"
                    description="Antrean pemeriksaan dan persetujuan hasil oleh Koordinator Teknis, terpisah dari pencatatan hasil oleh analis."
                    actions={
                        <Button asChild size="sm" variant="outline">
                            <Link href="/iso-17025/rekaman-pengujian">
                                <ArrowLeft className="size-4" />
                                Rekaman Pengujian
                            </Link>
                        </Button>
                    }
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard
                        label="Menunggu Verifikasi"
                        value={String(stats.pending)}
                        icon={ClipboardCheck}
                        tone="amber"
                    />
                    <StatCard
                        label="Menunggu Persetujuan"
                        value={String(stats.approval)}
                        icon={ShieldCheck}
                        tone="emerald"
                    />
                    <StatCard
                        label="Perlu Perbaikan"
                        value={String(stats.revision)}
                        icon={ClipboardCheck}
                        tone="rose"
                    />
                    <StatCard
                        label={t('common.approved')}
                        value={String(stats.approved)}
                        icon={Check}
                        tone="emerald"
                    />
                </div>

                <SectionCard
                    title="Antrean Verifikasi"
                    subtitle={`${records.total} rekaman pengujian tercatat`}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-[minmax(220px,1fr)_220px_auto]"
                    >
                        <div className="relative">
                            <Search
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <input
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                                placeholder="Cari sampel, metode, atau permohonan..."
                                aria-label="Cari antrean verifikasi"
                                className={`${inputClass} pl-9`}
                            />
                        </div>
                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            aria-label="Filter tahap verifikasi"
                        >
                            <option value="">{t('common.allStages')}</option>
                            {Object.entries(statuses).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>
                        <Button type="submit" variant="outline">
                            <Search className="size-4" />{t('common.filter')}</Button>
                    </form>

                    <DataTable
                        columns={columns}
                        rows={records.data}
                        rowKey={(row) => row.id}
                        empty="Tidak ada rekaman yang menunggu verifikasi atau persetujuan saat ini."
                    />
                    <Pagination paginator={records} />
                </SectionCard>
            </div>

            <Dialog
                open={selected !== null}
                onOpenChange={(open) => !open && closeDialog()}
            >
                <DialogContent className="sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            {selected?.status === 'terverifikasi'
                                ? 'Persetujuan Hasil Uji'
                                : 'Verifikasi Hasil Uji'}
                        </DialogTitle>
                        <DialogDescription>
                            {selected
                                ? `${selected.sample_code} · ${selected.method_code} · ${selected.request_number}`
                                : ''}
                        </DialogDescription>
                    </DialogHeader>

                    {selected && (
                        <div className="space-y-4">
                            <div className="rounded-md border p-3">
                                <p className="mb-2 text-xs font-semibold text-muted-foreground">
                                    Hasil yang Dinilai
                                </p>
                                {selected.results.length > 0 ? (
                                    <table className="w-full text-sm">
                                        <thead>
                                            <tr className="text-left text-xs text-muted-foreground">
                                                <th className="pb-1">Parameter</th>
                                                <th className="pb-1">Hasil</th>
                                                <th className="pb-1">Perhitungan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {selected.results.map((result, index) => (
                                                <tr key={index} className="border-t">
                                                    <td className="py-1 pr-2">
                                                        {result.parameter_name}
                                                    </td>
                                                    <td className="py-1 pr-2 font-semibold">
                                                        {result.result_value}
                                                        {result.unit
                                                            ? ` ${result.unit}`
                                                            : ''}
                                                    </td>
                                                    <td className="py-1 text-xs text-muted-foreground">
                                                        {result.calculation || '-'}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        Rekaman ini belum memiliki hasil terperinci.
                                    </p>
                                )}
                                {selected.technical_notes && (
                                    <p className="mt-2 text-xs whitespace-pre-wrap text-muted-foreground">
                                        Catatan analis: {selected.technical_notes}
                                    </p>
                                )}
                            </div>

                            <div className="rounded-md border p-3">
                                <p className="mb-2 text-xs font-semibold text-muted-foreground">
                                    Lembar Kerja Analis
                                </p>
                                {selected.worksheets.length > 0 ? (
                                    <ul className="space-y-2">
                                        {selected.worksheets.map((worksheet) => (
                                            <li
                                                key={worksheet.id}
                                                className="flex flex-wrap items-center justify-between gap-2 rounded bg-muted/40 px-3 py-2 text-xs"
                                            >
                                                <div className="min-w-0">
                                                    <p className="flex items-center gap-1.5 font-medium">
                                                        <FileText className="size-3.5 shrink-0" />
                                                        <span className="truncate">
                                                            {worksheet.original_name}
                                                        </span>
                                                        <span className="text-muted-foreground">
                                                            v{worksheet.version}
                                                        </span>
                                                    </p>
                                                    <p className="mt-0.5 text-muted-foreground">
                                                        {worksheet.uploaded_by_name || '—'} ·{' '}
                                                        {dateTime(worksheet.uploaded_at)}
                                                    </p>
                                                    {worksheet.notes && (
                                                        <p className="mt-0.5 whitespace-pre-wrap text-muted-foreground">
                                                            {worksheet.notes}
                                                        </p>
                                                    )}
                                                </div>
                                                <div className="flex shrink-0 gap-1">
                                                    <Button
                                                        asChild
                                                        size="sm"
                                                        variant="outline"
                                                        className="h-7"
                                                    >
                                                        <a
                                                            href={worksheet.preview_url}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                        >
                                                            <ExternalLink className="size-3.5" />{t('common.view')}</a>
                                                    </Button>
                                                    <Button
                                                        asChild
                                                        size="sm"
                                                        variant="outline"
                                                        className="h-7"
                                                    >
                                                        <a href={worksheet.download_url}>
                                                            <Download className="size-3.5" />{t('common.download')}</a>
                                                    </Button>
                                                </div>
                                            </li>
                                        ))}
                                    </ul>
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        Lembar kerja belum diunggah oleh analis.
                                    </p>
                                )}
                            </div>

                            {selected.status === 'tercatat' ? (
                                <form
                                    onSubmit={submitVerification}
                                    className="space-y-4"
                                >
                                    <Field
                                        label="Keputusan"
                                        required
                                        error={verification.errors.decision}
                                    >
                                        <NativeSelect
                                            value={verification.data.decision}
                                            onChange={(event) =>
                                                verification.setData(
                                                    'decision',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="verifikasi">
                                                Verifikasi hasil
                                            </option>
                                            <option value="perbaikan">
                                                Kembalikan untuk perbaikan
                                            </option>
                                        </NativeSelect>
                                    </Field>
                                    <Field
                                        label="Koordinator Teknis"
                                        required
                                        error={verification.errors.personnel_id}
                                        hint={
                                            isAdmin
                                                ? undefined
                                                : 'Penverifikasi ditetapkan dari akun Anda.'
                                        }
                                    >
                                        <NativeSelect
                                            value={verification.data.personnel_id}
                                            disabled={!isAdmin}
                                            onChange={(event) =>
                                                verification.setData(
                                                    'personnel_id',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                Pilih koordinator teknis
                                            </option>
                                            {actorPersonnelId &&
                                                !coordinators.some(
                                                    (person) =>
                                                        person.id ===
                                                        actorPersonnelId,
                                                ) && (
                                                    <option
                                                        value={actorPersonnelId}
                                                    >
                                                        Koordinator dari akun Anda
                                                    </option>
                                                )}
                                            {coordinators.map((person) => (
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
                                        label="Catatan Verifikasi"
                                        error={verification.errors.notes}
                                        hint="Wajib diisi apabila hasil dikembalikan untuk perbaikan."
                                    >
                                        <NativeTextarea
                                            rows={3}
                                            value={verification.data.notes}
                                            onChange={(event) =>
                                                verification.setData(
                                                    'notes',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <DialogFooter>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={closeDialog}
                                            disabled={verification.processing}
                                        >{t('common.cancel')}</Button>
                                        <Button
                                            type="submit"
                                            data-test="submit-verification"
                                            disabled={verification.processing}
                                        >
                                            <ShieldCheck className="size-4" />
                                            Simpan Keputusan
                                        </Button>
                                    </DialogFooter>
                                </form>
                            ) : (
                                <form
                                    onSubmit={submitApproval}
                                    className="space-y-4"
                                >
                                    <p className="text-sm text-muted-foreground">
                                        Hasil telah diverifikasi oleh{' '}
                                        <strong>
                                            {selected.verifier_name || '—'}
                                        </strong>{' '}
                                        pada{' '}
                                        {dateTime(selected.verified_at)}.
                                    </p>
                                    <Field
                                        label="Koordinator Teknis"
                                        required
                                        error={approval.errors.personnel_id}
                                        hint={
                                            isAdmin
                                                ? undefined
                                                : 'Koordinator ditetapkan dari akun Anda.'
                                        }
                                    >
                                        <NativeSelect
                                            value={approval.data.personnel_id}
                                            disabled={!isAdmin}
                                            onChange={(event) =>
                                                approval.setData(
                                                    'personnel_id',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                Pilih koordinator teknis
                                            </option>
                                            {actorPersonnelId &&
                                                !coordinators.some(
                                                    (person) =>
                                                        person.id ===
                                                        actorPersonnelId,
                                                ) && (
                                                    <option
                                                        value={actorPersonnelId}
                                                    >
                                                        Koordinator dari akun Anda
                                                    </option>
                                                )}
                                            {coordinators.map((person) => (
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
                                        label="Catatan Persetujuan"
                                        error={approval.errors.notes}
                                    >
                                        <NativeTextarea
                                            rows={3}
                                            value={approval.data.notes}
                                            onChange={(event) =>
                                                approval.setData(
                                                    'notes',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <DialogFooter>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={closeDialog}
                                            disabled={approval.processing}
                                        >{t('common.cancel')}</Button>
                                        <Button
                                            type="submit"
                                            data-test="submit-approval"
                                            disabled={approval.processing}
                                        >
                                            <Check className="size-4" />
                                            Setujui Hasil
                                        </Button>
                                    </DialogFooter>
                                </form>
                            )}
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

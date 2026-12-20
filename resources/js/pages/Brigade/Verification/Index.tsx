import { Head, Link, router } from '@inertiajs/react';
import { ClipboardCheck, Clock, ShieldCheck, ShieldX, Undo2 } from 'lucide-react';
import { useState } from 'react';
import {
    Button,
    DataTable,
    DatePicker,
    Field,
    NativeSelect,
    PageHeader,
    Pagination,
    SearchFilter,
    SectionCard,
    StatCard,
    StatusIndicator,
    type Column,
    type Paginator,
} from '@/components/shared';
import { date } from '@/lib/format';
import type { PesticideRequest } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    requests: Paginator<PesticideRequest>;
    filters: { search?: string; status?: string; from?: string; to?: string };
    statuses: Record<string, string>;
    stats: {
        pending: number;
        approved: number;
        rejected: number;
        revision: number;
    };
};

export default function VerificationIndex({
    requests,
    filters,
    statuses,
    stats,
}: Props) {
    const { t } = useI18n();
    const [state, setState] = useState({
        search: filters.search ?? '',
        status: filters.status ?? '',
        from: filters.from ?? '',
        to: filters.to ?? '',
    });

    const apply = () =>
        router.get('/verifikasi', state, {
            preserveState: true,
            replace: true,
        });
    const reset = () => {
        const cleared = { search: '', status: '', from: '', to: '' };
        setState(cleared);
        router.get('/verifikasi', {}, { preserveState: true, replace: true });
    };

    const columns: Column<PesticideRequest>[] = [
        {
            key: 'number',
            label: 'Nomor Permohonan',
            render: (row) => (
                <Link
                    href={`/verifikasi/${row.id}`}
                    className="font-mono text-[11px] font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                >
                    {row.number}
                </Link>
            ),
        },
        { key: 'date', label: 'Tanggal', render: (row) => date(row.date) },
        {
            key: 'petugas',
            label: 'Petugas',
            render: (row) => (
                <div>
                    <p className="text-xs font-semibold">
                        {row.user?.name ?? '-'}
                    </p>
                    <p className="text-[11px] text-muted-foreground">
                        {row.kecamatan || row.user?.kecamatan
                            ? `${row.kecamatan || row.user?.kecamatan}, `
                            : ''}
                        {row.kabupaten || row.user?.kabupaten || '-'}
                    </p>
                </div>
            ),
        },
        {
            key: 'commodity',
            label: 'Komoditas / OPT',
            render: (row) => (
                <div className="text-[11px]">
                    <p className="font-medium">{row.commodity?.name || '-'}</p>
                    <p className="text-muted-foreground">
                        {row.impact_type === 'dpi'
                            ? `DPI · ${row.dpi_hazard_type ?? '-'}`
                            : row.opt_target?.name || '-'}
                    </p>
                </div>
            ),
        },
        {
            key: 'items',
            label: 'Item',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {row.details_count ?? row.details?.length ?? 0}
                </span>
            ),
        },
        {
            key: 'submitted_at',
            label: 'Diajukan',
            render: (row) => (
                <span className="text-[11px] text-muted-foreground">
                    {row.submitted_at ? date(row.submitted_at) : '-'}
                </span>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => (
                <StatusIndicator
                    value={row.status}
                    label={statuses[row.status]}
                />
            ),
        },
        {
            key: 'actions',
            label: '',
            className: 'text-right',
            render: (row) => (
                <Button
                    asChild
                    size="sm"
                    variant="outline"
                    className="h-7 text-[11px]"
                >
                    <Link href={`/verifikasi/${row.id}`}>{t('common.check')}</Link>
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title="Verifikasi Permohonan" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Layanan"
                    title="Verifikasi Permohonan"
                    description="Periksa kelengkapan permohonan, sesuaikan jumlah yang disetujui, lalu setujui, minta perbaikan, atau tolak dengan alasan."
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard
                        label="Menunggu"
                        value={String(stats.pending)}
                        icon={Clock}
                        tone="amber"
                    />
                    <StatCard
                        label={t('common.approved')}
                        value={String(stats.approved)}
                        icon={ShieldCheck}
                        tone="emerald"
                    />
                    <StatCard
                        label="Perlu Perbaikan"
                        value={String(stats.revision)}
                        icon={Undo2}
                        tone="sky"
                    />
                    <StatCard
                        label={t('common.rejected')}
                        value={String(stats.rejected)}
                        icon={ShieldX}
                        tone="rose"
                    />
                </div>

                <SectionCard bodyClassName="p-0">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            apply();
                        }}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-2 xl:grid-cols-6"
                    >
                        <Field label="Pencarian" className="xl:col-span-2">
                            <SearchFilter
                                className="sm:max-w-none"
                                placeholder="Nomor, petugas, kabupaten..."
                                aria-label="Cari permohonan"
                                value={state.search}
                                onChange={(search) =>
                                    setState({ ...state, search })
                                }
                            />
                        </Field>
                        <Field label={t('common.status')}>
                            <NativeSelect
                                value={state.status}
                                onChange={(event) =>
                                    setState({
                                        ...state,
                                        status: event.target.value,
                                    })
                                }
                            >
                                <option value="">{t('common.allStatus')}</option>
                                {Object.entries(statuses)
                                    .filter(([value]) => value !== 'draft')
                                    .map(([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ))}
                            </NativeSelect>
                        </Field>
                        <Field label="Dari">
                            <DatePicker
                                value={state.from}
                                onChange={(event) =>
                                    setState({
                                        ...state,
                                        from: event.target.value,
                                    })
                                }
                            />
                        </Field>
                        <Field label="Sampai">
                            <DatePicker
                                value={state.to}
                                onChange={(event) =>
                                    setState({
                                        ...state,
                                        to: event.target.value,
                                    })
                                }
                            />
                        </Field>
                        <div className="flex items-end gap-2">
                            <Button type="submit" size="sm" className="flex-1">{t('common.filter')}</Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={reset}
                            >{t('common.reset')}</Button>
                        </div>
                    </form>

                    <DataTable
                        columns={columns}
                        rows={requests.data}
                        rowKey={(row) => row.id}
                        empty="Tidak ada permohonan pada filter ini."
                    />
                    <Pagination paginator={requests} />
                </SectionCard>

                <p className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                    <ClipboardCheck className="size-3" /> Persetujuan tidak
                    mengurangi stok. Stok baru berkurang saat pengeluaran
                    diproses.
                </p>
            </div>
        </>
    );
}

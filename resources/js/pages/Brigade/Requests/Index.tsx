import { Head, Link, router } from '@inertiajs/react';
import {
    CheckCircle2,
    ClipboardList,
    Clock,
    FilePlus2,
    Plus,
    Search,
    Send,
} from 'lucide-react';
import { useState } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { EmptyState } from '@/components/sim/empty-state';
import { Field, inputClass, NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { date } from '@/lib/format';
import type { PesticideRequest } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    requests: Paginator<PesticideRequest>;
    filters: { search?: string; status?: string };
    statuses: Record<string, string>;
    stats: { total: number; draft: number; pending: number; approved: number };
};

export default function RequestsIndex({ requests, filters, statuses, stats }: Props) {
    const { t } = useI18n();
    const [state, setState] = useState({
        search: filters.search ?? '',
        status: filters.status ?? '',
    });

    const apply = () =>
        router.get('/permohonan', state, { preserveState: true, replace: true });

    const reset = () => {
        const cleared = { search: '', status: '' };
        setState(cleared);
        router.get('/permohonan', {}, { preserveState: true, replace: true });
    };

    const columns: Column<PesticideRequest>[] = [
        {
            key: 'number',
            label: 'Nomor Permohonan',
            render: (row) => (
                <Link
                    href={`/permohonan/${row.id}`}
                    className="font-mono text-[11px] font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                >
                    {row.number}
                </Link>
            ),
        },
        { key: 'date', label: 'Tanggal', render: (row) => date(row.date) },
        {
            key: 'user',
            label: 'Pemohon / Lokasi',
            render: (row) => (
                <div>
                    <p className="text-xs font-semibold">{row.user?.name ?? '-'}</p>
                    <p className="text-[11px] text-muted-foreground">
                        {row.farmer_group || row.user?.kelompok_tani || '-'} ·{' '}
                        {row.desa || row.user?.desa || '-'}, {row.kecamatan || row.user?.kecamatan || '-'}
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
            key: 'status',
            label: 'Status',
            render: (row) => (
                <StatusBadge value={row.status} label={statuses[row.status]} />
            ),
        },
        {
            key: 'actions',
            label: '',
            className: 'text-right',
            render: (row) => (
                <Button asChild variant="outline" size="sm" className="h-7 text-[11px]">
                    <Link href={`/permohonan/${row.id}`}>{t('common.detail')}</Link>
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title="Permohonan Bantuan Brigade" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Layanan Brigade"
                    title="Permohonan Bantuan Brigade"
                    description="Ajukan kebutuhan pestisida untuk dampak OPT atau DPI, pantau proses verifikasi hingga penyerahan, dan lengkapi dokumen pendukung."
                    actions={
                        <Button asChild size="sm">
                            <Link href="/permohonan/buat">
                                <Plus className="size-4" />{t('common.createRequest')}</Link>
                        </Button>
                    }
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard label="Total Permohonan" value={String(stats.total)} icon={ClipboardList} />
                    <StatCard label={t('common.draft')} value={String(stats.draft)} icon={FilePlus2} tone="slate" />
                    <StatCard label="Menunggu Proses" value={String(stats.pending)} icon={Clock} tone="amber" />
                    <StatCard label="Disetujui / Selesai" value={String(stats.approved)} icon={CheckCircle2} tone="emerald" />
                </div>

                <SectionCard bodyClassName="p-0">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            apply();
                        }}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-4"
                    >
                        <Field label="Pencarian" className="md:col-span-2">
                            <div className="relative">
                                <Search className="absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                                <input
                                    className={`${inputClass} pl-8`}
                                    placeholder="Nomor, pemohon, kelompok tani, atau lokasi..."
                                    value={state.search}
                                    onChange={(event) =>
                                        setState({ ...state, search: event.target.value })
                                    }
                                />
                            </div>
                        </Field>
                        <Field label={t('common.status')}>
                            <NativeSelect
                                value={state.status}
                                onChange={(event) =>
                                    setState({ ...state, status: event.target.value })
                                }
                            >
                                <option value="">{t('common.allStatus')}</option>
                                {Object.entries(statuses).map(([value, label]) => (
                                    <option key={value} value={value}>
                                        {label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <div className="flex items-end gap-2">
                            <Button type="submit" size="sm" className="flex-1">{t('common.filter')}</Button>
                            <Button type="button" variant="outline" size="sm" onClick={reset}>{t('common.reset')}</Button>
                        </div>
                    </form>

                    {requests.data.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                icon={ClipboardList}
                                title="Belum ada permohonan"
                                description="Buat permohonan bantuan Brigade untuk kebutuhan pengendalian OPT/DPI di wilayah terdampak."
                                action={
                                    <Button asChild size="sm">
                                        <Link href="/permohonan/buat">{t('common.createRequest')}</Link>
                                    </Button>
                                }
                            />
                        </div>
                    ) : (
                        <>
                            <DataTable
                                columns={columns}
                                rows={requests.data}
                                rowKey={(row) => row.id}
                            />
                            <Pagination paginator={requests} />
                        </>
                    )}
                </SectionCard>

                <p className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                    <Send className="size-3" /> Permohonan berstatus draft belum masuk antrean
                    verifikasi. Ajukan setelah seluruh dokumen lengkap.
                </p>
            </div>
        </>
    );
}

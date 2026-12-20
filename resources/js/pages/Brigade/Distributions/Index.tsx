import { Head, Link, router } from '@inertiajs/react';
import { FileSignature, PackageCheck, Search, Truck } from 'lucide-react';
import { useState } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { Field, inputClass } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { date, num } from '@/lib/format';
import type { Distribution } from '@/types';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    distributions: Paginator<Distribution>;
    filters: { search?: string; from?: string; to?: string };
    stats: {
        total: number;
        quantity: number;
        this_month: number;
        bast_pending: number;
    };
};

export default function DistributionsIndex({
    distributions,
    filters,
    stats,
}: Props) {
    const { t } = useI18n();
    const [state, setState] = useState({
        search: filters.search ?? '',
        from: filters.from ?? '',
        to: filters.to ?? '',
    });

    const apply = () =>
        router.get('/pengeluaran', state, {
            preserveState: true,
            replace: true,
        });
    const reset = () => {
        const cleared = { search: '', from: '', to: '' };
        setState(cleared);
        router.get('/pengeluaran', {}, { preserveState: true, replace: true });
    };

    const columns: Column<Distribution>[] = [
        {
            key: 'number',
            label: 'Nomor Pengeluaran',
            render: (row) => (
                <Link
                    href={`/pengeluaran/${row.id}`}
                    className="font-mono text-[11px] font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                >
                    {row.number}
                </Link>
            ),
        },
        { key: 'date', label: 'Tanggal', render: (row) => date(row.date) },
        {
            key: 'request',
            label: 'Permohonan',
            render: (row) => (
                <div>
                    <p className="font-mono text-[12px] font-semibold">
                        {row.request?.number}
                    </p>
                    <p className="text-[11px] text-muted-foreground">
                        {row.request?.user?.name}
                    </p>
                </div>
            ),
        },
        {
            key: 'details_count',
            label: 'Item',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {row.details_count ?? 0}
                </span>
            ),
        },
        {
            key: 'total_quantity',
            label: 'Total Keluar',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {num(row.total_quantity, 2)}
                </span>
            ),
        },
        {
            key: 'recipient',
            label: 'Penerima',
            render: (row) => (
                <span className="text-[11px] text-muted-foreground">
                    {row.received_by || '-'}
                </span>
            ),
        },
        {
            key: 'location',
            label: 'Lokasi Penyerahan',
            render: (row) => (
                <span className="text-[11px] text-muted-foreground">
                    {row.location || '-'}
                </span>
            ),
        },
        {
            key: 'stock_transaction',
            label: 'Transaksi Stok',
            render: (row) => (
                <span className="font-mono text-[10px] font-semibold">
                    {row.stock_transaction?.number || 'Tidak ditemukan'}
                </span>
            ),
        },
        {
            key: 'bast',
            label: 'BAST',
            render: (row) =>
                row.bast ? (
                    <Link
                        href={`/bast/${row.bast.id}`}
                        className="inline-flex flex-col gap-1"
                    >
                        <span className="font-mono text-[10px] font-semibold">
                            {row.bast.number}
                        </span>
                        <StatusBadge value={row.bast.status} />
                    </Link>
                ) : (
                    <span className="text-[11px] text-muted-foreground">-</span>
                ),
        },
        {
            key: 'actions',
            label: '',
            className: 'text-right',
            render: (row) => (
                <Button
                    asChild
                    variant="outline"
                    size="sm"
                    className="h-7 text-[11px]"
                >
                    <Link href={`/pengeluaran/${row.id}`}>{t('common.detail')}</Link>
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title="Distribusi Bantuan Brigade" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Layanan Brigade"
                    title="Distribusi Bantuan Brigade"
                    description="Telusuri penerima, lokasi, barang dan batch yang disalurkan. Setiap distribusi tercatat pada kartu stok dan memiliki BAST."
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard
                        label="Total Pengeluaran"
                        value={String(stats.total)}
                        icon={Truck}
                    />
                    <StatCard
                        label="Total Kuantitas"
                        value={num(stats.quantity, 2)}
                        icon={PackageCheck}
                        tone="sky"
                    />
                    <StatCard
                        label="Bulan Ini"
                        value={String(stats.this_month)}
                        icon={Truck}
                        tone="emerald"
                    />
                    <StatCard
                        label="BAST Belum Upload"
                        value={String(stats.bast_pending)}
                        icon={FileSignature}
                        tone="amber"
                    />
                </div>

                <SectionCard bodyClassName="p-0">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            apply();
                        }}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-2 xl:grid-cols-5"
                    >
                        <Field label="Pencarian" className="xl:col-span-2">
                            <div className="relative">
                                <Search className="absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                                <input
                                    className={`${inputClass} pl-8`}
                                    placeholder="Nomor, penerima, lokasi, permohonan..."
                                    value={state.search}
                                    onChange={(event) =>
                                        setState({
                                            ...state,
                                            search: event.target.value,
                                        })
                                    }
                                />
                            </div>
                        </Field>
                        <Field label="Dari">
                            <DatePicker
                                
                                className={inputClass}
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
                                
                                className={inputClass}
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
                        rows={distributions.data}
                        rowKey={(row) => row.id}
                        empty="Belum ada pengeluaran."
                    />
                    <Pagination paginator={distributions} />
                </SectionCard>
            </div>
        </>
    );
}

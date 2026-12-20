import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    Boxes,
    CalendarClock,
    Download,
    History,
    Leaf,
    TrendingDown,
    TrendingUp,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { Field, inputClass } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { batchStatus, date, num } from '@/lib/format';
import type { Batch, Pesticide, StockTransactionDetail } from '@/types';
import type { Paginator } from '@/components/sim/pagination';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    pesticide: Pesticide;
    batches: Batch[];
    movements: Paginator<StockTransactionDetail>;
    filters: { from?: string; to?: string };
    stats: {
        available: number;
        active_batches: number;
        expired_batches: number;
        expiring_soon: number;
        total_in: number;
        total_out: number;
    };
};

export default function StockCard({
    pesticide,
    batches,
    movements,
    filters,
    stats,
}: Props) {
    const { t } = useI18n();
    const [dateFilters, setDateFilters] = useState(filters);
    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(`/stok/${pesticide.id}/kartu`, dateFilters, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const columns: Column<StockTransactionDetail>[] = [
        {
            key: 'date',
            label: 'Tanggal',
            render: (row) => date(row.transaction?.date),
        },
        {
            key: 'number',
            label: 'Nomor Transaksi',
            render: (row) => (
                <span className="font-mono text-[11px] font-semibold">
                    {row.transaction?.number ?? '-'}
                </span>
            ),
        },
        {
            key: 'type',
            label: 'Jenis',
            render: (row) => (
                <StatusBadge
                    value={row.direction === 'in' ? 'received' : 'issued'}
                    label={
                        row.direction === 'in'
                            ? 'Barang Masuk'
                            : 'Barang Keluar'
                    }
                />
            ),
        },
        {
            key: 'batch',
            label: 'Batch',
            render: (row) => row.batch?.batch_number ?? row.batch_number ?? '-',
        },
        {
            key: 'quantity',
            label: 'Masuk',
            render: (row) =>
                row.direction === 'in' ? (
                    <span className="text-xs font-semibold text-emerald-600">
                        +{num(row.quantity, 2)} {row.unit}
                    </span>
                ) : (
                    '-'
                ),
        },
        {
            key: 'out',
            label: 'Keluar',
            render: (row) =>
                row.direction === 'out' ? (
                    <span className="text-xs font-semibold text-sky-600">
                        -{num(row.quantity, 2)} {row.unit}
                    </span>
                ) : (
                    '-'
                ),
        },
        {
            key: 'balance_after',
            label: 'Saldo',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {num(row.balance_after ?? 0, 2)} {row.unit}
                </span>
            ),
        },
        {
            key: 'notes',
            label: 'Keterangan',
            render: (row) => (
                <span className="text-[11px] text-muted-foreground">
                    {row.transaction?.notes || '-'}
                </span>
            ),
        },
    ];

    return (
        <>
            <Head title={`Kartu Stok - ${pesticide.trade_name}`} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Kartu Stok"
                    title={pesticide.trade_name}
                    description={`${pesticide.code} • ${pesticide.active_ingredient} • ${pesticide.category?.name ?? '-'}`}
                    backHref="/stok"
                    backLabel="Kembali ke persediaan"
                    actions={
                        <Button asChild variant="outline" size="sm">
                            <Link href={`/pestisida/${pesticide.id}`}>
                                <Leaf className="size-4" /> Detail Produk
                            </Link>
                        </Button>
                    }
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard
                        label="Stok Tersedia"
                        value={`${num(stats.available, 2)} ${pesticide.unit}`}
                        hint="Batch belum kedaluwarsa"
                        icon={Boxes}
                    />
                    <StatCard
                        label="Batch Aktif"
                        value={String(stats.active_batches)}
                        icon={CalendarClock}
                        tone="sky"
                    />
                    <StatCard
                        label="Total Masuk"
                        value={num(stats.total_in, 2)}
                        hint="Sepanjang waktu"
                        icon={TrendingUp}
                        tone="emerald"
                    />
                    <StatCard
                        label="Total Keluar"
                        value={num(stats.total_out, 2)}
                        hint="Sepanjang waktu"
                        icon={TrendingDown}
                        tone="amber"
                    />
                </div>

                <SectionCard
                    title="Ringkasan Batch"
                    subtitle={`${stats.expiring_soon} batch kedaluwarsa dalam 90 hari • ${stats.expired_batches} batch sudah kedaluwarsa`}
                    icon={<CalendarClock className="size-4" />}
                    bodyClassName="p-0"
                >
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-160 text-sm">
                            <thead className="bg-muted/50 text-left text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th className="px-4 py-3">{t('common.batch')}</th>
                                    <th className="px-4 py-3">{t('common.location')}</th>
                                    <th className="px-4 py-3">{t('common.production')}</th>
                                    <th className="px-4 py-3">{t('common.expiry')}</th>
                                    <th className="px-4 py-3">{t('common.remaining')}</th>
                                    <th className="px-4 py-3">{t('common.price')}</th>
                                    <th className="px-4 py-3">{t('common.status')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {batches.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="px-4 py-10 text-center text-xs text-muted-foreground"
                                        >
                                            Belum ada batch stok.
                                        </td>
                                    </tr>
                                )}
                                {batches.map((batch) => (
                                    <tr
                                        key={batch.id}
                                        className="border-t border-border/60"
                                    >
                                        <td className="px-4 py-3 font-mono text-[11px] font-semibold">
                                            {batch.batch_number}
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {batch.storage_location || '-'}
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {date(batch.production_date)}
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {date(batch.expiry_date)}
                                        </td>
                                        <td className="px-4 py-3 text-xs font-semibold">
                                            {num(batch.quantity, 2)}{' '}
                                            {batch.unit}
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {batch.price
                                                ? `Rp ${num(batch.price, 0)}`
                                                : '-'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge
                                                {...batchStatus(
                                                    batch,
                                                    pesticide.min_stock,
                                                    pesticide.stock_sum,
                                                )}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </SectionCard>

                <SectionCard
                    title="Filter Riwayat Mutasi"
                    subtitle="Saring transaksi berdasarkan tanggal. Ringkasan total masuk dan keluar tetap mencakup seluruh riwayat."
                    bodyClassName="p-4"
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-3 sm:grid-cols-[1fr_1fr_auto_auto] sm:items-end"
                    >
                        <Field label="Dari tanggal">
                            <DatePicker
                                
                                className={inputClass}
                                value={dateFilters.from ?? ''}
                                max={dateFilters.to || undefined}
                                onChange={(event) =>
                                    setDateFilters({
                                        ...dateFilters,
                                        from: event.target.value,
                                    })
                                }
                            />
                        </Field>
                        <Field label="Sampai tanggal">
                            <DatePicker
                                
                                className={inputClass}
                                value={dateFilters.to ?? ''}
                                min={dateFilters.from || undefined}
                                onChange={(event) =>
                                    setDateFilters({
                                        ...dateFilters,
                                        to: event.target.value,
                                    })
                                }
                            />
                        </Field>
                        <Button type="submit" size="sm">{t('common.filter')}</Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                router.get(
                                    `/stok/${pesticide.id}/kartu`,
                                    {},
                                    {
                                        preserveState: true,
                                        replace: true,
                                    },
                                )
                            }
                        >{t('common.reset')}</Button>
                    </form>
                </SectionCard>

                <SectionCard
                    title="Riwayat Mutasi"
                    subtitle="Seluruh transaksi masuk dan keluar untuk produk ini"
                    icon={<History className="size-4" />}
                    bodyClassName="p-0"
                >
                    <DataTable
                        columns={columns}
                        rows={movements.data}
                        rowKey={(row) => row.id}
                        empty="Belum ada mutasi stok."
                    />
                    <Pagination paginator={movements} />
                </SectionCard>

                <div className="flex justify-end">
                    <Button asChild variant="outline" size="sm">
                        <a
                            href={`/laporan?type=incoming&search=${encodeURIComponent(pesticide.trade_name)}`}
                        >
                            <Download className="size-4" /> Buka Laporan Barang
                            Masuk
                        </a>
                    </Button>
                </div>
                <p className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                    <ArrowLeft className="size-3" /> Stok tidak pernah berkurang
                    saat persetujuan. Pengurangan hanya terjadi ketika
                    pengeluaran diproses.
                </p>
            </div>
        </>
    );
}

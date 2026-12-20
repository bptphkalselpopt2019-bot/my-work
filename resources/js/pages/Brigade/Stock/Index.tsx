import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    Boxes,
    CalendarClock,
    History,
    PackageX,
    Save,
    Warehouse,
} from 'lucide-react';
import { useState } from 'react';
import {
    Button,
    DataTable,
    Field,
    NativeSelect,
    PageHeader,
    Pagination,
    SearchFilter,
    SectionCard,
    StatCard,
    StatusIndicator,
    inputClass,
    type Column,
    type Paginator,
} from '@/components/shared';
import { batchStatus, date, daysUntilDate, num } from '@/lib/format';
import type { Batch, Category } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    batches: Paginator<Batch>;
    categories: Pick<Category, 'id' | 'name'>[];
    filters: {
        search?: string;
        category_id?: string;
        expiry?: string;
        status?: string;
        batch?: string;
    };
    stats: {
        total: number;
        expired: number;
        batches: number;
        low: number;
        empty: number;
    };
};

export default function StockIndex({
    batches,
    categories,
    filters,
    stats,
}: Props) {
    const { t } = useI18n();
    const [state, setState] = useState({
        search: filters.search ?? '',
        category_id: filters.category_id ?? '',
        expiry: filters.expiry ?? '',
        status: filters.status ?? '',
        batch: filters.batch ?? '',
    });
    const [locationEdits, setLocationEdits] = useState<Record<number, string>>(
        {},
    );

    const apply = () =>
        router.get('/stok', state, { preserveState: true, replace: true });
    const reset = () => {
        const cleared = {
            search: '',
            category_id: '',
            expiry: '',
            status: '',
            batch: '',
        };
        setState(cleared);
        router.get('/stok', {}, { preserveState: true, replace: true });
    };

    const columns: Column<Batch>[] = [
        {
            key: 'product',
            label: 'Produk',
            render: (row) => (
                <div>
                    <Link
                        href={`/stok/${row.pesticide_id}/kartu`}
                        className="text-sm font-semibold hover:text-emerald-700"
                    >
                        {row.pesticide?.trade_name ?? '-'}
                    </Link>
                    <p className="text-[11px] text-muted-foreground">
                        {row.pesticide?.code} • {row.pesticide?.category?.name}
                    </p>
                </div>
            ),
        },
        {
            key: 'batch_number',
            label: 'Batch',
            render: (row) => (
                <span className="rounded bg-muted px-2 py-1 font-mono text-[11px] font-semibold">
                    {row.batch_number}
                </span>
            ),
        },
        {
            key: 'storage_location',
            label: 'Lokasi',
            render: (row) => {
                const location =
                    locationEdits[row.id] ?? row.storage_location ?? '';

                return (
                    <div className="flex min-w-48 items-center gap-1">
                        <input
                            className={`${inputClass} h-8 text-xs`}
                            value={location}
                            onChange={(event) =>
                                setLocationEdits({
                                    ...locationEdits,
                                    [row.id]: event.target.value,
                                })
                            }
                            placeholder="Gudang / rak"
                            aria-label={`Lokasi penyimpanan batch ${row.batch_number}`}
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            className="size-8 shrink-0"
                            disabled={location === (row.storage_location ?? '')}
                            title="Simpan lokasi"
                            onClick={() =>
                                router.patch(
                                    `/stok/batch/${row.id}/lokasi`,
                                    { storage_location: location },
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <Save className="size-3.5" />
                        </Button>
                    </div>
                );
            },
        },
        {
            key: 'quantity',
            label: 'Sisa Stok',
            render: (row) => (
                <div>
                    <p className="text-xs font-bold">
                        {num(row.quantity, 2)} {row.unit}
                    </p>
                    {Number(row.reserved_quantity ?? 0) > 0 && (
                        <p className="text-[10px] text-muted-foreground">
                            Cadangan: {num(row.reserved_quantity, 2)}
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'expiry_date',
            label: 'Kedaluwarsa',
            render: (row) => {
                const days = daysUntilDate(row.expiry_date);

                return (
                    <div>
                        <p className="text-xs font-medium">
                            {date(row.expiry_date)}
                        </p>
                        <p
                            className={
                                days < 0
                                    ? 'text-[10px] font-semibold text-rose-600'
                                    : days <= 90
                                      ? 'text-[10px] font-semibold text-amber-600'
                                      : 'text-[10px] text-muted-foreground'
                            }
                        >
                            {days < 0
                                ? `Lewat ${Math.abs(days)} hari`
                                : days <= 90
                                  ? `${days} hari lagi`
                                  : 'Masa simpan aman'}
                        </p>
                    </div>
                );
            },
        },
        {
            key: 'price',
            label: 'Harga Satuan',
            render: (row) => (row.price ? `Rp ${num(row.price, 0)}` : '-'),
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => (
                <StatusIndicator
                    {...batchStatus(
                        row,
                        row.pesticide?.min_stock ?? 0,
                        row.pesticide?.stock_sum,
                    )}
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
                    variant="outline"
                    size="sm"
                    className="h-7 gap-1 text-[11px]"
                >
                    <Link href={`/stok/${row.pesticide_id}/kartu`}>
                        <History className="size-3" /> Kartu
                    </Link>
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title="Stok & Batch" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Persediaan"
                    title="Stok & Batch Pestisida"
                    description="Pantau sisa stok per batch, masa kedaluwarsa, dan status ketersediaan dengan metode FEFO."
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-5">
                    <StatCard
                        label="Total Stok Aktif"
                        value={num(stats.total, 2)}
                        icon={Boxes}
                    />
                    <StatCard
                        label="Jumlah Batch"
                        value={String(stats.batches)}
                        icon={Warehouse}
                        tone="sky"
                    />
                    <StatCard
                        label="Stok Menipis"
                        value={String(stats.low)}
                        icon={AlertTriangle}
                        tone="amber"
                    />
                    <StatCard
                        label="Stok Habis"
                        value={String(stats.empty)}
                        icon={PackageX}
                        tone="rose"
                    />
                    <StatCard
                        label="Stok Kedaluwarsa"
                        value={`${num(stats.expired, 2)} unit`}
                        icon={CalendarClock}
                        tone="slate"
                    />
                </div>

                <SectionCard bodyClassName="p-0">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            apply();
                        }}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-2 xl:grid-cols-7"
                    >
                        <Field
                            label="Pencarian Produk"
                            className="xl:col-span-2"
                        >
                            <SearchFilter
                                className="sm:max-w-none"
                                placeholder="Nama, bahan aktif, kode..."
                                aria-label="Cari produk"
                                value={state.search}
                                onChange={(search) =>
                                    setState({ ...state, search })
                                }
                            />
                        </Field>
                        <Field label="Golongan">
                            <NativeSelect
                                value={state.category_id}
                                onChange={(event) =>
                                    setState({
                                        ...state,
                                        category_id: event.target.value,
                                    })
                                }
                            >
                                <option value="">{t('common.all')}</option>
                                {categories.map((category) => (
                                    <option
                                        key={category.id}
                                        value={category.id}
                                    >
                                        {category.name}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field label="Nomor Batch">
                            <input
                                className={inputClass}
                                value={state.batch}
                                onChange={(event) =>
                                    setState({
                                        ...state,
                                        batch: event.target.value,
                                    })
                                }
                                placeholder="BATCH-001"
                            />
                        </Field>
                        <Field label={t('common.expiry')}>
                            <NativeSelect
                                value={state.expiry}
                                onChange={(event) =>
                                    setState({
                                        ...state,
                                        expiry: event.target.value,
                                    })
                                }
                            >
                                <option value="">{t('common.all')}</option>
                                <option value="90">≤ 90 hari</option>
                                <option value="180">≤ 180 hari</option>
                                <option value="kedaluwarsa">
                                    Sudah kedaluwarsa
                                </option>
                            </NativeSelect>
                        </Field>
                        <Field label="Status Stok">
                            <NativeSelect
                                value={state.status}
                                onChange={(event) =>
                                    setState({
                                        ...state,
                                        status: event.target.value,
                                    })
                                }
                            >
                                <option value="">{t('common.all')}</option>
                                <option value="menipis">{t('common.lowStock')}</option>
                                <option value="habis">{t('common.outOfStock')}</option>
                            </NativeSelect>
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
                        rows={batches.data}
                        rowKey={(row) => row.id}
                        empty="Tidak ada batch sesuai filter."
                    />
                    <Pagination paginator={batches} />
                </SectionCard>
            </div>
        </>
    );
}

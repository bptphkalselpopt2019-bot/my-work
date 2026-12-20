import { Head, Link, router } from '@inertiajs/react';
import {
    CheckCircle2,
    FileText,
    PackageOpen,
    Plus,
    Truck,
    Wallet,
} from 'lucide-react';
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
import { currency, date } from '@/lib/format';
import type { Procurement } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    procurements: Paginator<Procurement>;
    filters: { search?: string; status?: string; from?: string; to?: string };
    stats: {
        total: number;
        received: number;
        partially_received: number;
        pending: number;
        proposed: number;
        in_process: number;
        draft: number;
        value: number;
    };
    canManage: boolean;
};

export default function ProcurementsIndex({
    procurements,
    filters,
    stats,
    canManage,
}: Props) {
    const { t } = useI18n();
    const [state, setState] = useState({
        search: filters.search ?? '',
        status: filters.status ?? '',
        from: filters.from ?? '',
        to: filters.to ?? '',
    });

    const apply = () =>
        router.get('/pengadaan', state, { preserveState: true, replace: true });

    const reset = () => {
        const cleared = { search: '', status: '', from: '', to: '' };
        setState(cleared);
        router.get('/pengadaan', {}, { preserveState: true, replace: true });
    };

    const columns: Column<Procurement>[] = [
        {
            key: 'number',
            label: 'Nomor',
            render: (row) => (
                <Link
                    href={`/pengadaan/${row.id}`}
                    className="font-mono text-[11px] font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                >
                    {row.number}
                </Link>
            ),
        },
        { key: 'date', label: 'Tanggal', render: (row) => date(row.date) },
        {
            key: 'supplier',
            label: 'Penyedia / Asal',
            render: (row) => (
                <div>
                    <p className="text-xs font-medium">
                        {row.supplier ||
                            (row.receipt_origin === 'other'
                                ? 'Sumber lainnya'
                                : 'Pengadaan')}
                    </p>
                    <p className="text-[11px] text-muted-foreground">
                        {row.source ||
                            row.document_number ||
                            'Tanpa keterangan sumber'}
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
            key: 'budget_amount',
            label: 'Pagu',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {currency(row.budget_amount ?? row.total_value)}
                </span>
            ),
        },
        {
            key: 'creator',
            label: 'Petugas',
            render: (row) => (
                <span className="text-[11px] text-muted-foreground">
                    {row.creator?.name ?? '-'}
                </span>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => (
                <StatusIndicator
                    value={row.status}
                    label={row.status_label ?? row.status}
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
                    className="h-7 text-[11px]"
                >
                    <Link href={`/pengadaan/${row.id}`}>{t('common.detail')}</Link>
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title="Pengadaan Barang Brigade" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Persediaan"
                    title="Pengadaan Barang Brigade"
                    description="Kelola rencana kebutuhan, usulan, proses pengadaan, dan penerimaan barang. Stok hanya bertambah setelah penerimaan diverifikasi."
                    actions={
                        canManage ? (
                            <Button asChild size="sm">
                                <Link href="/pengadaan/tambah">
                                    <Plus className="size-4" /> Buat Usulan
                                </Link>
                            </Button>
                        ) : undefined
                    }
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-6">
                    <StatCard
                        label="Total Rencana"
                        value={String(stats.total)}
                        icon={PackageOpen}
                    />
                    <StatCard
                        label="Selesai Diterima"
                        value={String(stats.received)}
                        icon={CheckCircle2}
                        tone="emerald"
                    />
                    <StatCard
                        label="Diterima Sebagian"
                        value={String(stats.partially_received)}
                        icon={Truck}
                        tone="amber"
                    />
                    <StatCard
                        label="Menunggu Verifikasi"
                        value={String(stats.pending)}
                        icon={Truck}
                        tone="sky"
                    />
                    <StatCard
                        label="Usulan / Proses"
                        value={String(stats.proposed + stats.in_process)}
                        icon={FileText}
                        tone="sky"
                    />
                    <StatCard
                        label="Total Pagu"
                        value={currency(stats.value)}
                        icon={Wallet}
                        tone="sky"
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
                                placeholder="Nomor, penyedia, kebutuhan, dokumen..."
                                aria-label="Cari pengadaan"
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
                                <option value="draft">{t('common.draft')}</option>
                                <option value="proposed">
                                    Usulan Diajukan
                                </option>
                                <option value="approved">{t('common.approved')}</option>
                                <option value="ordered">{t('common.inProcurement')}</option>
                                <option value="pending_verification">
                                    Menunggu Verifikasi
                                </option>
                                <option value="partially_received">
                                    Diterima Sebagian
                                </option>
                                <option value="received">
                                    Selesai Diterima
                                </option>
                                <option value="cancelled">{t('common.cancelled')}</option>
                            </NativeSelect>
                        </Field>
                        <Field label="Dari Tanggal">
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
                        <Field label="Sampai Tanggal">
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
                        rows={procurements.data}
                        rowKey={(row) => row.id}
                        empty="Belum ada rencana atau usulan pengadaan."
                    />
                    <Pagination paginator={procurements} />
                </SectionCard>

                <p className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                    <Truck className="size-3" /> Rencana, usulan, persetujuan,
                    dan proses pengadaan tidak mengubah stok. Stok hanya
                    bertambah setelah penerimaan barang diverifikasi.
                </p>
            </div>
        </>
    );
}

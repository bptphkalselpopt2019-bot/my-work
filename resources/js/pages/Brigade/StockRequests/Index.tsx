import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Boxes,
    CheckCircle2,
    ClipboardList,
    Clock,
    Lightbulb,
    Pencil,
    Plus,
    Search,
    Send,
    Sparkles,
    Trash2,
    TrendingUp,
    X,
} from 'lucide-react';
import { useState } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { EmptyState } from '@/components/sim/empty-state';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
    SummaryRow,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { useConfirm, DatePicker } from '@/components/shared';
import { date, num, today } from '@/lib/format';
import type { StockRequest } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Recommendation = {
    pesticide_id: number;
    trade_name: string;
    category?: string | null;
    unit: string;
    stock: number;
    min_stock: number;
    monthly_usage: number;
    unmet: number;
    suggested: number;
    priority: string;
};

type Props = {
    requests: Paginator<StockRequest>;
    filters: { search?: string; status?: string; priority?: string };
    statuses: Record<string, string>;
    pesticides: { id: number; trade_name: string; unit: string }[];
    recommendations: Recommendation[];
    stats: { total: number; draft: number; process: number; done: number };
};

type FormData = {
    date: string;
    pesticide_id: string;
    previous_usage: string;
    unmet_requests: string;
    needed_quantity: string;
    proposed_quantity: string;
    reason: string;
    priority: string;
    notes: string;
    status: string;
};

const empty: FormData = {
    date: today(),
    pesticide_id: '',
    previous_usage: '0',
    unmet_requests: '0',
    needed_quantity: '0',
    proposed_quantity: '0',
    reason: '',
    priority: 'sedang',
    notes: '',
    status: 'draft',
};

export default function StockRequestsIndex({
    requests,
    filters,
    statuses,
    pesticides,
    recommendations,
    stats,
}: Props) {
    const { t } = useI18n();
    const [state, setState] = useState({
        search: filters.search ?? '',
        status: filters.status ?? '',
        priority: filters.priority ?? '',
    });
    const [editing, setEditing] = useState<StockRequest | null>(null);
    const [open, setOpen] = useState(false);
    const { confirm, dialog } = useConfirm();

    const { data, setData, post, put, processing, errors, reset } = useForm<FormData>({
        ...empty,
    });

    const apply = () =>
        router.get('/permohonan-stok', state, { preserveState: true, replace: true });

    const resetFilter = () => {
        const cleared = { search: '', status: '', priority: '' };
        setState(cleared);
        router.get('/permohonan-stok', {}, { preserveState: true, replace: true });
    };

    const startCreate = (recommendation?: Recommendation) => {
        setEditing(null);
        setOpen(true);

        if (recommendation) {
            setData({
                ...empty,
                date: today(),
                pesticide_id: String(recommendation.pesticide_id),
                previous_usage: String(recommendation.monthly_usage),
                unmet_requests: String(recommendation.unmet),
                needed_quantity: String(recommendation.suggested),
                proposed_quantity: String(recommendation.suggested),
                priority: recommendation.priority,
                reason: `Rekomendasi sistem berdasarkan pemakaian tiga bulan terakhir dan kebutuhan yang belum terpenuhi.`,
            });
            return;
        }

        reset();
        setOpen(true);
    };

    const startEdit = (row: StockRequest) => {
        setEditing(row);
        setOpen(true);
        setData({
            date: row.date?.slice(0, 10) ?? today(),
            pesticide_id: String(row.pesticide_id),
            previous_usage: String(row.previous_usage ?? 0),
            unmet_requests: String(row.unmet_requests ?? 0),
            needed_quantity: String(row.needed_quantity),
            proposed_quantity: String(row.proposed_quantity),
            reason: row.reason ?? '',
            priority: row.priority,
            notes: row.notes ?? '',
            status: row.status,
        });
    };

    const cancelForm = () => {
        setEditing(null);
        reset();
        setOpen(false);
    };

    const submit = (status: 'draft' | 'diajukan') => {
        setData('status', status);

        if (editing) {
            put(`/permohonan-stok/${editing.id}`, {
                preserveScroll: true,
                onSuccess: cancelForm,
            });
        } else {
            post('/permohonan-stok', {
                preserveScroll: true,
                onSuccess: cancelForm,
            });
        }
    };

    const remove = async (row: StockRequest) => {
        const approved = await confirm({
            message: `Hapus permohonan stok ${row.number}? Hanya draft yang dapat dihapus.`,
            title: 'Hapus Permohonan Stok',
            variant: 'destructive',
        });

        if (approved) {
            router.delete(`/permohonan-stok/${row.id}`, { preserveScroll: true });
        }
    };

    const columns: Column<StockRequest>[] = [
        {
            key: 'number',
            label: 'Nomor',
            render: (row) => (
                <Link
                    href={`/permohonan-stok/${row.id}`}
                    className="font-mono text-[11px] font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                >
                    {row.number}
                </Link>
            ),
        },
        { key: 'date', label: 'Tanggal', render: (row) => date(row.date) },
        {
            key: 'product',
            label: 'Pestisida',
            render: (row) => (
                <div>
                    <p className="text-xs font-semibold">{row.pesticide?.trade_name ?? '-'}</p>
                    <p className="text-[11px] text-muted-foreground">
                        {row.pesticide?.category?.name ?? '-'}
                    </p>
                </div>
            ),
        },
        {
            key: 'stock',
            label: 'Stok / Usulan',
            render: (row) => (
                <div className="text-[11px]">
                    <p>
                        Stok:{' '}
                        <span className="font-semibold">
                            {num(row.available_stock, 2)} {row.pesticide?.unit}
                        </span>
                    </p>
                    <p className="text-muted-foreground">
                        Usulan: {num(row.proposed_quantity, 2)} {row.pesticide?.unit}
                    </p>
                </div>
            ),
        },
        {
            key: 'priority',
            label: 'Prioritas',
            render: (row) => <StatusBadge value={row.priority} />,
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
                <div className="flex justify-end gap-1">
                    {['draft', 'ditolak'].includes(row.status) && (
                        <Button
                            variant="ghost"
                            size="icon"
                            className="size-8"
                            onClick={() => startEdit(row)}
                            title={t('common.edit')}
                        >
                            <Pencil className="size-3.5" />
                        </Button>
                    )}
                    {row.status === 'draft' && (
                        <Button
                            variant="ghost"
                            size="icon"
                            className="size-8 text-rose-600"
                            onClick={() => remove(row)}
                            title={t('common.delete')}
                        >
                            <Trash2 className="size-3.5" />
                        </Button>
                    )}
                    <Button asChild variant="outline" size="sm" className="h-7 text-[11px]">
                        <Link href={`/permohonan-stok/${row.id}`}>{t('common.detail')}</Link>
                    </Button>
                </div>
            ),
        },
    ];

    const recommendationColumns: Column<Recommendation>[] = [
        {
            key: 'product',
            label: 'Pestisida',
            render: (row) => (
                <div>
                    <p className="text-xs font-semibold">{row.trade_name}</p>
                    <p className="text-[11px] text-muted-foreground">{row.category ?? '-'}</p>
                </div>
            ),
        },
        {
            key: 'stock',
            label: 'Stok / Minimum',
            render: (row) => (
                <span className="text-[11px]">
                    {num(row.stock, 2)} / {num(row.min_stock, 2)} {row.unit}
                </span>
            ),
        },
        {
            key: 'usage',
            label: 'Pemakaian / Bulan',
            render: (row) => (
                <span className="text-[11px]">
                    {num(row.monthly_usage, 2)} {row.unit}
                </span>
            ),
        },
        {
            key: 'suggested',
            label: 'Usulan Pengadaan',
            render: (row) => (
                <span className="text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                    {num(row.suggested, 2)} {row.unit}
                </span>
            ),
        },
        {
            key: 'priority',
            label: 'Prioritas',
            render: (row) => <StatusBadge value={row.priority} />,
        },
        {
            key: 'actions',
            label: '',
            className: 'text-right',
            render: (row) => (
                <Button
                    variant="outline"
                    size="sm"
                    className="h-7 gap-1 text-[11px]"
                    onClick={() => startCreate(row)}
                    disabled={row.suggested <= 0}
                >
                    <Sparkles className="size-3" /> Gunakan
                </Button>
            ),
        },
    ];

    const errorBag = errors as Record<string, string>;

    return (
        <>
            <Head title="Permohonan Stok Pestisida" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Persediaan"
                    title="Permohonan Stok Pestisida"
                    description="Usulan pengadaan berdasarkan stok tersedia, pemakaian tiga bulan terakhir, kebutuhan yang belum terpenuhi, dan stok minimum."
                    actions={
                        <Button size="sm" onClick={() => startCreate()}>
                            <Plus className="size-4" /> Buat Usulan
                        </Button>
                    }
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard label="Total Usulan" value={String(stats.total)} icon={ClipboardList} />
                    <StatCard label={t('common.draft')} value={String(stats.draft)} icon={Boxes} tone="slate" />
                    <StatCard label={t('common.inProcess')} value={String(stats.process)} icon={Clock} tone="amber" />
                    <StatCard label={t('common.fulfilled')} value={String(stats.done)} icon={CheckCircle2} tone="emerald" />
                </div>

                {open && (
                    <SectionCard
                        title={editing ? 'Ubah Permohonan Stok' : 'Buat Permohonan Stok'}
                        subtitle="Hitung kebutuhan berdasarkan data pemakaian dan stok aktual"
                        icon={<TrendingUp className="size-4" />}
                        actions={
                            <Button variant="ghost" size="icon" className="size-7" onClick={cancelForm}>
                                <X className="size-4" />
                            </Button>
                        }
                    >
                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                submit('draft');
                            }}
                            className="grid gap-4 md:grid-cols-2 xl:grid-cols-3"
                        >
                            <Field label={t('common.date')} required error={errorBag.date}>
                                <DatePicker
                                    
                                    className={inputClass}
                                    value={data.date}
                                    onChange={(event) => setData('date', event.target.value)}
                                />
                            </Field>
                            <Field label={t('common.pesticide')} required error={errorBag.pesticide_id}>
                                <NativeSelect
                                    value={data.pesticide_id}
                                    onChange={(event) =>
                                        setData('pesticide_id', event.target.value)
                                    }
                                >
                                    <option value="">{t('common.selectProduct')}</option>
                                    {pesticides.map((pesticide) => (
                                        <option key={pesticide.id} value={pesticide.id}>
                                            {pesticide.trade_name} ({pesticide.unit})
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field label="Prioritas" required error={errorBag.priority}>
                                <NativeSelect
                                    value={data.priority}
                                    onChange={(event) => setData('priority', event.target.value)}
                                >
                                    <option value="rendah">{t('common.low')}</option>
                                    <option value="sedang">{t('common.medium')}</option>
                                    <option value="tinggi">{t('common.high')}</option>
                                </NativeSelect>
                            </Field>
                            <Field label="Pemakaian Rata-rata / Bulan" error={errorBag.previous_usage}>
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    className={inputClass}
                                    value={data.previous_usage}
                                    onChange={(event) =>
                                        setData('previous_usage', event.target.value)
                                    }
                                />
                            </Field>
                            <Field label="Kebutuhan Belum Terpenuhi" error={errorBag.unmet_requests}>
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    className={inputClass}
                                    value={data.unmet_requests}
                                    onChange={(event) =>
                                        setData('unmet_requests', event.target.value)
                                    }
                                />
                            </Field>
                            <Field label="Jumlah Dibutuhkan" required error={errorBag.needed_quantity}>
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    className={inputClass}
                                    value={data.needed_quantity}
                                    onChange={(event) =>
                                        setData('needed_quantity', event.target.value)
                                    }
                                />
                            </Field>
                            <Field label="Jumlah Diusulkan" required error={errorBag.proposed_quantity}>
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    className={inputClass}
                                    value={data.proposed_quantity}
                                    onChange={(event) =>
                                        setData('proposed_quantity', event.target.value)
                                    }
                                />
                            </Field>
                            <Field label="Alasan" error={errorBag.reason} className="md:col-span-2">
                                <NativeTextarea
                                    rows={2}
                                    value={data.reason}
                                    onChange={(event) => setData('reason', event.target.value)}
                                    placeholder="Dasar perhitungan usulan pengadaan"
                                />
                            </Field>
                            <Field label="Catatan" error={errorBag.notes} className="xl:col-span-3">
                                <NativeTextarea
                                    rows={2}
                                    value={data.notes}
                                    onChange={(event) => setData('notes', event.target.value)}
                                />
                            </Field>
                            <div className="flex gap-2 md:col-span-2 xl:col-span-3">
                                <Button
                                    type="submit"
                                    variant="outline"
                                    size="sm"
                                    disabled={processing}
                                >
                                    <Pencil className="size-4" /> Simpan Draft
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    disabled={processing}
                                    onClick={() => submit('diajukan')}
                                >
                                    <Send className="size-4" /> Ajukan
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={cancelForm}
                                >{t('common.cancel')}</Button>
                            </div>
                        </form>
                    </SectionCard>
                )}

                <SectionCard
                    title="Rekomendasi Kebutuhan"
                    subtitle="Perhitungan otomatis berdasarkan data stok dan pemakaian"
                    icon={<Lightbulb className="size-4" />}
                    bodyClassName="p-0"
                >
                    <DataTable
                        columns={recommendationColumns}
                        rows={recommendations}
                        rowKey={(row) => row.pesticide_id}
                        empty="Belum ada rekomendasi. Tambahkan data pengadaan dan pengeluaran terlebih dahulu."
                    />
                </SectionCard>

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
                                    placeholder="Nomor atau nama produk..."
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
                        <Field label="Prioritas">
                            <NativeSelect
                                value={state.priority}
                                onChange={(event) =>
                                    setState({ ...state, priority: event.target.value })
                                }
                            >
                                <option value="">{t('common.allPriorities')}</option>
                                <option value="tinggi">{t('common.high')}</option>
                                <option value="sedang">{t('common.medium')}</option>
                                <option value="rendah">{t('common.low')}</option>
                            </NativeSelect>
                        </Field>
                        <div className="flex items-end gap-2">
                            <Button type="submit" size="sm" className="flex-1">{t('common.filter')}</Button>
                            <Button type="button" variant="outline" size="sm" onClick={resetFilter}>{t('common.reset')}</Button>
                        </div>
                    </form>

                    {requests.data.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                icon={Boxes}
                                title="Belum ada permohonan stok"
                                description="Buat usulan pengadaan baru berdasarkan rekomendasi kebutuhan di atas."
                                action={
                                    <Button size="sm" onClick={() => startCreate()}>
                                        Buat Usulan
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
            </div>
            {dialog}
        </>
    );
}

import { Head, Link, router } from '@inertiajs/react';
import {
    CheckCircle2,
    FileSignature,
    History,
    PackageCheck,
    Search,
    Upload,
} from 'lucide-react';
import { useState } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { EmptyState } from '@/components/sim/empty-state';
import { Field, inputClass, NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { date, num } from '@/lib/format';
import type { BastDocument } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    documents: Paginator<BastDocument>;
    filters: { search?: string; status?: string };
    statuses: Record<string, string>;
};

export default function AssistanceIndex({ documents, filters, statuses }: Props) {
    const { t } = useI18n();
    const [state, setState] = useState({
        search: filters.search ?? '',
        status: filters.status ?? '',
    });

    const apply = () =>
        router.get('/riwayat-bantuan', state, { preserveState: true, replace: true });

    const reset = () => {
        const cleared = { search: '', status: '' };
        setState(cleared);
        router.get('/riwayat-bantuan', {}, { preserveState: true, replace: true });
    };

    const columns: Column<BastDocument>[] = [
        {
            key: 'number',
            label: 'Nomor BAST',
            render: (row) => (
                <Link
                    href={`/riwayat-bantuan/${row.id}`}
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
                    <p className="font-mono text-[11px] font-semibold">{row.request?.number}</p>
                    <p className="text-[11px] text-muted-foreground">
                        {row.request?.commodity?.name || '-'}
                    </p>
                </div>
            ),
        },
        {
            key: 'items',
            label: 'Item Bantuan',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {row.request?.details?.length ?? row.distribution?.details_count ?? 0}
                </span>
            ),
        },
        {
            key: 'quantity',
            label: 'Total',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {num(row.distribution?.total_quantity, 2)}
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
                    <Link href={`/riwayat-bantuan/${row.id}`}>{t('common.view')}</Link>
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title="Riwayat Bantuan Pestisida" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Layanan Petugas"
                    title="Riwayat Bantuan Pestisida"
                    description="Daftar bantuan pestisida yang pernah Anda terima beserta dokumen BAST, status verifikasi, dan riwayatnya."
                />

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
                                    placeholder="Nomor BAST atau permohonan..."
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

                    {documents.data.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                icon={History}
                                title="Belum ada riwayat bantuan"
                                description="Riwayat akan muncul setelah permohonan Anda disetujui, dikeluarkan, dan BAST diterbitkan."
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
                                rows={documents.data}
                                rowKey={(row) => row.id}
                            />
                            <Pagination paginator={documents} />
                        </>
                    )}
                </SectionCard>

                <div className="grid gap-3 sm:grid-cols-3">
                    <div className="flex items-start gap-2.5 rounded-xl border border-border bg-card p-4 text-xs">
                        <FileSignature className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                        <span className="text-muted-foreground">
                            Cetak BAST, tanda tangani, lalu unggah kembar dokumen agar dapat
                            diverifikasi admin.
                        </span>
                    </div>
                    <div className="flex items-start gap-2.5 rounded-xl border border-border bg-card p-4 text-xs">
                        <Upload className="mt-0.5 size-4 shrink-0 text-sky-600" />
                        <span className="text-muted-foreground">
                            Format unggahan PDF, JPG, atau PNG dengan ukuran maksimal 10 MB.
                        </span>
                    </div>
                    <div className="flex items-start gap-2.5 rounded-xl border border-border bg-card p-4 text-xs">
                        <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                        <span className="text-muted-foreground">
                            Setelah terverifikasi, bantuan tercatat selesai dan menjadi bagian
                            laporan.
                        </span>
                    </div>
                </div>

                <p className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                    <PackageCheck className="size-3" /> Data bantuan hanya menampilkan permohonan
                    milik akun Anda.
                </p>
            </div>
        </>
    );
}

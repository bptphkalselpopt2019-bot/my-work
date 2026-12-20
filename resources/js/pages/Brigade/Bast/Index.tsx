import { Head, Link, router } from '@inertiajs/react';
import { Clock, FileCheck2, FileSignature, Search, Upload } from 'lucide-react';
import { useState } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { Field, inputClass, NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { date } from '@/lib/format';
import type { BastDocument } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    documents: Paginator<BastDocument>;
    filters: { search?: string; status?: string };
    statuses: Record<string, string>;
    stats: { total: number; pending_upload: number; pending_verify: number; verified: number };
};

export default function BastIndex({ documents, filters, statuses, stats }: Props) {
    const { t } = useI18n();
    const [state, setState] = useState({
        search: filters.search ?? '',
        status: filters.status ?? '',
    });

    const apply = () => router.get('/bast', state, { preserveState: true, replace: true });
    const reset = () => {
        const cleared = { search: '', status: '' };
        setState(cleared);
        router.get('/bast', {}, { preserveState: true, replace: true });
    };

    const columns: Column<BastDocument>[] = [
        {
            key: 'number',
            label: 'Nomor BAST',
            render: (row) => (
                <Link
                    href={`/bast/${row.id}`}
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
                    <p className="text-[11px] text-muted-foreground">{row.request?.user?.name}</p>
                </div>
            ),
        },
        {
            key: 'distribution',
            label: 'Pengeluaran',
            render: (row) => (
                <span className="font-mono text-[11px]">{row.distribution?.number ?? '-'}</span>
            ),
        },
        {
            key: 'upload',
            label: 'Dokumen',
            render: (row) =>
                row.latest_upload ? (
                    <span className="text-[11px] text-emerald-700 dark:text-emerald-400">{t('common.uploaded')}</span>
                ) : (
                    <span className="text-[11px] text-muted-foreground">{t('common.notYet')}</span>
                ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => <StatusBadge value={row.status} label={row.status_label ?? statuses[row.status]} />,
        },
        {
            key: 'actions',
            label: '',
            className: 'text-right',
            render: (row) => (
                <div className="flex justify-end gap-1">
                    <Button asChild variant="outline" size="sm" className="h-7 text-[11px]">
                        <a href={`/bast/${row.id}/cetak`} target="_blank" rel="noreferrer" title={t('common.print')}>
                            <FileSignature className="size-3" />
                        </a>
                    </Button>
                    <Button asChild variant="outline" size="sm" className="h-7 text-[11px]">
                        <Link href={`/bast/${row.id}`}>{t('common.manage')}</Link>
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Dokumen BAST" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Layanan"
                    title="Dokumen BAST"
                    description="Kelola Berita Acara Serah Terima: cetak, unggah dokumen bertanda tangan, verifikasi, dan perbaikan."
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard label="Total BAST" value={String(stats.total)} icon={FileSignature} />
                    <StatCard label="Menunggu Upload" value={String(stats.pending_upload)} icon={Upload} tone="amber" />
                    <StatCard label="Menunggu Verifikasi" value={String(stats.pending_verify)} icon={Clock} tone="sky" />
                    <StatCard label="Terverifikasi" value={String(stats.verified)} icon={FileCheck2} tone="emerald" />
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
                                    placeholder="Nomor BAST, permohonan, petugas..."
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
                                onChange={(event) => setState({ ...state, status: event.target.value })}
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

                    <DataTable columns={columns} rows={documents.data} rowKey={(row) => row.id} empty="Belum ada dokumen BAST." />
                    <Pagination paginator={documents} />
                </SectionCard>
            </div>
        </>
    );
}

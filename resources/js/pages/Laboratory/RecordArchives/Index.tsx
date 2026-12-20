import { Head, Link, router } from '@inertiajs/react';
import {
    Archive,
    CircleCheck,
    CircleX,
    ExternalLink,
    FileText,
    ReceiptText,
    Search,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { inputClass, NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';

import { useI18n } from '@/hooks/use-i18n';
type ArchiveRow = {
    id: number;
    request_number: string;
    customer_name: string;
    status: string;
    status_label: string;
    lhu_number: string | null;
    total_records: number;
    uploaded_records: number;
    missing_records: string[];
    has_lhu: boolean;
    lhu_version: number | null;
    has_receipt: boolean;
    receipt_version: number | null;
    is_complete: boolean;
    latest_upload_at: string | null;
    show_url: string;
};

type Props = {
    requests: Paginator<ArchiveRow>;
    filters: { search: string; status: string };
    stats: {
        total: number;
        complete: number;
        missing_worksheet: number;
        missing_lhu: number;
        missing_receipt: number;
    };
};

const toneByStatus: Record<string, string> = {
    menunggu_kaji_ulang: 'menunggu',
    kaji_ulang_selesai: 'menunggu',
    pengujian: 'menunggu',
    pengujian_selesai: 'menunggu',
    lhu_terbit: 'diterima',
    diserahkan: 'diterima',
    ditolak: 'ditolak',
};

export default function RecordArchiveIndex({
    requests,
    filters,
    stats,
}: Props) {
    const { t } = useI18n();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            '/iso-17025/arsip-pengujian',
            {
                search: search || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const columns: Column<ArchiveRow>[] = [
        {
            key: 'request',
            label: 'Permohonan',
            render: (row) => (
                <div className="min-w-52">
                    <Link
                        href={row.show_url}
                        className="font-semibold text-foreground hover:text-emerald-700"
                    >
                        {row.request_number}
                    </Link>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {row.customer_name} ·{' '}
                        {row.lhu_number || 'LHU belum terbit'}
                    </p>
                </div>
            ),
        },
        {
            key: 'status',
            label: 'Status Alur',
            render: (row) => (
                <StatusBadge
                    value={toneByStatus[row.status] ?? row.status}
                    label={row.status_label}
                />
            ),
        },
        {
            key: 'worksheet',
            label: 'Lembar Kerja',
            render: (row) => (
                <div className="text-xs">
                    <span
                        className={
                            row.total_records > 0 &&
                            row.uploaded_records === row.total_records
                                ? 'font-semibold text-emerald-700'
                                : 'font-semibold text-amber-700'
                        }
                    >
                        {row.uploaded_records} dari {row.total_records} rekaman
                    </span>
                    {row.missing_records.length > 0 && (
                        <p className="mt-0.5 text-muted-foreground">
                            Belum: {row.missing_records.join(', ')}
                        </p>
                    )}
                    {row.total_records === 0 && (
                        <p className="mt-0.5 text-muted-foreground">
                            Belum ada rekaman uji
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'lhu',
            label: 'LHU',
            render: (row) =>
                row.has_lhu ? (
                    <span className="inline-flex items-center gap-1 text-xs font-medium text-emerald-700">
                        <CircleCheck className="size-4" /> Terarsip v
                        {row.lhu_version}
                    </span>
                ) : (
                    <span className="inline-flex items-center gap-1 text-xs text-amber-700">
                        <CircleX className="size-4" /> Belum
                    </span>
                ),
        },
        {
            key: 'receipt',
            label: 'Tanda Terima',
            render: (row) =>
                row.has_receipt ? (
                    <span className="inline-flex items-center gap-1 text-xs font-medium text-emerald-700">
                        <CircleCheck className="size-4" /> Terarsip v
                        {row.receipt_version}
                    </span>
                ) : (
                    <span className="inline-flex items-center gap-1 text-xs text-amber-700">
                        <CircleX className="size-4" /> Belum
                    </span>
                ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <div className="flex justify-end gap-1">
                    <Button asChild size="sm" variant="outline" className="h-8">
                        <Link href={row.show_url}>
                            <ExternalLink className="size-4" />{t('common.detail')}</Link>
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Arsip Pengujian ISO/IEC 17025" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Manajemen Mutu"
                    title="Arsip Pengujian"
                    description="Rekapitulasi keberadaan arsip PDF per nomor permohonan: lembar kerja analis, LHU, dan tanda terima LHU."
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-5">
                    <StatCard
                        label="Permohonan"
                        value={String(stats.total)}
                        icon={Archive}
                        tone="emerald"
                    />
                    <StatCard
                        label="Arsip Lengkap"
                        value={String(stats.complete)}
                        icon={CircleCheck}
                        tone="emerald"
                    />
                    <StatCard
                        label="Lembar Kerja Kurang"
                        value={String(stats.missing_worksheet)}
                        icon={FileText}
                        tone="amber"
                    />
                    <StatCard
                        label="LHU Belum"
                        value={String(stats.missing_lhu)}
                        icon={FileText}
                        tone="amber"
                    />
                    <StatCard
                        label="Tanda Terima Belum"
                        value={String(stats.missing_receipt)}
                        icon={ReceiptText}
                        tone="rose"
                    />
                </div>

                <SectionCard
                    title="Rekap Arsip per Permohonan"
                    subtitle={`${requests.total} permohonan tercatat`}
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
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Cari nomor permohonan, pelanggan, atau LHU..."
                                aria-label="Cari arsip pengujian"
                                className={`${inputClass} pl-9`}
                            />
                        </div>
                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            aria-label="Filter kelengkapan arsip"
                        >
                            <option value="">Semua kelengkapan</option>
                            <option value="lengkap">Arsip lengkap</option>
                            <option value="belum_lengkap">Belum lengkap</option>
                        </NativeSelect>
                        <Button type="submit" variant="outline">
                            <Search className="size-4" />{t('common.filter')}</Button>
                    </form>

                    <DataTable
                        columns={columns}
                        rows={requests.data}
                        rowKey={(row) => row.id}
                        empty="Belum ada permohonan dengan rekaman atau arsip."
                    />
                    <Pagination paginator={requests} />
                </SectionCard>
            </div>
        </>
    );
}

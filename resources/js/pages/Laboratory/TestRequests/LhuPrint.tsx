import { Head, Link, router } from '@inertiajs/react';
import {
    Archive,
    ArrowLeft,
    ExternalLink,
    FileText,
    Printer,
    ReceiptText,
    Search,
    ShieldCheck,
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
import { date } from '@/lib/format';

import { useI18n } from '@/hooks/use-i18n';
type LhuPrintRow = {
    id: number;
    request_number: string;
    customer_name: string;
    sample_count: number;
    lhu_number: string;
    lhu_issued_on: string | null;
    lhu_prepared_by_name: string | null;
    status: string;
    status_label: string;
    handover_on: string | null;
    handover_recipient: string | null;
    handover_by_name: string | null;
    print_lhu_url: string;
    print_receipt_url: string;
    print_combined_url: string;
    request_url: string;
};

type Props = {
    requests: Paginator<LhuPrintRow>;
    filters: { search: string; status: string };
    statuses: Record<string, string>;
    stats: { issued: number; handed_over: number };
};

const toneByStatus: Record<string, string> = {
    lhu_terbit: 'menunggu',
    diserahkan: 'diterima',
};

export default function LhuPrintQueue({
    requests,
    filters,
    statuses,
    stats,
}: Props) {
    const { t } = useI18n();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            '/iso-17025/cetak-lhu',
            {
                search: search || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const columns: Column<LhuPrintRow>[] = [
        {
            key: 'lhu',
            label: 'Laporan Hasil Uji',
            render: (row) => (
                <div className="min-w-48">
                    <p className="font-semibold text-foreground">
                        {row.lhu_number || '—'}
                    </p>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {row.request_number} · {date(row.lhu_issued_on)}
                    </p>
                </div>
            ),
        },
        {
            key: 'customer',
            label: 'Pelanggan',
            render: (row) => (
                <div className="text-xs">
                    <span>{row.customer_name}</span>
                    <p className="text-muted-foreground">
                        {row.sample_count} sampel ·{' '}
                        {row.lhu_prepared_by_name || '—'}
                    </p>
                </div>
            ),
        },
        {
            key: 'handover',
            label: 'Penyerahan',
            render: (row) => (
                <div className="text-xs">
                    <span>{date(row.handover_on)}</span>
                    <p className="text-muted-foreground">
                        {row.handover_recipient || 'Belum diserahkan'}
                    </p>
                </div>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => (
                <StatusBadge
                    value={toneByStatus[row.status] ?? row.status}
                    label={row.status_label}
                />
            ),
        },
        {
            key: 'actions',
            label: 'Cetak',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <div className="flex flex-wrap justify-end gap-1">
                    <Button asChild size="sm" variant="outline" className="h-8">
                        <a
                            href={row.print_lhu_url}
                            target="_blank"
                            rel="noreferrer"
                            data-test="print-lhu"
                        >
                            <FileText className="size-4" /> LHU
                        </a>
                    </Button>
                    <Button asChild size="sm" variant="outline" className="h-8">
                        <a
                            href={row.print_receipt_url}
                            target="_blank"
                            rel="noreferrer"
                            data-test="print-receipt"
                        >
                            <ReceiptText className="size-4" /> Tanda Terima
                        </a>
                    </Button>
                    <Button asChild size="sm" className="h-8">
                        <a
                            href={row.print_combined_url}
                            target="_blank"
                            rel="noreferrer"
                            data-test="print-combined"
                        >
                            <Printer className="size-4" /> LHU + Tanda Terima
                        </a>
                    </Button>
                    <Button asChild size="sm" variant="ghost" className="h-8">
                        <Link href={row.request_url}>
                            <ExternalLink className="size-4" />{t('common.detail')}</Link>
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Cetak LHU dan Tanda Terima - SIM-BPT" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Manajemen Mutu"
                    title="Cetak LHU dan Tanda Terima"
                    description="Cetak Laporan Hasil Uji beserta tanda terimanya. Menu ini hanya tersedia untuk Koordinator Administrasi."
                    actions={
                        <div className="flex gap-2">
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/arsip-pengujian">
                                    <Archive className="size-4" /> Arsip
                                    Pengujian
                                </Link>
                            </Button>
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/permohonan-pengujian">
                                    <ArrowLeft className="size-4" />
                                    Permohonan Pengujian
                                </Link>
                            </Button>
                        </div>
                    }
                />

                <div className="grid grid-cols-2 gap-3">
                    <StatCard
                        label="LHU Terbit"
                        value={String(stats.issued)}
                        icon={FileText}
                        tone="amber"
                    />
                    <StatCard
                        label="Sudah Diserahkan"
                        value={String(stats.handed_over)}
                        icon={ShieldCheck}
                        tone="emerald"
                    />
                </div>

                <SectionCard
                    title="Antrean Cetak LHU"
                    subtitle={`${requests.total} laporan hasil uji tercatat`}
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
                                placeholder="Cari nomor LHU, permohonan, atau pelanggan..."
                                aria-label="Cari antrean cetak LHU"
                                className={`${inputClass} pl-9`}
                            />
                        </div>

                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            aria-label="Filter status LHU"
                        >
                            <option value="">{t('common.allStatus')}</option>
                            {Object.entries(statuses).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>

                        <Button type="submit" variant="outline">
                            <Search className="size-4" />{t('common.filter')}</Button>
                    </form>

                    <DataTable
                        columns={columns}
                        rows={requests.data}
                        rowKey={(row) => row.id}
                        empty="Belum ada LHU yang dapat dicetak."
                    />
                    <Pagination paginator={requests} />
                </SectionCard>
            </div>
        </>
    );
}

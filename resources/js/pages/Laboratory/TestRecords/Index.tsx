import { Head, Link, router } from '@inertiajs/react';
import { ClipboardCheck, Eye, Search, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { inputClass, NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { DatePicker } from '@/components/shared';
import { Button } from '@/components/ui/button';
import { date } from '@/lib/format';

import { useI18n } from '@/hooks/use-i18n';
type TestRecord = {
    id: number;
    sample_code: string;
    sample_name: string;
    request_number: string;
    customer_name: string;
    method_code: string;
    method_name: string;
    analyst_name: string | null;
    tested_on: string | null;
    status: string;
    status_label: string;
};
type Props = {
    records: Paginator<TestRecord>;
    filters: { search: string; status: string; from: string; to: string };
    statuses: Record<string, string>;
    canVerify: boolean;
    verificationUrl: string;
};

export default function TestRecordIndex({
    records,
    filters,
    statuses,
    canVerify,
    verificationUrl,
}: Props) {
    const { t } = useI18n();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [from, setFrom] = useState(filters.from);
    const [to, setTo] = useState(filters.to);

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/iso-17025/rekaman-pengujian',
            {
                search: search || undefined,
                status: status || undefined,
                from: from || undefined,
                to: to || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const columns: Column<TestRecord>[] = [
        {
            key: 'sample',
            label: 'Sampel / Permohonan',
            render: (record) => (
                <div className="min-w-44">
                    <p className="font-semibold">{record.sample_code}</p>
                    <p className="text-xs text-muted-foreground">
                        {record.sample_name} · {record.request_number}
                    </p>
                </div>
            ),
        },
        {
            key: 'method',
            label: 'Metode Pengujian',
            render: (record) => (
                <div className="max-w-56">
                    <p className="text-sm">{record.method_name}</p>
                    <p className="text-xs text-muted-foreground">
                        {record.method_code}
                    </p>
                </div>
            ),
        },
        {
            key: 'requester',
            label: 'Pemohon',
            render: (record) => (
                <span className="text-xs">{record.customer_name}</span>
            ),
        },
        {
            key: 'analyst',
            label: 'Analis / Tanggal',
            render: (record) => (
                <div className="text-xs">
                    <p>{record.analyst_name || 'Belum ditugaskan'}</p>
                    <p className="text-muted-foreground">
                        {date(record.tested_on)}
                    </p>
                </div>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (record) => (
                <StatusBadge
                    value={record.status}
                    label={record.status_label}
                />
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (record) => (
                <Button asChild size="sm" variant="outline" className="h-8">
                    <Link href={`/iso-17025/rekaman-pengujian/${record.id}`}>
                        <Eye className="size-3.5" /> Buka
                    </Link>
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title="Rekaman Pengujian ISO 17025" />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Laboratorium ISO 17025"
                    title="Rekaman Pengujian"
                    description="Catat hasil per sampel dan metode, lalu telusuri verifikasi teknis, persetujuan, serta perubahan rekaman."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            {canVerify && (
                                <Button asChild size="sm">
                                    <Link href={verificationUrl}>
                                        <ShieldCheck className="size-4" />
                                        Verifikasi Hasil Uji
                                    </Link>
                                </Button>
                            )}
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/metode-reagen">
                                    <ClipboardCheck className="size-4" /> Katalog
                                    Metode & Reagen
                                </Link>
                            </Button>
                        </div>
                    }
                />
                <SectionCard
                    title="Daftar Rekaman"
                    subtitle={`${records.total} rekaman pengujian`}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-3 border-b border-border p-4 sm:grid-cols-2 xl:grid-cols-[minmax(220px,1fr)_200px_170px_170px_auto]"
                    >
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Cari sampel, metode, pemohon..."
                                className={`${inputClass} pl-9`}
                                aria-label="Cari rekaman pengujian"
                            />
                        </div>
                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            aria-label="Filter status rekaman"
                        >
                            <option value="">{t('common.allStatus')}</option>
                            {Object.entries(statuses).map(([key, label]) => (
                                <option key={key} value={key}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>
                        <DatePicker
                            value={from}
                            onChange={(event) => setFrom(event.target.value)}
                            aria-label="Tanggal pengujian dari"
                        />
                        <DatePicker
                            value={to}
                            onChange={(event) => setTo(event.target.value)}
                            aria-label="Tanggal pengujian sampai"
                        />
                        <Button type="submit" variant="outline">
                            <Search className="size-4" />{t('common.filter')}</Button>
                    </form>
                    <DataTable
                        columns={columns}
                        rows={records.data}
                        rowKey={(record) => record.id}
                        empty="Belum ada rekaman pengujian. Pilihan metode pada permohonan akan membuat rekaman secara otomatis."
                    />
                    <Pagination paginator={records} />
                </SectionCard>
            </div>
        </>
    );
}

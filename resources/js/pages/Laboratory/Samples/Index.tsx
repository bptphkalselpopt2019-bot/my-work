import { Head, Link, router } from '@inertiajs/react';
import { Eye, Pencil, Plus, Search } from 'lucide-react';
import type { FormEvent } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { inputClass, NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/hooks/use-filters';
import { date } from '@/lib/format';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Sample = {
    id: number;
    sample_code: string;
    sample_name: string;
    sample_type: string | null;
    sample_count: number;
    commodity: string | null;
    sampling_location: string;
    customer_name: string;
    request_number: string;
    received_on: string | null;
    received_by_name: string | null;
    status: string;
    status_label: string;
    can_edit: boolean;
};
type Commodity = { id: number; name: string };
type Props = {
    samples: Paginator<Sample>;
    filters: {
        search: string;
        status: string;
        sample_type: string;
        commodity_id: string | number;
        from: string;
        to: string;
    };
    statuses: Record<string, string>;
    sampleTypes: string[];
    commodities: Commodity[];
    canCreate: boolean;
};

type SampleFilters = {
    search: string;
    status: string;
    sample_type: string;
    commodity_id: string;
    from: string;
    to: string;
};

export default function SampleIndex({
    samples,
    filters: serverFilters,
    statuses,
    sampleTypes,
    commodities,
    canCreate,
}: Props) {
    const { t } = useI18n();
    const { filters, setFilter } = useFilters<SampleFilters>({
        search: serverFilters.search,
        status: serverFilters.status,
        sample_type: serverFilters.sample_type,
        commodity_id: String(serverFilters.commodity_id || ''),
        from: serverFilters.from,
        to: serverFilters.to,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/iso-17025/sampel',
            {
                search: filters.search || undefined,
                status: filters.status || undefined,
                sample_type: filters.sample_type || undefined,
                commodity_id: filters.commodity_id || undefined,
                from: filters.from || undefined,
                to: filters.to || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const columns: Column<Sample>[] = [
        {
            key: 'sample',
            label: 'Kode / Identitas Sampel',
            render: (sample) => (
                <div className="min-w-48">
                    <Link
                        href={`/iso-17025/sampel/${sample.id}`}
                        className="font-semibold text-foreground hover:text-emerald-700"
                    >
                        {sample.sample_code}
                    </Link>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {sample.sample_name} ·{' '}
                        {sample.sample_type || 'Jenis belum dicatat'}
                    </p>
                </div>
            ),
        },
        {
            key: 'requester',
            label: 'Pemohon / Permohonan',
            render: (sample) => (
                <div className="text-xs">
                    <p className="font-medium">{sample.customer_name}</p>
                    <p className="text-muted-foreground">
                        {sample.request_number}
                    </p>
                </div>
            ),
        },
        {
            key: 'commodity',
            label: 'Komoditas / Lokasi',
            render: (sample) => (
                <div className="max-w-56 text-xs">
                    <p>{sample.commodity || '—'}</p>
                    <p className="mt-0.5 text-muted-foreground">
                        {sample.sampling_location || '—'}
                    </p>
                </div>
            ),
        },
        {
            key: 'received_on',
            label: 'Penerimaan',
            render: (sample) => (
                <div className="text-xs">
                    <p>{date(sample.received_on)}</p>
                    <p className="text-muted-foreground">
                        {sample.received_by_name || '—'}
                    </p>
                </div>
            ),
        },
        {
            key: 'status',
            label: 'Status Proses',
            render: (sample) => (
                <StatusBadge
                    value={sample.status}
                    label={sample.status_label}
                />
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (sample) => (
                <div className="flex justify-end gap-1">
                    <Button asChild size="sm" variant="outline" className="h-8">
                        <Link href={`/iso-17025/sampel/${sample.id}`}>
                            <Eye className="size-3.5" />{t('common.detail')}</Link>
                    </Button>
                    {sample.can_edit && (
                        <Button
                            asChild
                            size="sm"
                            variant="outline"
                            className="h-8"
                        >
                            <Link href={`/iso-17025/sampel/${sample.id}/edit`}>
                                <Pencil className="size-3.5" /> Edit
                            </Link>
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Pengelolaan Sampel ISO 17025" />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Laboratorium ISO 17025"
                    title="Pengelolaan Sampel"
                    description="Telusuri sampel yang diterima, pemohon, lokasi pengambilan, penanggung jawab, dan status pada alur pengujian."
                    actions={
                        canCreate ? (
                            <Button asChild size="sm">
                                <Link href="/iso-17025/permohonan-pengujian/tambah">
                                    <Plus className="size-4" /> Registrasi
                                    Sampel
                                </Link>
                            </Button>
                        ) : undefined
                    }
                />
                <SectionCard
                    title="Daftar Sampel"
                    subtitle={`${samples.total} sampel · status proses mengikuti permohonan pengujian`}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={submit}
                        className="grid gap-3 border-b border-border p-4 sm:grid-cols-2 xl:grid-cols-4"
                    >
                        <div className="relative sm:col-span-2">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <input
                                value={filters.search}
                                onChange={(event) =>
                                    setFilter('search', event.target.value)
                                }
                                placeholder="Cari kode, pemohon, komoditas, atau sampel..."
                                className={`${inputClass} pl-9`}
                                aria-label="Cari sampel"
                            />
                        </div>
                        <NativeSelect
                            value={filters.sample_type}
                            onChange={(event) =>
                                setFilter('sample_type', event.target.value)
                            }
                            aria-label="Filter jenis sampel"
                        >
                            <option value="">Semua jenis sampel</option>
                            {sampleTypes.map((type) => (
                                <option key={type} value={type}>
                                    {type}
                                </option>
                            ))}
                        </NativeSelect>
                        <NativeSelect
                            value={filters.commodity_id}
                            onChange={(event) =>
                                setFilter('commodity_id', event.target.value)
                            }
                            aria-label="Filter komoditas"
                        >
                            <option value="">{t('common.allCommodities')}</option>
                            {commodities.map((commodity) => (
                                <option key={commodity.id} value={commodity.id}>
                                    {commodity.name}
                                </option>
                            ))}
                        </NativeSelect>
                        <NativeSelect
                            value={filters.status}
                            onChange={(event) =>
                                setFilter('status', event.target.value)
                            }
                            aria-label="Filter status proses"
                        >
                            <option value="">Semua status proses</option>
                            {Object.entries(statuses).map(([key, label]) => (
                                <option key={key} value={key}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>
                        <label className="flex flex-col gap-1 text-xs text-muted-foreground">
                            Diterima dari
                            <DatePicker
                                value={filters.from}
                                onChange={(event) =>
                                    setFilter('from', event.target.value)
                                }
                                className={inputClass}
                            />
                        </label>
                        <label className="flex flex-col gap-1 text-xs text-muted-foreground">
                            Sampai
                            <DatePicker
                                value={filters.to}
                                onChange={(event) =>
                                    setFilter('to', event.target.value)
                                }
                                className={inputClass}
                            />
                        </label>
                        <Button type="submit" variant="outline">
                            <Search className="size-4" /> Terapkan Filter
                        </Button>
                    </form>
                    <DataTable
                        columns={columns}
                        rows={samples.data}
                        rowKey={(sample) => sample.id}
                        empty="Belum ada sampel yang sesuai dengan filter."
                    />
                    <Pagination paginator={samples} />
                </SectionCard>
            </div>
        </>
    );
}

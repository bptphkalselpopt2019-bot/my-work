import { Head, Link } from '@inertiajs/react';
import {
    ArrowDownToLine,
    BookMarked,
    FileCheck2,
    Files,
    FileSearch,
    Search,
    ShieldCheck,
} from 'lucide-react';
import { useMemo } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { inputClass, NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/hooks/use-filters';
import { useSearch } from '@/hooks/use-search';
import { date } from '@/lib/format';

import { useI18n } from '@/hooks/use-i18n';
type DocumentRow = {
    key: string;
    source: 'internal' | 'eksternal';
    source_label: string;
    id: number;
    code: string;
    title: string;
    category: string;
    identity: string;
    effective_date: string | null;
    status: string;
    status_label: string;
    file_url: string;
    manage_url: string;
    updated_at: string | null;
};

type Props = {
    documents: DocumentRow[];
    stats: {
        internal_codes: number;
        internal_revisions: number;
        external: number;
        effective: number;
    };
};

const statusTone: Record<string, string> = {
    draft: 'draft',
    review: 'menunggu',
    berlaku: 'aktif',
    perlu_tinjau: 'menunggu',
    digantikan: 'diproses',
    arsip: 'nonaktif',
};

const sourceTone: Record<string, string> = {
    internal:
        'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300',
    eksternal:
        'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/60 dark:text-sky-300',
};

type SourceFilter = 'semua' | 'internal' | 'eksternal';
type DocumentFilters = { source: SourceFilter; status: string };

export default function IsoDocumentManagement({ documents, stats }: Props) {
    const { t } = useI18n();
    const { filters, setFilter, reset } = useFilters<DocumentFilters>({
        source: 'semua',
        status: '',
    });
    const {
        query: search,
        setQuery: setSearch,
        clear: clearSearch,
    } = useSearch({ debounceMs: 0 });
    const source = filters.source;
    const status = filters.status;

    const statuses = useMemo(
        () =>
            Array.from(
                new Map(
                    documents.map((document) => [
                        document.status,
                        document.status_label,
                    ]),
                ).entries(),
            ),
        [documents],
    );

    const filtered = useMemo(() => {
        const keyword = search.trim().toLowerCase();

        return documents.filter((document) => {
            if (source !== 'semua' && document.source !== source) {
                return false;
            }

            if (status && document.status !== status) {
                return false;
            }

            if (!keyword) {
                return true;
            }

            return [
                document.code,
                document.title,
                document.category,
                document.identity,
            ]
                .join(' ')
                .toLowerCase()
                .includes(keyword);
        });
    }, [documents, source, search, status]);

    const columns: Column<DocumentRow>[] = [
        {
            key: 'document',
            label: 'Dokumen',
            render: (row) => (
                <div className="min-w-56">
                    <p className="font-semibold text-foreground">{row.title}</p>
                    <p className="mt-0.5 font-mono text-[11px] text-muted-foreground">
                        {row.code}
                    </p>
                </div>
            ),
        },
        {
            key: 'source',
            label: 'Sumber',
            render: (row) => (
                <span
                    className={`inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${sourceTone[row.source]}`}
                >
                    {row.source_label}
                </span>
            ),
        },
        {
            key: 'category',
            label: 'Jenis / Klasifikasi',
            render: (row) => (
                <div className="text-xs">
                    <p className="font-medium text-foreground">
                        {row.category}
                    </p>
                    <p className="mt-0.5 text-muted-foreground">
                        {row.identity}
                    </p>
                </div>
            ),
        },
        {
            key: 'effective_date',
            label: 'Tanggal Berlaku',
            render: (row) => (
                <span className="text-xs">{date(row.effective_date)}</span>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => (
                <StatusBadge
                    value={statusTone[row.status] ?? row.status}
                    label={row.status_label}
                />
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <div className="flex justify-end gap-1">
                    <Button
                        asChild
                        variant="ghost"
                        size="icon"
                        className="size-8"
                        title="Unduh dokumen"
                    >
                        <a
                            href={row.file_url}
                            aria-label={`Unduh ${row.title}`}
                        >
                            <ArrowDownToLine className="size-4" />
                        </a>
                    </Button>
                    <Button asChild variant="outline" size="sm" className="h-8">
                        <Link href={row.manage_url}>{t('common.manage')}</Link>
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Manajemen Dokumen ISO/IEC 17025" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Manajemen Mutu"
                    title="Manajemen Dokumen"
                    description="Daftar induk dokumen internal dan eksternal laboratorium beserta identitas, status keberlakuan, dan file terkendali."
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <Link href="/iso-17025/dokumen">
                                    <Files className="size-4" />
                                    Dokumen Internal
                                </Link>
                            </Button>
                            <Button asChild size="sm">
                                <Link href="/iso-17025/dokumen-eksternal">
                                    <FileSearch className="size-4" />
                                    Dokumen Eksternal
                                </Link>
                            </Button>
                        </>
                    }
                />

                <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                    <StatCard
                        label="Induk Dokumen Internal"
                        value={String(stats.internal_codes)}
                        icon={FileCheck2}
                        tone="emerald"
                    />
                    <StatCard
                        label="Total Revisi Internal"
                        value={String(stats.internal_revisions)}
                        icon={Files}
                        tone="slate"
                    />
                    <StatCard
                        label="Dokumen Eksternal"
                        value={String(stats.external)}
                        icon={BookMarked}
                        tone="sky"
                    />
                    <StatCard
                        label="Dokumen Berlaku"
                        value={String(stats.effective)}
                        icon={ShieldCheck}
                        tone="emerald"
                    />
                </div>

                <div className="flex items-start gap-3 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-950">
                    <ShieldCheck
                        className="mt-0.5 size-4 shrink-0"
                        aria-hidden="true"
                    />
                    <p>
                        Satu baris mewakili satu induk dokumen. Revisi terbaru
                        ditampilkan sebagai identitas aktif; seluruh revisi
                        tetap tersimpan pada menu pengelolaan masing-masing.
                    </p>
                </div>

                <SectionCard
                    title="Daftar Induk Dokumen"
                    subtitle={`${filtered.length} dari ${documents.length} dokumen ditampilkan`}
                    bodyClassName="p-0"
                >
                    <div className="grid gap-3 border-b border-border p-4 md:grid-cols-[minmax(220px,1fr)_190px_190px_auto]">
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
                                placeholder="Cari kode, nama, atau identitas dokumen..."
                                aria-label="Cari dokumen"
                                className={`${inputClass} pl-9`}
                            />
                        </div>

                        <NativeSelect
                            value={source}
                            onChange={(event) =>
                                setFilter(
                                    'source',
                                    event.target.value as SourceFilter,
                                )
                            }
                            aria-label="Filter sumber dokumen"
                        >
                            <option value="semua">{t('common.allSources')}</option>
                            <option value="internal">{t('common.internal')}</option>
                            <option value="eksternal">{t('common.external')}</option>
                        </NativeSelect>

                        <NativeSelect
                            value={status}
                            onChange={(event) =>
                                setFilter('status', event.target.value)
                            }
                            aria-label="Filter status dokumen"
                        >
                            <option value="">{t('common.allStatus')}</option>
                            {statuses.map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>

                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => {
                                clearSearch();
                                reset();
                            }}
                        >{t('common.reset')}</Button>
                    </div>

                    <DataTable
                        columns={columns}
                        rows={filtered}
                        rowKey={(row) => row.key}
                        empty="Belum ada dokumen yang sesuai. Unggah dokumen melalui menu pengelolaan internal atau eksternal."
                    />
                </SectionCard>
            </div>
        </>
    );
}

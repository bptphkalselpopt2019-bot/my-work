import { Head, router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    BarChart3,
    Download,
    FileDown,
    FileSpreadsheet,
    FileWarning,
    Filter,
    Pencil,
    Plus,
    Search,
    Trash2,
    Upload,
    X,
} from 'lucide-react';
import { useRef, useState } from 'react';
import type { ChangeEvent, FormEvent } from 'react';
import { MasterDataReferenceBar } from '@/components/master-data';
import {
    ActionMenu,
    SearchFilter,
    StatusIndicator,
    useConfirm,
} from '@/components/shared';
import { NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import { EXPORT_HEADERS, formatArea } from '@/lib/opt-area';
import { useI18n } from '@/hooks/use-i18n';
import type {
    IndexProps,
    ImportRow,
    OptAreaFilters,
    OptAreaRecord,
} from '@/types/opt-area';

type FilterState = OptAreaFilters;

const numericFilterKeys = ['per_page'];

function initialFilters(filters: OptAreaFilters): FilterState {
    const state: FilterState = { ...filters };

    for (const key of numericFilterKeys) {
        state[key] = String(filters[key] ?? '25');
    }

    state.sort = filters.sort || 'year';
    state.direction = filters.direction || 'desc';
    state.group_by = filters.group_by || 'kabupaten';

    return state;
}

function queryFromFilters(filters: FilterState): Record<string, string> {
    return Object.fromEntries(
        Object.entries(filters).filter(
            ([key, value]) => value !== '' && key !== 'group_by',
        ),
    );
}

const importStatusLabels: Record<ImportRow['status'], string> = {
    valid: 'Valid',
    duplicate: 'Duplikat',
    error: 'Bermasalah',
};

const importStatusClasses: Record<ImportRow['status'], string> = {
    valid: 'border-transparent bg-emerald-100 text-emerald-800 dark:border-transparent dark:bg-emerald-950 dark:text-emerald-300',
    duplicate:
        'border-transparent bg-amber-100 text-amber-800 dark:border-transparent dark:bg-amber-950 dark:text-amber-300',
    error: 'border-transparent bg-rose-100 text-rose-800 dark:border-transparent dark:bg-rose-950 dark:text-rose-300',
};

function SortHeader({
    label,
    column,
    filters,
    onSort,
    className = '',
}: {
    label: string;
    column: string;
    filters: FilterState;
    onSort: (column: string) => void;
    className?: string;
}) {
    const active = filters.sort === column;

    return (
        <button
            type="button"
            onClick={() => onSort(column)}
            className={`flex w-full items-center justify-center gap-1 whitespace-nowrap px-3 py-2 text-[11px] font-semibold transition hover:bg-muted ${
                active ? 'text-emerald-700 dark:text-emerald-300' : ''
            } ${className}`}
        >
            {label}
            {active ? (
                filters.direction === 'asc' ? (
                    <ArrowUp className="size-3" />
                ) : (
                    <ArrowDown className="size-3" />
                )
            ) : null}
        </button>
    );
}

export default function OptAreaRecordIndex({
    records,
    master,
    masterLinks = [],
    canManageMaster = false,
    filters: initial,
    importPreview,
}: IndexProps) {
    const { t } = useI18n();
    const fileInput = useRef<HTMLInputElement>(null);
    const [filters, setFilters] = useState<FilterState>(initialFilters(initial));
    const [duplicateStrategy, setDuplicateStrategy] = useState('skip');
    const [fileError, setFileError] = useState('');
    const { confirm, dialog } = useConfirm();

    const regions = master.regions ?? [];
    const provinsiOptions = regions.filter((item) => item.level === 'provinsi');
    const kabupatenOptions = regions.filter(
        (item) =>
            item.level === 'kabupaten' &&
            (!filters.provinsi_id ||
                String(item.parent_id) === filters.provinsi_id),
    );
    const kecamatanOptions = regions.filter(
        (item) =>
            item.level === 'kecamatan' &&
            (!filters.kabupaten_id ||
                String(item.parent_id) === filters.kabupaten_id),
    );
    const desaOptions = regions.filter(
        (item) =>
            item.level === 'desa' &&
            (!filters.kecamatan_id ||
                String(item.parent_id) === filters.kecamatan_id),
    );
    const commodityOptions = (master.commodities ?? []).filter((item) => {
        if (!filters.category) {
            return true;
        }

        return (
            item.group_name === filters.category ||
            item.group_name?.startsWith(filters.category)
        );
    });
    const optOptions = (master.optTargets ?? []).filter((item) =>
        filters.commodity_id
            ? item.commodity_ids.includes(Number(filters.commodity_id))
            : true,
    );
    const query = queryFromFilters(filters);
    const exportQuery = new URLSearchParams(query).toString();

    const setFilter = (key: string, value: string) => {
        setFilters((current) => {
            const next = { ...current, [key]: value };

            if (key === 'provinsi_id') {
                next.kabupaten_id = '';
                next.kecamatan_id = '';
                next.desa_id = '';
            }

            if (key === 'kabupaten_id') {
                next.kecamatan_id = '';
                next.desa_id = '';
            }

            if (key === 'kecamatan_id') {
                next.desa_id = '';
            }

            if (key === 'category') {
                next.commodity_id = '';
                next.opt_target_id = '';
            }

            if (key === 'commodity_id') {
                next.opt_target_id = '';
            }

            return next;
        });
    };

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get('/pendataan-opt', query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const resetFilters = () => {
        const cleared: FilterState = {
            search: '',
            provinsi_id: '',
            kabupaten_id: '',
            kecamatan_id: '',
            desa_id: '',
            month: '',
            year: '',
            period: '',
            category: '',
            commodity_id: '',
            opt_target_id: '',
            area_unit: '',
            sort: 'year',
            direction: 'desc',
            per_page: '25',
            group_by: 'kabupaten',
        };
        setFilters(cleared);
        router.get('/pendataan-opt', queryFromFilters(cleared), {
            preserveState: true,
        });
    };

    const sortBy = (column: string) => {
        const next = {
            ...filters,
            sort: column,
            direction:
                filters.sort === column && filters.direction === 'asc'
                    ? 'desc'
                    : 'asc',
        };
        setFilters(next);
        router.get('/pendataan-opt', queryFromFilters(next), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const uploadFile = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];

        if (!file) {
            return;
        }

        setFileError('');
        const formData = new FormData();
        formData.append('file', file);
        router.post('/pendataan-opt/pratinjau', formData, {
            forceFormData: true,
            preserveState: true,
            onError: (errors) =>
                setFileError(errors.file ?? 'Berkas gagal diproses.'),
        });
        event.target.value = '';
    };

    const deleteRecord = async (record: OptAreaRecord) => {
        const approved = await confirm({
            title: 'Konfirmasi Hapus Data',
            message: `Hapus data pendataan OPT ${record.kabupaten} · ${record.kecamatan} · ${record.desa} (${record.month_label} ${record.year})?`,
            confirmLabel: 'Hapus',
        });

        if (!approved) {
            return;
        }

        router.delete(`/pendataan-opt/${record.id}`, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Pendataan Luas Serangan OPT" />
            <div className="mx-auto w-full max-w-[1600px] space-y-5">
                <PageHeader
                    eyebrow="Pelaporan POPT"
                    title="Pendataan Luas Serangan OPT dan Pengendalian OPT"
                    description="Kelola data luas serangan, tambah serangan, pengendalian, dan keadaan akhir OPT menurut wilayah dan periode."
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <a href={`/pendataan-opt/rekapitulasi?${exportQuery}`}>
                                    <BarChart3 className="size-4" /> Rekapitulasi
                                </a>
                            </Button>
                            <Button variant="outline" asChild>
                                <a href={`/pendataan-opt/ekspor?${exportQuery}`}>
                                    <FileDown className="size-4" /> Ekspor Excel
                                </a>
                            </Button>
                            <Button variant="outline" asChild>
                                <a href="/pendataan-opt/templat">
                                    <Download className="size-4" /> Templat
                                </a>
                            </Button>
                            <Button
                                variant="outline"
                                onClick={() => fileInput.current?.click()}
                            >
                                <Upload className="size-4" /> Unggah Excel
                            </Button>
                            <input
                                ref={fileInput}
                                type="file"
                                accept=".xlsx,.xls,.csv,.txt"
                                className="hidden"
                                onChange={uploadFile}
                            />
                            <Button asChild>
                                <a href="/pendataan-opt/tambah">
                                    <Plus className="size-4" /> Tambah Data
                                </a>
                            </Button>
                        </>
                    }
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                {fileError ? (
                    <div className="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/30 dark:text-rose-200">
                        {fileError}
                    </div>
                ) : null}

                {importPreview ? (
                    <SectionCard
                        title="Pratinjau Unggahan"
                        subtitle={`${importPreview.file_name} — periksa penanda baris sebelum menyimpan.`}
                        icon={<FileSpreadsheet className="size-4" />}
                        actions={
                            <>
                                <a
                                    href={`/pendataan-opt/laporan-kesalahan?token=${importPreview.token}`}
                                    className="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-300"
                                >
                                    <FileWarning className="size-4" /> Unduh laporan kesalahan
                                </a>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    onClick={() =>
                                        router.post('/pendataan-opt/batalkan', {}, {
                                            preserveScroll: true,
                                        })
                                    }
                                >
                                    <X className="size-4" />{t('common.cancel')}</Button>
                            </>
                        }
                    >
                        <div className="mb-4 flex flex-wrap gap-2 text-xs">
                            <span className="rounded-full bg-muted px-3 py-1">
                                Total: <b>{importPreview.summary.total}</b>
                            </span>
                            <span className="rounded-full bg-emerald-100 px-3 py-1 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                Valid: <b>{importPreview.summary.valid}</b>
                            </span>
                            <span className="rounded-full bg-amber-100 px-3 py-1 text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                Duplikat: <b>{importPreview.summary.duplicate}</b>
                            </span>
                            <span className="rounded-full bg-rose-100 px-3 py-1 text-rose-800 dark:bg-rose-950 dark:text-rose-300">
                                Bermasalah: <b>{importPreview.summary.error}</b>
                            </span>
                        </div>
                        <div className="max-h-96 overflow-auto rounded-lg border border-border">
                            <table className="w-full min-w-[2400px] border-collapse text-xs">
                                <thead className="sticky top-0 z-10 bg-muted">
                                    <tr>
                                        <th className="border-b border-border px-2 py-2 text-left">Baris</th>
                                        <th className="border-b border-border px-2 py-2 text-left">{t('common.status')}</th>
                                        <th className="border-b border-border px-2 py-2 text-left">Keterangan</th>
                                        {EXPORT_HEADERS.map((header) => (
                                            <th
                                                key={header}
                                                className="whitespace-nowrap border-b border-border px-2 py-2 text-left"
                                            >
                                                {header}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {importPreview.rows.map((row) => (
                                        <tr
                                            key={row.row}
                                            className={
                                                row.status === 'error'
                                                    ? 'bg-rose-50/70 dark:bg-rose-950/20'
                                                    : row.status === 'duplicate'
                                                        ? 'bg-amber-50/70 dark:bg-amber-950/20'
                                                        : ''
                                            }
                                        >
                                            <td className="border-b border-border/60 px-2 py-1.5 tabular-nums">
                                                {row.row}
                                            </td>
                                            <td className="border-b border-border/60 px-2 py-1.5">
                                                <StatusIndicator
                                                    value={row.status}
                                                    label={
                                                        importStatusLabels[
                                                            row.status
                                                        ]
                                                    }
                                                    dot={false}
                                                    className={
                                                        importStatusClasses[
                                                            row.status
                                                        ]
                                                    }
                                                />
                                            </td>
                                            <td className="max-w-xs border-b border-border/60 px-2 py-1.5 text-rose-700 dark:text-rose-300">
                                                {row.errors.length > 0
                                                    ? row.errors.join('; ')
                                                    : row.duplicate_row
                                                        ? `Sama dengan baris ${row.duplicate_row}`
                                                        : ''}
                                            </td>
                                            {EXPORT_HEADERS.map((header) => (
                                                <td
                                                    key={header}
                                                    className="whitespace-nowrap border-b border-border/60 px-2 py-1.5"
                                                >
                                                    {row.values[header] ?? ''}
                                                </td>
                                            ))}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <div className="mt-4 flex flex-wrap items-center justify-end gap-2">
                            <NativeSelect
                                className="w-64"
                                value={duplicateStrategy}
                                onChange={(event) =>
                                    setDuplicateStrategy(event.target.value)
                                }
                            >
                                <option value="skip">Lewati data duplikat</option>
                                <option value="update">Perbarui data duplikat</option>
                            </NativeSelect>
                            <Button
                                onClick={() =>
                                    router.post(
                                        '/pendataan-opt/impor',
                                        {
                                            token: importPreview.token,
                                            duplicate_strategy: duplicateStrategy,
                                        },
                                        { preserveScroll: true },
                                    )
                                }
                                disabled={importPreview.summary.valid + importPreview.summary.duplicate === 0}
                            >
                                <Upload className="size-4" /> Simpan Data Valid
                            </Button>
                        </div>
                    </SectionCard>
                ) : null}

                <SectionCard
                    title="Filter Data"
                    subtitle="Saring berdasarkan wilayah, periode, dan objek pengamatan."
                    icon={<Filter className="size-4" />}
                >
                    <form onSubmit={applyFilters} className="space-y-3">
                        <div className="grid gap-3 md:grid-cols-3 xl:grid-cols-5">
                            <div className="xl:col-span-2">
                                <SearchFilter
                                    className="sm:max-w-none"
                                    value={filters.search ?? ''}
                                    onChange={(value) =>
                                        setFilter('search', value)
                                    }
                                    placeholder="Cari wilayah, komoditas, atau OPT…"
                                />
                            </div>
                            <NativeSelect
                                value={filters.provinsi_id ?? ''}
                                onChange={(event) =>
                                    setFilter('provinsi_id', event.target.value)
                                }
                            >
                                <option value="">Semua provinsi</option>
                                {provinsiOptions.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.name}
                                    </option>
                                ))}
                            </NativeSelect>
                            <NativeSelect
                                value={filters.kabupaten_id ?? ''}
                                onChange={(event) =>
                                    setFilter('kabupaten_id', event.target.value)
                                }
                            >
                                <option value="">{t('common.allCities')}</option>
                                {kabupatenOptions.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.name}
                                    </option>
                                ))}
                            </NativeSelect>
                            <NativeSelect
                                value={filters.kecamatan_id ?? ''}
                                onChange={(event) =>
                                    setFilter('kecamatan_id', event.target.value)
                                }
                            >
                                <option value="">{t('common.allDistricts')}</option>
                                {kecamatanOptions.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.name}
                                    </option>
                                ))}
                            </NativeSelect>
                            <NativeSelect
                                value={filters.desa_id ?? ''}
                                onChange={(event) =>
                                    setFilter('desa_id', event.target.value)
                                }
                            >
                                <option value="">{t('common.allVillages')}</option>
                                {desaOptions.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.name}
                                    </option>
                                ))}
                            </NativeSelect>
                            <NativeSelect
                                value={filters.month ?? ''}
                                onChange={(event) =>
                                    setFilter('month', event.target.value)
                                }
                            >
                                <option value="">{t('common.allMonths')}</option>
                                {master.months.map((month) => (
                                    <option key={month.value} value={month.value}>
                                        {month.label}
                                    </option>
                                ))}
                            </NativeSelect>
                            <NativeSelect
                                value={filters.year ?? ''}
                                onChange={(event) =>
                                    setFilter('year', event.target.value)
                                }
                            >
                                <option value="">{t('common.allYears')}</option>
                                {master.years.map((year) => (
                                    <option key={year} value={year}>
                                        {year}
                                    </option>
                                ))}
                            </NativeSelect>
                            <NativeSelect
                                value={filters.period ?? ''}
                                onChange={(event) =>
                                    setFilter('period', event.target.value)
                                }
                            >
                                <option value="">{t('common.allPeriods')}</option>
                                {master.periods.map((period) => (
                                    <option key={period} value={period}>
                                        Periode {period}
                                    </option>
                                ))}
                            </NativeSelect>
                            <NativeSelect
                                value={filters.category ?? ''}
                                onChange={(event) =>
                                    setFilter('category', event.target.value)
                                }
                            >
                                <option value="">{t('common.allCategories')}</option>
                                {master.categories.map((category) => (
                                    <option key={category} value={category}>
                                        {category}
                                    </option>
                                ))}
                            </NativeSelect>
                            <NativeSelect
                                value={filters.commodity_id ?? ''}
                                onChange={(event) =>
                                    setFilter('commodity_id', event.target.value)
                                }
                            >
                                <option value="">{t('common.allCommodities')}</option>
                                {commodityOptions.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.name}
                                    </option>
                                ))}
                            </NativeSelect>
                            <NativeSelect
                                value={filters.opt_target_id ?? ''}
                                onChange={(event) =>
                                    setFilter('opt_target_id', event.target.value)
                                }
                            >
                                <option value="">{t('common.allOptTypes')}</option>
                                {optOptions.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.name}
                                    </option>
                                ))}
                            </NativeSelect>
                            <NativeSelect
                                value={filters.area_unit ?? ''}
                                onChange={(event) =>
                                    setFilter('area_unit', event.target.value)
                                }
                            >
                                <option value="">Semua satuan</option>
                                {master.units.map((unit) => (
                                    <option key={unit} value={unit}>
                                        {unit}
                                    </option>
                                ))}
                            </NativeSelect>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <Button type="submit" size="sm">
                                <Search className="size-4" /> Terapkan Filter
                            </Button>
                            <div className="flex items-center gap-2">
                                <span className="text-xs text-muted-foreground">Per halaman</span>
                                <NativeSelect
                                    className="w-24"
                                    value={filters.per_page}
                                    onChange={(event) => {
                                        const next = {
                                            ...filters,
                                            per_page: event.target.value,
                                        };
                                        setFilters(next);
                                        router.get(
                                            '/pendataan-opt',
                                            queryFromFilters(next),
                                            { preserveState: true },
                                        );
                                    }}
                                >
                                    {['10', '25', '50', '100', '200'].map((value) => (
                                        <option key={value} value={value}>
                                            {value}
                                        </option>
                                    ))}
                                </NativeSelect>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={resetFilters}
                                >{t('common.reset')}</Button>
                            </div>
                        </div>
                    </form>
                </SectionCard>

                <SectionCard
                    title="Daftar Pendataan OPT"
                    subtitle={`${records.total} data ditemukan. Klik judul kolom untuk mengurutkan.`}
                    bodyClassName="p-0"
                >
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[1500px] border-collapse text-sm">
                            <thead className="bg-muted/60 text-[11px] uppercase tracking-wide text-muted-foreground">
                                <tr>
                                    <th className="w-16 border-b border-border px-3 py-2 text-center">
                                        <SortHeader label="ID" column="id" filters={filters} onSort={sortBy} />
                                    </th>
                                    <th className="w-64 border-b border-border px-3 py-2 text-left">
                                        <SortHeader label="Wilayah" column="desa" filters={filters} onSort={sortBy} />
                                    </th>
                                    <th className="w-32 border-b border-border px-3 py-2 text-center">
                                        <SortHeader label={t('common.period')} column="year" filters={filters} onSort={sortBy} />
                                    </th>
                                    <th className="w-40 border-b border-border px-3 py-2 text-left">
                                        <SortHeader label="Kategori / Komoditas" column="category" filters={filters} onSort={sortBy} />
                                    </th>
                                    <th className="w-40 border-b border-border px-3 py-2 text-left">
                                        <SortHeader label="Jenis OPT" column="opt" filters={filters} onSort={sortBy} />
                                    </th>
                                    <th className="w-20 border-b border-border px-3 py-2 text-center">{t('common.unit')}</th>
                                    <th className="w-28 border-b border-border px-3 py-2 text-right">LSS</th>
                                    <th className="w-28 border-b border-border px-3 py-2 text-right">LTS</th>
                                    <th className="w-28 border-b border-border px-3 py-2 text-right">LP</th>
                                    <th className="w-28 border-b border-border px-3 py-2 text-right">LKS</th>
                                    <th className="w-28 border-b border-border px-3 py-2 text-right">Terkendali</th>
                                    <th className="w-28 border-b border-border px-3 py-2 text-right">{t('common.harvest')}</th>
                                    <th className="w-28 border-b border-border px-3 py-2 text-center">{t('common.actions')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={13} className="px-4 py-12 text-center text-sm text-muted-foreground">
                                            Belum ada data. Tambah data manual atau unggah berkas Excel.
                                        </td>
                                    </tr>
                                ) : (
                                    records.data.map((record) => (
                                        <tr key={record.id} className="hover:bg-muted/40">
                                            <td className="border-b border-border/60 px-3 py-2.5 text-center text-xs tabular-nums">
                                                {record.id}
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5">
                                                <a
                                                    href={`/pendataan-opt/${record.id}`}
                                                    className="font-semibold text-emerald-700 hover:underline dark:text-emerald-300"
                                                >
                                                    {record.kabupaten}
                                                </a>
                                                <p className="text-[11px] text-muted-foreground">
                                                    {record.kecamatan} · {record.desa}
                                                </p>
                                                <p className="text-[11px] text-muted-foreground">
                                                    {record.kode_kabupaten ?? '—'} · {record.provinsi}
                                                </p>
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5 text-center">
                                                <span className="block text-xs font-medium">
                                                    {record.month_label} {record.year}
                                                </span>
                                                <span className="text-[11px] text-muted-foreground">
                                                    Periode {record.period}
                                                </span>
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5">
                                                <span className="block text-xs">{record.category}</span>
                                                <span className="block text-xs font-medium">
                                                    {record.commodity}
                                                </span>
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5 text-xs">
                                                {record.opt}
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5 text-center text-xs">
                                                {record.area_unit}
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5 text-right text-xs tabular-nums">
                                                {formatArea(record.totals.luas_serangan)}
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5 text-right text-xs tabular-nums">
                                                {formatArea(record.totals.luas_tambah_serangan)}
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5 text-right text-xs tabular-nums">
                                                {formatArea(record.totals.luas_pengendalian)}
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5 text-right text-xs tabular-nums">
                                                {formatArea(record.totals.luas_keadaan_akhir)}
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5 text-right text-xs tabular-nums">
                                                {formatArea(record.totals.luas_terkendali)}
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5 text-right text-xs tabular-nums">
                                                {formatArea(record.totals.luas_panen)}
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5">
                                                <div className="flex items-center justify-center">
                                                    <ActionMenu
                                                        label="Aksi Data OPT"
                                                        items={[
                                                            {
                                                                key: 'detail',
                                                                label: 'Detail',
                                                                icon: <FileSpreadsheet className="size-4" />,
                                                                href: `/pendataan-opt/${record.id}`,
                                                            },
                                                            {
                                                                key: 'edit',
                                                                label: 'Ubah',
                                                                icon: <Pencil className="size-4" />,
                                                                href: `/pendataan-opt/${record.id}/edit`,
                                                            },
                                                            {
                                                                key: 'delete',
                                                                label: 'Hapus',
                                                                icon: <Trash2 className="size-4" />,
                                                                destructive: true,
                                                                onSelect: () =>
                                                                    void deleteRecord(record),
                                                            },
                                                        ]}
                                                    />
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination paginator={records} />
                </SectionCard>
            </div>
            {dialog}
        </>
    );
}

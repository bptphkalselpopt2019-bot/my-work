import { Head, Link, router } from '@inertiajs/react';
import {
    Bug,
    BadgeCheck,
    Download,
    FileSpreadsheet,
    ImageIcon,
    MapPin,
    MoveHorizontal,
    Plus,
    Search,
    Upload,
} from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { inputClass, NativeSelect } from '@/components/sim/form';
import { Button } from '@/components/ui/button';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { useAuth } from '@/hooks/use-auth';
import { usePagination } from '@/hooks/use-pagination';

import { useI18n } from '@/hooks/use-i18n';
type AttackRecord = {
    id: number;
    year: number;
    month: string;
    period: 'I' | 'II';
    kabupatenId: number;
    kecamatanId: number;
    desaId: number;
    kabupaten: string;
    kecamatan: string;
    desa: string;
    commodity: string;
    variety: string;
    plantAge: number | null;
    plantingArea: number;
    areaUnit: string;
    opt: string;
    previous: [number, number, number, number, number, number, number];
    added: [number, number, number, number, number];
    current: [number, number, number, number, number];
    control: [number, number, number, number];
    photos: number;
    coordinates: string;
    verificationStatus: 'belum_diverifikasi' | 'terverifikasi';
    verifiedBy: string | null;
    canVerify: boolean;
    activityCount: number;
};

type RegionOption = {
    id: number;
    parent_id: number | null;
    level: string;
    name: string;
};

type Props = {
    reports: Paginator<AttackRecord>;
    regions: RegionOption[];
    years: number[];
    filters: {
        year: number | string;
        month: number | string;
        period: string;
        kabupaten_id: number | string;
        kecamatan_id: number | string;
        search: string;
        per_page: number;
    };
};

const previousLabels = [
    'Ringan',
    'Sedang',
    'Berat',
    'Puso',
    'Jumlah Sisa',
    'Terkendali',
    'Panen',
];
const addedLabels = ['Ringan', 'Sedang', 'Berat', 'Puso', 'Jumlah'];
const currentLabels = ['Ringan', 'Sedang', 'Berat', 'Puso', 'Jumlah'];
const controlLabels = [
    'Pestisida sintetik',
    'Agens hayati',
    'Cara lain',
    'Eradikasi',
];
const months = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

function AreaValue({ value }: { value: number }) {
    return (
        <span className="tabular-nums">
            {value.toLocaleString('id-ID', { maximumFractionDigits: 2 })}
        </span>
    );
}

function GroupHeader({
    title,
    count,
    className,
}: {
    title: string;
    count: number;
    className: string;
}) {
    return (
        <th
            colSpan={count}
            className={`border-r border-border px-3 py-2 text-center text-[10px] font-bold tracking-wide uppercase ${className}`}
        >
            {title}
        </th>
    );
}

function DataHeader({ children }: { children: ReactNode }) {
    return (
        <th className="min-w-20 border-r border-border bg-muted px-3 py-2 text-center text-[10px] font-semibold text-muted-foreground last:border-r-0">
            {children}
        </th>
    );
}

export default function OptReportRecapIndex({
    reports,
    regions,
    years,
    filters,
}: Props) {
    const { t } = useI18n();
    const fileInput = useRef<HTMLInputElement>(null);
    const { isAdmin } = useAuth();
    const { perPage, setPerPage } = usePagination({
        initialPage: reports.current_page,
        initialPerPage: filters.per_page ?? 25,
        lastPage: reports.last_page,
    });
    const [fileError, setFileError] = useState('');
    const [year, setYear] = useState(String(filters.year ?? ''));
    const [month, setMonth] = useState(String(filters.month ?? ''));
    const [period, setPeriod] = useState(filters.period ?? '');
    const [kabupatenId, setKabupatenId] = useState(
        String(filters.kabupaten_id ?? ''),
    );
    const [kecamatanId, setKecamatanId] = useState(
        String(filters.kecamatan_id ?? ''),
    );
    const [search, setSearch] = useState(filters.search ?? '');

    const kabupatenOptions = regions.filter(
        (region) => region.level === 'kabupaten',
    );
    const kecamatanOptions = regions.filter(
        (region) =>
            region.level === 'kecamatan' &&
            (!kabupatenId || String(region.parent_id) === kabupatenId),
    );
    const rows = reports.data;
    const filterParams = {
        year: year || undefined,
        month: month || undefined,
        period: period || undefined,
        kabupaten_id: kabupatenId || undefined,
        kecamatan_id: kecamatanId || undefined,
        search: search || undefined,
        per_page: perPage,
    };
    const exportQuery = new URLSearchParams(
        Object.entries(filterParams).flatMap(([key, value]) =>
            value === undefined ? [] : [[key, String(value)]],
        ),
    ).toString();

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get('/rekapitulasi-opt', filterParams, {
            preserveState: true,
            replace: true,
        });
    };

    const importFile = (file: File | null) => {
        if (!file) return;
        setFileError('');

        const formData = new FormData();
        formData.append('file', file);
        router.post('/rekapitulasi-opt/impor', formData, {
            forceFormData: true,
            preserveScroll: true,
            onError: (errors) => {
                setFileError(errors.file ?? 'Berkas gagal diimpor.');
            },
            onFinish: () => {
                if (fileInput.current) fileInput.current.value = '';
            },
        });
    };

    const rowCellClass =
        'border-r border-border/70 px-3 py-2.5 text-center text-xs text-foreground last:border-r-0';

    return (
        <>
            <Head title="Rekapitulasi Laporan OPT" />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pelaporan POPT"
                    title="Rekapitulasi Laporan OPT"
                    description="Rekap data luas serangan, perkembangan kondisi, dan pengendalian OPT berdasarkan periode dan wilayah."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline">
                                <a
                                    href={`/rekapitulasi-opt/ekspor?${exportQuery}`}
                                >
                                    <Download className="size-4" />
                                    Ekspor Excel
                                </a>
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => fileInput.current?.click()}
                            >
                                <Upload className="size-4" />
                                Impor Data
                            </Button>
                            <Button asChild>
                                <Link href="/rekapitulasi-opt/tambah">
                                    <Plus className="size-4" />
                                    Tambah Laporan
                                </Link>
                            </Button>
                        </div>
                    }
                />
                <input
                    ref={fileInput}
                    type="file"
                    accept=".xlsx,.csv"
                    className="hidden"
                    onChange={(event) =>
                        importFile(event.target.files?.[0] ?? null)
                    }
                />
                {fileError && (
                    <p
                        role="alert"
                        className="rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-xs text-danger"
                    >
                        {fileError}
                    </p>
                )}

                <SectionCard
                    title="Filter Rekap"
                    subtitle="Pilih periode dan wilayah untuk menyaring laporan tersimpan."
                    icon={<Bug className="size-4" />}
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6"
                    >
                        <NativeSelect
                            aria-label={t('common.year')}
                            value={year}
                            onChange={(event) => setYear(event.target.value)}
                        >
                            <option value="">{t('common.allYears')}</option>
                            {years.map((item) => (
                                <option key={item} value={item}>
                                    Tahun {item}
                                </option>
                            ))}
                        </NativeSelect>
                        <NativeSelect
                            aria-label={t('common.month')}
                            value={month}
                            onChange={(event) => setMonth(event.target.value)}
                        >
                            <option value="">{t('common.allMonths')}</option>
                            {months.map((item, index) => (
                                <option key={item} value={index + 1}>
                                    {item}
                                </option>
                            ))}
                        </NativeSelect>
                        <NativeSelect
                            aria-label={t('common.period')}
                            value={period}
                            onChange={(event) => setPeriod(event.target.value)}
                        >
                            <option value="">{t('common.allPeriods')}</option>
                            <option value="I">{t('common.periodI')}</option>
                            <option value="II">{t('common.periodII')}</option>
                        </NativeSelect>
                        {isAdmin && (
                            <NativeSelect
                                aria-label="Kabupaten"
                                value={kabupatenId}
                                onChange={(event) => {
                                    setKabupatenId(event.target.value);
                                    setKecamatanId('');
                                }}
                            >
                                <option value="">{t('common.allRegencies')}</option>
                                {kabupatenOptions.map((region) => (
                                    <option key={region.id} value={region.id}>
                                        {region.name}
                                    </option>
                                ))}
                            </NativeSelect>
                        )}
                        <NativeSelect
                            aria-label="Kecamatan"
                            value={kecamatanId}
                            onChange={(event) =>
                                setKecamatanId(event.target.value)
                            }
                        >
                            <option value="">{t('common.allDistricts')}</option>
                            {kecamatanOptions.map((region) => (
                                <option key={region.id} value={region.id}>
                                    {region.name}
                                </option>
                            ))}
                        </NativeSelect>
                        <div className="relative sm:col-span-2 lg:col-span-1">
                            <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground" />
                            <input
                                className={`${inputClass} pl-9`}
                                aria-label="Cari data"
                                placeholder="Cari desa, komoditas, OPT..."
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                            />
                        </div>
                        <div className="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-3 xl:col-span-6">
                            <Button type="submit" size="sm">
                                Terapkan Filter
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() => {
                                    setYear('');
                                    setMonth('');
                                    setPeriod('');
                                    setKabupatenId('');
                                    setKecamatanId('');
                                    setSearch('');
                                    router.get('/rekapitulasi-opt', {
                                        per_page: perPage,
                                    });
                                }}
                            >{t('common.reset')}</Button>
                            <Button asChild size="sm" variant="ghost">
                                <a href="/rekapitulasi-opt/templat-impor">
                                    <FileSpreadsheet className="size-4" />
                                    Unduh Templat Impor
                                </a>
                            </Button>
                        </div>
                    </form>
                </SectionCard>

                <SectionCard
                    title="Data Serangan OPT"
                    subtitle={`${reports.total} data · luas sesuai satuan pada laporan`}
                    actions={
                        <div className="flex items-center gap-2">
                            <label
                                htmlFor="per-page"
                                className="text-xs text-muted-foreground"
                            >
                                Baris per halaman
                            </label>
                            <NativeSelect
                                id="per-page"
                                className="w-24"
                                value={perPage}
                                onChange={(event) => {
                                    const nextPerPage = Number(
                                        event.target.value,
                                    );
                                    setPerPage(nextPerPage);
                                    router.get(
                                        '/rekapitulasi-opt',
                                        {
                                            ...filterParams,
                                            per_page: nextPerPage,
                                        },
                                        { preserveState: true, replace: true },
                                    );
                                }}
                            >
                                {[10, 25, 50, 100, 200].map((size) => (
                                    <option key={size} value={size}>
                                        {size}
                                    </option>
                                ))}
                            </NativeSelect>
                        </div>
                    }
                    bodyClassName="p-0"
                >
                    <p className="flex flex-wrap items-center gap-x-2 gap-y-1 px-4 pt-3 text-[11px] text-muted-foreground">
                        <MoveHorizontal
                            className="size-3.5 shrink-0"
                            aria-hidden="true"
                        />
                        <span>
                            Geser tabel horizontal untuk melihat seluruh kolom.
                        </span>
                        <span className="text-muted-foreground/80">
                            Urutan mengikuti data sumber; pengurutan belum
                            tersedia.
                        </span>
                    </p>
                    <div
                        role="region"
                        aria-label="Tabel rekapitulasi laporan OPT"
                        tabIndex={0}
                        className="max-h-[70vh] max-w-full overflow-auto focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <table className="min-w-[2200px] border-collapse text-left">
                            <thead className="sticky top-0 z-10 bg-background">
                                <tr>
                                    <GroupHeader
                                        title="Identitas Periode & Wilayah"
                                        count={isAdmin ? 6 : 5}
                                        className="bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                    />
                                    <GroupHeader
                                        title="Objek Pengamatan"
                                        count={6}
                                        className="bg-sky-50 text-sky-800 dark:bg-sky-950/60 dark:text-sky-200"
                                    />
                                    <GroupHeader
                                        title="Luas Sisa"
                                        count={7}
                                        className="bg-amber-50 text-amber-900 dark:bg-amber-950/50 dark:text-amber-200"
                                    />
                                    <GroupHeader
                                        title="Luas Tambah"
                                        count={5}
                                        className="bg-orange-50 text-orange-900 dark:bg-orange-950/50 dark:text-orange-200"
                                    />
                                    <GroupHeader
                                        title="Luas Keadaan"
                                        count={5}
                                        className="bg-emerald-50 text-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200"
                                    />
                                    <GroupHeader
                                        title="Luas Pengendalian"
                                        count={5}
                                        className="bg-violet-50 text-violet-900 dark:bg-violet-950/50 dark:text-violet-200"
                                    />
                                    <GroupHeader
                                        title="Dokumentasi"
                                        count={4}
                                        className="bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                    />
                                </tr>
                                <tr className="border-b border-border">
                                    <DataHeader>{t('common.year')}</DataHeader>
                                    <DataHeader>{t('common.month')}</DataHeader>
                                    <DataHeader>{t('common.period')}</DataHeader>
                                    {isAdmin && (
                                        <DataHeader>Kabupaten</DataHeader>
                                    )}
                                    <DataHeader>Kecamatan</DataHeader>
                                    <DataHeader>Desa</DataHeader>
                                    <DataHeader>Komoditi</DataHeader>
                                    <DataHeader>Varietas</DataHeader>
                                    <DataHeader>Umur Tanaman (Hari)</DataHeader>
                                    <DataHeader>Luas Tanam</DataHeader>
                                    <DataHeader>Satuan Luas</DataHeader>
                                    <DataHeader>Jenis OPT</DataHeader>
                                    {previousLabels.map((label) => (
                                        <DataHeader key={`previous-${label}`}>
                                            {label}
                                        </DataHeader>
                                    ))}
                                    {addedLabels.map((label) => (
                                        <DataHeader key={`added-${label}`}>
                                            {label}
                                        </DataHeader>
                                    ))}
                                    {currentLabels.map((label) => (
                                        <DataHeader key={`current-${label}`}>
                                            {label}
                                        </DataHeader>
                                    ))}
                                    {controlLabels.map((label) => (
                                        <DataHeader key={`control-${label}`}>
                                            {label}
                                        </DataHeader>
                                    ))}
                                    <DataHeader>Foto</DataHeader>
                                    <DataHeader>
                                        Geotagging (Koordinat)
                                    </DataHeader>
                                    <DataHeader>Status Verifikasi</DataHeader>
                                    <DataHeader>Tindakan</DataHeader>
                                    <DataHeader>Kegiatan Terkait</DataHeader>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((record) => (
                                    <tr
                                        key={record.id}
                                        className="border-b border-border/70 transition-colors hover:bg-muted/30"
                                    >
                                        <td className={rowCellClass}>
                                            {record.year}
                                        </td>
                                        <td
                                            className={`${rowCellClass} text-left`}
                                        >
                                            {record.month}
                                        </td>
                                        <td className={rowCellClass}>
                                            <span className="rounded-full bg-muted px-2 py-0.5 font-semibold">
                                                {record.period}
                                            </span>
                                        </td>
                                        {isAdmin && (
                                            <td
                                                className={`${rowCellClass} text-left`}
                                            >
                                                {record.kabupaten}
                                            </td>
                                        )}
                                        <td
                                            className={`${rowCellClass} text-left`}
                                        >
                                            {record.kecamatan}
                                        </td>
                                        <td
                                            className={`${rowCellClass} text-left`}
                                        >
                                            {record.desa}
                                        </td>
                                        <td
                                            className={`${rowCellClass} text-left font-medium`}
                                        >
                                            {record.commodity}
                                        </td>
                                        <td
                                            className={`${rowCellClass} text-left`}
                                        >
                                            {record.variety || '-'}
                                        </td>
                                        <td className={rowCellClass}>
                                            {record.plantAge ?? '-'}
                                        </td>
                                        <td className={rowCellClass}>
                                            <AreaValue
                                                value={record.plantingArea}
                                            />
                                        </td>
                                        <td className={rowCellClass}>
                                            {record.areaUnit}
                                        </td>
                                        <td
                                            className={`${rowCellClass} text-left font-medium`}
                                        >
                                            {record.opt}
                                        </td>
                                        {record.previous.map((value, index) => (
                                            <td
                                                key={`previous-${index}`}
                                                className={rowCellClass}
                                            >
                                                <AreaValue value={value} />
                                            </td>
                                        ))}
                                        {record.added.map((value, index) => (
                                            <td
                                                key={`added-${index}`}
                                                className={rowCellClass}
                                            >
                                                <AreaValue value={value} />
                                            </td>
                                        ))}
                                        {record.current.map((value, index) => (
                                            <td
                                                key={`current-${index}`}
                                                className={rowCellClass}
                                            >
                                                <AreaValue value={value} />
                                            </td>
                                        ))}
                                        {record.control.map((value, index) => (
                                            <td
                                                key={`control-${index}`}
                                                className={rowCellClass}
                                            >
                                                <AreaValue value={value} />
                                            </td>
                                        ))}
                                        <td className={rowCellClass}>
                                            <span className="inline-flex items-center gap-1 whitespace-nowrap text-sky-700 dark:text-sky-300">
                                                <ImageIcon className="size-3.5" />{' '}
                                                {record.photos} foto
                                            </span>
                                        </td>
                                        <td
                                            className={`${rowCellClass} whitespace-nowrap`}
                                        >
                                            <span className="inline-flex items-center gap-1 text-muted-foreground">
                                                <MapPin className="size-3.5 shrink-0" />{' '}
                                                {record.coordinates}
                                            </span>
                                        </td>
                                        <td className={rowCellClass}>
                                            <span
                                                className={`rounded-full px-2 py-1 text-[10px] font-semibold ${
                                                    record.verificationStatus ===
                                                    'terverifikasi'
                                                        ? 'bg-success/10 text-success'
                                                        : 'bg-warning/10 text-warning'
                                                }`}
                                            >
                                                {record.verificationStatus ===
                                                'terverifikasi'
                                                    ? 'Terverifikasi'
                                                    : 'Menunggu'}
                                            </span>
                                            {record.verifiedBy && (
                                                <span className="mt-1 block text-[10px] text-muted-foreground">
                                                    {record.verifiedBy}
                                                </span>
                                            )}
                                        </td>
                                        <td className={rowCellClass}>
                                            {record.canVerify ? (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        router.patch(
                                                            `/rekapitulasi-opt/${record.id}/verifikasi`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    <BadgeCheck className="size-3.5" />
                                                    Verifikasi
                                                </Button>
                                            ) : (
                                                '-'
                                            )}
                                        </td>
                                        <td className={rowCellClass}>
                                            {record.activityCount > 0 ? (
                                                <Link
                                                    href="/dokumentasi-kegiatan"
                                                    className="text-xs font-medium text-emerald-700 underline"
                                                >
                                                    {record.activityCount}{' '}
                                                    kegiatan
                                                </Link>
                                            ) : (
                                                '-'
                                            )}
                                        </td>
                                    </tr>
                                ))}
                                {rows.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={isAdmin ? 38 : 37}
                                            className="px-6 py-12 text-center text-sm text-muted-foreground"
                                        >
                                            Belum ada laporan yang sesuai dengan
                                            filter.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <div className="border-t border-border px-4 py-3 text-[11px] text-muted-foreground">
                        Laporan baru menunggu pemeriksaan oleh Pemeriksa Laporan
                        atau Super Admin.
                    </div>
                    <Pagination paginator={reports} />
                </SectionCard>
            </div>
        </>
    );
}

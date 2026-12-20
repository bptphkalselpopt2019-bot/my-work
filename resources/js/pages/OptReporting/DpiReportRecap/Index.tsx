import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Download,
    BadgeCheck,
    FileSpreadsheet,
    MoveHorizontal,
    Plus,
    Search,
    Upload,
    CloudRain,
} from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { inputClass, NativeSelect } from '@/components/sim/form';
import { Button } from '@/components/ui/button';
import { Pagination, type Paginator } from '@/components/sim/pagination';

import { useI18n } from '@/hooks/use-i18n';
type Report = {
    id: number;
    hazardType: string;
    hazardLabel: string;
    eventCode: string;
    year: number;
    month: string;
    period: 'I' | 'II';
    kabupaten: string;
    kecamatan: string;
    desa: string;
    commodity: string;
    variety: string;
    plantAge: number | null;
    plantingArea: number;
    areaUnit: string;
    previous: Record<string, number>;
    remaining: Record<string, number>;
    added: Record<string, number>;
    current: Record<string, number>;
    mitigationMethods: string[];
    mitigationNotes: string | null;
    photos: number;
    coordinates: string;
    verificationStatus: 'belum_diverifikasi' | 'terverifikasi';
    verifiedBy: string | null;
    canVerify: boolean;
    activityCount: number;
};

type Region = {
    id: number;
    parent_id: number | null;
    level: string;
    name: string;
};
type Props = {
    reports: Paginator<Report>;
    hazardType: 'banjir' | 'kekeringan' | 'kebakaran';
    hazardLabel: string;
    regions: Region[];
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
const droughtColumns = [
    { source: 'remaining', key: 'ringan', label: 'Sisa Ringan' },
    { source: 'remaining', key: 'sedang', label: 'Sisa Sedang' },
    { source: 'remaining', key: 'berat', label: 'Sisa Berat' },
    { source: 'remaining', key: 'puso', label: 'Sisa Puso' },
    { source: 'remaining', key: 'terkendali', label: 'Terkendali' },
    { source: 'remaining', key: 'panen', label: 'Panen' },
    { source: 'added', key: 'ringan', label: 'Tambah Ringan' },
    { source: 'added', key: 'sedang', label: 'Tambah Sedang' },
    { source: 'added', key: 'berat', label: 'Tambah Berat' },
    { source: 'added', key: 'puso', label: 'Tambah Puso' },
    { source: 'current', key: 'ringan', label: 'Keadaan Ringan' },
    { source: 'current', key: 'sedang', label: 'Keadaan Sedang' },
    { source: 'current', key: 'berat', label: 'Keadaan Berat' },
    { source: 'current', key: 'puso', label: 'Keadaan Puso' },
];
const simpleColumns = [
    { source: 'remaining', key: 'terkena', label: 'Sisa Terkena' },
    { source: 'remaining', key: 'puso', label: 'Sisa Puso (Bencana)' },
    { source: 'remaining', key: 'surut', label: 'Surut' },
    { source: 'added', key: 'terkena', label: 'Tambah Terkena' },
    { source: 'added', key: 'puso', label: 'Tambah Puso (Bencana)' },
    { source: 'current', key: 'terkena', label: 'Keadaan Terkena' },
    { source: 'current', key: 'puso', label: 'Keadaan Puso (Bencana)' },
];

function Area({ value, unit }: { value?: number; unit: string }) {
    return (
        <span className="tabular-nums">
            {Number(value ?? 0).toLocaleString('id-ID', {
                maximumFractionDigits: 2,
            })}{' '}
            {unit}
        </span>
    );
}

export default function DpiReportRecapIndex({
    reports,
    hazardType,
    hazardLabel,
    regions,
    years,
    filters,
}: Props) {
    const { t } = useI18n();
    const user = usePage().props.auth.user;
    const fileRef = useRef<HTMLInputElement>(null);
    const [fileError, setFileError] = useState('');
    const [year, setYear] = useState(String(filters.year ?? ''));
    const [month, setMonth] = useState(String(filters.month ?? ''));
    const [period, setPeriod] = useState(filters.period);
    const [kabupatenId, setKabupatenId] = useState(
        String(filters.kabupaten_id ?? ''),
    );
    const [kecamatanId, setKecamatanId] = useState(
        String(filters.kecamatan_id ?? ''),
    );
    const [search, setSearch] = useState(filters.search);
    const [perPage, setPerPage] = useState(String(filters.per_page ?? 25));
    const isAdmin = user.role === 'admin';
    const basePath = `/rekapitulasi-dpi/${hazardType}`;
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
            value ? [[key, String(value)]] : [],
        ),
    ).toString();
    const kabupatenOptions = regions.filter(
        (region) => region.level === 'kabupaten',
    );
    const kecamatanOptions = regions.filter(
        (region) =>
            region.level === 'kecamatan' &&
            (!kabupatenId || String(region.parent_id) === kabupatenId),
    );
    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(basePath, filterParams, {
            preserveState: true,
            replace: true,
        });
    };
    const importFile = (file?: File) => {
        if (!file) return;
        setFileError('');
        const data = new FormData();
        data.append('file', file);
        router.post(`${basePath}/impor`, data, {
            forceFormData: true,
            preserveScroll: true,
            onError: (errors) =>
                setFileError(errors.file ?? 'Berkas gagal diimpor.'),
            onFinish: () => {
                if (fileRef.current) fileRef.current.value = '';
            },
        });
    };
    const impactColumns =
        hazardType === 'kekeringan' ? droughtColumns : simpleColumns;

    return (
        <>
            <Head title={`Rekap ${hazardLabel}`} />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pelaporan POPT"
                    title={`Rekap Laporan ${hazardLabel}`}
                    description={`Rekap perkembangan kejadian ${hazardLabel.toLocaleLowerCase()} beserta kondisi sisa, tambahan, keadaan akhir, dan upaya penanggulangannya.`}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline">
                                <a href={`${basePath}/ekspor?${exportQuery}`}>
                                    <Download className="size-4" />
                                    Ekspor Excel
                                </a>
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => fileRef.current?.click()}
                            >
                                <Upload className="size-4" />
                                Impor Data
                            </Button>
                            <Button asChild>
                                <Link href={`${basePath}/tambah`}>
                                    <Plus className="size-4" />
                                    Tambah Laporan
                                </Link>
                            </Button>
                        </div>
                    }
                />
                <input
                    ref={fileRef}
                    type="file"
                    accept=".xlsx,.csv"
                    className="hidden"
                    onChange={(event) => importFile(event.target.files?.[0])}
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
                    title={`Filter Rekap ${hazardLabel}`}
                    subtitle="Pilih periode atau wilayah untuk menyaring laporan."
                    icon={<CloudRain className="size-4" />}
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
                                    {item}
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
                                {kabupatenOptions.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.name}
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
                            {kecamatanOptions.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.name}
                                </option>
                            ))}
                        </NativeSelect>
                        <div className="relative sm:col-span-2 lg:col-span-1">
                            <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground" />
                            <input
                                className={`${inputClass} pl-9`}
                                aria-label="Cari data"
                                placeholder="Cari desa, komoditas, ID kejadian..."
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
                                    router.get(basePath, {
                                        per_page: perPage,
                                    });
                                }}
                            >{t('common.reset')}</Button>
                            <Button asChild size="sm" variant="ghost">
                                <a href={`${basePath}/templat-impor`}>
                                    <FileSpreadsheet className="size-4" />
                                    Unduh Templat Impor
                                </a>
                            </Button>
                        </div>
                    </form>
                </SectionCard>
                <SectionCard
                    title="Data Laporan Bencana"
                    subtitle={`${reports.total} laporan · satuan mengikuti laporan`}
                    actions={
                        <div className="flex items-center gap-2">
                            <label
                                htmlFor="dpi-per-page"
                                className="text-xs text-muted-foreground"
                            >
                                Baris per halaman
                            </label>
                            <NativeSelect
                                id="dpi-per-page"
                                className="w-24"
                                value={perPage}
                                onChange={(event) => {
                                    setPerPage(event.target.value);
                                    router.get(
                                        basePath,
                                        {
                                            ...filterParams,
                                            per_page: event.target.value,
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
                        aria-label={`Tabel rekapitulasi DPI ${hazardLabel}`}
                        tabIndex={0}
                        className="max-h-[70vh] max-w-full overflow-auto focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <table className="min-w-[2200px] border-collapse text-left">
                            <thead className="sticky top-0 z-10 bg-background">
                                <tr className="border-b border-border">
                                    {[
                                        'Jenis Bencana',
                                        'ID Kejadian',
                                        'Tahun',
                                        'Bulan',
                                        'Periode',
                                        ...(isAdmin ? ['Kabupaten'] : []),
                                        'Kecamatan',
                                        'Desa',
                                        'Komoditi',
                                        'Varietas',
                                        'Umur (Hari)',
                                        'Luas Tanam',
                                        'Satuan',
                                        ...impactColumns.map(
                                            (column) => column.label,
                                        ),
                                        'Upaya Penanggulangan',
                                        'Foto',
                                        'Koordinat',
                                        'Status Verifikasi',
                                        'Tindakan',
                                        'Kegiatan Terkait',
                                    ].map((heading, index) => (
                                        <th
                                            key={`${heading}-${index}`}
                                            className="min-w-24 border-r border-border bg-muted px-3 py-2 text-center text-[10px] font-semibold text-muted-foreground"
                                        >
                                            {heading}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {reports.data.map((record) => {
                                    return (
                                        <tr
                                            key={record.id}
                                            className="border-b border-border/70 hover:bg-muted/30"
                                        >
                                            {[
                                                record.hazardLabel,
                                                record.eventCode,
                                                record.year,
                                                record.month,
                                                record.period,
                                                ...(isAdmin
                                                    ? [record.kabupaten]
                                                    : []),
                                                record.kecamatan,
                                                record.desa,
                                                record.commodity,
                                                record.variety || '-',
                                                record.plantAge ?? '-',
                                                record.plantingArea,
                                                record.areaUnit,
                                            ].map((cell, index) => (
                                                <td
                                                    key={`identity-${index}`}
                                                    className="border-r border-border/70 px-3 py-2.5 text-center text-xs"
                                                >
                                                    {cell}
                                                </td>
                                            ))}
                                            {impactColumns.map(
                                                (column, index) => {
                                                    const supported =
                                                        column.source ===
                                                            'remaining' ||
                                                        column.source ===
                                                            'added' ||
                                                        column.source ===
                                                            'current';
                                                    const value =
                                                        record.hazardType ===
                                                        'kekeringan'
                                                            ? droughtColumns.includes(
                                                                  column,
                                                              )
                                                                ? record[
                                                                      column.source as
                                                                          | 'remaining'
                                                                          | 'added'
                                                                          | 'current'
                                                                  ][column.key]
                                                                : undefined
                                                            : simpleColumns.includes(
                                                                    column,
                                                                )
                                                              ? record[
                                                                    column.source as
                                                                        | 'remaining'
                                                                        | 'added'
                                                                        | 'current'
                                                                ][column.key]
                                                              : undefined;
                                                    return (
                                                        <td
                                                            key={`area-${index}`}
                                                            className="border-r border-border/70 px-3 py-2.5 text-center text-xs"
                                                        >
                                                            {supported &&
                                                            value !==
                                                                undefined ? (
                                                                <Area
                                                                    value={
                                                                        value
                                                                    }
                                                                    unit={
                                                                        record.areaUnit
                                                                    }
                                                                />
                                                            ) : (
                                                                '-'
                                                            )}
                                                        </td>
                                                    );
                                                },
                                            )}
                                            <td className="max-w-64 border-r border-border/70 px-3 py-2.5 text-xs">
                                                {record.mitigationMethods.join(
                                                    ', ',
                                                ) || '-'}
                                                {record.mitigationNotes && (
                                                    <p className="mt-1 text-muted-foreground">
                                                        {record.mitigationNotes}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="border-r border-border/70 px-3 py-2.5 text-center text-xs">
                                                {record.photos} foto
                                            </td>
                                            <td className="border-r border-border/70 px-3 py-2.5 text-center text-xs">
                                                {record.coordinates || '-'}
                                            </td>
                                            <td className="border-r border-border/70 px-3 py-2.5 text-center text-xs">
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
                                            <td className="border-r border-border/70 px-3 py-2.5 text-center text-xs">
                                                {record.canVerify ? (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            router.patch(
                                                                `/rekapitulasi-dpi/${record.id}/verifikasi`,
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
                                            <td className="border-r border-border/70 px-3 py-2.5 text-center text-xs">
                                                {record.activityCount > 0 ? (
                                                    <Link
                                                        href="/dokumentasi-kegiatan"
                                                        className="font-medium text-emerald-700 underline"
                                                    >
                                                        {record.activityCount}{' '}
                                                        kegiatan
                                                    </Link>
                                                ) : (
                                                    '-'
                                                )}
                                            </td>
                                        </tr>
                                    );
                                })}
                                {reports.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={33}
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
                        Keadaan akhir dihitung dari sisa periode sebelumnya dan
                        tambahan periode berjalan. Verifikasi laporan periode
                        dilakukan berurutan agar rekonsiliasi tetap konsisten.
                    </div>
                    <Pagination paginator={reports} />
                </SectionCard>
            </div>
        </>
    );
}

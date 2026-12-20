import { Head, router } from '@inertiajs/react';
import { BarChart3, Filter } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { inputClass, NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import { formatArea } from '@/lib/opt-area';
import type { OptAreaFilters, RecapProps } from '@/types/opt-area';

import { useI18n } from '@/hooks/use-i18n';
const TOTAL_COLUMNS = [
    { key: 'luas_serangan', label: 'Luas Serangan' },
    { key: 'luas_tambah_serangan', label: 'Tambah Serangan' },
    { key: 'luas_terkendali', label: 'Terkendali' },
    { key: 'luas_panen', label: 'Panen' },
    { key: 'luas_pengendalian', label: 'Pengendalian' },
    { key: 'luas_kerusakan', label: 'Kerusakan' },
    { key: 'luas_keadaan_akhir', label: 'Keadaan Akhir' },
] as const;

export default function OptAreaRecap({
    rows,
    totalsByUnit,
    filters: initial,
    groupBy,
    groupOptions,
    master,
    stats,
}: RecapProps) {
    const { t } = useI18n();
    const [filters, setFilters] = useState<OptAreaFilters>({
        ...initial,
        group_by: groupBy,
    });
    const regions = master.regions ?? [];
    const kabupatenOptions = regions.filter((item) => item.level === 'kabupaten');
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

    const query = Object.fromEntries(
        Object.entries(filters).filter(
            ([key, value]) => value !== '' && key !== 'sort' && key !== 'direction',
        ),
    );
    const exportQuery = new URLSearchParams(query).toString();

    const setFilter = (key: string, value: string) => {
        setFilters((current) => {
            const next = { ...current, [key]: value };

            if (key === 'kabupaten_id') {
                next.kecamatan_id = '';
                next.desa_id = '';
            }

            if (key === 'kecamatan_id') {
                next.desa_id = '';
            }

            return next;
        });
    };

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get('/pendataan-opt/rekapitulasi', query, {
            preserveState: true,
            replace: true,
        });
    };

    return (
        <>
            <Head title="Rekapitulasi Pendataan Luas OPT" />
            <div className="mx-auto w-full max-w-[1600px] space-y-5">
                <PageHeader
                    backHref="/pendataan-opt"
                    backLabel="Kembali ke daftar"
                    eyebrow="Pelaporan POPT"
                    title="Rekapitulasi Pendataan Luas OPT"
                    description="Total luas serangan dan pengendalian dikelompokkan menurut wilayah, waktu, kategori, komoditas, atau jenis OPT. Data dengan satuan berbeda tidak digabungkan."
                    actions={
                        <Button variant="outline" asChild>
                            <a href={`/pendataan-opt/ekspor?${exportQuery}`}>
                                Ekspor Data Terfilter
                            </a>
                        </Button>
                    }
                />

                <SectionCard
                    title="Filter Rekapitulasi"
                    subtitle="Pilih cakupan data dan dasar pengelompokan."
                    icon={<Filter className="size-4" />}
                >
                    <form onSubmit={applyFilters} className="space-y-3">
                        <div className="grid gap-3 md:grid-cols-3 xl:grid-cols-5">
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
                                {(master.commodities ?? []).map((item) => (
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
                                {(master.optTargets ?? []).map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.name}
                                    </option>
                                ))}
                            </NativeSelect>
                            <NativeSelect
                                value={filters.group_by ?? groupBy}
                                onChange={(event) =>
                                    setFilter('group_by', event.target.value)
                                }
                            >
                                {Object.entries(groupOptions).map(([value, label]) => (
                                    <option key={value} value={value}>
                                        {label}
                                    </option>
                                ))}
                            </NativeSelect>
                            <input
                                className={inputClass}
                                placeholder="Cari wilayah/komoditas/OPT…"
                                value={filters.search ?? ''}
                                onChange={(event) =>
                                    setFilter('search', event.target.value)
                                }
                            />
                        </div>
                        <div className="flex justify-end">
                            <Button type="submit" size="sm">
                                Tampilkan Rekapitulasi
                            </Button>
                        </div>
                    </form>
                </SectionCard>

                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <SectionCard title="Data Diolah" bodyClassName="p-4">
                        <p className="text-2xl font-bold tabular-nums">{stats.records}</p>
                        <p className="text-xs text-muted-foreground">record pendataan</p>
                    </SectionCard>
                    <SectionCard title="Kelompok" bodyClassName="p-4">
                        <p className="text-2xl font-bold tabular-nums">{stats.groups}</p>
                        <p className="text-xs text-muted-foreground">baris rekapitulasi</p>
                    </SectionCard>
                    {totalsByUnit.map((total) => (
                        <SectionCard
                            key={total.satuan}
                            title={`Total Serangan (${total.satuan})`}
                            bodyClassName="p-4"
                        >
                            <p className="text-2xl font-bold tabular-nums">
                                {formatArea(total.luas_serangan)}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {total.records} record · satuan {total.satuan}
                            </p>
                        </SectionCard>
                    ))}
                </div>

                <SectionCard
                    title="Tabel Rekapitulasi"
                    subtitle={`Dikelompokkan menurut ${groupOptions[groupBy] ?? groupBy}. Total per satuan ditampilkan terpisah.`}
                    icon={<BarChart3 className="size-4" />}
                    bodyClassName="p-0"
                >
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[1400px] border-collapse text-sm">
                            <thead className="bg-muted/60 text-[11px] uppercase tracking-wide text-muted-foreground">
                                <tr>
                                    <th className="w-64 border-b border-border px-3 py-2 text-left">
                                        {groupOptions[groupBy] ?? 'Kelompok'}
                                    </th>
                                    <th className="w-20 border-b border-border px-3 py-2 text-center">{t('common.unit')}</th>
                                    <th className="w-20 border-b border-border px-3 py-2 text-center">Record</th>
                                    {TOTAL_COLUMNS.map((column) => (
                                        <th
                                            key={column.key}
                                            className="min-w-32 border-b border-border px-3 py-2 text-right"
                                        >
                                            {column.label}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {rows.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={TOTAL_COLUMNS.length + 3}
                                            className="px-4 py-12 text-center text-sm text-muted-foreground"
                                        >
                                            Tidak ada data untuk filter yang dipilih.
                                        </td>
                                    </tr>
                                ) : (
                                    rows.map((row) => (
                                        <tr key={row.key} className="hover:bg-muted/40">
                                            <td className="border-b border-border/60 px-3 py-2.5 font-medium">
                                                {row.label}
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5 text-center text-xs">
                                                {row.satuan}
                                            </td>
                                            <td className="border-b border-border/60 px-3 py-2.5 text-center text-xs tabular-nums">
                                                {row.records}
                                            </td>
                                            {TOTAL_COLUMNS.map((column) => (
                                                <td
                                                    key={column.key}
                                                    className="border-b border-border/60 px-3 py-2.5 text-right tabular-nums"
                                                >
                                                    {formatArea(row[column.key])}
                                                </td>
                                            ))}
                                        </tr>
                                    ))
                                )}
                            </tbody>
                            {totalsByUnit.length > 0 ? (
                                <tfoot className="bg-muted/40 font-semibold">
                                    {totalsByUnit.map((total) => (
                                        <tr key={total.satuan}>
                                            <td className="border-t border-border px-3 py-2.5">
                                                TOTAL ({total.satuan})
                                            </td>
                                            <td className="border-t border-border px-3 py-2.5 text-center text-xs">
                                                {total.satuan}
                                            </td>
                                            <td className="border-t border-border px-3 py-2.5 text-center text-xs tabular-nums">
                                                {total.records}
                                            </td>
                                            {TOTAL_COLUMNS.map((column) => (
                                                <td
                                                    key={column.key}
                                                    className="border-t border-border px-3 py-2.5 text-right tabular-nums"
                                                >
                                                    {formatArea(total[column.key])}
                                                </td>
                                            ))}
                                        </tr>
                                    ))}
                                </tfoot>
                            ) : null}
                        </table>
                    </div>
                </SectionCard>
            </div>
        </>
    );
}

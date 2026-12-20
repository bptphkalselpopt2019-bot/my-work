import { Head, Link, router } from '@inertiajs/react';
import { ClipboardCheck, FileText } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { inputClass, NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';

import { useI18n } from '@/hooks/use-i18n';
type PeriodSummary = {
    year: number;
    month: number;
    monthLabel: string;
    period: 'I' | 'II';
    optTotal: number;
    dpiTotal: number;
    pendingTotal: number;
};

type Props = {
    periods: Paginator<PeriodSummary>;
    filters: {
        year: string | number;
        month: string | number;
        period: string;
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

export default function PeriodReportingIndex({ periods, filters }: Props) {
    const { t } = useI18n();
    const [year, setYear] = useState(String(filters.year));
    const [month, setMonth] = useState(String(filters.month));
    const [period, setPeriod] = useState(filters.period);

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/laporan-periode',
            {
                year: year || undefined,
                month: month || undefined,
                period: period || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Pelaporan Periode I dan II" />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pelaporan POPT"
                    title="Pelaporan Periode I dan II"
                    description="Pantau laporan OPT dan DPI yang telah tersimpan, status pemeriksaan, serta kelengkapan data per periode."
                />

                <div className="grid gap-3 md:grid-cols-2">
                    <Link
                        href="/rekapitulasi-opt"
                        className="flex items-center gap-3 rounded-lg border border-border bg-card p-4 transition-colors hover:bg-muted/50"
                    >
                        <span className="flex size-10 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800">
                            <FileText className="size-5" />
                        </span>
                        <span>
                            <span className="block font-semibold">
                                Rekapitulasi Serangan OPT
                            </span>
                            <span className="text-xs text-muted-foreground">
                                Buka data, filter, dan input laporan OPT
                            </span>
                        </span>
                    </Link>
                    <Link
                        href="/rekapitulasi-dpi"
                        className="flex items-center gap-3 rounded-lg border border-border bg-card p-4 transition-colors hover:bg-muted/50"
                    >
                        <span className="flex size-10 items-center justify-center rounded-lg bg-sky-100 text-sky-800">
                            <FileText className="size-5" />
                        </span>
                        <span>
                            <span className="block font-semibold">
                                Rekapitulasi DPI
                            </span>
                            <span className="text-xs text-muted-foreground">
                                Banjir, kekeringan, dan kebakaran
                            </span>
                        </span>
                    </Link>
                </div>

                <SectionCard
                    title="Ringkasan Periode Tersimpan"
                    subtitle={`${periods.total} periode pelaporan ditemukan`}
                    icon={<ClipboardCheck className="size-4" />}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-2 border-b border-border p-4 sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <input
                            type="number"
                            min="2000"
                            max="2100"
                            aria-label={t('common.year')}
                            placeholder={t('common.allYears')}
                            className={inputClass}
                            value={year}
                            onChange={(event) => setYear(event.target.value)}
                        />
                        <NativeSelect
                            aria-label={t('common.month')}
                            value={month}
                            onChange={(event) => setMonth(event.target.value)}
                        >
                            <option value="">{t('common.allMonths')}</option>
                            {months.map((label, index) => (
                                <option key={label} value={index + 1}>
                                    {label}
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
                        <div className="flex gap-2">
                            <Button type="submit">{t('common.filter')}</Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    setYear('');
                                    setMonth('');
                                    setPeriod('');
                                    router.get('/laporan-periode');
                                }}
                            >{t('common.reset')}</Button>
                        </div>
                    </form>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-190 text-left text-sm">
                            <thead className="bg-muted/50 text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">{t('common.year')}</th>
                                    <th className="px-4 py-3">{t('common.month')}</th>
                                    <th className="px-4 py-3">{t('common.period')}</th>
                                    <th className="px-4 py-3">Laporan OPT</th>
                                    <th className="px-4 py-3">Laporan DPI</th>
                                    <th className="px-4 py-3">
                                        Menunggu Verifikasi
                                    </th>
                                    <th className="px-4 py-3">Tautan</th>
                                </tr>
                            </thead>
                            <tbody>
                                {periods.data.map((item) => {
                                    const query = {
                                        year: item.year,
                                        month: item.month,
                                        period: item.period,
                                    };

                                    return (
                                        <tr
                                            key={`${item.year}-${item.month}-${item.period}`}
                                            className="border-t border-border"
                                        >
                                            <td className="px-4 py-3">
                                                {item.year}
                                            </td>
                                            <td className="px-4 py-3">
                                                {item.monthLabel}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span className="rounded-full bg-muted px-2 py-1 text-xs font-semibold">
                                                    {item.period}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 tabular-nums">
                                                {item.optTotal}
                                            </td>
                                            <td className="px-4 py-3 tabular-nums">
                                                {item.dpiTotal}
                                            </td>
                                            <td className="px-4 py-3">
                                                {item.pendingTotal > 0 ? (
                                                    <span className="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800">
                                                        {item.pendingTotal}{' '}
                                                        laporan
                                                    </span>
                                                ) : (
                                                    <span className="text-emerald-700">
                                                        Lengkap
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex gap-2">
                                                    {item.optTotal > 0 && (
                                                        <Link
                                                            className="text-xs font-medium text-emerald-700 underline"
                                                            href={`/rekapitulasi-opt?year=${query.year}&month=${query.month}&period=${query.period}`}
                                                        >
                                                            OPT
                                                        </Link>
                                                    )}
                                                    {item.dpiTotal > 0 && (
                                                        <Link
                                                            className="text-xs font-medium text-sky-700 underline"
                                                            href={`/rekapitulasi-dpi/banjir?year=${query.year}&month=${query.month}&period=${query.period}`}
                                                        >
                                                            DPI
                                                        </Link>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                                {periods.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="px-4 py-10 text-center text-muted-foreground"
                                        >
                                            Belum ada laporan periode tersimpan.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination paginator={periods} />
                </SectionCard>
            </div>
        </>
    );
}

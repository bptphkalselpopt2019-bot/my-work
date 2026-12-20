import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarClock,
    ClipboardCheck,
    Search,
    ShieldCheck,
    Wrench,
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
type LatestAssessment = {
    type_label: string;
    evaluation_label: string;
    performed_on: string | null;
};
type Equipment = {
    id: number;
    code: string;
    name: string;
    serial_number: string | null;
    status: string;
    status_label: string;
    suitability_status: string;
    suitability_status_label: string;
    last_calibrated_on: string | null;
    next_calibration_on: string | null;
    last_interim_check_on: string | null;
    next_interim_check_on: string | null;
    calibration_due: boolean;
    interim_check_due: boolean;
    latest_assessment: LatestAssessment | null;
};
type Props = {
    equipment: Paginator<Equipment>;
    filters: { search: string; status: string };
    suitabilityStatuses: Record<string, string>;
    stats: {
        total: number;
        calibration_due: number;
        interim_check_due: number;
        not_suitable: number;
    };
};

export default function EquipmentCalibrationsIndex({
    equipment,
    filters,
    suitabilityStatuses,
    stats,
}: Props) {
    const { t } = useI18n();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/iso-17025/kalibrasi',
            { search: search || undefined, status: status || undefined },
            { preserveState: true, replace: true },
        );
    };
    const columns: Column<Equipment>[] = [
        {
            key: 'equipment',
            label: 'Peralatan',
            render: (row) => (
                <div className="min-w-48">
                    <Link
                        href={`/iso-17025/peralatan/${row.id}`}
                        className="font-semibold hover:text-emerald-700"
                    >
                        {row.name}
                    </Link>
                    <p className="text-[11px] text-muted-foreground">
                        {row.code} · {row.serial_number || 'Tanpa nomor seri'}
                    </p>
                </div>
            ),
        },
        {
            key: 'calibration',
            label: 'Jadwal Kalibrasi',
            render: (row) => (
                <div
                    className={`text-xs ${row.calibration_due ? 'font-semibold text-amber-700' : ''}`}
                >
                    {date(row.next_calibration_on)}
                    {row.calibration_due && (
                        <p className="mt-1">{t('common.needsFollowUp')}</p>
                    )}
                </div>
            ),
        },
        {
            key: 'interim',
            label: 'Pengecekan Antara',
            render: (row) => (
                <div
                    className={`text-xs ${row.interim_check_due ? 'font-semibold text-amber-700' : ''}`}
                >
                    {date(row.next_interim_check_on)}
                    {row.interim_check_due && (
                        <p className="mt-1">{t('common.needsFollowUp')}</p>
                    )}
                </div>
            ),
        },
        {
            key: 'assessment',
            label: 'Evaluasi Terakhir',
            render: (row) => (
                <span className="text-xs">
                    {row.latest_assessment
                        ? `${row.latest_assessment.type_label} · ${date(row.latest_assessment.performed_on)} · ${row.latest_assessment.evaluation_label}`
                        : 'Belum dievaluasi'}
                </span>
            ),
        },
        {
            key: 'suitability',
            label: 'Kelayakan',
            render: (row) => (
                <StatusBadge
                    value={row.suitability_status}
                    label={row.suitability_status_label}
                />
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <Button asChild size="sm" variant="outline" className="h-8">
                    <Link href={`/iso-17025/peralatan/${row.id}`}>{t('common.manage')}</Link>
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title="Kalibrasi & Pengecekan Antara" />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Manajemen Mutu"
                    title="Kalibrasi & Pengecekan Antara"
                    description="Pantau jadwal, sertifikat, hasil evaluasi, dan kelayakan seluruh peralatan laboratorium."
                    actions={
                        <Button asChild size="sm" variant="outline">
                            <Link href="/iso-17025/peralatan">
                                <Wrench className="size-4" /> Master Peralatan
                            </Link>
                        </Button>
                    }
                />
                <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                    <StatCard
                        label="Total Peralatan"
                        value={String(stats.total)}
                        icon={Wrench}
                        tone="slate"
                    />
                    <StatCard
                        label="Kalibrasi ≤ 30 Hari"
                        value={String(stats.calibration_due)}
                        icon={CalendarClock}
                        tone="amber"
                    />
                    <StatCard
                        label="Pengecekan ≤ 30 Hari"
                        value={String(stats.interim_check_due)}
                        icon={ClipboardCheck}
                        tone="amber"
                    />
                    <StatCard
                        label="Tidak Layak"
                        value={String(stats.not_suitable)}
                        icon={ShieldCheck}
                        tone="rose"
                    />
                </div>
                <SectionCard
                    title="Jadwal dan Status Kelayakan"
                    subtitle={`${equipment.total} peralatan`}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-[minmax(220px,1fr)_220px_auto]"
                    >
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Cari kode, nama, atau nomor seri..."
                                className={`${inputClass} pl-9`}
                                aria-label="Cari peralatan"
                            />
                        </div>
                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            aria-label="Filter kelayakan"
                        >
                            <option value="">{t('common.allEligibility')}</option>
                            {Object.entries(suitabilityStatuses).map(
                                ([key, label]) => (
                                    <option key={key} value={key}>
                                        {label}
                                    </option>
                                ),
                            )}
                        </NativeSelect>
                        <Button type="submit" variant="outline">
                            <Search className="size-4" />{t('common.filter')}</Button>
                    </form>
                    <DataTable
                        columns={columns}
                        rows={equipment.data}
                        rowKey={(row) => row.id}
                        empty="Belum ada peralatan terdaftar."
                    />
                    <Pagination paginator={equipment} />
                </SectionCard>
                <p className="text-xs text-muted-foreground">
                    Pengingat menandai jadwal yang sudah jatuh tempo atau akan
                    jatuh tempo dalam 30 hari. Status kelayakan hanya diperbarui
                    saat evaluasi direkam.
                </p>
            </div>
        </>
    );
}

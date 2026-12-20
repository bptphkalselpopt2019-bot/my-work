import { Link } from '@inertiajs/react';
import {
    ArrowUpRight,
    CircleCheck,
    CirclePause,
    Database,
    History,
    Plus,
    Tags,
} from 'lucide-react';
import { StatCard } from '@/components/shared';
import type { MasterDataStatResource, MasterDataSummary } from './types';

const formatNumber = (value: number) =>
    new Intl.NumberFormat('id-ID').format(value);

export type MasterDataStatsProps = {
    summary: MasterDataSummary;
    resources?: MasterDataStatResource[];
    recentDays?: number;
    recentChanges?: number;
};

/** Ringkasan angka Master Data yang seluruhnya berasal dari backend. */
export function MasterDataStats({
    summary,
    resources = [],
    recentDays = 7,
    recentChanges = 0,
}: MasterDataStatsProps) {
    return (
        <div className="space-y-6">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <StatCard
                    label="Total master"
                    value={formatNumber(summary.total)}
                    hint={`${summary.groups} kelompok data`}
                    icon={Database}
                    tone="emerald"
                />
                <StatCard
                    label="Aktif"
                    value={formatNumber(summary.active)}
                    hint="Siap dipakai transaksi"
                    icon={CircleCheck}
                    tone="sky"
                />
                <StatCard
                    label="Nonaktif"
                    value={formatNumber(summary.inactive)}
                    hint="Tidak dipilih pada form baru"
                    icon={CirclePause}
                    tone="amber"
                />
                <StatCard
                    label="Jumlah kategori"
                    value={formatNumber(summary.categories)}
                    hint="Golongan pestisida terdaftar"
                    icon={Tags}
                    tone="violet"
                />
                <StatCard
                    label="Data baru"
                    value={formatNumber(summary.new)}
                    hint={`${recentDays} hari terakhir`}
                    icon={Plus}
                    tone="emerald"
                />
                <StatCard
                    label="Aktivitas terbaru"
                    value={formatNumber(recentChanges)}
                    hint="Entri audit master terakhir"
                    icon={History}
                    tone="slate"
                />
            </div>

            {resources.length > 0 && (
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    {resources.map((resource) => (
                        <Link
                            key={resource.key}
                            href={resource.url}
                            className="group flex items-center justify-between gap-3 rounded-lg border border-border bg-card px-4 py-3 transition hover:border-primary/40 hover:bg-primary/5"
                        >
                            <div className="min-w-0">
                                <p className="truncate text-sm font-semibold">
                                    {resource.label}
                                </p>
                                <p className="mt-0.5 text-[11px] text-muted-foreground">
                                    {formatNumber(resource.active)} aktif ·{' '}
                                    {formatNumber(resource.inactive)} nonaktif
                                </p>
                            </div>
                            <div className="flex items-center gap-2">
                                <span className="text-lg font-bold tabular-nums">
                                    {formatNumber(resource.total)}
                                </span>
                                <ArrowUpRight className="size-4 text-muted-foreground transition group-hover:text-primary" />
                            </div>
                        </Link>
                    ))}
                </div>
            )}
        </div>
    );
}

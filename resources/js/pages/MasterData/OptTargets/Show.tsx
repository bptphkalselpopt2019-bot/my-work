import { Head, Link } from '@inertiajs/react';
import {
    Bug,
    ExternalLink,
    FlaskConical,
    Info,
    ShieldCheck,
    Target,
    Wheat,
} from 'lucide-react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { SummaryRow } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { date, humanize } from '@/lib/format';
import type { Commodity, OptTarget, PestisidaOpt } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    optTarget: OptTarget;
    relations: PestisidaOpt[];
    verifiedCount: number;
    commodities: Commodity[];
};

export default function OptTargetShow({
    optTarget,
    relations,
    verifiedCount,
    commodities,
}: Props) {
    const { t } = useI18n();
    const columns: Column<PestisidaOpt>[] = [
        {
            key: 'pesticide',
            label: 'Produk Pestisida',
            render: (row) => (
                <div>
                    <Link
                        href={`/pestisida/${row.pesticide_id}`}
                        className="text-sm font-semibold hover:text-emerald-700"
                    >
                        {row.pesticide?.trade_name ?? '-'}
                    </Link>
                    <p className="text-[11px] text-muted-foreground">
                        {row.pesticide?.registration_number || 'Tanpa nomor pendaftaran'}
                        {row.pesticide?.category?.name
                            ? ` • ${row.pesticide.category.name}`
                            : ''}
                    </p>
                </div>
            ),
        },
        {
            key: 'commodity',
            label: 'Komoditas',
            render: (row) => (
                <span className="text-xs font-medium">
                    {row.commodity?.name ?? '-'}
                </span>
            ),
        },
        {
            key: 'dose',
            label: 'Dosis Label',
            render: (row) => (
                <div className="text-xs">
                    <p className="font-mono">
                        {row.dose ? `${row.dose} ${row.dose_unit ?? ''}`.trim() : '-'}
                    </p>
                    <p className="text-[11px] text-muted-foreground">
                        {row.application_method || 'Metode belum dicatat'}
                    </p>
                </div>
            ),
        },
        {
            key: 'registration',
            label: 'Registrasi Produk',
            render: (row) => (
                <StatusBadge
                    value={row.pesticide?.registration_status ?? 'belum_diverifikasi'}
                    label={humanize(row.pesticide?.registration_status ?? 'belum_diverifikasi')}
                />
            ),
        },
        {
            key: 'verification',
            label: 'Verifikasi Relasi',
            render: (row) => (
                <div className="space-y-1">
                    <StatusBadge
                        value={row.verification_status}
                        label={humanize(row.verification_status)}
                    />
                    <p className="text-[10px] text-muted-foreground">
                        {row.verified_at ? date(row.verified_at) : 'Belum diverifikasi'}
                    </p>
                </div>
            ),
        },
        {
            key: 'source',
            label: 'Sumber',
            render: (row) => (
                <span className="line-clamp-2 max-w-48 text-[11px] text-muted-foreground">
                    {row.reference_source || row.usage_notes || '-'}
                </span>
            ),
        },
    ];

    return (
        <>
            <Head title={`OPT ${optTarget.name}`} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow={optTarget.code ? `OPT ${optTarget.code}` : 'Master Data'}
                    title={optTarget.name}
                    description={
                        optTarget.scientific_name
                            ? `${optTarget.type} • ${optTarget.scientific_name}`
                            : optTarget.type
                    }
                    backHref="/opt-sasaran"
                    backLabel="Kembali ke daftar OPT"
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard label="Komoditas" value={String(commodities.length)} icon={Wheat} tone="sky" />
                    <StatCard label="Relasi Label" value={String(relations.length)} icon={FlaskConical} />
                    <StatCard
                        label="Terverifikasi"
                        value={String(verifiedCount)}
                        icon={ShieldCheck}
                        tone="emerald"
                    />
                    <StatCard
                        label="Status OPT"
                        value={optTarget.is_active ? 'Aktif' : 'Nonaktif'}
                        icon={Bug}
                        tone={optTarget.is_active ? 'emerald' : 'slate'}
                    />
                </div>

                <div className="grid gap-4 xl:grid-cols-3">
                    <SectionCard
                        title="Informasi OPT"
                        icon={<Info className="size-4" />}
                        className="xl:col-span-1"
                    >
                        <div className="space-y-0">
                            <SummaryRow label="Kode" value={optTarget.code || '-'} />
                            <SummaryRow label={t('common.name')} value={optTarget.name} />
                            <SummaryRow
                                label="Nama Ilmiah"
                                value={
                                    <span className="italic">
                                        {optTarget.scientific_name || '-'}
                                    </span>
                                }
                            />
                            <SummaryRow label="Jenis" value={optTarget.type} />
                            <SummaryRow
                                label="Bagian Terserang"
                                value={optTarget.plant_parts || '-'}
                            />
                            <SummaryRow
                                label={t('common.status')}
                                value={
                                    <StatusBadge
                                        value={optTarget.is_active ? 'aktif' : 'nonaktif'}
                                        label={optTarget.is_active ? 'Aktif' : 'Nonaktif'}
                                    />
                                }
                            />
                        </div>

                        <div className="mt-4 space-y-3">
                            <div>
                                <p className="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                                    Gejala Serangan
                                </p>
                                <p className="mt-1 text-sm whitespace-pre-line">
                                    {optTarget.symptoms || 'Belum ada data gejala.'}
                                </p>
                            </div>
                            <div>
                                <p className="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                                    Keterangan
                                </p>
                                <p className="mt-1 text-sm whitespace-pre-line">
                                    {optTarget.description || 'Belum ada keterangan.'}
                                </p>
                            </div>
                        </div>
                    </SectionCard>

                    <div className="space-y-4 xl:col-span-2">
                        <SectionCard
                            title="Komoditas Terdampak"
                            subtitle="Relasi komoditas menentukan produk yang boleh muncul pada referensi pengendalian"
                            icon={<Wheat className="size-4" />}
                        >
                            {commodities.length === 0 ? (
                                <p className="text-xs text-muted-foreground">
                                    Belum ada komoditas terhubung.
                                </p>
                            ) : (
                                <div className="flex flex-wrap gap-2">
                                    {commodities.map((commodity) => (
                                        <Link
                                            key={commodity.id}
                                            href={`/referensi-pengendalian?commodity_id=${commodity.id}`}
                                            className="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-[11px] font-medium text-sky-700 transition hover:bg-sky-100 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-300"
                                        >
                                            <Wheat className="size-3" />
                                            {commodity.name}
                                            <ExternalLink className="size-3 opacity-60" />
                                        </Link>
                                    ))}
                                </div>
                            )}
                        </SectionCard>

                        <SectionCard
                            title="Referensi Produk Pengendalian"
                            subtitle="Hanya relasi berstatus terverifikasi yang boleh dijadikan anjuran aktif."
                            icon={<Target className="size-4" />}
                            bodyClassName="p-0"
                        >
                            {relations.length === 0 ? (
                                <div className="px-4 py-10 text-center">
                                    <ShieldCheck className="mx-auto mb-2 size-8 text-muted-foreground" />
                                    <p className="text-sm font-medium">
                                        Belum tersedia data referensi yang terverifikasi.
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Tambahkan relasi produk–komoditas–OPT dan verifikasi melalui
                                        formulir pestisida.
                                    </p>
                                </div>
                            ) : (
                                <DataTable
                                    columns={columns}
                                    rows={relations}
                                    rowKey={(row) => row.id}
                                    empty="Belum tersedia data referensi yang terverifikasi."
                                />
                            )}
                        </SectionCard>
                    </div>
                </div>

                <div className="flex justify-end">
                    <Button asChild variant="outline" size="sm">
                        <Link href="/opt-sasaran">
                            <Bug className="size-4" /> Kembali ke Daftar OPT
                        </Link>
                    </Button>
                </div>
            </div>
        </>
    );
}

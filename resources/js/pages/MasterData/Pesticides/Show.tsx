import { Head, Link } from '@inertiajs/react';
import {
    Boxes,
    CalendarClock,
    Edit3,
    FlaskConical,
    History,
    Info,
    Leaf,
    Package,
    ShieldCheck,
    Target,
    Wheat,
} from 'lucide-react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { SummaryRow } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { StatCard } from '@/components/sim/stat-card';
import { Button } from '@/components/ui/button';
import { batchStatus, date, num } from '@/lib/format';
import type { Batch, Pesticide, StockTransactionDetail } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    pesticide: Pesticide;
    stockSum: number;
    movements: StockTransactionDetail[];
};

export default function PesticideShow({
    pesticide,
    stockSum,
    movements,
}: Props) {
    const { t } = useI18n();
    const batches = pesticide.batches ?? [];
    const ingredients = pesticide.active_ingredients ?? [];
    const commodities = pesticide.commodities ?? [];
    const optTargets = pesticide.opt_targets ?? [];
    const ingredientSummary =
        ingredients.map((ingredient) => ingredient.name).join(' + ') ||
        pesticide.active_ingredient;

    const batchColumns: Column<Batch>[] = [
        {
            key: 'batch_number',
            label: 'Batch',
            render: (row) => (
                <span className="font-mono text-xs font-semibold">
                    {row.batch_number}
                </span>
            ),
        },
        {
            key: 'production_date',
            label: 'Produksi',
            render: (row) => date(row.production_date),
        },
        {
            key: 'expiry_date',
            label: 'Kedaluwarsa',
            render: (row) => (
                <span className="text-xs">{date(row.expiry_date)}</span>
            ),
        },
        {
            key: 'quantity',
            label: 'Sisa Stok',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {num(row.quantity, 2)} {row.unit}
                </span>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => (
                <StatusBadge
                    {...batchStatus(row, pesticide.min_stock, stockSum)}
                />
            ),
        },
    ];

    const movementColumns: Column<StockTransactionDetail>[] = [
        {
            key: 'date',
            label: 'Tanggal',
            render: (row) => date(row.transaction?.date),
        },
        {
            key: 'number',
            label: 'Nomor',
            render: (row) => (
                <span className="font-mono text-[11px]">
                    {row.transaction?.number}
                </span>
            ),
        },
        {
            key: 'type',
            label: 'Jenis',
            render: (row) => (
                <StatusBadge
                    value={row.direction === 'in' ? 'received' : 'issued'}
                    label={row.direction === 'in' ? 'Masuk' : 'Keluar'}
                />
            ),
        },
        {
            key: 'batch',
            label: 'Batch',
            render: (row) => row.batch_number ?? row.batch?.batch_number ?? '-',
        },
        {
            key: 'quantity',
            label: 'Jumlah',
            render: (row) => (
                <span
                    className={
                        row.direction === 'in'
                            ? 'text-xs font-semibold text-emerald-600'
                            : 'text-xs font-semibold text-sky-600'
                    }
                >
                    {row.direction === 'in' ? '+' : '-'}
                    {num(row.quantity, 2)} {row.unit}
                </span>
            ),
        },
    ];

    return (
        <>
            <Head title={pesticide.trade_name} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow={pesticide.category?.name ?? 'Master Data'}
                    title={pesticide.trade_name}
                    description={ingredientSummary}
                    backHref="/pestisida"
                    backLabel="Kembali ke daftar pestisida"
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <Link href={`/stok/${pesticide.id}/kartu`}>
                                    <History className="size-4" /> Kartu Stok
                                </Link>
                            </Button>
                            <Button asChild size="sm">
                                <Link href={`/pestisida/${pesticide.id}/edit`}>
                                    <Edit3 className="size-4" /> Ubah Data
                                </Link>
                            </Button>
                        </>
                    }
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard
                        label="Stok Aktif"
                        value={`${num(stockSum, 2)} ${pesticide.unit}`}
                        icon={Boxes}
                    />
                    <StatCard
                        label="Stok Minimum"
                        value={`${num(pesticide.min_stock, 2)} ${pesticide.unit}`}
                        icon={Package}
                        tone="amber"
                    />
                    <StatCard
                        label="Bahan Aktif"
                        value={`${ingredients.length} komponen`}
                        icon={FlaskConical}
                        tone="sky"
                    />
                    <StatCard
                        label="Status Produk"
                        value={pesticide.is_active ? 'Aktif' : 'Nonaktif'}
                        icon={ShieldCheck}
                        tone={pesticide.is_active ? 'emerald' : 'slate'}
                    />
                </div>

                <div className="grid gap-4 xl:grid-cols-3">
                    <SectionCard
                        title="Identitas Produk"
                        icon={<Info className="size-4" />}
                        className="xl:col-span-1"
                    >
                        <div className="mb-4 flex aspect-16/10 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted/30">
                            {pesticide.photo_path ? (
                                <img
                                    src={`/pestisida/${pesticide.id}/foto?thumb=640`}
                                    alt={pesticide.trade_name}
                                    className="size-full object-contain"
                                />
                            ) : (
                                <div className="flex flex-col items-center gap-2 text-muted-foreground">
                                    <Leaf className="size-10" />
                                    <span className="text-[11px]">
                                        Foto produk belum tersedia
                                    </span>
                                </div>
                            )}
                        </div>
                        <div className="space-y-0">
                            <SummaryRow label="Kode" value={pesticide.code} />
                            <SummaryRow
                                label="Nama Dagang"
                                value={pesticide.trade_name}
                            />
                            <SummaryRow
                                label="Jumlah Bahan Aktif"
                                value={`${ingredients.length} komponen`}
                            />
                            <SummaryRow
                                label="Golongan"
                                value={pesticide.category?.name ?? '-'}
                            />
                            <SummaryRow
                                label="Jenis"
                                value={pesticide.type || '-'}
                            />
                            <SummaryRow
                                label="Formulasi"
                                value={pesticide.formulation || '-'}
                            />
                            <SummaryRow
                                label="Produsen"
                                value={pesticide.manufacturer || '-'}
                            />
                            <SummaryRow
                                label="No. Pendaftaran"
                                value={pesticide.registration_number || '-'}
                            />
                            <SummaryRow
                                label="Status Pendaftaran"
                                value={
                                    pesticide.registration_status
                                        ? pesticide.registration_status
                                              .replaceAll('_', ' ')
                                              .replace(/\b\w/g, (letter) =>
                                                  letter.toUpperCase(),
                                              )
                                        : '-'
                                }
                            />
                            <SummaryRow
                                label="Masa Berlaku"
                                value={
                                    pesticide.registration_expiry_date
                                        ? date(
                                              pesticide.registration_expiry_date,
                                          )
                                        : '-'
                                }
                            />
                            <SummaryRow
                                label="Pemegang Pendaftaran"
                                value={pesticide.registration_holder || '-'}
                            />
                            <SummaryRow
                                label="Negara Asal"
                                value={pesticide.origin_country || '-'}
                            />
                            <SummaryRow
                                label="Sumber Referensi"
                                value={pesticide.reference_source || '-'}
                            />
                            <SummaryRow label={t('common.unit')} value={pesticide.unit} />
                            <SummaryRow
                                label="Jumlah Batch"
                                value={String(batches.length)}
                            />
                        </div>
                    </SectionCard>

                    <div className="space-y-4 xl:col-span-2">
                        <SectionCard
                            title="Komposisi Bahan Aktif"
                            subtitle="Setiap komponen dapat memiliki konsentrasi atau potensi yang berbeda"
                            icon={<FlaskConical className="size-4" />}
                        >
                            {ingredients.length === 0 ? (
                                <p className="text-xs text-muted-foreground">
                                    Belum ada rincian bahan aktif.
                                </p>
                            ) : (
                                <div className="space-y-2">
                                    {ingredients.map((ingredient, index) => (
                                        <div
                                            key={
                                                ingredient.id ??
                                                `${ingredient.name}-${index}`
                                            }
                                            className="flex items-center justify-between gap-3 rounded-lg border border-border bg-muted/20 px-3 py-2.5"
                                        >
                                            <div className="flex min-w-0 items-center gap-3">
                                                <span className="flex size-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[10px] font-bold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                                    {index + 1}
                                                </span>
                                                <span className="truncate text-sm font-medium">
                                                    {ingredient.name}
                                                </span>
                                            </div>
                                            <span className="shrink-0 rounded-full border border-border bg-background px-2.5 py-0.5 font-mono text-[10px] text-muted-foreground">
                                                {ingredient.concentration ||
                                                    'Tanpa konsentrasi'}
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </SectionCard>

                        <SectionCard
                            title="Sasaran Komoditas & OPT"
                            icon={<Target className="size-4" />}
                        >
                            <p className="text-sm leading-relaxed text-muted-foreground">
                                {pesticide.description ||
                                    'Belum ada deskripsi produk.'}
                            </p>

                            <div className="mt-4">
                                <p className="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                                    Komoditas Sasaran
                                </p>
                                <div className="mt-2 flex flex-wrap gap-2">
                                    {commodities.length === 0 && (
                                        <span className="text-xs text-muted-foreground">
                                            Belum ada komoditas sasaran.
                                        </span>
                                    )}
                                    {commodities.map((commodity) => (
                                        <Link
                                            key={commodity.id}
                                            href={`/pestisida?commodity_id=${commodity.id}`}
                                            title={`Cari pestisida untuk komoditas ${commodity.name}`}
                                            className="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-[11px] font-medium text-sky-700 transition hover:bg-sky-100 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-300"
                                        >
                                            <Wheat className="size-3" />
                                            {commodity.name}
                                        </Link>
                                    ))}
                                </div>
                            </div>

                            <div className="mt-4">
                                <p className="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                                    OPT Sasaran
                                </p>
                                <div className="mt-2 flex flex-wrap gap-2">
                                    {optTargets.length === 0 && (
                                        <span className="text-xs text-muted-foreground">
                                            Belum ada OPT sasaran terhubung.
                                        </span>
                                    )}
                                    {optTargets.map((target) => (
                                        <Link
                                            key={target.id}
                                            href={`/pestisida?opt_target_id=${target.id}`}
                                            title={`Cari pestisida untuk OPT ${target.name}`}
                                            className="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-medium text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300"
                                        >
                                            <Target className="size-3" />
                                            {target.name}
                                        </Link>
                                    ))}
                                </div>
                            </div>

                            <div className="mt-4">
                                <p className="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                                    Detail Relasi Komoditas & OPT
                                </p>
                                {(pesticide.opt_relations ?? []).length ===
                                0 ? (
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Belum ada detail relasi. Tambahkan
                                        melalui menu Ubah Data.
                                    </p>
                                ) : (
                                    <div className="mt-2 space-y-2">
                                        {pesticide.opt_relations?.map(
                                            (relation) => (
                                                <div
                                                    key={relation.id}
                                                    className="rounded-lg border border-border bg-muted/20 p-3"
                                                >
                                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                                        <p className="text-xs font-semibold">
                                                            {
                                                                relation
                                                                    .commodity
                                                                    ?.name
                                                            }{' '}
                                                            <span className="text-muted-foreground">
                                                                •{' '}
                                                                {
                                                                    relation
                                                                        .opt_target
                                                                        ?.name
                                                                }{' '}
                                                                (
                                                                {
                                                                    relation
                                                                        .opt_target
                                                                        ?.type
                                                                }
                                                                )
                                                            </span>
                                                        </p>
                                                        <StatusBadge
                                                            value={
                                                                relation.verification_status ===
                                                                'terverifikasi'
                                                                    ? 'aktif'
                                                                    : relation.verification_status ===
                                                                        'ditolak'
                                                                      ? 'ditolak'
                                                                      : 'menunggu'
                                                            }
                                                            label={
                                                                relation.verification_status ===
                                                                'terverifikasi'
                                                                    ? 'Terverifikasi'
                                                                    : relation.verification_status ===
                                                                        'ditolak'
                                                                      ? 'Ditolak'
                                                                      : 'Belum diverifikasi'
                                                            }
                                                        />
                                                    </div>
                                                    <div className="mt-2 grid grid-cols-2 gap-2 text-[11px] text-muted-foreground">
                                                        <p>
                                                            Dosis:{' '}
                                                            <span className="font-semibold">
                                                                {relation.dose
                                                                    ? `${relation.dose} ${relation.dose_unit ?? ''}`
                                                                    : '-'}
                                                            </span>
                                                        </p>
                                                        <p>
                                                            Cara aplikasi:{' '}
                                                            <span className="font-semibold">
                                                                {relation.application_method ||
                                                                    '-'}
                                                            </span>
                                                        </p>
                                                    </div>
                                                </div>
                                            ),
                                        )}
                                    </div>
                                )}
                            </div>
                        </SectionCard>

                        <SectionCard
                            title="Batch Stok"
                            subtitle="Urutan FEFO berdasarkan tanggal kedaluwarsa"
                            icon={<CalendarClock className="size-4" />}
                            bodyClassName="p-0"
                        >
                            <DataTable
                                columns={batchColumns}
                                rows={batches}
                                rowKey={(row) => row.id}
                                empty="Belum ada batch stok untuk produk ini."
                            />
                        </SectionCard>
                    </div>
                </div>

                <SectionCard
                    title="Riwayat Pergerakan Stok"
                    subtitle="20 transaksi terakhir yang melibatkan produk ini"
                    icon={<History className="size-4" />}
                    bodyClassName="p-0"
                    actions={
                        <Button asChild variant="outline" size="sm">
                            <Link href={`/stok/${pesticide.id}/kartu`}>
                                Buka Kartu Stok
                            </Link>
                        </Button>
                    }
                >
                    <DataTable
                        columns={movementColumns}
                        rows={movements}
                        rowKey={(row) => row.id}
                        empty="Belum ada pergerakan stok."
                    />
                </SectionCard>
            </div>
        </>
    );
}

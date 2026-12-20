import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    ClipboardList,
    ExternalLink,
    FileSignature,
    FileText,
    History,
    MapPin,
    Printer,
    Truck,
    User,
} from 'lucide-react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { SummaryRow } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { date, dateTime, num } from '@/lib/format';
import type { Distribution, DistributionDetail } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    distribution: Distribution;
    activityDocumentations: {
        id: number;
        activity_name: string;
        activity_type: string;
        activity_date: string;
        location: string;
        attachments: { name: string; url: string }[];
    }[];
    history: {
        id: number;
        action: string;
        description: string;
        created_at: string | null;
        user: string | null;
    }[];
};

export default function DistributionShow({
    distribution,
    activityDocumentations,
    history,
}: Props) {
    const { t } = useI18n();
    const details = distribution.details ?? [];
    const stockTransaction = distribution.stock_transaction;
    const firstStockMovement = stockTransaction?.details?.[0];

    const columns: Column<DistributionDetail>[] = [
        {
            key: 'product',
            label: 'Pestisida',
            render: (row) => (
                <div>
                    <p className="text-xs font-semibold">
                        {row.pesticide?.trade_name ?? '-'}
                    </p>
                    <p className="text-[10px] text-muted-foreground">
                        {row.pesticide?.active_ingredient}
                    </p>
                </div>
            ),
        },
        {
            key: 'batch',
            label: 'Batch',
            render: (row) => row.batch?.batch_number ?? '-',
        },
        {
            key: 'expiry',
            label: 'Kedaluwarsa',
            render: (row) => date(row.batch?.expiry_date),
        },
        {
            key: 'quantity',
            label: 'Jumlah',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {num(row.quantity, 2)} {row.unit}
                </span>
            ),
        },
        {
            key: 'trace',
            label: 'Rincian permohonan / stok',
            render: (row) => (
                <div className="text-[11px] text-muted-foreground">
                    {row.request_detail ? (
                        <p>
                            Dimohon{' '}
                            {num(row.request_detail.quantity_requested, 2)}
                            {' · '}Disetujui{' '}
                            {num(row.request_detail.quantity_approved, 2)}
                        </p>
                    ) : (
                        <p>Rincian permohonan historis belum dipetakan</p>
                    )}
                    <p>
                        Baris transaksi stok:{' '}
                        {row.stock_transaction_details
                            ?.map((detail) => `#${detail.id}`)
                            .join(', ') || '-'}
                    </p>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={`Distribusi ${distribution.number}`} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Detail Distribusi Bantuan"
                    title={distribution.number}
                    description={`Tanggal ${date(distribution.date)} • Permohonan ${distribution.request?.number ?? '-'}`}
                    backHref="/pengeluaran"
                    backLabel="Kembali ke daftar pengeluaran"
                    actions={
                        distribution.bast ? (
                            <>
                                <Button asChild variant="outline" size="sm">
                                    <a
                                        href={`/bast/${distribution.bast.id}/cetak`}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <Printer className="size-4" /> Cetak
                                        BAST
                                    </a>
                                </Button>
                                <Button asChild size="sm">
                                    <Link
                                        href={`/bast/${distribution.bast.id}`}
                                    >
                                        <FileSignature className="size-4" />{' '}
                                        Buka BAST
                                    </Link>
                                </Button>
                            </>
                        ) : undefined
                    }
                />

                <div className="grid gap-4 xl:grid-cols-3">
                    <SectionCard
                        title="Informasi Pengeluaran"
                        className="xl:col-span-2"
                    >
                        <div className="grid gap-x-8 md:grid-cols-2">
                            <SummaryRow
                                label="Nomor"
                                value={distribution.number}
                            />
                            <SummaryRow
                                label={t('common.date')}
                                value={date(distribution.date)}
                            />
                            <SummaryRow
                                label="Permohonan"
                                value={
                                    distribution.request ? (
                                        <Link
                                            href={`/permohonan/${distribution.request.id}`}
                                            className="font-mono font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                                        >
                                            {distribution.request.number}
                                        </Link>
                                    ) : (
                                        '-'
                                    )
                                }
                            />
                            <SummaryRow
                                label="Petugas Pemohon"
                                value={distribution.request?.user?.name ?? '-'}
                            />
                            <SummaryRow
                                label="Komoditas"
                                value={
                                    distribution.request?.commodity?.name ?? '-'
                                }
                            />
                            <SummaryRow
                                label="Dampak OPT/DPI"
                                value={
                                    distribution.request?.impact_type === 'dpi'
                                        ? `DPI · ${distribution.request.dpi_hazard_type ?? '-'}`
                                        : (distribution.request?.opt_target
                                              ?.name ?? '-')
                                }
                            />
                            <SummaryRow
                                label="Lokasi Penyerahan"
                                value={distribution.location || '-'}
                            />
                            <SummaryRow
                                label="Diserahkan Oleh"
                                value={distribution.issued_by || '-'}
                            />
                            <SummaryRow
                                label="Diterima Oleh"
                                value={distribution.received_by || '-'}
                            />
                            <SummaryRow
                                label="Dicatat Oleh"
                                value={distribution.creator?.name ?? '-'}
                            />
                            <SummaryRow
                                label="Total Kuantitas"
                                value={
                                    <span className="font-semibold">
                                        {num(distribution.total_quantity, 2)}
                                    </span>
                                }
                            />
                            <SummaryRow
                                label="Transaksi Stok Keluar"
                                value={
                                    stockTransaction ? (
                                        <span className="font-mono font-semibold">
                                            {stockTransaction.number}
                                        </span>
                                    ) : (
                                        <span className="text-rose-600">
                                            Tidak ditemukan
                                        </span>
                                    )
                                }
                            />
                            <SummaryRow
                                label="Catatan"
                                value={distribution.notes || '-'}
                            />
                        </div>
                    </SectionCard>

                    <SectionCard
                        title="Dokumen BAST"
                        icon={<FileSignature className="size-4" />}
                    >
                        {distribution.bast ? (
                            <div className="space-y-3">
                                <div className="rounded-lg border border-border bg-muted/40 p-3">
                                    <p className="font-mono text-xs font-semibold">
                                        {distribution.bast.number}
                                    </p>
                                    <p className="mt-0.5 text-[11px] text-muted-foreground">
                                        Tanggal {date(distribution.bast.date)}
                                    </p>
                                    <div className="mt-2">
                                        <StatusBadge
                                            value={distribution.bast.status}
                                        />
                                    </div>
                                </div>
                                {distribution.bast.admin_notes && (
                                    <p className="rounded-lg bg-amber-50 p-3 text-[11px] text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                        {distribution.bast.admin_notes}
                                    </p>
                                )}
                                <Button asChild size="sm" className="w-full">
                                    <Link
                                        href={`/bast/${distribution.bast.id}`}
                                    >
                                        Kelola BAST
                                    </Link>
                                </Button>
                            </div>
                        ) : (
                            <p className="text-xs text-muted-foreground">
                                BAST belum diterbitkan.
                            </p>
                        )}
                    </SectionCard>
                </div>

                <SectionCard
                    title="Dokumentasi Kegiatan Terkait"
                    subtitle="Kegiatan lapangan dan berkas pendukung yang ditautkan ke distribusi ini."
                    icon={<ClipboardList className="size-4" />}
                >
                    {activityDocumentations.length > 0 ? (
                        <ul className="space-y-2">
                            {activityDocumentations.map((activity) => (
                                <li
                                    key={activity.id}
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-md border border-border px-3 py-2"
                                >
                                    <span className="text-sm font-medium">
                                        {activity.activity_name}
                                        <span className="ml-2 text-xs font-normal text-muted-foreground">
                                            {activity.activity_type}
                                        </span>
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {date(activity.activity_date)}
                                    </span>
                                    {activity.location && (
                                        <span className="flex items-center gap-1 text-[11px] text-muted-foreground">
                                            <MapPin className="size-3" />
                                            {activity.location}
                                        </span>
                                    )}
                                    {activity.attachments.length > 0 && (
                                        <div className="flex flex-wrap gap-2">
                                            {activity.attachments.map(
                                                (attachment) => (
                                                    <a
                                                        key={attachment.url}
                                                        href={attachment.url}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                                                    >
                                                        <FileText className="size-3" />
                                                        {attachment.name}
                                                        <ExternalLink className="size-3" />
                                                    </a>
                                                ),
                                            )}
                                        </div>
                                    )}
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="text-xs text-muted-foreground">
                            Belum ada dokumentasi kegiatan yang ditautkan.
                        </p>
                    )}
                    <Button
                        asChild
                        size="sm"
                        variant="outline"
                        className="mt-3"
                    >
                        <Link
                            href={`/dokumentasi-kegiatan?distribution_id=${distribution.id}`}
                        >
                            Tambah Dokumentasi untuk Distribusi Ini
                        </Link>
                    </Button>
                </SectionCard>

                <SectionCard
                    title="Jejak Transaksi Kartu Stok"
                    subtitle="Mutasi stok keluar yang dihasilkan saat distribusi dicatat."
                    icon={<Truck className="size-4" />}
                >
                    {stockTransaction ? (
                        <div className="grid gap-x-8 md:grid-cols-2">
                            <SummaryRow
                                label="Nomor Transaksi"
                                value={
                                    <span className="font-mono font-semibold">
                                        {stockTransaction.number}
                                    </span>
                                }
                            />
                            <SummaryRow label="Jenis" value="Barang Keluar" />
                            <SummaryRow
                                label={t('common.date')}
                                value={date(stockTransaction.date)}
                            />
                            <SummaryRow
                                label="Dicatat Oleh"
                                value={stockTransaction.user?.name ?? '-'}
                            />
                            <SummaryRow
                                label={t('common.total')}
                                value={`${num(stockTransaction.total_quantity, 2)}`}
                            />
                            {firstStockMovement && (
                                <SummaryRow
                                    label="Kartu Stok"
                                    value={
                                        <Link
                                            href={`/stok/${firstStockMovement.pesticide_id}/kartu`}
                                            className="font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                                        >
                                            Telusuri transaksi per barang
                                        </Link>
                                    }
                                />
                            )}
                        </div>
                    ) : (
                        <p
                            role="alert"
                            className="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300"
                        >
                            Transaksi stok keluar tidak ditemukan untuk
                            distribusi ini. Hubungi administrator untuk
                            rekonsiliasi.
                        </p>
                    )}
                </SectionCard>

                <SectionCard
                    title="Riwayat Distribusi"
                    subtitle="Aktivitas pencatatan distribusi yang tersimpan di audit trail."
                    icon={<History className="size-4" />}
                >
                    {history.length > 0 ? (
                        <ol className="relative space-y-4 border-l border-border pl-5">
                            {history.map((entry) => (
                                <li key={entry.id} className="relative">
                                    <span className="absolute top-1 -left-6.25 size-2.5 rounded-full border-2 border-background bg-emerald-500" />
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-mono text-[10px] font-semibold">
                                            {entry.action}
                                        </span>
                                        <span className="text-[10px] text-muted-foreground">
                                            {dateTime(entry.created_at)} ·{' '}
                                            {entry.user ?? 'Sistem'}
                                        </span>
                                    </div>
                                    <p className="mt-1 text-[11px] text-muted-foreground">
                                        {entry.description}
                                    </p>
                                </li>
                            ))}
                        </ol>
                    ) : (
                        <p className="text-xs text-muted-foreground">
                            Belum ada riwayat audit untuk distribusi ini.
                        </p>
                    )}
                </SectionCard>

                <SectionCard
                    title="Rincian Barang Keluar"
                    subtitle="Batch dipilih otomatis dengan metode FEFO"
                    icon={<Truck className="size-4" />}
                    bodyClassName="p-0"
                >
                    <DataTable
                        columns={columns}
                        rows={details}
                        rowKey={(row) => row.id}
                    />
                </SectionCard>

                <div className="flex flex-wrap items-center justify-between gap-2">
                    <Button asChild variant="ghost" size="sm">
                        <Link href="/pengeluaran">
                            <ArrowLeft className="size-4" />{t('common.back')}</Link>
                    </Button>
                    <p className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                        <User className="size-3" /> Stok dikurangi saat
                        pengeluaran ini dicatat.
                    </p>
                </div>
            </div>
        </>
    );
}

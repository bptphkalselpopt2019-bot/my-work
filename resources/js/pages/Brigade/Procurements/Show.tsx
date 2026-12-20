import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    ClipboardCheck,
    Download,
    FileText,
    PackageOpen,
    Printer,
    Truck,
    XCircle,
} from 'lucide-react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { SummaryRow } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { useConfirm } from '@/components/shared';
import { currency, date, num } from '@/lib/format';
import { useI18n } from '@/hooks/use-i18n';
import type {
    Procurement,
    ProcurementDetail,
    ProcurementReceipt,
    StockTransaction,
} from '@/types';

type Props = {
    procurement: Procurement;
    transactions: StockTransaction[];
    canManage: boolean;
};

export default function ProcurementShow({
    procurement,
    transactions,
    canManage,
}: Props) {
    const { t } = useI18n();
    const details = procurement.details ?? [];
    const { confirm, dialog } = useConfirm();
    const received = procurement.status === 'received';
    const pendingVerification = procurement.status === 'pending_verification';
    const receipts = procurement.receipts ?? [];
    const pendingReceipts = receipts.filter(
        (receipt) => receipt.status === 'pending_verification',
    );
    const receivedQuantity = (lineId: number) =>
        receipts
            .filter((receipt) => receipt.status === 'received')
            .flatMap((receipt) => receipt.details ?? [])
            .filter((detail) => detail.procurement_detail_id === lineId)
            .reduce((sum, detail) => sum + Number(detail.quantity), 0);

    const columns: Column<ProcurementDetail>[] = [
        {
            key: 'product',
            label: 'Produk',
            render: (row) => (
                <div>
                    <p className="text-xs font-semibold">
                        {row.pesticide?.trade_name ?? '-'}
                    </p>
                    <p className="text-[11px] text-muted-foreground">
                        {row.pesticide?.code}
                    </p>
                </div>
            ),
        },
        {
            key: 'received_quantity',
            label: 'Diterima / Pesanan',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {num(receivedQuantity(row.id), 2)} / {num(row.quantity, 2)}{' '}
                    {row.unit}
                </span>
            ),
        },
        {
            key: 'unit_price',
            label: 'Harga Satuan',
            render: (row) => currency(row.unit_price),
        },
        {
            key: 'subtotal',
            label: 'Subtotal',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {currency(row.subtotal)}
                </span>
            ),
        },
    ];

    const verifyLegacyReceipt = async () => {
        const approved = await confirm({
            message:
                'Verifikasi penerimaan lama ini? Stok dan kartu stok akan diperbarui.',
            title: 'Verifikasi Penerimaan',
            variant: 'default',
        });

        if (approved) {
            router.post(`/pengadaan/${procurement.id}/terima`, undefined, {
                preserveScroll: true,
            });
        }
    };

    const cancel = async () => {
        const approved = await confirm({
            message:
                'Batalkan rencana/usulan ini? Tindakan ini tidak menghapus riwayat.',
            title: 'Batalkan Pengadaan',
            variant: 'destructive',
        });

        if (approved) {
            router.post(`/pengadaan/${procurement.id}/batal`, undefined, {
                preserveScroll: true,
            });
        }
    };

    return (
        <>
            <Head title={`Pengadaan ${procurement.number}`} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Detail Pengadaan"
                    title={procurement.number}
                    description={`Tanggal ${date(procurement.date)} • ${procurement.supplier || 'Tanpa penyedia'}`}
                    backHref="/pengadaan"
                    backLabel="Kembali ke daftar pengadaan"
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <a
                                    href={`/pengadaan/${procurement.id}/cetak`}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer className="size-4" />{t('common.print')}</a>
                            </Button>
                            {procurement.document_path && (
                                <Button asChild variant="outline" size="sm">
                                    <a
                                        href={`/pengadaan/${procurement.id}/dokumen`}
                                    >
                                        <Download className="size-4" /> Dokumen
                                    </a>
                                </Button>
                            )}
                            {canManage && procurement.status === 'proposed' && (
                                <Button
                                    size="sm"
                                    onClick={() =>
                                        router.post(
                                            `/pengadaan/${procurement.id}/setujui`,
                                            undefined,
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <ClipboardCheck className="size-4" />{' '}
                                    Setujui Usulan
                                </Button>
                            )}
                            {canManage && procurement.status === 'approved' && (
                                <Button
                                    size="sm"
                                    onClick={() =>
                                        router.post(
                                            `/pengadaan/${procurement.id}/proses`,
                                            undefined,
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <Truck className="size-4" /> Mulai Pengadaan
                                </Button>
                            )}
                            {canManage &&
                                ['ordered', 'partially_received'].includes(
                                    procurement.status,
                                ) &&
                                pendingReceipts.length === 0 && (
                                    <Button asChild size="sm">
                                        <Link
                                            href={`/pengadaan/${procurement.id}/penerimaan/tambah`}
                                        >
                                            <PackageOpen className="size-4" />{' '}
                                            Catat Penerimaan
                                        </Link>
                                    </Button>
                                )}
                            {canManage &&
                                pendingVerification &&
                                receipts.length === 0 && (
                                    <Button
                                        size="sm"
                                        onClick={verifyLegacyReceipt}
                                    >
                                        <CheckCircle2 className="size-4" />{' '}
                                        Verifikasi Penerimaan
                                    </Button>
                                )}
                            {canManage &&
                                ['draft', 'proposed', 'approved'].includes(
                                    procurement.status,
                                ) && (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={cancel}
                                    >
                                        <XCircle className="size-4" /> Batalkan
                                    </Button>
                                )}
                        </>
                    }
                />

                <div className="grid gap-4 xl:grid-cols-3">
                    <SectionCard
                        title="Informasi Pengadaan"
                        className="xl:col-span-2"
                    >
                        <div className="grid gap-x-8 md:grid-cols-2">
                            <SummaryRow
                                label="Nomor"
                                value={procurement.number}
                            />
                            <SummaryRow
                                label={t('common.date')}
                                value={date(procurement.date)}
                            />
                            <SummaryRow
                                label="Rencana Kebutuhan"
                                value={procurement.requirement || '-'}
                            />
                            <SummaryRow
                                label="Penyedia"
                                value={procurement.supplier || '-'}
                            />
                            <SummaryRow
                                label="Sumber Dana / Keterangan"
                                value={procurement.source || '-'}
                            />
                            <SummaryRow
                                label="Nomor Dokumen"
                                value={procurement.document_number || '-'}
                            />
                            <SummaryRow
                                label="Pagu Anggaran"
                                value={currency(procurement.budget_amount ?? 0)}
                            />
                            <SummaryRow
                                label="Petugas Input"
                                value={procurement.creator?.name || '-'}
                            />
                            <SummaryRow
                                label={t('common.status')}
                                value={
                                    <StatusBadge
                                        value={procurement.status}
                                        label={
                                            procurement.status_label ??
                                            procurement.status
                                        }
                                    />
                                }
                            />
                            {procurement.verified_at && (
                                <SummaryRow
                                    label="Diverifikasi Oleh"
                                    value={`${procurement.verifier?.name ?? '-'} • ${date(procurement.verified_at)}`}
                                />
                            )}
                            <SummaryRow
                                label="Catatan"
                                value={procurement.notes || '-'}
                            />
                        </div>
                    </SectionCard>

                    <SectionCard
                        title="Ringkasan Nilai"
                        icon={<PackageOpen className="size-4" />}
                    >
                        <SummaryRow
                            label="Jumlah Item"
                            value={String(details.length)}
                        />
                        <SummaryRow
                            label="Total Kuantitas"
                            value={num(
                                details.reduce(
                                    (sum, item) => sum + Number(item.quantity),
                                    0,
                                ),
                                2,
                            )}
                        />
                        <SummaryRow
                            label="Estimasi Pesanan"
                            value={currency(
                                details.reduce(
                                    (sum, line) => sum + Number(line.subtotal),
                                    0,
                                ),
                            )}
                            strong
                        />
                        <SummaryRow
                            label="Nilai Diterima"
                            value={currency(procurement.total_value)}
                            strong
                        />
                        <div className="mt-3 rounded-lg border border-border bg-muted/40 p-3 text-[11px] leading-relaxed text-muted-foreground">
                            {received
                                ? 'Seluruh volume telah diterima dan diverifikasi. Transaksi masuk sudah tercatat.'
                                : pendingReceipts.length > 0 ||
                                    pendingVerification
                                  ? 'Penerimaan menunggu verifikasi. Stok belum bertambah.'
                                  : 'Tahap rencana/usulan/pengadaan tidak mengubah stok. Catat dan verifikasi penerimaan aktual untuk menambah stok.'}
                        </div>
                    </SectionCard>
                </div>

                <SectionCard
                    title="Rincian Barang"
                    subtitle="Volume dan nilai rencana dibandingkan dengan volume yang sudah diterima"
                    icon={<Truck className="size-4" />}
                    bodyClassName="p-0"
                >
                    <DataTable
                        columns={columns}
                        rows={details}
                        rowKey={(row) => row.id}
                    />
                </SectionCard>

                <SectionCard
                    title="Riwayat Penerimaan Barang"
                    subtitle="Setiap pengiriman dicatat terpisah; hanya penerimaan terverifikasi yang menambah stok"
                    icon={<Truck className="size-4" />}
                    bodyClassName="p-0"
                >
                    {receipts.length === 0 ? (
                        <p className="px-5 py-8 text-center text-xs text-muted-foreground">
                            Belum ada penerimaan aktual untuk usulan ini.
                        </p>
                    ) : (
                        <ul className="divide-y divide-border">
                            {receipts.map((receipt: ProcurementReceipt) => (
                                <li
                                    key={receipt.id}
                                    className="flex flex-wrap items-center justify-between gap-3 px-5 py-4"
                                >
                                    <div>
                                        <p className="font-mono text-xs font-semibold">
                                            {receipt.number}
                                        </p>
                                        <p className="text-[11px] text-muted-foreground">
                                            {date(receipt.received_on)} •{' '}
                                            {receipt.delivery_document_number ||
                                                'Tanpa nomor surat jalan'}
                                            {receipt.received_by
                                                ? ` • Diterima ${receipt.received_by}`
                                                : ''}
                                        </p>
                                        <p className="mt-1 text-[11px] text-muted-foreground">
                                            {(receipt.details ?? [])
                                                .map(
                                                    (detail) =>
                                                        `${detail.pesticide?.trade_name ?? 'Barang'} ${num(detail.quantity, 2)} ${detail.unit} (batch ${detail.batch_number})`,
                                                )
                                                .join(' • ')}
                                        </p>
                                        {receipt.verified_at && (
                                            <p className="mt-1 text-[10px] text-muted-foreground">
                                                Diverifikasi{' '}
                                                {receipt.verifier?.name ?? '-'}{' '}
                                                • {date(receipt.verified_at)}
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <StatusBadge
                                            value={receipt.status}
                                            label={
                                                receipt.status === 'received'
                                                    ? 'Terverifikasi'
                                                    : 'Menunggu Verifikasi'
                                            }
                                        />
                                        {receipt.document_path && (
                                            <Button
                                                asChild
                                                variant="outline"
                                                size="sm"
                                            >
                                                <a
                                                    href={`/pengadaan/penerimaan/${receipt.id}/dokumen`}
                                                >
                                                    <Download className="size-4" />{' '}
                                                    Dokumen
                                                </a>
                                            </Button>
                                        )}
                                        {canManage &&
                                            receipt.status ===
                                                'pending_verification' && (
                                                <Button
                                                    size="sm"
                                                    onClick={() =>
                                                        router.post(
                                                            `/pengadaan/penerimaan/${receipt.id}/verifikasi`,
                                                            undefined,
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    <CheckCircle2 className="size-4" />{' '}
                                                    Verifikasi & Tambah Stok
                                                </Button>
                                            )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </SectionCard>

                <SectionCard
                    title="Transaksi Stok Terkait"
                    subtitle="Bukti kartu stok dari penerimaan ini"
                    icon={<FileText className="size-4" />}
                    bodyClassName="p-0"
                >
                    {transactions.length === 0 ? (
                        <p className="px-5 py-8 text-center text-xs text-muted-foreground">
                            Belum ada transaksi stok. Verifikasi penerimaan
                            untuk membuat transaksi.
                        </p>
                    ) : (
                        <ul className="divide-y divide-border">
                            {transactions.map((transaction) => (
                                <li
                                    key={transaction.id}
                                    className="flex flex-wrap items-center justify-between gap-2 px-5 py-3"
                                >
                                    <div>
                                        <p className="font-mono text-xs font-semibold">
                                            {transaction.number}
                                        </p>
                                        <p className="text-[11px] text-muted-foreground">
                                            {date(transaction.date)} •{' '}
                                            {transaction.notes ||
                                                'Penerimaan barang'}
                                        </p>
                                    </div>
                                    <span className="text-xs font-semibold text-emerald-600">
                                        +{num(transaction.total_quantity, 2)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </SectionCard>

                <div className="flex justify-start">
                    <Button asChild variant="ghost" size="sm">
                        <Link href="/pengadaan">
                            <ArrowLeft className="size-4" />{t('common.back')}</Link>
                    </Button>
                </div>
            </div>
            {dialog}
        </>
    );
}

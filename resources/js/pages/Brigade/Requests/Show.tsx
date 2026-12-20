import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    ClipboardCheck,
    ClipboardList,
    Download,
    Edit3,
    FileSignature,
    FileText,
    Image as ImageIcon,
    MapPin,
    Printer,
    Send,
    Sprout,
    Truck,
    User,
    XCircle,
} from 'lucide-react';
import { DataTable, type Column } from '@/components/sim/data-table';
import { SummaryRow } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { useConfirm } from '@/components/shared';
import { date, dateTime, num } from '@/lib/format';
import type { PesticideRequest, RequestDetail } from '@/types';
import { cn } from '@/lib/utils';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    request: PesticideRequest;
    canEdit: boolean;
    canCancel: boolean;
    history: {
        id: number | string;
        action: string;
        description: string;
        created_at: string | null;
        user: string | null;
    }[];
};

const FLOW = [
    { key: 'draft', label: 'Draft' },
    { key: 'diajukan', label: 'Diajukan' },
    { key: 'dalam_verifikasi', label: 'Verifikasi' },
    { key: 'disetujui', label: 'Disetujui' },
    { key: 'penyiapan_barang', label: 'Penyiapan Barang' },
    { key: 'diproses', label: 'Penyerahan' },
    { key: 'selesai', label: 'Selesai' },
];

export default function RequestShow({
    request,
    canEdit,
    canCancel,
    history,
}: Props) {
    const { t } = useI18n();
    const details = request.details ?? [];
    const { confirm, dialog } = useConfirm();
    const distribution = request.distribution ?? null;
    const bast = distribution?.bast ?? null;

    const currentFlow =
        request.status === 'perlu_perbaikan'
            ? FLOW.findIndex((step) => step.key === 'dalam_verifikasi')
            : FLOW.findIndex((step) => step.key === request.status);
    const isTerminal = ['ditolak', 'dibatalkan'].includes(request.status);

    const submitRequest = async () => {
        const approved = await confirm({
            message: 'Ajukan permohonan ini ke admin untuk diverifikasi?',
            title: 'Ajukan Permohonan',
            variant: 'default',
        });

        if (approved) {
            router.post(`/permohonan/${request.id}/ajukan`, undefined, {
                preserveScroll: true,
            });
        }
    };

    const cancelRequest = async () => {
        const approved = await confirm({
            message:
                'Batalkan permohonan ini? Permohonan yang dibatalkan tidak dapat diajukan kembali.',
            title: 'Batalkan Permohonan',
            variant: 'destructive',
        });

        if (approved) {
            router.post(`/permohonan/${request.id}/batal`, undefined, {
                preserveScroll: true,
            });
        }
    };

    const columns: Column<RequestDetail>[] = [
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
            key: 'requested',
            label: 'Dimohon',
            render: (row) => (
                <span className="text-xs font-medium">
                    {num(row.quantity_requested, 2)} {row.unit}
                </span>
            ),
        },
        {
            key: 'approved',
            label: 'Disetujui',
            render: (row) => (
                <span className="text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                    {num(row.quantity_approved, 2)} {row.unit}
                </span>
            ),
        },
        {
            key: 'distributed',
            label: 'Disalurkan',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {num(row.quantity_distributed ?? 0, 2)} {row.unit}
                </span>
            ),
        },
        {
            key: 'approval_reason',
            label: 'Alasan perubahan',
            render: (row) => (
                <span className="text-[11px] text-muted-foreground">
                    {row.approval_reason || '-'}
                </span>
            ),
        },
        {
            key: 'stock',
            label: 'Stok Saat Ini',
            render: (row) => (
                <span className="text-[11px] text-muted-foreground">
                    {num(row.pesticide?.stock_sum ?? 0, 2)}{' '}
                    {row.pesticide?.unit}
                </span>
            ),
        },
        {
            key: 'notes',
            label: 'Catatan',
            render: (row) =>
                row.notes ? (
                    <span className="text-[11px] text-muted-foreground">
                        {row.notes}
                    </span>
                ) : (
                    <span className="text-[11px] text-muted-foreground">-</span>
                ),
        },
    ];

    return (
        <>
            <Head title={`Permohonan ${request.number}`} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Detail Permohonan Bantuan Brigade"
                    title={request.number}
                    description={`Diajukan ${date(request.submitted_at ?? request.date)} • ${request.user?.name ?? '-'}`}
                    backHref="/permohonan"
                    backLabel="Kembali ke daftar permohonan"
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <a
                                    href={`/permohonan/${request.id}/cetak`}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer className="size-4" />{t('common.print')}</a>
                            </Button>
                            {canEdit && (
                                <Button asChild variant="outline" size="sm">
                                    <Link
                                        href={`/permohonan/${request.id}/edit`}
                                    >
                                        <Edit3 className="size-4" />{t('common.edit')}</Link>
                                </Button>
                            )}
                            {canCancel && (
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={cancelRequest}
                                >
                                    <XCircle className="size-4" /> Batalkan
                                </Button>
                            )}
                            {canEdit && (
                                <Button size="sm" onClick={submitRequest}>
                                    <Send className="size-4" /> Ajukan
                                </Button>
                            )}
                        </>
                    }
                />

                <SectionCard bodyClassName="p-4">
                    {isTerminal ? (
                        <div
                            className={cn(
                                'flex items-center gap-2 rounded-lg border p-3 text-xs font-medium',
                                request.status === 'ditolak'
                                    ? 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300'
                                    : 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
                            )}
                        >
                            {request.status === 'ditolak' ? (
                                <XCircle className="size-4" />
                            ) : (
                                <XCircle className="size-4" />
                            )}
                            Permohonan ini{' '}
                            {request.status === 'ditolak'
                                ? 'ditolak'
                                : 'dibatalkan'}
                            .
                            {request.admin_notes
                                ? ` Alasan: ${request.admin_notes}`
                                : ''}
                        </div>
                    ) : (
                        <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                            {FLOW.map((step, index) => {
                                const active = index <= currentFlow;
                                const isCurrent = step.key === request.status;

                                return (
                                    <div
                                        key={step.key}
                                        className="flex flex-1 items-center gap-2"
                                    >
                                        <div
                                            className={cn(
                                                'flex size-7 shrink-0 items-center justify-center rounded-full border text-[10px] font-bold',
                                                active
                                                    ? 'border-emerald-600 bg-emerald-600 text-white'
                                                    : 'border-border bg-muted text-muted-foreground',
                                                isCurrent &&
                                                    'ring-4 ring-emerald-500/15',
                                            )}
                                        >
                                            {index + 1}
                                        </div>
                                        <span
                                            className={cn(
                                                'text-[11px] font-medium',
                                                active
                                                    ? 'text-foreground'
                                                    : 'text-muted-foreground',
                                            )}
                                        >
                                            {step.label}
                                        </span>
                                        {index < FLOW.length - 1 && (
                                            <div
                                                className={cn(
                                                    'hidden h-px flex-1 sm:block',
                                                    index < currentFlow
                                                        ? 'bg-emerald-500'
                                                        : 'bg-border',
                                                )}
                                            />
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                    )}
                    {request.status === 'perlu_perbaikan' && (
                        <div className="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                            Permohonan dikembalikan untuk perbaikan.
                            {request.admin_notes
                                ? ` Catatan admin: ${request.admin_notes}`
                                : ''}
                        </div>
                    )}
                </SectionCard>

                <div className="grid gap-4 xl:grid-cols-3">
                    <div className="space-y-4 xl:col-span-2">
                        <SectionCard
                            title="Informasi Permohonan"
                            icon={<ClipboardList className="size-4" />}
                        >
                            <div className="grid gap-x-8 md:grid-cols-2">
                                <SummaryRow
                                    label="Nomor"
                                    value={
                                        <span className="font-mono">
                                            {request.number}
                                        </span>
                                    }
                                />
                                <SummaryRow
                                    label={t('common.status')}
                                    value={
                                        <StatusBadge
                                            value={request.status}
                                            label={
                                                request.status_label ??
                                                undefined
                                            }
                                        />
                                    }
                                />
                                <SummaryRow
                                    label={t('common.date')}
                                    value={date(request.date)}
                                />
                                <SummaryRow
                                    label="Petugas"
                                    value={request.user?.name ?? '-'}
                                />
                                <SummaryRow
                                    label="Jenis Dampak"
                                    value={
                                        request.impact_type === 'dpi'
                                            ? `DPI · ${request.dpi_hazard_type ?? '-'}`
                                            : 'Organisme Pengganggu Tumbuhan (OPT)'
                                    }
                                />
                                <SummaryRow
                                    label="Komoditas"
                                    value={request.commodity?.name ?? '-'}
                                />
                                <SummaryRow
                                    label="OPT Sasaran"
                                    value={request.opt_target?.name ?? '-'}
                                />
                                <SummaryRow
                                    label="Kelompok Tani"
                                    value={
                                        request.farmer_group ||
                                        request.user?.kelompok_tani ||
                                        '-'
                                    }
                                />
                                <SummaryRow
                                    label="Kabupaten"
                                    value={
                                        request.kabupaten ||
                                        request.user?.kabupaten ||
                                        '-'
                                    }
                                />
                                <SummaryRow
                                    label="Kecamatan"
                                    value={
                                        request.kecamatan ||
                                        request.user?.kecamatan ||
                                        '-'
                                    }
                                />
                                <SummaryRow
                                    label="Desa"
                                    value={
                                        request.desa ||
                                        request.user?.desa ||
                                        '-'
                                    }
                                />
                                <SummaryRow
                                    label="Luas Serangan"
                                    value={`${num(request.attack_area, 2)} Ha`}
                                />
                                <SummaryRow
                                    label="Luas Pengendalian"
                                    value={`${num(request.control_area, 2)} Ha`}
                                />
                                <SummaryRow
                                    label="Metode"
                                    value={request.method || '-'}
                                />
                                <SummaryRow
                                    label="Diajukan Pada"
                                    value={dateTime(request.submitted_at)}
                                />
                                <SummaryRow
                                    label="Alasan"
                                    value={request.reason || '-'}
                                />
                                <SummaryRow
                                    label="Catatan"
                                    value={request.notes || '-'}
                                />
                            </div>
                            {request.admin_notes && (
                                <p className="mt-3 rounded-lg border border-border bg-muted/40 p-3 text-[11px] text-muted-foreground">
                                    Catatan admin: {request.admin_notes}
                                </p>
                            )}
                        </SectionCard>

                        <SectionCard
                            title="Rincian Kebutuhan Pestisida"
                            subtitle={`${details.length} item dimohonkan`}
                            icon={<Sprout className="size-4" />}
                            bodyClassName="p-0"
                        >
                            <DataTable
                                columns={columns}
                                rows={details}
                                rowKey={(row) => row.id}
                                empty="Belum ada rincian pestisida."
                            />
                        </SectionCard>

                        {distribution && (
                            <SectionCard
                                title="Pengeluaran & BAST"
                                subtitle="Distribusi yang terkait dengan permohonan ini"
                                icon={<Truck className="size-4" />}
                            >
                                <div className="grid gap-3 md:grid-cols-2">
                                    <div className="rounded-lg border border-border p-3">
                                        <p className="text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                            Pengeluaran
                                        </p>
                                        <p className="mt-1 font-mono text-xs font-semibold">
                                            {distribution.number}
                                        </p>
                                        <p className="text-[11px] text-muted-foreground">
                                            {date(distribution.date)} •{' '}
                                            {num(
                                                distribution.total_quantity,
                                                2,
                                            )}{' '}
                                            unit
                                        </p>
                                        <Button
                                            asChild
                                            variant="outline"
                                            size="sm"
                                            className="mt-2 h-7 text-[11px]"
                                        >
                                            <Link
                                                href={`/pengeluaran/${distribution.id}`}
                                            >
                                                Lihat Pengeluaran
                                            </Link>
                                        </Button>
                                    </div>
                                    <div className="rounded-lg border border-border p-3">
                                        <p className="text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                            BAST
                                        </p>
                                        {bast ? (
                                            <>
                                                <p className="mt-1 font-mono text-xs font-semibold">
                                                    {bast.number}
                                                </p>
                                                <div className="mt-1">
                                                    <StatusBadge
                                                        value={bast.status}
                                                    />
                                                </div>
                                                <Button
                                                    asChild
                                                    variant="outline"
                                                    size="sm"
                                                    className="mt-2 h-7 text-[11px]"
                                                >
                                                    <Link
                                                        href={`/bast/${bast.id}`}
                                                    >
                                                        <FileSignature className="size-3" />{' '}
                                                        Kelola BAST
                                                    </Link>
                                                </Button>
                                            </>
                                        ) : (
                                            <p className="mt-1 text-[11px] text-muted-foreground">
                                                BAST belum diterbitkan.
                                            </p>
                                        )}
                                    </div>
                                </div>
                            </SectionCard>
                        )}
                    </div>

                    <div className="space-y-4">
                        <SectionCard
                            title="Lampiran"
                            icon={<FileText className="size-4" />}
                        >
                            <div className="space-y-2">
                                {request.document_path ? (
                                    <a
                                        href={`/permohonan/${request.id}/dokumen/document`}
                                        className="flex items-center gap-2 rounded-lg border border-border p-2.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-950/30"
                                    >
                                        <Download className="size-4" /> Dokumen
                                        Pendukung
                                    </a>
                                ) : (
                                    <p className="text-[11px] text-muted-foreground">
                                        Tidak ada dokumen pendukung.
                                    </p>
                                )}
                                {request.photo_path ? (
                                    <a
                                        href={`/permohonan/${request.id}/dokumen/photo`}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="flex items-center gap-2 rounded-lg border border-border p-2.5 text-xs font-medium text-sky-700 hover:bg-sky-50 dark:text-sky-400 dark:hover:bg-sky-950/30"
                                    >
                                        <ImageIcon className="size-4" /> Foto
                                        Gejala Serangan
                                    </a>
                                ) : (
                                    <p className="text-[11px] text-muted-foreground">
                                        Tidak ada foto lampiran.
                                    </p>
                                )}
                            </div>
                        </SectionCard>

                        <SectionCard
                            title="Riwayat Status & Penyaluran"
                            icon={<ClipboardCheck className="size-4" />}
                        >
                            <div className="space-y-0">
                                <SummaryRow
                                    label="Status saat ini"
                                    value={
                                        request.status_label ?? request.status
                                    }
                                />
                                <SummaryRow
                                    label="Jumlah item"
                                    value={details.length}
                                />
                            </div>
                            <ol className="mt-3 space-y-3 border-l border-border pl-4">
                                {history.length > 0 ? (
                                    history.map((entry) => (
                                        <li key={entry.id} className="relative">
                                            <span className="absolute top-1 -left-5.25 size-2 rounded-full bg-emerald-600" />
                                            <p className="text-[11px] font-semibold">
                                                {entry.description}
                                            </p>
                                            <p className="text-[10px] text-muted-foreground">
                                                {dateTime(entry.created_at)} ·{' '}
                                                {entry.user || 'Sistem'}
                                            </p>
                                        </li>
                                    ))
                                ) : (
                                    <li className="text-[11px] text-muted-foreground">
                                        Belum ada riwayat perubahan.
                                    </li>
                                )}
                            </ol>
                        </SectionCard>

                        <SectionCard
                            title="Pemohon"
                            icon={<User className="size-4" />}
                        >
                            <div className="space-y-0">
                                <SummaryRow
                                    label={t('common.name')}
                                    value={request.user?.name ?? '-'}
                                />
                                <SummaryRow
                                    label="NIP"
                                    value={request.user?.nip || '-'}
                                />
                                <SummaryRow
                                    label="Telepon"
                                    value={request.user?.phone || '-'}
                                />
                                <SummaryRow
                                    label="Kelompok Tani"
                                    value={
                                        request.farmer_group ||
                                        request.user?.kelompok_tani ||
                                        '-'
                                    }
                                />
                            </div>
                            <p className="mt-2 flex items-start gap-1.5 text-[11px] text-muted-foreground">
                                <MapPin className="mt-0.5 size-3.5 shrink-0 text-emerald-600" />
                                {request.desa || request.user?.desa || '-'},{' '}
                                {request.kecamatan ||
                                    request.user?.kecamatan ||
                                    '-'}
                                ,{' '}
                                {request.kabupaten ||
                                    request.user?.kabupaten ||
                                    '-'}
                            </p>
                        </SectionCard>

                        <Button
                            asChild
                            variant="ghost"
                            size="sm"
                            className="w-full"
                        >
                            <Link href="/permohonan">
                                <ArrowLeft className="size-4" />{t('common.back')}</Link>
                        </Button>
                    </div>
                </div>

                <p className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                    <CheckCircle2 className="size-3" /> Persetujuan tidak
                    mengurangi stok. Stok berkurang saat pengeluaran diproses
                    dan BAST diterbitkan.
                </p>
            </div>
            {dialog}
        </>
    );
}

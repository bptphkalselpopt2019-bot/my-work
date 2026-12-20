import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Boxes,
    CheckCircle2,
    ClipboardList,
    FileText,
    Printer,
    Send,
    Trash2,
    TrendingUp,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
    SummaryRow,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { useConfirm } from '@/components/shared';
import { date, num } from '@/lib/format';
import type { StockRequest } from '@/types';
import { cn } from '@/lib/utils';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    stockRequest: StockRequest;
    stock: number;
};

const FLOW = [
    { key: 'draft', label: 'Draft' },
    { key: 'diajukan', label: 'Diajukan' },
    { key: 'dalam_proses', label: 'Dalam Proses' },
    { key: 'disetujui', label: 'Disetujui' },
    { key: 'terpenuhi', label: 'Terpenuhi' },
];

export default function StockRequestShow({ stockRequest, stock }: Props) {
    const { t } = useI18n();
    const currentFlow = FLOW.findIndex((step) => step.key === stockRequest.status);
    const isTerminal = ['ditolak', 'terpenuhi_sebagian'].includes(stockRequest.status);
    const [mode, setMode] = useState<'status' | 'note'>('status');
    const { confirm, dialog } = useConfirm();

    const statusForm = useForm({
        status: stockRequest.status,
        notes: stockRequest.notes ?? '',
    });

    const updateStatus = async (status: string) => {
        statusForm.setData('status', status);

        const approved = await confirm({
            message: `Ubah status menjadi "${status}"? Petugas akan menerima pembaruan.`,
            title: 'Ubah Status',
            variant: status === 'ditolak' ? 'destructive' : 'default',
        });

        if (approved) {
            statusForm.post(`/permohonan-stok/${stockRequest.id}/status`, {
                preserveScroll: true,
            });
        }
    };

    const saveNotes = (event: React.FormEvent) => {
        event.preventDefault();
        statusForm.post(`/permohonan-stok/${stockRequest.id}/status`, {
            preserveScroll: true,
        });
    };

    const remove = async () => {
        const approved = await confirm({
            message: `Hapus permohonan stok ${stockRequest.number}? Hanya draft yang dapat dihapus.`,
            title: 'Hapus Permohonan Stok',
            variant: 'destructive',
        });

        if (approved) {
            router.delete(`/permohonan-stok/${stockRequest.id}`);
        }
    };

    const gap = Number(stockRequest.proposed_quantity) - stock;

    return (
        <>
            <Head title={`Permohonan Stok ${stockRequest.number}`} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Permohonan Stok"
                    title={stockRequest.number}
                    description={`Usulan pengadaan ${stockRequest.pesticide?.trade_name ?? '-'} tanggal ${date(stockRequest.date)}.`}
                    backHref="/permohonan-stok"
                    backLabel="Kembali ke permohonan stok"
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <a
                                    href={`/permohonan-stok/${stockRequest.id}/cetak`}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer className="size-4" />{t('common.print')}</a>
                            </Button>
                            {stockRequest.status === 'draft' && (
                                <>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => updateStatus('diajukan')}
                                    >
                                        <Send className="size-4" /> Ajukan
                                    </Button>
                                    <Button variant="outline" size="sm" onClick={remove}>
                                        <Trash2 className="size-4" />{t('common.delete')}</Button>
                                </>
                            )}
                        </>
                    }
                />

                <SectionCard bodyClassName="p-4">
                    {isTerminal ? (
                        <div
                            className={cn(
                                'flex items-center gap-2 rounded-lg border p-3 text-xs font-medium',
                                stockRequest.status === 'ditolak'
                                    ? 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300'
                                    : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
                            )}
                        >
                            {stockRequest.status === 'ditolak' ? (
                                <XCircle className="size-4" />
                            ) : (
                                <TrendingUp className="size-4" />
                            )}
                            Status: {stockRequest.status_label ?? stockRequest.status}.{' '}
                            {stockRequest.notes || ''}
                        </div>
                    ) : (
                        <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                            {FLOW.map((step, index) => {
                                const active = index <= currentFlow;
                                const isCurrent = step.key === stockRequest.status;

                                return (
                                    <div key={step.key} className="flex flex-1 items-center gap-2">
                                        <div
                                            className={cn(
                                                'flex size-7 shrink-0 items-center justify-center rounded-full border text-[10px] font-bold',
                                                active
                                                    ? 'border-emerald-600 bg-emerald-600 text-white'
                                                    : 'border-border bg-muted text-muted-foreground',
                                                isCurrent && 'ring-4 ring-emerald-500/15',
                                            )}
                                        >
                                            {index + 1}
                                        </div>
                                        <span
                                            className={cn(
                                                'text-[11px] font-medium',
                                                active ? 'text-foreground' : 'text-muted-foreground',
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
                </SectionCard>

                <div className="grid gap-4 xl:grid-cols-3">
                    <div className="space-y-4 xl:col-span-2">
                        <SectionCard
                            title="Informasi Usulan"
                            icon={<ClipboardList className="size-4" />}
                        >
                            <div className="grid gap-x-8 md:grid-cols-2">
                                <SummaryRow label="Nomor" value={<span className="font-mono">{stockRequest.number}</span>} />
                                <SummaryRow
                                    label={t('common.status')}
                                    value={
                                        <StatusBadge
                                            value={stockRequest.status}
                                            label={stockRequest.status_label ?? undefined}
                                        />
                                    }
                                />
                                <SummaryRow label={t('common.date')} value={date(stockRequest.date)} />
                                <SummaryRow
                                    label="Prioritas"
                                    value={<StatusBadge value={stockRequest.priority} />}
                                />
                                <SummaryRow
                                    label={t('common.pesticide')}
                                    value={stockRequest.pesticide?.trade_name ?? '-'}
                                />
                                <SummaryRow
                                    label="Golongan"
                                    value={stockRequest.pesticide?.category?.name ?? '-'}
                                />
                                <SummaryRow
                                    label="Stok Saat Ini"
                                    value={`${num(stock, 2)} ${stockRequest.pesticide?.unit ?? ''}`}
                                />
                                <SummaryRow
                                    label="Stok Minimum"
                                    value={`${num(stockRequest.pesticide?.min_stock, 2)} ${stockRequest.pesticide?.unit ?? ''}`}
                                />
                                <SummaryRow
                                    label="Pemakaian / Bulan"
                                    value={`${num(stockRequest.previous_usage, 2)} ${stockRequest.pesticide?.unit ?? ''}`}
                                />
                                <SummaryRow
                                    label="Belum Terpenuhi"
                                    value={`${num(stockRequest.unmet_requests, 2)} ${stockRequest.pesticide?.unit ?? ''}`}
                                />
                                <SummaryRow
                                    label="Kebutuhan"
                                    value={`${num(stockRequest.needed_quantity, 2)} ${stockRequest.pesticide?.unit ?? ''}`}
                                />
                                <SummaryRow
                                    label="Diusulkan"
                                    value={
                                        <span className="font-semibold text-emerald-700 dark:text-emerald-400">
                                            {num(stockRequest.proposed_quantity, 2)}{' '}
                                            {stockRequest.pesticide?.unit ?? ''}
                                        </span>
                                    }
                                />
                                <SummaryRow label="Dibuat Oleh" value={stockRequest.creator?.name ?? '-'} />
                            </div>
                            {stockRequest.reason && (
                                <p className="mt-3 rounded-lg bg-muted/50 p-3 text-[11px] text-muted-foreground">
                                    Alasan: {stockRequest.reason}
                                </p>
                            )}
                            {stockRequest.notes && (
                                <p className="mt-3 rounded-lg border border-border p-3 text-[11px] text-muted-foreground">
                                    Catatan: {stockRequest.notes}
                                </p>
                            )}
                        </SectionCard>

                        <SectionCard
                            title="Analisis Kebutuhan"
                            subtitle="Perbandingan usulan dengan stok aktual"
                            icon={<TrendingUp className="size-4" />}
                        >
                            <div className="grid gap-3 sm:grid-cols-3">
                                <div className="rounded-lg border border-border p-3">
                                    <p className="text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                        Stok Aktual
                                    </p>
                                    <p className="mt-1 text-lg font-bold">
                                        {num(stock, 2)}
                                    </p>
                                    <p className="text-[10px] text-muted-foreground">
                                        {stockRequest.pesticide?.unit}
                                    </p>
                                </div>
                                <div className="rounded-lg border border-border p-3">
                                    <p className="text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                        Diusulkan
                                    </p>
                                    <p className="mt-1 text-lg font-bold text-emerald-700 dark:text-emerald-400">
                                        {num(stockRequest.proposed_quantity, 2)}
                                    </p>
                                    <p className="text-[10px] text-muted-foreground">
                                        {stockRequest.pesticide?.unit}
                                    </p>
                                </div>
                                <div className="rounded-lg border border-border p-3">
                                    <p className="text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                        Selisih
                                    </p>
                                    <p
                                        className={cn(
                                            'mt-1 text-lg font-bold',
                                            gap > 0
                                                ? 'text-amber-600'
                                                : 'text-emerald-700 dark:text-emerald-400',
                                        )}
                                    >
                                        {gap > 0 ? '+' : ''}
                                        {num(gap, 2)}
                                    </p>
                                    <p className="text-[10px] text-muted-foreground">
                                        {gap > 0 ? 'Perlu pengadaan' : 'Stok memadai'}
                                    </p>
                                </div>
                            </div>
                        </SectionCard>
                    </div>

                    <div className="space-y-4">
                        <SectionCard title="Perbarui Status" icon={<CheckCircle2 className="size-4" />}>
                            <div className="mb-3 grid grid-cols-2 gap-1 rounded-lg border border-border p-1">
                                <button
                                    type="button"
                                    onClick={() => setMode('status')}
                                    aria-pressed={mode === 'status'}
                                    className={
                                        mode === 'status'
                                            ? 'rounded-md bg-emerald-600 px-2 py-1.5 text-[11px] font-semibold text-white'
                                            : 'rounded-md px-2 py-1.5 text-[11px] font-medium text-muted-foreground hover:bg-muted'
                                    }
                                >
                                    Ubah Status
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setMode('note')}
                                    aria-pressed={mode === 'note'}
                                    className={
                                        mode === 'note'
                                            ? 'rounded-md bg-sky-600 px-2 py-1.5 text-[11px] font-semibold text-white'
                                            : 'rounded-md px-2 py-1.5 text-[11px] font-medium text-muted-foreground hover:bg-muted'
                                    }
                                >
                                    Catatan
                                </button>
                            </div>

                            {mode === 'status' ? (
                                <div className="space-y-3">
                                    <Field label="Status Baru">
                                        <NativeSelect
                                            value={statusForm.data.status}
                                            onChange={(event) =>
                                                statusForm.setData('status', event.target.value)
                                            }
                                        >
                                            <option value="draft">{t('common.draft')}</option>
                                            <option value="diajukan">{t('common.submitted')}</option>
                                            <option value="dalam_proses">{t('common.inProcess')}</option>
                                            <option value="disetujui">{t('common.approved')}</option>
                                            <option value="ditolak">{t('common.rejected')}</option>
                                            <option value="terpenuhi_sebagian">{t('common.partiallyFulfilled')}</option>
                                            <option value="terpenuhi">{t('common.fulfilled')}</option>
                                        </NativeSelect>
                                    </Field>
                                    <Button
                                        type="button"
                                        size="sm"
                                        className="w-full"
                                        disabled={statusForm.processing}
                                        onClick={() => updateStatus(statusForm.data.status)}
                                    >
                                        Simpan Status
                                    </Button>
                                </div>
                            ) : (
                                <form onSubmit={saveNotes} className="space-y-3">
                                    <Field label="Catatan / Keterangan">
                                        <NativeTextarea
                                            rows={4}
                                            value={statusForm.data.notes}
                                            onChange={(event) =>
                                                statusForm.setData('notes', event.target.value)
                                            }
                                            placeholder="Tambahkan catatan tindak lanjut"
                                        />
                                    </Field>
                                    <Button
                                        type="submit"
                                        size="sm"
                                        className="w-full"
                                        disabled={statusForm.processing}
                                    >
                                        Simpan Catatan
                                    </Button>
                                </form>
                            )}
                        </SectionCard>

                        <SectionCard title="Ringkasan" icon={<Boxes className="size-4" />}>
                            <div className="space-y-0">
                                <SummaryRow label="Total Usulan" value={num(stockRequest.proposed_quantity, 2)} />
                                <SummaryRow label="Kebutuhan" value={num(stockRequest.needed_quantity, 2)} />
                                <SummaryRow label="Stok" value={num(stock, 2)} />
                                <SummaryRow
                                    label={t('common.status')}
                                    value={<StatusBadge value={stockRequest.status} />}
                                />
                            </div>
                        </SectionCard>

                        <SectionCard title="Dokumen">
                            <p className="text-[11px] text-muted-foreground">
                                Cetak permohonan stok untuk diajukan ke pimpinan atau bagian
                                pengadaan. Dokumen memuat perhitungan kebutuhan dan ruang tanda
                                tangan.
                            </p>
                            <Button asChild variant="outline" size="sm" className="mt-3 w-full">
                                <a
                                    href={`/permohonan-stok/${stockRequest.id}/cetak`}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <FileText className="size-4" /> Cetak Permohonan Stok
                                </a>
                            </Button>
                        </SectionCard>

                        <Button asChild variant="ghost" size="sm" className="w-full">
                            <Link href="/permohonan-stok">
                                <ArrowLeft className="size-4" />{t('common.back')}</Link>
                        </Button>
                    </div>
                </div>

                <p className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                    <Boxes className="size-3" /> Usulan ini tidak mengubah stok. Stok hanya bertambah
                    melalui pengadaan yang diterima.
                </p>
            </div>
            {dialog}
        </>
    );
}

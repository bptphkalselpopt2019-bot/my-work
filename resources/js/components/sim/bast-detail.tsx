import { Link, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    Download,
    FileSignature,
    FileText,
    History,
    Printer,
    Send,
    ShieldCheck,
    Upload,
    Undo2,
} from 'lucide-react';
import { useRef, useState } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import {
    Field,
    NativeTextarea,
    SummaryRow,
} from '@/components/sim/form';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { date, dateTime, num } from '@/lib/format';
import type { BastDocument, DistributionDetail } from '@/types';

type Props = {
    bast: BastDocument;
    canUpload?: boolean;
    canVerify?: boolean;
};

export function BastDetail({
    bast,
    canUpload = false,
    canVerify = false,
}: Props) {
    const fileInput = useRef<HTMLInputElement>(null);
    const [file, setFile] = useState<File | null>(null);
    const [adminNotes, setAdminNotes] = useState('');
    const [mode, setMode] = useState<'verify' | 'revision'>('verify');

    const uploadForm = useForm({ file: null as File | null, notes: '' });
    const verifyForm = useForm({ admin_notes: '' });
    const revisionForm = useForm({ admin_notes: '' });

    const details = bast.distribution?.details ?? [];
    const uploads = [...(bast.uploads ?? [])].sort(
        (a, b) => +new Date(b.created_at) - +new Date(a.created_at),
    );

    const canUploadNow =
        canUpload &&
        ['menunggu_upload', 'perlu_perbaikan'].includes(bast.status);
    const canVerifyNow = canVerify && bast.status === 'menunggu_verifikasi';

    const submitUpload = (event: React.FormEvent) => {
        event.preventDefault();

        if (!file) {
            window.alert('Pilih berkas BAST bertanda tangan terlebih dahulu.');
            return;
        }

        uploadForm.setData('file', file);
        uploadForm.post(`/bast/${bast.id}/unggah`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setFile(null);
                uploadForm.reset();
            },
        });
    };

    const submitVerification = () => {
        if (mode === 'verify') {
            if (
                window.confirm(
                    'Verifikasi BAST ini? Permohonan akan dinyatakan selesai dan riwayat bantuan terkunci.',
                )
            ) {
                verifyForm.post(`/bast/${bast.id}/verifikasi`, {
                    preserveScroll: true,
                });
            }
            return;
        }

        if (!adminNotes.trim()) {
            window.alert('Catatan perbaikan wajib diisi.');
            return;
        }

        revisionForm.setData('admin_notes', adminNotes);
        revisionForm.post(`/bast/${bast.id}/perbaikan`, {
            preserveScroll: true,
        });
    };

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
            key: 'quantity',
            label: 'Jumlah',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {num(row.quantity, 2)} {row.unit}
                </span>
            ),
        },
    ];

    return (
        <div className="grid gap-4 xl:grid-cols-3">
            <div className="space-y-4 xl:col-span-2">
                <SectionCard
                    title="Informasi BAST"
                    icon={<FileSignature className="size-4" />}
                >
                    <div className="grid gap-x-8 md:grid-cols-2">
                        <SummaryRow
                            label="Nomor BAST"
                            value={
                                <span className="font-mono">{bast.number}</span>
                            }
                        />
                        <SummaryRow label="Tanggal" value={date(bast.date)} />
                        <SummaryRow
                            label="Status"
                            value={<StatusBadge value={bast.status} />}
                        />
                        <SummaryRow
                            label="Permohonan"
                            value={bast.request?.number ?? '-'}
                        />
                        <SummaryRow
                            label="Petugas"
                            value={bast.request?.user?.name ?? '-'}
                        />
                        <SummaryRow
                            label="Komoditas"
                            value={bast.request?.commodity?.name ?? '-'}
                        />
                        <SummaryRow
                            label="OPT"
                            value={bast.request?.opt_target?.name ?? '-'}
                        />
                        <SummaryRow
                            label="Pengeluaran"
                            value={bast.distribution?.number ?? '-'}
                        />
                        <SummaryRow
                            label="Diserahkan Oleh"
                            value={bast.distribution?.issued_by || '-'}
                        />
                        <SummaryRow
                            label="Diterima Oleh"
                            value={bast.distribution?.received_by || '-'}
                        />
                        <SummaryRow
                            label="Lokasi Penyerahan"
                            value={
                                bast.distribution?.location ||
                                bast.address ||
                                '-'
                            }
                        />
                        <SummaryRow
                            label="Diverifikasi Oleh"
                            value={bast.verifier?.name ?? '-'}
                        />
                        <SummaryRow
                            label="Waktu Verifikasi"
                            value={dateTime(bast.verified_at)}
                        />
                    </div>
                    {bast.admin_notes && (
                        <p className="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                            Catatan admin: {bast.admin_notes}
                        </p>
                    )}
                </SectionCard>

                <SectionCard
                    title="Rincian Barang"
                    subtitle="Barang yang diserahkan sesuai pengeluaran"
                    bodyClassName="p-0"
                >
                    <DataTable
                        columns={columns}
                        rows={details}
                        rowKey={(row) => row.id}
                    />
                </SectionCard>

                <SectionCard
                    title="Dokumen Terunggah"
                    subtitle={`${uploads.length} berkas BAST bertanda tangan`}
                    icon={<FileText className="size-4" />}
                    bodyClassName="p-0"
                >
                    {uploads.length === 0 ? (
                        <p className="px-5 py-8 text-center text-xs text-muted-foreground">
                            Belum ada dokumen BAST yang diunggah.
                        </p>
                    ) : (
                        <ul className="divide-y divide-border">
                            {uploads.map((upload) => (
                                <li
                                    key={upload.id}
                                    className="flex flex-wrap items-center justify-between gap-3 px-5 py-3"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-xs font-semibold">
                                            {upload.original_name}
                                        </p>
                                        <p className="text-[10px] text-muted-foreground">
                                            {dateTime(upload.created_at)} •{' '}
                                            {upload.uploader?.name ?? '-'}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <StatusBadge value={upload.status} />
                                        <Button
                                            asChild
                                            variant="outline"
                                            size="sm"
                                            className="h-7 gap-1 text-[11px]"
                                        >
                                            <a
                                                href={`/bast/${bast.id}/dokumen/${upload.id}`}
                                            >
                                                <Download className="size-3" />{' '}
                                                Unduh
                                            </a>
                                        </Button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </SectionCard>

                <SectionCard
                    title="Riwayat Status"
                    subtitle="Jejak audit perubahan status BAST"
                    icon={<History className="size-4" />}
                >
                    <ol className="relative space-y-4 border-l border-border pl-5">
                        {(bast.histories ?? []).length === 0 && (
                            <li className="text-xs text-muted-foreground">
                                Belum ada riwayat status.
                            </li>
                        )}
                        {[...(bast.histories ?? [])]
                            .sort(
                                (a, b) =>
                                    +new Date(a.created_at) -
                                    +new Date(b.created_at),
                            )
                            .map((history) => (
                                <li key={history.id} className="relative">
                                    <span className="absolute top-1 -left-[25px] size-2.5 rounded-full border-2 border-background bg-emerald-500" />
                                    <div className="flex flex-wrap items-center gap-2">
                                        <StatusBadge value={history.status} />
                                        <span className="text-[10px] text-muted-foreground">
                                            {dateTime(history.created_at)} •{' '}
                                            {history.user?.name ?? 'Sistem'}
                                        </span>
                                    </div>
                                    <p className="mt-1 text-[11px] text-muted-foreground">
                                        {history.notes || '-'}
                                    </p>
                                </li>
                            ))}
                    </ol>
                </SectionCard>
            </div>

            <div className="space-y-4">
                <SectionCard
                    title="Aksi Dokumen"
                    icon={<Send className="size-4" />}
                >
                    <div className="space-y-2">
                        <Button
                            asChild
                            variant="outline"
                            size="sm"
                            className="w-full"
                        >
                            <a
                                href={`/bast/${bast.id}/cetak`}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <Printer className="size-4" /> Cetak / Simpan
                                PDF
                            </a>
                        </Button>
                        {bast.request && (
                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                className="w-full"
                            >
                                <Link href={`/permohonan/${bast.request.id}`}>
                                    <FileText className="size-4" /> Lihat
                                    Permohonan
                                </Link>
                            </Button>
                        )}
                    </div>
                </SectionCard>

                {canUploadNow && (
                    <SectionCard
                        title="Unggah BAST Bertanda Tangan"
                        subtitle="Format PDF/JPG/PNG maksimal 10 MB"
                        icon={<Upload className="size-4" />}
                    >
                        <form onSubmit={submitUpload} className="space-y-3">
                            <input
                                ref={fileInput}
                                type="file"
                                accept="application/pdf,image/jpeg,image/png"
                                className="hidden"
                                onChange={(event) =>
                                    setFile(event.target.files?.[0] ?? null)
                                }
                            />
                            <button
                                type="button"
                                onClick={() => fileInput.current?.click()}
                                className="flex w-full flex-col items-center gap-1 rounded-lg border border-dashed border-border px-3 py-6 text-center transition hover:border-emerald-400 hover:bg-emerald-50/40 dark:hover:bg-emerald-950/20"
                            >
                                <Upload className="size-5 text-emerald-600" />
                                <span className="text-xs font-semibold">
                                    {file ? file.name : 'Pilih berkas BAST'}
                                </span>
                                <span className="text-[10px] text-muted-foreground">
                                    {file
                                        ? `${(file.size / 1024 / 1024).toFixed(2)} MB`
                                        : 'Klik untuk memilih berkas'}
                                </span>
                            </button>
                            <Field label="Catatan Unggahan">
                                <NativeTextarea
                                    rows={2}
                                    value={uploadForm.data.notes}
                                    onChange={(event) =>
                                        uploadForm.setData(
                                            'notes',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Opsional"
                                />
                            </Field>
                            <Button
                                type="submit"
                                size="sm"
                                className="w-full"
                                disabled={uploadForm.processing}
                            >
                                <Upload className="size-4" /> Unggah Dokumen
                            </Button>
                        </form>
                    </SectionCard>
                )}

                {canVerifyNow && (
                    <SectionCard
                        title="Verifikasi BAST"
                        icon={<ShieldCheck className="size-4" />}
                    >
                        <div className="space-y-3">
                            <div className="grid grid-cols-2 gap-1 rounded-lg border border-border p-1">
                                <button
                                    type="button"
                                    onClick={() => setMode('verify')}
                                    className={
                                        mode === 'verify'
                                            ? 'rounded-md bg-emerald-600 px-2 py-1.5 text-[11px] font-semibold text-white'
                                            : 'rounded-md px-2 py-1.5 text-[11px] font-medium text-muted-foreground hover:bg-muted'
                                    }
                                >
                                    Verifikasi
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setMode('revision')}
                                    className={
                                        mode === 'revision'
                                            ? 'rounded-md bg-amber-600 px-2 py-1.5 text-[11px] font-semibold text-white'
                                            : 'rounded-md px-2 py-1.5 text-[11px] font-medium text-muted-foreground hover:bg-muted'
                                    }
                                >
                                    Perbaikan
                                </button>
                            </div>

                            <Field label="Catatan Admin">
                                <NativeTextarea
                                    rows={3}
                                    value={adminNotes}
                                    onChange={(event) =>
                                        setAdminNotes(event.target.value)
                                    }
                                    placeholder={
                                        mode === 'verify'
                                            ? 'Catatan verifikasi (opsional)'
                                            : 'Alasan perbaikan wajib diisi'
                                    }
                                />
                            </Field>

                            <Button
                                type="button"
                                size="sm"
                                className="w-full"
                                onClick={submitVerification}
                                disabled={
                                    verifyForm.processing ||
                                    revisionForm.processing
                                }
                            >
                                {mode === 'verify' ? (
                                    <>
                                        <CheckCircle2 className="size-4" />{' '}
                                        Verifikasi BAST
                                    </>
                                ) : (
                                    <>
                                        <Undo2 className="size-4" /> Minta
                                        Perbaikan
                                    </>
                                )}
                            </Button>
                        </div>
                    </SectionCard>
                )}

                <SectionCard title="Panduan">
                    <ol className="list-decimal space-y-1.5 pl-4 text-[11px] leading-relaxed text-muted-foreground">
                        <li>
                            Cetak BAST melalui tombol cetak, lalu tanda tangani
                            oleh petugas dan penerima.
                        </li>
                        <li>
                            Unggah hasil pindaian dalam format PDF atau foto
                            yang jelas.
                        </li>
                        <li>
                            Admin memverifikasi dokumen; bila perlu perbaikan,
                            unggah ulang.
                        </li>
                        <li>
                            Setelah terverifikasi, permohonan dinyatakan selesai
                            dan masuk riwayat bantuan.
                        </li>
                    </ol>
                </SectionCard>
            </div>
        </div>
    );
}

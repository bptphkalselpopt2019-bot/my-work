import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    ClipboardCheck,
    FileText,
    ShieldX,
    Truck,
    Undo2,
    User,
} from 'lucide-react';
import { useState } from 'react';
import {
    Field,
    inputClass,
    NativeTextarea,
    SummaryRow,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { useConfirm, DatePicker } from '@/components/shared';
import { date, num, today } from '@/lib/format';
import type { PesticideRequest } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    request: PesticideRequest;
    stocks: Record<string, number>;
};

export default function VerificationShow({ request, stocks }: Props) {
    const { t } = useI18n();
    const details = request.details ?? [];
    const initialLocation = [
        request.desa || request.user?.desa,
        request.kecamatan || request.user?.kecamatan,
        request.kabupaten || request.user?.kabupaten,
    ]
        .filter(Boolean)
        .join(', ');
    const pageErrors = usePage().props.errors as
        | Record<string, string>
        | undefined;
    const workflowErrors = ['stock', 'request', 'items']
        .map((key) => pageErrors?.[key])
        .filter((message): message is string => Boolean(message));
    const [mode, setMode] = useState<'approve' | 'reject' | 'revision'>(
        'approve',
    );
    const [notes, setNotes] = useState('');
    const { confirm, dialog } = useConfirm();

    const approveForm = useForm({
        admin_notes: '',
        items: details.map((detail) => ({
            id: detail.id,
            quantity_approved:
                Number(detail.quantity_approved) > 0
                    ? String(detail.quantity_approved)
                    : String(detail.quantity_requested),
            approval_reason: detail.approval_reason ?? '',
        })),
    });

    const actionForm = useForm({ admin_notes: '' });

    const canBegin = request.status === 'diajukan';
    const canDecide = request.status === 'dalam_verifikasi';
    const canPrepare = request.status === 'disetujui';
    const canDistribute = request.status === 'penyiapan_barang';
    const distributionForm = useForm({
        date: today(),
        issued_by: request.approver?.name ?? 'Administrator Brigade',
        received_by: request.user?.name ?? '',
        location: initialLocation,
        notes: '',
    });

    const submitDecision = async () => {
        if (mode === 'approve') {
            const approved = approveForm.data.items.reduce(
                (sum, item) => sum + Number(item.quantity_approved || 0),
                0,
            );

            if (approved <= 0) {
                window.alert('Jumlah yang disetujui harus lebih dari nol.');
                return;
            }

            const confirmed = await confirm({
                message:
                    'Setujui permohonan ini? Stok belum berkurang sampai pengeluaran diproses.',
                title: 'Setujui Permohonan',
                variant: 'default',
            });
            if (!confirmed) {
                return;
            }

            approveForm.post(`/verifikasi/${request.id}/setujui`, {
                preserveScroll: true,
            });
            return;
        }

        if (!notes.trim()) {
            window.alert(
                'Catatan wajib diisi untuk penolakan atau permintaan perbaikan.',
            );
            return;
        }

        actionForm.setData('admin_notes', notes);
        const url =
            mode === 'reject'
                ? `/verifikasi/${request.id}/tolak`
                : `/verifikasi/${request.id}/perbaikan`;

        const confirmed = await confirm({
            message:
                mode === 'reject'
                    ? 'Tolak permohonan ini? Petugas akan menerima alasan penolakan.'
                    : 'Kembalikan permohonan untuk perbaikan?',
            title: mode === 'reject' ? 'Tolak Permohonan' : 'Minta Perbaikan',
            variant: mode === 'reject' ? 'destructive' : 'default',
        });
        if (confirmed) {
            actionForm.post(url, { preserveScroll: true });
        }
    };

    const submitDistribution = async (event: React.FormEvent) => {
        event.preventDefault();

        const confirmed = await confirm({
            message:
                'Catat penyerahan sekarang? Stok akan berkurang sesuai jumlah disetujui dan BAST otomatis dibuat.',
            title: 'Catat Penyerahan',
            variant: 'default',
        });
        if (!confirmed) {
            return;
        }

        distributionForm.post(`/permohonan/${request.id}/pengeluaran`, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title={`Verifikasi ${request.number}`} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Verifikasi Permohonan"
                    title={request.number}
                    description={`Diajukan oleh ${request.user?.name ?? '-'} pada ${date(request.submitted_at ?? request.date)}`}
                    backHref="/verifikasi"
                    backLabel="Kembali ke daftar verifikasi"
                    actions={
                        <>
                            {canBegin && (
                                <Button
                                    size="sm"
                                    onClick={() =>
                                        router.post(
                                            `/verifikasi/${request.id}/mulai`,
                                            undefined,
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <ClipboardCheck className="size-4" /> Mulai
                                    Verifikasi
                                </Button>
                            )}
                            <Button asChild variant="outline" size="sm">
                                <a
                                    href={`/permohonan/${request.id}/cetak`}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <FileText className="size-4" /> Cetak
                                    Permohonan
                                </a>
                            </Button>
                        </>
                    }
                />

                <div className="grid gap-4 xl:grid-cols-3">
                    <div className="space-y-4 xl:col-span-2">
                        {workflowErrors.length > 0 && (
                            <div
                                role="alert"
                                className="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300"
                            >
                                {workflowErrors.map((message) => (
                                    <p key={message}>{message}</p>
                                ))}
                            </div>
                        )}
                        <SectionCard title="Informasi Permohonan">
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
                                        <StatusBadge value={request.status} />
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
                                    label="NIP"
                                    value={request.user?.nip ?? '-'}
                                />
                                <SummaryRow
                                    label="Telepon"
                                    value={request.user?.phone ?? '-'}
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
                                    label="OPT Sasaran / Kejadian DPI"
                                    value={
                                        request.impact_type === 'dpi'
                                            ? (request.dpi_hazard_type ?? '-')
                                            : (request.opt_target?.name ?? '-')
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
                                    label="Alasan"
                                    value={request.reason || '-'}
                                />
                            </div>
                            {request.notes && (
                                <p className="mt-3 rounded-lg bg-muted/50 p-3 text-xs text-muted-foreground">
                                    Catatan petugas: {request.notes}
                                </p>
                            )}
                        </SectionCard>

                        <SectionCard
                            title="Rincian Kebutuhan Pestisida"
                            subtitle="Sesuaikan jumlah yang disetujui berdasarkan ketersediaan stok"
                            icon={<ClipboardCheck className="size-4" />}
                            bodyClassName="p-0"
                        >
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-180 text-sm">
                                    <thead className="bg-muted/50 text-left text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                        <tr>
                                            <th className="px-4 py-2.5">{t('common.pesticide')}</th>
                                            <th className="px-4 py-2.5">
                                                Dimohon
                                            </th>
                                            <th className="px-4 py-2.5">
                                                Stok Tersedia
                                            </th>
                                            <th className="px-4 py-2.5">{t('common.approved')}</th>
                                            <th className="px-4 py-2.5">
                                                Disalurkan
                                            </th>
                                            <th className="px-4 py-2.5">
                                                Catatan
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {details.map((detail, index) => {
                                            const available = Number(
                                                stocks[String(detail.id)] ?? 0,
                                            );
                                            const requested = Number(
                                                detail.quantity_requested,
                                            );

                                            return (
                                                <tr
                                                    key={detail.id}
                                                    className="border-t border-border/60"
                                                >
                                                    <td className="px-4 py-3">
                                                        <p className="text-xs font-semibold">
                                                            {detail.pesticide
                                                                ?.trade_name ??
                                                                '-'}
                                                        </p>
                                                        <p className="text-[10px] text-muted-foreground">
                                                            {
                                                                detail.pesticide
                                                                    ?.active_ingredient
                                                            }
                                                        </p>
                                                    </td>
                                                    <td className="px-4 py-3 text-xs font-medium">
                                                        {num(requested, 2)}{' '}
                                                        {detail.unit}
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        <span
                                                            className={
                                                                available <
                                                                requested
                                                                    ? 'text-xs font-semibold text-rose-600'
                                                                    : 'text-xs font-semibold text-emerald-600'
                                                            }
                                                        >
                                                            {num(available, 2)}{' '}
                                                            {
                                                                detail.pesticide
                                                                    ?.unit
                                                            }
                                                        </span>
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        {canBegin ? (
                                                            <div className="space-y-3">
                                                                <p className="text-[11px] text-muted-foreground">
                                                                    Permohonan
                                                                    sudah
                                                                    diajukan.
                                                                    Mulai tahap
                                                                    verifikasi
                                                                    untuk
                                                                    menilai
                                                                    dokumen dan
                                                                    jumlah
                                                                    kebutuhan.
                                                                </p>
                                                                <Button
                                                                    className="w-full"
                                                                    onClick={() =>
                                                                        router.post(
                                                                            `/verifikasi/${request.id}/mulai`,
                                                                            undefined,
                                                                            {
                                                                                preserveScroll: true,
                                                                            },
                                                                        )
                                                                    }
                                                                >
                                                                    <ClipboardCheck className="size-4" />{' '}
                                                                    Mulai
                                                                    Verifikasi
                                                                </Button>
                                                            </div>
                                                        ) : canDecide ? (
                                                            <div>
                                                                <input
                                                                    type="number"
                                                                    min="0"
                                                                    max={
                                                                        requested
                                                                    }
                                                                    step="0.01"
                                                                    className={`${inputClass} w-28 text-xs`}
                                                                    value={
                                                                        approveForm
                                                                            .data
                                                                            .items[
                                                                            index
                                                                        ]
                                                                            ?.quantity_approved ??
                                                                        ''
                                                                    }
                                                                    onChange={(
                                                                        event,
                                                                    ) =>
                                                                        approveForm.setData(
                                                                            'items',
                                                                            approveForm.data.items.map(
                                                                                (
                                                                                    item,
                                                                                    position,
                                                                                ) =>
                                                                                    position ===
                                                                                    index
                                                                                        ? {
                                                                                              ...item,
                                                                                              quantity_approved:
                                                                                                  event
                                                                                                      .target
                                                                                                      .value,
                                                                                          }
                                                                                        : item,
                                                                            ),
                                                                        )
                                                                    }
                                                                />
                                                                {pageErrors?.[
                                                                    `items.${index}.quantity_approved`
                                                                ] && (
                                                                    <p className="mt-1 text-[10px] text-rose-600">
                                                                        {
                                                                            pageErrors[
                                                                                `items.${index}.quantity_approved`
                                                                            ]
                                                                        }
                                                                    </p>
                                                                )}
                                                                {approveForm
                                                                    .data.items[
                                                                    index
                                                                ] &&
                                                                    Number(
                                                                        approveForm
                                                                            .data
                                                                            .items[
                                                                            index
                                                                        ]
                                                                            .quantity_approved,
                                                                    ) !==
                                                                        requested && (
                                                                        <div className="mt-2">
                                                                            <textarea
                                                                                className={`${inputClass} min-w-48 text-xs`}
                                                                                placeholder="Alasan perubahan jumlah wajib diisi"
                                                                                value={
                                                                                    approveForm
                                                                                        .data
                                                                                        .items[
                                                                                        index
                                                                                    ]
                                                                                        .approval_reason
                                                                                }
                                                                                onChange={(
                                                                                    event,
                                                                                ) =>
                                                                                    approveForm.setData(
                                                                                        'items',
                                                                                        approveForm.data.items.map(
                                                                                            (
                                                                                                item,
                                                                                                position,
                                                                                            ) =>
                                                                                                position ===
                                                                                                index
                                                                                                    ? {
                                                                                                          ...item,
                                                                                                          approval_reason:
                                                                                                              event
                                                                                                                  .target
                                                                                                                  .value,
                                                                                                      }
                                                                                                    : item,
                                                                                        ),
                                                                                    )
                                                                                }
                                                                            />
                                                                            {pageErrors?.[
                                                                                `items.${index}.approval_reason`
                                                                            ] && (
                                                                                <p className="mt-1 text-[10px] text-rose-600">
                                                                                    {
                                                                                        pageErrors[
                                                                                            `items.${index}.approval_reason`
                                                                                        ]
                                                                                    }
                                                                                </p>
                                                                            )}
                                                                        </div>
                                                                    )}
                                                            </div>
                                                        ) : (
                                                            <span className="text-xs font-semibold">
                                                                {num(
                                                                    detail.quantity_approved,
                                                                    2,
                                                                )}{' '}
                                                                {detail.unit}
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-3 text-xs">
                                                        {num(
                                                            detail.quantity_distributed ??
                                                                0,
                                                            2,
                                                        )}{' '}
                                                        {detail.unit}
                                                    </td>
                                                    <td className="px-4 py-3 text-[11px] text-muted-foreground">
                                                        {detail.approval_reason ||
                                                            detail.notes ||
                                                            '-'}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                        </SectionCard>

                        {canPrepare && (
                            <SectionCard
                                title="Penyiapan Barang"
                                subtitle="Stok akan tetap tersedia sampai barang diserahkan dan transaksi pengeluaran dicatat."
                                icon={<ClipboardCheck className="size-4" />}
                            >
                                <p className="mb-3 text-xs text-muted-foreground">
                                    Periksa ketersediaan stok dan siapkan jumlah
                                    yang telah disetujui sebelum mencatat
                                    penyerahan.
                                </p>
                                <Button
                                    size="sm"
                                    onClick={() =>
                                        router.post(
                                            `/verifikasi/${request.id}/siapkan`,
                                            undefined,
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <ClipboardCheck className="size-4" /> Mulai
                                    Penyiapan
                                </Button>
                            </SectionCard>
                        )}

                        {canDistribute && (
                            <SectionCard
                                title="Penyerahan Barang & BAST"
                                subtitle="Transaksi pengeluaran stok dibuat saat penyerahan dicatat. BAST otomatis diterbitkan sebagai bukti serah terima."
                                icon={<Truck className="size-4" />}
                            >
                                <form
                                    onSubmit={submitDistribution}
                                    className="grid gap-4 md:grid-cols-2"
                                >
                                    <Field label="Tanggal Pengeluaran" required>
                                        <DatePicker
                                            
                                            className={inputClass}
                                            value={distributionForm.data.date}
                                            onChange={(event) =>
                                                distributionForm.setData(
                                                    'date',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Diserahkan Oleh"
                                        required
                                        error={
                                            distributionForm.errors.issued_by
                                        }
                                    >
                                        <input
                                            className={inputClass}
                                            value={
                                                distributionForm.data.issued_by
                                            }
                                            onChange={(event) =>
                                                distributionForm.setData(
                                                    'issued_by',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Diterima Oleh"
                                        required
                                        error={
                                            distributionForm.errors.received_by
                                        }
                                    >
                                        <input
                                            className={inputClass}
                                            value={
                                                distributionForm.data
                                                    .received_by
                                            }
                                            onChange={(event) =>
                                                distributionForm.setData(
                                                    'received_by',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Lokasi Penyerahan"
                                        required
                                        error={distributionForm.errors.location}
                                        className="md:col-span-2"
                                    >
                                        <input
                                            className={inputClass}
                                            value={
                                                distributionForm.data.location
                                            }
                                            onChange={(event) =>
                                                distributionForm.setData(
                                                    'location',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Desa, kecamatan, kabupaten"
                                        />
                                    </Field>
                                    <Field label="Catatan">
                                        <input
                                            className={inputClass}
                                            value={distributionForm.data.notes}
                                            onChange={(event) =>
                                                distributionForm.setData(
                                                    'notes',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <div className="md:col-span-2">
                                        <Button
                                            type="submit"
                                            size="sm"
                                            disabled={
                                                distributionForm.processing
                                            }
                                        >
                                            <Truck className="size-4" /> Catat
                                            Penyerahan
                                        </Button>
                                    </div>
                                </form>
                            </SectionCard>
                        )}
                    </div>

                    <div className="space-y-4">
                        <SectionCard
                            title="Keputusan Verifikasi"
                            icon={<ClipboardCheck className="size-4" />}
                        >
                            {canDecide ? (
                                <div className="space-y-3">
                                    <div className="grid grid-cols-3 gap-1 rounded-lg border border-border p-1">
                                        <button
                                            type="button"
                                            onClick={() => setMode('approve')}
                                            aria-pressed={mode === 'approve'}
                                            className={
                                                mode === 'approve'
                                                    ? 'rounded-md bg-emerald-600 px-2 py-1.5 text-[11px] font-semibold text-white'
                                                    : 'rounded-md px-2 py-1.5 text-[11px] font-medium text-muted-foreground hover:bg-muted'
                                            }
                                        >
                                            Setujui
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setMode('revision')}
                                            aria-pressed={mode === 'revision'}
                                            className={
                                                mode === 'revision'
                                                    ? 'rounded-md bg-sky-600 px-2 py-1.5 text-[11px] font-semibold text-white'
                                                    : 'rounded-md px-2 py-1.5 text-[11px] font-medium text-muted-foreground hover:bg-muted'
                                            }
                                        >
                                            Perbaikan
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setMode('reject')}
                                            aria-pressed={mode === 'reject'}
                                            className={
                                                mode === 'reject'
                                                    ? 'rounded-md bg-rose-600 px-2 py-1.5 text-[11px] font-semibold text-white'
                                                    : 'rounded-md px-2 py-1.5 text-[11px] font-medium text-muted-foreground hover:bg-muted'
                                            }
                                        >
                                            Tolak
                                        </button>
                                    </div>

                                    <Field
                                        label="Catatan Admin"
                                        error={
                                            approveForm.errors.admin_notes ||
                                            actionForm.errors.admin_notes
                                        }
                                    >
                                        <NativeTextarea
                                            rows={4}
                                            value={
                                                mode === 'approve'
                                                    ? approveForm.data
                                                          .admin_notes
                                                    : notes
                                            }
                                            onChange={(event) =>
                                                mode === 'approve'
                                                    ? approveForm.setData(
                                                          'admin_notes',
                                                          event.target.value,
                                                      )
                                                    : setNotes(
                                                          event.target.value,
                                                      )
                                            }
                                            placeholder={
                                                mode === 'approve'
                                                    ? 'Catatan persetujuan (opsional)'
                                                    : 'Tuliskan alasan yang jelas untuk petugas'
                                            }
                                        />
                                    </Field>

                                    <Button
                                        type="button"
                                        className="w-full"
                                        onClick={submitDecision}
                                        disabled={
                                            approveForm.processing ||
                                            actionForm.processing
                                        }
                                    >
                                        {mode === 'approve' ? (
                                            <>
                                                <CheckCircle2 className="size-4" />{' '}
                                                Setujui Permohonan
                                            </>
                                        ) : mode === 'revision' ? (
                                            <>
                                                <Undo2 className="size-4" />{' '}
                                                Minta Perbaikan
                                            </>
                                        ) : (
                                            <>
                                                <ShieldX className="size-4" />{' '}
                                                Tolak Permohonan
                                            </>
                                        )}
                                    </Button>
                                </div>
                            ) : (
                                <div className="space-y-3">
                                    <div className="flex items-center gap-2 rounded-lg border border-border bg-muted/40 p-3">
                                        <AlertTriangle className="size-4 text-amber-600" />
                                        <p className="text-[11px]">
                                            Permohonan berstatus{' '}
                                            <StatusBadge
                                                value={request.status}
                                            />{' '}
                                            dan tidak dapat diverifikasi ulang.
                                        </p>
                                    </div>
                                    {request.admin_notes && (
                                        <div className="rounded-lg border border-border p-3 text-[11px]">
                                            <p className="mb-1 font-semibold">
                                                Catatan admin
                                            </p>
                                            <p className="text-muted-foreground">
                                                {request.admin_notes}
                                            </p>
                                        </div>
                                    )}
                                    {request.approver && (
                                        <p className="text-[11px] text-muted-foreground">
                                            Diputuskan oleh{' '}
                                            {request.approver.name}
                                            {request.approved_at
                                                ? ` pada ${date(request.approved_at)}`
                                                : ''}
                                        </p>
                                    )}
                                </div>
                            )}
                        </SectionCard>

                        <SectionCard title="Lampiran Petugas">
                            <div className="space-y-2">
                                {request.document_path ? (
                                    <a
                                        href={`/permohonan/${request.id}/dokumen/document`}
                                        className="flex items-center gap-2 rounded-lg border border-border p-2.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-950/30"
                                    >
                                        <FileText className="size-4" /> Dokumen
                                        pendukung
                                    </a>
                                ) : (
                                    <p className="text-[11px] text-muted-foreground">
                                        Tidak ada dokumen pendukung.
                                    </p>
                                )}
                                {request.photo_path ? (
                                    <a
                                        href={`/permohonan/${request.id}/dokumen/photo`}
                                        className="flex items-center gap-2 rounded-lg border border-border p-2.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-950/30"
                                    >
                                        <User className="size-4" /> Foto gejala
                                        serangan
                                    </a>
                                ) : (
                                    <p className="text-[11px] text-muted-foreground">
                                        Tidak ada foto lampiran.
                                    </p>
                                )}
                            </div>
                        </SectionCard>

                        <Button
                            asChild
                            variant="ghost"
                            size="sm"
                            className="w-full"
                        >
                            <Link href="/verifikasi">
                                <ArrowLeft className="size-4" />{t('common.back')}</Link>
                        </Button>
                    </div>
                </div>
            </div>
            {dialog}
        </>
    );
}

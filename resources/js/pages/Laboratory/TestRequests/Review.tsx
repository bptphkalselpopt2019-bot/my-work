import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ClipboardCheck,
    ExternalLink,
    Search,
    ShieldCheck,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { date, dateTime } from '@/lib/format';

import { useI18n } from '@/hooks/use-i18n';
type ReviewRow = {
    id: number;
    request_number: string;
    customer_name: string;
    sample_count: number;
    received_on: string | null;
    test_method: string;
    status: string;
    status_label: string;
    received_by_name: string | null;
    reviewer_name: string | null;
    reviewed_at: string | null;
    review_notes: string | null;
    can_review: boolean;
};

type Reviewer = {
    id: number;
    name: string;
    position: string;
    position_label: string;
};

type ReviewForm = {
    decision: string;
    reviewer_personnel_id: string;
    review_notes: string;
};

type Props = {
    requests: Paginator<ReviewRow>;
    filters: { search: string; status: string };
    statuses: Record<string, string>;
    reviewers: Reviewer[];
    actorPosition: string;
    actorPersonnelId: number | null;
    stats: { pending: number; approved: number; rejected: number };
};

const toneByStatus: Record<string, string> = {
    menunggu_kaji_ulang: 'menunggu',
    kaji_ulang_selesai: 'diterima',
    ditolak: 'ditolak',
};

export default function TestRequestReview({
    requests,
    filters,
    statuses,
    reviewers,
    actorPosition,
    actorPersonnelId,
    stats,
}: Props) {
    const { t } = useI18n();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [selected, setSelected] = useState<ReviewRow | null>(null);

    const isAdmin = actorPosition === 'admin';
    const initialReviewerId = actorPersonnelId
        ? String(actorPersonnelId)
        : reviewers[0]
            ? String(reviewers[0].id)
            : '';

    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm<ReviewForm>({
            decision: 'terima',
            reviewer_personnel_id: initialReviewerId,
            review_notes: '',
        });

    const canReview = isAdmin || actorPosition === 'koordinator_teknis';

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            '/iso-17025/kaji-ulang',
            {
                search: search || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const openReview = (row: ReviewRow) => {
        setSelected(row);
        reset();
        setData({
            decision: 'terima',
            reviewer_personnel_id: initialReviewerId,
            review_notes: row.review_notes ?? '',
        });
        clearErrors();
    };

    const closeReview = () => {
        setSelected(null);
        reset();
        clearErrors();
    };

    const submitReview = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!selected) {
            return;
        }

        post(`/iso-17025/permohonan-pengujian/${selected.id}/kaji-ulang`, {
            preserveScroll: true,
            onSuccess: closeReview,
        });
    };

    const columns: Column<ReviewRow>[] = [
        {
            key: 'request',
            label: 'Permohonan',
            render: (row) => (
                <div className="min-w-52">
                    <Link
                        href={`/iso-17025/permohonan-pengujian/${row.id}`}
                        className="font-semibold text-foreground hover:text-emerald-700"
                    >
                        {row.request_number}
                    </Link>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {row.customer_name} · {row.sample_count} sampel
                    </p>
                </div>
            ),
        },
        {
            key: 'method',
            label: 'Metode Uji',
            render: (row) => (
                <span className="text-xs">{row.test_method || '—'}</span>
            ),
        },
        {
            key: 'received',
            label: 'Diterima Oleh',
            render: (row) => (
                <div className="text-xs">
                    <span>{row.received_by_name || '—'}</span>
                    <p className="text-muted-foreground">
                        {date(row.received_on)}
                    </p>
                </div>
            ),
        },
        {
            key: 'reviewer',
            label: 'Koordinator Teknis',
            render: (row) => (
                <div className="text-xs">
                    <span>{row.reviewer_name || 'Belum ditugaskan'}</span>
                    {row.reviewed_at && (
                        <p className="text-muted-foreground">
                            {dateTime(row.reviewed_at)}
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'status',
            label: 'Hasil Kaji Ulang',
            render: (row) => (
                <StatusBadge
                    value={toneByStatus[row.status] ?? row.status}
                    label={row.status_label}
                />
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <div className="flex justify-end gap-1">
                    {row.can_review && canReview ? (
                        <Button
                            type="button"
                            size="sm"
                            data-test="open-review"
                            className="h-8"
                            onClick={() => openReview(row)}
                        >
                            <ClipboardCheck className="size-4" />
                            Kaji Ulang
                        </Button>
                    ) : (
                        <Button asChild size="sm" variant="outline" className="h-8">
                            <Link
                                href={`/iso-17025/permohonan-pengujian/${row.id}`}
                            >
                                <ExternalLink className="size-4" />{t('common.detail')}</Link>
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Kaji Ulang Pengujian ISO/IEC 17025" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Manajemen Mutu"
                    title="Kaji Ulang Pengujian"
                    description="Antrean permohonan yang menunggu keputusan Koordinator Teknis, beserta riwayat persetujuan dan penolakan."
                    actions={
                        <Button asChild size="sm" variant="outline">
                            <Link href="/iso-17025/permohonan-pengujian">
                                <ArrowLeft className="size-4" />
                                Permohonan Pengujian
                            </Link>
                        </Button>
                    }
                />

                <div className="grid grid-cols-3 gap-3">
                    <StatCard
                        label="Menunggu Kaji Ulang"
                        value={String(stats.pending)}
                        icon={ClipboardCheck}
                        tone="amber"
                    />
                    <StatCard
                        label={t('common.approved')}
                        value={String(stats.approved)}
                        icon={ShieldCheck}
                        tone="emerald"
                    />
                    <StatCard
                        label={t('common.rejected')}
                        value={String(stats.rejected)}
                        icon={XCircle}
                        tone="rose"
                    />
                </div>

                <SectionCard
                    title="Antrean Kaji Ulang"
                    subtitle={`${requests.total} permohonan tercatat`}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-[minmax(220px,1fr)_220px_auto]"
                    >
                        <div className="relative">
                            <Search
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Cari nomor, pelanggan, atau metode uji..."
                                aria-label="Cari antrean kaji ulang"
                                className={`${inputClass} pl-9`}
                            />
                        </div>

                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            aria-label="Filter hasil kaji ulang"
                        >
                            <option value="">Semua hasil</option>
                            {Object.entries(statuses).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>

                        <Button type="submit" variant="outline">
                            <Search className="size-4" />{t('common.filter')}</Button>
                    </form>

                    <DataTable
                        columns={columns}
                        rows={requests.data}
                        rowKey={(row) => row.id}
                        empty="Tidak ada permohonan yang perlu dikaji ulang saat ini."
                    />
                    <Pagination paginator={requests} />
                </SectionCard>
            </div>

            <Dialog
                open={selected !== null}
                onOpenChange={(open) => !open && closeReview()}
            >
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Kaji Ulang Permohonan</DialogTitle>
                        <DialogDescription>
                            {selected
                                ? `${selected.request_number} · ${selected.customer_name}`
                                : ''}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submitReview} className="space-y-4">
                        <Field label="Keputusan" required error={errors.decision}>
                            <NativeSelect
                                value={data.decision}
                                onChange={(event) =>
                                    setData('decision', event.target.value)
                                }
                            >
                                <option value="terima">Terima</option>
                                <option value="tolak">Tolak</option>
                            </NativeSelect>
                        </Field>

                        <Field
                            label="Koordinator Teknis"
                            required
                            error={errors.reviewer_personnel_id}
                            hint={
                                isAdmin
                                    ? undefined
                                    : 'Peninjau ditetapkan dari akun Anda.'
                            }
                        >
                            <NativeSelect
                                value={data.reviewer_personnel_id}
                                disabled={!isAdmin}
                                onChange={(event) =>
                                    setData(
                                        'reviewer_personnel_id',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">Pilih koordinator teknis</option>
                                {actorPersonnelId &&
                                    !reviewers.some(
                                        (reviewer) =>
                                            reviewer.id === actorPersonnelId,
                                    ) && (
                                        <option value={actorPersonnelId}>
                                            Peninjau dari akun Anda
                                        </option>
                                    )}
                                {reviewers.map((reviewer) => (
                                    <option
                                        key={reviewer.id}
                                        value={reviewer.id}
                                    >
                                        {reviewer.name}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>

                        <Field
                            label="Catatan Kaji Ulang"
                            error={errors.review_notes}
                            hint="Wajib diisi apabila permohonan ditolak."
                        >
                            <NativeTextarea
                                rows={4}
                                value={data.review_notes}
                                onChange={(event) =>
                                    setData('review_notes', event.target.value)
                                }
                                placeholder="Tuliskan hasil tinjauan terhadap sampel dan metode pengujian..."
                            />
                        </Field>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={closeReview}
                                disabled={processing}
                            >{t('common.cancel')}</Button>
                            <Button type="submit" disabled={processing}>
                                {processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Kaji Ulang'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

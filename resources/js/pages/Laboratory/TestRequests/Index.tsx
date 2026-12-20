import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ClipboardCheck,
    Download,
    FileText,
    Plus,
    Search,
    Upload,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import {
    MasterDataReferenceBar,
    type MasterDataLink,
} from '@/components/master-data';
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
import { FileUpload } from '@/components/shared';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { date } from '@/lib/format';

import { useI18n } from '@/hooks/use-i18n';
type TestRequest = {
    id: number;
    request_number: string;
    customer_name: string;
    sample_count: number;
    samples: {
        sample_code: string;
        sample_name: string;
        sample_type: string | null;
    }[];
    received_on: string | null;
    target_completion_on: string | null;
    status: string;
    status_label: string;
    received_by_name: string | null;
    reviewer_name: string | null;
    analyst_name: string | null;
    lhu_number: string | null;
    can_manage_form: boolean;
    can_upload_signed_form: boolean;
    has_signed_form: boolean;
    signed_form_original_name: string | null;
    signed_form_download_url: string | null;
    print_request_form_url: string;
    print_request_form_with_labels_url: string;
    upload_signed_form_url: string;
};

type Props = {
    requests: Paginator<TestRequest>;
    filters: { search: string; status: string };
    statuses: Record<string, string>;
    canCreate: boolean;
    stats: {
        total: number;
        pending_review: number;
        in_progress: number;
        lhu: number;
    };
    masterLinks?: MasterDataLink[];
    canManageMaster?: boolean;
};

export default function TestRequestIndex({
    requests,
    filters,
    statuses,
    canCreate,
    stats,
    masterLinks = [],
    canManageMaster = false,
}: Props) {
    const { t } = useI18n();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [uploadTarget, setUploadTarget] = useState<TestRequest | null>(null);
    const uploadForm = useForm<{
        signed_form_file: File | null;
        notes: string;
    }>({ signed_form_file: null, notes: '' });

    const openUpload = (row: TestRequest) => {
        uploadForm.reset();
        uploadForm.clearErrors();
        setUploadTarget(row);
    };

    const closeUpload = () => {
        uploadForm.reset();
        uploadForm.clearErrors();
        setUploadTarget(null);
    };

    const submitUpload = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!uploadTarget) {
            return;
        }

        uploadForm.post(uploadTarget.upload_signed_form_url, {
            preserveScroll: true,
            onSuccess: closeUpload,
        });
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/iso-17025/permohonan-pengujian',
            { search: search || undefined, status: status || undefined },
            { preserveState: true, replace: true },
        );
    };

    const columns: Column<TestRequest>[] = [
        {
            key: 'request',
            label: 'Permohonan / Sampel',
            render: (row) => (
                <div className="min-w-52">
                    <Link
                        href={`/iso-17025/permohonan-pengujian/${row.id}`}
                        className="font-semibold text-foreground hover:text-emerald-700"
                    >
                        {row.request_number}
                    </Link>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {row.samples
                            .map((sample) => sample.sample_code)
                            .join(', ')}
                        {' · '}
                        {row.sample_count} unit
                    </p>
                </div>
            ),
        },
        {
            key: 'customer',
            label: 'Pelanggan',
            render: (row) => (
                <span className="text-xs">{row.customer_name}</span>
            ),
        },
        {
            key: 'received_on',
            label: 'Tanggal Terima',
            render: (row) => (
                <span className="text-xs">{date(row.received_on)}</span>
            ),
        },
        {
            key: 'target_completion_on',
            label: 'Target Selesai',
            render: (row) => (
                <span className="text-xs">
                    {date(row.target_completion_on)}
                </span>
            ),
        },
        {
            key: 'status',
            label: 'Tahap',
            render: (row) => (
                <StatusBadge value={row.status} label={row.status_label} />
            ),
        },
        {
            key: 'lhu_number',
            label: 'LHU',
            render: (row) => (
                <span className="text-xs">{row.lhu_number || '—'}</span>
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <div className="flex flex-wrap items-center justify-end gap-1">
                    <Button
                        asChild
                        size="sm"
                        variant="ghost"
                        className="h-8 px-2"
                        title="Cetak formulir permohonan"
                    >
                        <a
                            href={row.print_request_form_url}
                            target="_blank"
                            rel="noreferrer"
                            aria-label={`Cetak formulir ${row.request_number}`}
                        >
                            <FileText className="size-4" />
                            <span className="sr-only">Formulir</span>
                        </a>
                    </Button>
                    {row.can_manage_form && (
                        <Button
                            asChild
                            size="sm"
                            variant="ghost"
                            className="h-8 px-2"
                            title="Cetak formulir dan label sampel"
                        >
                            <a
                                href={row.print_request_form_with_labels_url}
                                target="_blank"
                                rel="noreferrer"
                                aria-label={`Cetak formulir dan label ${row.request_number}`}
                            >
                                <Download className="size-4" />
                                <span className="sr-only">
                                    Formulir + Label
                                </span>
                            </a>
                        </Button>
                    )}
                    {row.can_upload_signed_form && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            className="h-8 px-2"
                            onClick={() => openUpload(row)}
                            title="Unggah PDF formulir bertanda tangan"
                            aria-label={`Unggah PDF ${row.request_number}`}
                        >
                            <Upload className="size-4" />
                            <span className="sr-only">Unggah PDF</span>
                        </Button>
                    )}
                    <Button asChild size="sm" variant="outline" className="h-8">
                        <Link
                            href={`/iso-17025/permohonan-pengujian/${row.id}`}
                        >{t('common.detail')}</Link>
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Permohonan Pengujian ISO" />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Manajemen Mutu"
                    title="Permohonan Pengujian"
                    description="Kelola permohonan pengujian Agens Hayati dari penerimaan sampel, kaji ulang, pengujian, penerbitan LHU, hingga serah terima."
                    actions={
                        canCreate ? (
                            <Button asChild size="sm">
                                <Link href="/iso-17025/permohonan-pengujian/tambah">
                                    <Plus className="size-4" /> Permohonan Baru
                                </Link>
                            </Button>
                        ) : undefined
                    }
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                    <StatCard
                        label="Total Permohonan"
                        value={String(stats.total)}
                        icon={ClipboardCheck}
                        tone="slate"
                    />
                    <StatCard
                        label="Menunggu Kaji Ulang"
                        value={String(stats.pending_review)}
                        icon={ClipboardCheck}
                        tone="amber"
                    />
                    <StatCard
                        label="Sedang Diproses"
                        value={String(stats.in_progress)}
                        icon={ClipboardCheck}
                        tone="sky"
                    />
                    <StatCard
                        label="LHU Terbit / Diserahkan"
                        value={String(stats.lhu)}
                        icon={ClipboardCheck}
                        tone="emerald"
                    />
                </div>
                <SectionCard
                    title="Daftar Permohonan"
                    subtitle={`${requests.total} permohonan`}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={submit}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-[minmax(220px,1fr)_220px_auto]"
                    >
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Cari nomor, pelanggan, atau sampel..."
                                className={`${inputClass} pl-9`}
                                aria-label="Cari permohonan"
                            />
                        </div>
                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            aria-label="Filter tahap"
                        >
                            <option value="">{t('common.allStages')}</option>
                            {Object.entries(statuses).map(([key, label]) => (
                                <option key={key} value={key}>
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
                        empty="Belum ada permohonan pengujian."
                    />
                    <Pagination paginator={requests} />
                </SectionCard>
            </div>

            <Dialog
                open={uploadTarget !== null}
                onOpenChange={(value) => !value && closeUpload()}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Unggah Formulir Bertanda Tangan</DialogTitle>
                        <DialogDescription>
                            Unggah PDF formulir permohonan yang telah ditandatangani
                            pelanggan. Permohonan otomatis diteruskan ke Koordinator
                            Teknis untuk kaji ulang.
                        </DialogDescription>
                    </DialogHeader>
                    {uploadTarget && (
                        <form onSubmit={submitUpload} className="space-y-4">
                            <div className="rounded-lg border border-border bg-muted/40 p-3 text-sm">
                                <p className="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                                    Permohonan
                                </p>
                                <p className="mt-0.5 font-semibold">
                                    {uploadTarget.request_number}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {uploadTarget.customer_name}
                                </p>
                            </div>

                            {uploadTarget.has_signed_form &&
                                uploadTarget.signed_form_download_url && (
                                    <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50/70 p-3 text-xs dark:border-emerald-900 dark:bg-emerald-950/30">
                                        <span className="text-muted-foreground">
                                            Berkas tersimpan:{' '}
                                            <span className="font-medium text-foreground">
                                                {uploadTarget.signed_form_original_name ||
                                                    'Berkas PDF'}
                                            </span>
                                        </span>
                                        <a
                                            href={uploadTarget.signed_form_download_url}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                                        >
                                            Unduh berkas
                                        </a>
                                    </div>
                                )}

                            <Field
                                label="Berkas PDF Bertanda Tangan"
                                htmlFor="signed_form_file"
                                required
                                error={uploadForm.errors.signed_form_file}
                                hint="Format PDF, maksimal 10 MB. Berkas sebelumnya tetap tersimpan sebagai arsip."
                            >
                                <FileUpload
                                    id="signed_form_file"
                                    label="Pilih berkas PDF"
                                    hint="Format PDF, maksimal 10 MB"
                                    accept="application/pdf,.pdf"
                                    onChange={(event) =>
                                        uploadForm.setData(
                                            'signed_form_file',
                                            event.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Catatan"
                                htmlFor="signed_form_notes"
                                error={uploadForm.errors.notes}
                            >
                                <NativeTextarea
                                    id="signed_form_notes"
                                    rows={2}
                                    value={uploadForm.data.notes}
                                    onChange={(event) =>
                                        uploadForm.setData(
                                            'notes',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={closeUpload}
                                >{t('common.cancel')}</Button>
                                <Button
                                    type="submit"
                                    disabled={uploadForm.processing}
                                >
                                    <Upload className="size-4" /> Unggah &
                                    Teruskan
                                </Button>
                            </DialogFooter>
                        </form>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

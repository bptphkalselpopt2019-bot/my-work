import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Archive,
    ArrowDownToLine,
    ArrowLeft,
    CalendarClock,
    FileSearch,
    Files,
    Pencil,
    Plus,
    Search,
    ShieldCheck,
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
import { useConfirm, DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type ExternalDocument = {
    id: number;
    classification: string;
    classification_label: string;
    title: string;
    document_number: string | null;
    publisher: string | null;
    edition: string | null;
    published_date: string | null;
    effective_date: string | null;
    acquired_on: string;
    acquisition_method: string;
    acquisition_method_label: string;
    source_name: string | null;
    source_url: string | null;
    review_due_date: string | null;
    status: string;
    status_label: string;
    notes: string | null;
    original_name: string;
    mime_type: string | null;
    file_size: number;
    sha256: string | null;
    acquired_by_name: string | null;
    download_url: string;
};

type FormData = {
    classification: string;
    title: string;
    document_number: string;
    publisher: string;
    edition: string;
    published_date: string;
    effective_date: string;
    acquired_on: string;
    acquisition_method: string;
    source_name: string;
    source_url: string;
    review_due_date: string;
    status: string;
    notes: string;
    file: File | null;
};

type Props = {
    documents: Paginator<ExternalDocument>;
    filters: { search: string; classification: string; status: string };
    classifications: Record<string, string>;
    acquisitionMethods: Record<string, string>;
    statuses: Record<string, string>;
    stats: { total: number; active: number; review: number; overdue: number };
};

const emptyForm = (today: string): FormData => ({
    classification: 'standar',
    title: '',
    document_number: '',
    publisher: '',
    edition: '',
    published_date: '',
    effective_date: '',
    acquired_on: today,
    acquisition_method: 'situs_web',
    source_name: '',
    source_url: '',
    review_due_date: '',
    status: 'berlaku',
    notes: '',
    file: null,
});

const statusTone: Record<string, string> = {
    berlaku: 'aktif',
    perlu_tinjau: 'menunggu',
    digantikan: 'diproses',
    arsip: 'nonaktif',
};

function formatDate(value: string | null): string {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(`${value.slice(0, 10)}T00:00:00`));
}

function formatFileSize(size: number): string {
    return size < 1024 * 1024
        ? `${Math.max(1, Math.round(size / 1024))} KB`
        : `${(size / (1024 * 1024)).toFixed(1)} MB`;
}

export default function IsoExternalDocumentsIndex({
    documents,
    filters,
    classifications,
    acquisitionMethods,
    statuses,
    stats,
}: Props) {
    const { t } = useI18n();
    const today = new Date().toISOString().slice(0, 10);
    const [editing, setEditing] = useState<ExternalDocument | null>(null);
    const [dialogOpen, setDialogOpen] = useState(false);
    const [search, setSearch] = useState(filters.search);
    const [classification, setClassification] = useState(
        filters.classification,
    );
    const [status, setStatus] = useState(filters.status);
    const { confirm, dialog } = useConfirm();
    const {
        data,
        setData,
        post,
        patch,
        processing,
        errors,
        reset,
        clearErrors,
    } = useForm<FormData>(emptyForm(today));

    const closeDialog = () => {
        setDialogOpen(false);
        setEditing(null);
        reset();
        clearErrors();
    };

    const startCreate = () => {
        setEditing(null);
        setData(emptyForm(today));
        clearErrors();
        setDialogOpen(true);
    };

    const startEdit = (document: ExternalDocument) => {
        setEditing(document);
        setData({
            classification: document.classification,
            title: document.title,
            document_number: document.document_number ?? '',
            publisher: document.publisher ?? '',
            edition: document.edition ?? '',
            published_date: document.published_date ?? '',
            effective_date: document.effective_date ?? '',
            acquired_on: document.acquired_on,
            acquisition_method: document.acquisition_method,
            source_name: document.source_name ?? '',
            source_url: document.source_url ?? '',
            review_due_date: document.review_due_date ?? '',
            status: document.status,
            notes: document.notes ?? '',
            file: null,
        });
        clearErrors();
        setDialogOpen(true);
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const options = {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: closeDialog,
        };

        if (editing) {
            patch(`/iso-17025/dokumen-eksternal/${editing.id}`, options);
            return;
        }

        post('/iso-17025/dokumen-eksternal', options);
    };

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/iso-17025/dokumen-eksternal',
            {
                search: search || undefined,
                classification: classification || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true, preserveScroll: true },
        );
    };

    const archive = async (document: ExternalDocument) => {
        const approved = await confirm({
            title: 'Arsipkan Dokumen Eksternal',
            message: `Arsipkan "${document.title}"? File dan metadata perolehannya tetap tersimpan.`,
            confirmLabel: 'Arsipkan',
        });

        if (approved) {
            router.patch(
                `/iso-17025/dokumen-eksternal/${document.id}/arsip`,
                {},
                { preserveScroll: true },
            );
        }
    };

    const columns: Column<ExternalDocument>[] = [
        {
            key: 'identity',
            label: 'Identitas Dokumen',
            render: (row) => (
                <div className="min-w-56">
                    <p className="font-semibold text-foreground">{row.title}</p>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {row.document_number || 'Tanpa nomor'}
                        {row.edition ? ` · ${row.edition}` : ''}
                    </p>
                    <p className="mt-0.5 text-[11px] text-muted-foreground">
                        {row.publisher || 'Penerbit tidak dicatat'}
                    </p>
                </div>
            ),
        },
        {
            key: 'classification',
            label: 'Klasifikasi',
            render: (row) => (
                <span className="inline-flex rounded-full bg-muted px-2.5 py-1 text-[11px] font-medium text-foreground">
                    {row.classification_label}
                </span>
            ),
        },
        {
            key: 'acquired_on',
            label: 'Perolehan',
            render: (row) => (
                <div className="text-xs">
                    <p className="font-semibold text-foreground">
                        {formatDate(row.acquired_on)}
                    </p>
                    <p className="mt-0.5 text-muted-foreground">
                        {row.acquisition_method_label}
                    </p>
                    {row.source_name && (
                        <p className="mt-0.5 max-w-44 truncate text-[11px] text-muted-foreground">
                            {row.source_name}
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'dates',
            label: 'Terbit / Tinjau',
            render: (row) => (
                <div className="text-xs text-muted-foreground">
                    <p>Terbit: {formatDate(row.published_date)}</p>
                    <p className="mt-0.5">
                        Berlaku: {formatDate(row.effective_date)}
                    </p>
                    <p className="mt-0.5">
                        Tinjau: {formatDate(row.review_due_date)}
                    </p>
                </div>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => (
                <StatusBadge
                    value={statusTone[row.status] ?? row.status}
                    label={row.status_label}
                />
            ),
        },
        {
            key: 'file',
            label: 'File / Pencatat',
            render: (row) => (
                <div className="max-w-48">
                    <p
                        className="truncate text-xs font-medium text-foreground"
                        title={row.original_name}
                    >
                        {row.original_name}
                    </p>
                    <p className="mt-0.5 text-[11px] text-muted-foreground">
                        {formatFileSize(row.file_size)} ·{' '}
                        {row.acquired_by_name ?? 'Pengguna dihapus'}
                    </p>
                </div>
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <div className="flex justify-end gap-1">
                    <Button
                        asChild
                        variant="ghost"
                        size="icon"
                        className="size-8"
                        title="Unduh dokumen"
                    >
                        <a
                            href={row.download_url}
                            aria-label={`Unduh ${row.title}`}
                        >
                            <ArrowDownToLine className="size-4" />
                        </a>
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="size-8"
                        onClick={() => startEdit(row)}
                        title="Ubah metadata"
                    >
                        <Pencil className="size-3.5" />
                        <span className="sr-only">Ubah {row.title}</span>
                    </Button>
                    {row.status !== 'arsip' && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-8 text-amber-700"
                            onClick={() => archive(row)}
                            title="Arsipkan dokumen"
                        >
                            <Archive className="size-3.5" />
                            <span className="sr-only">
                                Arsipkan {row.title}
                            </span>
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Dokumen Eksternal ISO/IEC 17025" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pengendalian Dokumen Eksternal"
                    title="Daftar Dokumen Eksternal"
                    description="Catat identitas, klasifikasi, sumber, dan tanggal perolehan dokumen acuan yang digunakan laboratorium."
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <Link href="/iso-17025/dokumen">
                                    <ArrowLeft className="size-4" />
                                    Dokumen Internal
                                </Link>
                            </Button>
                            <Button size="sm" onClick={startCreate}>
                                <Plus className="size-4" />
                                Daftarkan Dokumen
                            </Button>
                        </>
                    }
                />

                <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                    <StatCard
                        label="Terdaftar"
                        value={String(stats.total)}
                        icon={Files}
                        tone="slate"
                    />
                    <StatCard
                        label="Digunakan"
                        value={String(stats.active)}
                        icon={FileSearch}
                        tone="emerald"
                    />
                    <StatCard
                        label="Perlu Ditinjau"
                        value={String(stats.review)}
                        icon={ShieldCheck}
                        tone="sky"
                    />
                    <StatCard
                        label="Lewat Tanggal Tinjau"
                        value={String(stats.overdue)}
                        icon={CalendarClock}
                        tone="amber"
                    />
                </div>

                <div className="flex items-start gap-3 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-950">
                    <ShieldCheck
                        className="mt-0.5 size-4 shrink-0"
                        aria-hidden="true"
                    />
                    <p>
                        File tersimpan privat. Cantumkan sumber dan tanggal
                        perolehan untuk menjaga ketertelusuran; tanggal tinjau
                        membantu memantau kemutakhiran dokumen.
                    </p>
                </div>

                <SectionCard
                    title="Register Dokumen Eksternal"
                    subtitle={`${documents.total} dokumen terdaftar`}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-[minmax(220px,1fr)_210px_180px_auto]"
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
                                placeholder="Cari judul, nomor, penerbit, sumber..."
                                aria-label="Cari dokumen eksternal"
                                className={`${inputClass} pl-9`}
                            />
                        </div>
                        <NativeSelect
                            value={classification}
                            onChange={(event) =>
                                setClassification(event.target.value)
                            }
                            aria-label="Filter klasifikasi"
                        >
                            <option value="">{t('common.allClassifications')}</option>
                            {Object.entries(classifications).map(
                                ([key, label]) => (
                                    <option key={key} value={key}>
                                        {label}
                                    </option>
                                ),
                            )}
                        </NativeSelect>
                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            aria-label="Filter status"
                        >
                            <option value="">{t('common.allStatus')}</option>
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
                        rows={documents.data}
                        rowKey={(row) => row.id}
                        empty="Belum ada dokumen eksternal. Daftarkan standar, regulasi, atau referensi lain yang digunakan laboratorium."
                    />
                    <Pagination paginator={documents} />
                </SectionCard>
            </div>

            <Dialog
                open={dialogOpen}
                onOpenChange={(open) => !open && closeDialog()}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? 'Ubah Metadata Eksternal'
                                : 'Daftarkan Dokumen Eksternal'}
                        </DialogTitle>
                        <DialogDescription>
                            Catat informasi sumber dan waktu perolehan agar
                            salinan dokumen dapat ditelusuri.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Klasifikasi"
                                required
                                error={errors.classification}
                            >
                                <NativeSelect
                                    value={data.classification}
                                    onChange={(event) =>
                                        setData(
                                            'classification',
                                            event.target.value,
                                        )
                                    }
                                >
                                    {Object.entries(classifications).map(
                                        ([key, label]) => (
                                            <option key={key} value={key}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Judul Dokumen"
                                required
                                error={errors.title}
                            >
                                <input
                                    value={data.title}
                                    onChange={(event) =>
                                        setData('title', event.target.value)
                                    }
                                    placeholder="Nama lengkap dokumen"
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Nomor / Identitas Dokumen"
                                error={errors.document_number}
                            >
                                <input
                                    value={data.document_number}
                                    onChange={(event) =>
                                        setData(
                                            'document_number',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Nomor standar, regulasi, atau kode"
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Penerbit / Instansi"
                                error={errors.publisher}
                            >
                                <input
                                    value={data.publisher}
                                    onChange={(event) =>
                                        setData('publisher', event.target.value)
                                    }
                                    placeholder="Organisasi penerbit"
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Edisi / Revisi"
                                error={errors.edition}
                            >
                                <input
                                    value={data.edition}
                                    onChange={(event) =>
                                        setData('edition', event.target.value)
                                    }
                                    placeholder="Contoh: Edisi 2, Revisi 2024"
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Tanggal Terbit"
                                error={errors.published_date}
                            >
                                <DatePicker
                                    
                                    value={data.published_date}
                                    onChange={(event) =>
                                        setData(
                                            'published_date',
                                            event.target.value,
                                        )
                                    }
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Tanggal Berlaku"
                                error={errors.effective_date}
                            >
                                <DatePicker
                                    
                                    value={data.effective_date}
                                    onChange={(event) =>
                                        setData(
                                            'effective_date',
                                            event.target.value,
                                        )
                                    }
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Tanggal Diperoleh"
                                required
                                error={errors.acquired_on}
                            >
                                <DatePicker
                                    
                                    value={data.acquired_on}
                                    onChange={(event) =>
                                        setData(
                                            'acquired_on',
                                            event.target.value,
                                        )
                                    }
                                    required
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Cara Memperoleh"
                                required
                                error={errors.acquisition_method}
                            >
                                <NativeSelect
                                    value={data.acquisition_method}
                                    onChange={(event) =>
                                        setData(
                                            'acquisition_method',
                                            event.target.value,
                                        )
                                    }
                                >
                                    {Object.entries(acquisitionMethods).map(
                                        ([key, label]) => (
                                            <option key={key} value={key}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Nama Sumber / Pemberi"
                                error={errors.source_name}
                            >
                                <input
                                    value={data.source_name}
                                    onChange={(event) =>
                                        setData(
                                            'source_name',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Contoh: situs penerbit atau instansi"
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Tautan Sumber Resmi"
                                error={errors.source_url}
                            >
                                <input
                                    type="url"
                                    value={data.source_url}
                                    onChange={(event) =>
                                        setData(
                                            'source_url',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="https://..."
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Tanggal Tinjau Berikutnya"
                                hint="Opsional, untuk pengingat peninjauan kemutakhiran."
                                error={errors.review_due_date}
                            >
                                <DatePicker
                                    
                                    min={data.acquired_on}
                                    value={data.review_due_date}
                                    onChange={(event) =>
                                        setData(
                                            'review_due_date',
                                            event.target.value,
                                        )
                                    }
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Status Penggunaan"
                                required
                                error={errors.status}
                            >
                                <NativeSelect
                                    value={data.status}
                                    onChange={(event) =>
                                        setData('status', event.target.value)
                                    }
                                >
                                    {Object.entries(statuses).map(
                                        ([key, label]) => (
                                            <option key={key} value={key}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Catatan"
                                error={errors.notes}
                                className="sm:col-span-2"
                            >
                                <NativeTextarea
                                    rows={3}
                                    value={data.notes}
                                    onChange={(event) =>
                                        setData('notes', event.target.value)
                                    }
                                    placeholder="Catatan penggunaan, distribusi, atau alasan peninjauan"
                                />
                            </Field>
                            {!editing && (
                                <Field
                                    label="File Dokumen"
                                    required
                                    error={errors.file}
                                    className="sm:col-span-2"
                                >
                                    <input
                                        type="file"
                                        accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.txt,.csv"
                                        onChange={(event) =>
                                            setData(
                                                'file',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                        className="block w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-1 file:text-xs file:font-semibold"
                                    />
                                    <p className="mt-1 text-[11px] text-muted-foreground">
                                        PDF, Office, OpenDocument, teks, atau
                                        CSV. Maksimal 20 MB.
                                    </p>
                                </Field>
                            )}
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={closeDialog}
                                disabled={processing}
                            >{t('common.cancel')}</Button>
                            <Button type="submit" disabled={processing}>
                                {processing
                                    ? 'Menyimpan...'
                                    : editing
                                      ? 'Simpan Metadata'
                                      : 'Simpan Dokumen'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
            {dialog}
        </>
    );
}

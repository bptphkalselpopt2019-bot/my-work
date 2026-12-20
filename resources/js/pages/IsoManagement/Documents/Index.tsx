import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Archive,
    ArrowDownToLine,
    ArrowLeft,
    FileCheck2,
    Files,
    FileSearch,
    FileText,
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
import { useModal } from '@/hooks/use-modal';

import { useI18n } from '@/hooks/use-i18n';
type IsoDocument = {
    id: number;
    document_type: string;
    type_label: string;
    code: string;
    title: string;
    clause: string | null;
    revision: string;
    effective_date: string | null;
    status: string;
    status_label: string;
    description: string | null;
    original_name: string;
    mime_type: string | null;
    file_size: number;
    sha256: string | null;
    uploaded_by_name: string | null;
    updated_at: string | null;
    download_url: string;
};

type FormData = {
    document_type: string;
    code: string;
    title: string;
    clause: string;
    revision: string;
    effective_date: string;
    status: string;
    description: string;
    file: File | null;
};

type Props = {
    documents: Paginator<IsoDocument>;
    filters: { search: string; type: string; status: string };
    types: Record<string, string>;
    statuses: Record<string, string>;
    stats: { total: number; effective: number; review: number; draft: number };
};

const emptyForm: FormData = {
    document_type: 'panduan_mutu',
    code: '',
    title: '',
    clause: '',
    revision: '00',
    effective_date: '',
    status: 'draft',
    description: '',
    file: null,
};

const statusTone: Record<string, string> = {
    draft: 'menunggu',
    review: 'diproses',
    berlaku: 'aktif',
    arsip: 'nonaktif',
};

function formatFileSize(size: number): string {
    if (size < 1024 * 1024) {
        return `${Math.max(1, Math.round(size / 1024))} KB`;
    }

    return `${(size / (1024 * 1024)).toFixed(1)} MB`;
}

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

export default function IsoDocumentsIndex({
    documents,
    filters,
    types,
    statuses,
    stats,
}: Props) {
    const { t } = useI18n();
    const [editing, setEditing] = useState<IsoDocument | null>(null);
    const {
        isOpen: dialogOpen,
        open: openDialog,
        close: closeModal,
    } = useModal();
    const [search, setSearch] = useState(filters.search);
    const [type, setType] = useState(filters.type);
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
    } = useForm<FormData>({ ...emptyForm });

    const closeDialog = () => {
        closeModal();
        setEditing(null);
        reset();
        clearErrors();
    };

    const startCreate = () => {
        setEditing(null);
        setData({ ...emptyForm });
        clearErrors();
        openDialog();
    };

    const startEdit = (document: IsoDocument) => {
        setEditing(document);
        setData({
            document_type: document.document_type,
            code: document.code,
            title: document.title,
            clause: document.clause ?? '',
            revision: document.revision,
            effective_date: document.effective_date ?? '',
            status: document.status,
            description: document.description ?? '',
            file: null,
        });
        clearErrors();
        openDialog();
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const options = {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: closeDialog,
        };

        if (editing) {
            patch(`/iso-17025/dokumen/${editing.id}`, options);
            return;
        }

        post('/iso-17025/dokumen', options);
    };

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/iso-17025/dokumen',
            {
                search: search || undefined,
                type: type || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true, preserveScroll: true },
        );
    };

    const archive = async (document: IsoDocument) => {
        const approved = await confirm({
            title: 'Arsipkan Dokumen',
            message: `Arsipkan ${document.code} revisi ${document.revision}? File tetap tersimpan dan dapat diunduh.`,
            confirmLabel: 'Arsipkan',
        });

        if (approved) {
            router.patch(
                `/iso-17025/dokumen/${document.id}/arsip`,
                {},
                { preserveScroll: true },
            );
        }
    };

    const columns: Column<IsoDocument>[] = [
        {
            key: 'document',
            label: 'Dokumen',
            render: (row) => (
                <div className="min-w-52">
                    <p className="font-semibold text-foreground">{row.title}</p>
                    <p className="mt-0.5 font-mono text-[11px] text-muted-foreground">
                        {row.code} · Rev. {row.revision}
                    </p>
                </div>
            ),
        },
        {
            key: 'type',
            label: 'Jenis / Klausul',
            render: (row) => (
                <div className="text-xs">
                    <p className="font-medium text-foreground">
                        {row.type_label}
                    </p>
                    <p className="mt-0.5 text-muted-foreground">
                        {row.clause || 'Umum'}
                    </p>
                </div>
            ),
        },
        {
            key: 'effective_date',
            label: 'Tanggal Berlaku',
            render: (row) => (
                <span className="text-xs">
                    {formatDate(row.effective_date)}
                </span>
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
            label: 'File / Pengunggah',
            render: (row) => (
                <div className="max-w-52">
                    <p
                        className="truncate text-xs font-medium text-foreground"
                        title={row.original_name}
                    >
                        {row.original_name}
                    </p>
                    <p className="mt-0.5 text-[11px] text-muted-foreground">
                        {formatFileSize(row.file_size)} ·{' '}
                        {row.uploaded_by_name ?? 'Pengguna dihapus'}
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
            <Head title="Dokumen ISO/IEC 17025" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Manajemen Mutu"
                    title="Dokumen ISO/IEC 17025"
                    description="Simpan, telusuri, dan kendalikan revisi Panduan Mutu, Prosedur, Instruksi Kerja, serta Formulir laboratorium."
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <Link href="/iso-17025">
                                    <ArrowLeft className="size-4" />
                                    Klausul ISO
                                </Link>
                            </Button>
                            <Button asChild variant="outline" size="sm">
                                <Link href="/iso-17025/dokumen-eksternal">
                                    <FileSearch className="size-4" />
                                    Dokumen Eksternal
                                </Link>
                            </Button>
                            <Button size="sm" onClick={startCreate}>
                                <Plus className="size-4" />
                                Unggah Dokumen
                            </Button>
                        </>
                    }
                />

                <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                    <StatCard
                        label="Total Revisi"
                        value={String(stats.total)}
                        icon={Files}
                        tone="slate"
                    />
                    <StatCard
                        label="Dokumen Berlaku"
                        value={String(stats.effective)}
                        icon={FileCheck2}
                        tone="emerald"
                    />
                    <StatCard
                        label="Dalam Tinjauan"
                        value={String(stats.review)}
                        icon={ShieldCheck}
                        tone="sky"
                    />
                    <StatCard
                        label="Draf"
                        value={String(stats.draft)}
                        icon={FileText}
                        tone="amber"
                    />
                </div>

                <div className="flex items-start gap-3 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-950">
                    <ShieldCheck
                        className="mt-0.5 size-4 shrink-0"
                        aria-hidden="true"
                    />
                    <p>
                        File disimpan privat dan hanya dapat diunduh oleh admin.
                        Setiap revisi menjadi rekaman tersendiri; arsip tidak
                        menghapus file sumber.
                    </p>
                </div>

                <SectionCard
                    title="Daftar Dokumen Terkendali"
                    subtitle={`${documents.total} rekaman dokumen dan revisi`}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-[minmax(220px,1fr)_190px_180px_auto]"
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
                                placeholder="Cari kode, nama, klausul..."
                                aria-label="Cari dokumen ISO"
                                className={`${inputClass} pl-9`}
                            />
                        </div>
                        <NativeSelect
                            value={type}
                            onChange={(event) => setType(event.target.value)}
                            aria-label="Filter jenis dokumen"
                        >
                            <option value="">{t('common.allDocTypes')}</option>
                            {Object.entries(types).map(([key, label]) => (
                                <option key={key} value={key}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>
                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            aria-label="Filter status dokumen"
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
                        empty="Belum ada dokumen. Unggah dokumen mutu pertama untuk memulai pengendalian revisi."
                    />
                    <Pagination paginator={documents} />
                </SectionCard>
            </div>

            <Dialog
                open={dialogOpen}
                onOpenChange={(open) => !open && closeDialog()}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? 'Ubah Metadata Dokumen'
                                : 'Unggah Dokumen ISO'}
                        </DialogTitle>
                        <DialogDescription>
                            {editing
                                ? `Perbarui metadata ${editing.code} revisi ${editing.revision}. Untuk revisi baru, unggah sebagai rekaman terpisah.`
                                : 'Lengkapi identitas dokumen dan unggah file sumber yang akan dikendalikan.'}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Jenis Dokumen"
                                required
                                error={errors.document_type}
                            >
                                <NativeSelect
                                    value={data.document_type}
                                    onChange={(event) =>
                                        setData(
                                            'document_type',
                                            event.target.value,
                                        )
                                    }
                                    disabled={Boolean(editing)}
                                >
                                    {Object.entries(types).map(
                                        ([key, label]) => (
                                            <option key={key} value={key}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Kode Dokumen"
                                required
                                error={errors.code}
                            >
                                <input
                                    value={data.code}
                                    onChange={(event) =>
                                        setData('code', event.target.value)
                                    }
                                    disabled={Boolean(editing)}
                                    placeholder="Contoh: PM-LAB-001"
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Nama Dokumen"
                                required
                                error={errors.title}
                                className="sm:col-span-2"
                            >
                                <input
                                    value={data.title}
                                    onChange={(event) =>
                                        setData('title', event.target.value)
                                    }
                                    placeholder="Nama dokumen terkendali"
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Klausul Terkait"
                                error={errors.clause}
                            >
                                <NativeSelect
                                    value={data.clause}
                                    onChange={(event) =>
                                        setData('clause', event.target.value)
                                    }
                                >
                                    <option value="">
                                        Umum / tidak spesifik
                                    </option>
                                    {Array.from(
                                        { length: 8 },
                                        (_, index) => index + 1,
                                    ).map((number) => (
                                        <option
                                            key={number}
                                            value={`Klausul ${number}`}
                                        >
                                            Klausul {number}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Revisi"
                                required
                                error={errors.revision}
                            >
                                <input
                                    value={data.revision}
                                    onChange={(event) =>
                                        setData('revision', event.target.value)
                                    }
                                    disabled={Boolean(editing)}
                                    placeholder="00"
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Status Dokumen"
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
                                    required={data.status === 'berlaku'}
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Catatan"
                                error={errors.description}
                                className="sm:col-span-2"
                            >
                                <NativeTextarea
                                    rows={3}
                                    value={data.description}
                                    onChange={(event) =>
                                        setData(
                                            'description',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Ringkasan perubahan, pemilik dokumen, atau catatan pengendalian"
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
                                        accept=".pdf,.doc,.docx,.xls,.xlsx,.odt,.ods"
                                        onChange={(event) =>
                                            setData(
                                                'file',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                        className="block w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-1 file:text-xs file:font-semibold"
                                    />
                                    <p className="mt-1 text-[11px] text-muted-foreground">
                                        PDF, Word, atau Excel. Maksimal 20 MB.
                                        Dokumen baru dibuat sebagai revisi
                                        tersendiri.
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

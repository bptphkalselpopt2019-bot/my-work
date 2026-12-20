import { resolveRoute, type RouteLike } from '../client';
import { fileEndpoints } from '../endpoints';
import type { InertiaRequestOptions } from '../types';
import { apiMutate } from './shared';

/** Batas yang benar-benar divalidasi backend (lihat audit Tahap 7). */
export const FILE_RULES = {
    image: {
        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
        maxBytes: 2 * 1024 * 1024,
        label: 'JPG/PNG/WEBP maksimal 2 MB',
    },
    document: {
        mimeTypes: ['application/pdf'],
        maxBytes: 10 * 1024 * 1024,
        label: 'PDF maksimal 10 MB',
    },
    activityAttachment: {
        mimeTypes: ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
        maxBytes: 10 * 1024 * 1024,
        label: 'JPG/PNG/WEBP/PDF maksimal 10 MB',
        maxFiles: 10,
    },
    spreadsheet: {
        mimeTypes: [
            'text/csv',
            'text/plain',
            'text/html',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ],
        maxBytes: 10 * 1024 * 1024,
        label: 'XLS/XLSX/CSV/TXT maksimal 10 MB',
    },
} as const;

export type FileRule = (typeof FILE_RULES)[keyof typeof FILE_RULES];

function formatBytes(bytes: number): string {
    return `${Math.round((bytes / 1024 / 1024) * 10) / 10} MB`;
}

/** Validasi format & ukuran sebelum upload. Mengembalikan pesan error atau null. */
export function validateFile(file: File, rule: FileRule): string | null {
    if (file.size === 0) return `${file.name} kosong.`;
    if (!(rule.mimeTypes as readonly string[]).includes(file.type)) {
        return `${file.name} harus berformat ${rule.label}.`;
    }
    if (file.size > rule.maxBytes) {
        return `${file.name} melebihi ${formatBytes(rule.maxBytes)}.`;
    }
    return null;
}

/** Validasi banyak file sekaligus (mendukung multiple upload). */
export function validateFiles(
    files: File[],
    rule: FileRule,
): { valid: File[]; errors: string[] } {
    const valid: File[] = [];
    const errors: string[] = [];

    if ('maxFiles' in rule && files.length > rule.maxFiles) {
        errors.push(`Maksimal ${rule.maxFiles} berkas.`);
    }

    for (const file of files) {
        const error = validateFile(file, rule);
        if (error) errors.push(error);
        else valid.push(file);
    }

    return { valid, errors };
}

/** FormData untuk endpoint upload berbasis Inertia. */
export function createUploadFormData(
    files: File[],
    fieldName = 'attachments',
    extra: Record<string, string> = {},
): FormData {
    const formData = new FormData();
    for (const [key, value] of Object.entries(extra)) {
        formData.append(key, value);
    }
    for (const file of files) {
        formData.append(`${fieldName}[]`, file);
    }
    return formData;
}

/**
 * Upload melalui endpoint modul terkait.
 * Progress didukung Inertia/XHR lewat `options.onProgress`.
 */
export function uploadFiles(
    route: RouteLike,
    formData: FormData,
    options?: InertiaRequestOptions,
) {
    return apiMutate(route, formData, { forceFormData: true, ...options });
}

/** Download file via endpoint GET yang sudah terdaftar. */
export function downloadFile(route: RouteLike): void {
    if (typeof window === 'undefined') return;
    const anchor = document.createElement('a');
    anchor.href = resolveRoute(route).url;
    anchor.rel = 'noopener';
    document.body.appendChild(anchor);
    anchor.click();
    anchor.remove();
}

/** Preview inline file di tab baru. */
export function previewFile(route: RouteLike): void {
    if (typeof window === 'undefined') return;
    window.open(resolveRoute(route).url, '_blank', 'noopener,noreferrer');
}

/** Object URL untuk preview gambar lokal sebelum upload; wajib di-revoke. */
export function createLocalPreview(file: File): string {
    return URL.createObjectURL(file);
}

export function revokeLocalPreview(url: string): void {
    URL.revokeObjectURL(url);
}

/** Facade modul file handling untuk pemakaian seperti service lain. */
export const fileService = {
    validateFile,
    validateFiles,
    createUploadFormData,
    uploadFiles,
    downloadFile,
    previewFile,
    createLocalPreview,
    revokeLocalPreview,
} as const;

/** Facade URL endpoint file nyata (tanpa hardcode path). */
export const fileRoutes = {
    commodityPhoto: (id: number) => fileEndpoints.images.commodity(id),
    pesticidePhoto: (id: number) => fileEndpoints.images.pesticide(id),
    document: (id: number) => fileEndpoints.documents.download(id),
    externalDocument: (id: number) =>
        fileEndpoints.documents.externalDownload(id),
    recordArchive: (id: number) =>
        fileEndpoints.documents.recordArchiveDownload(id),
    recordArchivePreview: (id: number) =>
        fileEndpoints.documents.recordArchivePreview(id),
    workForm: (id: number) => fileEndpoints.documents.workForm(id),
    signedForm: (id: number) => fileEndpoints.documents.signedForm(id),
    lhu: (id: number) => fileEndpoints.documents.lhu(id),
    bast: (bastId: number, uploadId: number) =>
        fileEndpoints.documents.bast([bastId, uploadId]),
    requestDocument: (requestId: number, type: string) =>
        fileEndpoints.documents.request([requestId, type]),
    procurementDocument: (id: number) =>
        fileEndpoints.documents.procurement(id),
} as const;

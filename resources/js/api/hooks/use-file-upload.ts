import type { RouteLike } from '../client';
import { useCallback, useEffect, useRef, useState } from 'react';
import { useLoading } from '@/hooks/use-loading';
import {
    FILE_RULES,
    createLocalPreview,
    createUploadFormData,
    revokeLocalPreview,
    uploadFiles,
    validateFiles,
    type FileRule,
} from '../services/file.service';
import type { InertiaRequestOptions } from '../types';

export type UseFileUploadOptions = {
    rule?: FileRule;
    fieldName?: string;
    route: RouteLike | null;
    options?: InertiaRequestOptions;
};

/** Upload multiple file dengan validasi, preview lokal, dan progress dari Inertia. */
export function useFileUpload({
    rule = FILE_RULES.document,
    fieldName = 'attachments',
    route,
    options,
}: UseFileUploadOptions) {
    const [files, setFiles] = useState<File[]>([]);
    const [errors, setErrors] = useState<string[]>([]);
    const [progress, setProgress] = useState(0);
    const [previews, setPreviews] = useState<string[]>([]);
    const previewsRef = useRef<string[]>([]);
    const { loading, run } = useLoading();

    const releasePreviews = useCallback(() => {
        previewsRef.current.forEach(revokeLocalPreview);
        previewsRef.current = [];
        setPreviews([]);
    }, []);

    useEffect(() => releasePreviews, [releasePreviews]);

    const select = useCallback(
        (incoming: FileList | File[] | null) => {
            const list = incoming ? Array.from(incoming) : [];
            const result = validateFiles(list, rule);
            setErrors(result.errors);
            releasePreviews();
            setFiles(result.valid);

            const urls = result.valid.map(createLocalPreview);
            previewsRef.current = urls;
            setPreviews(urls);
        },
        [releasePreviews, rule],
    );

    const clear = useCallback(() => {
        setFiles([]);
        setErrors([]);
        setProgress(0);
        releasePreviews();
    }, [releasePreviews]);

    const upload = useCallback(async () => {
        if (!route) {
            setErrors(['Endpoint upload belum tersedia.']);
            return {
                ok: false as const,
                errors: { upload: 'Endpoint belum tersedia.' },
            };
        }
        if (!files.length) {
            setErrors(['Pilih berkas terlebih dahulu.']);
            return {
                ok: false as const,
                errors: { upload: 'Belum ada berkas.' },
            };
        }

        setProgress(0);
        const formData = createUploadFormData(files, fieldName);

        const result = await run(() =>
            uploadFiles(route, formData, {
                ...options,
                onProgress: (event) => {
                    setProgress(event?.percentage ?? 0);
                    options?.onProgress?.(event);
                },
            }),
        );

        if (!result) {
            return { ok: false as const, errors: { upload: 'Unggah gagal.' } };
        }
        return result;
    }, [fieldName, files, options, route, run]);

    return {
        files,
        errors,
        progress,
        previews,
        uploading: loading,
        select,
        clear,
        upload,
    } as const;
}

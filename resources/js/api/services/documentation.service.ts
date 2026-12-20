import type { RouteQueryOptions } from '@/wayfinder';
import { documentationEndpoints } from '../endpoints';
import type { InertiaRequestOptions } from '../types';
import { apiGet, apiMutate } from './shared';

/**
 * Dokumentasi kegiatan & notifikasi.
 *
 * Modul Gallery tidak memiliki route aktif; tidak dibuat endpoint/service palsu.
 * Foto kegiatan masuk lewat `activities.store` seperti yang dibuktikan route.
 */
export const documentationService = {
    activities: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(documentationEndpoints.activities.list(params), options),
        store: (formData: FormData, options?: InertiaRequestOptions) =>
            apiMutate(documentationEndpoints.activities.store, formData, {
                forceFormData: true,
                ...options,
            }),
        monitoring: {
            store: (
                activityId: number,
                payload: Record<string, unknown> | FormData,
                options?: InertiaRequestOptions,
            ) =>
                apiMutate(
                    documentationEndpoints.activities.monitoring.store(
                        activityId,
                    ),
                    payload,
                    {
                        forceFormData: payload instanceof FormData,
                        ...options,
                    },
                ),
        },
    },
    notifications: {
        read: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                documentationEndpoints.notifications.read(id),
                undefined,
                options,
            ),
        readAll: (options?: InertiaRequestOptions) =>
            apiMutate(
                documentationEndpoints.notifications.readAll,
                undefined,
                options,
            ),
    },
} as const;

/** Alias modul sesuai permintaan (dokumentasi/Gallery). */
export const galleryService = documentationService;

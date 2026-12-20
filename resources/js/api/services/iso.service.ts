import type { RouteQueryOptions } from '@/wayfinder';
import { isoEndpoints } from '../endpoints';
import type { InertiaRequestOptions } from '../types';
import { apiGet, apiMutate } from './shared';

/** Sistem mutu ISO/IEC 17025:2017: dokumen, audit, ketidaksesuaian, sumber daya. */
export const isoService = {
    documents: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(isoEndpoints.documents.list(params), options),
        store: (
            payload: Record<string, unknown> | FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(isoEndpoints.documents.store, payload, {
                forceFormData: payload instanceof FormData,
                ...options,
            }),
        update: (
            id: number,
            payload: Record<string, unknown> | FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(isoEndpoints.documents.update(id), payload, {
                forceFormData: payload instanceof FormData,
                ...options,
            }),
        archive: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(isoEndpoints.documents.archive(id), undefined, options),
    },
    externalDocuments: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(isoEndpoints.externalDocuments.list(params), options),
        store: (
            payload: Record<string, unknown> | FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(isoEndpoints.externalDocuments.store, payload, {
                forceFormData: payload instanceof FormData,
                ...options,
            }),
        update: (
            id: number,
            payload: Record<string, unknown> | FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(isoEndpoints.externalDocuments.update(id), payload, {
                forceFormData: payload instanceof FormData,
                ...options,
            }),
        archive: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                isoEndpoints.externalDocuments.archive(id),
                undefined,
                options,
            ),
    },
    documentManagement: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(isoEndpoints.documentManagement.list(params), options),
    },
    internalAudits: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(isoEndpoints.internalAudits.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(isoEndpoints.internalAudits.show(id), options),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(isoEndpoints.internalAudits.store, payload, options),
        start: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                isoEndpoints.internalAudits.start(id),
                undefined,
                options,
            ),
        complete: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                isoEndpoints.internalAudits.complete(id),
                payload,
                options,
            ),
    },
    nonconformities: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(isoEndpoints.nonconformities.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(isoEndpoints.nonconformities.show(id), options),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(isoEndpoints.nonconformities.store, payload, options),
        submit: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                isoEndpoints.nonconformities.submit(id),
                undefined,
                options,
            ),
        verify: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                isoEndpoints.nonconformities.verify(id),
                payload,
                options,
            ),
        effectiveness: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                isoEndpoints.nonconformities.effectiveness(id),
                payload,
                options,
            ),
    },
    equipment: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(isoEndpoints.equipment.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(isoEndpoints.equipment.show(id), options),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(isoEndpoints.equipment.store, payload, options),
        update: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(isoEndpoints.equipment.update(id), payload, options),
        assessments: {
            list: (
                params?: RouteQueryOptions,
                options?: InertiaRequestOptions,
            ) =>
                apiGet(
                    isoEndpoints.equipment.assessments.list(params),
                    options,
                ),
            store: (
                id: number,
                payload: Record<string, unknown>,
                options?: InertiaRequestOptions,
            ) =>
                apiMutate(
                    isoEndpoints.equipment.assessments.store(id),
                    payload,
                    options,
                ),
        },
    },
    personnel: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(isoEndpoints.personnel.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(isoEndpoints.personnel.show(id), options),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(isoEndpoints.personnel.store, payload, options),
        update: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(isoEndpoints.personnel.update(id), payload, options),
    },
    testCatalog: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(isoEndpoints.testCatalog.list(params), options),
    },
} as const;

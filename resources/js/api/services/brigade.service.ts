import type { RouteQueryOptions } from '@/wayfinder';
import { brigadeEndpoints, verificationEndpoints } from '../endpoints';
import type { InertiaRequestOptions } from '../types';
import { apiGet, apiMutate } from './shared';

/** Inventaris Brigade, laporan, layanan, bantuan, dan BAST. */
export const brigadeService = {
    assets: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(brigadeEndpoints.assets.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(brigadeEndpoints.assets.show(id), options),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(brigadeEndpoints.assets.store, payload, options),
        update: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(brigadeEndpoints.assets.update(id), payload, options),
        borrow: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(brigadeEndpoints.assets.borrow(id), payload, options),
        return: (
            loanId: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(brigadeEndpoints.assets.return(loanId), payload, options),
        damage: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(brigadeEndpoints.assets.damage(id), payload, options),
        maintenance: {
            start: (
                id: number,
                payload: Record<string, unknown>,
                options?: InertiaRequestOptions,
            ) =>
                apiMutate(
                    brigadeEndpoints.assets.maintenance.start(id),
                    payload,
                    options,
                ),
            complete: (
                id: number,
                payload: Record<string, unknown>,
                options?: InertiaRequestOptions,
            ) =>
                apiMutate(
                    brigadeEndpoints.assets.maintenance.complete(id),
                    payload,
                    options,
                ),
        },
    },
    reports: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(brigadeEndpoints.reports.list(params), options),
    },
    services: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(brigadeEndpoints.services.list(params), options),
    },
    assistance: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(brigadeEndpoints.assistance.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(brigadeEndpoints.assistance.show(id), options),
    },
    bast: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(brigadeEndpoints.bast.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(brigadeEndpoints.bast.show(id), options),
        verify: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(brigadeEndpoints.bast.verify(id), payload, options),
        revision: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(brigadeEndpoints.bast.revision(id), payload, options),
        upload: (
            id: number,
            formData: FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(brigadeEndpoints.bast.upload(id), formData, {
                forceFormData: true,
                ...options,
            }),
    },
    /** Verifikasi permohonan: hak akses admin tetap diverifikasi backend. */
    verification: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(verificationEndpoints.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(verificationEndpoints.show(id), options),
        begin: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(verificationEndpoints.begin(id), undefined, options),
        approve: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(verificationEndpoints.approve(id), payload, options),
        prepare: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(verificationEndpoints.prepare(id), payload, options),
        reject: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(verificationEndpoints.reject(id), payload, options),
        revision: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(verificationEndpoints.revision(id), payload, options),
    },
} as const;

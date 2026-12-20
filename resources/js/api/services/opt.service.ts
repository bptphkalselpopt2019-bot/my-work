import type { RouteQueryOptions } from '@/wayfinder';
import { optEndpoints } from '../endpoints';
import type { ApiRequestContext, InertiaRequestOptions } from '../types';
import { apiGet, apiGetJson, apiMutate, apiPostJson } from './shared';

/** Bentuk respons previousState OPT: field luasan di-root (light/medium/heavy/puso). */
export type PreviousStateResult = {
    exists: boolean;
    area_unit?: string | null;
    event_code?: string | null;
    light?: number;
    medium?: number;
    heavy?: number;
    puso?: number;
    /** previousState DPI menyimpan luasan di dalam `state`. */
    state?: Record<string, string | number>;
    [key: string]: unknown;
};

export type DuplicateCheckResult = {
    duplicate: boolean;
    record?: {
        id: number;
        label: string;
        url: string;
        edit_url: string;
    } | null;
    errors?: Record<string, string>;
    [key: string]: unknown;
};

/** Pelaporan OPT/DPI, serangan & luas serangan, dan data keadaan sebelumnya. */
export const optService = {
    area: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(optEndpoints.area.list(params), options),
        recap: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(optEndpoints.area.recap(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(optEndpoints.area.show(id), options),
        create: (options?: InertiaRequestOptions) =>
            apiGet(optEndpoints.area.create(undefined), options),
        edit: (id: number, options?: InertiaRequestOptions) =>
            apiGet(optEndpoints.area.edit(id), options),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(optEndpoints.area.store, payload, options),
        update: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(optEndpoints.area.update(id), payload, options),
        destroy: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(optEndpoints.area.destroy(id), undefined, options),

        /** Endpoint JSON nyata: POST /pendataan-opt/cek-duplikat. */
        duplicateCheck: (
            payload: Record<string, unknown>,
            context: ApiRequestContext = {},
        ) =>
            apiPostJson<DuplicateCheckResult>(
                optEndpoints.area.duplicateCheck.url(),
                payload,
                context,
            ),

        preview: (formData: FormData, options?: InertiaRequestOptions) =>
            apiMutate(optEndpoints.area.preview, formData, {
                forceFormData: true,
                ...options,
            }),
        import: (formData: FormData, options?: InertiaRequestOptions) =>
            apiMutate(optEndpoints.area.import, formData, {
                forceFormData: true,
                ...options,
            }),
        cancelImport: (options?: InertiaRequestOptions) =>
            apiMutate(optEndpoints.area.cancelImport, undefined, options),
    },
    report: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(optEndpoints.report.list(params), options),
        create: (options?: InertiaRequestOptions) =>
            apiGet(optEndpoints.report.create(undefined), options),
        store: (
            payload: Record<string, unknown> | FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(optEndpoints.report.store, payload, {
                forceFormData: payload instanceof FormData,
                ...options,
            }),
        verify: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(optEndpoints.report.verify(id), undefined, options),

        /** Endpoint JSON nyata: GET /rekapitulasi-opt/keadaan-sebelumnya. */
        previousState: (
            params: Record<string, string | number>,
            context: ApiRequestContext = {},
        ) =>
            apiGetJson<PreviousStateResult>(
                optEndpoints.report.previousState.url({ query: params }),
                context,
            ),
        import: (formData: FormData, options?: InertiaRequestOptions) =>
            apiMutate(optEndpoints.report.import, formData, {
                forceFormData: true,
                ...options,
            }),
    },
    dpi: {
        home: (options?: InertiaRequestOptions) =>
            apiGet(optEndpoints.dpi.home, options),
        list: (
            hazardType: string,
            params?: RouteQueryOptions,
            options?: InertiaRequestOptions,
        ) => apiGet(optEndpoints.dpi.list(hazardType, params), options),
        create: (hazardType: string, options?: InertiaRequestOptions) =>
            apiGet(optEndpoints.dpi.create(hazardType), options),
        store: (
            hazardType: string,
            payload: Record<string, unknown> | FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(optEndpoints.dpi.store(hazardType), payload, {
                forceFormData: payload instanceof FormData,
                ...options,
            }),
        verify: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(optEndpoints.dpi.verify(id), undefined, options),

        /** Endpoint JSON nyata: GET /rekapitulasi-dpi/keadaan-sebelumnya. */
        previousState: (
            params: Record<string, string | number>,
            context: ApiRequestContext = {},
        ) =>
            apiGetJson<PreviousStateResult>(
                optEndpoints.dpi.previousState.url({ query: params }),
                context,
            ),
        import: (
            hazardType: string,
            formData: FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(optEndpoints.dpi.import(hazardType), formData, {
                forceFormData: true,
                ...options,
            }),
    },
    serangan: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(optEndpoints.serangan.list(params), options),
    },
    period: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(optEndpoints.period.list(params), options),
    },
} as const;

import type { RouteQueryOptions } from '@/wayfinder';
import { masterEndpoints } from '../endpoints';
import type { InertiaRequestOptions } from '../types';
import { apiGet, apiMutate } from './shared';

/** Master data/konfigurasi (komoditas, pestisida, wilayah, referensi, dll). */
export const masterService = {
    commodities: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.commodities.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.commodities.show(id), options),
        create: (options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.commodities.create(undefined), options),
        edit: (id: number, options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.commodities.edit(id), options),
        store: (
            payload: Record<string, unknown> | FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(masterEndpoints.commodities.store, payload, {
                forceFormData: payload instanceof FormData,
                ...options,
            }),
        update: (
            id: number,
            payload: Record<string, unknown> | FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(masterEndpoints.commodities.update(id), payload, {
                forceFormData: payload instanceof FormData,
                ...options,
            }),
        destroy: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                masterEndpoints.commodities.destroy(id),
                undefined,
                options,
            ),
        import: (formData: FormData, options?: InertiaRequestOptions) =>
            apiMutate(masterEndpoints.commodities.import, formData, {
                forceFormData: true,
                ...options,
            }),
    },
    pesticides: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.pesticides.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.pesticides.show(id), options),
        create: (options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.pesticides.create(undefined), options),
        edit: (id: number, options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.pesticides.edit(id), options),
        store: (
            payload: Record<string, unknown> | FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(masterEndpoints.pesticides.store, payload, {
                forceFormData: payload instanceof FormData,
                ...options,
            }),
        update: (
            id: number,
            payload: Record<string, unknown> | FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(masterEndpoints.pesticides.update(id), payload, {
                forceFormData: payload instanceof FormData,
                ...options,
            }),
        destroy: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                masterEndpoints.pesticides.destroy(id),
                undefined,
                options,
            ),
    },
    activeIngredients: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.activeIngredients.list(params), options),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                masterEndpoints.activeIngredients.store,
                payload,
                options,
            ),
        update: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                masterEndpoints.activeIngredients.update(id),
                payload,
                options,
            ),
        destroy: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                masterEndpoints.activeIngredients.destroy(id),
                undefined,
                options,
            ),
    },
    categories: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.categories.list(params), options),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(masterEndpoints.categories.store, payload, options),
        update: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(masterEndpoints.categories.update(id), payload, options),
        destroy: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                masterEndpoints.categories.destroy(id),
                undefined,
                options,
            ),
    },
    optTargets: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.optTargets.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.optTargets.show(id), options),
        create: (options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.optTargets.create(undefined), options),
        edit: (id: number, options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.optTargets.edit(id), options),
        store: (
            payload: Record<string, unknown> | FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(masterEndpoints.optTargets.store, payload, {
                forceFormData: payload instanceof FormData,
                ...options,
            }),
        update: (
            id: number,
            payload: Record<string, unknown> | FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(masterEndpoints.optTargets.update(id), payload, {
                forceFormData: payload instanceof FormData,
                ...options,
            }),
        destroy: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                masterEndpoints.optTargets.destroy(id),
                undefined,
                options,
            ),
        import: (formData: FormData, options?: InertiaRequestOptions) =>
            apiMutate(masterEndpoints.optTargets.import, formData, {
                forceFormData: true,
                ...options,
            }),
    },
    regions: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.regions.list(params), options),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(masterEndpoints.regions.store, payload, options),
        update: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(masterEndpoints.regions.update(id), payload, options),
        destroy: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(masterEndpoints.regions.destroy(id), undefined, options),
        import: (formData: FormData, options?: InertiaRequestOptions) =>
            apiMutate(masterEndpoints.regions.import, formData, {
                forceFormData: true,
                ...options,
            }),
    },
    reference: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(masterEndpoints.reference.list(params), options),
    },
} as const;

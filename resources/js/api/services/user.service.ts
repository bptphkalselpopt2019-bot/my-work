import type { RouteQueryOptions } from '@/wayfinder';
import { userEndpoints } from '../endpoints';
import type { InertiaRequestOptions } from '../types';
import { apiGet, apiMutate } from './shared';

/** Manajemen pengguna: only admin routes (lihat middleware `role:admin`). */
export const userService = {
    list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
        apiGet(userEndpoints.list(params), options),

    create: (options?: InertiaRequestOptions) =>
        apiGet(userEndpoints.create(undefined), options),

    store: (
        payload: Record<string, unknown>,
        options?: InertiaRequestOptions,
    ) => apiMutate(userEndpoints.store, payload, options),

    edit: (id: number, options?: InertiaRequestOptions) =>
        apiGet(userEndpoints.edit(id), options),

    update: (
        id: number,
        payload: Record<string, unknown>,
        options?: InertiaRequestOptions,
    ) => apiMutate(userEndpoints.update(id), payload, options),

    destroy: (id: number, options?: InertiaRequestOptions) =>
        apiMutate(userEndpoints.destroy(id), undefined, options),
} as const;

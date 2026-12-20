import {
    destroy,
    history,
    index,
    show,
    status,
    store,
    update,
} from '@/routes/master-data/api';

import { rawJsonRequest } from '../client';
import type { ApiRequestContext } from '../types';

/**
 * Pembungkus untuk JSON API Master Data 9.8B/9.8D.
 * Endpoint memakai session + CSRF yang sama dengan aplikasi; tidak ada token
 * bearer, Sanctum, atau base URL eksternal.
 */
export type MasterDataResource =
    | 'pesticide-categories'
    | 'active-ingredients'
    | 'regions'
    | 'users'
    | 'commodities'
    | 'opt-targets'
    | 'pesticides'
    | 'work-units'
    | 'measurement-units';

export type MasterDataFilters = {
    search?: string;
    status?: 'aktif' | 'nonaktif';
    level?: 'provinsi' | 'kabupaten' | 'kecamatan' | 'desa';
    group_name?: string;
    type?: string;
    role?: string;
    dimension?: string;
    page?: number;
    per_page?: number;
};

export type MasterDataListResponse = {
    categories?: Array<Record<string, unknown>>;
    ingredients?: Array<Record<string, unknown>>;
    regions?: Array<Record<string, unknown>>;
    users?: Array<Record<string, unknown>>;
    commodities?: Array<Record<string, unknown>>;
    targets?: Array<Record<string, unknown>>;
    pesticides?: Array<Record<string, unknown>>;
    workUnits?: Array<Record<string, unknown>>;
    measurementUnits?: Array<Record<string, unknown>>;
    pagination?: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    filters: Partial<MasterDataFilters>;
};

export type MasterDataItemResponse = {
    category?: Record<string, unknown>;
    ingredient?: Record<string, unknown>;
    region?: Record<string, unknown>;
    user?: Record<string, unknown>;
    commodity?: Record<string, unknown>;
    target?: Record<string, unknown>;
    pesticide?: Record<string, unknown>;
    workUnit?: Record<string, unknown>;
    measurementUnit?: Record<string, unknown>;
    dependencies?: string[];
    message?: string;
};

export type MasterDataHistoryEntry = {
    id: number;
    action: string;
    description: string;
    actor: string;
    created_at: string;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
};

export type MasterDataHistoryResponse = {
    data: MasterDataHistoryEntry[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    filters: {
        action?: string;
        user_id?: number;
        from?: string;
        to?: string;
    };
};

export const masterDataApiService = {
    list: (
        resource: MasterDataResource,
        filters: MasterDataFilters = {},
        context: ApiRequestContext = {},
    ) =>
        rawJsonRequest<MasterDataListResponse>(
            index.url(resource, { query: filters }),
            {
                signal: context.signal,
                csrfToken: context.csrfToken,
            },
        ),

    show: (
        resource: MasterDataResource,
        record: number,
        context: ApiRequestContext = {},
    ) =>
        rawJsonRequest<MasterDataItemResponse>(show.url({ resource, record }), {
            signal: context.signal,
            csrfToken: context.csrfToken,
        }),

    history: (
        resource: MasterDataResource,
        record: number,
        filters: Partial<MasterDataHistoryResponse['filters']> & {
            page?: number;
        } = {},
        context: ApiRequestContext = {},
    ) =>
        rawJsonRequest<MasterDataHistoryResponse>(
            history.url({ resource, record }, { query: filters }),
            {
                signal: context.signal,
                csrfToken: context.csrfToken,
            },
        ),

    create: (
        resource: MasterDataResource,
        payload: Record<string, unknown>,
        context: ApiRequestContext = {},
    ) =>
        rawJsonRequest<MasterDataItemResponse>(store.url(resource), {
            method: 'POST',
            data: payload,
            signal: context.signal,
            csrfToken: context.csrfToken,
        }),

    update: (
        resource: MasterDataResource,
        record: number,
        payload: Record<string, unknown>,
        context: ApiRequestContext = {},
    ) =>
        rawJsonRequest<MasterDataItemResponse>(
            update.url({ resource, record }),
            {
                method: 'PUT',
                data: payload,
                signal: context.signal,
                csrfToken: context.csrfToken,
            },
        ),

    setStatus: (
        resource: MasterDataResource,
        record: number,
        isActive: boolean,
        context: ApiRequestContext = {},
    ) =>
        rawJsonRequest<MasterDataItemResponse>(
            status.url({ resource, record }),
            {
                method: 'PATCH',
                data: { is_active: isActive },
                signal: context.signal,
                csrfToken: context.csrfToken,
            },
        ),

    destroy: (
        resource: MasterDataResource,
        record: number,
        context: ApiRequestContext = {},
    ) =>
        rawJsonRequest<MasterDataItemResponse>(
            destroy.url({ resource, record }),
            {
                method: 'DELETE',
                signal: context.signal,
                csrfToken: context.csrfToken,
            },
        ),
};

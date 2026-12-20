import type { RouteQueryOptions } from '@/wayfinder';
import { reportingEndpoints } from '../endpoints';
import type { InertiaRequestOptions } from '../types';
import { apiGet, apiMutate } from './shared';

/** Pelaporan kegiatan, audit log, asisten, dan pendukung logistik. */
export const reportingService = {
    reports: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(reportingEndpoints.reports.list(params), options),
    },
    audit: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(reportingEndpoints.audit.list(params), options),
    },
    assistant: {
        list: (options?: InertiaRequestOptions) =>
            apiGet(reportingEndpoints.assistant.list(undefined), options),
        ask: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(reportingEndpoints.assistant.store, payload, options),
        destroy: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                reportingEndpoints.assistant.destroy(id),
                undefined,
                options,
            ),
    },
    stock: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(reportingEndpoints.stock.list(params), options),
        card: (id: number, options?: InertiaRequestOptions) =>
            apiGet(reportingEndpoints.stock.card(id), options),
    },
    stockRequests: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(reportingEndpoints.stockRequests.list(params), options),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(reportingEndpoints.stockRequests.store, payload, options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(reportingEndpoints.stockRequests.show(id), options),
        update: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                reportingEndpoints.stockRequests.update(id),
                payload,
                options,
            ),
        status: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                reportingEndpoints.stockRequests.status(id),
                payload,
                options,
            ),
        destroy: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                reportingEndpoints.stockRequests.destroy(id),
                undefined,
                options,
            ),
    },
    procurements: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(reportingEndpoints.procurements.list(params), options),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(reportingEndpoints.procurements.store, payload, options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(reportingEndpoints.procurements.show(id), options),
    },
    distributions: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(reportingEndpoints.distributions.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(reportingEndpoints.distributions.show(id), options),
        store: (
            requestId: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                reportingEndpoints.distributions.store(requestId),
                payload,
                options,
            ),
    },
} as const;

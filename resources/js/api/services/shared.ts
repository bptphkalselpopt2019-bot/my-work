import type { RouteLike } from '../client';
import { inertiaMutation, inertiaRequest, rawJsonRequest } from '../client';
import type {
    ApiPayload,
    ApiRequestContext,
    InertiaRequestOptions,
    MutationResult,
} from '../types';

/** Helper kecil supaya semua service memakai client yang sama. */
export function apiGet<T = Record<string, unknown>>(
    route: RouteLike,
    options?: InertiaRequestOptions,
): Promise<T> {
    return inertiaRequest<T>(route, undefined, options);
}

export function apiSend<T = Record<string, unknown>>(
    route: RouteLike,
    data: ApiPayload,
    options?: InertiaRequestOptions,
): Promise<T> {
    return inertiaRequest<T>(route, data, options);
}

export function apiMutate(
    route: RouteLike,
    data?: ApiPayload,
    options?: InertiaRequestOptions,
): Promise<MutationResult> {
    return inertiaMutation(route, data, options);
}

export function apiGetJson<T>(
    path: string,
    context: ApiRequestContext = {},
): Promise<T> {
    return rawJsonRequest<T>(path, {
        method: 'GET',
        signal: context.signal,
        csrfToken: context.csrfToken,
    });
}

export function apiPostJson<T>(
    path: string,
    data: unknown,
    context: ApiRequestContext = {},
): Promise<T> {
    return rawJsonRequest<T>(path, {
        method: 'POST',
        data,
        signal: context.signal,
        csrfToken: context.csrfToken,
    });
}

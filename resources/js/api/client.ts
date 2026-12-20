import { router, type Page, type RequestPayload } from '@inertiajs/core';
import { apiConfig, resolveApiUrl } from './config';
import {
    ApiError,
    normalizeJsonError,
    normalizeTransportError,
} from './errors';
import type {
    ApiPayload,
    InertiaRequestOptions,
    JsonEnvelope,
    MutationResult,
} from './types';

/** RouteDefinition yang sudah dipanggil, atau helper Wayfinder yang bisa dipanggil tanpa argumen. */
export type RouteDefinitionLike = {
    url: string;
    method: string;
};

export type RouteLike = RouteDefinitionLike | (() => RouteDefinitionLike);

/** Terima helper Wayfinder (function) maupun hasil panggilannya. */
export function resolveRoute(route: RouteLike): RouteDefinitionLike {
    return typeof route === 'function' ? route() : route;
}

function assertRoute(route: RouteLike, allowed: string[]): RouteDefinitionLike {
    const resolved = resolveRoute(route);
    const method = resolved.method.toLowerCase();
    if (!allowed.includes(method)) {
        throw new ApiError({
            message: `Method tidak didukung untuk route ini: ${resolved.method}`,
            code: 'unknown',
            details: resolved,
        });
    }
    return resolved;
}

/**
 * Request Inertia (same-origin, session + CSRF otomatis).
 *
 * Callback onSuccess/onError consumer tetap dipanggil. Error 4xx/5xx non-validasi
 * ditangani Laravel di level document (halaman error / redirect login).
 */
export function inertiaRequest<TResponse = Page['props']>(
    route: RouteLike,
    data?: ApiPayload,
    options?: InertiaRequestOptions,
): Promise<TResponse> {
    let resolved: RouteDefinitionLike;
    try {
        resolved = assertRoute(route, [
            'get',
            'post',
            'put',
            'patch',
            'delete',
        ]);
    } catch (error) {
        return Promise.reject(error);
    }

    return new Promise<TResponse>((resolve, reject) => {
        router.visit(resolved.url, {
            ...options,
            method: resolved.method.toLowerCase() as
                | 'get'
                | 'post'
                | 'put'
                | 'patch'
                | 'delete',
            data: data as RequestPayload | undefined,
            onSuccess: (page) => {
                options?.onSuccess?.(page);
                resolve(page.props as TResponse);
            },
            onError: (errors, page) => {
                options?.onError?.(errors, page);
                const first = Object.values(errors)[0] ?? 'Permintaan gagal.';
                reject(
                    new ApiError({
                        message:
                            typeof first === 'string'
                                ? first
                                : 'Permintaan gagal.',
                        code: 'validation',
                        fields: errors,
                        status: 422,
                        details: page,
                    }),
                );
            },
        });
    });
}

/** Mutation Inertia dengan hasil terstruktur untuk hook. */
export function inertiaMutation(
    route: RouteLike,
    data?: ApiPayload,
    options?: InertiaRequestOptions,
): Promise<MutationResult> {
    let resolved: RouteDefinitionLike;
    try {
        resolved = assertRoute(route, ['post', 'put', 'patch', 'delete']);
    } catch (error) {
        const message =
            error instanceof Error ? error.message : 'Method tidak didukung.';
        return Promise.resolve({ ok: false, errors: { request: message } });
    }

    return new Promise<MutationResult>((resolve) => {
        router.visit(resolved.url, {
            ...options,
            method: resolved.method.toLowerCase() as
                | 'post'
                | 'put'
                | 'patch'
                | 'delete',
            data: data as RequestPayload | undefined,
            onSuccess: (page) => {
                options?.onSuccess?.(page);
                resolve({ ok: true });
            },
            onError: (errors, page) => {
                options?.onError?.(errors, page);
                resolve({ ok: false, errors });
            },
        });
    });
}

/** Reload props tertentu (refetch/partial reload Inertia). */
export function reloadInertiaProps(
    only: string[],
    options?: InertiaRequestOptions,
): void {
    router.reload({ ...options, only });
}

/** Request JSON mentah untuk endpoint internal yang memang mengembalikan JSON. */
export async function rawJsonRequest<T>(
    path: string,
    options: {
        method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
        data?: unknown;
        headers?: Record<string, string>;
        signal?: AbortSignal;
        csrfToken?: string;
    } = {},
): Promise<JsonEnvelope<T>> {
    const method = options.method ?? 'GET';
    const headers: Record<string, string> = {
        Accept: apiConfig.headers.accept,
        'X-Requested-With': apiConfig.headers.requestedWith,
        ...options.headers,
    };

    let body: BodyInit | undefined;
    if (options.data !== undefined) {
        if (options.data instanceof FormData) {
            body = options.data;
        } else {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(options.data);
        }
    }

    if (method !== 'GET' && options.csrfToken) {
        headers['X-CSRF-TOKEN'] = options.csrfToken;
    }

    const controller = new AbortController();
    const timeoutId = setTimeout(
        () => controller.abort(new DOMException('Timeout', 'TimeoutError')),
        apiConfig.timeoutMs,
    );
    const onAbort = () => controller.abort(options.signal?.reason);
    options.signal?.addEventListener('abort', onAbort, { once: true });

    try {
        const response = await fetch(resolveApiUrl(path), {
            method,
            headers,
            body,
            credentials: 'same-origin',
            signal: controller.signal,
        });

        let payload: unknown = null;
        const contentType = response.headers.get('content-type') ?? '';
        if (contentType.includes('application/json')) {
            try {
                payload = await response.json();
            } catch {
                payload = null;
            }
        }

        if (!response.ok) {
            throw normalizeJsonError({
                status: response.status,
                body: payload,
            });
        }

        return payload as JsonEnvelope<T>;
    } catch (error) {
        throw normalizeTransportError(error);
    } finally {
        clearTimeout(timeoutId);
        options.signal?.removeEventListener('abort', onAbort);
    }
}

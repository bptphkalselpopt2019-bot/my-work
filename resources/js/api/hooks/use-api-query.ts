import { usePage } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { reloadInertiaProps } from '../client';
import { readApiCache, writeApiCache } from '../cache';
import { ApiError, normalizeTransportError } from '../errors';
import { isEmptyData, statusFromData, type ApiStatus } from '../response';
import type { ApiFetcher } from '../types';

export type UseApiQueryOptions<TData, TParams> = {
    /** Key cache unik per modul, mis. 'opt.report.previousState'. */
    key: string;
    /** Fetcher dipakai untuk endpoint JSON. Tanpa fetcher, data diambil dari props Inertia. */
    fetcher?: ApiFetcher<TData, TParams>;
    params?: TParams;
    /** Props Inertia (boleh dotted path), dipakai bila fetcher tidak diberikan. */
    propsKey?: string;
    /** Daftar props untuk partial reload saat `refetch()`. */
    reloadOnly?: string[];
    enabled?: boolean;
    staleMs?: number;
    initialData?: TData;
};

type QueryState<TData> = {
    data: TData | undefined;
    status: ApiStatus;
    error: ApiError | null;
};

function readNested(source: Record<string, unknown>, path: string): unknown {
    return path.split('.').reduce<unknown>((current, segment) => {
        if (typeof current !== 'object' || current === null) return undefined;
        return (current as Record<string, unknown>)[segment];
    }, source);
}

/**
 * Query hook tanpa library tambahan.
 *
 * - Mode props (default): membaca `usePage().props`, refetch via partial reload.
 * - Mode fetcher: memanggil service JSON dengan CSRF + AbortSignal, cache ringan.
 */
export function useApiQuery<
    TData = unknown,
    TParams = Record<string, unknown>,
>({
    key,
    fetcher,
    params,
    propsKey,
    reloadOnly,
    enabled = true,
    staleMs = 30_000,
    initialData,
}: UseApiQueryOptions<TData, TParams>) {
    const page = usePage();
    const csrfToken = (page.props.csrf_token as string | undefined) ?? '';
    const serializedParams = useMemo(
        () => JSON.stringify(params ?? {}),
        [params],
    );
    const paramsRef = useRef(params);
    paramsRef.current = params;

    const cacheKey = `${key}:${serializedParams}`;
    const [state, setState] = useState<QueryState<TData>>(() => {
        const cached = fetcher
            ? readApiCache<TData>(cacheKey, staleMs)
            : undefined;
        const data = cached ?? initialData;
        return {
            data,
            status: data === undefined ? 'idle' : statusFromData(data),
            error: null,
        };
    });

    const abortRef = useRef<AbortController | null>(null);

    // Fetcher sering dibuat inline. Simpan di ref agar identitasnya tidak
    // memicu effect refetch tiap render, tetapi refetch tetap memakai versi
    // terbaru.
    const fetcherRef = useRef(fetcher);
    fetcherRef.current = fetcher;
    const hasFetcher = fetcher !== undefined;

    const execute = useCallback(
        async (force = false) => {
            const currentFetcher = fetcherRef.current;
            if (!currentFetcher) return;

            if (!force) {
                const cached = readApiCache<TData>(cacheKey, staleMs);
                if (cached !== undefined) {
                    setState({
                        data: cached,
                        status: statusFromData(cached),
                        error: null,
                    });
                    return;
                }
            }

            abortRef.current?.abort();
            const controller = new AbortController();
            abortRef.current = controller;

            setState((current) => ({
                ...current,
                status: 'loading',
                error: null,
            }));

            try {
                const data = await currentFetcher(
                    paramsRef.current as TParams,
                    { signal: controller.signal, csrfToken },
                );
                if (controller.signal.aborted) return;

                writeApiCache(cacheKey, data);
                setState({ data, status: statusFromData(data), error: null });
            } catch (cause) {
                if (controller.signal.aborted) return;
                const error = normalizeTransportError(cause);
                setState({ data: undefined, status: 'error', error });
            }
        },
        [cacheKey, csrfToken, staleMs],
    );

    useEffect(() => {
        if (!enabled || !hasFetcher) return;

        void execute();
        return () => abortRef.current?.abort();
    }, [enabled, execute, hasFetcher, serializedParams]);

    const propsData = propsKey
        ? (readNested(page.props as Record<string, unknown>, propsKey) as
              | TData
              | undefined)
        : undefined;

    const data = fetcher ? state.data : (propsData ?? initialData);
    const status = fetcher
        ? state.status
        : data === undefined
          ? 'idle'
          : statusFromData(data);

    const refetch = useCallback(() => {
        if (!fetcherRef.current && reloadOnly?.length) {
            reloadInertiaProps(reloadOnly);
            return;
        }
        void execute(true);
    }, [execute, reloadOnly]);

    return {
        data,
        status,
        error: fetcher ? state.error : null,
        isLoading: fetcher && state.status === 'loading',
        isEmpty: data !== undefined && isEmptyData(data),
        refetch,
    } as const;
}

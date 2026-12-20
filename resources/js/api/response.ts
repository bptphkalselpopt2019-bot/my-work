import { ApiError, type ApiErrorCode, normalizeTransportError } from './errors';
import type { InertiaErrorBag, MutationResult } from './types';

/** Status UI kanonik untuk semua modul. */
export type ApiStatus =
    | 'idle'
    | 'loading'
    | 'success'
    | 'empty'
    | 'validation'
    | 'unauthorized'
    | 'forbidden'
    | 'not_found'
    | 'server_error'
    | 'network_error'
    | 'error';

const CODE_TO_STATUS: Partial<Record<ApiErrorCode, ApiStatus>> = {
    validation: 'validation',
    unauthorized: 'unauthorized',
    session_expired: 'unauthorized',
    forbidden: 'forbidden',
    not_found: 'not_found',
    server_error: 'server_error',
    network_error: 'network_error',
    timeout: 'network_error',
};

export function statusFromError(error: unknown): ApiStatus {
    if (error instanceof ApiError) {
        return CODE_TO_STATUS[error.code] ?? 'error';
    }
    return 'error';
}

export function isEmptyData(data: unknown): boolean {
    if (data === null || data === undefined) return true;
    if (Array.isArray(data)) return data.length === 0;
    if (typeof data === 'object') {
        const record = data as Record<string, unknown>;
        if ('data' in record) return isEmptyData(record.data);
        if ('total' in record) return Number(record.total ?? 0) === 0;
        return Object.keys(record).length === 0;
    }
    return data === '';
}

export function statusFromData<T>(
    data: T,
): Extract<ApiStatus, 'success' | 'empty'> {
    return isEmptyData(data) ? 'empty' : 'success';
}

/** Ubah hasil mutation menjadi status + error bag untuk dipakai komponen. */
export function describeMutationResult(result: MutationResult): {
    status: ApiStatus;
    errors: InertiaErrorBag;
} {
    return result.ok
        ? { status: 'success', errors: {} }
        : { status: 'validation', errors: result.errors };
}

/** Jalankan operasi API dan kembalikan state, tanpa melempar ke UI. */
export async function captureApiState<T>(
    operation: () => Promise<T>,
): Promise<
    | { status: Extract<ApiStatus, 'success' | 'empty'>; data: T; error: null }
    | { status: ApiStatus; data: null; error: ApiError }
> {
    try {
        const data = await operation();
        return {
            status: statusFromData(data) as 'success' | 'empty',
            data,
            error: null,
        };
    } catch (cause) {
        const error = normalizeTransportError(cause);
        return { status: statusFromError(error), data: null, error };
    }
}

import type { AxiosErrorLike, InertiaErrorBag } from './types';

/** Kode error stabil yang dipetakan dari status HTTP / kondisi jaringan. */
export type ApiErrorCode =
    | 'validation'
    | 'unauthorized'
    | 'forbidden'
    | 'not_found'
    | 'conflict'
    | 'session_expired'
    | 'rate_limited'
    | 'server_error'
    | 'network_error'
    | 'timeout'
    | 'aborted'
    | 'unknown';

/** Error terpusat yang bisa dikonsumsi UI tanpa mengetahui detail transport. */
export class ApiError extends Error {
    readonly code: ApiErrorCode;
    readonly status: number | null;
    readonly fields: InertiaErrorBag;
    readonly details: unknown;

    constructor(options: {
        message: string;
        code: ApiErrorCode;
        status?: number | null;
        fields?: InertiaErrorBag;
        details?: unknown;
        cause?: unknown;
    }) {
        super(
            options.message,
            options.cause === undefined ? undefined : { cause: options.cause },
        );
        this.name = 'ApiError';
        this.code = options.code;
        this.status = options.status ?? null;
        this.fields = options.fields ?? {};
        this.details = options.details;
    }

    get isValidation(): boolean {
        return this.code === 'validation';
    }

    get isAuth(): boolean {
        return this.code === 'unauthorized' || this.code === 'session_expired';
    }
}

const STATUS_CODE: Record<number, ApiErrorCode> = {
    400: 'validation',
    401: 'unauthorized',
    403: 'forbidden',
    404: 'not_found',
    409: 'conflict',
    419: 'session_expired',
    422: 'validation',
    429: 'rate_limited',
};

/** Petakan status HTTP ke kode error kanonik. */
export function codeFromStatus(status: number): ApiErrorCode {
    return STATUS_CODE[status] ?? (status >= 500 ? 'server_error' : 'unknown');
}

const DEFAULT_MESSAGES: Record<ApiErrorCode, string> = {
    validation: 'Periksa kembali data yang Anda masukkan.',
    unauthorized: 'Anda perlu masuk untuk melanjutkan.',
    forbidden: 'Anda tidak memiliki izin untuk tindakan ini.',
    not_found: 'Data yang diminta tidak ditemukan.',
    conflict: 'Data bentrok dengan catatan yang sudah ada.',
    session_expired: 'Sesi Anda telah berakhir. Silakan masuk kembali.',
    rate_limited: 'Terlalu banyak permintaan. Silakan coba lagi nanti.',
    server_error: 'Terjadi gangguan pada server. Silakan coba lagi.',
    network_error: 'Koneksi jaringan tidak tersedia.',
    timeout: 'Permintaan Timeout. Silakan coba lagi.',
    aborted: 'Permintaan dibatalkan.',
    unknown: 'Terjadi kesalahan yang tidak diketahui.',
};

export function defaultMessageFor(code: ApiErrorCode): string {
    return DEFAULT_MESSAGES[code];
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null;
}

function extractFieldErrors(value: unknown): InertiaErrorBag {
    if (!isRecord(value)) return {};

    const fields: InertiaErrorBag = {};
    for (const [key, item] of Object.entries(value)) {
        if (typeof item === 'string') {
            fields[key] = item;
        } else if (Array.isArray(item) && item.length > 0) {
            fields[key] = String(item[0]);
        }
    }
    return fields;
}

/**
 * Normalisasi error fetch/axios-like menjadi ApiError.
 *
 * Field errors diambil dari `body.errors` atau `body.message` bila bentuknya
 * error bag; pesan diambil dari `body.message` bila string.
 */
export function normalizeJsonError(options: {
    status: number | null;
    body: unknown;
    cause?: unknown;
}): ApiError {
    const code =
        options.status === null
            ? 'network_error'
            : codeFromStatus(options.status);

    const body = isRecord(options.body) ? options.body : {};
    const fields = extractFieldErrors(body.errors);
    const message =
        typeof body.message === 'string' && body.message.trim()
            ? body.message
            : defaultMessageFor(code);

    return new ApiError({
        message,
        code,
        status: options.status,
        fields:
            Object.keys(fields).length > 0 ? fields : extractFieldErrors(body),
        details: options.body,
        cause: options.cause,
    });
}

/** Normalisasi error yang dilempar `fetch` (AbortError/TypeError). */
export function normalizeTransportError(error: unknown): ApiError {
    if (error instanceof ApiError) return error;

    const candidate = error as Partial<AxiosErrorLike> & { name?: string };
    const status =
        typeof candidate.status === 'number'
            ? candidate.status
            : typeof candidate.response?.status === 'number'
              ? candidate.response.status
              : null;

    if (status !== null) {
        return normalizeJsonError({
            status,
            body: candidate.response?.data ?? candidate.body,
            cause: error,
        });
    }

    const code: ApiErrorCode =
        candidate.name === 'AbortError' || candidate.name === 'TimeoutError'
            ? 'timeout'
            : 'network_error';

    return new ApiError({
        message: defaultMessageFor(code),
        code,
        cause: error,
    });
}

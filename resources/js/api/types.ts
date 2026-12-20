import type { RequestPayload, VisitHelperOptions } from '@inertiajs/core';

/** Error bag standar Inertia: field => pesan pertama. */
export type InertiaErrorBag = Record<string, string>;

/** Opsi request Inertia yang boleh diteruskan consumer (method/data diatur wrapper). */
export type InertiaRequestOptions<
    TData extends RequestPayload = RequestPayload,
> = Omit<VisitHelperOptions<TData>, 'onFinish'>;

/** Payload yang diterima client (objek biasa atau FormData). */
export type ApiPayload = Record<string, unknown> | FormData;

/** Hasil mutation yang siap dipakai UI. */
export type MutationResult<TData = unknown> =
    | { ok: true; data?: TData; errors?: never }
    | { ok: false; errors: InertiaErrorBag; data?: never };

/** Konteks yang disuntikkan hook ke service (CSRF dan pembatalan request). */
export type ApiRequestContext = {
    signal?: AbortSignal;
    csrfToken?: string;
};

/** Fungsi fetch yang dipakai `useApiQuery`. */
export type ApiFetcher<TData, TParams> = (
    params: TParams,
    context: ApiRequestContext,
) => Promise<TData>;

/** Respons JSON internal yang belum memakai envelope standar. */
export type JsonEnvelope<T> = T;

/** Bentuk minimal axios error untuk normalisasi (tanpa dependensi axios). */
export interface AxiosErrorLike {
    status?: number;
    name?: string;
    response?: {
        status: number;
        data?: unknown;
    };
    body?: unknown;
}

/**
 * Konfigurasi integrasi API Tahap 7.
 *
 * Aplikasi ini adalah monolit Laravel + Inertia: request bisnis dikirim melalui
 * Inertia router (same-origin, cookie session + CSRF). `VITE_API_BASE_URL`
 * disediakan hanya untuk kebutuhan konsumsi API eksternal di masa depan dan
 * dipakai oleh `rawJsonRequest`, bukan oleh request Inertia.
 */
type RuntimeEnv = Record<string, string | undefined>;

const metaEnv = (import.meta as ImportMeta & { env?: RuntimeEnv }).env ?? {};

const normalizedBaseUrl = (metaEnv.VITE_API_BASE_URL ?? '')
    .trim()
    .replace(/\/+$/, '');

const parsedTimeout = Number(metaEnv.VITE_API_TIMEOUT_MS ?? 15000);

export const apiConfig = {
    /** Kosong berarti same-origin (default untuk Inertia). */
    baseUrl: normalizedBaseUrl,
    timeoutMs:
        Number.isFinite(parsedTimeout) && parsedTimeout > 0
            ? parsedTimeout
            : 15000,
    mode: metaEnv.MODE ?? 'development',
    headers: {
        accept: 'application/json',
        requestedWith: 'XMLHttpRequest',
    },
    /** Props Inertia yang dipakai sebagai sumber data server state. */
    queryProps: {
        pagination: 'paginator',
        filters: 'filters',
        errors: 'errors',
    },
} as const;

/** Gabungkan base URL opsional dengan path relatif. */
export function resolveApiUrl(path: string): string {
    if (/^https?:\/\//i.test(path)) {
        return path;
    }

    if (!apiConfig.baseUrl) {
        return path;
    }

    return `${apiConfig.baseUrl}${path.startsWith('/') ? '' : '/'}${path}`;
}

type CacheEntry<T = unknown> = {
    data: T;
    storedAt: number;
};

/**
 * Cache client ringan untuk endpoint JSON internal.
 *
 * Tidak menggantikan Inertia props: props tetap sumber utama server state.
 * Cache ini hanya dipakai oleh `useApiQuery` bila service memakai `fetcher`.
 */
const store = new Map<string, CacheEntry>();

export function readApiCache<T>(key: string, staleMs: number): T | undefined {
    const entry = store.get(key);
    if (!entry) return undefined;

    if (Date.now() - entry.storedAt > staleMs) {
        store.delete(key);
        return undefined;
    }

    return entry.data as T;
}

export function writeApiCache<T>(key: string, data: T): void {
    store.set(key, { data, storedAt: Date.now() });
}

/** Invalidasi satu key atau seluruh key dengan prefix (mis. 'opt.'). */
export function invalidateApiCache(keyOrPrefix: string | string[]): void {
    const keys = Array.isArray(keyOrPrefix) ? keyOrPrefix : [keyOrPrefix];
    for (const key of keys) {
        if (store.has(key)) {
            store.delete(key);
            continue;
        }
        for (const existing of store.keys()) {
            if (existing.startsWith(key)) {
                store.delete(existing);
            }
        }
    }
}

export function clearApiCache(): void {
    store.clear();
}

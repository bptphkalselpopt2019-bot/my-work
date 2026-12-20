import { useCallback, useSyncExternalStore } from 'react';

type StoredValue = string;

const listeners = new Map<string, Set<() => void>>();

function emit(key: string) {
    listeners.get(key)?.forEach((listener) => listener());
}

function subscribe(key: string, listener: () => void) {
    const set = listeners.get(key) ?? new Set<() => void>();
    set.add(listener);
    listeners.set(key, set);
    return () => {
        set.delete(listener);
    };
}

function read(key: string, fallback: StoredValue): StoredValue {
    if (typeof window === 'undefined') return fallback;
    return window.localStorage.getItem(key) ?? fallback;
}

function write(key: string, value: StoredValue) {
    if (typeof window === 'undefined') return;
    window.localStorage.setItem(key, value);
    emit(key);
}

export function useStoredSetting(key: string, fallback: string) {
    const value = useSyncExternalStore(
        (listener) => subscribe(key, listener),
        () => read(key, fallback),
        () => fallback,
    );

    const setValue = useCallback(
        (next: string) => {
            write(key, next);
        },
        [key],
    );

    return [value, setValue] as const;
}

export function useStoredBooleanSetting(key: string, fallback: boolean) {
    const [value, setValue] = useStoredSetting(key, fallback ? 'true' : 'false');
    return [
        value === 'true',
        (next: boolean) => setValue(next ? 'true' : 'false'),
    ] as const;
}

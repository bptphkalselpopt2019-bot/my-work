import { useCallback, useEffect, useRef, useState } from 'react';

export type UseLocalStorageReturn<T> = [
    value: T,
    setValue: (value: T | ((current: T) => T)) => void,
    remove: () => void,
];

/**
 * State yang dipersistenkan ke localStorage. Aman untuk SSR/RSC dan
 * tetap sinkron bila kunci yang sama diubah tab lain.
 */
export function useLocalStorage<T>(
    key: string,
    initialValue: T,
): UseLocalStorageReturn<T> {
    const initialRef = useRef(initialValue);
    initialRef.current = initialValue;

    const read = useCallback((): T => {
        if (typeof window === 'undefined') {
            return initialRef.current;
        }

        try {
            const stored = window.localStorage.getItem(key);

            return stored === null
                ? initialRef.current
                : (JSON.parse(stored) as T);
        } catch {
            return initialRef.current;
        }
    }, [key]);

    const [value, setValue] = useState<T>(read);

    const set = useCallback(
        (next: T | ((current: T) => T)) => {
            setValue((current) => {
                const resolved =
                    typeof next === 'function'
                        ? (next as (current: T) => T)(current)
                        : next;

                try {
                    window.localStorage.setItem(key, JSON.stringify(resolved));
                } catch {
                    // Kuota penuh atau mode privat: state tetap berjalan.
                }

                return resolved;
            });
        },
        [key],
    );

    const remove = useCallback(() => {
        try {
            window.localStorage.removeItem(key);
        } catch {
            // Abaikan kegagalan penyimpanan seperti pada `set`.
        }
        setValue(initialRef.current);
    }, [key]);

    useEffect(() => {
        setValue(read());

        const onStorage = (event: StorageEvent) => {
            if (event.key !== key) {
                return;
            }

            if (event.newValue === null) {
                setValue(initialRef.current);

                return;
            }

            try {
                setValue(JSON.parse(event.newValue) as T);
            } catch {
                setValue(initialRef.current);
            }
        };

        window.addEventListener('storage', onStorage);

        return () => window.removeEventListener('storage', onStorage);
    }, [key, read]);

    return [value, set, remove];
}

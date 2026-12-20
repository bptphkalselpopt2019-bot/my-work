import { useCallback, useEffect, useMemo, useState } from 'react';

export type UseSelectionOptions<TKey> = {
    initialSelected?: Iterable<TKey>;
    /** Baris yang masih tersedia; kunci lama dibuang otomatis. */
    availableKeys?: readonly TKey[];
};

export type UseSelectionReturn<TKey> = {
    selectedKeys: TKey[];
    count: number;
    isSelected: (key: TKey) => boolean;
    toggle: (key: TKey) => void;
    toggleAll: (keys: readonly TKey[]) => void;
    clear: () => void;
};

/** Seleksi baris tabel lintas modul, berbasis kunci stabil. */
export function useSelection<TKey extends string | number>({
    initialSelected = [],
    availableKeys,
}: UseSelectionOptions<TKey> = {}): UseSelectionReturn<TKey> {
    const [selected, setSelected] = useState<Set<TKey>>(
        () => new Set(initialSelected),
    );

    useEffect(() => {
        if (!availableKeys) {
            return;
        }

        const allowed = new Set(availableKeys);

        setSelected((current) => {
            const next = new Set<TKey>();
            let changed = false;

            current.forEach((key) => {
                if (allowed.has(key)) {
                    next.add(key);
                } else {
                    changed = true;
                }
            });

            return changed ? next : current;
        });
    }, [availableKeys]);

    const toggle = useCallback((key: TKey) => {
        setSelected((current) => {
            const next = new Set(current);

            if (next.has(key)) {
                next.delete(key);
            } else {
                next.add(key);
            }

            return next;
        });
    }, []);

    const toggleAll = useCallback((keys: readonly TKey[]) => {
        setSelected((current) => {
            const allSelected = keys.every((key) => current.has(key));
            const next = new Set(current);

            keys.forEach((key) => {
                if (allSelected) {
                    next.delete(key);
                } else {
                    next.add(key);
                }
            });

            return next;
        });
    }, []);

    const clear = useCallback(() => setSelected(new Set<TKey>()), []);
    const isSelected = useCallback(
        (key: TKey) => selected.has(key),
        [selected],
    );
    const selectedKeys = useMemo(() => Array.from(selected), [selected]);

    return {
        selectedKeys,
        count: selected.size,
        isSelected,
        toggle,
        toggleAll,
        clear,
    };
}

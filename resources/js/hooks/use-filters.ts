import { useCallback, useMemo, useRef, useState } from 'react';

export type FilterValue = string | number | boolean | null | undefined;
export type FilterValues = Record<string, FilterValue>;

export type UseFiltersReturn<T extends FilterValues> = {
    filters: T;
    setFilter: <K extends keyof T>(key: K, value: T[K]) => void;
    setAll: (next: T | ((current: T) => T)) => void;
    reset: () => void;
    activeCount: number;
};

const emptyValues: FilterValue[] = ['', 'all', 'semua', null, undefined, false];

/** Kumpulan filter tabel dengan setter per kolom, reset, dan jumlah aktif. */
export function useFilters<T extends FilterValues>(
    initialFilters: T,
): UseFiltersReturn<T> {
    const initialRef = useRef(initialFilters);
    initialRef.current = initialFilters;

    const [filters, setFilters] = useState<T>(initialFilters);

    const setFilter = useCallback(<K extends keyof T>(key: K, value: T[K]) => {
        setFilters((current) => ({ ...current, [key]: value }));
    }, []);

    const reset = useCallback(() => {
        setFilters(initialRef.current);
    }, []);

    const activeCount = useMemo(
        () =>
            Object.values(filters).filter(
                (value) => !emptyValues.includes(value),
            ).length,
        [filters],
    );

    return {
        filters,
        setFilter,
        setAll: setFilters,
        reset,
        activeCount,
    };
}

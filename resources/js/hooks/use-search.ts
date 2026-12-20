import { useCallback, useEffect, useRef, useState } from 'react';
import { useDebounce } from '@/hooks/use-debounce';

export type UseSearchOptions = {
    initialValue?: string;
    debounceMs?: number;
    onChange?: (value: string) => void;
};

export type UseSearchReturn = {
    query: string;
    setQuery: (value: string) => void;
    clear: () => void;
    debouncedQuery: string;
    isDebouncing: boolean;
};

/**
 * State input pencarian + nilai yang sudah di-debounce.
 * Gunakan `query` untuk input terkontrol dan `debouncedQuery` untuk filter.
 */
export function useSearch({
    initialValue = '',
    debounceMs = 300,
    onChange,
}: UseSearchOptions = {}): UseSearchReturn {
    const [query, setQuery] = useState(initialValue);
    const debouncedQuery = useDebounce(query, debounceMs);
    const lastNotified = useRef(initialValue);

    useEffect(() => {
        if (debouncedQuery === lastNotified.current) {
            return;
        }

        lastNotified.current = debouncedQuery;
        onChange?.(debouncedQuery);
    }, [debouncedQuery, onChange]);

    const clear = useCallback(() => {
        setQuery('');
        lastNotified.current = '';
        onChange?.('');
    }, [onChange]);

    return {
        query,
        setQuery,
        clear,
        debouncedQuery,
        isDebouncing: query !== debouncedQuery,
    };
}

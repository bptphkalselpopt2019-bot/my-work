import { useCallback, useEffect, useState } from 'react';

export type UsePaginationOptions = {
    initialPage?: number;
    initialPerPage?: number;
    lastPage?: number;
};

export type UsePaginationReturn = {
    page: number;
    perPage: number;
    setPage: (page: number) => void;
    setPerPage: (perPage: number) => void;
    next: () => void;
    previous: () => void;
    canNext: boolean;
    canPrevious: boolean;
    reset: () => void;
};

/** Halaman + jumlah baris per halaman dengan batas halaman dari server. */
export function usePagination({
    initialPage = 1,
    initialPerPage = 10,
    lastPage,
}: UsePaginationOptions = {}): UsePaginationReturn {
    const [page, setPageState] = useState(Math.max(1, initialPage));
    const [perPage, setPerPageState] = useState(initialPerPage);

    useEffect(() => {
        setPageState(Math.max(1, initialPage));
    }, [initialPage]);

    useEffect(() => {
        if (lastPage !== undefined && page > lastPage) {
            setPageState(Math.max(1, lastPage));
        }
    }, [lastPage, page]);

    const setPage = useCallback(
        (next: number) => {
            const clamped = Math.max(
                1,
                lastPage === undefined ? next : Math.min(next, lastPage),
            );
            setPageState(clamped);
        },
        [lastPage],
    );

    const setPerPage = useCallback((next: number) => {
        setPerPageState(next);
        setPageState(1);
    }, []);

    const next = useCallback(() => setPage(page + 1), [page, setPage]);
    const previous = useCallback(() => setPage(page - 1), [page, setPage]);
    const reset = useCallback(() => {
        setPageState(Math.max(1, initialPage));
        setPerPageState(initialPerPage);
    }, [initialPage, initialPerPage]);

    return {
        page,
        perPage,
        setPage,
        setPerPage,
        next,
        previous,
        canNext: lastPage === undefined ? true : page < lastPage,
        canPrevious: page > 1,
        reset,
    };
}

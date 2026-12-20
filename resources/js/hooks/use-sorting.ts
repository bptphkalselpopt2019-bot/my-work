import { useCallback, useState } from 'react';

export type SortDirection = 'asc' | 'desc';

export type UseSortingOptions = {
    column?: string | null;
    direction?: SortDirection;
};

export type UseSortingReturn = {
    sortBy: string | null;
    direction: SortDirection;
    setSort: (column: string, direction?: SortDirection) => void;
    toggle: (column: string) => void;
    reset: () => void;
};

/** State sorting tabel. Klik kolom yang sama membalik arah, kolom baru mulai asc. */
export function useSorting({
    column = null,
    direction = 'asc',
}: UseSortingOptions = {}): UseSortingReturn {
    const initial = { column, direction };
    const [state, setState] = useState(initial);

    const setSort = useCallback(
        (nextColumn: string, nextDirection: SortDirection = 'asc') => {
            setState({ column: nextColumn, direction: nextDirection });
        },
        [],
    );

    const toggle = useCallback((nextColumn: string) => {
        setState((current) =>
            current.column === nextColumn
                ? {
                      column: nextColumn,
                      direction: current.direction === 'asc' ? 'desc' : 'asc',
                  }
                : { column: nextColumn, direction: 'asc' },
        );
    }, []);

    const reset = useCallback(() => setState(initial), [column, direction]);

    return {
        sortBy: state.column,
        direction: state.direction,
        setSort,
        toggle,
        reset,
    };
}

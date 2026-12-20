import { act } from 'react';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { renderHook } from '@/test/render-hook';
import { useFilters } from '@/hooks/use-filters';
import { usePagination } from '@/hooks/use-pagination';
import { useSearch } from '@/hooks/use-search';
import { useSelection } from '@/hooks/use-selection';
import { useSorting } from '@/hooks/use-sorting';

afterEach(() => vi.useRealTimers());

describe('useSearch', () => {
    it('mendefer callback sampai debounce selesai dan clear langsung diberitahu', async () => {
        vi.useFakeTimers();
        const onChange = vi.fn();
        const hook = renderHook(() => useSearch({ debounceMs: 200, onChange }));

        act(() => hook.result.current.setQuery('OPT'));
        expect(hook.result.current.query).toBe('OPT');
        expect(hook.result.current.debouncedQuery).toBe('');
        expect(hook.result.current.isDebouncing).toBe(true);
        expect(onChange).not.toHaveBeenCalled();

        await act(async () => {
            vi.advanceTimersByTime(200);
        });
        expect(hook.result.current.debouncedQuery).toBe('OPT');
        expect(onChange).toHaveBeenCalledTimes(1);
        expect(onChange).toHaveBeenCalledWith('OPT');

        act(() => hook.result.current.clear());
        expect(hook.result.current.query).toBe('');
        expect(onChange).toHaveBeenCalledTimes(2);
        expect(onChange).toHaveBeenLastCalledWith('');

        await act(async () => {
            vi.advanceTimersByTime(200);
        });
        expect(onChange).toHaveBeenCalledTimes(2);

        hook.unmount();
    });
});

describe('useFilters', () => {
    it('mengubah satu filter, mereset semua, dan menghitung filter aktif', () => {
        const initial = { search: '', status: '', year: '2026' };
        const hook = renderHook(() => useFilters(initial));

        act(() => hook.result.current.setFilter('status', 'draft'));
        expect(hook.result.current.filters.status).toBe('draft');
        expect(hook.result.current.activeCount).toBe(2);

        act(() =>
            hook.result.current.setAll((current) => ({
                ...current,
                search: 'ais',
            })),
        );
        expect(hook.result.current.filters.search).toBe('ais');
        expect(hook.result.current.activeCount).toBe(3);

        act(() => hook.result.current.reset());
        expect(hook.result.current.filters).toEqual(initial);
        expect(hook.result.current.activeCount).toBe(1);

        hook.unmount();
    });
});

describe('useSorting', () => {
    it('membalik arah pada kolom sama dan mulai asc pada kolom baru', () => {
        const hook = renderHook(() => useSorting());

        act(() => hook.result.current.toggle('title'));
        expect([
            hook.result.current.sortBy,
            hook.result.current.direction,
        ]).toEqual(['title', 'asc']);

        act(() => hook.result.current.toggle('title'));
        expect(hook.result.current.direction).toBe('desc');

        act(() => hook.result.current.toggle('code'));
        expect([
            hook.result.current.sortBy,
            hook.result.current.direction,
        ]).toEqual(['code', 'asc']);

        act(() => hook.result.current.setSort('code', 'desc'));
        expect(hook.result.current.direction).toBe('desc');

        act(() => hook.result.current.reset());
        expect([
            hook.result.current.sortBy,
            hook.result.current.direction,
        ]).toEqual([null, 'asc']);

        hook.unmount();
    });
});

describe('usePagination', () => {
    it('membatasi halaman dan mereset ke halaman pertama saat perPage berubah', () => {
        const hook = renderHook(() =>
            usePagination({ initialPage: 5, initialPerPage: 25, lastPage: 3 }),
        );

        expect(hook.result.current.page).toBe(3);
        expect(hook.result.current.canNext).toBe(false);
        expect(hook.result.current.canPrevious).toBe(true);

        act(() => hook.result.current.setPerPage(50));
        expect(hook.result.current.page).toBe(1);
        expect(hook.result.current.perPage).toBe(50);

        act(() => hook.result.current.next());
        expect(hook.result.current.page).toBe(2);

        act(() => hook.result.current.previous());
        expect(hook.result.current.page).toBe(1);

        act(() => hook.result.current.setPage(99));
        expect(hook.result.current.page).toBe(3);

        hook.unmount();
    });
});

describe('useSelection', () => {
    it('memilih, membatalkan, toggle semua, dan membuang kunci yang tidak tersedia', () => {
        const availableKeys = [1, 2, 3];
        const hook = renderHook(() =>
            useSelection({ initialSelected: [2, 99], availableKeys }),
        );

        expect(hook.result.current.selectedKeys).toEqual([2]);
        expect(hook.result.current.isSelected(2)).toBe(true);

        act(() => hook.result.current.toggle(3));
        expect(hook.result.current.selectedKeys).toEqual([2, 3]);

        act(() => hook.result.current.toggleAll(availableKeys));
        expect(
            [...hook.result.current.selectedKeys].sort((a, b) => a - b),
        ).toEqual([1, 2, 3]);

        act(() => hook.result.current.toggleAll(availableKeys));
        expect(hook.result.current.count).toBe(0);

        act(() => hook.result.current.toggle(1));
        act(() => hook.result.current.clear());
        expect(hook.result.current.count).toBe(0);

        hook.unmount();
    });
});

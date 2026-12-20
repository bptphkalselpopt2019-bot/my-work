import { act } from 'react';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { renderHook } from '@/test/render-hook';
import { useDebounce } from '@/hooks/use-debounce';
import { useDisclosure } from '@/hooks/use-disclosure';
import { useLocalStorage } from '@/hooks/use-local-storage';
import { useMediaQuery } from '@/hooks/use-media-query';
import { usePrevious } from '@/hooks/use-previous';
import { useToggle } from '@/hooks/use-toggle';

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
    localStorage.clear();
});

describe('useDebounce', () => {
    it('hanya menerima nilai terbaru setelah jeda berlalu', async () => {
        vi.useFakeTimers();
        const hook = renderHook(
            ({ value }: { value: string }) => useDebounce(value, 200),
            { value: 'awal' },
        );

        expect(hook.result.current).toBe('awal');

        hook.rerender({ value: 'berubah' });
        expect(hook.result.current).toBe('awal');

        await act(async () => {
            vi.advanceTimersByTime(199);
        });
        expect(hook.result.current).toBe('awal');

        await act(async () => {
            vi.advanceTimersByTime(1);
        });
        expect(hook.result.current).toBe('berubah');

        hook.unmount();
    });

    it('mengembalikan nilai langsung tanpa jeda', () => {
        const hook = renderHook(() => useDebounce('langsung', 0));

        expect(hook.result.current).toBe('langsung');
        hook.unmount();
    });
});

describe('useToggle dan useDisclosure', () => {
    it('useToggle membalik dan mengatur nilai eksplisit', () => {
        const hook = renderHook(() => useToggle(true));

        act(() => hook.result.current[1]());
        expect(hook.result.current[0]).toBe(false);

        act(() => hook.result.current[2](true));
        expect(hook.result.current[0]).toBe(true);
        hook.unmount();
    });

    it('useDisclosure menyediakan open/close/toggle yang stabil', () => {
        const hook = renderHook(() => useDisclosure());

        expect(hook.result.current.isOpen).toBe(false);
        act(() => hook.result.current.open());
        expect(hook.result.current.isOpen).toBe(true);
        act(() => hook.result.current.toggle());
        expect(hook.result.current.isOpen).toBe(false);
        act(() => hook.result.current.setIsOpen(true));
        expect(hook.result.current.isOpen).toBe(true);
        hook.unmount();
    });
});

describe('useLocalStorage', () => {
    it('menyimpan, menghapus, dan mengikuti perubahan tab lain', () => {
        const hook = renderHook(() => useLocalStorage('stage6-common', 'awal'));

        expect(hook.result.current[0]).toBe('awal');

        act(() => hook.result.current[1]('tersimpan'));
        expect(hook.result.current[0]).toBe('tersimpan');
        expect(JSON.parse(localStorage.getItem('stage6-common') ?? '""')).toBe(
            'tersimpan',
        );

        act(() => {
            window.dispatchEvent(
                new StorageEvent('storage', {
                    key: 'stage6-common',
                    newValue: JSON.stringify('dari-tab-lain'),
                }),
            );
        });
        expect(hook.result.current[0]).toBe('dari-tab-lain');

        act(() => hook.result.current[2]());
        expect(hook.result.current[0]).toBe('awal');
        expect(localStorage.getItem('stage6-common')).toBeNull();

        hook.unmount();
    });
});

describe('usePrevious', () => {
    it('menyimpan nilai render sebelumnya', () => {
        const hook = renderHook(
            ({ value }: { value: number }) => usePrevious(value),
            { value: 1 },
        );

        expect(hook.result.current).toBeUndefined();

        hook.rerender({ value: 2 });
        expect(hook.result.current).toBe(1);

        hook.unmount();
    });
});

describe('useMediaQuery', () => {
    it('berlangganan perubahan query dan membersihkan listener', () => {
        let matches = false;
        const listeners = new Set<() => void>();
        const removeEventListener = vi.fn(
            (_type: string, callback: EventListenerOrEventListenerObject) => {
                listeners.delete(callback as () => void);
            },
        );
        const mql = {
            get matches() {
                return matches;
            },
            media: '(min-width: 1024px)',
            addEventListener: vi.fn(
                (
                    _type: string,
                    callback: EventListenerOrEventListenerObject,
                ) => {
                    listeners.add(callback as () => void);
                },
            ),
            removeEventListener,
        } as unknown as MediaQueryList;

        window.matchMedia = vi.fn(() => mql);

        const hook = renderHook(() => useMediaQuery('(min-width: 1024px)'));
        expect(hook.result.current).toBe(false);

        act(() => {
            matches = true;
            listeners.forEach((callback) => callback());
        });
        expect(hook.result.current).toBe(true);

        hook.unmount();
        expect(removeEventListener).toHaveBeenCalled();
        expect(listeners.size).toBe(0);
    });
});

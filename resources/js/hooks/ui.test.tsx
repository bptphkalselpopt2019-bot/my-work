import { act } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import type { NotificationItem } from '@/types';
import { renderHook } from '@/test/render-hook';

const mocks = vi.hoisted(() => ({
    on: vi.fn((_event: string, _handler: (event: unknown) => void) => vi.fn()),
    post: vi.fn(),
    usePage: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    router: { on: mocks.on, post: mocks.post },
    usePage: mocks.usePage,
}));

import { useLoading } from '@/hooks/use-loading';
import { useModal } from '@/hooks/use-modal';
import { useNotification } from '@/hooks/use-notification';
import { toast } from '@/hooks/use-toast';

beforeEach(() => {
    mocks.on.mockClear();
    mocks.post.mockClear();
    mocks.usePage.mockReset();
});

describe('useLoading', () => {
    it('mencatat loading, error, dan hasil operasi async', async () => {
        const hook = renderHook(() => useLoading());
        let pending: Promise<string | undefined> | undefined;

        act(() => {
            pending = hook.result.current.run(async () => 'berhasil');
        });
        expect(hook.result.current.loading).toBe(true);

        await act(async () => {
            await pending;
        });
        expect(hook.result.current.loading).toBe(false);
        expect(hook.result.current.error).toBeNull();

        await act(async () => {
            await hook.result.current.run(async () => {
                throw new Error('gagal');
            });
        });
        expect(hook.result.current.error?.message).toBe('gagal');
        expect(hook.result.current.loading).toBe(false);

        act(() => hook.result.current.reset());
        expect(hook.result.current.error).toBeNull();

        hook.unmount();
    });

    it('tetap memperbarui state setelah siklus StrictMode', async () => {
        const hook = renderHook(() => useLoading(), undefined, {
            strict: true,
        });

        await act(async () => {
            await hook.result.current.run(async () => 'strict');
        });
        expect(hook.result.current.loading).toBe(false);
        expect(hook.result.current.error).toBeNull();

        hook.unmount();
    });

    it('tidak mengubah state setelah unmount', async () => {
        let resolve!: (value: string) => void;
        const operation = new Promise<string>((done) => {
            resolve = done;
        });
        const hook = renderHook(() => useLoading());
        let pending: Promise<string | undefined> | undefined;

        act(() => {
            pending = hook.result.current.run(() => operation);
        });
        hook.unmount();

        await act(async () => {
            resolve('selesai');
            await pending;
        });

        expect(hook.result.current.loading).toBe(true);
    });
});

describe('useModal', () => {
    it('membuka dialog dan menutupnya saat Inertia mulai navigasi', () => {
        const hook = renderHook(() => useModal());
        const stop = mocks.on.mock.results[0]?.value as
            | (() => void)
            | undefined;
        const beforeHandler = mocks.on.mock.calls[0]?.[1] as
            | (() => void)
            | undefined;

        expect(mocks.on).toHaveBeenCalledWith('before', expect.any(Function));

        act(() => hook.result.current.modalProps.onOpenChange(true));
        expect(hook.result.current.isOpen).toBe(true);
        expect(hook.result.current.modalProps.open).toBe(true);

        act(() => beforeHandler?.());
        expect(hook.result.current.isOpen).toBe(false);

        hook.unmount();
        expect(stop).toHaveBeenCalled();
    });
});

describe('useNotification', () => {
    const item = {
        id: 4,
        title: 'Info',
        message: 'Pesan',
        type: 'info',
        is_read: false,
        created_at: '2026-11-24 08:00:00',
    } as NotificationItem;

    it('membaca shared props dan mengirim aksi baca notifikasi', () => {
        mocks.usePage.mockReturnValue({
            props: { notifications: { items: [item], unread: 1 } },
        });

        const hook = renderHook(() => useNotification());
        expect(hook.result.current.items).toEqual([item]);
        expect(hook.result.current.unread).toBe(1);

        act(() => hook.result.current.markAllRead());
        expect(mocks.post).toHaveBeenCalledWith(
            '/notifikasi/baca-semua',
            undefined,
            { preserveScroll: true },
        );

        act(() => hook.result.current.markRead(4));
        expect(mocks.post).toHaveBeenCalledWith(
            '/notifikasi/4/baca',
            undefined,
            { preserveScroll: true },
        );

        hook.unmount();
    });
});

describe('useToast', () => {
    it('mengekspos toast Sonner tanpa sistem baru', () => {
        expect(typeof toast.success).toBe('function');
        expect(typeof toast.error).toBe('function');
    });
});

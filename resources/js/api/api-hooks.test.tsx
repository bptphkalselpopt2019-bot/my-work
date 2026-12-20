import { act } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { renderHook } from '@/test/render-hook';

const mocks = vi.hoisted(() => ({
    usePage: vi.fn(),
    reload: vi.fn(),
    visit: vi.fn(),
    toastSuccess: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    usePage: mocks.usePage,
    router: { reload: mocks.reload, visit: mocks.visit },
}));

vi.mock('@inertiajs/core', () => ({
    router: { reload: mocks.reload, visit: mocks.visit },
}));

vi.mock('@/hooks/use-toast', () => ({
    toast: { success: mocks.toastSuccess },
}));

import { clearApiCache, invalidateApiCache } from './cache';
import { useApiMutation, useApiQuery } from './hooks';

beforeEach(() => {
    clearApiCache();
    mocks.usePage.mockReset();
    mocks.usePage.mockReturnValue({ props: { csrf_token: 'token-123' } });
    mocks.reload.mockClear();
    mocks.visit.mockClear();
    mocks.toastSuccess.mockClear();
});

describe('useApiQuery', () => {
    it('mengambil data JSON dengan CSRF dari props', async () => {
        const fetcher = vi.fn(
            async (_params: { q: string }, context: { csrfToken?: string }) => {
                expect(context.csrfToken).toBe('token-123');
                return ['komoditas'];
            },
        );

        const hook = renderHook(() =>
            useApiQuery({
                key: 'test.query',
                fetcher,
                params: { q: 'komoditas' },
            }),
        );

        await act(async () => {
            await Promise.resolve();
        });

        expect(fetcher).toHaveBeenCalled();
        expect(hook.result.current.data).toEqual(['komoditas']);
        expect(hook.result.current.status).toBe('success');
        hook.unmount();
    });

    it('fetcher inline tidak memicu refetch berulang saat render ulang', async () => {
        const calls: number[] = [];
        const stableParams = { q: 'tetap' };

        const hook = renderHook(
            ({ tick }) =>
                useApiQuery({
                    key: 'test.inline-fetcher',
                    fetcher: async () => {
                        calls.push(tick);
                        return ['data'];
                    },
                    params: stableParams,
                }),
            { tick: 1 },
        );

        await act(async () => {
            await Promise.resolve();
        });

        expect(calls).toEqual([1]);

        invalidateApiCache('test.inline-fetcher');
        hook.rerender({ tick: 2 });
        await act(async () => {
            await Promise.resolve();
        });

        expect(calls).toEqual([1]);

        await act(async () => {
            hook.result.current.refetch();
        });

        expect(calls).toEqual([1, 2]);
        hook.unmount();
    });
});

describe('useApiMutation', () => {
    it('invalidasi props dan menampilkan toast saat berhasil', async () => {
        const mutation = vi.fn(async () => ({ ok: true as const }));

        const hook = renderHook(() =>
            useApiMutation({
                mutation,
                reloadOnly: ['auth'],
                successMessage: 'Tersimpan.',
            }),
        );

        await act(async () => {
            await hook.result.current.mutate(undefined);
        });

        expect(mocks.reload).toHaveBeenCalledWith(
            expect.objectContaining({ only: ['auth'] }),
        );
        expect(mocks.toastSuccess).toHaveBeenCalledWith('Tersimpan.');
        expect(hook.result.current.mutating).toBe(false);
        hook.unmount();
    });

    it('mengubah error bag menjadi state errors', async () => {
        const mutation = vi.fn(async () => ({
            ok: false as const,
            errors: { email: 'Email wajib diisi.' },
        }));

        const hook = renderHook(() => useApiMutation({ mutation }));

        await act(async () => {
            await hook.result.current.mutate(undefined);
        });

        expect(hook.result.current.errors.email).toBe('Email wajib diisi.');
        expect(hook.result.current.error?.code).toBe('validation');
        hook.unmount();
    });
});

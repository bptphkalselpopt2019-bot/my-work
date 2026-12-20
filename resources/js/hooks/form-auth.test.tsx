import { act } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { renderHook } from '@/test/render-hook';

const authMocks = vi.hoisted(() => ({
    usePage: vi.fn(),
    routerOn: vi.fn((_event: string, _handler: (event: unknown) => void) =>
        vi.fn(),
    ),
}));

vi.mock('@inertiajs/react', () => ({
    usePage: authMocks.usePage,
    router: { on: authMocks.routerOn },
}));

import { useAuth } from '@/hooks/use-auth';
import { usePermission } from '@/hooks/use-permission';
import { useUnsavedChangesGuard } from '@/hooks/use-unsaved-changes-guard';

beforeEach(() => authMocks.usePage.mockReset());

describe('useAuth dan usePermission', () => {
    it('memberi hak penuh kepada admin', () => {
        authMocks.usePage.mockReturnValue({
            props: {
                auth: {
                    user: { id: 1, role: 'admin' },
                    modules: ['iso'],
                    iso_position: null,
                },
            },
        });

        const auth = renderHook(() => useAuth());
        const permission = renderHook(() => usePermission());

        expect(auth.result.current.isAuthenticated).toBe(true);
        expect(auth.result.current.isAdmin).toBe(true);
        expect(permission.result.current.hasModule('brigade')).toBe(true);
        expect(permission.result.current.canVerifyReports).toBe(true);
        expect(permission.result.current.hasRole('admin')).toBe(true);

        auth.unmount();
        permission.unmount();
    });

    it('mengikuti modul, posisi ISO, dan flag petugas', () => {
        authMocks.usePage.mockReturnValue({
            props: {
                auth: {
                    user: { id: 2, role: 'petugas', can_verify_reports: false },
                    modules: ['reporting'],
                    iso_position: 'pelayanan_konsumen',
                },
            },
        });

        const permission = renderHook(() => usePermission());
        expect(permission.result.current.hasModule('reporting')).toBe(true);
        expect(permission.result.current.hasModule('iso')).toBe(false);
        expect(permission.result.current.canVerifyReports).toBe(false);
        expect(
            permission.result.current.hasIsoPosition('pelayanan_konsumen'),
        ).toBe(true);
        permission.unmount();
    });

    it('aman pada halaman publik tanpa user', () => {
        authMocks.usePage.mockReturnValue({
            props: { auth: { user: null, modules: [], iso_position: null } },
        });

        const auth = renderHook(() => useAuth());
        const permission = renderHook(() => usePermission());

        expect(auth.result.current.isAuthenticated).toBe(false);
        expect(auth.result.current.user).toBeNull();
        expect(permission.result.current.hasModule('iso')).toBe(false);
        expect(permission.result.current.hasIsoPosition('admin')).toBe(false);

        auth.unmount();
        permission.unmount();
    });
});

describe('useUnsavedChangesGuard', () => {
    it('mencegah navigasi saat dirty dan bisa dilewati saat submit', () => {
        authMocks.routerOn.mockClear();
        const removeSpy = vi.spyOn(window, 'removeEventListener');
        const addSpy = vi.spyOn(window, 'addEventListener');
        const confirmSpy = vi
            .spyOn(window, 'confirm')
            .mockImplementation(() => false);

        const hook = renderHook(() => useUnsavedChangesGuard(true));
        const stop = authMocks.routerOn.mock.results[0]?.value as
            | (() => void)
            | undefined;
        const beforeHandler = authMocks.routerOn.mock.calls[0]?.[1] as
            | ((event: { preventDefault: () => void }) => void)
            | undefined;

        expect(authMocks.routerOn).toHaveBeenCalledWith(
            'before',
            expect.any(Function),
        );
        expect(addSpy).toHaveBeenCalledWith(
            'beforeunload',
            expect.any(Function),
        );

        const blocked = { preventDefault: vi.fn() };
        act(() => beforeHandler?.(blocked));
        expect(confirmSpy).toHaveBeenCalled();
        expect(blocked.preventDefault).toHaveBeenCalled();

        const allowed = { preventDefault: vi.fn() };
        act(() => hook.result.current.allowNext());
        act(() => beforeHandler?.(allowed));
        expect(allowed.preventDefault).not.toHaveBeenCalled();

        const unload = new Event('beforeunload', { cancelable: true });
        act(() => {
            window.dispatchEvent(unload);
        });
        expect(unload.defaultPrevented).toBe(true);

        hook.unmount();
        expect(removeSpy).toHaveBeenCalledWith(
            'beforeunload',
            expect.any(Function),
        );
        expect(stop).toHaveBeenCalled();

        addSpy.mockRestore();
        removeSpy.mockRestore();
        confirmSpy.mockRestore();
    });

    it('tidak memasang pengaman saat form bersih', () => {
        authMocks.routerOn.mockClear();
        const hook = renderHook(() => useUnsavedChangesGuard(false));

        expect(authMocks.routerOn).toHaveBeenCalledTimes(1);
        const beforeHandler = authMocks.routerOn.mock.calls[0]?.[1] as
            | ((event: { preventDefault: () => void }) => void)
            | undefined;
        const event = { preventDefault: vi.fn() };

        act(() => beforeHandler?.(event));
        expect(event.preventDefault).not.toHaveBeenCalled();

        hook.unmount();
    });
});

import { usePage } from '@inertiajs/react';
import type { User } from '@/types/auth';

export type UseAuthReturn = {
    user: User | null;
    modules: string[];
    isoPosition: string | null;
    isAuthenticated: boolean;
    isAdmin: boolean;
    isPetugas: boolean;
    roleSlugs: string[];
    isSuperAdmin: boolean;
};

/**
 * Pembaca data auth dari shared props Inertia.
 * Hanya untuk tampilan: otorisasi tetap dilakukan middleware/Gate Laravel.
 */
export function useAuth(): UseAuthReturn {
    const { auth } = usePage().props;
    const user = auth?.user ?? null;

    return {
        user,
        modules: auth?.modules ?? [],
        isoPosition: auth?.iso_position ?? null,
        isAuthenticated: user !== null,
        isAdmin: user?.role === 'admin',
        isPetugas: user?.role === 'petugas',
        roleSlugs: auth?.role_slugs ?? [],
        isSuperAdmin: Boolean(auth?.is_super_admin),
    };
}

import { useAuth } from '@/hooks/use-auth';
import type { User } from '@/types/auth';

export type UsePermissionReturn = {
    hasRole: (role: User['role']) => boolean;
    hasModule: (module: string) => boolean;
    canVerifyReports: boolean;
    hasIsoPosition: (...positions: string[]) => boolean;
    hasRoleSlug: (slug: string) => boolean;
};

/**
 * Pemeriksaan hak akses sisi klien untuk menyembunyikan UI.
 * Bukan pengamanan: backend Laravel tetap menjadi sumber keputusan.
 */
export function usePermission(): UsePermissionReturn {
    const { user, modules, isoPosition, isAdmin, roleSlugs } = useAuth();

    return {
        hasRole: (role) => user?.role === role,
        hasModule: (module) => isAdmin || modules.includes(module),
        canVerifyReports: isAdmin || Boolean(user?.can_verify_reports),
        hasIsoPosition: (...positions) =>
            isoPosition !== null && positions.includes(isoPosition),
        hasRoleSlug: (slug) => roleSlugs.includes(slug),
    };
}

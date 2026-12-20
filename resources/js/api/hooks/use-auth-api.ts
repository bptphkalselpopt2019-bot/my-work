import { useCallback } from 'react';
import { useAuth } from '@/hooks/use-auth';
import {
    authService,
    type LoginPayload,
    type PasswordPayload,
} from '../services';
import { useApiMutation } from './use-api-mutation';

/**
 * Auth API hook. Tidak menyimpan kredensial/token: sesi dijaga Laravel
 * melalui cookie + CSRF; profil dibaca dari shared props Inertia.
 */
export function useAuthApi() {
    const auth = useAuth();

    const loginMutation = useApiMutation({
        mutation: useCallback(
            (payload: LoginPayload) => authService.login(payload),
            [],
        ),
        reloadOnly: ['auth', 'notifications'],
        successMessage: 'Selamat datang kembali.',
    });

    const logoutMutation = useApiMutation({
        mutation: useCallback(() => authService.logout(), []),
        reloadOnly: ['auth', 'notifications'],
    });

    const profileMutation = useApiMutation({
        mutation: useCallback(
            (payload: Record<string, unknown>) =>
                authService.updateProfile(payload),
            [],
        ),
        reloadOnly: ['auth'],
        successMessage: 'Profil berhasil diperbarui.',
    });

    const passwordMutation = useApiMutation({
        mutation: useCallback(
            (payload: PasswordPayload) => authService.updatePassword(payload),
            [],
        ),
        successMessage: 'Kata sandi berhasil diperbarui.',
    });

    return {
        ...auth,
        login: loginMutation.mutate,
        logout: logoutMutation.mutate,
        updateProfile: profileMutation.mutate,
        updatePassword: passwordMutation.mutate,
        loggingIn: loginMutation.mutating,
        loggingOut: logoutMutation.mutating,
        loginErrors: loginMutation.errors,
        profileErrors: profileMutation.errors,
    } as const;
}

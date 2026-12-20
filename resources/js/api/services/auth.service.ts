import { authEndpoints } from '../endpoints';
import type { ApiRequestContext, InertiaRequestOptions } from '../types';
import { apiGet, apiGetJson, apiMutate } from './shared';

export type LoginPayload = {
    email: string;
    password: string;
    remember?: boolean;
};

export type PasswordPayload = {
    current_password?: string;
    password?: string;
    password_confirmation?: string;
};

/**
 * Autentikasi memakai sesi Fortify + CSRF (bukan bearer token).
 * Kredensial tidak pernah disimpan oleh lapisan API.
 */
export const authService = {
    session: (options?: InertiaRequestOptions) =>
        apiGet(authEndpoints.profile.edit, options),

    login: (payload: LoginPayload, options?: InertiaRequestOptions) =>
        apiMutate(authEndpoints.login, { ...payload }, options),

    logout: (options?: InertiaRequestOptions) =>
        apiMutate(authEndpoints.logout, undefined, options),

    profile: (options?: InertiaRequestOptions) =>
        apiGet(authEndpoints.profile.edit, options),

    updateProfile: (
        payload: Record<string, unknown>,
        options?: InertiaRequestOptions,
    ) => apiMutate(authEndpoints.profile.update, payload, options),

    deleteProfile: (
        payload: { password: string },
        options?: InertiaRequestOptions,
    ) => apiMutate(authEndpoints.profile.destroy, payload, options),

    requestPasswordReset: (
        payload: { email: string },
        options?: InertiaRequestOptions,
    ) => apiMutate(authEndpoints.password.request, payload, options),

    resetPassword: (
        token: string,
        payload: {
            email: string;
            password: string;
            password_confirmation: string;
        },
        options?: InertiaRequestOptions,
    ) => apiMutate(authEndpoints.password.reset(token), payload, options),

    updatePassword: (
        payload: PasswordPayload,
        options?: InertiaRequestOptions,
    ) => apiMutate(authEndpoints.password.update, payload, options),

    confirmPassword: (
        payload: { password: string },
        options?: InertiaRequestOptions,
    ) => apiMutate(authEndpoints.password.confirm, payload, options),

    twoFactor: {
        login: (payload: { code: string }, options?: InertiaRequestOptions) =>
            apiMutate(authEndpoints.twoFactor.login, payload, options),
        enable: (options?: InertiaRequestOptions) =>
            apiMutate(authEndpoints.twoFactor.enable, undefined, options),
        confirm: (payload: { code: string }, options?: InertiaRequestOptions) =>
            apiMutate(authEndpoints.twoFactor.confirm, payload, options),
        disable: (options?: InertiaRequestOptions) =>
            apiMutate(authEndpoints.twoFactor.disable, undefined, options),
    },

    passkey: {
        /** Endpoint passkey mengembalikan JSON, bukan halaman Inertia. */
        registrationOptions: (context?: ApiRequestContext) =>
            apiGetJson(
                authEndpoints.passkey.registrationOptions.url(),
                context,
            ),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(authEndpoints.passkey.store, payload, options),
        destroy: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(authEndpoints.passkey.destroy(id), undefined, options),
    },

    wellKnown: {
        passkeys: (context?: ApiRequestContext) =>
            apiGetJson(authEndpoints.wellKnown.passkeys.url(), context),
    },
} as const;

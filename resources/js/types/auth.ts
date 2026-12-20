export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    role: 'admin' | 'petugas';
    nip?: string | null;
    phone?: string | null;
    kabupaten?: string | null;
    kecamatan?: string | null;
    desa?: string | null;
    kelompok_tani?: string | null;
    is_active?: boolean;
    must_change_password?: boolean;
    [key: string]: unknown;
};

export type AuthorizationContext = {
    rbac_enabled: boolean;
    rbac_enforce: boolean;
    sbac_enabled: boolean;
    legacy_fallback: boolean;
};

export type Auth = {
    user: User;
    iso_position: string | null;
    modules: string[];
    role_slugs?: string[];
    is_super_admin?: boolean;
    authorization?: AuthorizationContext;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};

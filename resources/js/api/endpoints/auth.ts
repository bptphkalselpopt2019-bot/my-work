import { logout } from '@/routes';
import login from '@/routes/login';
import password from '@/routes/password';
import profile from '@/routes/profile';
import twoFactor from '@/routes/two-factor';
import passkey from '@/routes/passkey';
import wellKnown from '@/routes/well-known';

/** Endpoint autentikasi yang benar-benar terdaftar (Fortify + passkey). */
export const authEndpoints = {
    login: login.store,
    logout,
    profile: {
        edit: profile.edit,
        update: profile.update,
        destroy: profile.destroy,
    },
    password: {
        request: password.request,
        reset: password.reset,
        update: password.update,
        confirm: password.confirm,
    },
    twoFactor: {
        login: twoFactor.login,
        enable: twoFactor.enable,
        confirm: twoFactor.confirm,
        disable: twoFactor.disable,
    },
    passkey: {
        loginOptions: passkey.loginOptions,
        login: passkey.login,
        registrationOptions: passkey.registrationOptions,
        store: passkey.store,
        destroy: passkey.destroy,
    },
    wellKnown: {
        passkeys: wellKnown.passkeys,
    },
} as const;

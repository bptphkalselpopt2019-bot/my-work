import verification from '@/routes/verification';

/**
 * Endpoint verifikasi permohonan bantuan (VerificationController).
 * Helper email verification Fortify sengaja tidak dipetakan di sini.
 */
export const verificationEndpoints = {
    list: verification.index,
    show: verification.show,
    begin: verification.begin,
    approve: verification.approve,
    prepare: verification.prepare,
    reject: verification.reject,
    revision: verification.revision,
} as const;

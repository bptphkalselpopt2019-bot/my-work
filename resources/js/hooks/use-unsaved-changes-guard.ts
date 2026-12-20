import { router } from '@inertiajs/react';
import { useCallback, useEffect, useRef } from 'react';

export type UseUnsavedChangesGuardOptions = {
    message?: string;
};

export type UseUnsavedChangesGuardReturn = {
    /** Panggil sebelum submit agar navigasi penyimpanan tidak dikonfirmasi. */
    allowNext: () => void;
};

const defaultMessage =
    'Perubahan belum disimpan. Yakin ingin meninggalkan halaman ini?';

/**
 * Melindungi form dari navigasi Inertia maupun reload/close browser
 * saat `isDirty` (mis. `form.isDirty` dari Inertia `useForm`) bernilai true.
 */
export function useUnsavedChangesGuard(
    isDirty: boolean,
    { message = defaultMessage }: UseUnsavedChangesGuardOptions = {},
): UseUnsavedChangesGuardReturn {
    const bypass = useRef(false);

    const allowNext = useCallback(() => {
        bypass.current = true;
    }, []);

    useEffect(() => {
        const onBeforeUnload = (event: BeforeUnloadEvent) => {
            if (!isDirty) {
                return;
            }

            event.preventDefault();
            event.returnValue = '';
        };

        const stop = router.on('before', (event) => {
            if (!isDirty) {
                return;
            }

            if (bypass.current) {
                bypass.current = false;

                return;
            }

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });

        window.addEventListener('beforeunload', onBeforeUnload);

        return () => {
            window.removeEventListener('beforeunload', onBeforeUnload);
            stop();
        };
    }, [isDirty, message]);

    return { allowNext };
}

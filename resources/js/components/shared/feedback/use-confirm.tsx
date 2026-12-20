import { useCallback, useEffect, useRef, useState } from 'react';
import {
    ConfirmDialog,
    type ConfirmOptions,
} from '@/components/shared/feedback/confirm-dialog';

type Pending = ConfirmOptions & {
    resolve: (value: boolean) => void;
};

/**
 * Konfirmasi berbasis dialog dengan API async, sehingga migrasi dari
 * confirmAction() cukup mengganti `if (confirmAction(...))` dengan
 * `if (await confirm({ ... }))` dan merender `{dialog}`.
 */
export function useConfirm() {
    const [pending, setPending] = useState<Pending | null>(null);
    const pendingRef = useRef<Pending | null>(null);

    useEffect(
        () => () => {
            pendingRef.current?.resolve(false);
            pendingRef.current = null;
        },
        [],
    );

    const confirm = useCallback((options: ConfirmOptions): Promise<boolean> => {
        return new Promise((resolve) => {
            const request: Pending = { ...options, resolve };
            pendingRef.current = request;
            setPending(request);
        });
    }, []);

    const close = useCallback((result: boolean) => {
        const request = pendingRef.current;
        pendingRef.current = null;
        setPending(null);
        request?.resolve(result);
    }, []);

    const dialog = (
        <ConfirmDialog
            open={pending !== null}
            onOpenChange={(open) => {
                if (!open) {
                    close(false);
                }
            }}
            title={pending?.title}
            message={pending?.message ?? ''}
            confirmLabel={pending?.confirmLabel}
            cancelLabel={pending?.cancelLabel}
            variant={pending?.variant}
            onConfirm={() => close(true)}
        />
    );

    return { confirm, dialog };
}

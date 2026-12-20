import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import {
    useDisclosure,
    type UseDisclosureReturn,
} from '@/hooks/use-disclosure';

export type UseModalReturn = UseDisclosureReturn & {
    modalProps: {
        open: boolean;
        onOpenChange: (open: boolean) => void;
    };
};

/**
 * Dialog/sheet yang otomatis tertutup saat Inertia mulai navigasi.
 * Api `modalProps` bisa langsung disebar ke komponen `Modal`/`Dialog`.
 */
export function useModal(initialOpen = false): UseModalReturn {
    const disclosure = useDisclosure(initialOpen);

    useEffect(() => router.on('before', disclosure.close), [disclosure.close]);

    return {
        ...disclosure,
        modalProps: {
            open: disclosure.isOpen,
            onOpenChange: disclosure.setIsOpen,
        },
    };
}

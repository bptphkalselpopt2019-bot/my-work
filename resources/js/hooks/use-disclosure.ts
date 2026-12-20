import { useCallback, useState } from 'react';

export type UseDisclosureReturn = {
    isOpen: boolean;
    open: () => void;
    close: () => void;
    toggle: () => void;
    setIsOpen: (open: boolean) => void;
};

/** State buka/tutup untuk dialog, sheet, dropdown, dan panel serupa. */
export function useDisclosure(initialOpen = false): UseDisclosureReturn {
    const [isOpen, setIsOpen] = useState(initialOpen);

    const open = useCallback(() => setIsOpen(true), []);
    const close = useCallback(() => setIsOpen(false), []);
    const toggle = useCallback(() => setIsOpen((current) => !current), []);

    return { isOpen, open, close, toggle, setIsOpen };
}

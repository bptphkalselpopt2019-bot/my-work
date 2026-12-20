import { useCallback, useState } from 'react';

export type UseToggleReturn = [
    value: boolean,
    toggle: () => void,
    setValue: (value: boolean) => void,
];

/** State boolean kecil yang sering dipakai untuk ekspansi/flag lokal. */
export function useToggle(initialValue = false): UseToggleReturn {
    const [value, setValue] = useState(initialValue);

    const toggle = useCallback(() => setValue((current) => !current), []);
    const set = useCallback((next: boolean) => setValue(next), []);

    return [value, toggle, set];
}

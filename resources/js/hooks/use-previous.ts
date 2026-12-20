import { useEffect, useRef } from 'react';

/** Nilai prop/state pada render sebelumnya; berguna untuk diff dan animasi. */
export function usePrevious<T>(value: T): T | undefined {
    const ref = useRef<T | undefined>(undefined);

    useEffect(() => {
        ref.current = value;
    }, [value]);

    return ref.current;
}

import { useCallback, useEffect, useRef, useState } from 'react';

export type UseLoadingReturn = {
    loading: boolean;
    error: Error | null;
    run: <TResult>(
        operation: () => Promise<TResult>,
    ) => Promise<TResult | undefined>;
    reset: () => void;
};

/** Menjalankan operasi async dengan state loading/error dan aman saat unmount. */
export function useLoading(): UseLoadingReturn {
    const [state, setState] = useState<{
        loading: boolean;
        error: Error | null;
    }>({ loading: false, error: null });
    const mounted = useRef(true);

    useEffect(() => {
        mounted.current = true;

        return () => {
            mounted.current = false;
        };
    }, []);

    const run = useCallback(
        async <TResult>(operation: () => Promise<TResult>) => {
            setState({ loading: true, error: null });

            try {
                const result = await operation();

                if (mounted.current) {
                    setState({ loading: false, error: null });
                }

                return result;
            } catch (cause) {
                const error =
                    cause instanceof Error ? cause : new Error(String(cause));

                if (mounted.current) {
                    setState({ loading: false, error });
                }

                return undefined;
            }
        },
        [],
    );

    const reset = useCallback(() => {
        setState({ loading: false, error: null });
    }, []);

    return { loading: state.loading, error: state.error, run, reset };
}

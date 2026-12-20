import { usePage } from '@inertiajs/react';
import { useCallback, useState } from 'react';
import { toast } from '@/hooks/use-toast';
import { reloadInertiaProps } from '../client';
import { invalidateApiCache } from '../cache';
import { ApiError, normalizeTransportError } from '../errors';
import type {
    ApiRequestContext,
    InertiaErrorBag,
    MutationResult,
} from '../types';

export type UseApiMutationOptions<TVariables, TResult> = {
    mutation: (
        variables: TVariables,
        context?: ApiRequestContext,
    ) => Promise<TResult>;
    invalidateKeys?: string[];
    reloadOnly?: string[];
    successMessage?: string;
    onSuccess?: (result: TResult, variables: TVariables) => void;
    onError?: (error: ApiError, variables: TVariables) => void;
};

function isMutationResult(value: unknown): value is MutationResult {
    return typeof value === 'object' && value !== null && 'ok' in value;
}

/** Mutation hook dengan loading/error, invalidasi cache, partial reload, dan toast. */
export function useApiMutation<TVariables = void, TResult = MutationResult>({
    mutation,
    invalidateKeys = [],
    reloadOnly = [],
    successMessage,
    onSuccess,
    onError,
}: UseApiMutationOptions<TVariables, TResult>) {
    const csrfToken = (usePage().props.csrf_token as string | undefined) ?? '';
    const [mutating, setMutating] = useState(false);
    const [errors, setErrors] = useState<InertiaErrorBag>({});
    const [error, setError] = useState<ApiError | null>(null);

    const mutate = useCallback(
        async (variables: TVariables): Promise<MutationResult> => {
            setMutating(true);
            setErrors({});
            setError(null);

            try {
                const result = await mutation(variables, { csrfToken });

                if (isMutationResult(result) && !result.ok) {
                    setErrors(result.errors);
                    const failure = new ApiError({
                        message:
                            Object.values(result.errors)[0] ??
                            'Permintaan gagal.',
                        code: 'validation',
                        fields: result.errors,
                        status: 422,
                    });
                    setError(failure);
                    onError?.(failure, variables);
                    return result;
                }

                if (invalidateKeys.length) invalidateApiCache(invalidateKeys);
                if (reloadOnly.length) reloadInertiaProps(reloadOnly);
                if (successMessage) toast.success(successMessage);
                onSuccess?.(result, variables);

                return isMutationResult(result)
                    ? result
                    : { ok: true, data: result };
            } catch (cause) {
                const normalized = normalizeTransportError(cause);
                setError(normalized);
                setErrors(normalized.fields);
                onError?.(normalized, variables);
                return { ok: false, errors: normalized.fields };
            } finally {
                setMutating(false);
            }
        },
        [
            csrfToken,
            invalidateKeys,
            mutation,
            onError,
            onSuccess,
            reloadOnly,
            successMessage,
        ],
    );

    const reset = useCallback(() => {
        setErrors({});
        setError(null);
        setMutating(false);
    }, []);

    return { mutate, mutating, errors, error, reset } as const;
}

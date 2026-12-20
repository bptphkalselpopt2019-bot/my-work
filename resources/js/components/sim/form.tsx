import {
    cloneElement,
    isValidElement,
    useId,
    type ReactElement,
    type ReactNode,
} from 'react';
import { cn } from '@/lib/utils';

const fieldBaseClass =
    'flex w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs transition outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:border-danger aria-invalid:ring-danger/20 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-input/20';

export const inputClass = `${fieldBaseClass} h-9 py-1`;
export const textareaClass = `${fieldBaseClass} min-h-[80px] py-2`;

export function Field({
    label,
    htmlFor,
    error,
    hint,
    required,
    children,
    className,
}: {
    label: string;
    htmlFor?: string;
    error?: string;
    hint?: string;
    required?: boolean;
    children: ReactNode;
    className?: string;
}) {
    const generatedId = useId();
    const controlProps = isValidElement(children)
        ? (children.props as {
              id?: string;
              'aria-describedby'?: string;
              'aria-required'?: boolean | 'true' | 'false';
          })
        : null;
    const ariaRequired = required ? true : controlProps?.['aria-required'];
    const fieldId = controlProps?.id ?? htmlFor ?? generatedId;
    const hintId = `${fieldId}-hint`;
    const errorId = `${fieldId}-error`;
    const describedBy =
        [
            controlProps?.['aria-describedby'],
            hint && !error ? hintId : undefined,
            error ? errorId : undefined,
        ]
            .filter(Boolean)
            .join(' ') || undefined;

    const control = isValidElement(children)
        ? cloneElement(children as ReactElement<Record<string, unknown>>, {
              id: fieldId,
              ...(ariaRequired !== undefined
                  ? { 'aria-required': ariaRequired }
                  : {}),
              ...(describedBy ? { 'aria-describedby': describedBy } : {}),
              ...(error ? { 'aria-invalid': true } : {}),
          })
        : children;

    return (
        <div className={cn('space-y-1.5', className)}>
            <label
                htmlFor={fieldId}
                className="flex items-center gap-1 text-xs font-semibold text-foreground"
            >
                {label}
                {required && <span className="text-danger">*</span>}
            </label>
            {control}
            {hint && !error && (
                <p id={hintId} className="text-[11px] text-muted-foreground">
                    {hint}
                </p>
            )}
            {error && (
                <p
                    id={errorId}
                    className="text-[11px] font-medium text-danger"
                >
                    {error}
                </p>
            )}
        </div>
    );
}

export function NativeSelect({
    className,
    children,
    ...props
}: React.SelectHTMLAttributes<HTMLSelectElement>) {
    return (
        <select
            className={cn(inputClass, 'appearance-none pr-8', className)}
            {...props}
        >
            {children}
        </select>
    );
}

export function NativeTextarea({
    className,
    ...props
}: React.TextareaHTMLAttributes<HTMLTextAreaElement>) {
    return <textarea className={cn(textareaClass, className)} {...props} />;
}

export function SummaryRow({
    label,
    value,
    strong,
}: {
    label: string;
    value: ReactNode;
    strong?: boolean;
}) {
    return (
        <div
            className={cn(
                'flex items-center justify-between gap-4 border-b border-border/60 py-2 text-sm last:border-0',
                strong && 'font-semibold',
            )}
        >
            <span className="text-muted-foreground">{label}</span>
            <span className="text-right">{value}</span>
        </div>
    );
}

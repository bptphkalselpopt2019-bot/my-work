import { forwardRef, type InputHTMLAttributes } from 'react';
import { inputClass } from '@/components/sim/form';
import { cn } from '@/lib/utils';

export type DatePickerProps = Omit<
    InputHTMLAttributes<HTMLInputElement>,
    'type'
> & {
    error?: string;
};

/** Input tanggal native dengan gaya konsisten (tanpa dependency kalender baru). */
export const DatePicker = forwardRef<HTMLInputElement, DatePickerProps>(
    ({ className, error, ...props }, ref) => (
        <input
            ref={ref}
            type="date"
            aria-invalid={error ? true : undefined}
            className={cn(
                inputClass,
                error &&
                    'border-rose-500 focus-visible:border-rose-500 focus-visible:ring-rose-500/20',
                className,
            )}
            {...props}
        />
    ),
);

DatePicker.displayName = 'DatePicker';

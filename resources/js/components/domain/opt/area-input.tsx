import { Field, inputClass } from '@/components/sim/form';
import { cn } from '@/lib/utils';

export type AreaInputProps = {
    label: string;
    value: string;
    onChange?: (value: string) => void;
    readOnly?: boolean;
    disabled?: boolean;
    unit?: string;
    error?: string;
    className?: string;
};

/** Input luas numerik desimal dengan satuan di sebelah kanan. */
export function AreaInput({
    label,
    value,
    onChange,
    readOnly = false,
    disabled = false,
    unit = 'Ha',
    error,
    className,
}: AreaInputProps) {
    return (
        <Field label={label} error={error}>
            <div className="relative">
                <input
                    type="number"
                    min="0"
                    step="0.01"
                    inputMode="decimal"
                    className={cn(inputClass, 'pr-12', className)}
                    value={value}
                    readOnly={readOnly}
                    disabled={disabled}
                    onChange={(event) => onChange?.(event.target.value)}
                />
                <span className="absolute inset-y-0 right-3 flex items-center text-[11px] text-muted-foreground">
                    {unit}
                </span>
            </div>
        </Field>
    );
}

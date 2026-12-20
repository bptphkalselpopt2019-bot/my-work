import { Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { inputClass } from '@/components/sim/form';
import { cn } from '@/lib/utils';

export type SearchFilterProps = {
    value: string;
    onChange: (value: string) => void;
    placeholder?: string;
    debounceMs?: number;
    disabled?: boolean;
    className?: string;
    inputClassName?: string;
    'aria-label'?: string;
};

/** Kolom pencarian dengan ikon, tombol hapus, dan debounce opsional. */
export function SearchFilter({
    value,
    onChange,
    placeholder = 'Cari...',
    debounceMs = 0,
    disabled = false,
    className,
    inputClassName,
    'aria-label': ariaLabel = 'Cari',
}: SearchFilterProps) {
    const [text, setText] = useState(value);
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

    useEffect(() => {
        setText(value);
    }, [value]);

    useEffect(
        () => () => {
            if (timer.current) {
                clearTimeout(timer.current);
            }
        },
        [],
    );

    const change = (next: string) => {
        setText(next);
        if (timer.current) {
            clearTimeout(timer.current);
        }

        if (!debounceMs) {
            onChange(next);
            return;
        }

        timer.current = setTimeout(() => onChange(next), debounceMs);
    };

    return (
        <div className={cn('relative w-full sm:max-w-xs', className)}>
            <Search className="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground" />
            <input
                type="search"
                value={text}
                disabled={disabled}
                placeholder={placeholder}
                aria-label={ariaLabel}
                onChange={(event) => change(event.target.value)}
                className={cn(inputClass, 'pl-9 pr-9', inputClassName)}
            />
            {text && (
                <button
                    type="button"
                    onClick={() => change('')}
                    className="absolute top-1/2 right-2 -translate-y-1/2 rounded p-1 text-muted-foreground transition hover:text-foreground"
                    aria-label="Hapus pencarian"
                >
                    <X className="size-3.5" />
                </button>
            )}
        </div>
    );
}

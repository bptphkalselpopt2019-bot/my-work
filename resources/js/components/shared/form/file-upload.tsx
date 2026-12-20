import { UploadCloud, X } from 'lucide-react';
import {
    forwardRef,
    useRef,
    type InputHTMLAttributes,
    type MutableRefObject,
} from 'react';
import { cn } from '@/lib/utils';

export type FileUploadProps = Omit<
    InputHTMLAttributes<HTMLInputElement>,
    'type' | 'value' | 'onChange' | 'children'
> & {
    onChange?: (event: React.ChangeEvent<HTMLInputElement>) => void;
    label?: string;
    hint?: string;
    error?: string;
    maxSizeMB?: number;
    selectedName?: string;
    onClear?: () => void;
};

/** Area unggah berkas dengan input native yang tetap dapat diakses. */
export const FileUpload = forwardRef<HTMLInputElement, FileUploadProps>(
    function FileUpload(
        {
            onChange,
            label = 'Pilih berkas',
            hint,
            error,
            maxSizeMB,
            selectedName,
            onClear,
            className,
            disabled,
            ...props
        },
        forwardedRef,
    ) {
        const inputRef = useRef<HTMLInputElement | null>(null);
        const description = [hint, maxSizeMB ? `Maks. ${maxSizeMB} MB` : null]
            .filter(Boolean)
            .join(' · ');

        const setRefs = (node: HTMLInputElement | null) => {
            inputRef.current = node;

            if (typeof forwardedRef === 'function') {
                forwardedRef(node);
            } else if (forwardedRef) {
                (forwardedRef as MutableRefObject<HTMLInputElement | null>).current =
                    node;
            }
        };

        const clear = () => {
            if (inputRef.current) {
                inputRef.current.value = '';
            }
            onClear?.();
        };

        return (
            <div className={cn('space-y-1.5', className)}>
                <label
                    className={cn(
                        'flex cursor-pointer flex-col items-center gap-1.5 rounded-lg border border-dashed border-border bg-muted/30 px-4 py-5 text-center transition hover:border-emerald-500/60 hover:bg-emerald-50/40 dark:hover:bg-emerald-950/20',
                        disabled && 'cursor-not-allowed opacity-60',
                        error && 'border-rose-500',
                    )}
                >
                    <UploadCloud className="size-5 text-emerald-600 dark:text-emerald-400" />
                    <span className="text-xs font-semibold">{label}</span>
                    <input
                        ref={setRefs}
                        type="file"
                        disabled={disabled}
                        className="sr-only"
                        onChange={onChange}
                        {...props}
                    />
                    {description && (
                        <span className="text-[11px] text-muted-foreground">
                            {description}
                        </span>
                    )}
                </label>
                {selectedName && (
                    <div className="flex items-center justify-between gap-2 rounded-md border border-border bg-background px-3 py-2 text-xs">
                        <span className="truncate">{selectedName}</span>
                        <button
                            type="button"
                            onClick={clear}
                            className="shrink-0 rounded p-0.5 text-muted-foreground transition hover:text-rose-600"
                            aria-label="Hapus berkas"
                        >
                            <X className="size-3.5" />
                        </button>
                    </div>
                )}
                {error && (
                    <p className="text-[11px] font-medium text-rose-600">{error}</p>
                )}
            </div>
        );
    },
);

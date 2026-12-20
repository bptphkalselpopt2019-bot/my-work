import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

const sizes = {
    sm: 'size-4',
    md: 'size-5',
    lg: 'size-7',
} as const;

export type LoadingProps = {
    label?: string;
    fullPage?: boolean;
    size?: keyof typeof sizes;
    className?: string;
    spinnerClassName?: string;
};

/** Indikator memuat dengan label, bisa dipakai inline maupun penuh halaman. */
export function Loading({
    label = 'Memuat...',
    fullPage = false,
    size = 'md',
    className,
    spinnerClassName,
}: LoadingProps) {
    return (
        <div
            role="status"
            aria-live="polite"
            className={cn(
                'flex items-center justify-center gap-2 text-sm text-muted-foreground',
                fullPage ? 'min-h-[16rem] w-full py-12' : 'py-4',
                className,
            )}
        >
            <Spinner className={cn(sizes[size], spinnerClassName)} />
            {label && <span>{label}</span>}
        </div>
    );
}

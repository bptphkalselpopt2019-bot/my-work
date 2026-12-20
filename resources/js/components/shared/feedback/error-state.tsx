import { AlertCircleIcon, RotateCcwIcon } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

export type ErrorStateProps = {
    title?: string;
    message?: string;
    /** Alias message untuk komponen lama. */
    description?: string;
    error?: string;
    retryLabel?: string;
    onRetry?: () => void;
    className?: string;
};

/**
 * Tampilan gagal untuk bagian/halaman, lengkap dengan aksi coba lagi opsional.
 * Untuk daftar error validasi form, tetap gunakan AlertError.
 */
export function ErrorState({
    title = 'Gagal memuat data.',
    message,
    description,
    error,
    retryLabel = 'Coba lagi',
    onRetry,
    className,
}: ErrorStateProps) {
    const detail = message ?? description ?? error;

    return (
        <Alert
            variant="destructive"
            className={cn(
                'flex flex-col gap-3 sm:flex-row sm:items-start',
                className,
            )}
        >
            <AlertCircleIcon className="size-5 shrink-0" />
            <div className="min-w-0 flex-1 space-y-1">
                <AlertTitle>{title}</AlertTitle>
                {detail && <AlertDescription>{detail}</AlertDescription>}
            </div>
            {onRetry && (
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={onRetry}
                    className="shrink-0 self-start"
                >
                    <RotateCcwIcon className="size-4" />
                    {retryLabel}
                </Button>
            )}
        </Alert>
    );
}

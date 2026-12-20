import { Button } from '@/components/ui/button';
import { Modal } from '@/components/shared/ui/modal';

export type ConfirmOptions = {
    title?: string;
    message: string;
    confirmLabel?: string;
    cancelLabel?: string;
    variant?: 'default' | 'destructive';
};

export type ConfirmDialogProps = ConfirmOptions & {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
    loading?: boolean;
};

/** Dialog konfirmasi terkontrol, pengganti window.confirm. */
export function ConfirmDialog({
    open,
    onOpenChange,
    title = 'Konfirmasi Tindakan',
    message,
    confirmLabel = 'Ya, lanjutkan',
    cancelLabel = 'Batal',
    variant = 'destructive',
    onConfirm,
    loading = false,
}: ConfirmDialogProps) {
    return (
        <Modal
            open={open}
            onOpenChange={onOpenChange}
            title={title}
            description={message}
            size="sm"
            footer={
                <>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                        disabled={loading}
                    >
                        {cancelLabel}
                    </Button>
                    <Button
                        type="button"
                        variant={variant === 'destructive' ? 'destructive' : 'default'}
                        onClick={onConfirm}
                        disabled={loading}
                    >
                        {confirmLabel}
                    </Button>
                </>
            }
        />
    );
}

import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type InfoRowProps = {
    label: string;
    value: ReactNode;
    className?: string;
};

/** Pasangan label–nilai untuk detail audit/NCR (menggantikan Info lokal). */
export function InfoRow({ label, value, className }: InfoRowProps) {
    return (
        <div className={cn('min-w-0', className)}>
            <p className="text-xs text-muted-foreground">{label}</p>
            <p className="mt-1 text-sm font-medium whitespace-pre-wrap">{value}</p>
        </div>
    );
}

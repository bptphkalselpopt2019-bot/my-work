import type { PropsWithChildren, ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Props = PropsWithChildren<{
    title: string;
    description?: string;
    icon?: ReactNode;
    className?: string;
}>;

export function SettingSection({ title, description, icon, className, children }: Props) {
    return (
        <section
            className={cn(
                'overflow-hidden rounded-xl border border-border bg-card shadow-sm',
                className,
            )}
        >
            <div className="flex items-start gap-3 border-b border-border px-5 py-4">
                {icon && (
                    <div className="mt-0.5 flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                        {icon}
                    </div>
                )}
                <div>
                    <h2 className="text-[15px] font-semibold">{title}</h2>
                    {description && (
                        <p className="mt-0.5 text-xs text-muted-foreground">{description}</p>
                    )}
                </div>
            </div>
            <div className="divide-y divide-border">{children}</div>
        </section>
    );
}

type RowProps = {
    title: string;
    description?: string;
    action: ReactNode;
    className?: string;
};

export function SettingRow({ title, description, action, className }: RowProps) {
    return (
        <div
            className={cn(
                'flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between',
                className,
            )}
        >
            <div className="space-y-0.5">
                <p className="text-sm font-medium text-foreground">{title}</p>
                {description && (
                    <p className="text-xs text-muted-foreground">{description}</p>
                )}
            </div>
            <div className="shrink-0">{action}</div>
        </div>
    );
}

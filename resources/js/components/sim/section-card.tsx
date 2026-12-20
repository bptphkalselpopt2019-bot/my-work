import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Props = {
    title?: string;
    subtitle?: string;
    actions?: ReactNode;
    children: ReactNode;
    className?: string;
    bodyClassName?: string;
    icon?: ReactNode;
};

export function SectionCard({
    title,
    subtitle,
    actions,
    children,
    className,
    bodyClassName,
    icon,
}: Props) {
    return (
        <section
            className={cn(
                'overflow-hidden rounded-xl border border-border bg-card shadow-sm',
                className,
            )}
        >
            {(title || actions) && (
                <div className="flex flex-wrap items-start justify-between gap-3 border-b border-border px-5 py-4">
                    <div className="flex items-start gap-2.5">
                        {icon && (
                            <div className="mt-0.5 flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                {icon}
                            </div>
                        )}
                        <div>
                            {title && (
                                <h2 className="text-[15px] font-semibold">
                                    {title}
                                </h2>
                            )}
                            {subtitle && (
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    {subtitle}
                                </p>
                            )}
                        </div>
                    </div>
                    {actions && (
                        <div className="flex flex-wrap items-center gap-2">
                            {actions}
                        </div>
                    )}
                </div>
            )}
            <div className={cn('p-5', bodyClassName)}>{children}</div>
        </section>
    );
}

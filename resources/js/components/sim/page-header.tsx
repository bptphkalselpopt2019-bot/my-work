import { Link } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import type { ReactNode } from 'react';
import { useI18n } from '@/hooks/use-i18n';

type Props = {
    title: string;
    description?: string;
    actions?: ReactNode;
    backHref?: string;
    backLabel?: string;
    eyebrow?: string;
};

export function PageHeader({
    title,
    description,
    actions,
    backHref,
    backLabel,
    eyebrow,
}: Props) {
    const { t } = useI18n();
    const resolvedBackLabel = backLabel ?? t('common.back');
    return (
        <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div className="space-y-1.5">
                {backHref && (
                    <Link
                        href={backHref}
                        className="mb-1 inline-flex items-center gap-1 text-xs font-medium text-primary hover:text-primary/80"
                    >
                        <ChevronLeft className="size-3.5" />
                        {resolvedBackLabel}
                    </Link>
                )}
                {eyebrow && (
                    <p className="text-[11px] font-semibold tracking-[0.18em] text-primary uppercase">
                        {eyebrow}
                    </p>
                )}
                <h1 className="text-2xl font-bold tracking-tight text-foreground md:text-[28px]">
                    {title}
                </h1>
                {description && (
                    <p className="max-w-3xl text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            {actions && (
                <div className="flex flex-wrap items-center gap-2">
                    {actions}
                </div>
            )}
        </div>
    );
}

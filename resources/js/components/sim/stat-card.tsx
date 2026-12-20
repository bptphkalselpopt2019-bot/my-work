import type { LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';

type Tone = 'emerald' | 'sky' | 'amber' | 'rose' | 'violet' | 'slate';

const tones: Record<Tone, { icon: string; accent: string }> = {
    emerald: {
        icon: 'bg-success/10 text-success',
        accent: 'from-success/10',
    },
    sky: {
        icon: 'bg-info/10 text-info',
        accent: 'from-info/10',
    },
    amber: {
        icon: 'bg-warning/10 text-warning',
        accent: 'from-warning/10',
    },
    rose: {
        icon: 'bg-danger/10 text-danger',
        accent: 'from-danger/10',
    },
    violet: {
        icon: 'bg-chart-4/10 text-chart-4',
        accent: 'from-chart-4/10',
    },
    slate: {
        icon: 'bg-muted text-muted-foreground',
        accent: 'from-muted-foreground/10',
    },
};

type Props = {
    label: string;
    value: string;
    hint?: string;
    icon: LucideIcon;
    tone?: Tone;
    className?: string;
};

export function StatCard({
    label,
    value,
    hint,
    icon: Icon,
    tone = 'emerald',
    className,
}: Props) {
    return (
        <div
            className={cn(
                'group relative overflow-hidden rounded-xl border border-border bg-card p-4 shadow-card transition hover:-translate-y-0.5 hover:shadow-card-hover',
                className,
            )}
        >
            <div
                className={cn(
                    'absolute inset-x-0 top-0 h-16 bg-gradient-to-b to-transparent opacity-70',
                    tones[tone].accent,
                )}
            />
            <div className="relative flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="truncate text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                        {label}
                    </p>
                    <p className="mt-2 truncate text-2xl font-bold tracking-tight">
                        {value}
                    </p>
                    {hint && (
                        <p className="mt-1 truncate text-[11px] text-muted-foreground">
                            {hint}
                        </p>
                    )}
                </div>
                <div
                    className={cn(
                        'flex size-10 shrink-0 items-center justify-center rounded-lg',
                        tones[tone].icon,
                    )}
                >
                    <Icon className="size-5" />
                </div>
            </div>
        </div>
    );
}

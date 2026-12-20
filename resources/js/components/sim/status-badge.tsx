import { Badge } from '@/components/ui/badge';
import { humanize, tone, toneClasses } from '@/lib/format';
import { cn } from '@/lib/utils';

type Props = {
    value?: string | null;
    label?: string;
    className?: string;
    dot?: boolean;
};

export function StatusBadge({ value, label, className, dot = true }: Props) {
    const toneValue = tone(value);

    return (
        <Badge
            variant="outline"
            className={cn(
                'gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                toneClasses[toneValue],
                className,
            )}
        >
            {dot && <span className="size-1.5 rounded-full bg-current" />}
            {label ?? humanize(value)}
        </Badge>
    );
}

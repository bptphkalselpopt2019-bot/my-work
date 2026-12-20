import { Link } from '@inertiajs/react';
import { MoreHorizontal } from 'lucide-react';
import { Fragment, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

export type ActionItem = {
    key?: string;
    label: string;
    icon?: ReactNode;
    onSelect?: () => void;
    href?: string;
    destructive?: boolean;
    disabled?: boolean;
    separatorBefore?: boolean;
};

export type ActionMenuProps = {
    items: ActionItem[];
    label?: string;
    trigger?: ReactNode;
    align?: 'start' | 'center' | 'end';
    side?: 'top' | 'right' | 'bottom' | 'left';
    disabled?: boolean;
    className?: string;
};

/** Kumpulan aksi baris tabel dalam satu dropdown. */
export function ActionMenu({
    items,
    label = 'Aksi',
    trigger,
    align = 'end',
    side = 'bottom',
    disabled = false,
    className,
}: ActionMenuProps) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild disabled={disabled}>
                {trigger ?? (
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label={label}
                        className={cn('size-8', className)}
                    >
                        <MoreHorizontal className="size-4" />
                    </Button>
                )}
            </DropdownMenuTrigger>
            <DropdownMenuContent align={align} side={side} className="min-w-40">
                <DropdownMenuLabel className="text-xs text-muted-foreground">
                    {label}
                </DropdownMenuLabel>
                {items.map((item, index) => {
                    const content = (
                        <>
                            {item.icon}
                            {item.label}
                        </>
                    );

                    return (
                        <Fragment key={item.key ?? `${item.label}-${index}`}>
                            {item.separatorBefore && (
                                <DropdownMenuSeparator />
                            )}
                            {item.href ? (
                                <DropdownMenuItem asChild disabled={item.disabled}>
                                    <Link href={item.href}>{content}</Link>
                                </DropdownMenuItem>
                            ) : (
                                <DropdownMenuItem
                                    disabled={item.disabled}
                                    variant={
                                        item.destructive ? 'destructive' : 'default'
                                    }
                                    onSelect={item.onSelect}
                                >
                                    {content}
                                </DropdownMenuItem>
                            )}
                        </Fragment>
                    );
                })}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

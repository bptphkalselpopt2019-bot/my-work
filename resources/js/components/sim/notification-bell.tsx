import { Link } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useNotification } from '@/hooks/use-notification';
import { humanize } from '@/lib/format';
import { cn } from '@/lib/utils';
import { useI18n } from '@/hooks/use-i18n';
import type { NotificationItem } from '@/types';

const dotTone: Record<string, string> = {
    success: 'bg-emerald-500',
    info: 'bg-sky-500',
    warning: 'bg-amber-500',
    error: 'bg-rose-500',
};

export function NotificationBell() {
    const { items, unread, markAllRead } = useNotification();
    const { t } = useI18n();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="relative size-9 rounded-full text-muted-foreground hover:text-foreground"
                    aria-label={t('shell.notifications')}
                >
                    <Bell className="size-[18px]" />
                    {unread > 0 && (
                        <span className="absolute -top-0.5 -right-0.5 flex min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-bold text-white">
                            {unread > 9 ? '9+' : unread}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="w-[340px] max-w-[calc(100vw-2rem)] p-0"
            >
                <div className="flex items-center justify-between px-4 py-3">
                    <div>
                        <p className="text-sm font-semibold">{t('shell.notifications')}</p>
                        <p className="text-[11px] text-muted-foreground">
                            {unread > 0
                                ? t('shell.unreadCount', { count: unread })
                                : t('shell.allRead')}
                        </p>
                    </div>
                    {unread > 0 && (
                        <Button
                            variant="ghost"
                            size="sm"
                            className="h-7 gap-1 px-2 text-[11px] text-emerald-700"
                            onClick={markAllRead}
                        >
                            <CheckCheck className="size-3.5" />
                            {t('shell.markAllRead')}
                        </Button>
                    )}
                </div>
                <DropdownMenuSeparator className="my-0" />
                <div className="max-h-[360px] overflow-y-auto">
                    {items.length === 0 && (
                        <p className="px-4 py-8 text-center text-xs text-muted-foreground">
                            {t('shell.noNotifications')}
                        </p>
                    )}
                    {items.map((item: NotificationItem) => {
                        const content = (
                            <div
                                className={cn(
                                    'flex gap-3 border-b border-border/60 px-4 py-3 transition last:border-0 hover:bg-muted/60',
                                    !item.is_read &&
                                        'bg-emerald-50/50 dark:bg-emerald-950/20',
                                )}
                            >
                                <span
                                    className={cn(
                                        'mt-1.5 size-2 shrink-0 rounded-full',
                                        dotTone[item.type] ?? 'bg-slate-400',
                                    )}
                                />
                                <div className="min-w-0">
                                    <p className="truncate text-xs font-semibold">
                                        {item.title}
                                    </p>
                                    <p className="mt-0.5 line-clamp-2 text-[11px] leading-relaxed text-muted-foreground">
                                        {item.message}
                                    </p>
                                    <p className="mt-1 text-[10px] text-muted-foreground/80">
                                        {humanize(item.type)} •{' '}
                                        {new Date(
                                            item.created_at,
                                        ).toLocaleString('id-ID', {
                                            day: '2-digit',
                                            month: '2-digit',
                                            year: 'numeric',
                                            hour: '2-digit',
                                            minute: '2-digit',
                                        })}
                                    </p>
                                </div>
                            </div>
                        );

                        return item.link ? (
                            <Link
                                key={item.id}
                                href={`/notifikasi/${item.id}/baca`}
                                method="post"
                                as="button"
                                className="block w-full text-left"
                            >
                                {content}
                            </Link>
                        ) : (
                            <div key={item.id}>{content}</div>
                        );
                    })}
                </div>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

import { usePage } from '@inertiajs/react';
import { AppUserMenu } from '@/components/app-user-menu';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { NotificationBell } from '@/components/sim/notification-bell';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useI18n } from '@/hooks/use-i18n';
import type { BreadcrumbItem as BreadcrumbItemType, User } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { auth } = usePage().props;
    const user = auth.user as User | null;
    const { t } = useI18n();

    return (
        <header className="sticky top-0 z-20 flex h-14 shrink-0 items-center gap-2 border-b border-border/70 bg-background/85 px-4 backdrop-blur-md transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-6">
            <div className="flex min-w-0 flex-1 items-center gap-3">
                <SidebarTrigger className="-ml-1" />
                <div className="hidden h-4 w-px bg-border sm:block" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            <div className="flex items-center gap-2">
                <span className="hidden rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold tracking-wide text-emerald-700 uppercase sm:inline-block dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300">
                    {user?.role === 'admin' ? t('shell.role.admin') : t('shell.role.officer')}
                </span>
                <NotificationBell />
                <div className="hidden h-4 w-px bg-border sm:block" />
                <AppUserMenu />
            </div>
        </header>
    );
}

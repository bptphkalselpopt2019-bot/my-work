import { usePage } from '@inertiajs/react';
import AppLayoutTemplate from '@/layouts/app/app-sidebar-layout';
import {
    buildAutoBreadcrumbs,
    mergeBreadcrumbs,
} from '@/config/navigation';
import type { AppLayoutProps, User } from '@/types';

export default function AppLayout({
    breadcrumbs,
    children,
}: AppLayoutProps) {
    const page = usePage();
    const current = new URL(page.url, 'http://localhost').pathname;
    const autoBreadcrumbs = buildAutoBreadcrumbs(
        current,
        (page.props.auth.user as User | null) ?? null,
        page.props.auth.modules ?? [],
        page.props as Record<string, unknown>,
    );
    const resolvedBreadcrumbs = mergeBreadcrumbs(autoBreadcrumbs, breadcrumbs);

    return (
        <AppLayoutTemplate breadcrumbs={resolvedBreadcrumbs}>
            {children}
        </AppLayoutTemplate>
    );
}

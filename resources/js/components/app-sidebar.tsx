import { Link, usePage } from '@inertiajs/react';
import { Archive, ChevronRight } from 'lucide-react';
import { useI18n } from '@/hooks/use-i18n';
import { useEffect, useState } from 'react';
import AppLogo from '@/components/app-logo';
import { NavUser } from '@/components/nav-user';
import {
    getVisibleNavigationGroups,
    homeLink,
    isNavLinkActive,
    type NavigationGroup,
    type NavigationLink,
} from '@/config/navigation';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import type { User } from '@/types';

const STORAGE_KEY = 'sim-bpt.sidebar.groups';

function readStoredGroups(): Record<string, boolean> {
    if (typeof window === 'undefined') {
        return {};
    }

    try {
        const stored = window.localStorage.getItem(STORAGE_KEY);

        return stored ? (JSON.parse(stored) as Record<string, boolean>) : {};
    } catch {
        return {};
    }
}

export function AppSidebar() {
    const page = usePage();
    const { state, isMobile } = useSidebar();
    const { t } = useI18n();
    const user = page.props.auth.user as User | null;
    const current = new URL(page.url, 'http://localhost').pathname;
    const modules = page.props.auth.modules ?? [];

    const groups = getVisibleNavigationGroups(user, modules);
    const activeGroup = groups.find((group) =>
        group.items.some((item) => isNavLinkActive(current, item)),
    )?.label;

    // Keep the first render deterministic. Persisted groups are restored after
    // mount so hydration cannot observe a different value.
    const [openGroups, setOpenGroups] = useState<Record<string, boolean>>({});

    useEffect(() => {
        setOpenGroups(readStoredGroups());
    }, []);

    // Always reveal the section that holds the current page.
    useEffect(() => {
        if (!activeGroup) {
            return;
        }

        setOpenGroups((previous) =>
            previous[activeGroup] === false
                ? { ...previous, [activeGroup]: true }
                : previous,
        );
    }, [activeGroup]);

    // Sidebar in icon mode has no group labels, so show every item instead.
    const flat = state === 'collapsed' && !isMobile;

    const isGroupOpen = (label: string) =>
        openGroups[label] ?? label === activeGroup;

    const setGroupOpen = (label: string, open: boolean) => {
        setOpenGroups((previous) => {
            const next = { ...previous, [label]: open };

            try {
                window.localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
            } catch {
                // Storage can be unavailable (private mode); keep in-memory state.
            }

            return next;
        });
    };

    const renderMenu = (items: NavigationLink[]) => (
        <SidebarMenu>
            {items.map((item) => {
                const content = (
                    <>
                        <item.icon />
                        <span className="flex-1 truncate">{item.titleKey ? t(item.titleKey) : item.title}</span>
                        {item.statusLabel && (
                            <span
                                className={`shrink-0 text-[10px] leading-none ${
                                    item.status === 'unavailable'
                                        ? 'text-muted-foreground'
                                        : 'text-sidebar-foreground/50'
                                }`}
                            >
                                {item.statusLabel}
                            </span>
                        )}
                    </>
                );

                if (item.status === 'unavailable') {
                    return (
                        <SidebarMenuItem key={item.href}>
                            <SidebarMenuButton
                                isActive={false}
                                tooltip={{
                                    children: `${item.titleKey ? t(item.titleKey) : item.title} — ${item.statusLabel ?? 'Belum tersedia'}`,
                                }}
                                aria-disabled="true"
                                className="cursor-not-allowed opacity-60"
                            >
                                {content}
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    );
                }

                return (
                    <SidebarMenuItem key={item.href}>
                        <SidebarMenuButton
                            asChild
                            isActive={isNavLinkActive(current, item)}
                            tooltip={{ children: item.title }}
                            className="data-[active=true]:bg-sidebar-primary/20 data-[active=true]:font-semibold data-[active=true]:text-sidebar-primary-foreground"
                        >
                            <Link href={item.href} prefetch>
                                {content}
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                );
            })}
        </SidebarMenu>
    );

    const renderGroup = (group: NavigationGroup, items = group.items) =>
        items.length === 0 ? null : (
            <SidebarGroup key={group.labelKey ? t(group.labelKey) : group.label} className="px-2 py-0.5">
                {flat ? (
                    renderMenu(items)
                ) : (
                    <Collapsible
                        open={isGroupOpen(group.label)}
                        onOpenChange={(open) => setGroupOpen(group.label, open)}
                    >
                        <SidebarGroupLabel asChild>
                            <CollapsibleTrigger className="group/label w-full cursor-pointer gap-2 rounded-md px-2 text-[11px] font-semibold tracking-wide text-sidebar-foreground/60 uppercase transition-colors hover:bg-sidebar-accent/60 hover:text-sidebar-foreground">
                                <group.icon className="size-3.5 shrink-0 opacity-70" />
                                <span className="flex-1 truncate text-left">
                                    {group.labelKey ? t(group.labelKey) : group.label}
                                </span>
                                <ChevronRight
                                    className={`size-3.5 shrink-0 opacity-60 transition-transform duration-200 ${
                                        isGroupOpen(group.label)
                                            ? 'rotate-90'
                                            : ''
                                    }`}
                                />
                            </CollapsibleTrigger>
                        </SidebarGroupLabel>
                        <CollapsibleContent className="overflow-hidden">
                            <div className="mt-1">{renderMenu(items)}</div>
                        </CollapsibleContent>
                    </Collapsible>
                )}
            </SidebarGroup>
        );

    const dashboardGroup = groups.find((group) => group.label === 'Dashboard');

    // Petugas dengan modul iso tetapi tanpa jabatan aktif tidak bisa membuka
    // halaman permohonan pengujian (403). Arahkan ke dashboard yang sudah
    // menghitung landing aman di backend.
    const hasIsoModule = modules.includes('iso');
    const hasIsoPosition = Boolean(page.props.auth.iso_position);

    const logoHref =
        user?.role === 'admin' || (hasIsoModule && !hasIsoPosition)
            ? '/dashboard'
            : hasIsoModule
              ? '/iso-17025/permohonan-pengujian'
              : modules.includes('reporting')
                ? '/permohonan'
                : '/layanan-brigade';

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={logoHref}>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="gap-0.5">
                <SidebarGroup className="px-2 py-0.5">
                    {renderMenu([homeLink])}
                </SidebarGroup>

                {dashboardGroup
                    ? renderGroup(
                          dashboardGroup,
                          dashboardGroup.items.filter(
                              (item) => item.href !== homeLink.href,
                          ),
                      )
                    : null}

                {groups
                    .filter((group) => group.label !== 'Dashboard')
                    .map((group) => renderGroup(group))}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
                <div className="px-3 pb-2 text-[10px] leading-relaxed text-sidebar-foreground/50 group-data-[collapsible=icon]:hidden">
                    <div className="flex items-center gap-1.5 font-semibold text-sidebar-foreground/70">
                        <Archive className="size-3" />
                        SIM-BPT v1.0
                    </div>
                    <p>Brigade Perlindungan Tanaman</p>
                </div>
            </SidebarFooter>
        </Sidebar>
    );
}

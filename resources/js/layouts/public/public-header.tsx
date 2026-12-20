import { Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    ChevronDown,
    LayoutDashboard,
    LogIn,
    Menu,
    X,
} from 'lucide-react';
import { useRef, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import {
    Button,
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/shared';
import {
    getVisiblePublicModuleLinks,
    publicSectionLinks as sectionLinks,
} from '@/config/navigation';
import { dashboard, home, login } from '@/routes';
import type { User } from '@/types';

export function PublicHeader() {
    const { auth } = usePage().props;
    const user = auth.user as User | null;
    const modules = auth.modules ?? [];
    const moduleLinks = getVisiblePublicModuleLinks(user, modules);
    const [mobileOpen, setMobileOpen] = useState(false);
    const mobileMenuRef = useRef<HTMLButtonElement>(null);

    const closeMobileMenu = () => {
        setMobileOpen(false);
        mobileMenuRef.current?.focus();
    };

    return (
        <header
            className="sticky top-0 z-30 border-b border-border/70 bg-background/85 backdrop-blur-md"
            onKeyDown={(event) => {
                if (event.key === 'Escape' && mobileOpen) {
                    event.stopPropagation();
                    closeMobileMenu();
                }
            }}
        >
            <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 md:px-6">
                <Link href={home()} className="flex shrink-0 items-center gap-2.5">
                    <span className="flex size-9 items-center justify-center rounded-lg bg-linear-to-br from-primary to-primary/80 text-white shadow-sm">
                        <AppLogoIcon className="size-5" />
                    </span>
                    <span>
                        <span className="block text-sm leading-tight font-bold tracking-wide">
                            SIM-BPT
                        </span>
                        <span className="block text-[9px] font-medium tracking-wide text-muted-foreground uppercase">
                            Brigade Perlindungan Tanaman
                        </span>
                    </span>
                </Link>

                <nav
                    aria-label="Navigasi utama publik"
                    className="hidden items-center gap-1 lg:flex"
                >
                    {sectionLinks.map((link) => (
                        <a
                            key={link.label}
                            href={link.href}
                            className="rounded-md px-3 py-2 text-xs font-medium text-muted-foreground transition hover:bg-accent hover:text-foreground"
                        >
                            {link.label}
                        </a>
                    ))}

                    {user ? (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <button
                                    type="button"
                                    className="flex items-center gap-1 rounded-md px-3 py-2 text-xs font-medium text-muted-foreground transition hover:bg-accent hover:text-foreground"
                                >
                                    Modul Sistem
                                    <ChevronDown className="size-3.5" />
                                </button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="start" className="w-56">
                                <DropdownMenuLabel>Akses Modul</DropdownMenuLabel>
                                <DropdownMenuSeparator />
                                {moduleLinks.map((link) => (
                                    <DropdownMenuItem key={link.href} asChild>
                                        <Link href={link.href}>{link.label}</Link>
                                    </DropdownMenuItem>
                                ))}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    ) : null}
                </nav>

                <div className="hidden lg:block">
                    {user ? (
                        <Button asChild size="sm" className="bg-primary hover:bg-primary/90">
                            <Link href={dashboard()}>
                                <LayoutDashboard className="size-4" /> Dashboard
                            </Link>
                        </Button>
                    ) : (
                        <Button asChild size="sm" className="bg-primary hover:bg-primary/90">
                            <Link href={login()}>
                                <LogIn className="size-4" /> Masuk
                            </Link>
                        </Button>
                    )}
                </div>

                <button
                    ref={mobileMenuRef}
                    type="button"
                    className="inline-flex size-9 items-center justify-center rounded-md border border-border bg-background text-foreground lg:hidden"
                    onClick={() => setMobileOpen((open) => !open)}
                    aria-expanded={mobileOpen}
                    aria-controls="public-mobile-navigation"
                    aria-label={mobileOpen ? 'Tutup menu' : 'Buka menu'}
                >
                    {mobileOpen ? (
                        <X className="size-4" />
                    ) : (
                        <Menu className="size-4" />
                    )}
                </button>
            </div>

            {mobileOpen ? (
                <nav
                    id="public-mobile-navigation"
                    aria-label="Navigasi seluler publik"
                    className="border-t border-border/70 bg-background px-4 py-3 lg:hidden"
                >
                    <div className="mx-auto flex max-w-6xl flex-col gap-1">
                        {sectionLinks.map((link) => (
                            <a
                                key={link.label}
                                href={link.href}
                                onClick={closeMobileMenu}
                                className="rounded-md px-3 py-2 text-sm font-medium text-muted-foreground transition hover:bg-accent hover:text-foreground"
                            >
                                {link.label}
                            </a>
                        ))}

                        {user ? (
                            <>
                                <div className="mt-2 px-3 text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                    Modul Sistem
                                </div>
                                {moduleLinks.map((link) => (
                                    <Link
                                        key={link.href}
                                        href={link.href}
                                        onClick={closeMobileMenu}
                                        className="rounded-md px-3 py-2 text-sm font-medium text-muted-foreground transition hover:bg-accent hover:text-foreground"
                                    >
                                        {link.label}
                                    </Link>
                                ))}
                            </>
                        ) : null}

                        <div className="mt-3">
                            {user ? (
                                <Button asChild className="w-full bg-emerald-600 hover:bg-emerald-700">
                                    <Link href={dashboard()}>
                                        <LayoutDashboard className="size-4" /> Dashboard
                                        <ArrowRight className="size-4" />
                                    </Link>
                                </Button>
                            ) : (
                                <Button asChild className="w-full bg-emerald-600 hover:bg-emerald-700">
                                    <Link href={login()}>
                                        <LogIn className="size-4" /> Masuk
                                        <ArrowRight className="size-4" />
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </div>
                </nav>
            ) : null}
        </header>
    );
}

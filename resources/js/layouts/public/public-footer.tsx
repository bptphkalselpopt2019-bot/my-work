import { Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import {
    getVisiblePublicModuleLinks,
    publicSectionLinks as sectionLinks,
} from '@/config/navigation';
import { home } from '@/routes';
import type { User } from '@/types';

const year = new Date().getFullYear();

export function PublicFooter() {
    const { auth } = usePage().props;
    const user = auth.user as User | null;
    const moduleLinks = getVisiblePublicModuleLinks(
        user,
        auth.modules ?? [],
    ).filter((link) => link.footer);

    return (
        <footer className="border-t border-border bg-muted/20">
            <div className="mx-auto max-w-6xl px-4 py-10 md:px-6">
                <div className="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    <div className="lg:col-span-2">
                        <div className="flex items-center gap-2.5">
                            <span className="flex size-8 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                                <AppLogoIcon className="size-4" />
                            </span>
                            <span>
                                <span className="block text-xs font-bold">SIM-BPT</span>
                                <span className="block text-[10px] text-muted-foreground">
                                    Brigade Perlindungan Tanaman
                                </span>
                            </span>
                        </div>
                        <p className="mt-3 max-w-md text-[11px] leading-relaxed text-muted-foreground">
                            Sistem informasi manajemen bantuan pestisida yang
                            mengintegrasikan pengadaan, stok dan batch,
                            permohonan, verifikasi, pengeluaran, hingga BAST
                            digital dalam satu alur yang akuntabel.
                        </p>
                    </div>

                    <div>
                        <p className="text-[10px] font-semibold tracking-wide text-foreground uppercase">
                            Modul
                        </p>
                        <ul className="mt-3 space-y-2">
                            {moduleLinks.map((link) => (
                                <li key={link.href}>
                                    <Link
                                        href={link.href}
                                        className="text-[11px] text-muted-foreground transition hover:text-primary"
                                    >
                                        {link.label}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>

                    <div>
                        <p className="text-[10px] font-semibold tracking-wide text-foreground uppercase">
                            Navigasi
                        </p>
                        <ul className="mt-3 space-y-2">
                            {sectionLinks.map((link) => (
                                <li key={link.href}>
                                    {link.href === '/' ? (
                                        <Link
                                            href={home()}
                                            className="text-[11px] text-muted-foreground transition hover:text-primary"
                                        >
                                            {link.label}
                                        </Link>
                                    ) : (
                                        <a
                                            href={link.href}
                                            className="text-[11px] text-muted-foreground transition hover:text-primary"
                                        >
                                            {link.label}
                                        </a>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </div>
                </div>

                <div className="mt-8 flex flex-col items-center justify-between gap-2 border-t border-border pt-5 text-center sm:flex-row sm:text-left">
                    <p className="text-[10px] text-muted-foreground">
                        © {year} SIM-BPT. Pengelolaan bantuan pestisida yang
                        akuntabel.
                    </p>
                    <p className="text-[10px] text-muted-foreground">
                        Dinas Pertanian · Brigade Perlindungan Tanaman
                    </p>
                </div>
            </div>
        </footer>
    );
}

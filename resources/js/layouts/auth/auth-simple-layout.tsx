import { Link } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { SkipLink } from '@/components/shared';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-background p-4 md:p-8">
            <SkipLink />
            <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,var(--tw-gradient-stops))] from-emerald-100/70 via-transparent to-transparent dark:from-emerald-950/40" />

            <main id="main-content" tabIndex={-1} className="relative w-full max-w-md">
                <div className="mb-5 flex flex-col items-center gap-3 text-center">
                    <Link href={home()} className="flex items-center gap-3">
                        <div className="flex size-12 items-center justify-center rounded-xl bg-linear-to-br from-emerald-500 to-emerald-700 text-white shadow-md shadow-emerald-600/20">
                            <AppLogoIcon className="size-7" />
                        </div>
                        <div className="text-left">
                            <p className="text-lg leading-tight font-bold tracking-wide text-foreground">
                                SIM-BPT
                            </p>
                            <p className="text-[10px] font-medium tracking-wide text-muted-foreground uppercase">
                                Brigade Perlindungan Tanaman
                            </p>
                        </div>
                    </Link>

                    <div className="mt-2 space-y-1.5">
                        <h1 className="text-xl font-semibold text-foreground">{title}</h1>
                        <p className="mx-auto max-w-sm text-xs leading-relaxed text-muted-foreground">
                            {description}
                        </p>
                    </div>
                </div>

                <div className="rounded-2xl border border-border bg-card p-5 shadow-lg shadow-emerald-950/5 md:p-6">
                    {children}
                </div>

                <p className="mt-5 text-center text-[10px] leading-relaxed text-muted-foreground">
                    SIM-BPT • Dinas Pertanian • Brigade Perlindungan Tanaman
                    <br />
                    Gunakan data resmi dan jaga kerahasiaan akun Anda.
                </p>
            </main>
        </div>
    );
}

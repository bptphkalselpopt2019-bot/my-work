import { Link } from '@inertiajs/react';
import { home } from '@/routes';
import { useI18n } from '@/hooks/use-i18n';

const year = new Date().getFullYear();

export function AppFooter() {
    const { t } = useI18n();
    return (
        <footer className="mt-auto border-t border-border/70 px-4 py-3 md:px-6">
            <div className="flex flex-col items-center justify-between gap-1 text-[10px] text-muted-foreground sm:flex-row">
                <p>
                    © {year} SIM-BPT · Dinas Pertanian · Brigade Perlindungan
                    Tanaman
                </p>
                <p className="flex items-center gap-2">
                    <span>{t('shell.footerHint')}</span>
                    <Link
                        href={home()}
                        className="font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                    >
                        {t('shell.home')}
                    </Link>
                </p>
            </div>
        </footer>
    );
}

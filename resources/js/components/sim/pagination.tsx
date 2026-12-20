import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/hooks/use-i18n';

export type Paginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: { url: string | null; label: string; active: boolean }[];
};

/**
 * Paginator labels come from Laravel as HTML entities. Decode only the known
 * entities and drop any tags so labels are rendered as text, not as HTML.
 */
function paginationLabel(label: string): string {
    return label
        .replace(/&laquo;/g, '«')
        .replace(/&raquo;/g, '»')
        .replace(/&nbsp;/g, ' ')
        .replace(/&amp;/g, '&')
        .replace(/<[^>]*>/g, '');
}

export function Pagination<T>({ paginator }: { paginator: Paginator<T> }) {
    const { t } = useI18n();
    if (!paginator || paginator.last_page <= 1) {
        return (
            <div className="flex items-center justify-between border-t border-border px-4 py-3 text-xs text-muted-foreground">
                <span>
                    {t('common.showing')} {paginator?.total ?? 0} {t('common.data')}
                </span>
            </div>
        );
    }

    const pages = paginator.links.filter(
        (link) => !/laquo|raquo|&lt;|&gt;/i.test(link.label),
    );

    return (
        <div className="flex flex-col items-center justify-between gap-3 border-t border-border px-4 py-3 sm:flex-row">
            <p className="text-xs text-muted-foreground">
                {t('common.showing')} {paginator.from ?? 0}–{paginator.to ?? 0} {t('common.of')} {paginator.total} {t('common.data')}
            </p>
            <div className="flex items-center gap-1">
                <Button
                    asChild={Boolean(paginator.prev_page_url)}
                    variant="outline"
                    size="sm"
                    disabled={!paginator.prev_page_url}
                    aria-label={t('common.previousPage')}
                    className="h-8 px-2"
                >
                    {paginator.prev_page_url ? (
                        <Link href={paginator.prev_page_url} preserveScroll>
                            <ChevronLeft className="size-4" />
                        </Link>
                    ) : (
                        <span>
                            <ChevronLeft className="size-4" />
                        </span>
                    )}
                </Button>

                {pages.map((link) => (
                    <Button
                        key={link.label}
                        asChild={Boolean(link.url)}
                        variant={link.active ? 'default' : 'outline'}
                        size="sm"
                        disabled={!link.url}
                        className="h-8 min-w-8 px-2"
                    >
                        {link.url ? (
                            <Link href={link.url} preserveScroll>
                                <span>{paginationLabel(link.label)}</span>
                            </Link>
                        ) : (
                            <span>{paginationLabel(link.label)}</span>
                        )}
                    </Button>
                ))}

                <Button
                    asChild={Boolean(paginator.next_page_url)}
                    variant="outline"
                    size="sm"
                    disabled={!paginator.next_page_url}
                    aria-label={t('common.nextPage')}
                    className="h-8 px-2"
                >
                    {paginator.next_page_url ? (
                        <Link href={paginator.next_page_url} preserveScroll>
                            <ChevronRight className="size-4" />
                        </Link>
                    ) : (
                        <span>
                            <ChevronRight className="size-4" />
                        </span>
                    )}
                </Button>
            </div>
        </div>
    );
}

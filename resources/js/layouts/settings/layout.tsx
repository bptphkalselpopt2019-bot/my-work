import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import Heading from '@/components/heading';
import { settingsNavGroups } from '@/config/navigation';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useI18n } from '@/hooks/use-i18n';
import { cn, toUrl } from '@/lib/utils';

const groupLabels: Record<string, string> = {
    'System Settings': 'settings.group.system',
};

const itemLabels: Record<string, string> = {
    '/settings/profile': 'nav.profile',
    '/settings/general': 'nav.general',
    '/settings/appearance': 'nav.appearance',
    '/settings/notifications': 'nav.notifications',
    '/settings/security': 'nav.security',
    '/settings/system': 'nav.system',
};

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const { t } = useI18n();

    return (
        <div className="px-4 py-6">
            <Heading
                title={t('settings.title')}
                description={t('settings.description')}
            />

            <div className="flex flex-col lg:flex-row lg:space-x-12">
                <aside className="w-full max-w-xl lg:w-56">
                    <nav
                        className="flex flex-col space-y-4"
                        aria-label={t('settings.title')}
                    >
                        {settingsNavGroups.map((group) => (
                            <div key={group.label} className="space-y-1">
                                <p className="px-3 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                    {groupLabels[group.label] ? t(groupLabels[group.label]) : group.label}
                                </p>
                                {group.items.map((item, index) => {
                                    const Icon = item.icon;
                                    const href = toUrl(item.href);
                                    const labelKey = itemLabels[href];
                                    return (
                                        <Button
                                            key={`${href}-${index}`}
                                            size="sm"
                                            variant="ghost"
                                            asChild
                                            className={cn(
                                                'w-full justify-start gap-2',
                                                {
                                                    'bg-muted': isCurrentOrParentUrl(
                                                        item.href,
                                                    ),
                                                },
                                            )}
                                        >
                                            <Link href={item.href}>
                                                <Icon className="size-4" />
                                                <span>{labelKey ? t(labelKey) : item.title}</span>
                                            </Link>
                                        </Button>
                                    );
                                })}
                            </div>
                        ))}
                    </nav>
                </aside>

                <Separator className="my-6 lg:hidden" />

                <div className="min-w-0 flex-1 md:max-w-3xl">
                    <section className="space-y-8">{children}</section>
                </div>
            </div>
        </div>
    );
}

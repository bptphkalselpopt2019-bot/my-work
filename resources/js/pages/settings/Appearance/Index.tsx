import { Head } from '@inertiajs/react';
import { Monitor, Palette, SlidersHorizontal, SwatchBook } from 'lucide-react';
import AppearanceTabs from '@/components/appearance-tabs';
import { PageHeader } from '@/components/shared';
import { SettingRow, SettingSection } from '@/components/settings/setting-controls';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { useI18n } from '@/hooks/use-i18n';
import { useStoredBooleanSetting, useStoredSetting } from '@/hooks/use-setting';
import { useThemeColor } from '@/hooks/use-theme-color';
import type { ThemeColor } from '@/lib/theme-color';
import { cn } from '@/lib/utils';

export default function Appearance() {
    const { t } = useI18n();
    const { color, setColor, colors } = useThemeColor();
    const [density, setDensity] = useStoredSetting('app.density', 'comfortable');
    const [reducedMotion, setReducedMotion] = useStoredBooleanSetting('app.reduced_motion', false);
    const [sidebarHint, setSidebarHint] = useStoredBooleanSetting('app.sidebar_compact_hint', false);

    return (
        <>
            <Head title={t('appearance.title')} />

            <div className="space-y-6">
                <PageHeader title={t('appearance.title')} description={t('appearance.desc')} />

                <SettingSection
                    title={t('appearance.theme.title')}
                    description={t('appearance.theme.desc')}
                    icon={<Palette className="size-4" />}
                >
                    <div className="px-5 py-4">
                        <p className="mb-3 text-sm font-medium text-foreground">{t('appearance.theme.mode')}</p>
                        <p className="mb-4 text-xs text-muted-foreground">{t('appearance.theme.modeHint')}</p>
                        <AppearanceTabs />
                    </div>
                </SettingSection>

                <SettingSection
                    title={t('appearance.color.title')}
                    description={t('appearance.color.desc')}
                    icon={<SwatchBook className="size-4" />}
                >
                    <SettingRow
                        title={t('appearance.color.label')}
                        description={t('appearance.color.hint')}
                        action={
                            <div className="flex flex-wrap gap-2">
                                {(Object.keys(colors) as ThemeColor[]).map((key) => {
                                    const def = colors[key];
                                    const active = color === key;
                                    return (
                                        <button
                                            key={key}
                                            type="button"
                                            onClick={() => setColor(key)}
                                            className={cn(
                                                'flex items-center gap-2 rounded-md border px-3 py-2 text-xs font-medium transition-colors',
                                                active
                                                    ? 'border-primary bg-primary/10 text-primary'
                                                    : 'border-border bg-background text-foreground hover:bg-muted',
                                            )}
                                            aria-label={def.label}
                                            aria-pressed={active}
                                        >
                                            <span
                                                className="size-4 rounded-full border border-black/10 dark:border-white/20"
                                                style={{ backgroundColor: def.swatch }}
                                            />
                                            <span>{def.label}</span>
                                        </button>
                                    );
                                })}
                            </div>
                        }
                    />
                    <div className="px-5 py-4">
                        <p className="mb-2 text-xs text-muted-foreground">Preview</p>
                        <div className="grid gap-3 sm:grid-cols-3">
                            <div className="rounded-lg border border-border bg-card p-3">
                                <p className="text-xs text-muted-foreground">Tombol</p>
                                <div className="mt-2 inline-flex rounded-md bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground">
                                    Primary
                                </div>
                            </div>
                            <div className="rounded-lg border border-border bg-card p-3">
                                <p className="text-xs text-muted-foreground">Grafik</p>
                                <div className="mt-2 flex items-end gap-1">
                                    {[40, 65, 45, 80, 55].map((h, i) => (
                                        <span
                                            key={i}
                                            className="w-4 rounded-sm"
                                            style={{
                                                height: `${h * 0.4}px`,
                                                backgroundColor: `var(--chart-${(i % 5) + 1})`,
                                            }}
                                        />
                                    ))}
                                </div>
                            </div>
                            <div className="rounded-lg border border-border bg-card p-3">
                                <p className="text-xs text-muted-foreground">Tabel</p>
                                <div className="mt-2 overflow-hidden rounded border border-border">
                                    <div className="bg-primary/10 px-2 py-1 text-[11px] font-medium text-primary">Header</div>
                                    <div className="px-2 py-1 text-[11px] text-muted-foreground">Row</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </SettingSection>

                <SettingSection
                    title={t('appearance.ui.title')}
                    description={t('appearance.ui.desc')}
                    icon={<SlidersHorizontal className="size-4" />}
                >
                    <SettingRow
                        title={t('appearance.density.label')}
                        description={t('appearance.density.hint')}
                        action={
                            <Select value={density} onValueChange={setDensity}>
                                <SelectTrigger className="w-[220px]" aria-label={t('appearance.density.label')}>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="comfortable">{t('common.comfortable')}</SelectItem>
                                    <SelectItem value="compact">{t('common.compact')}</SelectItem>
                                </SelectContent>
                            </Select>
                        }
                    />
                    <SettingRow
                        title={t('appearance.motion.label')}
                        description={t('appearance.motion.hint')}
                        action={
                            <Switch
                                checked={reducedMotion}
                                onCheckedChange={setReducedMotion}
                                aria-label={t('appearance.motion.label')}
                            />
                        }
                    />
                    <SettingRow
                        title={t('appearance.sidebar.label')}
                        description={t('appearance.sidebar.hint')}
                        action={
                            <Switch
                                checked={sidebarHint}
                                onCheckedChange={setSidebarHint}
                                aria-label={t('appearance.sidebar.label')}
                            />
                        }
                    />
                </SettingSection>

                <div className="rounded-lg border border-border bg-muted/30 px-4 py-3 text-xs text-muted-foreground">
                    <div className="flex items-start gap-2">
                        <Monitor className="mt-0.5 size-4 shrink-0" />
                        <p>{t('appearance.note')}</p>
                    </div>
                </div>
            </div>
        </>
    );
}

Appearance.layout = {
    breadcrumbs: [
        { title: 'Settings', href: '/settings/appearance' },
        { title: 'Appearance', href: '/settings/appearance' },
    ],
};

import { Head } from '@inertiajs/react';
import { Globe, Languages, MonitorSmartphone } from 'lucide-react';
import { PageHeader } from '@/components/shared';
import { SettingRow, SettingSection } from '@/components/settings/setting-controls';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/hooks/use-i18n';
import { useStoredSetting } from '@/hooks/use-setting';

const LANGUAGES = [
    { value: 'id', label: 'Bahasa Indonesia' },
    { value: 'en', label: 'English' },
];

export default function GeneralSettings() {
    const { locale, setLocale, t } = useI18n();
    const [dateFormat, setDateFormat] = useStoredSetting('app.date_format', 'DD/MM/YYYY');
    const [numberFormat, setNumberFormat] = useStoredSetting('app.number_format', 'id-ID');
    const [pageSize, setPageSize] = useStoredSetting('app.page_size', '10');

    return (
        <>
            <Head title={t('general.title')} />

            <div className="space-y-6">
                <PageHeader title={t('general.title')} description={t('general.desc')} />

                <SettingSection
                    title={t('general.lang.title')}
                    description={t('general.lang.desc')}
                    icon={<Languages className="size-4" />}
                >
                    <SettingRow
                        title={t('general.lang.label')}
                        description={t('general.lang.hint')}
                        action={
                            <Select
                                value={locale}
                                onValueChange={(v) => setLocale(v as 'id' | 'en')}
                            >
                                <SelectTrigger className="w-55" aria-label={t('general.lang.label')}>
                                    <SelectValue placeholder="Pilih bahasa" />
                                </SelectTrigger>
                                <SelectContent>
                                    {LANGUAGES.map((item) => (
                                        <SelectItem key={item.value} value={item.value}>
                                            {item.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        }
                    />
                    <SettingRow
                        title={t('general.date.label')}
                        description={t('general.date.hint')}
                        action={
                            <Select value={dateFormat} onValueChange={setDateFormat}>
                                <SelectTrigger className="w-55" aria-label={t('general.date.label')}>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="DD/MM/YYYY">DD/MM/YYYY</SelectItem>
                                    <SelectItem value="YYYY-MM-DD">YYYY-MM-DD</SelectItem>
                                    <SelectItem value="DD MMM YYYY">DD MMM YYYY</SelectItem>
                                </SelectContent>
                            </Select>
                        }
                    />
                    <SettingRow
                        title={t('general.number.label')}
                        description={t('general.number.hint')}
                        action={
                            <Select value={numberFormat} onValueChange={setNumberFormat}>
                                <SelectTrigger className="w-55" aria-label={t('general.number.label')}>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="id-ID">Indonesia (1.234,56)</SelectItem>
                                    <SelectItem value="en-US">English (1,234.56)</SelectItem>
                                </SelectContent>
                            </Select>
                        }
                    />
                </SettingSection>

                <SettingSection
                    title={t('general.display.title')}
                    description={t('general.display.desc')}
                    icon={<MonitorSmartphone className="size-4" />}
                >
                    <SettingRow
                        title={t('general.pagesize.label')}
                        description={t('general.pagesize.hint')}
                        action={
                            <Select value={pageSize} onValueChange={setPageSize}>
                                <SelectTrigger className="w-55" aria-label={t('general.pagesize.label')}>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="10">10 {t('common.rows')}</SelectItem>
                                    <SelectItem value="25">25 {t('common.rows')}</SelectItem>
                                    <SelectItem value="50">50 {t('common.rows')}</SelectItem>
                                    <SelectItem value="100">100 {t('common.rows')}</SelectItem>
                                </SelectContent>
                            </Select>
                        }
                    />
                    <SettingRow
                        title={t('general.timezone.label')}
                        description={t('general.timezone.hint')}
                        action={
                            <div className="inline-flex items-center gap-2 rounded-md border border-border bg-muted/40 px-3 py-2 text-sm text-muted-foreground">
                                <Globe className="size-4" />
                                <span>{Intl.DateTimeFormat().resolvedOptions().timeZone || 'Local'}</span>
                            </div>
                        }
                    />
                </SettingSection>
            </div>
        </>
    );
}

GeneralSettings.layout = {
    breadcrumbs: [
        { title: 'Settings', href: '/settings/general' },
        { title: 'General Settings', href: '/settings/general' },
    ],
};

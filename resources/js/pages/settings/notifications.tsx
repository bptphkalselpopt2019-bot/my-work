import { Head } from '@inertiajs/react';
import { Bell, BellRing, Mail, MessageSquare, MonitorSmartphone } from 'lucide-react';
import { PageHeader } from '@/components/shared';
import { SettingRow, SettingSection } from '@/components/settings/setting-controls';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { useBrowserNotifications } from '@/hooks/use-browser-notifications';
import { useI18n } from '@/hooks/use-i18n';
import { useStoredBooleanSetting, useStoredSetting } from '@/hooks/use-setting';

export default function NotificationSettings() {
    const { t } = useI18n();
    const [inApp, setInApp] = useStoredBooleanSetting('notif.in_app', true);
    const [email, setEmail] = useStoredBooleanSetting('notif.email', false);
    const [taskAlerts, setTaskAlerts] = useStoredBooleanSetting('notif.task_alerts', true);
    const [approvalAlerts, setApprovalAlerts] = useStoredBooleanSetting('notif.approval_alerts', true);
    const [systemAlerts, setSystemAlerts] = useStoredBooleanSetting('notif.system_alerts', true);
    const [digest, setDigest] = useStoredSetting('notif.digest', 'realtime');
    const browser = useBrowserNotifications();

    const permissionLabel =
        browser.permission === 'granted'
            ? t('notifications.browser.granted')
            : browser.permission === 'denied'
              ? t('notifications.browser.denied')
              : browser.permission === 'unsupported'
                ? t('notifications.browser.unsupported')
                : t('notifications.browser.default');

    return (
        <>
            <Head title={t('notifications.title')} />

            <div className="space-y-6">
                <PageHeader
                    title={t('notifications.title')}
                    description={t('notifications.desc')}
                />

                <SettingSection
                    title={t('notifications.channel.title')}
                    description={t('notifications.channel.desc')}
                    icon={<Bell className="size-4" />}
                >
                    <SettingRow
                        title={t('notifications.inapp.label')}
                        description={t('notifications.inapp.hint')}
                        action={<Switch checked={inApp} onCheckedChange={setInApp} aria-label={t('notifications.inapp.label')} />}
                    />
                    <SettingRow
                        title={t('notifications.email.label')}
                        description={t('notifications.email.hint')}
                        action={<Switch checked={email} onCheckedChange={setEmail} aria-label={t('notifications.email.label')} />}
                    />
                    <SettingRow
                        title={t('notifications.digest.label')}
                        description={t('notifications.digest.hint')}
                        action={
                            <Select value={digest} onValueChange={setDigest}>
                                <SelectTrigger className="w-55" aria-label={t('notifications.digest.label')}>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="realtime">{t('common.realtime')}</SelectItem>
                                    <SelectItem value="daily">{t('common.daily')}</SelectItem>
                                    <SelectItem value="weekly">{t('common.weekly')}</SelectItem>
                                    <SelectItem value="off">{t('common.off')}</SelectItem>
                                </SelectContent>
                            </Select>
                        }
                    />
                </SettingSection>

                <SettingSection
                    title={t('notifications.browser.title')}
                    description={t('notifications.browser.desc')}
                    icon={<MonitorSmartphone className="size-4" />}
                >
                    <SettingRow
                        title={t('notifications.browser.label')}
                        description={t('notifications.browser.hint')}
                        action={
                            <Switch
                                checked={browser.enabled && browser.permission === 'granted'}
                                disabled={!browser.supported || browser.permission === 'denied'}
                                onCheckedChange={async (checked) => {
                                    if (!checked) {
                                        browser.setEnabledPreference(false);
                                        return;
                                    }
                                    const result = await browser.requestPermission();
                                    if (result !== 'granted') {
                                        browser.setEnabledPreference(false);
                                    }
                                }}
                                aria-label={t('notifications.browser.label')}
                            />
                        }
                    />
                    <SettingRow
                        title={t('notifications.browser.permission')}
                        description={permissionLabel}
                        action={
                            browser.supported && browser.permission !== 'granted' ? (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={browser.permission === 'denied'}
                                    onClick={async () => {
                                        await browser.requestPermission();
                                    }}
                                >
                                    {t('notifications.browser.request')}
                                </Button>
                            ) : (
                                <span className="text-sm text-muted-foreground">
                                    {browser.enabled && browser.permission === 'granted'
                                        ? t('notifications.browser.enabled')
                                        : t('notifications.browser.disabled')}
                                </span>
                            )
                        }
                    />
                </SettingSection>

                <SettingSection
                    title={t('notifications.type.title')}
                    description={t('notifications.type.desc')}
                    icon={<BellRing className="size-4" />}
                >
                    <SettingRow
                        title={t('notifications.task.label')}
                        description={t('notifications.task.hint')}
                        action={<Switch checked={taskAlerts} onCheckedChange={setTaskAlerts} aria-label={t('notifications.task.label')} />}
                    />
                    <SettingRow
                        title={t('notifications.approval.label')}
                        description={t('notifications.approval.hint')}
                        action={<Switch checked={approvalAlerts} onCheckedChange={setApprovalAlerts} aria-label={t('notifications.approval.label')} />}
                    />
                    <SettingRow
                        title={t('notifications.system.label')}
                        description={t('notifications.system.hint')}
                        action={<Switch checked={systemAlerts} onCheckedChange={setSystemAlerts} aria-label={t('notifications.system.label')} />}
                    />
                </SettingSection>

                <div className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                    <div className="flex items-start gap-2">
                        <MessageSquare className="mt-0.5 size-4 shrink-0" />
                        <div className="space-y-1">
                            <p>{t('notifications.note')}</p>
                            <p>{t('notifications.browser.closedNote')}</p>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}

NotificationSettings.layout = {
    breadcrumbs: [
        { title: 'Settings', href: '/settings/notifications' },
        { title: 'Notifications', href: '/settings/notifications' },
    ],
};

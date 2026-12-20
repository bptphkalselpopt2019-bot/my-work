import { Head } from '@inertiajs/react';
import { Database, HardDrive, LifeBuoy, ServerCog, Shield, Wrench } from 'lucide-react';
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

export default function SystemSettings() {
    const { t } = useI18n();
    const [autoBackup, setAutoBackup] = useStoredBooleanSetting('sys.auto_backup', false);
    const [backupFrequency, setBackupFrequency] = useStoredSetting('sys.backup_frequency', 'weekly');
    const [retention, setRetention] = useStoredSetting('sys.backup_retention', '30');
    const [maintenanceMode, setMaintenanceMode] = useStoredBooleanSetting('sys.maintenance_mode_hint', false);
    const [auditVerbose, setAuditVerbose] = useStoredBooleanSetting('sys.audit_verbose_hint', true);

    return (
        <>
            <Head title={t('system.title')} />

            <div className="space-y-6">
                <PageHeader title={t('system.title')} description={t('system.desc')} />

                <SettingSection
                    title={t('system.config.title')}
                    description={t('system.config.desc')}
                    icon={<ServerCog className="size-4" />}
                >
                    <SettingRow
                        title="Mode Pemeliharaan (indikator)"
                        description="Tandai preferensi lokal saat Anda sedang melakukan pemeliharaan. Aktivasi nyata memerlukan akses server/deploy."
                        action={<Switch checked={maintenanceMode} onCheckedChange={setMaintenanceMode} aria-label="Mode pemeliharaan" />}
                    />
                    <SettingRow
                        title="Detail Audit Log"
                        description="Tampilkan preferensi detail log lebih tinggi di tampilan admin (jika tersedia)."
                        action={<Switch checked={auditVerbose} onCheckedChange={setAuditVerbose} aria-label="Detail audit log" />}
                    />
                </SettingSection>

                <SettingSection
                    title={t('system.storage.title')}
                    description={t('system.storage.desc')}
                    icon={<HardDrive className="size-4" />}
                >
                    <SettingRow
                        title="Lokasi Penyimpanan"
                        description="File aplikasi disimpan di storage Laravel (public/private) sesuai konfigurasi server."
                        action={<span className="text-sm text-muted-foreground">Dikelola server</span>}
                    />
                    <SettingRow
                        title="Pembersihan File Sementara"
                        description="Jalankan pembersihan file sementara secara berkala melalui tugas operasi/maintenance."
                        action={<span className="text-sm text-muted-foreground">Prosedur operasional</span>}
                    />
                </SettingSection>

                <SettingSection
                    title={t('system.backup.title')}
                    description={t('system.backup.desc')}
                    icon={<Database className="size-4" />}
                >
                    <SettingRow
                        title="Jadwalkan Backup Otomatis"
                        description="Simpan preferensi jadwal backup. Pastikan scheduler server aktif agar berjalan."
                        action={<Switch checked={autoBackup} onCheckedChange={setAutoBackup} aria-label="Backup otomatis" />}
                    />
                    <SettingRow
                        title="Frekuensi Backup"
                        description="Frekuensi yang disarankan untuk backup database/file."
                        action={
                            <Select value={backupFrequency} onValueChange={setBackupFrequency}>
                                <SelectTrigger className="w-55" aria-label="Frekuensi backup">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="daily">{t('common.daily')}</SelectItem>
                                    <SelectItem value="weekly">{t('common.weekly')}</SelectItem>
                                    <SelectItem value="monthly">{t('common.monthly')}</SelectItem>
                                </SelectContent>
                            </Select>
                        }
                    />
                    <SettingRow
                        title="Retensi Backup"
                        description="Lama penyimpanan arsip backup sebelum rotasi."
                        action={
                            <Select value={retention} onValueChange={setRetention}>
                                <SelectTrigger className="w-55" aria-label="Retensi backup">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="7">7 {t('common.daily').toLowerCase()}</SelectItem>
                                    <SelectItem value="30">30 {t('common.daily').toLowerCase()}</SelectItem>
                                    <SelectItem value="90">90 {t('common.daily').toLowerCase()}</SelectItem>
                                    <SelectItem value="365">365 {t('common.daily').toLowerCase()}</SelectItem>
                                </SelectContent>
                            </Select>
                        }
                    />
                </SettingSection>

                <div className="grid gap-3 sm:grid-cols-3">
                    <div className="rounded-lg border border-border bg-card p-4">
                        <div className="flex items-center gap-2 text-sm font-medium"><Shield className="size-4 text-primary" /> Keamanan</div>
                        <p className="mt-1 text-xs text-muted-foreground">Pastikan `.env`, backup, dan storage privat tidak terekspos publik.</p>
                    </div>
                    <div className="rounded-lg border border-border bg-card p-4">
                        <div className="flex items-center gap-2 text-sm font-medium"><Wrench className="size-4 text-primary" /> Operasional</div>
                        <p className="mt-1 text-xs text-muted-foreground">Perubahan env/scheduler/deploy tetap melalui prosedur operasional resmi.</p>
                    </div>
                    <div className="rounded-lg border border-border bg-card p-4">
                        <div className="flex items-center gap-2 text-sm font-medium"><LifeBuoy className="size-4 text-primary" /> Pemulihan</div>
                        <p className="mt-1 text-xs text-muted-foreground">Uji restore backup secara berkala sebelum dibutuhkan saat insiden.</p>
                    </div>
                </div>
            </div>
        </>
    );
}

SystemSettings.layout = {
    breadcrumbs: [
        { title: 'Settings', href: '/settings/system' },
        { title: 'System Configuration', href: '/settings/system' },
    ],
};

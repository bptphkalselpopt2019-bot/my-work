import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import { initializeLocale } from '@/lib/i18n-store';
import { initializeThemeColor } from '@/lib/theme-color';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import PublicLayout from '@/layouts/public-layout';
import SettingsLayout from '@/layouts/settings/layout';

const appName = 'SIM-BPT';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
                return PublicLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: (typeof window !== 'undefined' && (JSON.parse(JSON.stringify(localStorage.getItem('app.theme_color')))) ? ({emerald:'#059669',blue:'#2563eb',violet:'#7c3aed',amber:'#d97706',rose:'#e11d48'} as any)[localStorage.getItem('app.theme_color') as string] ?? '#059669' : '#059669'),
    },
});

// This will set light / dark mode on load...
initializeTheme();
initializeLocale();
initializeThemeColor();


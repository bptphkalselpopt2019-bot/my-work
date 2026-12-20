import { useCallback, useEffect, useState } from 'react';
import {
    getBrowserNotificationPermission,
    isBrowserNotificationEnabled,
    isBrowserNotificationSupported,
    requestBrowserNotificationPermission,
    setBrowserNotificationEnabled,
    type BrowserNotificationPermission,
} from '@/lib/browser-notifications';

export function useBrowserNotifications() {
    const [supported, setSupported] = useState(false);
    const [permission, setPermission] = useState<BrowserNotificationPermission>('default');
    const [enabled, setEnabled] = useState(false);

    const sync = useCallback(() => {
        setSupported(isBrowserNotificationSupported());
        setPermission(getBrowserNotificationPermission());
        setEnabled(isBrowserNotificationEnabled());
    }, []);

    useEffect(() => {
        sync();
        const onChange = () => sync();
        window.addEventListener('browser-notification-settings-change', onChange);
        document.addEventListener('visibilitychange', onChange);
        return () => {
            window.removeEventListener('browser-notification-settings-change', onChange);
            document.removeEventListener('visibilitychange', onChange);
        };
    }, [sync]);

    const requestPermission = useCallback(async () => {
        const result = await requestBrowserNotificationPermission();
        setPermission(result);
        if (result === 'granted') {
            setBrowserNotificationEnabled(true);
            setEnabled(true);
        }
        return result;
    }, []);

    const setEnabledPreference = useCallback((value: boolean) => {
        setBrowserNotificationEnabled(value);
        setEnabled(value);
    }, []);

    return { supported, permission, enabled, requestPermission, setEnabledPreference, refresh: sync };
}

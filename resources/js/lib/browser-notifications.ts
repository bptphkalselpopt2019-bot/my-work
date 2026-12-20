export type BrowserNotificationPermission = NotificationPermission | 'unsupported';

export const BROWSER_NOTIF_ENABLED_KEY = 'notif.browser_enabled';

export function isBrowserNotificationSupported(): boolean {
    return typeof window !== 'undefined' && 'Notification' in window;
}

export function getBrowserNotificationPermission(): BrowserNotificationPermission {
    if (!isBrowserNotificationSupported()) return 'unsupported';
    return Notification.permission;
}

export function isBrowserNotificationEnabled(): boolean {
    if (typeof window === 'undefined') return false;
    return localStorage.getItem(BROWSER_NOTIF_ENABLED_KEY) === 'true';
}

export function setBrowserNotificationEnabled(enabled: boolean): void {
    if (typeof window === 'undefined') return;
    localStorage.setItem(BROWSER_NOTIF_ENABLED_KEY, enabled ? 'true' : 'false');
    window.dispatchEvent(new Event('browser-notification-settings-change'));
}

export async function requestBrowserNotificationPermission(): Promise<BrowserNotificationPermission> {
    if (!isBrowserNotificationSupported()) return 'unsupported';
    if (Notification.permission === 'granted') return 'granted';
    if (Notification.permission === 'denied') return 'denied';
    try {
        return await Notification.requestPermission();
    } catch {
        return Notification.permission;
    }
}

export function canShowBrowserNotification(): boolean {
    return (
        isBrowserNotificationSupported() &&
        Notification.permission === 'granted' &&
        isBrowserNotificationEnabled()
    );
}

export function showBrowserNotification(
    title: string,
    options?: NotificationOptions & { url?: string | null },
): void {
    if (!canShowBrowserNotification()) return;
    if (typeof document !== 'undefined' && document.visibilityState === 'visible' && document.hasFocus()) {
        return;
    }

    const { url, ...notificationOptions } = options ?? {};
    try {
        const notification = new Notification(title, {
            icon: '/favicon.svg',
            badge: '/favicon.svg',
            ...notificationOptions,
        });
        if (url) {
            notification.onclick = () => {
                window.focus();
                if (url.startsWith('/')) {
                    window.location.href = url;
                } else {
                    window.open(url, '_blank', 'noopener,noreferrer');
                }
                notification.close();
            };
        }
    } catch {
        // Ignore notification failures (e.g. unsupported options on some browsers).
    }
}

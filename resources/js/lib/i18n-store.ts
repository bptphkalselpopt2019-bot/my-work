export type Locale = 'id' | 'en';

export const LOCALE_KEY = 'app.language';
export const THEME_COLOR_KEY = 'app.theme_color';

const listeners = new Set<() => void>();
let currentLocale: Locale = 'id';

function readLocale(): Locale {
    if (typeof window === 'undefined') return 'id';
    const v = window.localStorage.getItem(LOCALE_KEY);
    return v === 'en' ? 'en' : 'id';
}

export function getLocale(): Locale {
    if (typeof window === 'undefined') return 'id';
    if (currentLocale !== readLocale()) currentLocale = readLocale();
    return currentLocale;
}

export function setLocale(locale: Locale): void {
    if (typeof window === 'undefined') return;
    currentLocale = locale;
    window.localStorage.setItem(LOCALE_KEY, locale);
    document.documentElement.lang = locale;
    listeners.forEach((l) => l());
}

export function subscribeLocale(listener: () => void): () => void {
    listeners.add(listener);
    return () => listeners.delete(listener);
}

export function initializeLocale(): void {
    if (typeof window === 'undefined') return;
    const locale = readLocale();
    currentLocale = locale;
    document.documentElement.lang = locale;
}

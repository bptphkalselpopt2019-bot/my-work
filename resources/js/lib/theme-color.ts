export type ThemeColor = 'emerald' | 'blue' | 'violet' | 'amber' | 'rose';

export const THEME_COLOR_KEY = 'app.theme_color';

type ThemeDef = {
    label: string;
    swatch: string;
    light: Record<string, string>;
    dark: Record<string, string>;
};

export const THEME_COLORS: Record<ThemeColor, ThemeDef> = {
    emerald: {
        label: 'Emerald',
        swatch: '#059669',
        light: {
            '--primary': 'oklch(0.527 0.126 165.5)',
            '--primary-foreground': 'oklch(0.99 0.005 160)',
            '--ring': 'oklch(0.596 0.145 163.225)',
            '--accent': 'oklch(0.951 0.022 165)',
            '--accent-foreground': 'oklch(0.32 0.08 165)',
            '--chart-1': 'oklch(0.596 0.145 163.225)',
            '--chart-2': 'oklch(0.685 0.169 237.323)',
            '--chart-3': 'oklch(0.769 0.188 70.08)',
            '--chart-4': 'oklch(0.606 0.25 292.717)',
            '--chart-5': 'oklch(0.637 0.237 25.331)',
            '--sidebar-primary': 'oklch(0.696 0.17 162.48)',
            '--sidebar-ring': 'oklch(0.696 0.17 162.48)',
        },
        dark: {
            '--primary': 'oklch(0.696 0.17 162.48)',
            '--primary-foreground': 'oklch(0.2 0.03 165)',
            '--ring': 'oklch(0.596 0.145 163.225)',
            '--accent': 'oklch(0.3 0.03 165)',
            '--accent-foreground': 'oklch(0.985 0 0)',
            '--chart-1': 'oklch(0.696 0.17 162.48)',
            '--chart-2': 'oklch(0.685 0.169 237.323)',
            '--chart-3': 'oklch(0.769 0.188 70.08)',
            '--chart-4': 'oklch(0.627 0.265 303.9)',
            '--chart-5': 'oklch(0.645 0.246 16.439)',
            '--sidebar-primary': 'oklch(0.696 0.17 162.48)',
            '--sidebar-ring': 'oklch(0.696 0.17 162.48)',
        },
    },
    blue: {
        label: 'Blue',
        swatch: '#2563eb',
        light: {
            '--primary': 'oklch(0.546 0.245 262.881)',
            '--primary-foreground': 'oklch(0.985 0 0)',
            '--ring': 'oklch(0.623 0.214 259.815)',
            '--accent': 'oklch(0.95 0.02 260)',
            '--accent-foreground': 'oklch(0.35 0.08 260)',
            '--chart-1': 'oklch(0.623 0.214 259.815)',
            '--chart-2': 'oklch(0.696 0.17 162.48)',
            '--chart-3': 'oklch(0.769 0.188 70.08)',
            '--chart-4': 'oklch(0.606 0.25 292.717)',
            '--chart-5': 'oklch(0.637 0.237 25.331)',
            '--sidebar-primary': 'oklch(0.623 0.214 259.815)',
            '--sidebar-ring': 'oklch(0.623 0.214 259.815)',
        },
        dark: {
            '--primary': 'oklch(0.707 0.165 254.624)',
            '--primary-foreground': 'oklch(0.2 0.03 260)',
            '--ring': 'oklch(0.623 0.214 259.815)',
            '--accent': 'oklch(0.3 0.03 260)',
            '--accent-foreground': 'oklch(0.985 0 0)',
            '--chart-1': 'oklch(0.707 0.165 254.624)',
            '--chart-2': 'oklch(0.696 0.17 162.48)',
            '--chart-3': 'oklch(0.769 0.188 70.08)',
            '--chart-4': 'oklch(0.627 0.265 303.9)',
            '--chart-5': 'oklch(0.645 0.246 16.439)',
            '--sidebar-primary': 'oklch(0.707 0.165 254.624)',
            '--sidebar-ring': 'oklch(0.707 0.165 254.624)',
        },
    },
    violet: {
        label: 'Violet',
        swatch: '#7c3aed',
        light: {
            '--primary': 'oklch(0.541 0.281 293.009)',
            '--primary-foreground': 'oklch(0.985 0 0)',
            '--ring': 'oklch(0.606 0.25 292.717)',
            '--accent': 'oklch(0.95 0.02 293)',
            '--accent-foreground': 'oklch(0.35 0.08 293)',
            '--chart-1': 'oklch(0.606 0.25 292.717)',
            '--chart-2': 'oklch(0.696 0.17 162.48)',
            '--chart-3': 'oklch(0.769 0.188 70.08)',
            '--chart-4': 'oklch(0.623 0.214 259.815)',
            '--chart-5': 'oklch(0.637 0.237 25.331)',
            '--sidebar-primary': 'oklch(0.606 0.25 292.717)',
            '--sidebar-ring': 'oklch(0.606 0.25 292.717)',
        },
        dark: {
            '--primary': 'oklch(0.702 0.183 293.541)',
            '--primary-foreground': 'oklch(0.2 0.03 293)',
            '--ring': 'oklch(0.606 0.25 292.717)',
            '--accent': 'oklch(0.3 0.03 293)',
            '--accent-foreground': 'oklch(0.985 0 0)',
            '--chart-1': 'oklch(0.702 0.183 293.541)',
            '--chart-2': 'oklch(0.696 0.17 162.48)',
            '--chart-3': 'oklch(0.769 0.188 70.08)',
            '--chart-4': 'oklch(0.707 0.165 254.624)',
            '--chart-5': 'oklch(0.645 0.246 16.439)',
            '--sidebar-primary': 'oklch(0.702 0.183 293.541)',
            '--sidebar-ring': 'oklch(0.702 0.183 293.541)',
        },
    },
    amber: {
        label: 'Amber',
        swatch: '#d97706',
        light: {
            '--primary': 'oklch(0.666 0.179 58.318)',
            '--primary-foreground': 'oklch(0.985 0 0)',
            '--ring': 'oklch(0.769 0.188 70.08)',
            '--accent': 'oklch(0.96 0.03 70)',
            '--accent-foreground': 'oklch(0.35 0.08 70)',
            '--chart-1': 'oklch(0.769 0.188 70.08)',
            '--chart-2': 'oklch(0.596 0.145 163.225)',
            '--chart-3': 'oklch(0.623 0.214 259.815)',
            '--chart-4': 'oklch(0.606 0.25 292.717)',
            '--chart-5': 'oklch(0.637 0.237 25.331)',
            '--sidebar-primary': 'oklch(0.769 0.188 70.08)',
            '--sidebar-ring': 'oklch(0.769 0.188 70.08)',
        },
        dark: {
            '--primary': 'oklch(0.828 0.189 84.429)',
            '--primary-foreground': 'oklch(0.25 0.05 70)',
            '--ring': 'oklch(0.769 0.188 70.08)',
            '--accent': 'oklch(0.32 0.03 70)',
            '--accent-foreground': 'oklch(0.985 0 0)',
            '--chart-1': 'oklch(0.828 0.189 84.429)',
            '--chart-2': 'oklch(0.696 0.17 162.48)',
            '--chart-3': 'oklch(0.707 0.165 254.624)',
            '--chart-4': 'oklch(0.702 0.183 293.541)',
            '--chart-5': 'oklch(0.645 0.246 16.439)',
            '--sidebar-primary': 'oklch(0.828 0.189 84.429)',
            '--sidebar-ring': 'oklch(0.828 0.189 84.429)',
        },
    },
    rose: {
        label: 'Rose',
        swatch: '#e11d48',
        light: {
            '--primary': 'oklch(0.645 0.246 16.439)',
            '--primary-foreground': 'oklch(0.985 0 0)',
            '--ring': 'oklch(0.645 0.246 16.439)',
            '--accent': 'oklch(0.96 0.02 16)',
            '--accent-foreground': 'oklch(0.35 0.08 16)',
            '--chart-1': 'oklch(0.645 0.246 16.439)',
            '--chart-2': 'oklch(0.596 0.145 163.225)',
            '--chart-3': 'oklch(0.769 0.188 70.08)',
            '--chart-4': 'oklch(0.623 0.214 259.815)',
            '--chart-5': 'oklch(0.606 0.25 292.717)',
            '--sidebar-primary': 'oklch(0.645 0.246 16.439)',
            '--sidebar-ring': 'oklch(0.645 0.246 16.439)',
        },
        dark: {
            '--primary': 'oklch(0.712 0.194 13.428)',
            '--primary-foreground': 'oklch(0.2 0.03 16)',
            '--ring': 'oklch(0.645 0.246 16.439)',
            '--accent': 'oklch(0.3 0.03 16)',
            '--accent-foreground': 'oklch(0.985 0 0)',
            '--chart-1': 'oklch(0.712 0.194 13.428)',
            '--chart-2': 'oklch(0.696 0.17 162.48)',
            '--chart-3': 'oklch(0.769 0.188 70.08)',
            '--chart-4': 'oklch(0.707 0.165 254.624)',
            '--chart-5': 'oklch(0.702 0.183 293.541)',
            '--sidebar-primary': 'oklch(0.712 0.194 13.428)',
            '--sidebar-ring': 'oklch(0.712 0.194 13.428)',
        },
    },
};

const listeners = new Set<() => void>();
let current: ThemeColor = 'emerald';

function readColor(): ThemeColor {
    if (typeof window === 'undefined') return 'emerald';
    const v = window.localStorage.getItem(THEME_COLOR_KEY) as ThemeColor | null;
    return v && v in THEME_COLORS ? v : 'emerald';
}

export function getThemeColor(): ThemeColor {
    if (typeof window === 'undefined') return 'emerald';
    const stored = readColor();
    if (current !== stored) current = stored;
    return current;
}

function isDark(): boolean {
    if (typeof document === 'undefined') return false;
    return document.documentElement.classList.contains('dark');
}

export function applyThemeColor(color: ThemeColor): void {
    if (typeof document === 'undefined') return;
    const def = THEME_COLORS[color];
    const vars = isDark() ? def.dark : def.light;
    const root = document.documentElement;
    Object.entries(vars).forEach(([k, v]) => root.style.setProperty(k, v));
    root.style.setProperty('--theme-swatch', def.swatch);
}

export function setThemeColor(color: ThemeColor): void {
    if (typeof window === 'undefined') return;
    current = color;
    window.localStorage.setItem(THEME_COLOR_KEY, color);
    applyThemeColor(color);
    listeners.forEach((l) => l());
}

export function subscribeThemeColor(listener: () => void): () => void {
    listeners.add(listener);
    return () => listeners.delete(listener);
}

export function initializeThemeColor(): void {
    if (typeof window === 'undefined') return;
    current = readColor();
    applyThemeColor(current);

    // Re-apply when dark/light mode toggles
    const observer = new MutationObserver((mutations) => {
        for (const m of mutations) {
            if (m.attributeName === 'class') {
                applyThemeColor(getThemeColor());
            }
        }
    });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
}

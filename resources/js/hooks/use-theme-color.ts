import { useSyncExternalStore, useCallback } from 'react';
import { getThemeColor, setThemeColor, subscribeThemeColor, type ThemeColor, THEME_COLORS } from '@/lib/theme-color';

export function useThemeColor() {
    const color = useSyncExternalStore(subscribeThemeColor, getThemeColor, () => 'emerald' as ThemeColor);
    const setColor = useCallback((c: ThemeColor) => setThemeColor(c), []);
    return { color, setColor, colors: THEME_COLORS };
}

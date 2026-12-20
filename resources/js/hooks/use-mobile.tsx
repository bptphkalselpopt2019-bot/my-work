import { useMediaQuery } from '@/hooks/use-media-query';

const MOBILE_BREAKPOINT = 768;

/** Komponen layout memakai breakpoint yang sama dengan token Tailwind. */
export function useIsMobile(): boolean {
    return useMediaQuery(`(max-width: ${MOBILE_BREAKPOINT - 1}px)`);
}

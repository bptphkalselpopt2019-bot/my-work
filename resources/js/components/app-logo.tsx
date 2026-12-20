import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    return (
        <>
            <div className="flex aspect-square size-9 items-center justify-center rounded-lg bg-linear-to-br from-emerald-500 to-emerald-700 text-white shadow-sm">
                <AppLogoIcon className="size-6" />
            </div>
            <div className="ml-1 grid flex-1 text-left">
                <span className="mb-0.5 truncate text-sm leading-tight font-bold tracking-wide text-sidebar-foreground">
                    SIM-BPT
                </span>
                <span className="truncate text-[9px] leading-tight font-medium tracking-wide text-sidebar-foreground/60 uppercase group-data-[collapsible=icon]:hidden">
                    Brigade Perlindungan Tanaman
                </span>
            </div>
        </>
    );
}

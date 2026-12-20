import { usePage } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserInfo } from '@/components/user-info';
import { UserMenuContent } from '@/components/user-menu-content';
import { useI18n } from '@/hooks/use-i18n';
import type { User } from '@/types';

export function AppUserMenu() {
    const { auth } = usePage().props;
    const user = auth.user as User | null;
    const { t } = useI18n();

    if (!user) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    className="flex max-w-[8rem] items-center gap-2 rounded-md border border-border/70 bg-background/60 px-2 py-1.5 text-left transition hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40 sm:max-w-none"
                    aria-label={t('shell.openUserMenu')}
                >
                    <span className="flex min-w-0 items-center gap-2">
                        <UserInfo user={user} />
                    </span>
                    <ChevronDown className="size-3.5 shrink-0 text-muted-foreground" />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-64 rounded-lg">
                <UserMenuContent user={user} />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

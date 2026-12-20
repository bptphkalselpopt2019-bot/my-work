import type { Auth } from '@/types/auth';
import type { NotificationItem } from '@/types/sim';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            csrf_token: string;
            auth: Auth;
            sidebarOpen: boolean;
            notifications: {
                items: NotificationItem[];
                unread: number;
            };
            [key: string]: unknown;
        };
    }
}

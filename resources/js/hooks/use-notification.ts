import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef } from 'react';
import { showBrowserNotification } from '@/lib/browser-notifications';
import type { NotificationItem } from '@/types';

export type UseNotificationReturn = {
    items: NotificationItem[];
    unread: number;
    markAllRead: () => void;
    markRead: (id: number) => void;
};

/** Notifikasi dari shared props Inertia + aksi tandai sudah dibaca. */
export function useNotification(): UseNotificationReturn {
    const { notifications } = usePage().props;
    const items = notifications?.items ?? [];
    const unread = notifications?.unread ?? 0;
    const seenIdsRef = useRef<Set<number> | null>(null);

    useEffect(() => {
        const currentIds = new Set(items.map((item) => item.id));

        if (seenIdsRef.current === null) {
            seenIdsRef.current = currentIds;
            return;
        }

        const seenIds = seenIdsRef.current;
        const fresh = items.filter(
            (item) => !seenIds.has(item.id) && !item.is_read,
        );

        // Tampilkan notifikasi browser hanya untuk item baru setelah state awal.
        for (const item of fresh.slice(0, 3)) {
            showBrowserNotification(item.title, {
                body: item.message,
                tag: `app-notification-${item.id}`,
                url: item.link ?? undefined,
            });
        }

        seenIdsRef.current = currentIds;
    }, [items]);

    const markAllRead = useCallback(() => {
        router.post('/notifikasi/baca-semua', undefined, {
            preserveScroll: true,
        });
    }, []);

    const markRead = useCallback((id: number) => {
        router.post(`/notifikasi/${id}/baca`, undefined, {
            preserveScroll: true,
        });
    }, []);

    return {
        items,
        unread,
        markAllRead,
        markRead,
    };
}

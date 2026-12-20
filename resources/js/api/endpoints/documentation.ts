import documentation from '@/routes/activity-documentation';
import monitorings from '@/routes/activity-documentation/monitorings';
import notifications from '@/routes/notifications';

/**
 * Endpoint dokumentasi kegiatan dan notifikasi.
 *
 * Catatan: tidak ada route aktif untuk modul Gallery; entri gallery sengaja
 * tidak dibuat agar tidak menjadi endpoint fiktif.
 */
export const documentationEndpoints = {
    activities: {
        list: documentation.index,
        store: documentation.store,
        monitoring: {
            store: monitorings.store,
        },
    },
    notifications: {
        read: notifications.read,
        readAll: notifications.readAll,
    },
} as const;

import { dashboard } from '@/routes';
import brigadeDashboard from '@/routes/dashboard';
import masterDatabase from '@/routes/master-database';
import isoHome from '@/routes/iso-17025';

/** Endpoint halaman dashboard/statistik yang tersedia. */
export const dashboardEndpoints = {
    dashboard,
    brigade: brigadeDashboard.brigade,
    masterDatabase: masterDatabase.index,
    isoHome: isoHome.index,
} as const;

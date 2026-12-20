import { dashboardEndpoints } from '../endpoints';
import type { InertiaRequestOptions } from '../types';
import { apiGet } from './shared';

/** Dashboard/statistik: data berasal dari props Inertia pada route terkait. */
export const dashboardService = {
    main: (options?: InertiaRequestOptions) =>
        apiGet(dashboardEndpoints.dashboard, options),
    brigade: (options?: InertiaRequestOptions) =>
        apiGet(dashboardEndpoints.brigade, options),
    masterDatabase: (options?: InertiaRequestOptions) =>
        apiGet(dashboardEndpoints.masterDatabase, options),
    isoHome: (options?: InertiaRequestOptions) =>
        apiGet(dashboardEndpoints.isoHome, options),
} as const;

/**
 * Peta rute frontend untuk navigasi, breadcrumb, dan dokumentasi.
 *
 * BUKAN pengganti Laravel routing. Laravel tetap source-of-truth untuk URL,
 * name, middleware, dan controller. File ini hanya "jembatan" ringan antara
 * route name/pattern dengan node navigasi di `config/navigation.ts`.
 *
 * Rute baru sebaiknya tetap didefinisikan di routes/*.php dengan nama route,
 * lalu ditambahkan di sini bila perlu tampil di menu/breadcrumb.
 */

export type RouteGroupId = 'public' | 'auth' | 'admin' | 'settings' | 'module';

export type RouteAccess =
    | 'public'
    | 'authenticated'
    | 'role:admin'
    | 'module:brigade'
    | 'module:iso'
    | 'module:reporting'
    | 'module:master_data';

export type RouteLayout = 'public' | 'auth' | 'admin';

export type RouteDefinition = {
    /** Nama konseptual; bukan pengganti route name Laravel. */
    name: string;
    /** Pola URL Laravel. Parameter memakai :namaParameter. */
    pattern: string;
    /** Label default untuk breadcrumb. */
    label: string;
    labelKey?: string;
    group: RouteGroupId;
    layout: RouteLayout;
    access: RouteAccess;
    module?: string;
    /** Label grup di config/navigation.ts untuk breadcrumb bertingkat. */
    navGroup?: string;
    /** Nama props Inertia yang dipakai untuk label dinamis (detail page). */
    crumbProps?: string[];
    /** URL lama yang benar-benar terdaftar di Laravel; jangan isi path hipotetis. */
    aliases?: string[];
    /** false = rute cadangan (Blog), belum dirender Laravel. */
    enabled?: boolean;
};

export const routeGroups: Record<
    RouteGroupId,
    { label: string; layout: RouteLayout; access: RouteAccess }
> = {
    public: {
        label: 'Public Routes',
        layout: 'public',
        access: 'public',
    },
    auth: {
        label: 'Authentication Routes',
        layout: 'auth',
        access: 'public',
    },
    admin: {
        label: 'Admin Routes',
        layout: 'admin',
        access: 'authenticated',
    },
    settings: {
        label: 'Settings Routes',
        layout: 'admin',
        access: 'authenticated',
    },
    module: {
        label: 'Module Routes',
        layout: 'admin',
        access: 'authenticated',
    },
};

export const publicRoutes: RouteDefinition[] = [
    {
        name: 'home',
        pattern: '/',
        label: 'Beranda',
        labelKey: 'route.home',
        group: 'public',
        layout: 'public',
        access: 'public',
    },
    {
        name: 'blog.index',
        pattern: '/blog',
        label: 'Blog',
        labelKey: 'route.blog.index',
        group: 'public',
        layout: 'public',
        access: 'public',
        enabled: false,
    },
    {
        name: 'blog.show',
        pattern: '/blog/:slug',
        label: 'Artikel',
        labelKey: 'route.blog.show',
        group: 'public',
        layout: 'public',
        access: 'public',
        crumbProps: ['post', 'article'],
        enabled: false,
    },
];

export const authRoutes: RouteDefinition[] = [
    {
        name: 'login',
        pattern: '/login',
        label: 'Masuk',
        labelKey: 'route.login',
        group: 'auth',
        layout: 'auth',
        access: 'public',
    },
    {
        name: 'password.request',
        pattern: '/forgot-password',
        label: 'Lupa Kata Sandi',
        labelKey: 'route.password.request',
        group: 'auth',
        layout: 'auth',
        access: 'public',
    },
    {
        name: 'password.reset',
        pattern: '/reset-password/:token',
        label: 'Atur Ulang Kata Sandi',
        labelKey: 'route.password.reset',
        group: 'auth',
        layout: 'auth',
        access: 'public',
    },
    {
        name: 'two-factor.login',
        pattern: '/two-factor-challenge',
        label: 'Verifikasi Dua Faktor',
        labelKey: 'route.two-factor.login',
        group: 'auth',
        layout: 'auth',
        access: 'public',
    },
    {
        name: 'password.confirm',
        pattern: '/user/confirm-password',
        label: 'Konfirmasi Kata Sandi',
        labelKey: 'route.password.confirm',
        group: 'auth',
        layout: 'auth',
        access: 'authenticated',
    },
];

export const adminRoutes: RouteDefinition[] = [
    {
        name: 'dashboard',
        pattern: '/dashboard',
        label: 'Dasbor',
        labelKey: 'route.dashboard',
        group: 'admin',
        layout: 'admin',
        access: 'authenticated',
        navGroup: 'Dashboard',
    },
    {
        name: 'dashboard.brigade',
        pattern: '/dashboard/brigade',
        label: 'Dasbor Brigade',
        labelKey: 'route.dashboard.brigade',
        group: 'admin',
        layout: 'admin',
        access: 'module:brigade',
        navGroup: 'Brigade',
        module: 'brigade',
    },
    {
        name: 'settings.profile',
        pattern: '/settings/profile',
        label: 'Profil',
        labelKey: 'route.settings.profile',
        group: 'settings',
        layout: 'admin',
        access: 'authenticated',
        navGroup: 'Settings',
    },
    {
        name: 'settings.general',
        pattern: '/settings/general',
        label: 'General Settings',
        labelKey: 'route.settings.general',
        group: 'settings',
        layout: 'admin',
        access: 'authenticated',
        navGroup: 'Settings',
    },
    {
        name: 'settings.appearance',
        pattern: '/settings/appearance',
        label: 'Appearance',
        labelKey: 'route.settings.appearance',
        group: 'settings',
        layout: 'admin',
        access: 'authenticated',
        navGroup: 'Settings',
    },
    {
        name: 'settings.notifications',
        pattern: '/settings/notifications',
        label: 'Notifications',
        labelKey: 'route.settings.notifications',
        group: 'settings',
        layout: 'admin',
        access: 'authenticated',
        navGroup: 'Settings',
    },
    {
        name: 'settings.security',
        pattern: '/settings/security',
        label: 'Security',
        labelKey: 'route.settings.security',
        group: 'settings',
        layout: 'admin',
        access: 'authenticated',
        navGroup: 'Settings',
    },
    {
        name: 'settings.system',
        pattern: '/settings/system',
        label: 'System Configuration',
        labelKey: 'route.settings.system',
        group: 'settings',
        layout: 'admin',
        access: 'authenticated',
        navGroup: 'Settings',
    },
    {
        name: 'assistant',
        pattern: '/ai-assistant',
        label: 'Asisten AI',
        labelKey: 'route.assistant',
        group: 'admin',
        layout: 'admin',
        access: 'role:admin',
        navGroup: 'Dashboard',
    },
    {
        name: 'audit-log',
        pattern: '/log-aktivitas',
        label: 'Log Aktivitas',
        labelKey: 'route.audit-log',
        group: 'admin',
        layout: 'admin',
        access: 'role:admin',
        navGroup: 'Dashboard',
    },
];

export const moduleRoutes: RouteDefinition[] = [
    {
        name: 'brigade.services',
        pattern: '/layanan-brigade',
        label: 'Layanan Brigade',
        labelKey: 'route.brigade.services',
        group: 'module',
        layout: 'admin',
        access: 'module:brigade',
        navGroup: 'Brigade',
        module: 'brigade',
    },
    {
        // routes/web.php:639 berada di group middleware role:admin.
        name: 'brigade.reference',
        pattern: '/referensi-pengendalian',
        label: 'Referensi Pengendalian OPT',
        labelKey: 'route.brigade.reference',
        group: 'module',
        layout: 'admin',
        access: 'role:admin',
        navGroup: 'Brigade',
        module: 'brigade',
    },
    {
        name: 'brigade.requests',
        pattern: '/permohonan',
        label: 'Permohonan Brigade',
        labelKey: 'route.brigade.requests',
        group: 'module',
        layout: 'admin',
        access: 'module:brigade',
        navGroup: 'Brigade',
        module: 'brigade',
    },
    {
        name: 'brigade.requests.show',
        pattern: '/permohonan/:id',
        label: 'Detail Permohonan',
        labelKey: 'route.brigade.requests.show',
        group: 'module',
        layout: 'admin',
        access: 'module:brigade',
        navGroup: 'Brigade',
        module: 'brigade',
        crumbProps: ['request', 'permohonan', 'data'],
    },
    {
        name: 'brigade.stock',
        pattern: '/stok',
        label: 'Stok & Batch',
        labelKey: 'route.brigade.stock',
        group: 'module',
        layout: 'admin',
        access: 'role:admin',
        navGroup: 'Brigade',
        module: 'brigade',
    },
    {
        name: 'brigade.assets',
        pattern: '/brigade/inventaris-aset',
        label: 'Inventaris Sarana & Prasarana',
        labelKey: 'route.brigade.assets',
        group: 'module',
        layout: 'admin',
        access: 'module:brigade',
        navGroup: 'Brigade',
        module: 'brigade',
    },
    {
        name: 'brigade.procurements',
        pattern: '/pengadaan',
        label: 'Penerimaan Barang',
        labelKey: 'route.brigade.procurements',
        group: 'module',
        layout: 'admin',
        access: 'role:admin',
        navGroup: 'Brigade',
        module: 'brigade',
    },
    {
        name: 'brigade.recap',
        pattern: '/rekap-brigade',
        label: 'Rekapitulasi Brigade',
        labelKey: 'route.brigade.recap',
        group: 'module',
        layout: 'admin',
        access: 'module:brigade',
        navGroup: 'Brigade',
        module: 'brigade',
    },
    {
        name: 'brigade.bast.show',
        pattern: '/bast/:id',
        label: 'Detail BAST',
        labelKey: 'route.brigade.bast.show',
        group: 'module',
        layout: 'admin',
        access: 'module:brigade',
        navGroup: 'Brigade',
        module: 'brigade',
        crumbProps: ['bast', 'document', 'data'],
    },
    {
        name: 'lab.requests',
        pattern: '/iso-17025/permohonan-pengujian',
        label: 'Permohonan Pengujian',
        labelKey: 'route.lab.requests',
        group: 'module',
        layout: 'admin',
        access: 'module:iso',
        navGroup: 'Laboratory',
        module: 'iso',
    },
    {
        name: 'lab.requests.show',
        pattern: '/iso-17025/permohonan-pengujian/:id',
        label: 'Detail Permohonan Pengujian',
        labelKey: 'route.lab.requests.show',
        group: 'module',
        layout: 'admin',
        access: 'module:iso',
        navGroup: 'Laboratory',
        module: 'iso',
        crumbProps: ['testRequest', 'request', 'data'],
    },
    {
        name: 'lab.review',
        pattern: '/iso-17025/kaji-ulang',
        label: 'Kaji Ulang Pengujian',
        labelKey: 'route.lab.review',
        group: 'module',
        layout: 'admin',
        access: 'module:iso',
        navGroup: 'Laboratory',
        module: 'iso',
    },
    {
        name: 'lab.records',
        pattern: '/iso-17025/rekaman-pengujian',
        label: 'Rekaman Pengujian',
        labelKey: 'route.lab.records',
        group: 'module',
        layout: 'admin',
        access: 'module:iso',
        navGroup: 'Laboratory',
        module: 'iso',
    },
    {
        name: 'lab.samples',
        pattern: '/iso-17025/sampel',
        label: 'Pengelolaan Sampel',
        labelKey: 'route.lab.samples',
        group: 'module',
        layout: 'admin',
        access: 'module:iso',
        navGroup: 'Laboratory',
        module: 'iso',
    },
    {
        name: 'iso.dashboard',
        pattern: '/iso-17025',
        label: 'Ringkasan ISO 17025',
        labelKey: 'route.iso.dashboard',
        group: 'module',
        layout: 'admin',
        access: 'role:admin',
        navGroup: 'ISO Management',
        module: 'iso',
    },
    {
        name: 'iso.documents',
        pattern: '/iso-17025/manajemen-dokumen',
        label: 'Manajemen Dokumen',
        labelKey: 'route.iso.documents',
        group: 'module',
        layout: 'admin',
        access: 'role:admin',
        navGroup: 'ISO Management',
        module: 'iso',
    },
    {
        name: 'iso.checklists',
        pattern: '/iso-17025/audit-internal/daftar-periksa',
        label: 'Daftar Periksa Audit',
        labelKey: 'route.iso.checklists',
        group: 'module',
        layout: 'admin',
        access: 'module:iso',
        navGroup: 'ISO Management',
        module: 'iso',
    },
    {
        name: 'iso.audits',
        pattern: '/iso-17025/audit-internal',
        label: 'Audit Internal',
        labelKey: 'route.iso.audits',
        group: 'module',
        layout: 'admin',
        access: 'module:iso',
        navGroup: 'ISO Management',
        module: 'iso',
    },
    {
        name: 'iso.audits.show',
        pattern: '/iso-17025/audit-internal/:isoInternalAudit',
        label: 'Detail Audit Internal',
        labelKey: 'route.iso.audits.show',
        group: 'module',
        layout: 'admin',
        access: 'module:iso',
        navGroup: 'ISO Management',
        module: 'iso',
        crumbProps: ['audit', 'internalAudit', 'record'],
    },
    {
        name: 'iso.audits.assignment',
        pattern: '/iso-17025/audit-internal/:isoInternalAudit/surat-tugas',
        label: 'Surat Tugas Audit',
        labelKey: 'route.iso.audits.assignment',
        group: 'module',
        layout: 'admin',
        access: 'module:iso',
        navGroup: 'ISO Management',
        module: 'iso',
        crumbProps: ['audit', 'internalAudit', 'record'],
    },
    {
        name: 'iso.audits.plan',
        pattern: '/iso-17025/audit-internal/:isoInternalAudit/audit-plan',
        label: 'Rencana Audit',
        labelKey: 'route.iso.audits.plan',
        group: 'module',
        layout: 'admin',
        access: 'module:iso',
        navGroup: 'ISO Management',
        module: 'iso',
        crumbProps: ['audit', 'internalAudit', 'record'],
    },
    {
        name: 'iso.nonconformities',
        pattern: '/iso-17025/ketidaksesuaian',
        label: 'Ketidaksesuaian',
        labelKey: 'route.iso.nonconformities',
        group: 'module',
        layout: 'admin',
        access: 'module:iso',
        navGroup: 'ISO Management',
        module: 'iso',
    },
    {
        name: 'iso.nonconformities.show',
        pattern: '/iso-17025/ketidaksesuaian/:nonconformity',
        label: 'Detail Ketidaksesuaian',
        labelKey: 'route.iso.nonconformities.show',
        group: 'module',
        layout: 'admin',
        access: 'module:iso',
        navGroup: 'ISO Management',
        module: 'iso',
        crumbProps: ['nonconformity', 'ncr', 'data'],
    },
    {
        name: 'iso.equipment',
        pattern: '/iso-17025/peralatan',
        label: 'Peralatan',
        labelKey: 'route.iso.equipment',
        group: 'module',
        layout: 'admin',
        access: 'role:admin',
        navGroup: 'ISO Management',
        module: 'iso',
    },
    {
        name: 'iso.personnel',
        pattern: '/iso-17025/personil',
        label: 'Personil',
        labelKey: 'route.iso.personnel',
        group: 'module',
        layout: 'admin',
        access: 'role:admin',
        navGroup: 'ISO Management',
        module: 'iso',
    },
    {
        name: 'opt.documentation',
        pattern: '/dokumentasi-kegiatan',
        label: 'Dokumentasi Kegiatan',
        labelKey: 'route.opt.documentation',
        group: 'module',
        layout: 'admin',
        access: 'module:reporting',
        navGroup: 'OPT Reporting',
        module: 'reporting',
    },
    {
        name: 'opt.dpi',
        pattern: '/pelaporan-dpi',
        label: 'Pelaporan DPI',
        labelKey: 'route.opt.dpi',
        group: 'module',
        layout: 'admin',
        access: 'module:reporting',
        navGroup: 'OPT Reporting',
        module: 'reporting',
    },
    {
        // routes/web.php:707 mendaftarkan /serangan-opt melalui Route::inertia.
        name: 'opt.attack',
        pattern: '/serangan-opt',
        label: 'Serangan OPT',
        labelKey: 'route.opt.attack',
        group: 'module',
        layout: 'admin',
        access: 'role:admin',
        navGroup: 'OPT Reporting',
        module: 'reporting',
    },
    {
        // routes/web.php:163 memakai {hazardType}; /banjir adalah nilai parameter.
        name: 'opt.dpi.recap',
        pattern: '/rekapitulasi-dpi/:hazardType',
        label: 'Rekapitulasi DPI',
        labelKey: 'route.opt.dpi.recap',
        group: 'module',
        layout: 'admin',
        access: 'module:reporting',
        navGroup: 'OPT Reporting',
        module: 'reporting',
    },
    {
        name: 'opt.recap',
        pattern: '/rekapitulasi-opt',
        label: 'Rekapitulasi Laporan OPT',
        labelKey: 'route.opt.recap',
        group: 'module',
        layout: 'admin',
        access: 'module:reporting',
        navGroup: 'OPT Reporting',
        module: 'reporting',
    },
    {
        name: 'opt.area',
        pattern: '/pendataan-opt',
        label: 'Pendataan Luas OPT',
        labelKey: 'route.opt.area',
        group: 'module',
        layout: 'admin',
        access: 'module:reporting',
        navGroup: 'OPT Reporting',
        module: 'reporting',
    },
    {
        name: 'opt.reports',
        pattern: '/laporan',
        label: 'Laporan',
        labelKey: 'route.opt.reports',
        group: 'module',
        layout: 'admin',
        access: 'role:admin',
        navGroup: 'OPT Reporting',
        module: 'reporting',
    },
    {
        name: 'master.dashboard',
        pattern: '/master-database',
        label: 'Dashboard Master Data',
        labelKey: 'route.master.dashboard',
        group: 'module',
        layout: 'admin',
        access: 'module:master_data',
        navGroup: 'Master Data',
        module: 'master_data',
    },
    {
        name: 'master.regions',
        pattern: '/wilayah',
        label: 'Wilayah',
        labelKey: 'route.master.regions',
        group: 'module',
        layout: 'admin',
        access: 'module:master_data',
        navGroup: 'Master Data',
        module: 'master_data',
    },
    {
        name: 'master.api.regions',
        pattern: '/master-data/regions',
        label: 'Wilayah Administrasi',
        labelKey: 'route.master.api.regions',
        group: 'module',
        layout: 'admin',
        access: 'module:master_data',
        navGroup: 'Master Data',
        module: 'master_data',
    },
    {
        name: 'master.api.categories',
        pattern: '/master-data/pesticide-categories',
        label: 'Kategori dan Referensi',
        labelKey: 'route.master.api.categories',
        group: 'module',
        layout: 'admin',
        access: 'module:master_data',
        navGroup: 'Master Data',
        module: 'master_data',
    },
    {
        name: 'master.api.users',
        pattern: '/master-data/users',
        label: 'Pegawai dan Petugas',
        labelKey: 'route.master.api.users',
        group: 'module',
        layout: 'admin',
        access: 'module:master_data',
        navGroup: 'Master Data',
        module: 'master_data',
    },
    {
        name: 'master.api.workUnits',
        pattern: '/master-data/work-units',
        label: 'Unit Kerja',
        labelKey: 'route.master.api.workUnits',
        group: 'module',
        layout: 'admin',
        access: 'module:master_data',
        navGroup: 'Master Data',
        module: 'master_data',
    },
    {
        name: 'master.api.commodities',
        pattern: '/master-data/commodities',
        label: 'Komoditas Pertanian',
        labelKey: 'route.master.api.commodities',
        group: 'module',
        layout: 'admin',
        access: 'module:master_data',
        navGroup: 'Master Data',
        module: 'master_data',
    },
    {
        name: 'master.api.optTargets',
        pattern: '/master-data/opt-targets',
        label: 'Jenis OPT',
        labelKey: 'route.master.api.optTargets',
        group: 'module',
        layout: 'admin',
        access: 'module:master_data',
        navGroup: 'Master Data',
        module: 'master_data',
    },
    {
        name: 'master.api.measurementUnits',
        pattern: '/master-data/measurement-units',
        label: 'Satuan Pengukuran',
        labelKey: 'route.master.api.measurementUnits',
        group: 'module',
        layout: 'admin',
        access: 'module:master_data',
        navGroup: 'Master Data',
        module: 'master_data',
    },
    {
        name: 'master.api.pesticides',
        pattern: '/master-data/pesticides',
        label: 'Produk Pestisida',
        labelKey: 'route.master.api.pesticides',
        group: 'module',
        layout: 'admin',
        access: 'module:master_data',
        navGroup: 'Master Data',
        module: 'master_data',
    },
    {
        name: 'master.pesticides',
        pattern: '/pestisida',
        label: 'Pestisida (Legacy)',
        labelKey: 'route.master.pesticides',
        group: 'module',
        layout: 'admin',
        access: 'module:master_data',
        navGroup: 'Master Data',
        module: 'master_data',
    },
    {
        name: 'users.index',
        pattern: '/pengguna',
        label: 'Pegawai dan Petugas (Legacy)',
        labelKey: 'route.users.index',
        group: 'module',
        layout: 'admin',
        access: 'role:admin',
        navGroup: 'Master Data',
    },
    {
        name: 'master.optTargets',
        pattern: '/opt-sasaran',
        label: 'Jenis OPT (Legacy)',
        labelKey: 'route.master.optTargets',
        group: 'module',
        layout: 'admin',
        access: 'module:master_data',
        navGroup: 'Master Data',
        module: 'master_data',
    },
];

export const routeMap: RouteDefinition[] = [
    ...publicRoutes,
    ...authRoutes,
    ...adminRoutes,
    ...moduleRoutes,
];

function normalizePath(path: string): string {
    const pathname = path.split(/[?#]/)[0] || '/';

    return pathname.length > 1 && pathname.endsWith('/')
        ? pathname.slice(0, -1)
        : pathname;
}

function segments(path: string): string[] {
    return normalizePath(path).split('/').filter(Boolean);
}

function specificity(pattern: string): number {
    return segments(pattern).reduce(
        (total, segment) => total + (segment.startsWith(':') ? 1 : 2),
        0,
    );
}

/** Cocokkan pathname dengan pola `:parameter`. */
export function matchesPathPattern(pathname: string, pattern: string): boolean {
    const current = segments(pathname);
    const expected = segments(pattern);

    return (
        current.length === expected.length &&
        expected.every(
            (segment, index) =>
                segment.startsWith(':') || segment === current[index],
        )
    );
}

function extractParams(
    pathname: string,
    pattern: string,
): Record<string, string> {
    const params: Record<string, string> = {};

    segments(pattern).forEach((segment, index) => {
        if (!segment.startsWith(':')) {
            return;
        }

        const key = segment.slice(1);
        const value = segments(pathname)[index];

        if (key && value) {
            try {
                params[key] = decodeURIComponent(value);
            } catch {
                params[key] = value;
            }
        }
    });

    return params;
}

const activeRoutes = routeMap
    .filter((route) => route.enabled !== false)
    .slice()
    .sort((a, b) => specificity(b.pattern) - specificity(a.pattern));

/** Temukan definisi rute paling spesifik untuk pathname saat ini. */
export function matchRouteByPath(pathname: string): {
    route: RouteDefinition;
    params: Record<string, string>;
} | null {
    for (const route of activeRoutes) {
        for (const candidate of [route.pattern, ...(route.aliases ?? [])]) {
            if (matchesPathPattern(pathname, candidate)) {
                return {
                    route,
                    params: extractParams(pathname, candidate),
                };
            }
        }
    }

    return null;
}

export function getRouteByName(name: string): RouteDefinition | undefined {
    return routeMap.find((route) => route.name === name);
}

export function getRoutesByGroup(group: RouteGroupId): RouteDefinition[] {
    return routeMap.filter((route) => route.group === group);
}

/** Bangun URL dari nama rute + parameter dinamis. */
export function routePath(
    name: string,
    params: Record<string, string | number> = {},
): string | null {
    const route = getRouteByName(name);

    if (!route) {
        return null;
    }

    return route.pattern.replace(/:([A-Za-z0-9_]+)/g, (_, key: string) => {
        const value = params[key];

        return value === undefined
            ? `:${key}`
            : encodeURIComponent(String(value));
    });
}

const LABEL_KEYS = [
    'title',
    'number',
    'audit_code',
    'request_number',
    'report_number',
    'letter_number',
    'name',
    'label',
    'code',
    'nomor',
    'kode',
] as const;

function labelFromValue(value: unknown, depth = 0): string | undefined {
    if (typeof value === 'string' && value.trim()) {
        return value.trim();
    }

    if (typeof value === 'number') {
        return String(value);
    }

    if (value && typeof value === 'object' && depth < 1) {
        const record = value as Record<string, unknown>;

        for (const key of LABEL_KEYS) {
            const label = labelFromValue(record[key], depth + 1);

            if (label) {
                return label;
            }
        }
    }

    return undefined;
}

/**
 * Ambil label dinamis untuk breadcrumb detail dari props Inertia.
 * Contoh: props.audit.number pada halaman detail audit internal.
 */
export function resolveBreadcrumbLabel(
    pathname: string,
    props: Record<string, unknown> = {},
): string | undefined {
    const match = matchRouteByPath(pathname);

    if (!match?.route.crumbProps) {
        return undefined;
    }

    for (const key of match.route.crumbProps) {
        const label = labelFromValue(props[key]);

        if (label) {
            return label;
        }
    }

    return undefined;
}

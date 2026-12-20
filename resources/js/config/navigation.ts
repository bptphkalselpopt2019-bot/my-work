import {
    Activity,
    Archive,
    ArchiveRestore,
    BarChart3,
    Bell,
    BookOpenCheck,
    Bot,
    Boxes,
    BriefcaseBusiness,
    Bug,
    ClipboardCheck,
    Database,
    Files,
    FlaskConical,
    HardDrive,
    Languages,
    LayoutGrid,
    Leaf,
    MapPinned,
    PackageOpen,
    Printer,
    ServerCog,
    Settings2,
    ShieldCheck,
    SlidersHorizontal,
    Tags,
    Users,
    UsersRound,
    Warehouse,
    Wheat,
    Wrench,
    type LucideIcon,
} from 'lucide-react';
import {
    matchRouteByPath,
    matchesPathPattern,
    resolveBreadcrumbLabel,
    routePath,
} from './route-map';
import type { BreadcrumbItem, User } from '@/types';

export type NavigationLink = {
    title: string;
    /** i18n key; when present, renderers should prefer t(titleKey). */
    titleKey?: string;
    href: string;
    icon: LucideIcon;
    exact?: boolean;
    activePaths?: string[];
    adminActivePaths?: string[];
    /** Pola tambahan untuk halaman detail, mis. '/iso-17025/audit-internal/:id'. */
    matchPaths?: string[];
    adminOnly?: boolean;
    /** Penanda ketersediaan implementasi, dipakai untuk menu Master Data. */
    status?: 'active' | 'legacy' | 'unavailable';
    /** Label ringkas yang ditampilkan di samping judul menu. */
    statusLabel?: string;
    statusLabelKey?: string;
};

export type NavigationGroup = {
    label: string;
    labelKey?: string;
    icon: LucideIcon;
    items: NavigationLink[];
    accessModule?: string;
};

export const homeLink: NavigationLink = {
    title: 'Dasbor',
    titleKey: 'nav.dashboard',
    href: '/dashboard',
    icon: LayoutGrid,
    exact: true,
};

export type SettingsNavGroup = {
    label: string;
    labelKey?: string;
    items: NavigationLink[];
};

/** Menu Settings dipakai ulang oleh sidebar dan layout Settings. */
export const settingsNavGroups: SettingsNavGroup[] = [
    {
        label: 'System Settings',
        labelKey: 'settings.group.system',
        items: [
            {
                title: 'Profil',
                titleKey: 'nav.profile',
                href: '/settings/profile',
                icon: Users,
            },
            {
                title: 'General Settings',
                titleKey: 'nav.general',
                href: '/settings/general',
                icon: Languages,
            },
            {
                title: 'Appearance',
                titleKey: 'nav.appearance',
                href: '/settings/appearance',
                icon: SlidersHorizontal,
            },
            {
                title: 'Notifications',
                titleKey: 'nav.notifications',
                href: '/settings/notifications',
                icon: Bell,
            },
            {
                title: 'Security',
                titleKey: 'nav.security',
                href: '/settings/security',
                icon: ShieldCheck,
            },
            {
                title: 'System Configuration',
                titleKey: 'nav.system',
                href: '/settings/system',
                icon: ServerCog,
            },
        ],
    },
];

export const settingsLinks: NavigationLink[] = settingsNavGroups.flatMap(
    (group) => group.items,
);

export const navigationGroups: NavigationGroup[] = [
    {
        label: 'Dashboard',
        icon: LayoutGrid,
        items: [
            homeLink,
            {
                title: 'Asisten AI',
                titleKey: 'nav.assistant',
                href: '/ai-assistant',
                icon: Bot,
                exact: true,
                adminOnly: true,
            },
            {
                title: 'Log Aktivitas',
                titleKey: 'nav.auditLog',
                href: '/log-aktivitas',
                icon: Activity,
                exact: true,
                adminOnly: true,
            },
        ],
    },
    {
        label: 'Brigade',
        icon: BriefcaseBusiness,
        accessModule: 'brigade',
        items: [
            {
                title: 'Dasbor Brigade',
                href: '/dashboard/brigade',
                icon: LayoutGrid,
                exact: true,
            },
            {
                title: 'Layanan Brigade',
                titleKey: 'nav.brigade.services',
                href: '/layanan-brigade',
                icon: BriefcaseBusiness,
                activePaths: ['/bast', '/riwayat-bantuan'],
                adminActivePaths: ['/verifikasi', '/pengeluaran'],
            },
            {
                title: 'Permohonan Brigade',
                titleKey: 'nav.brigade.requests',
                href: '/permohonan',
                icon: ClipboardCheck,
            },
            {
                title: 'Stok & Batch',
                href: '/stok',
                icon: Warehouse,
                adminOnly: true,
            },
            {
                title: 'Inventaris Sarana & Prasarana',
                href: '/brigade/inventaris-aset',
                icon: Archive,
            },
            {
                title: 'Penerimaan Barang',
                titleKey: 'nav.brigade.procurements',
                href: '/pengadaan',
                icon: PackageOpen,
                adminOnly: true,
            },
            {
                title: 'Permohonan Stok',
                href: '/permohonan-stok',
                icon: Boxes,
                adminOnly: true,
            },
            {
                title: 'Rekapitulasi Brigade',
                titleKey: 'nav.brigade.recap',
                href: '/rekap-brigade',
                icon: BarChart3,
            },
            {
                title: 'Referensi Pengendalian OPT',
                titleKey: 'nav.brigade.reference',
                href: '/referensi-pengendalian',
                icon: BookOpenCheck,
                // Rute ini berada di group role:admin di routes/web.php.
                adminOnly: true,
            },
        ],
    },
    {
        label: 'Laboratory',
        icon: FlaskConical,
        accessModule: 'iso',
        items: [
            {
                title: 'Permohonan Pengujian',
                titleKey: 'nav.lab.requests',
                href: '/iso-17025/permohonan-pengujian',
                icon: ClipboardCheck,
            },
            {
                title: 'Kaji Ulang Pengujian',
                titleKey: 'nav.lab.review',
                href: '/iso-17025/kaji-ulang',
                icon: ClipboardCheck,
            },
            {
                title: 'Rekaman Pengujian',
                titleKey: 'nav.lab.records',
                href: '/iso-17025/rekaman-pengujian',
                icon: ClipboardCheck,
            },
            {
                title: 'Verifikasi Hasil Uji',
                href: '/iso-17025/verifikasi-hasil-uji',
                icon: ShieldCheck,
            },
            {
                title: 'Cetak LHU & Tanda Terima',
                href: '/iso-17025/cetak-lhu',
                icon: Printer,
            },
            {
                title: 'Arsip Pengujian',
                href: '/iso-17025/arsip-pengujian',
                icon: Archive,
            },
            {
                title: 'Pengendalian Mutu',
                href: '/iso-17025/pengendalian-mutu',
                icon: ClipboardCheck,
            },
            {
                title: 'Metode & Reagen',
                href: '/iso-17025/metode-reagen',
                icon: FlaskConical,
            },
            {
                title: 'Parameter Pengujian',
                href: '/iso-17025/parameter-pengujian',
                icon: SlidersHorizontal,
            },
            {
                title: 'Pengelolaan Sampel',
                titleKey: 'nav.lab.samples',
                href: '/iso-17025/sampel',
                icon: PackageOpen,
            },
        ],
    },
    {
        label: 'ISO Management',
        icon: ShieldCheck,
        accessModule: 'iso',
        items: [
            {
                title: 'Ringkasan ISO 17025',
                titleKey: 'nav.iso.summary',
                href: '/iso-17025',
                icon: FlaskConical,
                exact: true,
                adminOnly: true,
            },
            {
                title: 'Manajemen Dokumen',
                titleKey: 'nav.iso.documents',
                href: '/iso-17025/manajemen-dokumen',
                icon: Files,
                adminOnly: true,
            },
            {
                title: 'Daftar Periksa Audit',
                titleKey: 'nav.iso.checklists',
                href: '/iso-17025/audit-internal/daftar-periksa',
                icon: ClipboardCheck,
                exact: true,
            },
            {
                title: 'Audit Internal',
                titleKey: 'nav.iso.audits',
                href: '/iso-17025/audit-internal',
                icon: ClipboardCheck,
                exact: true,
                matchPaths: [
                    '/iso-17025/audit-internal/:isoInternalAudit',
                    '/iso-17025/audit-internal/:isoInternalAudit/surat-tugas',
                    '/iso-17025/audit-internal/:isoInternalAudit/audit-plan',
                ],
            },
            {
                title: 'Ketidaksesuaian',
                titleKey: 'nav.iso.nonconformities',
                href: '/iso-17025/ketidaksesuaian',
                icon: ClipboardCheck,
            },
            {
                title: 'Peralatan',
                titleKey: 'nav.iso.equipment',
                href: '/iso-17025/peralatan',
                icon: Wrench,
                adminOnly: true,
            },
            {
                title: 'Kalibrasi & Pengecekan',
                href: '/iso-17025/kalibrasi',
                icon: ClipboardCheck,
                adminOnly: true,
            },
            {
                title: 'Personil',
                titleKey: 'nav.iso.personnel',
                href: '/iso-17025/personil',
                icon: UsersRound,
                adminOnly: true,
            },
        ],
    },
    {
        label: 'OPT Reporting',
        icon: BarChart3,
        accessModule: 'reporting',
        items: [
            {
                title: 'Dokumentasi Kegiatan',
                titleKey: 'nav.opt.documentation',
                href: '/dokumentasi-kegiatan',
                icon: Files,
            },
            {
                title: 'Pelaporan DPI',
                titleKey: 'nav.opt.dpi',
                href: '/pelaporan-dpi',
                icon: Bug,
                status: 'unavailable',
                statusLabel: 'Belum tersedia',
            },
            {
                title: 'Laporan Periode',
                href: '/laporan-periode',
                icon: BarChart3,
            },
            {
                title: 'Rekapitulasi Laporan OPT',
                titleKey: 'nav.opt.optRecap',
                href: '/rekapitulasi-opt',
                icon: Bug,
            },
            {
                title: 'Pendataan Luas OPT',
                titleKey: 'nav.opt.area',
                href: '/pendataan-opt',
                icon: Leaf,
            },
            {
                title: 'Serangan OPT',
                titleKey: 'nav.opt.attack',
                href: '/serangan-opt',
                icon: Bug,
                status: 'unavailable',
                statusLabel: 'Belum tersedia',
            },
            {
                title: 'Rekap Banjir',
                href: '/rekapitulasi-dpi/banjir',
                icon: Bug,
            },
            {
                title: 'Rekap Kekeringan',
                href: '/rekapitulasi-dpi/kekeringan',
                icon: Bug,
            },
            {
                title: 'Rekap Kebakaran',
                href: '/rekapitulasi-dpi/kebakaran',
                icon: Bug,
            },
            {
                title: 'Laporan',
                titleKey: 'nav.opt.reports',
                href: '/laporan',
                icon: BarChart3,
                adminOnly: true,
            },
        ],
    },
    {
        label: 'Master Data',
        icon: Database,
        accessModule: 'master_data',
        items: [
            {
                title: 'Dashboard Master Data',
                titleKey: 'nav.master.dashboard',
                href: '/master-database',
                icon: Database,
                adminOnly: true,
            },
            {
                title: 'Wilayah Administrasi',
                titleKey: 'nav.master.adminRegions',
                href: '/master-data/regions',
                icon: MapPinned,
                adminOnly: true,
                status: 'active',
                statusLabel: 'API',
            },
            {
                title: 'Pegawai dan Petugas',
                titleKey: 'nav.master.users',
                href: '/master-data/users',
                icon: UsersRound,
                adminOnly: true,
                status: 'active',
                statusLabel: 'API',
                matchPaths: ['/pengguna'],
            },
            {
                title: 'Unit Kerja',
                titleKey: 'nav.master.workUnits',
                href: '/master-data/work-units',
                icon: Boxes,
                adminOnly: true,
                status: 'active',
                statusLabel: 'Belum operasional',
            },
            {
                title: 'Komoditas Pertanian',
                titleKey: 'nav.master.commodities',
                href: '/master-data/commodities',
                icon: Wheat,
                adminOnly: true,
                status: 'active',
                statusLabel: 'API',
            },
            {
                title: 'Jenis OPT',
                titleKey: 'nav.master.optTargets',
                href: '/master-data/opt-targets',
                icon: Bug,
                adminOnly: true,
                status: 'active',
                statusLabel: 'API',
                matchPaths: ['/opt-sasaran'],
            },
            {
                title: 'Satuan Pengukuran',
                titleKey: 'nav.master.measurementUnits',
                href: '/master-data/measurement-units',
                icon: SlidersHorizontal,
                adminOnly: true,
                status: 'active',
                statusLabel: 'API',
            },
            {
                title: 'Kategori dan Referensi',
                titleKey: 'nav.master.categories',
                href: '/master-data/pesticide-categories',
                icon: Tags,
                adminOnly: true,
                status: 'active',
                statusLabel: 'API',
                matchPaths: ['/golongan', '/bahan-aktif'],
            },
            {
                title: 'Produk Pestisida',
                titleKey: 'nav.master.pesticides',
                href: '/master-data/pesticides',
                icon: PackageOpen,
                adminOnly: true,
                status: 'active',
                statusLabel: 'API',
                matchPaths: ['/pestisida'],
            },
            {
                title: 'Riwayat Perubahan',
                href: '/log-aktivitas?search=master_data.',
                icon: Activity,
                adminOnly: true,
                activePaths: ['/log-aktivitas'],
            },
        ],
    },
    {
        label: 'Settings',
        icon: Settings2,
        items: settingsLinks,
    },
];

export function isNavLinkActive(
    current: string,
    link: NavigationLink,
): boolean {
    const patterns = [link.href, ...(link.matchPaths ?? [])];

    if (patterns.some((pattern) => matchesPathPattern(current, pattern))) {
        return true;
    }

    const activePaths = [
        ...(link.activePaths ?? []),
        ...(link.adminActivePaths ?? []),
    ];

    return (
        (!link.exact && current.startsWith(`${link.href}/`)) ||
        activePaths.some(
            (path) =>
                matchesPathPattern(current, path) ||
                current === path ||
                current.startsWith(`${path}/`),
        )
    );
}

export function getVisibleNavigationGroups(
    user: User | null,
    modules: string[] = [],
): NavigationGroup[] {
    const isAdmin = user?.role === 'admin';

    return navigationGroups
        .map((group) => ({
            ...group,
            items: group.items
                .filter((item) => !item.adminOnly || isAdmin)
                .map((item) =>
                    isAdmin && item.adminActivePaths
                        ? {
                              ...item,
                              activePaths: [
                                  ...(item.activePaths ?? []),
                                  ...item.adminActivePaths,
                              ],
                          }
                        : item,
                ),
        }))
        .filter(
            (group) =>
                group.items.length > 0 &&
                (isAdmin ||
                    !group.accessModule ||
                    modules.includes(group.accessModule)),
        );
}

export function getNavigationTrail(
    current: string,
    user: User | null,
    modules: string[] = [],
): { group: NavigationGroup; item: NavigationLink } | null {
    for (const group of getVisibleNavigationGroups(user, modules)) {
        const item = group.items.find((candidate) =>
            isNavLinkActive(current, candidate),
        );

        if (item) {
            return { group, item };
        }
    }

    return null;
}

export function buildAutoBreadcrumbs(
    current: string,
    user: User | null,
    modules: string[] = [],
    props: Record<string, unknown> = {},
): BreadcrumbItem[] {
    const trail = getNavigationTrail(current, user, modules);
    const dynamicLabel = resolveBreadcrumbLabel(current, props);
    const matched = matchRouteByPath(current);

    if (!trail) {
        // Fallback untuk halaman admin yang belum punya node menu eksplisit.
        if (!matched || matched.route.layout !== 'admin') {
            return [{ title: 'Dasbor', titleKey: 'nav.dashboard', href: '/dashboard' }];
        }

        const groupHref = matched.route.navGroup
            ? navigationGroups.find(
                  (group) => group.label === matched.route.navGroup,
              )?.items[0]?.href
            : undefined;
        const crumbs: BreadcrumbItem[] = [
            { title: 'Dasbor', titleKey: 'nav.dashboard', href: '/dashboard' },
        ];

        const label = dynamicLabel ?? matched.route.label;
        const redundantGroup =
            matched.route.navGroup !== undefined &&
            label.toLowerCase().includes(matched.route.navGroup.toLowerCase());

        if (
            matched.route.navGroup &&
            matched.route.navGroup !== 'Dashboard' &&
            groupHref &&
            !redundantGroup
        ) {
            crumbs.push({ title: matched.route.navGroup, titleKey: navigationGroups.find((g)=>g.label===matched.route.navGroup)?.labelKey, href: groupHref });
        }

        crumbs.push({
            title: dynamicLabel ?? (matched.route.labelKey ? '' : matched.route.label),
            titleKey: dynamicLabel ? undefined : matched.route.labelKey,
            href: current,
        });

        return crumbs;
    }

    if (trail.group.label === 'Dashboard') {
        return [
            {
                title: dynamicLabel ?? (trail.item.titleKey ? '' : trail.item.title),
                titleKey: dynamicLabel ? undefined : trail.item.titleKey,
                href: current,
            },
        ];
    }

    const itemLabel = dynamicLabel ?? trail.item.title;
    const redundantGroup = itemLabel
        .toLowerCase()
        .includes(trail.group.label.toLowerCase());

    return [
        { title: 'Dasbor', titleKey: 'nav.dashboard', href: '/dashboard' },
        ...(redundantGroup
            ? []
            : [{ title: trail.group.label, href: trail.group.items[0].href }]),
        { title: itemLabel, href: current },
    ];
}

/** Hilangkan crumb ganda yang identik setelah auto-merge. */
function dedupeBreadcrumbs(items: BreadcrumbItem[]): BreadcrumbItem[] {
    return items.filter(
        (item, index) =>
            index === 0 ||
            item.href !== items[index - 1].href ||
            item.title !== items[index - 1].title,
    );
}

/** Gabungkan prefix otomatis dengan breadcrumb eksplisit dari halaman. */
export function mergeBreadcrumbs(
    auto: BreadcrumbItem[],
    explicit?: BreadcrumbItem[],
): BreadcrumbItem[] {
    if (!explicit || explicit.length === 0) {
        return dedupeBreadcrumbs(auto);
    }

    const first = explicit[0];
    const existingIndex = first.href
        ? auto.findIndex((item) => item.href === first.href)
        : -1;

    if (existingIndex < 0) {
        return dedupeBreadcrumbs([...auto.slice(0, -1), ...explicit]);
    }

    const isLeaf = existingIndex === auto.length - 1;
    const sameTitle = auto[existingIndex].title === first.title;
    // Crumb grup tetap dipertahankan walaupun URL-nya sama dengan halaman
    // eksplisit (misal grup Settings yang landingsnya /settings/profile).
    const prefixEnd = !isLeaf && !sameTitle ? existingIndex + 1 : existingIndex;

    return dedupeBreadcrumbs([...auto.slice(0, prefixEnd), ...explicit]);
}

export type PublicModuleLink = {
    label: string;
    href: string;
    module?: string;
    adminOnly?: boolean;
    footer?: boolean;
};

/** Navigasi publik: satu sumber untuk header dan footer. */
export const publicSectionLinks = [
    { label: 'Beranda', href: '/' },
    { label: 'Fitur', href: '/#fitur' },
    { label: 'Alur Kerja', href: '/#alur' },
];

export const publicModuleLinks: PublicModuleLink[] = [
    { label: 'Dashboard', href: '/dashboard' },
    {
        label: 'Brigade',
        href: '/layanan-brigade',
        module: 'brigade',
        footer: true,
    },
    {
        label: 'Laboratory',
        href: '/iso-17025/permohonan-pengujian',
        module: 'iso',
        footer: true,
    },
    {
        label: 'ISO Management',
        href: '/iso-17025',
        module: 'iso',
        footer: true,
    },
    {
        label: 'OPT Reporting',
        href: '/rekapitulasi-opt',
        module: 'reporting',
        footer: true,
    },
    {
        label: 'Master Data',
        href: '/master-database',
        module: 'master_data',
        footer: true,
    },
    { label: 'User Management', href: '/pengguna', adminOnly: true },
    { label: 'Settings', href: '/settings/profile' },
];

/** Filter modul publik sesuai hak akses yang dikirim Laravel. */
export function getVisiblePublicModuleLinks(
    user: User | null,
    modules: string[] = [],
): PublicModuleLink[] {
    const isAdmin = user?.role === 'admin';

    return publicModuleLinks.filter(
        (link) =>
            (!link.adminOnly || isAdmin) &&
            (!link.module || isAdmin || modules.includes(link.module)),
    );
}

/** Re-export helper untuk konsumen yang sudah mengimpor config navigasi. */
export {
    matchRouteByPath,
    matchesPathPattern,
    resolveBreadcrumbLabel,
    routePath,
};

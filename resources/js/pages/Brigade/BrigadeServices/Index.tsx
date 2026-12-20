import { Head, Link, usePage } from '@inertiajs/react';
import {
    Activity,
    ArrowUpRight,
    Archive,
    BarChart3,
    Bug,
    CalendarDays,
    ClipboardCheck,
    ClipboardList,
    CloudRain,
    FileCheck2,
    History,
    Truck,
    type LucideIcon,
} from 'lucide-react';
import { PageHeader } from '@/components/sim/page-header';
import type { User } from '@/types';

type Service = {
    title: string;
    description: string;
    href: string;
    icon: LucideIcon;
    label: string;
    tone: string;
    unavailable?: boolean;
};

type ServiceGroup = {
    title: string;
    description: string;
    services: Service[];
};

const dpiService: Service = {
    title: 'Pelaporan DPI',
    description:
        'Laporkan kebanjiran, kekeringan, atau kebakaran yang berdampak pada pertanian.',
    href: '/pelaporan-dpi',
    icon: CloudRain,
    label: 'Dampak Iklim',
    tone: 'bg-orange-50 text-orange-700 ring-orange-200',
    unavailable: true,
};

const periodReportService: Service = {
    title: 'Pelaporan Berkala Petugas POPT',
    description:
        'Lengkapi laporan OPT, DPI, luas tanam, dan curah hujan per periode.',
    href: '/laporan-periode',
    icon: CalendarDays,
    label: 'Pelaporan Berkala',
    tone: 'bg-indigo-50 text-indigo-700 ring-indigo-200',
};

const controlActivityService: Service = {
    title: 'Kegiatan Pengendalian OPT/DPI',
    description:
        'Catat kegiatan, metode, luas penanganan, dokumentasi, dan bahan yang dikeluarkan dari stok.',
    href: '/dokumentasi-kegiatan',
    icon: Activity,
    label: 'Kegiatan Lapangan',
    tone: 'bg-teal-50 text-teal-700 ring-teal-200',
};

const assetService: Service = {
    title: 'Inventaris Sarana & Prasarana',
    description:
        'Kelola aset, peminjaman, pengembalian, kerusakan, dan pemeliharaan.',
    href: '/brigade/inventaris-aset',
    icon: Archive,
    label: 'Inventaris',
    tone: 'bg-amber-50 text-amber-700 ring-amber-200',
};

const brigadeSummaryService: Service = {
    title: 'Rekapitulasi Brigade',
    description:
        'Tinjau stok, bantuan, aset, peminjaman, dan kegiatan berdasarkan filter.',
    href: '/rekap-brigade',
    icon: BarChart3,
    label: 'Evaluasi',
    tone: 'bg-indigo-50 text-indigo-700 ring-indigo-200',
};

const adminGroups: ServiceGroup[] = [
    {
        title: 'Permohonan dan Penyaluran',
        description:
            'Kelola alur layanan bantuan dari pengajuan hingga penyaluran.',
        services: [
            {
                title: 'Permohonan Pestisida',
                description:
                    'Lihat dan tindak lanjuti permohonan bantuan pestisida.',
                href: '/permohonan',
                icon: ClipboardList,
                label: 'Pengajuan',
                tone: 'bg-sky-50 text-sky-700 ring-sky-200',
            },
            {
                title: 'Verifikasi Permohonan',
                description:
                    'Periksa kelengkapan dan berikan keputusan permohonan.',
                href: '/verifikasi',
                icon: ClipboardCheck,
                label: 'Verifikasi',
                tone: 'bg-amber-50 text-amber-700 ring-amber-200',
            },
            {
                title: 'Pengeluaran Bantuan',
                description:
                    'Catat penyaluran pestisida kepada penerima bantuan.',
                href: '/pengeluaran',
                icon: Truck,
                label: 'Distribusi',
                tone: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            },
            {
                title: 'Dokumen BAST',
                description: 'Kelola berita acara serah terima bantuan.',
                href: '/bast',
                icon: FileCheck2,
                label: 'Dokumen',
                tone: 'bg-indigo-50 text-indigo-700 ring-indigo-200',
            },
            {
                title: 'Riwayat Bantuan',
                description: 'Telusuri riwayat bantuan yang telah diberikan.',
                href: '/riwayat-bantuan',
                icon: History,
                label: 'Riwayat',
                tone: 'bg-slate-100 text-slate-700 ring-slate-200',
            },
        ],
    },
    {
        title: 'Kegiatan Lapangan',
        description:
            'Pantau serangan dan dokumentasikan respons perlindungan tanaman.',
        services: [
            {
                title: 'Serangan OPT',
                description:
                    'Catat perkembangan serangan organisme pengganggu tumbuhan.',
                href: '/serangan-opt',
                icon: Bug,
                label: 'Pengamatan',
                tone: 'bg-rose-50 text-rose-700 ring-rose-200',
                unavailable: true,
            },
            controlActivityService,
            dpiService,
            periodReportService,
        ],
    },
    {
        title: 'Manajemen Brigade',
        description: 'Kelola aset lapangan dan tinjau kinerja berdasarkan data aktual.',
        services: [assetService, brigadeSummaryService],
    },
];

const petugasGroups: ServiceGroup[] = [
    {
        title: 'Layanan Petugas',
        description:
            'Ajukan bantuan, pantau tindak lanjut, dan dokumentasikan kegiatan lapangan.',
        services: [
            {
                title: 'Permohonan Pestisida',
                description:
                    'Ajukan kebutuhan pestisida berdasarkan kondisi lapangan.',
                href: '/permohonan',
                icon: ClipboardList,
                label: 'Pengajuan',
                tone: 'bg-sky-50 text-sky-700 ring-sky-200',
            },
            {
                title: 'Distribusi Bantuan',
                description:
                    'Telusuri barang, batch, lokasi, BAST, dan dokumentasi penyaluran.',
                href: '/pengeluaran',
                icon: Truck,
                label: 'Distribusi',
                tone: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            },
            {
                title: 'Riwayat Bantuan',
                description: 'Lihat status dan riwayat bantuan yang diterima.',
                href: '/riwayat-bantuan',
                icon: History,
                label: 'Riwayat',
                tone: 'bg-slate-100 text-slate-700 ring-slate-200',
            },
            controlActivityService,
            dpiService,
            periodReportService,
        ],
    },
    {
        title: 'Manajemen Brigade',
        description: 'Kelola inventaris dan lihat rekapitulasi kegiatan brigade.',
        services: [assetService, brigadeSummaryService],
    },
];

function ServiceCard({ service }: { service: Service }) {
    if (service.unavailable) {
        return (
            <div
                aria-disabled="true"
                className="flex min-h-40 cursor-not-allowed flex-col rounded-lg border border-dashed border-border bg-card p-5 opacity-70"
            >
                <div className="flex items-start justify-between gap-4">
                    <span
                        className={`flex size-11 shrink-0 items-center justify-center rounded-lg ring-1 ${service.tone}`}
                    >
                        <service.icon className="size-5" aria-hidden="true" />
                    </span>
                    <span className="inline-flex items-center rounded-full bg-muted px-2.5 py-1 text-[11px] font-medium text-muted-foreground">
                        Belum tersedia
                    </span>
                </div>
                <div className="mt-5">
                    <h3 className="font-semibold text-foreground">
                        {service.title}
                    </h3>
                    <p className="mt-1.5 text-sm leading-5 text-muted-foreground">
                        {service.description}
                    </p>
                    <p className="mt-2 text-xs text-amber-700">
                        Rancangan antarmuka — belum ada penyimpanan data.
                    </p>
                </div>
            </div>
        );
    }

    return (
        <Link
            href={service.href}
            className="group flex min-h-40 flex-col rounded-lg border border-border bg-card p-5 transition-colors hover:border-emerald-300 hover:bg-emerald-50/40 focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 focus-visible:outline-none"
        >
            <div className="flex items-start justify-between gap-4">
                <span
                    className={`flex size-11 shrink-0 items-center justify-center rounded-lg ring-1 ${service.tone}`}
                >
                    <service.icon className="size-5" aria-hidden="true" />
                </span>
                <span className="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-1 text-[11px] font-medium text-muted-foreground">
                    {service.label}
                </span>
            </div>
            <div className="mt-5 flex items-start justify-between gap-3">
                <div>
                    <h3 className="font-semibold text-foreground">
                        {service.title}
                    </h3>
                    <p className="mt-1.5 text-sm leading-5 text-muted-foreground">
                        {service.description}
                    </p>
                </div>
                <ArrowUpRight
                    className="mt-0.5 size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-emerald-700"
                    aria-hidden="true"
                />
            </div>
        </Link>
    );
}

export default function BrigadeServicesIndex() {
    const { auth } = usePage().props;
    const user = auth.user as User;
    const groups =
        user.role === 'admin'
            ? adminGroups
            : petugasGroups
                  .map((group) => ({
                      ...group,
                      services: group.services.filter((service) => {
                          if (service.href === '/permohonan') {
                              return (
                                  auth.modules.includes('brigade') ||
                                  auth.modules.includes('reporting')
                              );
                          }

                          if (service.href === '/pengeluaran') {
                              return auth.modules.includes('brigade');
                          }

                          if (service.href === '/brigade/inventaris-aset' || service.href === '/rekap-brigade') {
                              return auth.modules.includes('brigade');
                          }

                          if (
                              ['/pelaporan-dpi', '/laporan-periode'].includes(
                                  service.href,
                              )
                          ) {
                              return auth.modules.includes('reporting');
                          }

                          if (service.href === '/dokumentasi-kegiatan') {
                              return (
                                  auth.modules.includes('brigade') ||
                                  auth.modules.includes('reporting')
                              );
                          }
                          return (
                              auth.modules.includes('brigade') ||
                              auth.modules.includes('reporting')
                          );
                      }),
                  }))
                  .filter((group) => group.services.length > 0);

    return (
        <>
            <Head title="Layanan Brigade" />

            <div className="flex flex-col gap-7 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pelayanan Perlindungan Tanaman"
                    title="Layanan Brigade"
                    description="Pusat akses pelayanan brigade untuk pengajuan bantuan, penyaluran, pemantauan serangan, dan dokumentasi kegiatan lapangan."
                />

                {groups.map((group) => (
                    <section key={group.title} className="space-y-3">
                        <div className="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <h2 className="text-base font-semibold text-foreground">
                                    {group.title}
                                </h2>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {group.description}
                                </p>
                            </div>
                            <span className="text-xs font-medium text-muted-foreground">
                                {group.services.length} layanan
                            </span>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            {group.services.map((service) => (
                                <ServiceCard
                                    key={service.href}
                                    service={service}
                                />
                            ))}
                        </div>
                    </section>
                ))}
            </div>
        </>
    );
}

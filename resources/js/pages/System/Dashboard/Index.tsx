import { Head, Link, usePage } from "@inertiajs/react";
import {
    ArrowRight,
    BarChart3,
    Boxes,
    BriefcaseBusiness,
    ClipboardCheck,
    FlaskConical,
    LayoutGrid,
    Leaf,
    Users,
} from "lucide-react";
import type { LucideIcon } from "lucide-react";
import { PageHeader } from "@/components/sim/page-header";
import { SectionCard } from "@/components/sim/section-card";
import { StatCard } from "@/components/sim/stat-card";
import { Button } from "@/components/ui/button";
import { int } from "@/lib/format";
import type { User } from "@/types";

type ModuleSummary = {
    requests: number;
    open_requests: number;
    pending_review: number;
    equipment: number;
    personnel: number;
};

type BrigadeSummary = {
    requests: number;
    pending_requests: number;
    available_batches: number;
    procurements_year: number;
    pending_bast: number;
};

type ReportingSummary = {
    opt_reports: number;
    dpi_reports: number;
    reports_year: number;
};

type Props = {
    overview: {
        accounts: {
            total: number;
            active: number;
            admins: number;
        };
        iso: ModuleSummary;
        brigade: BrigadeSummary;
        reporting: ReportingSummary;
        master: {
            commodities: number;
            opt_targets: number;
            pesticides: number;
            categories: number;
            ingredients: number;
            regions: number;
            total: number;
        };
    };
    year: number;
};

type OverviewSection = {
    title: string;
    description: string;
    href: string;
    icon: LucideIcon;
    items: { label: string; value: number }[];
};

export default function Dashboard({ overview, year }: Props) {
    const { auth } = usePage().props;
    const user = auth.user as User;
    const totalRequests = overview.iso.requests + overview.brigade.requests;
    const followUps =
        overview.iso.pending_review +
        overview.brigade.pending_requests +
        overview.brigade.pending_bast;

    const sections: OverviewSection[] = [
        {
            title: "Laboratorium ISO 17025",
            description: "Permohonan pengujian dan sumber daya laboratorium.",
            href: "/iso-17025",
            icon: FlaskConical,
            items: [
                { label: "Permohonan pengujian", value: overview.iso.requests },
                { label: "Masih dalam proses", value: overview.iso.open_requests },
                { label: "Peralatan", value: overview.iso.equipment },
                { label: "Personel", value: overview.iso.personnel },
            ],
        },
        {
            title: "Brigade Perlindungan Tanaman",
            description: "Permohonan bantuan, stok, pengadaan, dan dokumen.",
            href: "/dashboard/brigade",
            icon: BriefcaseBusiness,
            items: [
                { label: "Permohonan aktif", value: overview.brigade.requests },
                { label: "Menunggu verifikasi", value: overview.brigade.pending_requests },
                { label: "Batch stok tersedia", value: overview.brigade.available_batches },
                {
                    label: `Pengadaan diterima (${year})`,
                    value: overview.brigade.procurements_year,
                },
                { label: "BAST perlu tindak lanjut", value: overview.brigade.pending_bast },
            ],
        },
        {
            title: "Pelaporan POPT",
            description: "Rekap laporan serangan OPT dan dampak perubahan iklim.",
            href: "/rekapitulasi-dpi/banjir",
            icon: BarChart3,
            items: [
                { label: "Laporan OPT", value: overview.reporting.opt_reports },
                { label: "Laporan DPI", value: overview.reporting.dpi_reports },
                { label: `Laporan dibuat (${year})`, value: overview.reporting.reports_year },
            ],
        },
        {
            title: "Master Data",
            description: "Referensi utama yang digunakan lintas modul.",
            href: "/master-database",
            icon: Boxes,
            items: [
                { label: "Komoditas", value: overview.master.commodities },
                { label: "Sasaran OPT", value: overview.master.opt_targets },
                { label: "Pestisida", value: overview.master.pesticides },
                { label: "Golongan pestisida", value: overview.master.categories },
                { label: "Bahan aktif", value: overview.master.ingredients },
                { label: "Wilayah", value: overview.master.regions },
            ],
        },
    ];

    return (
        <>
            <Head title="Ringkasan Website" />

            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="SIM-BPT • Ringkasan Sistem"
                    title={`Selamat datang, ${user?.name ?? "Administrator"}`}
                    description="Pantau aktivitas utama dan data dari seluruh modul dalam satu tampilan."
                    actions={
                        <Button asChild size="sm" className="gap-1.5">
                            <Link href="/dashboard/brigade">
                                <LayoutGrid className="size-4" />
                                Buka Dasbor Brigade
                            </Link>
                        </Button>
                    }
                />

                <section aria-label="Ringkasan indikator utama">
                    <div className="mb-3">
                        <h2 className="text-sm font-semibold">Ikhtisar</h2>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            Ringkasan pengguna, layanan, tindak lanjut, dan laporan tahun {year}.
                        </p>
                    </div>
                    <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                        <StatCard
                            label="Pengguna Aktif"
                            value={`${int(overview.accounts.active)} / ${int(overview.accounts.total)}`}
                            hint={`${int(overview.accounts.admins)} administrator`}
                            icon={Users}
                            tone="emerald"
                        />
                        <StatCard
                            label="Permohonan Layanan"
                            value={int(totalRequests)}
                            hint={`${int(overview.iso.requests)} ISO • ${int(overview.brigade.requests)} Brigade`}
                            icon={ClipboardCheck}
                            tone="violet"
                        />
                        <StatCard
                            label="Perlu Tindak Lanjut"
                            value={int(followUps)}
                            hint="Kaji ulang, verifikasi, dan BAST"
                            icon={Boxes}
                            tone={followUps > 0 ? "amber" : "slate"}
                        />
                        <StatCard
                            label={`Laporan Tahun ${year}`}
                            value={int(overview.reporting.reports_year)}
                            hint={`${int(overview.reporting.opt_reports)} laporan OPT • ${int(overview.reporting.dpi_reports)} laporan DPI`}
                            icon={Leaf}
                            tone="sky"
                        />
                    </div>
                </section>

                <section aria-label="Ringkasan per modul">
                    <div className="mb-3">
                        <h2 className="text-sm font-semibold">Informasi per Modul</h2>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            Pilih modul untuk melihat data dan mengelola aktivitas lebih lanjut.
                        </p>
                    </div>
                    <div className="grid gap-4 xl:grid-cols-2">
                        {sections.map((section) => (
                            <SectionCard
                                key={section.title}
                                title={section.title}
                                subtitle={section.description}
                                icon={<section.icon className="size-4" />}
                                actions={
                                    <Button
                                        asChild
                                        variant="ghost"
                                        size="sm"
                                        className="gap-1 text-xs"
                                    >
                                        <Link href={section.href}>
                                            Buka modul <ArrowRight className="size-3.5" />
                                        </Link>
                                    </Button>
                                }
                            >
                                <dl className="grid grid-cols-2 gap-x-4 gap-y-4 sm:grid-cols-3">
                                    {section.items.map((item) => (
                                        <div key={item.label} className="min-w-0">
                                            <dt className="text-xs text-muted-foreground">
                                                {item.label}
                                            </dt>
                                            <dd className="mt-1 text-xl font-semibold tracking-tight">
                                                {int(item.value)}
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                            </SectionCard>
                        ))}
                    </div>
                </section>

                <SectionCard
                    title="Administrasi Sistem"
                    subtitle="Informasi akun dan cakupan data yang dikelola aplikasi."
                    icon={<Users className="size-4" />}
                    actions={
                        <Button asChild variant="outline" size="sm" className="gap-1">
                            <Link href="/pengguna">
                                Kelola pengguna <ArrowRight className="size-3.5" />
                            </Link>
                        </Button>
                    }
                >
                    <div className="grid grid-cols-2 gap-4 sm:grid-cols-3">
                        <div>
                            <p className="text-xs text-muted-foreground">Total akun</p>
                            <p className="mt-1 text-xl font-semibold">
                                {int(overview.accounts.total)}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">Akun aktif</p>
                            <p className="mt-1 text-xl font-semibold">
                                {int(overview.accounts.active)}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">Entri master data</p>
                            <p className="mt-1 text-xl font-semibold">
                                {int(overview.master.total)}
                            </p>
                        </div>
                    </div>
                </SectionCard>

                <p className="text-center text-[11px] text-muted-foreground">
                    Data ringkasan diperbarui setiap kali halaman dibuka.
                </p>
            </div>
        </>
    );
}

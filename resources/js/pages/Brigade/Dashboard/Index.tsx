import { Head, Link, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    Boxes,
    ClipboardCheck,
    ClipboardList,
    FileSignature,
    Leaf,
    PackageOpen,
    ShieldCheck,
    Tags,
    TrendingDown,
    TrendingUp,
    Truck,
    Wallet,
} from 'lucide-react';
import {
    BarChart,
    DonutChart,
    LineChart,
    RankingList,
} from '@/components/sim/charts';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { currency, date, int, num } from '@/lib/format';
import { useI18n } from '@/hooks/use-i18n';
import type {
    BastUpload,
    Distribution,
    PesticideRequest,
    Procurement,
    User,
} from '@/types';

type Stats = {
    categories: number;
    pesticides: number;
    stock: number;
    stock_value: number;
    procurement_year_count: number;
    procurement_year_value: number;
    requests_total: number;
    requests_pending: number;
    requests_approved: number;
    requests_rejected: number;
    bast_pending_upload: number;
    bast_pending_verify: number;
    low_stock: number;
};

type Charts = {
    stockByCategory: { name: string; total: string | number }[];
    procurementMonthly: (string | number)[];
    outgoingMonthly: (string | number)[];
    requestStatus: { status: string; total: number }[];
    distributionByKecamatan: { kecamatan: string; total: string | number }[];
};

type OperationalAlert = {
    category: string;
    title: string;
    message: string;
    type: 'error' | 'warning';
    href: string;
};

type Props = {
    stats: Stats;
    alerts: OperationalAlert[];
    charts: Charts;
    recent: {
        procurements: Procurement[];
        requests: PesticideRequest[];
        approvals: PesticideRequest[];
        distributions: Distribution[];
        bastUploads: BastUpload[];
    };
};

const MONTHS = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
];

export default function Dashboard({ stats, alerts, charts, recent }: Props) {
    const { t } = useI18n();
    const { auth } = usePage().props;
    const user = auth.user as User;

    const procurementData = charts.procurementMonthly.map((value, index) => ({
        label: MONTHS[index],
        value: Number(value),
    }));
    const outgoingData = charts.outgoingMonthly.map((value, index) => ({
        label: MONTHS[index],
        value: Number(value),
    }));

    return (
        <>
            <Head title="Dasbor Brigade" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Brigade Perlindungan Tanaman"
                    title={`Selamat datang, ${user?.name ?? 'Administrator'}`}
                    description="Ringkasan persediaan pestisida, permohonan, pengeluaran, dan dokumen BAST dalam satu tampilan."
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <Link href="/laporan">{t('common.viewReport')}</Link>
                            </Button>
                            <Button asChild size="sm" className="gap-1.5">
                                <Link href="/pengadaan/tambah">
                                    <PackageOpen className="size-4" />
                                    Input Pengadaan
                                </Link>
                            </Button>
                        </>
                    }
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-5">
                    <StatCard
                        label="Total Stok"
                        value={`${num(stats.stock, 2)}`}
                        hint="Satuan campuran aktif"
                        icon={Boxes}
                        tone="emerald"
                    />
                    <StatCard
                        label="Nilai Persediaan"
                        value={currency(stats.stock_value)}
                        hint="Harga batch aktif"
                        icon={Wallet}
                        tone="sky"
                    />
                    <StatCard
                        label="Permohonan"
                        value={int(stats.requests_total)}
                        hint={`${stats.requests_pending} menunggu verifikasi`}
                        icon={ClipboardList}
                        tone="violet"
                    />
                    <StatCard
                        label="BAST Menunggu"
                        value={int(
                            stats.bast_pending_upload +
                                stats.bast_pending_verify,
                        )}
                        hint={`${stats.bast_pending_upload} upload • ${stats.bast_pending_verify} verifikasi`}
                        icon={FileSignature}
                        tone="amber"
                    />
                    <StatCard
                        label="Stok Menipis"
                        value={int(stats.low_stock)}
                        hint="Produk di bawah minimum"
                        icon={AlertTriangle}
                        tone={stats.low_stock > 0 ? 'rose' : 'slate'}
                    />
                </div>

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard
                        label="Golongan Pestisida"
                        value={int(stats.categories)}
                        icon={Tags}
                        tone="slate"
                    />
                    <StatCard
                        label="Produk Terdaftar"
                        value={int(stats.pesticides)}
                        icon={Leaf}
                        tone="emerald"
                    />
                    <StatCard
                        label="Pengadaan Tahun Ini"
                        value={currency(stats.procurement_year_value)}
                        hint={`${stats.procurement_year_count} transaksi diterima`}
                        icon={TrendingUp}
                        tone="sky"
                    />
                    <StatCard
                        label="Permohonan Disetujui"
                        value={int(stats.requests_approved)}
                        hint={`${stats.requests_rejected} ditolak`}
                        icon={ShieldCheck}
                        tone="violet"
                    />
                </div>

                <div className="grid gap-4 xl:grid-cols-3">
                    <SectionCard
                        className="xl:col-span-2"
                        title="Tren Pengadaan & Pengeluaran"
                        subtitle="Nilai pengadaan diterima dan volume barang keluar tahun berjalan"
                        icon={<TrendingUp className="size-4" />}
                    >
                        <div className="grid gap-6 lg:grid-cols-2">
                            <div>
                                <p className="mb-2 flex items-center gap-1.5 text-xs font-semibold text-muted-foreground">
                                    <span className="size-2 rounded-sm bg-emerald-500" />
                                    Nilai Pengadaan (Rp)
                                </p>
                                <LineChart
                                    data={procurementData}
                                    valueFormatter={(value) => currency(value)}
                                />
                            </div>
                            <div>
                                <p className="mb-2 flex items-center gap-1.5 text-xs font-semibold text-muted-foreground">
                                    <span className="size-2 rounded-sm bg-sky-500" />
                                    Volume Keluar
                                </p>
                                <BarChart
                                    data={outgoingData}
                                    color="#0ea5e9"
                                    valueFormatter={(value) => num(value, 2)}
                                />
                            </div>
                        </div>
                    </SectionCard>

                    <SectionCard
                        title="Status Permohonan"
                        subtitle="Distribusi status seluruh permohonan"
                        icon={<ClipboardCheck className="size-4" />}
                    >
                        <DonutChart
                            data={charts.requestStatus.map((item) => ({
                                label: item.status,
                                value: item.total,
                            }))}
                            totalLabel="Permohonan"
                        />
                    </SectionCard>
                </div>

                <div className="grid gap-4 xl:grid-cols-3">
                    <SectionCard
                        title="Stok per Golongan"
                        subtitle="Total kuantitas batch aktif"
                        icon={<Boxes className="size-4" />}
                    >
                        <RankingList
                            data={charts.stockByCategory.map((item) => ({
                                label: item.name,
                                value: Number(item.total),
                            }))}
                            valueFormatter={(value) => num(value, 2)}
                        />
                    </SectionCard>

                    <SectionCard
                        title="Distribusi per Kecamatan"
                        subtitle="Wilayah penerima bantuan terbanyak"
                        icon={<Truck className="size-4" />}
                    >
                        <RankingList
                            data={charts.distributionByKecamatan.map(
                                (item) => ({
                                    label: item.kecamatan,
                                    value: Number(item.total),
                                }),
                            )}
                            valueFormatter={(value) => num(value, 2)}
                        />
                    </SectionCard>

                    <SectionCard
                        title="Permohonan Terbaru"
                        subtitle="5 permohonan terakhir masuk"
                        icon={<ClipboardList className="size-4" />}
                        actions={
                            <Button
                                asChild
                                variant="ghost"
                                size="sm"
                                className="gap-1 text-xs"
                            >
                                <Link href="/permohonan">{t('common.all')}<ArrowRight className="size-3.5" />
                                </Link>
                            </Button>
                        }
                        bodyClassName="p-0"
                    >
                        <ul className="divide-y divide-border">
                            {recent.requests.length === 0 && (
                                <li className="px-5 py-8 text-center text-xs text-muted-foreground">
                                    Belum ada permohonan.
                                </li>
                            )}
                            {recent.requests.map((request) => (
                                <li key={request.id}>
                                    <Link
                                        href={`/permohonan/${request.id}`}
                                        className="flex items-start justify-between gap-3 px-5 py-3 transition hover:bg-muted/50"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate text-xs font-semibold">
                                                {request.number}
                                            </p>
                                            <p className="truncate text-[11px] text-muted-foreground">
                                                {request.user?.name} •{' '}
                                                {date(request.date)}
                                            </p>
                                        </div>
                                        <StatusBadge value={request.status} />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </SectionCard>
                </div>

                <SectionCard
                    title="Peringatan & Tindak Lanjut"
                    subtitle="Stok, permohonan, peminjaman, dan jadwal pemeliharaan yang perlu ditangani."
                    icon={<AlertTriangle className="size-4" />}
                    bodyClassName="p-0"
                >
                    {alerts.length === 0 ? (
                        <p className="px-5 py-8 text-center text-sm text-muted-foreground">
                            Tidak ada peringatan operasional saat ini.
                        </p>
                    ) : (
                        <ul className="divide-y divide-border">
                            {alerts.map((alert, index) => (
                                <li
                                    key={`${alert.category}-${alert.href}-${index}`}
                                >
                                    <Link
                                        href={alert.href}
                                        className="flex items-center justify-between gap-4 px-5 py-3 transition hover:bg-muted/50"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-semibold">
                                                {alert.title}
                                            </p>
                                            <p className="mt-0.5 text-xs text-muted-foreground">
                                                {alert.message}
                                            </p>
                                        </div>
                                        <div className="flex shrink-0 items-center gap-2">
                                            <span
                                                className={`rounded-full px-2 py-1 text-[10px] font-medium ${
                                                    alert.type === 'error'
                                                        ? 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300'
                                                        : 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300'
                                                }`}
                                            >
                                                {alert.category}
                                            </span>
                                            <ArrowRight className="size-4 text-muted-foreground" />
                                        </div>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </SectionCard>

                <div className="grid gap-4 lg:grid-cols-2">
                    <SectionCard
                        title="Pengadaan Terbaru"
                        subtitle="Transaksi pengadaan terakhir"
                        icon={<PackageOpen className="size-4" />}
                        bodyClassName="p-0"
                    >
                        <ul className="divide-y divide-border">
                            {recent.procurements.length === 0 && (
                                <li className="px-5 py-8 text-center text-xs text-muted-foreground">
                                    Belum ada pengadaan.
                                </li>
                            )}
                            {recent.procurements.map((procurement) => (
                                <li key={procurement.id}>
                                    <Link
                                        href={`/pengadaan/${procurement.id}`}
                                        className="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-muted/50"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate text-xs font-semibold">
                                                {procurement.number}
                                            </p>
                                            <p className="truncate text-[11px] text-muted-foreground">
                                                {procurement.supplier ||
                                                    'Tanpa penyedia'}{' '}
                                                • {date(procurement.date)}
                                            </p>
                                        </div>
                                        <div className="text-right">
                                            <p className="text-xs font-semibold">
                                                {currency(
                                                    procurement.total_value,
                                                )}
                                            </p>
                                            <StatusBadge
                                                value={procurement.status}
                                            />
                                        </div>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </SectionCard>

                    <SectionCard
                        title="Pengeluaran & BAST Terbaru"
                        subtitle="Distribusi terakhir dan unggahan dokumen"
                        icon={<TrendingDown className="size-4" />}
                        bodyClassName="p-0"
                    >
                        <ul className="divide-y divide-border">
                            {recent.distributions.map((distribution) => (
                                <li key={distribution.id}>
                                    <Link
                                        href={`/pengeluaran/${distribution.id}`}
                                        className="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-muted/50"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate text-xs font-semibold">
                                                {distribution.number}
                                            </p>
                                            <p className="truncate text-[11px] text-muted-foreground">
                                                {
                                                    distribution.request?.user
                                                        ?.name
                                                }{' '}
                                                • {date(distribution.date)}
                                            </p>
                                        </div>
                                        <p className="text-xs font-semibold whitespace-nowrap">
                                            {num(
                                                distribution.total_quantity,
                                                2,
                                            )}
                                        </p>
                                    </Link>
                                </li>
                            ))}
                            {recent.distributions.length === 0 && (
                                <li className="px-5 py-8 text-center text-xs text-muted-foreground">
                                    Belum ada pengeluaran.
                                </li>
                            )}
                        </ul>
                    </SectionCard>
                </div>

                <p className="pb-2 text-center text-[10px] text-muted-foreground">
                    SIM-BPT • Sistem Informasi Manajemen Brigade Perlindungan
                    Tanaman
                </p>
            </div>
        </>
    );
}

import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BarChart3,
    Bot,
    Boxes,
    ClipboardCheck,
    FileSignature,
    Leaf,
    LayoutDashboard,
    ShieldCheck,
    Sprout,
    Truck,
} from 'lucide-react';
import { Button } from '@/components/shared';
import { dashboard, login } from '@/routes';

const features = [
    {
        icon: Leaf,
        title: 'Master Data Pestisida',
        description:
            'Kelola golongan, bahan aktif, OPT sasaran, komoditas, stok minimum, dan masa kedaluwarsa.',
    },
    {
        icon: Boxes,
        title: 'Stok & Batch FEFO',
        description:
            'Pengadaan masuk menjadi batch, pengeluaran memakai FEFO, dan stok tidak pernah negatif.',
    },
    {
        icon: ClipboardCheck,
        title: 'Verifikasi Berjenjang',
        description:
            'Permohonan petugas diverifikasi dan disetujui admin dengan catatan serta jejak audit.',
    },
    {
        icon: Truck,
        title: 'Pengeluaran Terkontrol',
        description:
            'Stok berkurang hanya saat pengeluaran diproses, lengkap dengan kartu stok dan batch.',
    },
    {
        icon: FileSignature,
        title: 'BAST Digital',
        description:
            'BAST otomatis, dapat dicetak, diunggah kembali, diverifikasi, dan direvisi.',
    },
    {
        icon: BarChart3,
        title: 'Laporan & Analitik',
        description:
            'Sepuluh jenis laporan dengan filter wilayah dan periode, ekspor CSV, serta cetak PDF.',
    },
];

const flow = [
    { label: 'Pengadaan', icon: Boxes },
    { label: 'Batch & Stok', icon: Sprout },
    { label: 'Permohonan', icon: Leaf },
    { label: 'Verifikasi', icon: ClipboardCheck },
    { label: 'Pengeluaran', icon: Truck },
    { label: 'BAST', icon: FileSignature },
];

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Sistem Informasi Manajemen Brigade Perlindungan Tanaman" />

            <section className="relative overflow-hidden border-b border-border">
                    <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,var(--tw-gradient-stops))] from-emerald-100 via-transparent to-transparent dark:from-emerald-950/50" />
                    <div className="relative mx-auto grid max-w-6xl gap-10 px-4 py-14 md:px-6 md:py-20 lg:grid-cols-2 lg:items-center">
                        <div>
                            <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300">
                                <ShieldCheck className="size-3.5" />
                                Sistem Resmi Pengelolaan Bantuan Pestisida
                            </span>

                            <h1 className="mt-5 text-3xl leading-tight font-bold tracking-tight text-foreground md:text-4xl lg:text-[2.75rem]">
                                Pengelolaan pestisida yang{' '}
                                <span className="text-emerald-600 dark:text-emerald-400">
                                    tertib, aman, dan akuntabel
                                </span>
                            </h1>

                            <p className="mt-4 max-w-xl text-sm leading-relaxed text-muted-foreground md:text-base">
                                SIM-BPT mengintegrasikan pengadaan, stok dan batch, permohonan
                                petugas POPT, verifikasi, pengeluaran, hingga Berita Acara Serah
                                Terima dalam satu alur yang tercatat dan mudah diaudit.
                            </p>

                            <div className="mt-7 flex flex-wrap items-center gap-3">
                                {auth.user ? (
                                    <Button asChild className="bg-emerald-600 hover:bg-emerald-700">
                                        <Link href={dashboard()}>
                                            Buka Dashboard
                                            <ArrowRight className="size-4" />
                                        </Link>
                                    </Button>
                                ) : (
                                    <Button asChild className="bg-emerald-600 hover:bg-emerald-700">
                                        <Link href={login()}>
                                            Masuk ke Sistem
                                            <ArrowRight className="size-4" />
                                        </Link>
                                    </Button>
                                )}
                                <Button asChild variant="outline">
                                    <a href="#alur">Lihat Alur Kerja</a>
                                </Button>
                            </div>

                            <div className="mt-8 grid max-w-md grid-cols-3 gap-3">
                                {[
                                    { value: 'FEFO', label: 'Alokasi batch' },
                                    { value: 'Audit', label: 'Jejak transaksi' },
                                    { value: 'BAST', label: 'Dokumen digital' },
                                ].map((item) => (
                                    <div
                                        key={item.label}
                                        className="rounded-xl border border-border bg-card p-3 text-center shadow-sm"
                                    >
                                        <p className="text-sm font-bold text-emerald-700 dark:text-emerald-400">
                                            {item.value}
                                        </p>
                                        <p className="text-[10px] text-muted-foreground">
                                            {item.label}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className="relative">
                            <div className="rounded-2xl border border-border bg-card p-5 shadow-xl shadow-emerald-950/10">
                                <div className="flex items-center justify-between border-b border-border pb-3">
                                    <div>
                                        <p className="text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                            Ringkasan Sistem
                                        </p>
                                        <p className="text-sm font-bold">Alur Bantuan Pestisida</p>
                                    </div>
                                    <div className="flex size-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                                        <BarChart3 className="size-5" />
                                    </div>
                                </div>

                                <div className="mt-4 grid grid-cols-3 gap-2">
                                    {[
                                        { label: 'Pengadaan', icon: Boxes },
                                        { label: 'Permohonan', icon: Leaf },
                                        { label: 'BAST', icon: FileSignature },
                                        { label: 'Verifikasi', icon: ClipboardCheck },
                                        { label: 'Pengeluaran', icon: Truck },
                                        { label: 'Laporan', icon: BarChart3 },
                                    ].map((item) => (
                                        <div
                                            key={item.label}
                                            className="flex flex-col items-center gap-1.5 rounded-lg border border-border/70 bg-muted/30 p-2.5"
                                        >
                                            <item.icon className="size-4 text-emerald-600 dark:text-emerald-400" />
                                            <span className="text-[10px] font-medium">
                                                {item.label}
                                            </span>
                                        </div>
                                    ))}
                                </div>

                                <div className="mt-4 rounded-lg border border-emerald-200 bg-emerald-50/70 p-3 dark:border-emerald-900 dark:bg-emerald-950/40">
                                    <p className="flex items-center gap-1.5 text-[11px] font-semibold text-emerald-800 dark:text-emerald-300">
                                        <Bot className="size-3.5" /> Asisten AI opsional
                                    </p>
                                    <p className="mt-1 text-[10px] leading-relaxed text-emerald-800/80 dark:text-emerald-300/80">
                                        Tanyakan kondisi stok, batch hampir kedaluwarsa, atau
                                        permohonan tertunda langsung dari data sistem.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="fitur" className="mx-auto max-w-6xl px-4 py-14 md:px-6">
                    <div className="mx-auto max-w-2xl text-center">
                        <p className="text-[11px] font-semibold tracking-wide text-emerald-700 uppercase dark:text-emerald-400">
                            Fitur Utama
                        </p>
                        <h2 className="mt-1 text-2xl font-bold tracking-tight">
                            Satu sistem untuk seluruh siklus bantuan
                        </h2>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Mengurangi pencatatan ganda, menjaga akurasi stok, dan mempercepat
                            pelaporan bantuan pestisida.
                        </p>
                    </div>

                    <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {features.map((feature) => (
                            <div
                                key={feature.title}
                                className="rounded-xl border border-border bg-card p-5 shadow-sm transition hover:border-emerald-300 hover:shadow-md dark:hover:border-emerald-800"
                            >
                                <div className="flex size-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                                    <feature.icon className="size-5" />
                                </div>
                                <h3 className="mt-3 text-sm font-semibold">{feature.title}</h3>
                                <p className="mt-1.5 text-xs leading-relaxed text-muted-foreground">
                                    {feature.description}
                                </p>
                            </div>
                        ))}
                    </div>
                </section>

                <section
                    id="alur"
                    className="border-y border-border bg-muted/30 py-14"
                >
                    <div className="mx-auto max-w-6xl px-4 md:px-6">
                        <div className="mx-auto max-w-2xl text-center">
                            <p className="text-[11px] font-semibold tracking-wide text-emerald-700 uppercase dark:text-emerald-400">
                                Alur Terintegrasi
                            </p>
                            <h2 className="mt-1 text-2xl font-bold tracking-tight">
                                Dari pengadaan hingga BAST terverifikasi
                            </h2>
                        </div>

                        <div className="mt-8 flex flex-wrap items-center justify-center gap-2">
                            {flow.map((step, index) => (
                                <div key={step.label} className="flex items-center gap-2">
                                    <div className="flex items-center gap-2 rounded-full border border-border bg-card px-3.5 py-2 shadow-sm">
                                        <step.icon className="size-4 text-emerald-600 dark:text-emerald-400" />
                                        <span className="text-[11px] font-semibold">
                                            {step.label}
                                        </span>
                                    </div>
                                    {index < flow.length - 1 && (
                                        <ArrowRight className="size-3.5 text-muted-foreground" />
                                    )}
                                </div>
                            ))}
                        </div>

                        <div className="mt-6 flex justify-center">
                            <p className="max-w-2xl text-center text-[11px] leading-relaxed text-muted-foreground">
                                Persetujuan permohonan tidak mengurangi stok. Stok hanya berkurang
                                saat pengeluaran diproses dengan alokasi batch FEFO, lalu BAST
                                diterbitkan dan diverifikasi.
                            </p>
                        </div>
                    </div>
                </section>
        </>
    );
}

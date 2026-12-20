import { Head, Link } from '@inertiajs/react';
import {
    Archive,
    ArrowUpRight,
    BookOpenCheck,
    BookText,
    ClipboardCheck,
    Compass,
    FileText,
    FileSearch,
    Files,
    FlaskConical,
    Network,
    PackageOpen,
    Printer,
    Scale,
    Settings2,
    ShieldCheck,
    UsersRound,
    Workflow,
    Wrench,
    type LucideIcon,
} from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';

type Clause = {
    number: number;
    title: string;
    summary: string;
    focus: string;
    areas: string[];
    icon: LucideIcon;
    tone: string;
};

const clauses: Clause[] = [
    {
        number: 1,
        title: 'Ruang Lingkup',
        summary:
            'Tetapkan aktivitas laboratorium yang masuk dalam sistem mutu.',
        focus: 'Batas penerapan sistem dan layanan laboratorium',
        areas: [
            'Daftar jenis pengujian, kalibrasi, atau pengambilan sampel yang dikelola.',
            'Lokasi dan fasilitas yang digunakan untuk setiap aktivitas.',
            'Pemetaan aktivitas yang termasuk dalam ruang lingkup akreditasi.',
        ],
        icon: Compass,
        tone: 'bg-cyan-50 text-cyan-800 ring-cyan-200',
    },
    {
        number: 2,
        title: 'Acuan Normatif',
        summary:
            'Kelola standar dan dokumen acuan yang digunakan laboratorium.',
        focus: 'Referensi teknis dan regulasi yang berlaku',
        areas: [
            'Daftar standar, metode, regulasi, dan dokumen teknis terkait.',
            'Edisi, sumber, status berlaku, serta tanggal peninjauan dokumen acuan.',
            'Mekanisme untuk memantau perubahan referensi eksternal.',
        ],
        icon: BookOpenCheck,
        tone: 'bg-info/10 text-info ring-info/30',
    },
    {
        number: 3,
        title: 'Istilah dan Definisi',
        summary:
            'Samakan pemahaman istilah dalam dokumen dan kegiatan laboratorium.',
        focus: 'Bahasa kerja yang konsisten',
        areas: [
            'Glosarium istilah mutu dan teknis yang dipakai dalam prosedur.',
            'Keselarasan istilah antar formulir, instruksi kerja, dan laporan.',
            'Rujukan definisi untuk istilah yang memiliki makna khusus.',
        ],
        icon: BookText,
        tone: 'bg-indigo-50 text-indigo-800 ring-indigo-200',
    },
    {
        number: 4,
        title: 'Persyaratan Umum',
        summary:
            'Jaga ketidakberpihakan dan kerahasiaan dalam seluruh layanan.',
        focus: 'Integritas, objektivitas, dan perlindungan informasi',
        areas: [
            'Identifikasi risiko terhadap ketidakberpihakan dan tindak pengendaliannya.',
            'Komitmen kerahasiaan untuk personel dan pihak yang terlibat.',
            'Pengaturan akses, penggunaan, dan penyampaian informasi pelanggan.',
        ],
        icon: ShieldCheck,
        tone: 'bg-success/10 text-success ring-success/30',
    },
    {
        number: 5,
        title: 'Persyaratan Struktural',
        summary:
            'Jelaskan kedudukan, organisasi, wewenang, dan tanggung jawab.',
        focus: 'Tata kelola organisasi laboratorium',
        areas: [
            'Identitas dan kedudukan hukum organisasi penanggung jawab.',
            'Struktur organisasi, hubungan kerja, dan alur koordinasi.',
            'Penetapan tanggung jawab, wewenang, serta pengganti fungsi penting.',
        ],
        icon: Network,
        tone: 'bg-chart-4/10 text-chart-4 ring-chart-4/30',
    },
    {
        number: 6,
        title: 'Persyaratan Sumber Daya',
        summary:
            'Pastikan personel, fasilitas, alat, dan dukungan teknis memadai.',
        focus: 'Kompetensi dan kesiapan sumber daya',
        areas: [
            'Kompetensi, otorisasi, pemantauan, dan rekaman personel.',
            'Kondisi fasilitas dan lingkungan yang mendukung keabsahan hasil.',
            'Pengelolaan peralatan, kalibrasi, pemeliharaan, dan ketertelusuran metrologi.',
            'Pengendalian penyedia eksternal dan layanan pendukung.',
        ],
        icon: FlaskConical,
        tone: 'bg-warning/10 text-warning ring-warning/30',
    },
    {
        number: 7,
        title: 'Persyaratan Proses',
        summary:
            'Kendalikan alur kerja teknis dari permintaan hingga pelaporan hasil.',
        focus: 'Konsistensi pelaksanaan kegiatan laboratorium',
        areas: [
            'Tinjauan permintaan, tender, kontrak, metode, dan pengambilan sampel.',
            'Penerimaan dan penanganan barang uji serta pencatatan teknis.',
            'Evaluasi ketidakpastian dan pemastian keabsahan hasil.',
            'Penerbitan laporan, keluhan, pekerjaan tidak sesuai, dan pengelolaan data.',
        ],
        icon: Workflow,
        tone: 'bg-orange-50 text-orange-900 ring-orange-200',
    },
    {
        number: 8,
        title: 'Persyaratan Sistem Manajemen',
        summary:
            'Bangun siklus dokumentasi, evaluasi, tindakan, dan peningkatan.',
        focus: 'Keberlangsungan dan efektivitas sistem mutu',
        areas: [
            'Pilihan penerapan sistem manajemen dan keterkaitannya dengan kegiatan teknis.',
            'Pengendalian dokumen, rekaman, risiko, dan peluang.',
            'Peningkatan, tindakan korektif, dan evaluasi efektivitas tindakan.',
            'Audit internal, tinjauan manajemen, dan tindak lanjut hasil evaluasi.',
        ],
        icon: Settings2,
        tone: 'bg-danger/10 text-danger ring-danger/30',
    },
];

type ModuleLink = {
    title: string;
    description: string;
    href: string;
    icon: LucideIcon;
};

const modules: ModuleLink[] = [
    {
        title: 'Manajemen Dokumen',
        description: 'Dokumen internal dan eksternal beserta revision history.',
        href: '/iso-17025/manajemen-dokumen',
        icon: Files,
    },
    {
        title: 'Permohonan Pengujian',
        description: 'Penerimaan sampel agens hayati hingga penerbitan LHU.',
        href: '/iso-17025/permohonan-pengujian',
        icon: ClipboardCheck,
    },
    {
        title: 'Kaji Ulang Pengujian',
        description:
            'Antrean keputusan Koordinator Teknis terhadap permohonan.',
        href: '/iso-17025/kaji-ulang',
        icon: ShieldCheck,
    },
    {
        title: 'Rekaman Pengujian',
        description:
            'Pencatatan hasil uji oleh analis beserta jejak perubahannya.',
        href: '/iso-17025/rekaman-pengujian',
        icon: ClipboardCheck,
    },
    {
        title: 'Verifikasi Hasil Uji',
        description:
            'Antrean verifikasi dan persetujuan Koordinator Teknis, terpisah dari analis.',
        href: '/iso-17025/verifikasi-hasil-uji',
        icon: ShieldCheck,
    },
    {
        title: 'Cetak LHU & Tanda Terima',
        description:
            'Pencetakan LHU dan tanda terima oleh Koordinator Administrasi.',
        href: '/iso-17025/cetak-lhu',
        icon: Printer,
    },
    {
        title: 'Arsip Pengujian',
        description:
            'Rekap arsip PDF lembar kerja, LHU, dan tanda terima per permohonan.',
        href: '/iso-17025/arsip-pengujian',
        icon: Archive,
    },
    {
        title: 'Pengelolaan Sampel',
        description: 'Identitas, kondisi, dan penelusuran sampel laboratorium.',
        href: '/iso-17025/sampel',
        icon: PackageOpen,
    },
    {
        title: 'Metode & Reagen',
        description: 'Katalog metode uji dan pengendalian bahan/reagen.',
        href: '/iso-17025/metode-reagen',
        icon: FlaskConical,
    },
    {
        title: 'Peralatan',
        description: 'Inventaris, riwayat kalibrasi, dan penggunaan peralatan.',
        href: '/iso-17025/peralatan',
        icon: Wrench,
    },
    {
        title: 'Kalibrasi & Pengecekan',
        description: 'Jadwal dan rekam kalibrasi serta pengecekan fungsi alat.',
        href: '/iso-17025/kalibrasi',
        icon: ClipboardCheck,
    },
    {
        title: 'Personil',
        description: 'Jabatan, tanggung jawab, dan riwayat pelatihan personel.',
        href: '/iso-17025/personil',
        icon: UsersRound,
    },
    {
        title: 'Pengendalian Mutu',
        description: 'Rencana dan rekaman pengendalian mutu pengujian.',
        href: '/iso-17025/pengendalian-mutu',
        icon: Scale,
    },
    {
        title: 'Audit Internal',
        description: 'Perencanaan dan pelaksanaan audit internal laboratorium.',
        href: '/iso-17025/audit-internal',
        icon: FileSearch,
    },
    {
        title: 'Ketidaksesuaian',
        description:
            'Pencatatan ketidaksesuaian dan tindak lanjut perbaikannya.',
        href: '/iso-17025/ketidaksesuaian',
        icon: Workflow,
    },
];

export default function Iso17025Index() {
    const [activeClause, setActiveClause] = useState(1);
    const clause = clauses.find((item) => item.number === activeClause)!;
    const ClauseIcon = clause.icon;

    return (
        <>
            <Head title="Manajemen ISO/IEC 17025" />

            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Sistem Manajemen Laboratorium"
                    title="Manajemen ISO/IEC 17025"
                    description="Pusat navigasi untuk meninjau dan mengelola kerangka persyaratan laboratorium berdasarkan klausul 1 sampai 8."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="sm">
                                <Link href="/iso-17025/dokumen">
                                    <FileText className="size-4" />
                                    Kelola Dokumen ISO
                                </Link>
                            </Button>
                            <Button asChild variant="outline" size="sm">
                                <Link href="/iso-17025/dokumen-eksternal">
                                    <FileSearch className="size-4" />
                                    Dokumen Eksternal
                                </Link>
                            </Button>
                        </div>
                    }
                />

                <div className="flex flex-col gap-4 rounded-lg border border-success/30 bg-success/10 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                    <div className="flex items-start gap-3">
                        <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-card text-success shadow-xs ring-1 ring-success/30">
                            <Scale className="size-5" aria-hidden="true" />
                        </span>
                        <div>
                            <p className="font-semibold text-foreground">
                                Kerangka klausul 1–8
                            </p>
                            <p className="mt-1 max-w-3xl text-sm leading-5 text-muted-foreground">
                                Gunakan sebagai peta kerja internal. Penerapan
                                tetap perlu disesuaikan dengan edisi standar
                                yang berlaku dan ruang lingkup laboratorium.
                            </p>
                        </div>
                    </div>
                    <div className="shrink-0 text-left sm:text-right">
                        <p className="text-[11px] font-medium text-muted-foreground uppercase">
                            Kerangka
                        </p>
                        <p className="mt-0.5 text-sm font-semibold text-foreground">
                            ISO/IEC 17025
                        </p>
                    </div>
                </div>

                <SectionCard
                    title="Modul Laboratorium"
                    subtitle="Akses cepat ke rekaman dan alur kerja ISO/IEC 17025."
                    bodyClassName="p-4"
                >
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        {modules.map((module) => {
                            const Icon = module.icon;

                            return (
                                <Link
                                    key={module.href}
                                    href={module.href}
                                    className="group flex h-full flex-col rounded-lg border border-border bg-card p-3 transition-colors hover:border-primary/40 hover:bg-primary/5 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                >
                                    <span className="flex size-9 items-center justify-center rounded-md bg-primary/10 text-primary ring-1 ring-primary/20">
                                        <Icon
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                    </span>
                                    <span className="mt-3 text-sm font-semibold text-foreground group-hover:text-primary">
                                        {module.title}
                                    </span>
                                    <span className="mt-1 flex-1 text-xs leading-5 text-muted-foreground">
                                        {module.description}
                                    </span>
                                    <ArrowUpRight
                                        className="mt-3 size-3.5 text-primary opacity-0 transition-opacity group-hover:opacity-100"
                                        aria-hidden="true"
                                    />
                                </Link>
                            );
                        })}
                    </div>
                </SectionCard>

                <p
                    id="clause-reference-note"
                    className="-mt-2 text-xs leading-5 text-muted-foreground"
                >
                    Klausul berikut adalah referensi statis untuk orientasi,
                    bukan metrik kepatuhan atau status operasional real-time.
                    Data aktual tersedia pada modul laboratorium terkait.
                </p>
                <div
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                    aria-describedby="clause-reference-note"
                >
                    {clauses.map((item) => {
                        const Icon = item.icon;
                        const selected = item.number === activeClause;

                        return (
                            <button
                                key={item.number}
                                type="button"
                                aria-pressed={selected}
                                onClick={() => setActiveClause(item.number)}
                                className={`group flex min-h-40 flex-col rounded-lg border p-4 text-left transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none ${
                                    selected
                                        ? 'border-primary bg-primary/5 shadow-xs'
                                        : 'border-border bg-card hover:border-primary/40 hover:bg-primary/5'
                                }`}
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <span
                                        className={`flex size-10 shrink-0 items-center justify-center rounded-lg ring-1 ${item.tone}`}
                                    >
                                        <Icon
                                            className="size-5"
                                            aria-hidden="true"
                                        />
                                    </span>
                                    <span className="text-xs font-semibold text-muted-foreground tabular-nums">
                                        Klausul{' '}
                                        {String(item.number).padStart(2, '0')}
                                    </span>
                                </div>
                                <h2 className="mt-4 font-semibold text-foreground">
                                    {item.title}
                                </h2>
                                <p className="mt-1.5 text-sm leading-5 text-muted-foreground">
                                    {item.summary}
                                </p>
                            </button>
                        );
                    })}
                </div>

                <SectionCard
                    title={`Klausul ${clause.number}: ${clause.title}`}
                    subtitle={clause.focus}
                    icon={<ClauseIcon className="size-4" />}
                    actions={
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-muted px-2.5 py-1 text-[11px] font-medium text-muted-foreground">
                            <BookText
                                className="size-3.5"
                                aria-hidden="true"
                            />
                            Referensi statis
                        </span>
                    }
                >
                    <div className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(240px,0.65fr)]">
                        <div>
                            <h3 className="text-sm font-semibold text-foreground">
                                Fokus pengelolaan
                            </h3>
                            <ul className="mt-3 space-y-3">
                                {clause.areas.map((area) => (
                                    <li
                                        key={area}
                                        className="flex items-start gap-2.5 text-sm leading-5 text-muted-foreground"
                                    >
                                        <span className="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                                            <ArrowUpRight
                                                className="size-3"
                                                aria-hidden="true"
                                            />
                                        </span>
                                        {area}
                                    </li>
                                ))}
                            </ul>
                        </div>
                        <aside className="rounded-md border border-border bg-muted/30 p-4">
                            <div className="flex items-center gap-2 text-sm font-semibold text-foreground">
                                <FileSearch
                                    className="size-4 text-primary"
                                    aria-hidden="true"
                                />
                                Ruang lingkup kerja
                            </div>
                            <p className="mt-2 text-sm leading-5 text-muted-foreground">
                                {clause.summary}
                            </p>
                            <div className="mt-4 border-t border-border pt-3">
                                <p className="text-xs font-medium text-muted-foreground">
                                    Klausul terpilih
                                </p>
                                <p className="mt-1 text-sm font-semibold text-foreground">
                                    {String(clause.number).padStart(2, '0')} /
                                    08
                                </p>
                            </div>
                        </aside>
                    </div>
                </SectionCard>

                <p className="text-xs leading-5 text-muted-foreground">
                    Ringkasan ini disusun sebagai navigasi awal dan bukan
                    pengganti dokumen standar, prosedur laboratorium, atau
                    penilaian kesesuaian resmi.
                </p>
            </div>
        </>
    );
}


import { Head, Link, router } from '@inertiajs/react';

import {
    ArrowLeft,
    ArrowUpRight,
    Bug,
    CheckCircle2,
    CircleAlert,
    FlaskConical,
    FileText,
    Leaf,
    Pencil,
    ShieldCheck,
    Hash,
    Ruler,
    Database,
    ChevronRight,
    Trash2,
    Sprout,
    ImageIcon,
    Info,
} from 'lucide-react';

import {
    Tabs,
    TabsContent,
    TabsList,
    TabsTrigger,
} from '@/components/ui/tabs';

import { DataTable, type Column } from '@/components/sim/data-table';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';

import { humanize, num } from '@/lib/format';

import { useI18n } from '@/hooks/use-i18n';
import type {
    Commodity,
    OptTarget,
    PestisidaOpt,
    Pesticide,
} from '@/types';

type Props = {
    commodity: Commodity;
    optTargets: OptTarget[];
    pesticides: Pesticide[];
    relations: PestisidaOpt[];
    stats: {
        optTargets: number;
        pesticides: number;
        usageReferences: number;
        verifiedReferences: number;
    };
};

export default function CommodityShow({
    commodity,
    optTargets,
    pesticides,
    relations,
    stats,
}: Props) {
    const { t } = useI18n();
    const tabTriggerClass =
        'group gap-2 rounded-lg py-2.5 text-slate-600 transition-colors hover:bg-white hover:text-emerald-800 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-emerald-300 data-[state=active]:bg-emerald-700 data-[state=active]:text-white data-[state=active]:shadow-sm data-[state=active]:hover:bg-emerald-800 data-[state=active]:hover:text-white dark:data-[state=active]:bg-emerald-600 dark:data-[state=active]:text-white dark:data-[state=active]:hover:bg-emerald-500 dark:data-[state=active]:hover:text-white focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2';
    const tabCountClass =
        'rounded-full bg-slate-200 px-1.5 py-0.5 text-[10px] leading-none text-slate-700 dark:bg-slate-700 dark:text-slate-100 group-data-[state=active]:bg-white/20 group-data-[state=active]:text-white';

    // =========================================================
    // KOLOM TABEL REFERENSI PENGENDALIAN
    // =========================================================

    const relationColumns: Column<PestisidaOpt>[] = [
        {
            key: 'opt',
            label: 'Organisme Pengganggu Tumbuhan',
            render: (row) => (
                <Link
                    href={`/opt-sasaran/${row.opt_target_id}`}
                    className="group/link block"
                >
                    <p className="text-sm font-semibold transition-colors group-hover/link:text-emerald-700">
                        {row.opt_target?.name ?? '-'}
                    </p>

                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {row.opt_target?.type || 'Jenis OPT belum dicatat'}
                    </p>
                </Link>
            ),
        },
        {
            key: 'pesticide',
            label: 'Produk Pestisida',
            render: (row) => (
                <Link
                    href={`/pestisida/${row.pesticide_id}`}
                    className="group/link block"
                >
                    <p className="text-sm font-semibold transition-colors group-hover/link:text-emerald-700">
                        {row.pesticide?.trade_name ?? '-'}
                    </p>

                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {row.pesticide?.registration_number ||
                            'Tanpa nomor pendaftaran'}

                        {row.pesticide?.category?.name
                            ? ` · ${row.pesticide.category.name}`
                            : ''}
                    </p>
                </Link>
            ),
        },
        {
            key: 'dose',
            label: 'Dosis dan Metode Aplikasi',
            render: (row) => (
                <div>
                    <p className="font-mono text-sm font-medium">
                        {row.dose
                            ? `${row.dose} ${row.dose_unit ?? ''}`.trim()
                            : 'Belum dicatat'}
                    </p>

                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {row.application_method || 'Metode belum dicatat'}
                    </p>
                </div>
            ),
        },
        {
            key: 'verification',
            label: 'Verifikasi',
            render: (row) => (
                <div className="space-y-1">
                    <StatusBadge
                        value={row.verification_status}
                        label={humanize(row.verification_status)}
                    />

                    {row.verifier?.name && (
                        <p className="text-xs text-muted-foreground">
                            {row.verifier.name}
                        </p>
                    )}
                </div>
            ),
        },
    ];

    // =========================================================
    // HAPUS KOMODITAS
    // =========================================================

    function remove() {
        const confirmed = window.confirm(
            `Apakah Anda yakin ingin menghapus komoditas "${commodity.name}"? Tindakan ini tidak dapat dibatalkan.`,
        );

        if (!confirmed) return;

        router.delete(`/master-data/commodities/${commodity.id}`, {
            preserveScroll: true,
        });
    }

    // =========================================================
    // TAMPILAN HALAMAN
    // =========================================================

    return (
        <>
            <Head title={`Detail Komoditas - ${commodity.name}`} />

            <div className="flex flex-col gap-5 p-4 md:p-6">

                {/* ================================================= */}
                {/* HEADER HALAMAN */}
                {/* ================================================= */}

                <PageHeader
                    eyebrow="MASTER DATA · KOMODITAS"
                    title={commodity.name}
                    description={
                        commodity.scientific_name ||
                        'Profil komoditas, organisme pengganggu tumbuhan, dan referensi pengendalian.'
                    }
                    backHref="/master-data/commodities"
                    backLabel="Daftar Komoditas"
                    actions={
                        <>
                            <Button
                                asChild
                                size="sm"
                                variant="outline"
                                className="border-green-600 text-green-700 hover:bg-green-50 hover:text-green-800 dark:border-green-700 dark:text-green-400 dark:hover:bg-green-950/40"
                            >
                                <Link
                                    href={`/master-data/commodities/${commodity.id}/edit`}
                                >
                                    <Pencil className="size-4" />
                                    Edit Komoditas
                                </Link>
                            </Button>

                            <Button
                                type="button"
                                size="sm"
                                variant="destructive"
                                onClick={remove}
                            >
                                <Trash2 className="size-4" />
                                Hapus Komoditas
                            </Button>
                        </>
                    }
                />

                {/* ================================================= */}
                {/* PROFIL UTAMA KOMODITAS */}
                {/* ================================================= */}

                <section className="relative overflow-hidden rounded-2xl border border-emerald-200/70 bg-linear-to-br from-emerald-50 via-white to-teal-50 dark:border-emerald-900/60 dark:from-emerald-950/40 dark:via-card dark:to-teal-950/30">

                    <div className="absolute -right-12 -top-16 size-64 rounded-full bg-emerald-200/20 blur-3xl dark:bg-emerald-500/10" />

                    <div className="relative flex flex-col gap-5 p-5 sm:flex-row sm:items-center md:p-6">

                        {/* GAMBAR KOMODITAS */}

                        <div className="relative size-28 shrink-0 overflow-hidden rounded-xl border border-emerald-200 bg-white shadow-sm dark:border-emerald-800 dark:bg-emerald-950 sm:size-36">
                            {commodity.image_path ? (
                                <img
                                    src={`/master-data/commodities/${commodity.id}/gambar?thumb=320&v=${encodeURIComponent(commodity.image_path)}`}
                                    alt={`Gambar ${commodity.name}`}
                                    className="size-full object-cover"
                                />
                            ) : (
                                <div className="flex size-full flex-col items-center justify-center gap-2 text-emerald-700 dark:text-emerald-400">
                                    <ImageIcon className="size-9 opacity-50" />

                                    <span className="px-2 text-center text-[10px] text-muted-foreground">
                                        Belum ada gambar
                                    </span>
                                </div>
                            )}
                        </div>

                        {/* INFORMASI KOMODITAS */}

                        <div className="min-w-0 flex-1 space-y-2">

                            <div className="flex flex-wrap items-center gap-2">
                                <span className="text-xs font-semibold tracking-widest text-emerald-700 uppercase dark:text-emerald-400">
                                    Profil Komoditas
                                </span>

                                <StatusBadge
                                    value={
                                        commodity.is_active
                                            ? 'aktif'
                                            : 'nonaktif'
                                    }
                                    label={
                                        commodity.is_active
                                            ? 'Aktif'
                                            : 'Nonaktif'
                                    }
                                />
                            </div>

                            <h2 className="text-2xl font-bold tracking-tight text-foreground md:text-3xl">
                                {commodity.name}
                            </h2>

                            {commodity.scientific_name && (
                                <p className="text-sm italic text-muted-foreground">
                                    {commodity.scientific_name}
                                </p>
                            )}

                            <div className="flex flex-wrap items-center gap-2 pt-1">

                                <span className="inline-flex items-center gap-1.5 rounded-md border border-border bg-background/80 px-2.5 py-1 text-xs font-medium">
                                    <Hash className="size-3.5 text-muted-foreground" />
                                    {commodity.code || 'Tanpa kode'}
                                </span>

                                <span className="inline-flex items-center gap-1.5 rounded-md border border-border bg-background/80 px-2.5 py-1 text-xs font-medium">
                                    <Leaf className="size-3.5 text-emerald-600" />
                                    {commodity.group_name || 'Tanpa kategori'}
                                </span>

                                <span className="inline-flex items-center gap-1.5 rounded-md border border-border bg-background/80 px-2.5 py-1 text-xs font-medium">
                                    <Ruler className="size-3.5 text-muted-foreground" />
                                    {commodity.population_per_ha
                                        ? `${num(commodity.population_per_ha, 0)} tanaman/ha`
                                        : 'Populasi belum dicatat'}
                                </span>

                            </div>
                        </div>
                    </div>
                </section>

                {/* ================================================= */}
                {/* NAVIGASI DAN KONTEN TAB */}
                {/* ================================================= */}

                <Tabs defaultValue="identitas" className="w-full">

                    {/* NAVIGASI TAB */}

                    <div className="w-full overflow-x-auto pb-1">
                        <TabsList className="grid h-auto min-w-170 grid-cols-5 rounded-xl border border-slate-200 bg-slate-100/80 p-1 dark:border-slate-700 dark:bg-slate-900/70">

                        <TabsTrigger
                            value="identitas"
                            className={tabTriggerClass}
                        >
                            <Database className="size-4" />
                            Identitas
                        </TabsTrigger>

                            <TabsTrigger
                            value="deskripsi"
                            className={tabTriggerClass}
                        >
                                <FileText className="size-4" />{t('common.description')}</TabsTrigger>

                            <TabsTrigger
                            value="opt"
                            className={tabTriggerClass}
                        >
                                <Bug className="size-4" />
                                OPT

                                <span className={tabCountClass}>
                                    {optTargets.length}
                                </span>
                            </TabsTrigger>

                            <TabsTrigger
                            value="pestisida"
                            className={tabTriggerClass}
                        >
                                <FlaskConical className="size-4" />{t('common.pesticide')}<span className={tabCountClass}>
                                    {pesticides.length}
                                </span>
                            </TabsTrigger>

                            <TabsTrigger
                            value="referensi"
                            className={tabTriggerClass}
                        >
                                <ShieldCheck className="size-4" />
                                Referensi

                                <span className={tabCountClass}>
                                    {relations.length}
                                </span>
                            </TabsTrigger>

                        </TabsList>
                    </div>

                    {/* ================================================= */}
                    {/* TAB 1: IDENTITAS KOMODITAS */}
                    {/* ================================================= */}

                    <TabsContent
                        value="identitas"
                        className="mt-4 space-y-4"
                    >

                        {/* RINGKASAN STATISTIK */}
                        {/* IDENTITAS KOMODITAS */}

                        <SectionCard
                            title="Identitas Komoditas"
                            subtitle="Informasi dasar master komoditas"
                            icon={<Database className="size-4" />}
                        >

                            <div className="space-y-4">

                                <div className="grid grid-cols-2 gap-3">

                                    <div className="rounded-lg bg-muted/50 p-3">
                                        <div className="mb-1 flex items-center gap-1.5 text-xs text-muted-foreground">
                                            <Hash className="size-3.5" />
                                            Kode
                                        </div>

                                        <p className="break-all font-mono text-sm font-semibold">
                                            {commodity.code || '-'}
                                        </p>
                                    </div>

                                    <div className="rounded-lg bg-muted/50 p-3">
                                        <div className="mb-1 flex items-center gap-1.5 text-xs text-muted-foreground">
                                            <Leaf className="size-3.5" />
                                            Kategori
                                        </div>

                                        <p className="text-sm font-semibold">
                                            {commodity.group_name || '-'}
                                        </p>
                                    </div>

                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">

                                    <div>
                                        <p className="text-xs text-muted-foreground">
                                            Nama Komoditas
                                        </p>

                                        <p className="mt-1 text-sm font-semibold">
                                            {commodity.name}
                                        </p>
                                    </div>

                                    <div>
                                        <p className="text-xs text-muted-foreground">
                                            Nama Ilmiah
                                        </p>

                                        <p className="mt-1 text-sm italic">
                                            {commodity.scientific_name || 'Belum diisi'}
                                        </p>
                                    </div>

                                    <div>
                                        <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                            <Ruler className="size-3.5" />
                                            Populasi per Hektare
                                        </p>

                                        <p className="mt-1 text-sm font-semibold">
                                            {commodity.population_per_ha
                                                ? `${num(commodity.population_per_ha, 0)} tanaman/ha`
                                                : 'Belum dicatat'}
                                        </p>
                                    </div>

                                    <div>
                                        <p className="text-xs text-muted-foreground">
                                            Status Master Data
                                        </p>

                                        <div className="mt-1">
                                            <StatusBadge
                                                value={
                                                    commodity.is_active
                                                        ? 'aktif'
                                                        : 'nonaktif'
                                                }
                                                label={
                                                    commodity.is_active
                                                        ? 'Aktif'
                                                        : 'Nonaktif'
                                                }
                                            />
                                        </div>
                                    </div>

                                </div>
                            </div>

                        </SectionCard>

                        {/* INFORMASI KETERSEDIAAN DATA */}

                        <div className="flex flex-col gap-3 rounded-xl border border-border bg-muted/20 p-4 sm:flex-row sm:items-center sm:justify-between">

                            <div className="flex items-start gap-3">

                                <div className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-background">
                                    {commodity.is_active ? (
                                        <CheckCircle2 className="size-5 text-emerald-600" />
                                    ) : (
                                        <CircleAlert className="size-5 text-amber-600" />
                                    )}
                                </div>

                                <div>
                                    <p className="text-sm font-semibold">
                                        {commodity.is_active
                                            ? 'Komoditas dalam status aktif'
                                            : 'Komoditas dalam status nonaktif'}
                                    </p>

                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        {commodity.is_active
                                            ? 'Data komoditas tersedia sebagai master data aktif.'
                                            : 'Data tetap tersimpan dan dapat ditinjau melalui halaman ini.'}
                                    </p>
                                </div>

                            </div>

                            <Button asChild variant="outline" size="sm">
                                <Link href="/master-data/commodities">
                                    <ArrowLeft className="size-4" />
                                    Kembali ke Daftar
                                </Link>
                            </Button>

                        </div>

                    </TabsContent>

                    {/* ================================================= */}
                    {/* TAB 2: DESKRIPSI KOMODITAS */}
                    {/* ================================================= */}

                    <TabsContent
                        value="deskripsi"
                        className="mt-4"
                    >

                        <SectionCard
                            title="Deskripsi Komoditas"
                            subtitle="Informasi tambahan mengenai komoditas"
                            icon={<FileText className="size-4" />}
                        >

                            {commodity.description ? (
                                <div className="rounded-xl border border-border bg-muted/20 p-4">

                                    <div className="mb-2 flex items-center gap-2 text-emerald-700 dark:text-emerald-400">
                                        <Info className="size-4" />

                                        <span className="text-xs font-semibold">
                                            Keterangan
                                        </span>
                                    </div>

                                    <p className="text-sm leading-7 whitespace-pre-line text-foreground/80">
                                        {commodity.description}
                                    </p>

                                </div>
                            ) : (
                                <div className="flex min-h-36 flex-col items-center justify-center rounded-xl border border-dashed border-border p-5 text-center">

                                    <FileText className="mb-2 size-7 text-muted-foreground/50" />

                                    <p className="text-sm font-medium">
                                        Belum ada deskripsi
                                    </p>

                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Informasi tambahan komoditas belum dicatat.
                                    </p>

                                </div>
                            )}

                        </SectionCard>

                    </TabsContent>

                    {/* ================================================= */}
                    {/* TAB 3: OPT TERKAIT */}
                    {/* ================================================= */}

                    <TabsContent
                        value="opt"
                        className="mt-4"
                    >

                        <SectionCard
                            title="Organisme Pengganggu Tumbuhan"
                            subtitle="Daftar OPT sasaran yang telah dikaitkan dengan komoditas ini."
                            icon={<Bug className="size-4" />}
                            bodyClassName="p-4"
                        >

                            {optTargets.length === 0 ? (
                                <div className="flex flex-col items-center justify-center rounded-xl border border-dashed border-border px-4 py-10 text-center">

                                    <div className="mb-3 flex size-12 items-center justify-center rounded-xl bg-muted">
                                        <Bug className="size-6 text-muted-foreground" />
                                    </div>

                                    <p className="text-sm font-semibold">
                                        Belum ada OPT terkait
                                    </p>

                                    <p className="mt-1 max-w-sm text-xs text-muted-foreground">
                                        Belum terdapat organisme pengganggu tumbuhan
                                        yang ditautkan pada komoditas ini.
                                    </p>

                                </div>
                            ) : (
                                <>

                                    <div className="mb-4 flex items-center justify-between">
                                        <p className="text-xs text-muted-foreground">
                                            Total {optTargets.length} OPT terdaftar
                                        </p>
                                    </div>

                                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">

                                        {optTargets.map((opt) => (
                                            <Link
                                                key={opt.id}
                                                href={`/opt-sasaran/${opt.id}`}
                                                className="group flex items-start justify-between gap-3 rounded-xl border border-border bg-card p-4 transition-all hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-sm"
                                            >

                                                <div className="flex min-w-0 items-start gap-3">

                                                    <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400">
                                                        <Bug className="size-5" />
                                                    </div>

                                                    <div className="min-w-0">

                                                        <p className="text-sm font-semibold transition-colors group-hover:text-emerald-700">
                                                            {opt.name}
                                                        </p>

                                                        <p className="mt-1 text-xs text-muted-foreground">
                                                            {opt.type || 'Jenis OPT belum dicatat'}
                                                        </p>

                                                        {opt.scientific_name && (
                                                            <p className="mt-1 truncate text-[11px] italic text-muted-foreground">
                                                                {opt.scientific_name}
                                                            </p>
                                                        )}

                                                    </div>
                                                </div>

                                                <ChevronRight className="mt-1 size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-1 group-hover:text-emerald-700" />

                                            </Link>
                                        ))}

                                    </div>

                                </>
                            )}

                        </SectionCard>

                    </TabsContent>

                    {/* ================================================= */}
                    {/* TAB 4: PESTISIDA TERKAIT */}
                    {/* ================================================= */}

                    <TabsContent
                        value="pestisida"
                        className="mt-4"
                    >

                        <SectionCard
                            title="Produk Pestisida Terkait"
                            subtitle="Produk pestisida yang ditautkan langsung pada master komoditas."
                            icon={<FlaskConical className="size-4" />}
                            bodyClassName="p-0"
                        >

                            {pesticides.length === 0 ? (
                                <div className="flex flex-col items-center justify-center px-4 py-10 text-center">

                                    <div className="mb-3 flex size-12 items-center justify-center rounded-xl bg-muted">
                                        <FlaskConical className="size-6 text-muted-foreground" />
                                    </div>

                                    <p className="text-sm font-semibold">
                                        Belum ada pestisida terkait
                                    </p>

                                    <p className="mt-1 max-w-sm text-xs text-muted-foreground">
                                        Belum terdapat produk pestisida yang ditautkan
                                        langsung pada komoditas ini.
                                    </p>

                                </div>
                            ) : (
                                <div className="grid gap-3 p-4 sm:grid-cols-2 2xl:grid-cols-3">

                                    {pesticides.map((pesticide) => (
                                        <Link
                                            key={pesticide.id}
                                            href={`/pestisida/${pesticide.id}`}
                                            className="group flex min-w-0 flex-col justify-between gap-4 rounded-xl border border-border bg-card p-4 transition-all hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-sm"
                                        >

                                            <div className="flex min-w-0 items-start justify-between gap-3">

                                                <div className="flex min-w-0 items-start gap-3">
                                                    <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-700 dark:bg-sky-950/50 dark:text-sky-400">
                                                        <FlaskConical className="size-5" />
                                                    </div>

                                                    <div className="min-w-0">

                                                        <p className="wrap-break-word text-sm leading-5 font-semibold transition-colors group-hover:text-emerald-700">
                                                            {pesticide.trade_name}
                                                        </p>

                                                        <div className="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                                                            <span className="font-mono">
                                                                {pesticide.code || 'Tanpa kode'}
                                                            </span>
                                                            {pesticide.category?.name && (
                                                                <>
                                                                    <span aria-hidden="true">·</span>
                                                                    <span>{pesticide.category.name}</span>
                                                                </>
                                                            )}
                                                        </div>

                                                    </div>

                                                </div>

                                                <StatusBadge
                                                    value={
                                                        pesticide.is_active
                                                            ? 'aktif'
                                                            : 'nonaktif'
                                                    }
                                                    label={
                                                        pesticide.is_active
                                                            ? 'Aktif'
                                                            : 'Nonaktif'
                                                    }
                                                />

                                            </div>

                                            <dl className="grid min-w-0 gap-3 border-t border-border/70 pt-3 sm:grid-cols-2">
                                                <div className="min-w-0">
                                                    <dt className="text-[10px] font-medium tracking-wide text-muted-foreground uppercase">
                                                        Bahan Aktif
                                                    </dt>
                                                    <dd className="mt-1 wrap-break-word text-xs font-medium">
                                                        {pesticide.active_ingredient ||
                                                            'Belum dicatat'}
                                                        {pesticide.concentration
                                                            ? ` · ${pesticide.concentration}`
                                                            : ''}
                                                    </dd>
                                                </div>
                                                <div className="min-w-0">
                                                    <dt className="text-[10px] font-medium tracking-wide text-muted-foreground uppercase">
                                                        Nomor Pendaftaran
                                                    </dt>
                                                    <dd className="mt-1 break-all text-xs font-medium">
                                                        {pesticide.registration_number ||
                                                            'Belum dicatat'}
                                                    </dd>
                                                </div>
                                            </dl>

                                            <div className="flex items-center justify-end gap-1 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                                                Lihat detail produk
                                                <ArrowUpRight className="size-4 text-muted-foreground transition-colors group-hover:text-emerald-700" />
                                            </div>

                                        </Link>
                                    ))}

                                </div>
                            )}

                        </SectionCard>

                    </TabsContent>

                    {/* ================================================= */}
                    {/* TAB 5: REFERENSI PENGENDALIAN */}
                    {/* ================================================= */}

                    <TabsContent
                        value="referensi"
                        className="mt-4"
                    >

                        <SectionCard
                            title="Referensi Pengendalian OPT"
                            subtitle="Informasi dosis dan metode aplikasi pestisida untuk pasangan komoditas, OPT, dan produk pestisida."
                            icon={<ShieldCheck className="size-4" />}
                            bodyClassName="p-0"
                        >

                            {relations.length === 0 ? (
                                <div className="flex flex-col items-center justify-center px-4 py-12 text-center">

                                    <div className="mb-3 flex size-12 items-center justify-center rounded-xl bg-muted">
                                        <ShieldCheck className="size-6 text-muted-foreground" />
                                    </div>

                                    <p className="text-sm font-semibold">
                                        Belum ada referensi pengendalian
                                    </p>

                                    <p className="mt-1 max-w-md text-xs leading-5 text-muted-foreground">
                                        Referensi pengendalian akan ditampilkan setelah
                                        relasi komoditas, OPT, dan pestisida dicatat
                                        dalam sistem.
                                    </p>

                                </div>
                            ) : (
                                <DataTable
                                    columns={relationColumns}
                                    rows={relations}
                                    rowKey={(row) => row.id}
                                />
                            )}

                        </SectionCard>

                    </TabsContent>

                </Tabs>
            </div>
        </>
    );
}

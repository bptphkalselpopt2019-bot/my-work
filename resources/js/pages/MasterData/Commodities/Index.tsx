import { Head, Link, router } from '@inertiajs/react';
import {
    Bug,
    Download,
    FileSpreadsheet,
    FlaskConical,
    ImageIcon,
    Pencil,
    Plus,
    Trash2,
    Upload,
    Users,
    Wheat,
} from 'lucide-react';
import { useRef, useState } from 'react';
import {
    ActionMenu,
    Button,
    EmptyState,
    Field,
    NativeSelect,
    PageHeader,
    SearchFilter,
    SectionCard,
    StatusIndicator,
    useConfirm,
} from '@/components/shared';
import { num } from '@/lib/format';
import type { Commodity } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Filters = {
    search?: string;
    group_name?: string;
    status?: string;
};

type Props = {
    commodities: Commodity[];
    groups: string[];
    filters: Filters;
};

const groupTone: Record<string, string> = {
    Pangan: 'aktif',
    Hortikultura: 'menunggu',
    Perkebunan: 'diproses',
};

export default function CommoditiesIndex({
    commodities,
    groups,
    filters,
}: Props) {
    const { t } = useI18n();
    const fileInput = useRef<HTMLInputElement>(null);
    const { confirm, dialog } = useConfirm();
    const [state, setState] = useState({
        search: filters.search ?? '',
        group_name: filters.group_name ?? '',
        status: filters.status ?? '',
    });

    const apply = () => {
        router.get(
            '/master-data/commodities',
            {
                search: state.search || undefined,
                group_name: state.group_name || undefined,
                status: state.status || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const reset = () => {
        setState({ search: '', group_name: '', status: '' });
        router.get('/master-data/commodities', {}, { preserveState: true, replace: true });
    };

    const remove = async (commodity: Commodity) => {
        const approved = await confirm({
            title: 'Hapus Komoditas',
            message: `Hapus komoditas "${commodity.name}"? Tindakan ini tidak dapat dibatalkan.`,
            confirmLabel: 'Hapus',
        });

        if (approved) {
            router.delete(`/master-data/commodities/${commodity.id}`, { preserveScroll: true });
        }
    };

    const importFile = (file: File | null) => {
        if (!file) {
            return;
        }

        const form = new FormData();
        form.append('file', file);

        router.post('/master-data/commodities/impor', form, {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                if (fileInput.current) {
                    fileInput.current.value = '';
                }
            },
        });
    };

    return (
        <>
            <Head title="Daftar Komoditas" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Master Data"
                    title="Daftar Komoditas"
                    description="Data komoditas pertanian beserta nama latin, kategori, populasi per hektar, gambar, serta keterkaitannya dengan OPT dan pestisida."
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <a href="/master-data/commodities/ekspor">
                                    <Download className="size-4" /> Excel
                                </a>
                            </Button>
                            <Button asChild variant="outline" size="sm">
                                <a href="/master-data/commodities/template-impor">
                                    <FileSpreadsheet className="size-4" /> Template Impor
                                </a>
                            </Button>
                            <input
                                ref={fileInput}
                                type="file"
                                accept=".xlsx,.csv"
                                className="hidden"
                                onChange={(event) =>
                                    importFile(event.target.files?.[0] ?? null)
                                }
                            />
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => fileInput.current?.click()}
                            >
                                <Upload className="size-4" /> Impor
                            </Button>
                            <Button asChild size="sm">
                                <Link href="/master-data/commodities/tambah">
                                    <Plus className="size-4" /> Tambah Komoditas
                                </Link>
                            </Button>
                        </>
                    }
                />


                <SectionCard bodyClassName="p-0">

                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            apply();
                        }}
                        className="grid grid-cols-1 items-end gap-3 border-b border-border p-4 md:grid-cols-2 xl:grid-cols-5"
                    >
                        <Field label="Pencarian" className="md:col-span-2 xl:col-span-2">
                            <SearchFilter
                                value={state.search}
                                onChange={(search) =>
                                    setState({ ...state, search })
                                }
                                placeholder="Nama, kode, atau nama latin..."
                                aria-label="Cari komoditas"
                            />
                        </Field>

                        <Field label="Kategori">
                            <NativeSelect
                                value={state.group_name}
                                onChange={(event) =>
                                    setState({ ...state, group_name: event.target.value })
                                }
                            >
                                <option value="">{t('common.allCategories')}</option>
                                {groups.map((group) => (
                                    <option key={group} value={group}>
                                        {group}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>

                        <Field label={t('common.status')}>
                            <NativeSelect
                                value={state.status}
                                onChange={(event) =>
                                    setState({ ...state, status: event.target.value })
                                }
                            >
                                <option value="">{t('common.allStatus')}</option>
                                <option value="aktif">{t('common.active')}</option>
                                <option value="nonaktif">{t('common.inactive')}</option>
                            </NativeSelect>
                        </Field>

                        <div className="flex items-center gap-2">
                            <Button type="submit" size="sm" className="flex-1">{t('common.filter')}</Button>

                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={reset}
                            >{t('common.reset')}</Button>
                        </div>
                    </form>


                    {commodities.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                icon={Wheat}
                                title="Komoditas tidak ditemukan"
                                description="Ubah filter pencarian atau tambahkan komoditas baru."
                                action={
                                    <Button asChild size="sm">
                                        <Link href="/master-data/commodities/tambah">
                                            Tambah Komoditas
                                        </Link>
                                    </Button>
                                }
                            />
                        </div>
                    ) : (
                        <div className="grid gap-4 p-4 md:grid-cols-2 xl:grid-cols-6">
                            {commodities.map((commodity) => (
                                <article
                                    key={commodity.id}
                                    className="group relative overflow-hidden rounded-xl border border-border bg-card shadow-lg transition-all duration-200 hover:-translate-y-1 hover:border-emerald-400 hover:shadow-md"
                                >
                                    {/* Link transparan untuk membuka detail komoditas */}
                                    <Link
                                        href={`/master-data/commodities/${commodity.id}`}
                                        className="absolute inset-0 z-10 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-500"
                                        aria-label={`Lihat detail komoditas ${commodity.name}`}
                                    />

                                    {/* Konten kartu */}
                                    <div className="pointer-events-none relative z-20">

                                        {/* Gambar komoditas */}
                                        <div className="relative flex h-36 items-center justify-center overflow-hidden bg-linear-to-br from-emerald-50 to-sky-50 dark:from-emerald-950/40 dark:to-sky-950/40">
                                            {commodity.image_path ? (
                                                <img
                                                    src={`/master-data/commodities/${commodity.id}/gambar?thumb=320&v=${encodeURIComponent(commodity.image_path)}`}
                                                    alt={commodity.name}
                                                    className="size-full object-cover"
                                                    loading="lazy"
                                                    decoding="async"
                                                />
                                            ) : (
                                                <div className="flex flex-col items-center gap-2 text-emerald-700/60 dark:text-emerald-300/60">
                                                    <ImageIcon className="size-8" />
                                                    <span className="text-[11px] font-medium">
                                                        Gambar belum tersedia
                                                    </span>
                                                </div>
                                            )}

                                            {/* Badge kategori dan status */}
                                            <div className="absolute top-2 left-2 flex flex-wrap gap-1">
                                                <StatusIndicator
                                                    value={groupTone[commodity.group_name ?? ''] ?? 'nonaktif'}
                                                    label={commodity.group_name ?? 'Tanpa kategori'}
                                                    dot={false}
                                                />

                                                {!commodity.is_active && (
                                                    <StatusIndicator
                                                        value="nonaktif"
                                                        label={t('common.inactive')}
                                                    />
                                                )}
                                            </div>

                                            {/* Tombol aksi */}
                                            <div className="pointer-events-auto absolute top-2 right-2 z-30 flex gap-1">
                                                <ActionMenu
                                                    label="Aksi Komoditas"
                                                    className="size-7 bg-white/90 hover:bg-white"
                                                    items={[
                                                        {
                                                            key: 'edit',
                                                            label: 'Ubah',
                                                            icon: <Pencil className="size-4" />,
                                                            href: `/master-data/commodities/${commodity.id}/edit`,
                                                        },
                                                        {
                                                            key: 'delete',
                                                            label: 'Hapus',
                                                            icon: <Trash2 className="size-4" />,
                                                            destructive: true,
                                                            onSelect: () => void remove(commodity),
                                                        },
                                                    ]}
                                                />
                                            </div>
                                        </div>

                                        {/* Informasi komoditas */}
                                        <div className="space-y-3 p-4">
                                            <div>
                                                <h3 className="text-base font-semibold transition-colors group-hover:text-emerald-700">
                                                    {commodity.name}
                                                </h3>

                                                <p className="text-[11px] text-muted-foreground">
                                                    <span className="font-mono">
                                                        {commodity.code}
                                                    </span>

                                                    {commodity.scientific_name ? (
                                                        <span className="italic">
                                                            {' '}
                                                            • {commodity.scientific_name}
                                                        </span>
                                                    ) : null}
                                                </p>
                                            </div>

                                            {/* Statistik komoditas */}
                                            <div className="grid grid-cols-3 gap-2 border-t border-border/70 pt-3 text-center">
                                                <div>
                                                    <p className="flex items-center justify-center gap-1 text-[10px] text-muted-foreground">
                                                        <Users className="size-3" />
                                                        Populasi/ha
                                                    </p>

                                                    <p className="text-xs font-semibold">
                                                        {commodity.population_per_ha
                                                            ? num(commodity.population_per_ha, 0)
                                                            : '-'}
                                                    </p>
                                                </div>

                                                <div>
                                                    <p className="flex items-center justify-center gap-1 text-[10px] text-muted-foreground">
                                                        <Bug className="size-3" />
                                                        OPT
                                                    </p>

                                                    <p className="text-xs font-semibold">
                                                        {commodity.opt_targets_count ?? 0}
                                                    </p>
                                                </div>

                                                <div>
                                                    <p className="flex items-center justify-center gap-1 text-[10px] text-muted-foreground">
                                                        <FlaskConical className="size-3" />{t('common.pesticide')}</p>

                                                    <p className="text-xs font-semibold">
                                                        {commodity.pesticides_count ?? 0}
                                                    </p>
                                                </div>
                                            </div>

                                            {/*
                                            {commodity.description && (
                                                <p className="line-clamp-2 text-[11px] text-muted-foreground">
                                                    {commodity.description}
                                                </p>
                                            )}
                                            */}
                                        </div>
                                    </div>
                                </article>
                            ))}
                        </div>
                    )}
                </SectionCard>
            </div>
            {dialog}
        </>
    );
}

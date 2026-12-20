import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Bug,
    Check,
    CheckSquare,
    Search,
    Save,
    Wheat,
    X,
} from 'lucide-react';
import { useState } from 'react';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import type { Commodity, OptTarget } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type CommodityOption = Pick<
    Commodity,
    'id' | 'code' | 'name' | 'scientific_name' | 'group_name'
>;

type Props = {
    optTarget: (OptTarget & { commodity_links?: Commodity[] }) | null;
    commodities: CommodityOption[];
    types: string[];
};

type FormData = {
    code: string;
    name: string;
    scientific_name: string;
    type: string;
    plant_parts: string;
    symptoms: string;
    description: string;
    notes: string;
    is_active: boolean;
    commodity_ids: number[];
};

const CATEGORY_PRIORITY = ['Hortikultura', 'Tanaman Pangan', 'Perkebunan'];

function commodityCategory(groupName?: string | null): string {
    const normalized = (groupName ?? '').trim().toLowerCase();

    if (normalized === 'hortikultura') {
        return 'Hortikultura';
    }

    if (normalized === 'pangan' || normalized === 'tanaman pangan') {
        return 'Tanaman Pangan';
    }

    if (normalized === 'perkebunan') {
        return 'Perkebunan';
    }

    return groupName?.trim() || 'Lainnya';
}

export default function OptTargetForm({
    optTarget,
    commodities,
    types,
}: Props) {
    const { t } = useI18n();
    const editing = Boolean(optTarget);

    const [commoditySearch, setCommoditySearch] = useState('');
    const [categoryFilter, setCategoryFilter] = useState('Semua');

    const initialCommodities =
        optTarget?.commodity_links?.map((item) => item.id) ?? [];

    const {
        data,
        setData,
        post,
        put,
        processing,
        errors,
        transform,
    } = useForm<FormData>({
        code: optTarget?.code ?? '',
        name: optTarget?.name ?? '',
        scientific_name: optTarget?.scientific_name ?? '',
        type: optTarget?.type ?? 'Hama',
        plant_parts: optTarget?.plant_parts ?? '',
        symptoms: optTarget?.symptoms ?? '',
        description: optTarget?.description ?? '',
        notes: optTarget?.notes ?? '',
        is_active: optTarget?.is_active ?? true,
        commodity_ids: initialCommodities,
    });

    // Kelompokkan komoditas berdasarkan kategori pada master data.
    const categoryGroups = (() => {
        const groups = new Map<string, CommodityOption[]>();

        commodities.forEach((commodity) => {
            const label = commodityCategory(commodity.group_name);
            const items = groups.get(label) ?? [];
            items.push(commodity);
            groups.set(label, items);
        });

        return Array.from(groups.entries())
            .map(([label, items]) => ({
                label,
                items: [...items].sort((a, b) =>
                    a.name.localeCompare(b.name, 'id'),
                ),
            }))
            .sort((a, b) => {
                const orderA = CATEGORY_PRIORITY.indexOf(a.label);
                const orderB = CATEGORY_PRIORITY.indexOf(b.label);

                if (orderA !== -1 || orderB !== -1) {
                    return (
                        (orderA === -1 ? CATEGORY_PRIORITY.length : orderA) -
                        (orderB === -1 ? CATEGORY_PRIORITY.length : orderB)
                    );
                }

                return a.label.localeCompare(b.label, 'id');
            });
    })();

    const categoryOptions = [
        'Semua',
        ...categoryGroups.map((group) => group.label),
    ];

    const searchText = commoditySearch.trim().toLowerCase();

    const matchesSearch = (commodity: CommodityOption): boolean => {
        if (searchText === '') {
            return true;
        }

        return (
            commodity.name.toLowerCase().includes(searchText) ||
            (commodity.code ?? '').toLowerCase().includes(searchText) ||
            (commodity.scientific_name ?? '')
                .toLowerCase()
                .includes(searchText)
        );
    };

    // Kategori tetap ditampilkan sekaligus; filter dan pencarian hanya
    // menyaring komoditas yang terlihat tanpa menghapus pilihan pengguna.
    const visibleGroups = categoryGroups
        .filter(
            (group) =>
                categoryFilter === 'Semua' || group.label === categoryFilter,
        )
        .map((group) => ({
            ...group,
            items: group.items.filter(matchesSearch),
        }))
        .filter((group) => group.items.length > 0);

    const visibleIds = visibleGroups.flatMap((group) =>
        group.items.map((item) => item.id),
    );

    const selectedSet = new Set(data.commodity_ids);
    const selectedCommodities = commodities.filter((commodity) =>
        selectedSet.has(commodity.id),
    );

    const toggleIds = (ids: number[]) => {
        if (ids.length === 0) {
            return;
        }

        const allSelected = ids.every((id) => selectedSet.has(id));

        setData(
            'commodity_ids',
            allSelected
                ? data.commodity_ids.filter((id) => !ids.includes(id))
                : Array.from(new Set([...data.commodity_ids, ...ids])),
        );
    };

    const toggleCommodity = (id: number) => {
        toggleIds([id]);
    };

    const toggleVisibleCommodities = () => {
        toggleIds(visibleIds);
    };

    const toggleCategory = (ids: number[]) => {
        toggleIds(ids);
    };

    const clearCommodities = () => {
        setData('commodity_ids', []);
    };

    const allVisibleSelected =
        visibleIds.length > 0 && visibleIds.every((id) => selectedSet.has(id));

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        transform((form) => ({
            ...form,
            commodity_ids: Array.from(
                new Set(
                    form.commodity_ids.filter(
                        (id) => Number.isInteger(id) && id > 0,
                    ),
                ),
            ),
        }));

        if (editing && optTarget) {
            put(`/opt-sasaran/${optTarget.id}`);
        } else {
            post('/opt-sasaran');
        }
    };

    return (
        <>
            <Head title={editing ? 'Ubah OPT' : 'Tambah OPT'} />

            <form
                onSubmit={submit}
                className="flex flex-col gap-5 p-4 md:p-6"
            >
                <PageHeader
                    eyebrow="Master Data"
                    title={editing ? 'Ubah Data OPT' : 'Tambah OPT'}
                    description="Lengkapi identitas OPT dan pilih komoditas terdampak sebagai dasar relasi dengan pestisida."
                    backHref="/opt-sasaran"
                    backLabel="Kembali ke daftar OPT"
                    actions={
                        <>
                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                type="button"
                            >
                                <Link href="/opt-sasaran">
                                    <ArrowLeft className="size-4" />{t('common.cancel')}</Link>
                            </Button>

                            <Button
                                type="submit"
                                size="sm"
                                disabled={processing}
                            >
                                <Save className="size-4" />
                                {editing
                                    ? 'Simpan Perubahan'
                                    : 'Simpan OPT'}
                            </Button>
                        </>
                    }
                />

                <div className="grid gap-4 xl:grid-cols-3">
                    <div className="space-y-4 xl:col-span-2">
                        <SectionCard
                            title="Identitas OPT"
                            icon={<Bug className="size-4" />}
                        >
                            <div className="grid gap-4 md:grid-cols-2">
                                <Field
                                    label="Kode OPT"
                                    error={errors.code}
                                    hint="Kosongkan untuk dibuat otomatis."
                                >
                                    <input
                                        className={inputClass}
                                        value={data.code}
                                        onChange={(event) =>
                                            setData(
                                                'code',
                                                event.target.value.toUpperCase(),
                                            )
                                        }
                                        placeholder="OPT-WBC"
                                    />
                                </Field>

                                <Field
                                    label="Jenis"
                                    required
                                    error={errors.type}
                                >
                                    <NativeSelect
                                        value={data.type}
                                        onChange={(event) =>
                                            setData(
                                                'type',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {types.map((item) => (
                                            <option key={item} value={item}>
                                                {item}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </Field>

                                <Field
                                    label="Nama OPT"
                                    required
                                    error={errors.name}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.name}
                                        onChange={(event) =>
                                            setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Wereng Batang Cokelat"
                                    />
                                </Field>

                                <Field
                                    label="Nama Ilmiah"
                                    error={errors.scientific_name}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.scientific_name}
                                        onChange={(event) =>
                                            setData(
                                                'scientific_name',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Nilaparvata lugens"
                                    />
                                </Field>

                                <Field
                                    label="Bagian Tanaman Terserang"
                                    error={errors.plant_parts}
                                    hint="Contoh: Daun, batang, malai."
                                >
                                    <input
                                        className={inputClass}
                                        value={data.plant_parts}
                                        onChange={(event) =>
                                            setData(
                                                'plant_parts',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>

                                <Field label="Status OPT">
                                    <label className="flex h-9 items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            className="size-4 rounded border-input accent-emerald-600"
                                            checked={data.is_active}
                                            onChange={(event) =>
                                                setData(
                                                    'is_active',
                                                    event.target.checked,
                                                )
                                            }
                                        />
                                        OPT aktif
                                    </label>
                                </Field>

                                <Field
                                    label="Gejala Serangan"
                                    error={errors.symptoms}
                                    className="md:col-span-2"
                                >
                                    <NativeTextarea
                                        rows={3}
                                        value={data.symptoms}
                                        onChange={(event) =>
                                            setData(
                                                'symptoms',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Daun menguning, tanaman mengering seperti terbakar..."
                                    />
                                </Field>

                                <Field
                                    label={t('common.description')}
                                    error={errors.description}
                                    className="md:col-span-2"
                                >
                                    <NativeTextarea
                                        rows={3}
                                        value={data.description}
                                        onChange={(event) =>
                                            setData(
                                                'description',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Keterangan tambahan mengenai OPT."
                                    />
                                </Field>
                            </div>
                        </SectionCard>

                        <SectionCard
                            title="Komoditas Terdampak"
                            subtitle="Pilih satu atau beberapa komoditas berdasarkan kategori tanaman."
                            icon={<Wheat className="size-4" />}
                        >
                            <div className="space-y-5">
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="relative flex-1">
                                        <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />

                                        <input
                                            type="search"
                                            className={`${inputClass} pl-9`}
                                            placeholder="Cari nama, kode, atau nama ilmiah komoditas..."
                                            value={commoditySearch}
                                            onChange={(event) =>
                                                setCommoditySearch(
                                                    event.target.value,
                                                )
                                            }
                                            data-test="opt-commodity-search"
                                        />
                                    </div>

                                    <div className="flex items-center justify-between gap-3">
                                        <span className="whitespace-nowrap text-sm text-muted-foreground">
                                            {data.commodity_ids.length} dipilih
                                        </span>

                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={clearCommodities}
                                            disabled={
                                                data.commodity_ids.length === 0
                                            }
                                        >
                                            <X className="size-4" />
                                            Hapus Pilihan
                                        </Button>
                                    </div>
                                </div>

                                <div
                                    className="flex flex-wrap gap-2 border-b border-border pb-3"
                                    role="group"
                                    aria-label="Filter kategori komoditas"
                                >
                                    {categoryOptions.map((category) => {
                                        const active =
                                            categoryFilter === category;

                                        return (
                                            <button
                                                key={category}
                                                type="button"
                                                aria-pressed={active}
                                                onClick={() =>
                                                    setCategoryFilter(category)
                                                }
                                                className={`
                                                    inline-flex items-center gap-2
                                                    rounded-lg border px-3 py-2
                                                    text-sm font-medium transition-colors
                                                    ${
                                                        active
                                                            ? 'border-emerald-600 bg-emerald-600 text-white'
                                                            : 'border-border bg-background text-muted-foreground hover:border-emerald-400 hover:text-foreground'
                                                    }
                                                `}
                                            >
                                                {category}
                                                <span
                                                    className={`
                                                        rounded-full px-1.5 py-0.5
                                                        text-xs
                                                        ${
                                                            active
                                                                ? 'bg-white/20 text-white'
                                                                : 'bg-muted text-muted-foreground'
                                                        }
                                                    `}
                                                >
                                                    {category === 'Semua'
                                                        ? commodities.length
                                                        : (categoryGroups.find(
                                                              (group) =>
                                                                  group.label ===
                                                                  category,
                                                          )?.items.length ?? 0)}
                                                </span>
                                            </button>
                                        );
                                    })}
                                </div>

                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p className="text-sm font-semibold">
                                            {categoryFilter === 'Semua'
                                                ? 'Semua Kategori'
                                                : categoryFilter}
                                        </p>

                                        <p className="text-xs text-muted-foreground">
                                            Menampilkan{' '}
                                            {visibleIds.length} komoditas dari{' '}
                                            {visibleGroups.length} kategori
                                        </p>
                                    </div>

                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={toggleVisibleCommodities}
                                        disabled={visibleIds.length === 0}
                                    >
                                        {allVisibleSelected ? (
                                            <>
                                                <X className="size-4" />
                                                Batalkan Pilihan
                                            </>
                                        ) : (
                                            <>
                                                <CheckSquare className="size-4" />
                                                Pilih Semua
                                            </>
                                        )}
                                    </Button>
                                </div>

                                {visibleGroups.length > 0 ? (
                                    <div className="space-y-3">
                                        {visibleGroups.map((group) => {
                                            const groupIds = group.items.map(
                                                (item) => item.id,
                                            );
                                            const selectedInGroup =
                                                selectedCommodities.filter(
                                                    (item) =>
                                                        commodityCategory(
                                                            item.group_name,
                                                        ) === group.label,
                                                ).length;
                                            const allGroupSelected =
                                                groupIds.length > 0 &&
                                                groupIds.every((id) =>
                                                    selectedSet.has(id),
                                                );

                                            return (
                                                <div
                                                    key={group.label}
                                                    className="overflow-hidden rounded-xl border border-border"
                                                >
                                                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-border bg-muted/40 px-3 py-2">
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <h4 className="text-sm font-semibold">
                                                                {group.label}
                                                            </h4>

                                                            <span className="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                                {
                                                                    selectedInGroup
                                                                }{' '}
                                                                dari{' '}
                                                                {
                                                                    categoryGroups.find(
                                                                        (item) =>
                                                                            item.label ===
                                                                            group.label,
                                                                    )?.items
                                                                        .length
                                                                }{' '}
                                                                dipilih
                                                            </span>
                                                        </div>

                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                toggleCategory(
                                                                    groupIds,
                                                                )
                                                            }
                                                            className="text-xs font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-400"
                                                        >
                                                            {allGroupSelected
                                                                ? 'Batalkan kategori'
                                                                : 'Pilih kategori'}
                                                        </button>
                                                    </div>

                                                    <div className="grid grid-cols-1 gap-2 p-3 sm:grid-cols-2 lg:grid-cols-3">
                                                        {group.items.map(
                                                            (commodity) => {
                                                                const selected =
                                                                    selectedSet.has(
                                                                        commodity.id,
                                                                    );

                                                                return (
                                                                    <label
                                                                        key={
                                                                            commodity.id
                                                                        }
                                                                        className={`
                                                                            flex cursor-pointer items-start gap-3
                                                                            rounded-lg border p-3
                                                                            transition-colors
                                                                            ${
                                                                                selected
                                                                                    ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/20'
                                                                                    : 'border-border hover:border-emerald-400'
                                                                            }
                                                                        `}
                                                                    >
                                                                        <input
                                                                            type="checkbox"
                                                                            checked={
                                                                                selected
                                                                            }
                                                                            onChange={() =>
                                                                                toggleCommodity(
                                                                                    commodity.id,
                                                                                )
                                                                            }
                                                                            className="mt-0.5 size-4 shrink-0 rounded accent-emerald-600"
                                                                        />

                                                                        <div className="min-w-0 flex-1">
                                                                            <p className="text-sm font-medium">
                                                                                {
                                                                                    commodity.name
                                                                                }
                                                                            </p>

                                                                            {commodity.scientific_name && (
                                                                                <p className="mt-1 text-xs text-muted-foreground italic">
                                                                                    {
                                                                                        commodity.scientific_name
                                                                                    }
                                                                                </p>
                                                                            )}

                                                                            {commodity.code && (
                                                                                <p className="mt-1 text-xs text-muted-foreground">
                                                                                    Kode:{' '}
                                                                                    {
                                                                                        commodity.code
                                                                                    }
                                                                                </p>
                                                                            )}
                                                                        </div>

                                                                        {selected && (
                                                                            <Check className="size-4 shrink-0 text-emerald-600" />
                                                                        )}
                                                                    </label>
                                                                );
                                                            },
                                                        )}
                                                    </div>
                                                </div>
                                            );
                                        })}
                                    </div>
                                ) : (
                                    <div className="rounded-lg border border-dashed p-8 text-center">
                                        <Search className="mx-auto mb-2 size-6 text-muted-foreground" />

                                        <p className="text-sm font-medium">
                                            Komoditas tidak ditemukan
                                        </p>

                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Coba ubah kata pencarian atau pilih
                                            kategori lain.
                                        </p>
                                    </div>
                                )}

                                <div className="space-y-3 rounded-lg border bg-muted/20 p-3">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <h4 className="text-sm font-semibold">
                                                Komoditas Terpilih
                                            </h4>

                                            <p className="text-xs text-muted-foreground">
                                                Daftar komoditas yang akan
                                                dihubungkan dengan OPT ini.
                                            </p>
                                        </div>

                                        <span className="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                            {selectedCommodities.length}{' '}
                                            komoditas
                                        </span>
                                    </div>

                                    {selectedCommodities.length > 0 ? (
                                        <div className="flex flex-wrap gap-2">
                                            {selectedCommodities.map(
                                                (commodity) => (
                                                    <span
                                                        key={commodity.id}
                                                        className="inline-flex items-center gap-2 rounded-full border bg-background px-3 py-1.5 text-xs"
                                                    >
                                                        <span className="flex flex-col">
                                                            <span className="font-medium">
                                                                {commodity.name}
                                                            </span>
                                                            <span className="text-[10px] text-muted-foreground">
                                                                {commodityCategory(
                                                                    commodity.group_name,
                                                                )}
                                                            </span>
                                                        </span>

                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                toggleCommodity(
                                                                    commodity.id,
                                                                )
                                                            }
                                                            className="rounded-full text-muted-foreground hover:text-rose-600"
                                                            aria-label={`Hapus ${commodity.name}`}
                                                        >
                                                            <X className="size-3.5" />
                                                        </button>
                                                    </span>
                                                ),
                                            )}
                                        </div>
                                    ) : (
                                        <p className="text-xs text-muted-foreground">
                                            Belum ada komoditas yang dipilih.
                                        </p>
                                    )}
                                </div>

                                {errors.commodity_ids && (
                                    <p className="text-xs font-medium text-rose-600">
                                        {errors.commodity_ids}
                                    </p>
                                )}
                            </div>
                        </SectionCard>
                    </div>

                    <div className="space-y-4">
                        <SectionCard
                            title="Ringkasan"
                            icon={<Wheat className="size-4" />}
                        >
                            <div className="space-y-3 text-xs text-muted-foreground">
                                <p>
                                    Komoditas yang dipilih akan muncul sebagai
                                    pilihan pada relasi produk pestisida dan
                                    halaman referensi pengendalian OPT.
                                </p>

                                <p>
                                    Satu OPT dapat terhubung ke beberapa
                                    komoditas tanpa membuat data OPT duplikat.
                                </p>

                                <p>
                                    Pastikan kategori komoditas sudah benar
                                    melalui menu Daftar Komoditas.
                                </p>

                                <div className="rounded-lg border bg-muted/30 p-3">
                                    <p className="font-medium text-foreground">
                                        Total komoditas terpilih
                                    </p>

                                    <p className="mt-1 text-2xl font-bold text-emerald-600">
                                        {selectedCommodities.length}
                                    </p>
                                </div>
                            </div>
                        </SectionCard>

                        {editing && optTarget && (
                            <SectionCard title="Informasi Data">
                                <div className="space-y-2 text-xs text-muted-foreground">
                                    <p>
                                        Kode:{' '}
                                        <span className="font-mono">
                                            {optTarget.code}
                                        </span>
                                    </p>

                                    <p>
                                        Dibuat:{' '}
                                        {optTarget.created_at
                                            ? new Date(
                                                  optTarget.created_at,
                                              ).toLocaleDateString('id-ID')
                                            : '-'}
                                    </p>
                                </div>
                            </SectionCard>
                        )}
                    </div>
                </div>
            </form>
        </>
    );
}

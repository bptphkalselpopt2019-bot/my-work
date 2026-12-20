import { Head, router, useForm } from '@inertiajs/react';
import {
    Building2,
    Download,
    Home,
    Landmark,
    Map as MapIcon,
    MapPin,
    MapPinned,
    Pencil,
    Plus,
    Trash2,
    Upload,
} from 'lucide-react';
import { useRef, useState } from 'react';
import {
    ActionMenu,
    Button,
    DataTable,
    EmptyState,
    Field,
    NativeSelect,
    PageHeader,
    SearchFilter,
    SectionCard,
    StatCard,
    StatusIndicator,
    inputClass,
    useConfirm,
    type Column,
} from '@/components/shared';
import { int } from '@/lib/format';
import type { Region } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Filters = {
    search?: string;
    level?: string;
    status?: string;
};

type ParentOption = {
    id: number;
    parent_id: number | null;
    level: string;
    name: string;
};

type Counts = {
    total: number;
    provinsi: number;
    kabupaten: number;
    kecamatan: number;
    desa: number;
};

type Props = {
    regions: Region[];
    parentOptions: ParentOption[];
    counts: Counts;
    levels: Record<string, string>;
    parentLevels: Record<string, string | null>;
    filters: Filters;
};

type FormData = {
    level: string;
    code: string;
    name: string;
    parent_id: string;
    is_active: boolean;
};

const empty: FormData = {
    level: 'provinsi',
    code: '',
    name: '',
    parent_id: '',
    is_active: true,
};

const namePlaceholder: Record<string, string> = {
    provinsi: 'Kalimantan Selatan',
    kabupaten: 'Kabupaten Tanah Laut',
    kecamatan: 'Kecamatan Pelaihari',
    desa: 'Desa Sungai Riam',
};

export default function RegionsIndex({
    regions,
    parentOptions,
    counts,
    levels,
    parentLevels,
    filters,
}: Props) {
    const { t } = useI18n();
    const fileInput = useRef<HTMLInputElement>(null);
    const [editing, setEditing] = useState<Region | null>(null);
    const { confirm, dialog } = useConfirm();
    const [state, setState] = useState({
        search: filters.search ?? '',
        level: filters.level ?? '',
        status: filters.status ?? '',
    });

    const { data, setData, post, put, processing, errors, reset } =
        useForm<FormData>({ ...empty });

    const parentMap = new Map(parentOptions.map((option) => [option.id, option]));

    const parentLevel = parentLevels[data.level] ?? null;
    const availableParents = parentOptions.filter(
        (option) => option.level === parentLevel,
    );

    const parentOptionLabel = (option: ParentOption) => {
        const parent = option.parent_id
            ? parentMap.get(option.parent_id)
            : undefined;

        if (option.level === 'kecamatan' || option.level === 'desa') {
            return parent ? `${option.name} — ${parent.name}` : option.name;
        }

        return option.name;
    };

    const apply = () => {
        router.get(
            '/wilayah',
            {
                search: state.search || undefined,
                level: state.level || undefined,
                status: state.status || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilters = () => {
        setState({ search: '', level: '', status: '' });
        router.get('/wilayah', {}, { preserveState: true, replace: true });
    };

    const startCreate = () => {
        setEditing(null);
        reset();
    };

    const startEdit = (region: Region) => {
        setEditing(region);
        setData({
            level: region.level,
            code: region.code ?? '',
            name: region.name,
            parent_id: region.parent_id ? String(region.parent_id) : '',
            is_active: region.is_active,
        });
    };

    const cancelEdit = () => {
        setEditing(null);
        reset();
    };

    const changeLevel = (level: string) => {
        setData({ ...data, level, parent_id: '' });
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (editing) {
            put(`/wilayah/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => cancelEdit(),
            });
        } else {
            post('/wilayah', {
                preserveScroll: true,
                onSuccess: () => reset(),
            });
        }
    };

    const remove = async (region: Region) => {
        const approved = await confirm({
            title: 'Hapus Wilayah',
            message: `Hapus wilayah "${region.name}"? Wilayah yang masih memiliki sub-wilayah tidak dapat dihapus.`,
            confirmLabel: 'Hapus',
        });

        if (approved) {
            router.delete(`/wilayah/${region.id}`, { preserveScroll: true });
        }
    };

    const importFile = (file: File | null) => {
        if (!file) {
            return;
        }

        const form = new FormData();
        form.append('file', file);

        router.post('/wilayah/impor', form, {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                if (fileInput.current) {
                    fileInput.current.value = '';
                }
            },
        });
    };

    const columns: Column<Region>[] = [
        {
            key: 'name',
            label: 'Wilayah',
            render: (row) => (
                <div>
                    <p className="text-sm font-semibold">{row.name}</p>
                    <p className="text-[11px] text-muted-foreground">
                        {row.code ? `Kode: ${row.code}` : 'Tanpa kode'}
                    </p>
                </div>
            ),
        },
        {
            key: 'level',
            label: 'Tingkat',
            render: (row) => (
                <span className="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300">
                    {row.level_label ?? levels[row.level] ?? row.level}
                </span>
            ),
        },
        {
            key: 'parent',
            label: 'Induk Wilayah',
            render: (row) => (
                <span className="text-xs">
                    {row.parent?.name ?? (
                        <span className="text-muted-foreground">—</span>
                    )}
                </span>
            ),
        },
        {
            key: 'children_count',
            label: 'Sub-wilayah',
            render: (row) => (
                <span className="text-xs text-muted-foreground">
                    {row.children_count
                        ? `${int(row.children_count)} wilayah`
                        : '—'}
                </span>
            ),
        },
        {
            key: 'is_active',
            label: 'Status',
            render: (row) => (
                <StatusIndicator
                    value={row.is_active ? 'aktif' : 'nonaktif'}
                    label={row.is_active ? 'Aktif' : 'Nonaktif'}
                />
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <ActionMenu
                    label="Aksi Wilayah"
                    items={[
                        {
                            key: 'edit',
                            label: 'Ubah',
                            icon: <Pencil className="size-4" />,
                            onSelect: () => startEdit(row),
                        },
                        {
                            key: 'delete',
                            label: 'Hapus',
                            icon: <Trash2 className="size-4" />,
                            destructive: true,
                            onSelect: () => void remove(row),
                        },
                    ]}
                />
            ),
        },
    ];

    return (
        <>
            <Head title="Master Wilayah" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Master Data"
                    title="Wilayah"
                    description="Kelola data wilayah berjenjang mulai dari Provinsi Kalimantan Selatan, Kabupaten/Kota, Kecamatan, hingga Desa/Kelurahan."
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <a href="/wilayah/ekspor">
                                    <Download className="size-4" /> Excel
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
                            <Button
                                type="button"
                                size="sm"
                                onClick={startCreate}
                            >
                                <Plus className="size-4" /> Wilayah Baru
                            </Button>
                        </>
                    }
                />

                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                    <StatCard
                        label="Total Wilayah"
                        value={int(counts.total)}
                        hint="Seluruh tingkatan"
                        icon={MapIcon}
                        tone="emerald"
                    />
                    <StatCard
                        label="Provinsi"
                        value={int(counts.provinsi)}
                        hint="Tingkat provinsi"
                        icon={Landmark}
                        tone="sky"
                    />
                    <StatCard
                        label="Kabupaten/Kota"
                        value={int(counts.kabupaten)}
                        hint="Tingkat kabupaten & kota"
                        icon={Building2}
                        tone="violet"
                    />
                    <StatCard
                        label="Kecamatan"
                        value={int(counts.kecamatan)}
                        hint="Tingkat kecamatan"
                        icon={MapPinned}
                        tone="amber"
                    />
                    <StatCard
                        label="Desa/Kelurahan"
                        value={int(counts.desa)}
                        hint="Tingkat desa & kelurahan"
                        icon={Home}
                        tone="slate"
                    />
                </div>

                <div className="grid gap-4 xl:grid-cols-3">
                    <SectionCard
                        title={
                            editing
                                ? `Ubah Wilayah: ${editing.name}`
                                : 'Tambah Wilayah'
                        }
                        subtitle="Pilih tingkat wilayah, lalu pilih induk yang sesuai. Induk otomatis menyesuaikan jenjang wilayah."
                        icon={<MapPin className="size-4" />}
                        className="xl:col-span-1"
                        bodyClassName="space-y-4"
                    >
                        <form onSubmit={submit} className="space-y-4">
                            <Field
                                label="Tingkat Wilayah"
                                required
                                error={errors.level}
                            >
                                <NativeSelect
                                    data-test="region-level"
                                    value={data.level}
                                    onChange={(event) =>
                                        changeLevel(event.target.value)
                                    }
                                >
                                    {Object.entries(levels).map(
                                        ([value, label]) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </Field>

                            <Field
                                label="Nama Wilayah"
                                required
                                error={errors.name}
                            >
                                <input
                                    className={inputClass}
                                    data-test="region-name"
                                    value={data.name}
                                    onChange={(event) =>
                                        setData('name', event.target.value)
                                    }
                                    placeholder={
                                        namePlaceholder[data.level] ??
                                        'Nama wilayah'
                                    }
                                />
                            </Field>

                            <Field
                                label="Kode Wilayah"
                                error={errors.code}
                                hint="Opsional. Gunakan kode BPS agar mudah ditelusuri."
                            >
                                <input
                                    className={inputClass}
                                    data-test="region-code"
                                    value={data.code}
                                    onChange={(event) =>
                                        setData('code', event.target.value)
                                    }
                                    placeholder="Contoh: 6301"
                                />
                            </Field>

                            <Field
                                label={
                                    parentLevel
                                        ? `Induk Wilayah (${levels[parentLevel] ?? parentLevel})`
                                        : 'Induk Wilayah'
                                }
                                required={parentLevel !== null}
                                error={errors.parent_id}
                                hint={
                                    parentLevel
                                        ? 'Pilih wilayah induk sesuai jenjang.'
                                        : 'Tingkat provinsi tidak memiliki induk wilayah.'
                                }
                            >
                                <NativeSelect
                                    data-test="region-parent"
                                    value={data.parent_id}
                                    disabled={parentLevel === null}
                                    onChange={(event) =>
                                        setData(
                                            'parent_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">
                                        {parentLevel
                                            ? `Pilih ${levels[parentLevel] ?? parentLevel}`
                                            : '— Tidak ada induk (Provinsi) —'}
                                    </option>
                                    {availableParents.map((option) => (
                                        <option
                                            key={option.id}
                                            value={option.id}
                                        >
                                            {parentOptionLabel(option)}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>

                            {parentLevel && availableParents.length === 0 && (
                                <p className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-800 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200">
                                    Belum ada data{' '}
                                    {levels[parentLevel] ?? parentLevel}.
                                    Tambahkan wilayah induk terlebih dahulu.
                                </p>
                            )}

                            <Field label={t('common.status')}>
                                <label className="flex items-center gap-2 text-sm">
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
                                    Wilayah aktif
                                </label>
                            </Field>

                            <div className="flex gap-2">
                                <Button
                                    type="submit"
                                    size="sm"
                                    data-test="region-submit"
                                    disabled={processing}
                                >
                                    {editing
                                        ? 'Simpan Perubahan'
                                        : 'Simpan Wilayah'}
                                </Button>
                                {editing && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={cancelEdit}
                                    >{t('common.cancel')}</Button>
                                )}
                            </div>
                        </form>
                    </SectionCard>

                    <SectionCard bodyClassName="p-0" className="xl:col-span-2">
                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                apply();
                            }}
                            className="grid gap-3 border-b border-border p-4 md:grid-cols-2 xl:grid-cols-4"
                        >
                            <Field
                                label="Pencarian"
                                className="xl:col-span-2"
                            >
                                <SearchFilter
                                    value={state.search}
                                    onChange={(search) =>
                                        setState({ ...state, search })
                                    }
                                    placeholder="Nama wilayah, kode, atau induk..."
                                    aria-label="Cari wilayah"
                                />
                            </Field>
                            <Field label="Tingkat">
                                <NativeSelect
                                    value={state.level}
                                    onChange={(event) =>
                                        setState({
                                            ...state,
                                            level: event.target.value,
                                        })
                                    }
                                >
                                    <option value="">Semua tingkat</option>
                                    {Object.entries(levels).map(
                                        ([value, label]) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </Field>
                            <Field label={t('common.status')}>
                                <NativeSelect
                                    value={state.status}
                                    onChange={(event) =>
                                        setState({
                                            ...state,
                                            status: event.target.value,
                                        })
                                    }
                                >
                                    <option value="">{t('common.allStatus')}</option>
                                    <option value="aktif">{t('common.active')}</option>
                                    <option value="nonaktif">{t('common.inactive')}</option>
                                </NativeSelect>
                            </Field>
                            <div className="flex items-end gap-2 md:col-span-2 xl:col-span-4">
                                <Button type="submit" size="sm">
                                    Terapkan Filter
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={resetFilters}
                                >{t('common.reset')}</Button>
                            </div>
                        </form>

                        {regions.length === 0 ? (
                            <div className="p-6">
                                <EmptyState
                                    icon={MapPin}
                                    title="Wilayah tidak ditemukan"
                                    description="Tambahkan wilayah melalui formulir di samping atau ubah filter pencarian."
                                />
                            </div>
                        ) : (
                            <DataTable
                                columns={columns}
                                rows={regions}
                                rowKey={(row) => row.id}
                            />
                        )}
                    </SectionCard>
                </div>
            </div>
            {dialog}
        </>
    );
}

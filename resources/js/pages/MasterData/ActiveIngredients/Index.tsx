import { Head, router, useForm } from '@inertiajs/react';
import {
    Download,
    FlaskConical,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import {
    ActionMenu,
    Button,
    DataTable,
    EmptyState,
    Field,
    NativeSelect,
    NativeTextarea,
    PageHeader,
    SearchFilter,
    SectionCard,
    StatusIndicator,
    inputClass,
    useConfirm,
    type Column,
} from '@/components/shared';
import type { ActiveIngredient } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Filters = {
    search?: string;
    chemical_group?: string;
    status?: string;
};

type Props = {
    ingredients: ActiveIngredient[];
    chemicalGroups: string[];
    filters: Filters;
};

type FormData = {
    name: string;
    common_name: string;
    chemical_group: string;
    mechanism: string;
    description: string;
    is_active: boolean;
};

const empty: FormData = {
    name: '',
    common_name: '',
    chemical_group: '',
    mechanism: '',
    description: '',
    is_active: true,
};

export default function ActiveIngredientsIndex({
    ingredients,
    chemicalGroups,
    filters,
}: Props) {
    const { t } = useI18n();
    const [editing, setEditing] = useState<ActiveIngredient | null>(null);
    const { confirm, dialog } = useConfirm();
    const [state, setState] = useState({
        search: filters.search ?? '',
        chemical_group: filters.chemical_group ?? '',
        status: filters.status ?? '',
    });

    const { data, setData, post, put, processing, errors, reset } =
        useForm<FormData>({ ...empty });

    const apply = () => {
        router.get(
            '/bahan-aktif',
            {
                search: state.search || undefined,
                chemical_group: state.chemical_group || undefined,
                status: state.status || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilters = () => {
        setState({ search: '', chemical_group: '', status: '' });
        router.get('/bahan-aktif', {}, { preserveState: true, replace: true });
    };

    const startEdit = (ingredient: ActiveIngredient) => {
        setEditing(ingredient);
        setData({
            name: ingredient.name,
            common_name: ingredient.common_name ?? '',
            chemical_group: ingredient.chemical_group ?? '',
            mechanism: ingredient.mechanism ?? '',
            description: ingredient.description ?? '',
            is_active: ingredient.is_active,
        });
    };

    const cancelEdit = () => {
        setEditing(null);
        reset();
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (editing) {
            put(`/bahan-aktif/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => cancelEdit(),
            });
        } else {
            post('/bahan-aktif', {
                preserveScroll: true,
                onSuccess: () => reset(),
            });
        }
    };

    const remove = async (ingredient: ActiveIngredient) => {
        const approved = await confirm({
            title: 'Hapus Bahan Aktif',
            message: `Hapus bahan aktif "${ingredient.name}"? Bahan aktif yang masih digunakan produk tidak dapat dihapus.`,
            confirmLabel: 'Hapus',
        });

        if (approved) {
            router.delete(`/bahan-aktif/${ingredient.id}`, {
                preserveScroll: true,
            });
        }
    };

    const columns: Column<ActiveIngredient>[] = [
        {
            key: 'name',
            label: 'Bahan Aktif',
            render: (row) => (
                <div>
                    <p className="text-sm font-semibold">{row.name}</p>
                    {row.common_name && (
                        <p className="text-[11px] text-muted-foreground">
                            {row.common_name}
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'chemical_group',
            label: 'Kelompok Kimia',
            render: (row) => (
                <span className="text-xs">
                    {row.chemical_group || (
                        <span className="text-muted-foreground">-</span>
                    )}
                </span>
            ),
        },
        {
            key: 'mechanism',
            label: 'Mekanisme (IRAC/FRAC/HRAC)',
            render: (row) => (
                <span className="line-clamp-2 text-xs text-muted-foreground">
                    {row.mechanism || '-'}
                </span>
            ),
        },
        {
            key: 'pesticides_count',
            label: 'Produk Terdaftar',
            render: (row) => (
                <span className="text-xs font-semibold">
                    {row.pesticides_count ?? 0} produk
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
                    label="Aksi Bahan Aktif"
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
            <Head title="Master Bahan Aktif" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Master Data"
                    title="Bahan Aktif"
                    description="Master data bahan aktif beserta kelompok kimia dan mekanisme kerja. Satu produk pestisida dapat memuat beberapa bahan aktif."
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <a href="/bahan-aktif/ekspor">
                                    <Download className="size-4" /> Excel
                                </a>
                            </Button>
                            <Button
                                size="sm"
                                onClick={() => cancelEdit()}
                                type="button"
                            >
                                <Plus className="size-4" /> Bahan Aktif Baru
                            </Button>
                        </>
                    }
                />

                <div className="grid gap-4 xl:grid-cols-3">
                    <SectionCard
                        title={
                            editing
                                ? `Ubah Bahan Aktif: ${editing.name}`
                                : 'Tambah Bahan Aktif'
                        }
                        icon={<FlaskConical className="size-4" />}
                        className="xl:col-span-1"
                        bodyClassName="space-y-4"
                    >
                        <form onSubmit={submit} className="space-y-4">
                            <Field label="Nama Bahan Aktif" required error={errors.name}>
                                <input
                                    className={inputClass}
                                    value={data.name}
                                    onChange={(event) =>
                                        setData('name', event.target.value)
                                    }
                                    placeholder="Deltamethrin"
                                />
                            </Field>
                            <Field
                                label="Sinonim / Nama Umum"
                                error={errors.common_name}
                            >
                                <input
                                    className={inputClass}
                                    value={data.common_name}
                                    onChange={(event) =>
                                        setData('common_name', event.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Kelompok Kimia"
                                error={errors.chemical_group}
                                hint="Contoh: Pyrethroid, Triazole, Carbamate."
                            >
                                <input
                                    className={inputClass}
                                    list="chemical-groups"
                                    value={data.chemical_group}
                                    onChange={(event) =>
                                        setData(
                                            'chemical_group',
                                            event.target.value,
                                        )
                                    }
                                />
                                <datalist id="chemical-groups">
                                    {chemicalGroups.map((group) => (
                                        <option key={group} value={group} />
                                    ))}
                                </datalist>
                            </Field>
                            <Field
                                label="Mekanisme Kerja"
                                error={errors.mechanism}
                                hint="Kode aksi, misal IRAC 3A atau FRAC 11."
                            >
                                <input
                                    className={inputClass}
                                    value={data.mechanism}
                                    onChange={(event) =>
                                        setData('mechanism', event.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Keterangan"
                                error={errors.description}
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
                                />
                            </Field>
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
                                    Bahan aktif aktif
                                </label>
                            </Field>
                            <div className="flex gap-2">
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={processing}
                                >
                                    {editing ? 'Simpan Perubahan' : 'Simpan'}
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
                                    placeholder="Nama bahan aktif, kelompok kimia..."
                                    aria-label="Cari bahan aktif"
                                />
                            </Field>
                            <Field label="Kelompok Kimia">
                                <NativeSelect
                                    value={state.chemical_group}
                                    onChange={(event) =>
                                        setState({
                                            ...state,
                                            chemical_group: event.target.value,
                                        })
                                    }
                                >
                                    <option value="">Semua kelompok</option>
                                    {chemicalGroups.map((group) => (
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

                        {ingredients.length === 0 ? (
                            <div className="p-6">
                                <EmptyState
                                    icon={FlaskConical}
                                    title="Bahan aktif tidak ditemukan"
                                    description="Tambahkan bahan aktif melalui formulir di samping atau ubah filter pencarian."
                                />
                            </div>
                        ) : (
                            <DataTable
                                columns={columns}
                                rows={ingredients}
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

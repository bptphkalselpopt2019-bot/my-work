import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Tags, Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
    ActionMenu,
    Button,
    DataTable,
    FormField,
    NativeTextarea,
    PageHeader,
    SearchFilter,
    SectionCard,
    StatusIndicator,
    inputClass,
    useConfirm,
    type Column,
} from '@/components/shared';
import type { Category } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    categories: Category[];
};

type FormData = {
    code: string;
    name: string;
    description: string;
    is_active: boolean;
};

const empty: FormData = { code: '', name: '', description: '', is_active: true };

export default function CategoriesIndex({ categories }: Props) {
    const { t } = useI18n();
    const [editing, setEditing] = useState<Category | null>(null);
    const [search, setSearch] = useState('');
    const { confirm, dialog } = useConfirm();
    const { data, setData, post, put, processing, errors, reset } = useForm<FormData>({ ...empty });

    const filtered = categories.filter((category) => {
        const query = search.trim().toLowerCase();
        if (!query) {
            return true;
        }

        return [category.code, category.name, category.description ?? ''].some(
            (value) => value.toLowerCase().includes(query),
        );
    });

    const startEdit = (category: Category) => {
        setEditing(category);
        setData({
            code: category.code,
            name: category.name,
            description: category.description ?? '',
            is_active: category.is_active,
        });
    };

    const cancelEdit = () => {
        setEditing(null);
        reset();
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (editing) {
            put(`/golongan/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => cancelEdit(),
            });
        } else {
            post('/golongan', {
                preserveScroll: true,
                onSuccess: () => reset(),
            });
        }
    };

    const remove = async (category: Category) => {
        const approved = await confirm({
            title: 'Hapus Golongan',
            message: `Hapus golongan "${category.name}"? Golongan yang masih digunakan produk tidak dapat dihapus.`,
            confirmLabel: 'Hapus',
        });

        if (approved) {
            router.delete(`/golongan/${category.id}`, { preserveScroll: true });
        }
    };

    const columns: Column<Category>[] = [
        {
            key: 'code',
            label: 'Kode',
            render: (row) => (
                <span className="rounded bg-muted px-2 py-1 font-mono text-[11px] font-semibold">
                    {row.code}
                </span>
            ),
        },
        {
            key: 'name',
            label: 'Nama Golongan',
            render: (row) => <span className="text-sm font-semibold">{row.name}</span>,
        },
        {
            key: 'description',
            label: 'Keterangan',
            render: (row) => (
                <span className="text-xs text-muted-foreground">
                    {row.description || '-'}
                </span>
            ),
        },
        {
            key: 'pesticides_count',
            label: 'Produk',
            render: (row) => (
                <span className="text-xs font-semibold">{row.pesticides_count ?? 0}</span>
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
                    label="Aksi Golongan"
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
            <Head title="Golongan Pestisida" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Master Data"
                    title="Golongan Pestisida"
                    description="Klasifikasi produk berdasarkan jenis hama sasaran: insektisida, fungisida, herbisida, dan lainnya."
                />

                <div className="grid gap-4 xl:grid-cols-3">
                    <SectionCard
                        title={editing ? 'Ubah Golongan' : 'Tambah Golongan'}
                        icon={<Tags className="size-4" />}
                        className="xl:col-span-1"
                    >
                        <form onSubmit={submit} className="space-y-4">
                            <FormField label="Kode" required error={errors.code}>
                                <input
                                    className={inputClass}
                                    value={data.code}
                                    onChange={(event) => setData('code', event.target.value)}
                                    placeholder="INS"
                                    maxLength={20}
                                />
                            </FormField>
                            <FormField label="Nama Golongan" required error={errors.name}>
                                <input
                                    className={inputClass}
                                    value={data.name}
                                    onChange={(event) => setData('name', event.target.value)}
                                    placeholder="Insektisida"
                                />
                            </FormField>
                            <FormField label="Keterangan" error={errors.description}>
                                <NativeTextarea
                                    rows={3}
                                    value={data.description}
                                    onChange={(event) => setData('description', event.target.value)}
                                    placeholder="Deskripsi singkat golongan"
                                />
                            </FormField>
                            <label className="flex items-center gap-2 text-xs font-medium">
                                <input
                                    type="checkbox"
                                    className="size-4 rounded border-input accent-emerald-600"
                                    checked={data.is_active}
                                    onChange={(event) => setData('is_active', event.target.checked)}
                                />
                                Golongan aktif
                            </label>
                            <div className="flex gap-2">
                                <Button type="submit" size="sm" className="flex-1" disabled={processing}>
                                    <Plus className="size-4" />
                                    {editing ? 'Simpan Perubahan' : 'Tambah'}
                                </Button>
                                {editing && (
                                    <Button type="button" variant="outline" size="sm" onClick={cancelEdit}>{t('common.cancel')}</Button>
                                )}
                            </div>
                        </form>
                    </SectionCard>

                    <SectionCard
                        title="Daftar Golongan"
                        subtitle={`${filtered.length} dari ${categories.length} golongan terdaftar`}
                        className="xl:col-span-2"
                        bodyClassName="p-0"
                        actions={
                            <SearchFilter
                                value={search}
                                onChange={setSearch}
                                placeholder="Cari kode atau nama golongan..."
                                aria-label="Cari golongan"
                            />
                        }
                    >
                        <DataTable
                            columns={columns}
                            rows={filtered}
                            rowKey={(row) => row.id}
                            empty={search ? 'Tidak ada golongan yang cocok.' : undefined}
                        />
                    </SectionCard>
                </div>
            </div>
            {dialog}
        </>
    );
}

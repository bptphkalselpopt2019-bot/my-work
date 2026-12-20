import { Head, Link, router } from '@inertiajs/react';
import {
    Bug,
    Download,
    Eye,
    Pencil,
    Plus,
    Trash2,
    Upload,
    Wheat,
} from 'lucide-react';
import { useRef, useState } from 'react';
import {
    ActionMenu,
    Button,
    DataTable,
    Field,
    NativeSelect,
    PageHeader,
    SearchFilter,
    SectionCard,
    StatusIndicator,
    useConfirm,
    type Column,
} from '@/components/shared';
import type { Commodity, OptTarget } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    targets: OptTarget[];
    commodities: Pick<Commodity, 'id' | 'name' | 'group_name'>[];
    types: string[];
    filters: {
        search?: string;
        type?: string;
        commodity_id?: string | number;
        status?: string;
    };
};

const typeTone: Record<string, string> = {
    Hama: 'rendah',
    Penyakit: 'menunggu',
    Gulma: 'aktif',
    Lainnya: 'nonaktif',
};

export default function OptTargetsIndex({
    targets,
    commodities,
    types,
    filters,
}: Props) {
    const { t } = useI18n();
    const fileInput = useRef<HTMLInputElement>(null);
    const { confirm, dialog } = useConfirm();
    const [state, setState] = useState({
        search: filters.search ?? '',
        type: filters.type ?? '',
        commodity_id: String(filters.commodity_id ?? ''),
        status: filters.status ?? '',
    });

    const apply = () => {
        router.get(
            '/opt-sasaran',
            {
                search: state.search || undefined,
                type: state.type || undefined,
                commodity_id: state.commodity_id || undefined,
                status: state.status || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const reset = () => {
        setState({ search: '', type: '', commodity_id: '', status: '' });
        router.get('/opt-sasaran', {}, { preserveState: true, replace: true });
    };

    const remove = async (target: OptTarget) => {
        const approved = await confirm({
            title: 'Hapus OPT Sasaran',
            message: `Hapus OPT "${target.name}"? Tindakan ini tidak dapat dibatalkan.`,
            confirmLabel: 'Hapus',
        });

        if (approved) {
            router.delete(`/opt-sasaran/${target.id}`, { preserveScroll: true });
        }
    };

    const importFile = (file: File | null) => {
        if (!file) {
            return;
        }

        const form = new FormData();
        form.append('file', file);

        router.post('/opt-sasaran/impor', form, {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                if (fileInput.current) {
                    fileInput.current.value = '';
                }
            },
        });
    };

    const targetCommodities = (target: OptTarget) =>
        target.commodity_links ?? target.commodityLinks ?? [];

    const columns: Column<OptTarget>[] = [
        {
            key: 'name',
            label: 'OPT',
            render: (row) => (
                <div>
                    <Link
                        href={`/opt-sasaran/${row.id}`}
                        className="text-sm font-semibold hover:text-emerald-700"
                    >
                        {row.name}
                    </Link>
                    <p className="text-[11px] text-muted-foreground">
                        <span className="font-mono">{row.code ?? '-'}</span>
                        {row.scientific_name ? (
                            <span className="italic"> • {row.scientific_name}</span>
                        ) : null}
                    </p>
                </div>
            ),
        },
        {
            key: 'type',
            label: 'Jenis',
            render: (row) => (
                <StatusIndicator
                    value={typeTone[row.type] ?? 'nonaktif'}
                    label={row.type}
                    dot={false}
                />
            ),
        },
        {
            key: 'commodities',
            label: 'Komoditas Terdampak',
            render: (row) => {
                const items = targetCommodities(row);

                return (
                    <div className="flex max-w-72 flex-wrap gap-1">
                        {items.length === 0 ? (
                            <span className="text-[11px] text-muted-foreground">-</span>
                        ) : (
                            items.map((commodity) => (
                                <span
                                    key={commodity.id}
                                    className="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-medium text-sky-700 dark:bg-sky-950 dark:text-sky-300"
                                >
                                    <Wheat className="size-2.5" />
                                    {commodity.name}
                                </span>
                            ))
                        )}
                    </div>
                );
            },
        },
        {
            key: 'plant_parts',
            label: 'Bagian Terserang',
            render: (row) => (
                <span className="line-clamp-2 text-xs text-muted-foreground">
                    {row.plant_parts || '-'}
                </span>
            ),
        },
        {
            key: 'products',
            label: 'Produk Pestisida',
            render: (row) => (
                <div className="text-xs">
                    <p className="font-semibold">
                        {row.verified_products_count ?? 0} terverifikasi
                    </p>
                    <p className="text-[11px] text-muted-foreground">
                        {row.products_count ?? 0} total relasi label
                    </p>
                </div>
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
                    label="Aksi OPT"
                    items={[
                        {
                            key: 'detail',
                            label: 'Detail',
                            icon: <Eye className="size-4" />,
                            href: `/opt-sasaran/${row.id}`,
                        },
                        {
                            key: 'edit',
                            label: 'Ubah',
                            icon: <Pencil className="size-4" />,
                            href: `/opt-sasaran/${row.id}/edit`,
                        },
                        {
                            key: 'delete',
                            label: 'Hapus',
                            icon: <Trash2 className="size-4" />,
                            destructive: true,
                            separatorBefore: true,
                            onSelect: () => void remove(row),
                        },
                    ]}
                />
            ),
        },
    ];

    return (
        <>
            <Head title="Daftar OPT" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Master Data"
                    title="Daftar OPT"
                    description="Daftar organisme pengganggu tanaman beserta komoditas terdampak, gejala, bagian tanaman terserang, dan relasi produk pestisida."
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <a href="/opt-sasaran/ekspor">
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
                            <Button asChild size="sm">
                                <Link href="/opt-sasaran/tambah">
                                    <Plus className="size-4" /> Tambah OPT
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
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-2 xl:grid-cols-5"
                    >
                        <Field label="Pencarian" className="xl:col-span-2">
                            <SearchFilter
                                value={state.search}
                                onChange={(search) =>
                                    setState({ ...state, search })
                                }
                                placeholder="Nama OPT, nama ilmiah, atau kode..."
                                aria-label="Cari OPT"
                            />
                        </Field>
                        <Field label="Jenis">
                            <NativeSelect
                                value={state.type}
                                onChange={(event) =>
                                    setState({ ...state, type: event.target.value })
                                }
                            >
                                <option value="">{t('common.allTypes')}</option>
                                {types.map((item) => (
                                    <option key={item} value={item}>
                                        {item}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field label="Komoditas Terdampak">
                            <NativeSelect
                                value={state.commodity_id}
                                onChange={(event) =>
                                    setState({ ...state, commodity_id: event.target.value })
                                }
                            >
                                <option value="">{t('common.allCommodities')}</option>
                                {commodities.map((commodity) => (
                                    <option key={commodity.id} value={commodity.id}>
                                        {commodity.name}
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
                        <div className="flex items-end gap-2 md:col-span-2 xl:col-span-5">
                            <Button type="submit" size="sm">
                                Terapkan Filter
                            </Button>
                            <Button type="button" variant="outline" size="sm" onClick={reset}>{t('common.reset')}</Button>
                        </div>
                    </form>

                    <div className="flex items-center gap-2 border-b border-border bg-muted/30 px-4 py-2.5 text-xs text-muted-foreground">
                        <Bug className="size-4" />
                        {targets.length} data OPT ditemukan. Gunakan tombol Tambah OPT untuk
                        menambahkan data baru.
                    </div>

                    <DataTable
                        columns={columns}
                        rows={targets}
                        rowKey={(row) => row.id}
                        empty="Belum ada data OPT yang sesuai filter."
                    />
                </SectionCard>
            </div>
            {dialog}
        </>
    );
}

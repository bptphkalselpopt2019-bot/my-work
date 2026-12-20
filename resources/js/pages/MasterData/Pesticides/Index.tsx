import { Head, Link, router } from '@inertiajs/react';
import {
    Download,
    Eye,
    FlaskConical,
    Leaf,
    Pencil,
    Plus,
    Printer,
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
    PageHeader,
    Pagination,
    SearchFilter,
    SectionCard,
    StatusIndicator,
    useConfirm,
    type Column,
    type Paginator,
} from '@/components/shared';
import { num } from '@/lib/format';
import type { Category, Commodity, OptTarget, Pesticide } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Filters = {
    search?: string;
    category_id?: string;
    inventory_type?: string;
    type?: string;
    active_ingredient?: string;
    status?: string;
    registration_status?: string;
    commodity_id?: string;
    opt_target_id?: string;
};

type Props = {
    pesticides: Paginator<Pesticide>;
    categories: Category[];
    commodities: Pick<Commodity, 'id' | 'name'>[];
    optTargets: Pick<OptTarget, 'id' | 'name' | 'type'>[];
    inventoryTypes: Record<string, string>;
    filters: Filters;
    types: string[];
    registrationStatuses: string[];
};

const registrationTone: Record<string, string> = {
    aktif: 'aktif',
    kedaluwarsa: 'menunggu',
    dicabut: 'ditolak',
    belum_diverifikasi: 'nonaktif',
};

export default function PesticidesIndex({
    pesticides,
    categories,
    commodities,
    optTargets,
    inventoryTypes,
    filters,
    types,
    registrationStatuses,
}: Props) {
    const { t } = useI18n();
    const { confirm, dialog } = useConfirm();
    const [state, setState] = useState<Filters>({
        search: filters.search ?? '',
        category_id: filters.category_id ?? '',
        inventory_type: filters.inventory_type ?? '',
        type: filters.type ?? '',
        status: filters.status ?? '',
        registration_status: filters.registration_status ?? '',
        active_ingredient: filters.active_ingredient ?? '',
        commodity_id: filters.commodity_id ?? '',
        opt_target_id: filters.opt_target_id ?? '',
    });

    const apply = () => {
        router.get('/pestisida', state, { preserveState: true, replace: true });
    };

    const reset = () => {
        const cleared = {
            search: '',
            category_id: '',
            inventory_type: '',
            type: '',
            status: '',
            registration_status: '',
            active_ingredient: '',
            commodity_id: '',
            opt_target_id: '',
        };
        setState(cleared);
        router.get('/pestisida', {}, { preserveState: true, replace: true });
    };

    const remove = async (pesticide: Pesticide) => {
        const approved = await confirm({
            title: 'Hapus Barang',
            message: `Hapus data barang "${pesticide.trade_name}"? Tindakan ini tidak dapat dibatalkan.`,
            confirmLabel: 'Hapus',
        });

        if (approved) {
            router.delete(`/pestisida/${pesticide.id}`, {
                preserveScroll: true,
            });
        }
    };

    const columns: Column<Pesticide>[] = [
        {
            key: 'product',
            label: 'Produk',
            render: (row) => {
                const ingredients =
                    row.active_ingredients
                        ?.map((ingredient) => ingredient.name)
                        .join(' + ') || row.active_ingredient;

                return (
                    <div className="flex items-center gap-3">
                        <div className="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-emerald-50 text-emerald-600 dark:bg-emerald-950">
                            {row.photo_path ? (
                                <img
                                    src={`/pestisida/${row.id}/foto?thumb=320`}
                                    alt={row.trade_name}
                                    className="size-full object-cover"
                                    loading="lazy"
                                    decoding="async"
                                />
                            ) : (
                                <Leaf className="size-5" />
                            )}
                        </div>
                        <div className="min-w-0">
                            <Link
                                href={`/pestisida/${row.id}`}
                                className="block truncate text-sm font-semibold hover:text-emerald-700"
                            >
                                {row.trade_name}
                            </Link>
                            <span className="block max-w-64 truncate text-[11px] text-muted-foreground">
                                {row.code} • {ingredients}
                            </span>
                        </div>
                    </div>
                );
            },
        },
        {
            key: 'category',
            label: 'Jenis Barang / Golongan',
            render: (row) => (
                <div>
                    <p className="text-xs font-semibold">
                        {inventoryTypes[row.inventory_type] ?? row.inventory_type}
                    </p>
                    <p className="text-xs font-medium">
                        {row.category?.name ?? '-'}
                    </p>
                    <p className="text-[11px] text-muted-foreground">
                        {row.type || '-'}
                    </p>
                </div>
            ),
        },
        {
            key: 'targets',
            label: 'Sasaran',
            render: (row) => {
                const commodityNames =
                    row.commodities?.map((commodity) => commodity.name) ?? [];
                const optCount =
                    row.opt_targets_count ?? row.opt_targets?.length ?? 0;

                return (
                    <div className="space-y-1.5">
                        <div className="flex flex-wrap gap-1">
                            {commodityNames.length === 0 && (
                                <span className="text-[11px] text-muted-foreground">
                                    -
                                </span>
                            )}
                            {commodityNames.slice(0, 2).map((name) => (
                                <span
                                    key={name}
                                    className="inline-flex items-center rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-medium text-sky-700 dark:bg-sky-950 dark:text-sky-300"
                                >
                                    {name}
                                </span>
                            ))}
                            {commodityNames.length > 2 && (
                                <span className="text-[10px] text-muted-foreground">
                                    +{commodityNames.length - 2}
                                </span>
                            )}
                        </div>
                        <p className="flex items-center gap-1 text-[11px] text-muted-foreground">
                            <FlaskConical className="size-3" />
                            {optCount} OPT sasaran
                        </p>
                    </div>
                );
            },
        },
        {
            key: 'stock',
            label: 'Stok Aktif',
            render: (row) => {
                const stock = Number(row.stock_sum ?? 0);
                const min = Number(row.min_stock ?? 0);
                const status =
                    stock <= 0 ? 'Habis' : stock <= min ? 'Menipis' : 'Aman';

                return (
                    <div className="space-y-1">
                        <p className="text-xs font-semibold">
                            {num(stock, 2)} {row.unit}
                        </p>
                        <p className="text-[10px] text-muted-foreground">
                            Min. {num(min, 2)} {row.unit}
                        </p>
                        <StatusIndicator value={status} />
                    </div>
                );
            },
        },
        {
            key: 'is_active',
            label: 'Status',
            render: (row) => (
                <div className="space-y-1">
                    <StatusIndicator
                        value={row.is_active ? 'aktif' : 'nonaktif'}
                        label={row.is_active ? 'Aktif' : 'Nonaktif'}
                    />
                    {row.registration_status && (
                        <StatusIndicator
                            value={
                                registrationTone[row.registration_status] ??
                                'nonaktif'
                            }
                            label={row.registration_status
                                .replaceAll('_', ' ')
                                .replace(/\b\w/g, (letter) =>
                                    letter.toUpperCase(),
                                )}
                            dot={false}
                        />
                    )}
                </div>
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            headerClassName: 'text-right',
            className: 'text-right',
            render: (row) => (
                <ActionMenu
                    label="Aksi Barang"
                    items={[
                        {
                            key: 'detail',
                            label: 'Detail',
                            icon: <Eye className="size-4" />,
                            href: `/pestisida/${row.id}`,
                        },
                        {
                            key: 'edit',
                            label: 'Ubah',
                            icon: <Pencil className="size-4" />,
                            href: `/pestisida/${row.id}/edit`,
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

    const activeOpt = optTargets.find(
        (target) => String(target.id) === String(state.opt_target_id),
    );
    const activeCommodity = commodities.find(
        (commodity) => String(commodity.id) === String(state.commodity_id),
    );

    return (
        <>
            <Head title="Master Barang Stok" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Master Data"
                    title="Barang dan Bahan Stok"
                    description="Kelola pestisida, agens pengendali hayati, serta bahan stok Brigade dalam satu katalog yang terhubung ke batch dan kartu stok."
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <a href="/pestisida/export">
                                    <Download className="size-4" /> Excel
                                </a>
                            </Button>
                            <Button asChild variant="outline" size="sm">
                                <a
                                    href="/pestisida/cetak"
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer className="size-4" />{t('common.print')}</a>
                            </Button>
                            <Button asChild size="sm">
                                <Link href="/pestisida/tambah">
                                    <Plus className="size-4" /> Tambah Barang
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
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-2 xl:grid-cols-4"
                    >
                        <Field label="Pencarian" className="xl:col-span-2">
                            <SearchFilter
                                value={state.search ?? ''}
                                onChange={(search) =>
                                    setState({ ...state, search })
                                }
                                placeholder="Nama, kode, bahan aktif, komoditas, OPT..."
                                aria-label="Cari barang"
                            />
                        </Field>
                        <Field label="Jenis Barang">
                            <NativeSelect
                                value={state.inventory_type}
                                onChange={(event) =>
                                    setState({
                                        ...state,
                                        inventory_type: event.target.value,
                                    })
                                }
                            >
                                <option value="">Semua jenis barang</option>
                                {Object.entries(inventoryTypes).map(
                                    ([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </NativeSelect>
                        </Field>
                        <Field label="Golongan">
                            <NativeSelect
                                value={state.category_id}
                                onChange={(event) =>
                                    setState({
                                        ...state,
                                        category_id: event.target.value,
                                    })
                                }
                            >
                                <option value="">{t('common.allGroups')}</option>
                                {categories.map((category) => (
                                    <option
                                        key={category.id}
                                        value={category.id}
                                    >
                                        {category.name}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field label="Komoditas Sasaran">
                            <NativeSelect
                                value={state.commodity_id}
                                onChange={(event) =>
                                    setState({
                                        ...state,
                                        commodity_id: event.target.value,
                                    })
                                }
                            >
                                <option value="">{t('common.allCommodities')}</option>
                                {commodities.map((commodity) => (
                                    <option
                                        key={commodity.id}
                                        value={commodity.id}
                                    >
                                        {commodity.name}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field label="OPT Sasaran" className="xl:col-span-2">
                            <NativeSelect
                                value={state.opt_target_id}
                                onChange={(event) =>
                                    setState({
                                        ...state,
                                        opt_target_id: event.target.value,
                                    })
                                }
                            >
                                <option value="">Semua OPT sasaran</option>
                                {optTargets.map((target) => (
                                    <option key={target.id} value={target.id}>
                                        {target.name} ({target.type})
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field label="Jenis">
                            <NativeSelect
                                value={state.type}
                                onChange={(event) =>
                                    setState({
                                        ...state,
                                        type: event.target.value,
                                    })
                                }
                            >
                                <option value="">{t('common.allTypes')}</option>
                                {types.map((type) => (
                                    <option key={type} value={type}>
                                        {type}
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
                        <Field label="Status Pendaftaran">
                            <NativeSelect
                                value={state.registration_status}
                                onChange={(event) =>
                                    setState({
                                        ...state,
                                        registration_status: event.target.value,
                                    })
                                }
                            >
                                <option value="">Semua status pendaftaran</option>
                                {registrationStatuses.map((status) => (
                                    <option key={status} value={status}>
                                        {status
                                            .replaceAll('_', ' ')
                                            .replace(
                                                /\b\w/g,
                                                (letter) => letter.toUpperCase(),
                                            )}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <div className="flex items-end gap-2 md:col-span-2 xl:col-span-1">
                            <Button type="submit" size="sm" className="flex-1">{t('common.filter')}</Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={reset}
                            >{t('common.reset')}</Button>
                        </div>
                    </form>

                    {activeOpt || activeCommodity ? (
                        <div className="border-b border-border bg-emerald-50/60 px-4 py-2.5 text-xs text-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300">
                            Menampilkan pestisida yang terdaftar untuk{' '}
                            {activeOpt && <strong>OPT {activeOpt.name}</strong>}
                            {activeOpt && activeCommodity && ' pada komoditas '}
                            {activeCommodity && (
                                <strong>{activeCommodity.name}</strong>
                            )}
                            .
                        </div>
                    ) : null}

                    {pesticides.data.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                icon={Leaf}
                                title="Pestisida tidak ditemukan"
                                description="Ubah filter pencarian atau tambahkan produk pestisida baru."
                                action={
                                    <Button asChild size="sm">
                                        <Link href="/pestisida/tambah">
                                            Tambah Pestisida
                                        </Link>
                                    </Button>
                                }
                            />
                        </div>
                    ) : (
                        <>
                            <DataTable
                                columns={columns}
                                rows={pesticides.data}
                                rowKey={(row) => row.id}
                            />
                            <Pagination paginator={pesticides} />
                        </>
                    )}
                </SectionCard>

                <p className="text-[11px] text-muted-foreground">
                    Gunakan filter OPT Sasaran untuk menemukan produk yang boleh
                    diberikan pada OPT tertentu. Setiap produk memiliki
                    komposisi bahan aktif dan sasaran komoditas yang dapat
                    berbeda. Penghapusan hanya tersedia untuk produk tanpa
                    riwayat transaksi.
                </p>
            </div>
            {dialog}
        </>
    );
}

import { Head, Link, router, usePage } from '@inertiajs/react';
import { Archive, CalendarClock, Plus, Search, Wrench } from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';
import {
    MasterDataReferenceBar,
    type MasterDataLink,
} from '@/components/master-data';
import { DataTable, type Column } from '@/components/sim/data-table';
import { Field, inputClass, NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { FileUpload } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Asset = {
    id: number;
    inventory_code: string;
    name: string;
    asset_type: string;
    specifications: string | null;
    quantity: number;
    damaged_quantity: number;
    available_quantity: number;
    condition: string;
    condition_label: string;
    location: string;
    region: string;
    acquired_year: number | null;
    maintenance_interval_months: number | null;
    tracks_units: boolean;
    usage_status: string;
    usage_status_label: string;
};

type Region = {
    id: number;
    parent_id: number | null;
    level: 'kabupaten' | 'kecamatan' | 'desa';
    name: string;
};

type Props = {
    assets: Paginator<Asset>;
    assetTypes: string[];
    regions: Region[];
    conditions: Record<string, string>;
    filters: {
        search: string;
        asset_type: string;
        condition: string;
        location: string;
        region_id: string;
    };
    stats: {
        assets: number;
        quantity: number;
        damaged: number;
        open_loans: number;
    };
    canManage: boolean;
    masterLinks?: MasterDataLink[];
    canManageMaster?: boolean;
};

const initialForm = {
    inventory_code: '',
    name: '',
    asset_type: '',
    specifications: '',
    quantity: '1',
    condition: 'baik',
    kabupaten_id: '',
    kecamatan_id: '',
    desa_id: '',
    location: '',
    acquired_year: '',
    maintenance_interval_months: '',
    tracks_units: '0',
    usage_status: 'tersedia',
    notes: '',
};

export default function BrigadeAssetsIndex({
    assets,
    assetTypes,
    regions,
    conditions,
    filters,
    stats,
    canManage,
    masterLinks = [],
    canManageMaster = false,
}: Props) {
    const { t } = useI18n();
    const errors = usePage().props.errors as Record<string, string | undefined>;
    const [filter, setFilter] = useState(filters);
    const [form, setForm] = useState(initialForm);
    const [attachments, setAttachments] = useState<File[]>([]);
    const kabupatenOptions = useMemo(
        () => regions.filter((region) => region.level === 'kabupaten'),
        [regions],
    );
    const kecamatanOptions = useMemo(
        () =>
            regions.filter(
                (region) =>
                    region.level === 'kecamatan' &&
                    String(region.parent_id) === form.kabupaten_id,
            ),
        [form.kabupaten_id, regions],
    );
    const desaOptions = useMemo(
        () =>
            regions.filter(
                (region) =>
                    region.level === 'desa' &&
                    String(region.parent_id) === form.kecamatan_id,
            ),
        [form.kecamatan_id, regions],
    );
    const filteredRegions = useMemo(
        () =>
            regions.filter((region) => {
                if (!filter.region_id) return true;
                const selected = regions.find(
                    (item) => String(item.id) === filter.region_id,
                );
                if (!selected) return true;
                if (region.id === selected.id) return true;
                if (selected.level === 'kabupaten') {
                    if (region.level === 'kecamatan') {
                        return region.parent_id === selected.id;
                    }
                    return (
                        region.level === 'desa' &&
                        regions.some(
                            (parent) =>
                                parent.id === region.parent_id &&
                                parent.parent_id === selected.id,
                        )
                    );
                }
                return (
                    region.level === 'desa' && region.parent_id === selected.id
                );
            }),
        [filter.region_id, regions],
    );

    const applyFilters = () =>
        router.get('/brigade/inventaris-aset', filter, {
            preserveState: true,
            replace: true,
        });

    const createAsset = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.post(
            '/brigade/inventaris-aset',
            { ...form, attachments },
            { forceFormData: true, preserveScroll: true },
        );
    };

    const columns: Column<Asset>[] = [
        {
            key: 'name',
            label: 'Aset',
            render: (asset) => (
                <div>
                    <Link
                        href={`/brigade/inventaris-aset/${asset.id}`}
                        className="font-semibold text-foreground hover:text-emerald-700"
                    >
                        {asset.name}
                    </Link>
                    <p className="font-mono text-[11px] text-muted-foreground">
                        {asset.inventory_code} · {asset.asset_type}
                    </p>
                </div>
            ),
        },
        {
            key: 'quantity',
            label: 'Ketersediaan',
            render: (asset) => (
                <div className="text-xs">
                    <p className="font-semibold">
                        {asset.available_quantity} / {asset.quantity} tersedia
                    </p>
                    {asset.damaged_quantity > 0 && (
                        <p className="text-rose-600">
                            Rusak: {asset.damaged_quantity}
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'condition',
            label: 'Kondisi',
            render: (asset) => (
                <StatusBadge
                    value={asset.condition}
                    label={asset.condition_label}
                />
            ),
        },
        {
            key: 'location',
            label: 'Lokasi',
            render: (asset) => (
                <div className="text-xs">
                    <p>{asset.region || 'Wilayah belum ditetapkan'}</p>
                    <span className="block text-muted-foreground">
                        {asset.location}
                    </span>
                    <p className="text-muted-foreground">
                        {asset.acquired_year ?? 'Tahun perolehan tidak dicatat'}
                    </p>
                </div>
            ),
        },
        {
            key: 'usage_status',
            label: 'Status',
            render: (asset) => (
                <StatusBadge
                    value={asset.usage_status}
                    label={asset.usage_status_label}
                />
            ),
        },
    ];

    return (
        <>
            <Head title="Inventaris Sarana & Prasarana Brigade" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Brigade Perlindungan Tanaman"
                    title="Inventaris Sarana & Prasarana"
                    description="Pantau aset, ketersediaan, kondisi, dan riwayat penggunaannya."
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard
                        label="Aset Terdaftar"
                        value={String(stats.assets)}
                        icon={Archive}
                    />
                    <StatCard
                        label="Jumlah Unit"
                        value={String(stats.quantity)}
                        icon={CalendarClock}
                    />
                    <StatCard
                        label="Unit Rusak"
                        value={String(stats.damaged)}
                        icon={Wrench}
                    />
                    <StatCard
                        label="Peminjaman Aktif"
                        value={String(stats.open_loans)}
                        icon={Search}
                    />
                </div>

                {canManage && (
                    <SectionCard
                        title="Catat Aset"
                        subtitle="Daftarkan aset Brigade dan dokumentasi pendukung."
                    >
                        <form
                            onSubmit={createAsset}
                            className="grid gap-4 md:grid-cols-2 xl:grid-cols-3"
                        >
                            <Field label="Kode inventaris" required>
                                <input
                                    className={inputClass}
                                    value={form.inventory_code}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            inventory_code: event.target.value,
                                        })
                                    }
                                    maxLength={80}
                                    required
                                />
                                {errors.inventory_code && (
                                    <p className="text-xs text-rose-600">
                                        {errors.inventory_code}
                                    </p>
                                )}
                            </Field>
                            <Field label="Nama aset" required>
                                <input
                                    className={inputClass}
                                    value={form.name}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            name: event.target.value,
                                        })
                                    }
                                    maxLength={180}
                                    required
                                />
                                {errors.name && (
                                    <p className="text-xs text-rose-600">
                                        {errors.name}
                                    </p>
                                )}
                            </Field>
                            <Field label="Jenis alat" required>
                                <input
                                    className={inputClass}
                                    value={form.asset_type}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            asset_type: event.target.value,
                                        })
                                    }
                                    maxLength={100}
                                    required
                                />
                                {errors.asset_type && (
                                    <p className="text-xs text-rose-600">
                                        {errors.asset_type}
                                    </p>
                                )}
                            </Field>
                            <Field label="Spesifikasi">
                                <textarea
                                    className={inputClass}
                                    value={form.specifications}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            specifications: event.target.value,
                                        })
                                    }
                                    maxLength={5000}
                                />
                            </Field>
                            <Field label="Jumlah unit" required>
                                <input
                                    className={inputClass}
                                    type="number"
                                    min="1"
                                    max="1000000"
                                    value={form.quantity}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            quantity: event.target.value,
                                        })
                                    }
                                    required
                                />
                                {errors.quantity && (
                                    <p className="text-xs text-rose-600">
                                        {errors.quantity}
                                    </p>
                                )}
                            </Field>
                            <Field label="Kondisi" required>
                                <NativeSelect
                                    value={form.condition}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            condition: event.target.value,
                                        })
                                    }
                                >
                                    {Object.entries(conditions).map(
                                        ([key, label]) => (
                                            <option key={key} value={key}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Kabupaten / Kota"
                                required
                                error={errors.kabupaten_id}
                            >
                                <NativeSelect
                                    value={form.kabupaten_id}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            kabupaten_id: event.target.value,
                                            kecamatan_id: '',
                                            desa_id: '',
                                        })
                                    }
                                    required
                                >
                                    <option value="">
                                        Pilih kabupaten / kota
                                    </option>
                                    {kabupatenOptions.map((region) => (
                                        <option
                                            key={region.id}
                                            value={region.id}
                                        >
                                            {region.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Kecamatan"
                                required
                                error={errors.kecamatan_id}
                            >
                                <NativeSelect
                                    value={form.kecamatan_id}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            kecamatan_id: event.target.value,
                                            desa_id: '',
                                        })
                                    }
                                    disabled={!form.kabupaten_id}
                                    required
                                >
                                    <option value="">{t('common.selectDistrict')}</option>
                                    {kecamatanOptions.map((region) => (
                                        <option
                                            key={region.id}
                                            value={region.id}
                                        >
                                            {region.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Desa / Kelurahan"
                                error={errors.desa_id}
                            >
                                <NativeSelect
                                    value={form.desa_id}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            desa_id: event.target.value,
                                        })
                                    }
                                    disabled={!form.kecamatan_id}
                                >
                                    <option value="">
                                        Pilih desa (opsional)
                                    </option>
                                    {desaOptions.map((region) => (
                                        <option
                                            key={region.id}
                                            value={region.id}
                                        >
                                            {region.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field label="Detail lokasi penyimpanan" required>
                                <input
                                    className={inputClass}
                                    value={form.location}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            location: event.target.value,
                                        })
                                    }
                                    maxLength={180}
                                    required
                                />
                                {errors.location && (
                                    <p className="text-xs text-rose-600">
                                        {errors.location}
                                    </p>
                                )}
                            </Field>
                            <Field label="Tahun perolehan">
                                <input
                                    className={inputClass}
                                    type="number"
                                    min="1900"
                                    max={new Date().getFullYear()}
                                    value={form.acquired_year}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            acquired_year: event.target.value,
                                        })
                                    }
                                />
                            </Field>
                            <Field label="Interval pemeliharaan (bulan)">
                                <input
                                    className={inputClass}
                                    type="number"
                                    min="1"
                                    max="120"
                                    value={form.maintenance_interval_months}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            maintenance_interval_months:
                                                event.target.value,
                                        })
                                    }
                                    placeholder="Opsional"
                                />
                                {errors.maintenance_interval_months && (
                                    <p className="text-xs text-rose-600">
                                        {errors.maintenance_interval_months}
                                    </p>
                                )}
                            </Field>
                            <Field label="Identifikasi per unit">
                                <NativeSelect
                                    value={form.tracks_units}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            tracks_units: event.target.value,
                                        })
                                    }
                                >
                                    <option value="0">Tidak, kelola jumlah saja</option>
                                    <option value="1">Ya, buat kode QR per unit</option>
                                </NativeSelect>
                                {form.tracks_units === '1' && (
                                    <p className="text-xs text-muted-foreground">
                                        Kode unit dan QR dibuat otomatis sejumlah unit aset.
                                    </p>
                                )}
                                {errors.tracks_units && (
                                    <p className="text-xs text-rose-600">
                                        {errors.tracks_units}
                                    </p>
                                )}
                            </Field>
                            <Field label="Status penggunaan">
                                <NativeSelect
                                    value={form.usage_status}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            usage_status: event.target.value,
                                        })
                                    }
                                >
                                    <option value="tersedia">{t('common.available')}</option>
                                    <option value="pemeliharaan">
                                        Dalam Pemeliharaan
                                    </option>
                                    <option value="nonaktif">{t('common.inactive')}</option>
                                </NativeSelect>
                            </Field>
                            <Field label="Dokumentasi (foto/PDF)">
                                <FileUpload
                                    label="Pilih foto/PDF"
                                    hint="JPG, PNG, WEBP, atau PDF"
                                    accept=".jpg,.jpeg,.png,.webp,.pdf"
                                    multiple
                                    onChange={(event) =>
                                        setAttachments(
                                            Array.from(
                                                event.target.files ?? [],
                                            ),
                                        )
                                    }
                                />
                                {errors.attachments && (
                                    <p className="text-xs text-rose-600">
                                        {errors.attachments}
                                    </p>
                                )}
                            </Field>
                            <Field
                                label="Catatan"
                                className="md:col-span-2 xl:col-span-3"
                            >
                                <textarea
                                    className={inputClass}
                                    value={form.notes}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            notes: event.target.value,
                                        })
                                    }
                                    maxLength={5000}
                                />
                            </Field>
                            <div className="md:col-span-2 xl:col-span-3">
                                <Button type="submit" className="gap-2">
                                    <Plus className="size-4" /> Simpan Aset
                                </Button>
                            </div>
                        </form>
                    </SectionCard>
                )}

                <SectionCard
                    title="Daftar Aset"
                    subtitle="Cari dan saring inventaris berdasarkan jenis, kondisi, atau wilayah."
                >
                    <div className="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
                        <Field label="Pencarian">
                            <input
                                className={inputClass}
                                value={filter.search}
                                onChange={(event) =>
                                    setFilter({
                                        ...filter,
                                        search: event.target.value,
                                    })
                                }
                                placeholder="Nama, kode, spesifikasi"
                            />
                        </Field>
                        <Field label="Jenis">
                            <NativeSelect
                                value={filter.asset_type}
                                onChange={(event) =>
                                    setFilter({
                                        ...filter,
                                        asset_type: event.target.value,
                                    })
                                }
                            >
                                <option value="">{t('common.allTypes')}</option>
                                {assetTypes.map((type) => (
                                    <option key={type}>{type}</option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field label="Kondisi">
                            <NativeSelect
                                value={filter.condition}
                                onChange={(event) =>
                                    setFilter({
                                        ...filter,
                                        condition: event.target.value,
                                    })
                                }
                            >
                                <option value="">{t('common.allConditions')}</option>
                                {Object.entries(conditions).map(
                                    ([key, label]) => (
                                        <option key={key} value={key}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </NativeSelect>
                        </Field>
                        <Field label={t('common.location')}>
                            <input
                                className={inputClass}
                                value={filter.location}
                                onChange={(event) =>
                                    setFilter({
                                        ...filter,
                                        location: event.target.value,
                                    })
                                }
                                placeholder="Cari lokasi"
                            />
                        </Field>
                        <Field label="Wilayah">
                            <NativeSelect
                                value={filter.region_id}
                                onChange={(event) =>
                                    setFilter({
                                        ...filter,
                                        region_id: event.target.value,
                                    })
                                }
                            >
                                <option value="">{t('common.allRegions')}</option>
                                {filteredRegions.map((region) => (
                                    <option key={region.id} value={region.id}>
                                        {region.name} · {region.level}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <div className="flex items-end gap-2">
                            <Button
                                type="button"
                                onClick={applyFilters}
                                className="gap-2"
                            >
                                <Search className="size-4" />{t('common.filter')}</Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    const cleared = {
                                        search: '',
                                        asset_type: '',
                                        condition: '',
                                        location: '',
                                        region_id: '',
                                    };
                                    setFilter(cleared);
                                    router.get(
                                        '/brigade/inventaris-aset',
                                        cleared,
                                        {
                                            preserveState: true,
                                            replace: true,
                                        },
                                    );
                                }}
                            >{t('common.reset')}</Button>
                        </div>
                    </div>
                    <DataTable
                        columns={columns}
                        rows={assets.data}
                        rowKey={(asset) => asset.id}
                        empty="Belum ada aset yang sesuai dengan filter."
                    />
                    <Pagination paginator={assets} />
                </SectionCard>
            </div>
        </>
    );
}

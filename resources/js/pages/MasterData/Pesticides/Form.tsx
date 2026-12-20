import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    FlaskConical,
    ImagePlus,
    Leaf,
    Plus,
    Save,
    ShieldCheck,
    Trash2,
    Wheat,
} from 'lucide-react';
import { useRef } from 'react';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
    SummaryRow,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import type { Category, Commodity, OptTarget, Pesticide } from '@/types';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    pesticide: Pesticide | null;
    categories: Pick<Category, 'id' | 'name'>[];
    commodities: Pick<Commodity, 'id' | 'name' | 'group_name'>[];
    optTargets: Pick<OptTarget, 'id' | 'name' | 'type'>[];
    measurementUnits: {
        id: number;
        code: string;
        name: string;
        symbol?: string | null;
    }[];
    inventoryTypes: Record<string, string>;
    registrationStatuses: string[];
};

type IngredientRow = {
    name: string;
    concentration: string;
};

type OptRelationRow = {
    commodity_id: string;
    opt_target_id: string;
    dose: string;
    dose_unit: string;
    application_method: string;
    usage_notes: string;
    reference_source: string;
    verification_status: string;
};

const doseUnits = ['g/l', 'ml/l', 'g/ha', 'ml/ha', 'kg/ha', 'l/ha', '%'];

function initialRelations(
    pesticide: Pesticide | null,
    optTargets: Pick<OptTarget, 'id' | 'name' | 'type'>[],
): OptRelationRow[] {
    if (pesticide?.opt_relations?.length) {
        return pesticide.opt_relations.map((relation) => ({
            commodity_id: String(relation.commodity_id),
            opt_target_id: String(relation.opt_target_id),
            dose: relation.dose ?? '',
            dose_unit: relation.dose_unit ?? '',
            application_method: relation.application_method ?? '',
            usage_notes: relation.usage_notes ?? '',
            reference_source: relation.reference_source ?? '',
            verification_status:
                relation.verification_status ?? 'belum_diverifikasi',
        }));
    }

    if (!pesticide) {
        return [];
    }

    const rows: OptRelationRow[] = [];

    for (const commodity of pesticide.commodities ?? []) {
        for (const target of pesticide.opt_targets ?? []) {
            const option = optTargets.find((item) => item.id === target.id);
            const linked = (
                option as unknown as { commodity_ids?: number[] }
            )?.commodity_ids?.includes(commodity.id);

            if (linked) {
                rows.push({
                    commodity_id: String(commodity.id),
                    opt_target_id: String(target.id),
                    dose: '',
                    dose_unit: '',
                    application_method: '',
                    usage_notes: '',
                    reference_source: '',
                    verification_status: 'belum_diverifikasi',
                });
            }
        }
    }

    return rows;
}

export default function PesticideForm({
    pesticide,
    categories,
    commodities,
    optTargets,
    measurementUnits,
    inventoryTypes,
    registrationStatuses,
}: Props) {
    const { t } = useI18n();
    const fileInput = useRef<HTMLInputElement>(null);
    const editing = Boolean(pesticide);

    // An existing product may use a unit that is no longer active. Keep that
    // value selectable while editing without offering it on new products.
    const matchedUnit = measurementUnits.find(
        (unit) =>
            unit.id === pesticide?.measurement_unit_id ||
            unit.code === pesticide?.unit ||
            unit.name === pesticide?.unit ||
            unit.symbol === pesticide?.unit,
    );
    const unitOptions =
        pesticide && pesticide.unit && !matchedUnit
            ? [
                  {
                      id: pesticide.measurement_unit_id ?? 0,
                      code: pesticide.unit,
                      name: pesticide.unit,
                      symbol: null,
                  },
                  ...measurementUnits,
              ]
            : measurementUnits;

    const initialIngredients: IngredientRow[] = pesticide?.active_ingredients
        ?.length
        ? pesticide.active_ingredients.map((ingredient) => ({
              name: ingredient.name,
              concentration: ingredient.concentration ?? '',
          }))
        : [
              {
                  name: pesticide?.active_ingredient ?? '',
                  concentration: pesticide?.concentration ?? '',
              },
          ];

    const { data, setData, post, processing, errors, progress, transform } =
        useForm({
            code: pesticide?.code ?? '',
            trade_name: pesticide?.trade_name ?? '',
            inventory_type: pesticide?.inventory_type ?? 'pestisida',
            active_ingredients: initialIngredients,
            category_id: String(pesticide?.category_id ?? ''),
            type: pesticide?.type ?? '',
            formulation: pesticide?.formulation ?? '',
            manufacturer: pesticide?.manufacturer ?? '',
            registration_number: pesticide?.registration_number ?? '',
            registration_holder: pesticide?.registration_holder ?? '',
            origin_country: pesticide?.origin_country ?? '',
            registration_date: pesticide?.registration_date?.slice(0, 10) ?? '',
            registration_expiry_date:
                pesticide?.registration_expiry_date?.slice(0, 10) ?? '',
            registration_status:
                pesticide?.registration_status ?? 'belum_diverifikasi',
            reference_source: pesticide?.reference_source ?? '',
            unit: matchedUnit?.code ?? pesticide?.unit ?? 'L',
            measurement_unit_id:
                matchedUnit?.id ?? pesticide?.measurement_unit_id ?? null,
            min_stock: String(pesticide?.min_stock ?? 0),
            description: pesticide?.description ?? '',
            is_active: pesticide?.is_active ?? true,
            photo: null as File | null,
            commodity_ids:
                pesticide?.commodities?.map((commodity) => commodity.id) ??
                ([] as number[]),
            opt_target_ids:
                pesticide?.opt_targets?.map((target) => target.id) ??
                ([] as number[]),
            opt_relations: initialRelations(pesticide, optTargets),
        });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        transform((form) => ({
            ...form,
            active_ingredients:
                form.inventory_type === 'pestisida'
                    ? form.active_ingredients
                    : [],
            commodity_ids: Array.from(
                new Set(
                    (form.inventory_type === 'pestisida'
                        ? form.opt_relations
                        : [])
                        .map((row) => Number(row.commodity_id))
                        .filter((id) => id > 0),
                ),
            ),
            opt_target_ids: Array.from(
                new Set(
                    (form.inventory_type === 'pestisida'
                        ? form.opt_relations
                        : [])
                        .map((row) => Number(row.opt_target_id))
                        .filter((id) => id > 0),
                ),
            ),
        }));

        if (editing && pesticide) {
            post(`/pestisida/${pesticide.id}?_method=put`, {
                forceFormData: true,
            });
        } else {
            post('/pestisida', { forceFormData: true });
        }
    };

    const updateIngredient = (
        index: number,
        key: keyof IngredientRow,
        value: string,
    ) => {
        setData(
            'active_ingredients',
            data.active_ingredients.map((ingredient, position) =>
                position === index
                    ? { ...ingredient, [key]: value }
                    : ingredient,
            ),
        );
    };

    const addIngredient = () => {
        setData('active_ingredients', [
            ...data.active_ingredients,
            { name: '', concentration: '' },
        ]);
    };

    const removeIngredient = (index: number) => {
        if (data.active_ingredients.length === 1) {
            return;
        }

        setData(
            'active_ingredients',
            data.active_ingredients.filter((_, position) => position !== index),
        );
    };

    const updateRelation = (
        index: number,
        key: keyof OptRelationRow,
        value: string,
    ) => {
        setData(
            'opt_relations',
            data.opt_relations.map((row, position) =>
                position === index ? { ...row, [key]: value } : row,
            ),
        );
    };

    const changeRelationCommodity = (index: number, value: string) => {
        const validTargets = optTargets
            .filter((target) =>
                (
                    target as unknown as { commodity_ids?: number[] }
                ).commodity_ids?.includes(Number(value)),
            )
            .map((target) => String(target.id));

        setData(
            'opt_relations',
            data.opt_relations.map((row, position) => {
                if (position !== index) {
                    return row;
                }

                const keepTarget =
                    row.opt_target_id !== '' &&
                    validTargets.includes(row.opt_target_id);

                return {
                    ...row,
                    commodity_id: value,
                    opt_target_id: keepTarget ? row.opt_target_id : '',
                };
            }),
        );
    };

    const addRelation = () => {
        setData('opt_relations', [
            ...data.opt_relations,
            {
                commodity_id: '',
                opt_target_id: '',
                dose: '',
                dose_unit: '',
                application_method: '',
                usage_notes: '',
                reference_source: '',
                verification_status: 'belum_diverifikasi',
            },
        ]);
    };

    const removeRelation = (index: number) => {
        setData(
            'opt_relations',
            data.opt_relations.filter((_, position) => position !== index),
        );
    };

    const targetOptionsFor = (commodityId: string) =>
        optTargets.filter((target) =>
            (
                target as unknown as { commodity_ids?: number[] }
            ).commodity_ids?.includes(Number(commodityId)),
        );

    return (
        <>
            <Head title={editing ? 'Ubah Pestisida' : 'Tambah Pestisida'} />

            <form onSubmit={submit} className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Master Data"
                    title={editing ? 'Ubah Data Pestisida' : 'Tambah Pestisida'}
                    description="Lengkapi identitas produk, komposisi bahan aktif, sasaran komoditas & OPT, serta ambang stok."
                    backHref="/pestisida"
                    backLabel="Kembali ke daftar pestisida"
                    actions={
                        <>
                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                type="button"
                            >
                                <Link href="/pestisida">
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
                                    : 'Simpan Barang'}
                            </Button>
                        </>
                    }
                />

                <div className="grid gap-4 xl:grid-cols-3">
                    <div className="space-y-4 xl:col-span-2">
                        <SectionCard title="Identitas Produk">
                            <div className="grid gap-4 md:grid-cols-2">
                                <Field
                                    label="Jenis Barang"
                                    required
                                    error={errors.inventory_type}
                                >
                                    <NativeSelect
                                        value={data.inventory_type}
                                        onChange={(event) =>
                                            setData(
                                                'inventory_type',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {Object.entries(inventoryTypes).map(
                                            ([value, label]) => (
                                                <option key={value} value={value}>
                                                    {label}
                                                </option>
                                            ),
                                        )}
                                    </NativeSelect>
                                </Field>
                                <Field
                                    label="Kode Produk"
                                    required
                                    error={errors.code}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.code}
                                        onChange={(event) =>
                                            setData('code', event.target.value)
                                        }
                                        placeholder="PST-001"
                                    />
                                </Field>
                                <Field
                                    label="Nama Dagang"
                                    required
                                    error={errors.trade_name}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.trade_name}
                                        onChange={(event) =>
                                            setData(
                                                'trade_name',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Decis 25 EC"
                                    />
                                </Field>
                                <Field
                                    label="Golongan"
                                    required
                                    error={errors.category_id}
                                >
                                    <NativeSelect
                                        value={data.category_id}
                                        onChange={(event) =>
                                            setData(
                                                'category_id',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">Pilih golongan</option>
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
                                <Field label="Jenis" error={errors.type}>
                                    <input
                                        className={inputClass}
                                        value={data.type}
                                        onChange={(event) =>
                                            setData('type', event.target.value)
                                        }
                                        placeholder="Insektisida Sistemik"
                                    />
                                </Field>
                                <Field
                                    label="Formulasi"
                                    error={errors.formulation}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.formulation}
                                        onChange={(event) =>
                                            setData(
                                                'formulation',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="EC / WP / SC / GR"
                                    />
                                </Field>
                                <Field
                                    label="Produsen"
                                    error={errors.manufacturer}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.manufacturer}
                                        onChange={(event) =>
                                            setData(
                                                'manufacturer',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Nomor Pendaftaran"
                                    error={errors.registration_number}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.registration_number}
                                        onChange={(event) =>
                                            setData(
                                                'registration_number',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="RI.1234/2019"
                                    />
                                </Field>
                                <Field
                                    label="Pemegang Pendaftaran"
                                    error={errors.registration_holder}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.registration_holder}
                                        onChange={(event) =>
                                            setData(
                                                'registration_holder',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="PT Produsen Pestisida"
                                    />
                                </Field>
                                <Field
                                    label="Negara Asal"
                                    error={errors.origin_country}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.origin_country}
                                        onChange={(event) =>
                                            setData(
                                                'origin_country',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Indonesia"
                                    />
                                </Field>
                                <Field
                                    label="Tanggal Pendaftaran"
                                    error={errors.registration_date}
                                >
                                    <DatePicker
                                        
                                        className={inputClass}
                                        value={data.registration_date}
                                        onChange={(event) =>
                                            setData(
                                                'registration_date',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Masa Berlaku Pendaftaran"
                                    error={errors.registration_expiry_date}
                                >
                                    <DatePicker
                                        
                                        className={inputClass}
                                        value={data.registration_expiry_date}
                                        onChange={(event) =>
                                            setData(
                                                'registration_expiry_date',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Status Pendaftaran"
                                    error={errors.registration_status}
                                    hint="Hanya produk berstatus aktif dan belum kedaluwarsa yang masuk rekomendasi."
                                >
                                    <NativeSelect
                                        value={data.registration_status}
                                        onChange={(event) =>
                                            setData(
                                                'registration_status',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {registrationStatuses.map((status) => (
                                            <option key={status} value={status}>
                                                {status
                                                    .replaceAll('_', ' ')
                                                    .replace(
                                                        /\b\w/g,
                                                        (letter) =>
                                                            letter.toUpperCase(),
                                                    )}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </Field>
                                <Field
                                    label="Sumber Referensi / Label"
                                    error={errors.reference_source}
                                    className="md:col-span-2"
                                >
                                    <input
                                        className={inputClass}
                                        value={data.reference_source}
                                        onChange={(event) =>
                                            setData(
                                                'reference_source',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Label produk, buku pestisida, atau keputusan menteri"
                                    />
                                </Field>
                                <Field label="Status Produk">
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
                                        Produk aktif dan dapat dimohonkan
                                    </label>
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
                                        placeholder="Keterangan singkat penggunaan produk"
                                    />
                                </Field>
                            </div>
                        </SectionCard>

                        {data.inventory_type === 'pestisida' && (
                            <>
                                <SectionCard
                            title="Komposisi Bahan Aktif"
                            subtitle="Satu produk dapat memiliki lebih dari satu bahan aktif, termasuk beberapa mikroorganisme pada pestisida alami."
                            icon={<FlaskConical className="size-4" />}
                        >
                            <div className="space-y-3">
                                {data.active_ingredients.map(
                                    (ingredient, index) => (
                                        <div
                                            key={index}
                                            className="grid gap-3 rounded-lg border border-border bg-muted/20 p-3 md:grid-cols-[minmax(0,1fr)_200px_auto]"
                                        >
                                            <Field
                                                label={
                                                    index === 0
                                                        ? 'Nama Bahan Aktif'
                                                        : `Bahan Aktif ${index + 1}`
                                                }
                                                required={index === 0}
                                                error={
                                                    errors[
                                                        `active_ingredients.${index}.name`
                                                    ]
                                                }
                                            >
                                                <input
                                                    className={inputClass}
                                                    value={ingredient.name}
                                                    onChange={(event) =>
                                                        updateIngredient(
                                                            index,
                                                            'name',
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder={
                                                        index === 0
                                                            ? 'Deltamethrin'
                                                            : 'Trichoderma harzianum'
                                                    }
                                                />
                                            </Field>
                                            <Field
                                                label="Konsentrasi / Potensi"
                                                error={
                                                    errors[
                                                        `active_ingredients.${index}.concentration`
                                                    ]
                                                }
                                            >
                                                <input
                                                    className={inputClass}
                                                    value={
                                                        ingredient.concentration
                                                    }
                                                    onChange={(event) =>
                                                        updateIngredient(
                                                            index,
                                                            'concentration',
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder="25 g/l atau 1 x 10^8 CFU/g"
                                                />
                                            </Field>
                                            <div className="flex items-end">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="icon"
                                                    className="size-9 text-rose-600"
                                                    title="Hapus bahan aktif"
                                                    disabled={
                                                        data.active_ingredients
                                                            .length === 1
                                                    }
                                                    onClick={() =>
                                                        removeIngredient(index)
                                                    }
                                                >
                                                    <Trash2 className="size-4" />
                                                </Button>
                                            </div>
                                        </div>
                                    ),
                                )}

                                {errors.active_ingredients && (
                                    <p className="text-[11px] font-medium text-rose-600">
                                        {errors.active_ingredients}
                                    </p>
                                )}

                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={addIngredient}
                                >
                                    <Plus className="size-4" /> Tambah Bahan
                                    Aktif
                                </Button>
                            </div>
                                </SectionCard>

                                <SectionCard
                            title="Sasaran Komoditas & OPT"
                            subtitle="Satu baris mewakili satu relasi produk dengan komoditas dan OPT. Pilih komoditas terlebih dahulu, lalu pilih OPT yang terdaftar pada komoditas tersebut."
                            icon={<Wheat className="size-4" />}
                        >
                            <div className="space-y-3">
                                {commodities.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">
                                        Belum ada data komoditas. Tambahkan
                                        melalui menu Komoditas.
                                    </p>
                                ) : (
                                    <div className="flex items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50/70 p-3 text-[11px] text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-200">
                                        <ShieldCheck className="mt-0.5 size-4 shrink-0" />
                                        <span>
                                            Relasi hanya dapat disimpan jika OPT
                                            terdaftar sebagai sasaran komoditas
                                            pada menu Daftar OPT. Status
                                            terverifikasi diperlukan agar produk
                                            tampil pada Referensi Pengendalian
                                            OPT.
                                        </span>
                                    </div>
                                )}

                                {data.opt_relations.map((relation, index) => {
                                    const targets = targetOptionsFor(
                                        relation.commodity_id,
                                    );

                                    return (
                                        <div
                                            key={index}
                                            className="space-y-3 rounded-lg border border-border bg-muted/20 p-3"
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <p className="text-xs font-semibold">
                                                    OPT {index + 1}
                                                </p>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    className="size-8 text-rose-600"
                                                    title="Hapus relasi"
                                                    onClick={() =>
                                                        removeRelation(index)
                                                    }
                                                >
                                                    <Trash2 className="size-4" />
                                                </Button>
                                            </div>

                                            <div className="grid gap-3 md:grid-cols-2">
                                                <Field
                                                    label="Komoditas"
                                                    required
                                                    error={
                                                        errors[
                                                            `opt_relations.${index}.commodity_id`
                                                        ]
                                                    }
                                                >
                                                    <NativeSelect
                                                        data-test={`relation-commodity-${index}`}
                                                        value={
                                                            relation.commodity_id
                                                        }
                                                        onChange={(event) =>
                                                            changeRelationCommodity(
                                                                index,
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                    >
                                                        <option value="">{t('common.selectCommodity')}</option>
                                                        {commodities.map(
                                                            (commodity) => (
                                                                <option
                                                                    key={
                                                                        commodity.id
                                                                    }
                                                                    value={
                                                                        commodity.id
                                                                    }
                                                                >
                                                                    {
                                                                        commodity.name
                                                                    }
                                                                </option>
                                                            ),
                                                        )}
                                                    </NativeSelect>
                                                    {relation.commodity_id && (
                                                        <p className="mt-1 text-[10px] text-muted-foreground">
                                                            {commodities.find(
                                                                (item) =>
                                                                    item.id ===
                                                                    Number(
                                                                        relation.commodity_id,
                                                                    ),
                                                            )?.group_name ??
                                                                'Tanpa kategori'}
                                                        </p>
                                                    )}
                                                </Field>

                                                <Field
                                                    label="OPT Sasaran"
                                                    required
                                                    error={
                                                        errors[
                                                            `opt_relations.${index}.opt_target_id`
                                                        ]
                                                    }
                                                >
                                                    <NativeSelect
                                                        data-test={`relation-opt-${index}`}
                                                        value={
                                                            relation.opt_target_id
                                                        }
                                                        disabled={
                                                            !relation.commodity_id ||
                                                            targets.length === 0
                                                        }
                                                        onChange={(event) =>
                                                            updateRelation(
                                                                index,
                                                                'opt_target_id',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                    >
                                                        <option value="">
                                                            {relation.commodity_id &&
                                                            targets.length === 0
                                                                ? 'Belum ada OPT terdaftar pada komoditas ini'
                                                                : 'Pilih OPT'}
                                                        </option>
                                                        {targets.map(
                                                            (target) => (
                                                                <option
                                                                    key={
                                                                        target.id
                                                                    }
                                                                    value={
                                                                        target.id
                                                                    }
                                                                >
                                                                    {target.name}{' '}
                                                                    ({target.type})
                                                                </option>
                                                            ),
                                                        )}
                                                    </NativeSelect>
                                                </Field>

                                                <Field
                                                    label="Dosis Anjuran"
                                                    error={
                                                        errors[
                                                            `opt_relations.${index}.dose`
                                                        ]
                                                    }
                                                >
                                                    <div className="flex gap-2">
                                                        <input
                                                            className={inputClass}
                                                            value={
                                                                relation.dose
                                                            }
                                                            onChange={(event) =>
                                                                updateRelation(
                                                                    index,
                                                                    'dose',
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            placeholder="1,5"
                                                        />
                                                        <NativeSelect
                                                            className="w-28"
                                                            value={
                                                                relation.dose_unit
                                                            }
                                                            onChange={(event) =>
                                                                updateRelation(
                                                                    index,
                                                                    'dose_unit',
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                        >
                                                            <option value="">{t('common.unit')}</option>
                                                            {doseUnits.map(
                                                                (unit) => (
                                                                    <option
                                                                        key={
                                                                            unit
                                                                        }
                                                                        value={
                                                                            unit
                                                                        }
                                                                    >
                                                                        {unit}
                                                                    </option>
                                                                ),
                                                            )}
                                                        </NativeSelect>
                                                    </div>
                                                </Field>

                                                <Field
                                                    label="Cara Aplikasi"
                                                    error={
                                                        errors[
                                                            `opt_relations.${index}.application_method`
                                                        ]
                                                    }
                                                >
                                                    <input
                                                        className={inputClass}
                                                        value={
                                                            relation.application_method
                                                        }
                                                        onChange={(event) =>
                                                            updateRelation(
                                                                index,
                                                                'application_method',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        placeholder="Semprot pada daun sesuai gejala"
                                                    />
                                                </Field>

                                                <Field
                                                    label="Sumber Referensi / Label"
                                                    error={
                                                        errors[
                                                            `opt_relations.${index}.reference_source`
                                                        ]
                                                    }
                                                >
                                                    <input
                                                        className={inputClass}
                                                        value={
                                                            relation.reference_source
                                                        }
                                                        onChange={(event) =>
                                                            updateRelation(
                                                                index,
                                                                'reference_source',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        placeholder="Label produk / buku pestisida"
                                                    />
                                                </Field>

                                                <Field
                                                    label="Status Verifikasi"
                                                    error={
                                                        errors[
                                                            `opt_relations.${index}.verification_status`
                                                        ]
                                                    }
                                                >
                                                    <NativeSelect
                                                        value={
                                                            relation.verification_status
                                                        }
                                                        onChange={(event) =>
                                                            updateRelation(
                                                                index,
                                                                'verification_status',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                    >
                                                        <option value="belum_diverifikasi">
                                                            Belum diverifikasi
                                                        </option>
                                                        <option value="terverifikasi">
                                                            Terverifikasi
                                                        </option>
                                                        <option value="ditolak">{t('common.rejected')}</option>
                                                    </NativeSelect>
                                                </Field>

                                                <Field
                                                    label="Catatan Penggunaan"
                                                    className="md:col-span-2"
                                                    error={
                                                        errors[
                                                            `opt_relations.${index}.usage_notes`
                                                        ]
                                                    }
                                                >
                                                    <NativeTextarea
                                                        rows={2}
                                                        value={
                                                            relation.usage_notes
                                                        }
                                                        onChange={(event) =>
                                                            updateRelation(
                                                                index,
                                                                'usage_notes',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        placeholder="Interval aplikasi, peringatan, atau catatan lapangan."
                                                    />
                                                </Field>
                                            </div>
                                        </div>
                                    );
                                })}

                                {errors.opt_relations && (
                                    <p className="text-[11px] font-medium text-rose-600">
                                        {errors.opt_relations}
                                    </p>
                                )}

                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    data-test="add-opt-relation"
                                    onClick={addRelation}
                                >
                                    <Plus className="size-4" /> Tambah OPT
                                    Sasaran
                                </Button>
                            </div>
                                </SectionCard>
                            </>
                        )}
                    </div>

                    <div className="space-y-4">
                        <SectionCard title="Satuan & Stok">
                            <div className="space-y-4">
                                <Field
                                    label={t('common.unit')}
                                    required
                                    error={errors.unit}
                                >
                                    <NativeSelect
                                        value={String(
                                            data.measurement_unit_id ?? '',
                                        )}
                                        onChange={(event) => {
                                            const unit = unitOptions.find(
                                                (option) =>
                                                    String(option.id) ===
                                                    event.target.value,
                                            );
                                            setData({
                                                ...data,
                                                measurement_unit_id:
                                                    unit && unit.id > 0
                                                        ? unit.id
                                                        : null,
                                                unit: unit?.code ?? '',
                                            });
                                        }}
                                    >
                                        {unitOptions.map((unit) => (
                                            <option
                                                key={unit.id || unit.code}
                                                value={unit.id}
                                            >
                                                {unit.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </Field>
                                <Field
                                    label="Stok Minimum"
                                    required
                                    error={errors.min_stock}
                                    hint="Ambang peringatan untuk produk ini."
                                >
                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        className={inputClass}
                                        value={data.min_stock}
                                        onChange={(event) =>
                                            setData(
                                                'min_stock',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <SummaryRow
                                    label="Bahan Aktif"
                                    value={`${data.active_ingredients.filter((ingredient) => ingredient.name.trim() !== '').length} komponen`}
                                />
                                <SummaryRow
                                    label="Sasaran"
                                    value={`${data.opt_relations.length} relasi komoditas • OPT`}
                                />
                                <SummaryRow
                                    label="Terverifikasi"
                                    value={`${data.opt_relations.filter((row) => row.verification_status === 'terverifikasi').length} relasi`}
                                />
                                <SummaryRow
                                    label={t('common.status')}
                                    value={
                                        data.is_active ? 'Aktif' : 'Nonaktif'
                                    }
                                />
                            </div>
                        </SectionCard>

                        <SectionCard title="Foto Produk">
                            <div className="space-y-3">
                                <div className="flex aspect-4/3 items-center justify-center overflow-hidden rounded-lg border border-dashed border-border bg-muted/40">
                                    {pesticide?.photo_path ? (
                                        <img
                                            src={`/pestisida/${pesticide.id}/foto?thumb=640`}
                                            alt={pesticide.trade_name}
                                            className="size-full object-contain"
                                            loading="lazy"
                                            decoding="async"
                                        />
                                    ) : data.photo ? (
                                        <img
                                            src={URL.createObjectURL(
                                                data.photo,
                                            )}
                                            alt="Pratinjau"
                                            className="size-full object-contain"
                                            loading="lazy"
                                            decoding="async"
                                        />
                                    ) : (
                                        <div className="flex flex-col items-center gap-2 text-muted-foreground">
                                            <Leaf className="size-8" />
                                            <span className="text-[11px]">
                                                Belum ada foto
                                            </span>
                                        </div>
                                    )}
                                </div>
                                <input
                                    ref={fileInput}
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    className="hidden"
                                    onChange={(event) =>
                                        setData(
                                            'photo',
                                            event.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="w-full"
                                    onClick={() => fileInput.current?.click()}
                                >
                                    <ImagePlus className="size-4" /> Pilih Foto
                                </Button>
                                {errors.photo && (
                                    <p className="text-[11px] text-rose-600">
                                        {errors.photo}
                                    </p>
                                )}
                                <p className="text-[10px] text-muted-foreground">
                                    Format JPG, PNG, atau WEBP maksimal 2 MB.
                                </p>
                                {progress && (
                                    <div className="h-1.5 overflow-hidden rounded-full bg-muted">
                                        <div
                                            className="h-full bg-emerald-500 transition-all"
                                            style={{
                                                width: `${progress.percentage}%`,
                                            }}
                                        />
                                    </div>
                                )}
                            </div>
                        </SectionCard>

                        {editing && (
                            <SectionCard title="Zona Berbahaya">
                                <p className="text-xs text-muted-foreground">
                                    Penghapusan permanen hanya dapat dilakukan
                                    bila produk belum memiliki batch stok maupun
                                    riwayat permohonan. Jika tidak, nonaktifkan
                                    produk.
                                </p>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    className="mt-3 w-full"
                                    onClick={() => {
                                        if (
                                            pesticide &&
                                            window.confirm(
                                                'Hapus produk ini secara permanen?',
                                            )
                                        ) {
                                            router.delete(
                                                `/pestisida/${pesticide.id}`,
                                            );
                                        }
                                    }}
                                >
                                    <Trash2 className="size-4" /> Hapus Produk
                                </Button>
                            </SectionCard>
                        )}
                    </div>
                </div>
            </form>
        </>
    );
}

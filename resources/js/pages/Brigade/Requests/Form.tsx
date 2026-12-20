import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    FileImage,
    FileText,
    Info,
    Leaf,
    MapPin,
    Plus,
    Save,
    Send,
    Sprout,
    Trash2,
    User,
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
import { num, today } from '@/lib/format';
import type { OptTarget, Pesticide, PesticideRequest } from '@/types';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Item = {
    pesticide_id: string;
    quantity_requested: string;
    unit: string;
    notes: string;
};

type Profile = {
    name?: string;
    nip?: string | null;
    phone?: string | null;
    kabupaten?: string | null;
    kecamatan?: string | null;
    desa?: string | null;
    kelompok_tani?: string | null;
};

type Props = {
    request: PesticideRequest | null;
    pesticides: Pesticide[];
    commodities: { id: number; name: string }[];
    optTargets: Pick<OptTarget, 'id' | 'name' | 'type'>[];
    profile: Profile;
};

const emptyItem: Item = {
    pesticide_id: '',
    quantity_requested: '',
    unit: 'Liter',
    notes: '',
};

export default function RequestForm({
    request,
    pesticides,
    commodities,
    optTargets,
    profile,
}: Props) {
    const { t } = useI18n();
    const editing = Boolean(request);
    const documentInput = useRef<HTMLInputElement>(null);
    const photoInput = useRef<HTMLInputElement>(null);

    const { data, setData, post, processing, errors, progress } = useForm({
        date: request?.date?.slice(0, 10) ?? today(),
        farmer_group: request?.farmer_group ?? profile.kelompok_tani ?? '',
        kabupaten: request?.kabupaten ?? profile.kabupaten ?? '',
        kecamatan: request?.kecamatan ?? profile.kecamatan ?? '',
        desa: request?.desa ?? profile.desa ?? '',
        impact_type: request?.impact_type ?? 'opt',
        dpi_hazard_type: request?.dpi_hazard_type ?? '',
        commodity_id: String(request?.commodity_id ?? ''),
        opt_target_id: String(request?.opt_target_id ?? ''),
        attack_area: String(request?.attack_area ?? ''),
        control_area: String(request?.control_area ?? ''),
        reason: request?.reason ?? '',
        method: request?.method ?? '',
        notes: request?.notes ?? '',
        document: null as File | null,
        photo: null as File | null,
        items:
            request?.details && request.details.length > 0
                ? request.details.map((detail) => ({
                      pesticide_id: String(detail.pesticide_id),
                      quantity_requested: String(detail.quantity_requested),
                      unit: detail.unit,
                      notes: detail.notes ?? '',
                  }))
                : [{ ...emptyItem }],
        action: 'draft',
    });

    const setItem = (index: number, patch: Partial<Item>) => {
        setData(
            'items',
            data.items.map((item, position) =>
                position === index ? { ...item, ...patch } : item,
            ),
        );
    };

    const addItem = () => setData('items', [...data.items, { ...emptyItem }]);

    const removeItem = (index: number) => {
        if (data.items.length === 1) {
            return;
        }

        setData(
            'items',
            data.items.filter((_, position) => position !== index),
        );
    };

    const submit = (action: 'draft' | 'submit') => {
        setData('action', action);

        if (editing && request) {
            post(`/permohonan/${request.id}?_method=put`, {
                forceFormData: true,
                preserveScroll: true,
            });
        } else {
            post('/permohonan', { forceFormData: true, preserveScroll: true });
        }
    };

    const fieldErrors = errors as Record<string, string>;

    const selectedCommodityId = data.commodity_id
        ? Number(data.commodity_id)
        : null;
    const selectedOptTargetId = data.opt_target_id
        ? Number(data.opt_target_id)
        : null;
    const commodityName = commodities.find(
        (commodity) => commodity.id === selectedCommodityId,
    )?.name;
    const optTargetName = optTargets.find(
        (target) => target.id === selectedOptTargetId,
    )?.name;

    const filteredPesticides = pesticides.filter((pesticide) => {
        // The server validates eligibility against pestisida_opt, so the
        // picker must use the same canonical source.
        const matchesCommodity =
            !selectedCommodityId ||
            pesticide.opt_relations?.some(
                (relation) => relation.commodity_id === selectedCommodityId,
            );
        const matchesOptTarget =
            !selectedOptTargetId ||
            pesticide.opt_relations?.some(
                (relation) => relation.opt_target_id === selectedOptTargetId,
            );

        return matchesCommodity && matchesOptTarget;
    });

    const filtersActive = Boolean(selectedCommodityId || selectedOptTargetId);

    return (
        <>
            <Head
                title={
                    editing
                        ? 'Ubah Permohonan Bantuan'
                        : 'Permohonan Bantuan Brigade'
                }
            />

            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    submit('draft');
                }}
                className="flex flex-col gap-5 p-4 md:p-6"
            >
                <PageHeader
                    eyebrow="Permohonan Bantuan Brigade"
                    title={editing ? 'Ubah Permohonan' : 'Buat Permohonan Baru'}
                    description="Lengkapi identitas kelompok, lokasi dan dampak OPT/DPI, kebutuhan pestisida, serta lampiran pendukung."
                    backHref={
                        editing && request
                            ? `/permohonan/${request.id}`
                            : '/permohonan'
                    }
                    backLabel={t('common.back')}
                    actions={
                        <>
                            <Button
                                asChild
                                type="button"
                                variant="outline"
                                size="sm"
                            >
                                <Link
                                    href={
                                        editing && request
                                            ? `/permohonan/${request.id}`
                                            : '/permohonan'
                                    }
                                >
                                    <ArrowLeft className="size-4" />{t('common.cancel')}</Link>
                            </Button>
                            <Button
                                type="submit"
                                variant="outline"
                                size="sm"
                                disabled={processing}
                            >
                                <Save className="size-4" /> Simpan Draft
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                disabled={processing}
                                onClick={() => submit('submit')}
                            >
                                <Send className="size-4" /> Ajukan Permohonan
                            </Button>
                        </>
                    }
                />

                <div className="grid gap-4 xl:grid-cols-3">
                    <div className="space-y-4 xl:col-span-2">
                        <SectionCard
                            title="Kelompok Tani dan Lokasi Terdampak"
                            icon={<MapPin className="size-4" />}
                        >
                            <div className="grid gap-4 md:grid-cols-2">
                                <Field
                                    label="Kelompok Tani"
                                    required
                                    error={errors.farmer_group}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.farmer_group}
                                        onChange={(event) =>
                                            setData(
                                                'farmer_group',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Kabupaten/Kota"
                                    required
                                    error={errors.kabupaten}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.kabupaten}
                                        onChange={(event) =>
                                            setData(
                                                'kabupaten',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Kecamatan"
                                    required
                                    error={errors.kecamatan}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.kecamatan}
                                        onChange={(event) =>
                                            setData(
                                                'kecamatan',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Desa/Kelurahan"
                                    required
                                    error={errors.desa}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.desa}
                                        onChange={(event) =>
                                            setData('desa', event.target.value)
                                        }
                                    />
                                </Field>
                            </div>
                        </SectionCard>

                        <SectionCard
                            title="Informasi Dampak OPT/DPI"
                            icon={<Sprout className="size-4" />}
                        >
                            <div className="grid gap-4 md:grid-cols-2">
                                <Field
                                    label="Tanggal Permohonan"
                                    required
                                    error={errors.date}
                                >
                                    <DatePicker
                                        
                                        className={inputClass}
                                        value={data.date}
                                        onChange={(event) =>
                                            setData('date', event.target.value)
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Jenis Dampak"
                                    required
                                    error={errors.impact_type}
                                >
                                    <NativeSelect
                                        value={data.impact_type}
                                        onChange={(event) => {
                                            const impactType =
                                                event.target.value;
                                            if (
                                                impactType !== 'opt' &&
                                                impactType !== 'dpi'
                                            ) {
                                                return;
                                            }

                                            setData('impact_type', impactType);
                                            if (impactType === 'dpi') {
                                                setData('opt_target_id', '');
                                            } else {
                                                setData('dpi_hazard_type', '');
                                            }
                                        }}
                                    >
                                        <option value="opt">
                                            Organisme Pengganggu Tumbuhan (OPT)
                                        </option>
                                        <option value="dpi">
                                            Dampak Perubahan Iklim (DPI)
                                        </option>
                                    </NativeSelect>
                                </Field>
                                <Field
                                    label="Komoditas"
                                    required
                                    error={errors.commodity_id}
                                >
                                    <NativeSelect
                                        name="commodity_id"
                                        value={data.commodity_id}
                                        onChange={(event) =>
                                            setData(
                                                'commodity_id',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">{t('common.selectCommodity')}</option>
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
                                {data.impact_type === 'opt' ? (
                                    <Field
                                        label="OPT Sasaran"
                                        required
                                        error={errors.opt_target_id}
                                    >
                                        <NativeSelect
                                            name="opt_target_id"
                                            value={data.opt_target_id}
                                            onChange={(event) =>
                                                setData(
                                                    'opt_target_id',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                Pilih OPT sasaran
                                            </option>
                                            {optTargets.map((target) => (
                                                <option
                                                    key={target.id}
                                                    value={target.id}
                                                >
                                                    {target.name} ({target.type}
                                                    )
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </Field>
                                ) : (
                                    <Field
                                        label="Jenis Kejadian DPI"
                                        required
                                        error={errors.dpi_hazard_type}
                                    >
                                        <NativeSelect
                                            value={data.dpi_hazard_type}
                                            onChange={(event) =>
                                                setData(
                                                    'dpi_hazard_type',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                Pilih kejadian DPI
                                            </option>
                                            <option value="banjir">
                                                Banjir
                                            </option>
                                            <option value="kekeringan">
                                                Kekeringan
                                            </option>
                                            <option value="kebakaran">
                                                Kebakaran
                                            </option>
                                        </NativeSelect>
                                    </Field>
                                )}
                                <Field
                                    label="Metode Pengendalian"
                                    error={errors.method}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.method}
                                        onChange={(event) =>
                                            setData(
                                                'method',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Pengendalian hama terpadu"
                                    />
                                </Field>
                                <Field
                                    label="Luas Serangan (Ha)"
                                    required
                                    error={errors.attack_area}
                                >
                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        className={inputClass}
                                        value={data.attack_area}
                                        onChange={(event) =>
                                            setData(
                                                'attack_area',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Luas Pengendalian (Ha)"
                                    error={errors.control_area}
                                >
                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        className={inputClass}
                                        value={data.control_area}
                                        onChange={(event) =>
                                            setData(
                                                'control_area',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Alasan Permohonan"
                                    required
                                    error={errors.reason}
                                    className="md:col-span-2"
                                >
                                    <NativeTextarea
                                        rows={3}
                                        value={data.reason}
                                        onChange={(event) =>
                                            setData(
                                                'reason',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Jelaskan kondisi serangan dan urgensi kebutuhan"
                                    />
                                </Field>
                                <Field
                                    label="Catatan Tambahan"
                                    error={errors.notes}
                                    className="md:col-span-2"
                                >
                                    <NativeTextarea
                                        rows={2}
                                        value={data.notes}
                                        onChange={(event) =>
                                            setData('notes', event.target.value)
                                        }
                                        placeholder="Informasi lain yang perlu diketahui admin"
                                    />
                                </Field>
                            </div>
                        </SectionCard>

                        <SectionCard
                            title="Kebutuhan Barang (Pestisida)"
                            subtitle={
                                filtersActive
                                    ? 'Produk disaring sesuai komoditas dan OPT sasaran yang dipilih'
                                    : 'Pilih jenis dan jumlah pestisida dari master brigade'
                            }
                            icon={<Leaf className="size-4" />}
                            actions={
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={addItem}
                                >
                                    <Plus className="size-4" /> Tambah Baris
                                </Button>
                            }
                            bodyClassName="p-0"
                        >
                            {filtersActive && (
                                <div className="flex items-start gap-2 border-b border-border/60 bg-emerald-50/70 px-4 py-3 text-[11px] leading-relaxed text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                                    <Info className="mt-0.5 size-3.5 shrink-0" />
                                    <span>
                                        Menampilkan {filteredPesticides.length}{' '}
                                        produk yang terdaftar
                                        {commodityName
                                            ? ` untuk komoditas ${commodityName}`
                                            : ''}
                                        {commodityName && optTargetName
                                            ? ' dan'
                                            : ''}
                                        {optTargetName
                                            ? ` OPT ${optTargetName}`
                                            : ''}
                                        .
                                        {filteredPesticides.length === 0 &&
                                            ' Ubah komoditas/OPT sasaran atau kosongkan salah satunya untuk melihat produk lain.'}
                                    </span>
                                </div>
                            )}
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[760px] text-sm">
                                    <thead className="bg-muted/50 text-left text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                        <tr>
                                            <th className="px-4 py-2.5">{t('common.pesticide')}</th>
                                            <th className="px-4 py-2.5">
                                                Stok
                                            </th>
                                            <th className="px-4 py-2.5">
                                                Jumlah
                                            </th>
                                            <th className="px-4 py-2.5">{t('common.unit')}</th>
                                            <th className="px-4 py-2.5">
                                                Catatan
                                            </th>
                                            <th className="px-4 py-2.5"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {data.items.map((item, index) => {
                                            const selected = pesticides.find(
                                                (pesticide) =>
                                                    String(pesticide.id) ===
                                                    item.pesticide_id,
                                            );
                                            const selectedAvailable = Number(
                                                selected?.available_stock ?? 0,
                                            );
                                            const requestedQty = Number(
                                                item.quantity_requested || 0,
                                            );
                                            const isFilteredOut =
                                                filtersActive &&
                                                Boolean(selected) &&
                                                !filteredPesticides.some(
                                                    (pesticide) =>
                                                        String(pesticide.id) ===
                                                        item.pesticide_id,
                                                );
                                            const baseOptions = filteredPesticides.filter(
                                                (pesticide) =>
                                                    Number(pesticide.available_stock ?? 0) > 0 ||
                                                    String(pesticide.id) === item.pesticide_id,
                                            );
                                            const options =
                                                selected &&
                                                !baseOptions.some(
                                                    (pesticide) => pesticide.id === selected.id,
                                                )
                                                    ? [...baseOptions, selected]
                                                    : baseOptions;

                                            return (
                                                <tr
                                                    key={index}
                                                    className="border-t border-border/60 align-top"
                                                >
                                                    <td className="px-4 py-2">
                                                        <NativeSelect
                                                            className="min-w-48 text-xs"
                                                            aria-label={`Pestisida item ${index + 1}`}
                                                            aria-invalid={
                                                                fieldErrors[
                                                                    `items.${index}.pesticide_id`
                                                                ]
                                                                    ? true
                                                                    : undefined
                                                            }
                                                            aria-describedby={
                                                                fieldErrors[
                                                                    `items.${index}.pesticide_id`
                                                                ]
                                                                    ? `item-${index}-pesticide-error`
                                                                    : undefined
                                                            }
                                                            value={
                                                                item.pesticide_id
                                                            }
                                                            onChange={(
                                                                event,
                                                            ) => {
                                                                const next =
                                                                    pesticides.find(
                                                                        (
                                                                            pesticide,
                                                                        ) =>
                                                                            String(
                                                                                pesticide.id,
                                                                            ) ===
                                                                            event
                                                                                .target
                                                                                .value,
                                                                    );
                                                                setItem(index, {
                                                                    pesticide_id:
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    unit:
                                                                        next?.unit ??
                                                                        item.unit,
                                                                });
                                                            }}
                                                        >
                                                            <option value="">
                                                                {options.length ===
                                                                0
                                                                    ? 'Tidak ada produk sesuai sasaran'
                                                                    : 'Pilih produk'}
                                                            </option>
                                                            {options.map(
                                                                (pesticide) => {
                                                                    const available = Number(
                                                                        pesticide.available_stock ?? 0,
                                                                    );
                                                                    const outOfStock = available <= 0;
                                                                    return (
                                                                        <option
                                                                            key={pesticide.id}
                                                                            value={pesticide.id}
                                                                            disabled={
                                                                                outOfStock &&
                                                                                String(pesticide.id) !==
                                                                                    item.pesticide_id
                                                                            }
                                                                        >
                                                                            {pesticide.trade_name}
                                                                            {outOfStock
                                                                                ? ' (Stok habis)'
                                                                                : ` (Stok: ${num(available, 2)} ${pesticide.unit})`}
                                                                        </option>
                                                                    );
                                                                },
                                                            )}
                                                        </NativeSelect>
                                                        {isFilteredOut && (
                                                            <p className="mt-1 text-[10px] text-amber-600">
                                                                Produk ini tidak
                                                                terdaftar untuk
                                                                komoditas/OPT
                                                                yang dipilih.
                                                            </p>
                                                        )}
                                                        {fieldErrors[
                                                            `items.${index}.pesticide_id`
                                                        ] && (
                                                            <p
                                                                id={`item-${index}-pesticide-error`}
                                                                className="mt-1 text-[10px] text-rose-600"
                                                            >
                                                                {
                                                                    fieldErrors[
                                                                        `items.${index}.pesticide_id`
                                                                    ]
                                                                }
                                                            </p>
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-3 text-xs font-medium whitespace-nowrap">
                                                        {selected ? (
                                                            <span
                                                                className={
                                                                    selectedAvailable <= 0
                                                                        ? 'text-rose-600'
                                                                        : 'text-emerald-700 dark:text-emerald-400'
                                                                }
                                                            >
                                                                {num(selectedAvailable, 2)} {selected.unit}
                                                            </span>
                                                        ) : (
                                                            '-'
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-2">
                                                        <input
                                                            type="number"
                                                            min="0.01"
                                                            max={selectedAvailable > 0 ? selectedAvailable : undefined}
                                                            step="0.01"
                                                            aria-label={`Jumlah item ${index + 1}`}
                                                            className={`${inputClass} w-24 text-xs`}
                                                            value={
                                                                item.quantity_requested
                                                            }
                                                            onChange={(event) =>
                                                                setItem(index, {
                                                                    quantity_requested:
                                                                        event.target.value,
                                                                })
                                                            }
                                                        />
                                                        {selected && selectedAvailable <= 0 && (
                                                            <p className="mt-1 text-[10px] text-rose-600">
                                                                Stok habis, produk tidak dapat diajukan.
                                                            </p>
                                                        )}
                                                        {selected && selectedAvailable > 0 && requestedQty > selectedAvailable && (
                                                            <p className="mt-1 text-[10px] text-rose-600">
                                                                Jumlah melebihi stok tersedia ({num(selectedAvailable, 2)} {selected.unit}).
                                                            </p>
                                                        )}
                                                        {fieldErrors[`items.${index}.quantity_requested`] && (
                                                            <p className="mt-1 text-[10px] text-rose-600">
                                                                {fieldErrors[`items.${index}.quantity_requested`]}
                                                            </p>
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-2">
                                                        <input
                                                            aria-label={`Satuan item ${index + 1}`}
                                                            className={`${inputClass} w-24 text-xs`}
                                                            value={item.unit}
                                                            onChange={(event) =>
                                                                setItem(index, {
                                                                    unit: event
                                                                        .target
                                                                        .value,
                                                                })
                                                            }
                                                        />
                                                    </td>
                                                    <td className="px-4 py-2">
                                                        <input
                                                            aria-label={`Catatan item ${index + 1}`}
                                                            className={`${inputClass} min-w-40 text-xs`}
                                                            value={item.notes}
                                                            onChange={(event) =>
                                                                setItem(index, {
                                                                    notes: event
                                                                        .target
                                                                        .value,
                                                                })
                                                            }
                                                            placeholder="Opsional"
                                                        />
                                                    </td>
                                                    <td className="px-4 py-2">
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            className="size-7 text-rose-600"
                                                            aria-label={`Hapus item ${index + 1}`}
                                                            onClick={() =>
                                                                removeItem(
                                                                    index,
                                                                )
                                                            }
                                                        >
                                                            <Trash2 className="size-3.5" />
                                                        </Button>
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                            {errors.items && (
                                <p className="px-4 pb-3 text-[11px] text-rose-600">
                                    {errors.items}
                                </p>
                            )}
                        </SectionCard>

                        <SectionCard
                            title="Lampiran"
                            icon={<FileText className="size-4" />}
                        >
                            <div className="grid gap-4 md:grid-cols-2">
                                <div className="space-y-2">
                                    <p className="text-xs font-semibold">
                                        Dokumen Pendukung
                                    </p>
                                    <div className="flex items-center gap-2 rounded-lg border border-border p-3">
                                        <FileText className="size-5 shrink-0 text-emerald-600" />
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-xs font-medium">
                                                {data.document
                                                    ? data.document.name
                                                    : request?.document_path
                                                      ? 'Dokumen sudah tersimpan'
                                                      : 'Belum ada dokumen'}
                                            </p>
                                            <p className="text-[10px] text-muted-foreground">
                                                PDF/JPG/PNG maks. 5 MB
                                            </p>
                                        </div>
                                        <input
                                            ref={documentInput}
                                            type="file"
                                            accept="application/pdf,image/jpeg,image/png"
                                            className="hidden"
                                            onChange={(event) =>
                                                setData(
                                                    'document',
                                                    event.target.files?.[0] ??
                                                        null,
                                                )
                                            }
                                        />
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            className="h-7 text-[11px]"
                                            onClick={() =>
                                                documentInput.current?.click()
                                            }
                                        >{t('common.select')}</Button>
                                    </div>
                                    {errors.document && (
                                        <p className="text-[11px] text-rose-600">
                                            {errors.document}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <p className="text-xs font-semibold">
                                        Foto Gejala Serangan
                                    </p>
                                    <div className="flex items-center gap-2 rounded-lg border border-border p-3">
                                        <FileImage className="size-5 shrink-0 text-sky-600" />
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-xs font-medium">
                                                {data.photo
                                                    ? data.photo.name
                                                    : request?.photo_path
                                                      ? 'Foto sudah tersimpan'
                                                      : 'Belum ada foto'}
                                            </p>
                                            <p className="text-[10px] text-muted-foreground">
                                                JPG/PNG maks. 5 MB
                                            </p>
                                        </div>
                                        <input
                                            ref={photoInput}
                                            type="file"
                                            accept="image/jpeg,image/png"
                                            className="hidden"
                                            onChange={(event) =>
                                                setData(
                                                    'photo',
                                                    event.target.files?.[0] ??
                                                        null,
                                                )
                                            }
                                        />
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            className="h-7 text-[11px]"
                                            onClick={() =>
                                                photoInput.current?.click()
                                            }
                                        >{t('common.select')}</Button>
                                    </div>
                                    {errors.photo && (
                                        <p className="text-[11px] text-rose-600">
                                            {errors.photo}
                                        </p>
                                    )}
                                </div>
                            </div>
                            {progress && (
                                <div className="mt-3 h-1.5 overflow-hidden rounded-full bg-muted">
                                    <div
                                        className="h-full bg-emerald-500 transition-all"
                                        style={{
                                            width: `${progress.percentage}%`,
                                        }}
                                    />
                                </div>
                            )}
                        </SectionCard>
                    </div>

                    <div className="space-y-4">
                        <SectionCard
                            title="Profil Pemohon"
                            icon={<User className="size-4" />}
                        >
                            <div className="space-y-0">
                                <SummaryRow
                                    label={t('common.name')}
                                    value={profile.name ?? '-'}
                                    strong
                                />
                                <SummaryRow
                                    label="NIP"
                                    value={profile.nip || '-'}
                                />
                                <SummaryRow
                                    label="Telepon"
                                    value={profile.phone || '-'}
                                />
                            </div>
                            <p className="mt-2 text-[10px] text-muted-foreground">
                                Identitas pemohon terhubung ke akun. Kelompok
                                tani dan lokasi terdampak dicatat khusus pada
                                permohonan ini.
                            </p>
                        </SectionCard>

                        <SectionCard title="Panduan Pengisian">
                            <ol className="list-decimal space-y-1.5 pl-4 text-[11px] leading-relaxed text-muted-foreground">
                                <li>
                                    Isi tanggal, komoditas, dan OPT sasaran
                                    sesuai hasil pengamatan.
                                </li>
                                <li>
                                    Pilih pestisida dari master brigade dan
                                    tentukan jumlah kebutuhan.
                                </li>
                                <li>
                                    Lampirkan dokumen pendukung atau foto gejala
                                    bila tersedia.
                                </li>
                                <li>
                                    Simpan draft untuk diperiksa, atau langsung
                                    ajukan ke admin.
                                </li>
                                <li>
                                    Pantau status pada halaman detail
                                    permohonan.
                                </li>
                            </ol>
                        </SectionCard>
                    </div>
                </div>
            </form>
        </>
    );
}

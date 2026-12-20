import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    Plus,
    Save,
    Trash2,
    Truck,
} from 'lucide-react';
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
import { currency, num, today } from '@/lib/format';
import type { Pesticide } from '@/types';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Item = {
    pesticide_id: string;
    quantity: string;
    unit: string;
    unit_price: string;
};

const emptyItem: Item = {
    pesticide_id: '',
    quantity: '',
    unit: 'Liter',
    unit_price: '0',
};

type Props = {
    pesticides: Pick<
        Pesticide,
        'id' | 'trade_name' | 'code' | 'unit' | 'active_ingredient'
    >[];
};

export default function ProcurementForm({ pesticides }: Props) {
    const { t } = useI18n();
    const { data, setData, post, processing, errors, transform } = useForm({
        date: today(),
        requirement: '',
        source: '',
        supplier: '',
        document_number: '',
        budget_amount: '',
        notes: '',
        document: null as File | null,
        items: [{ ...emptyItem }] as Item[],
        action: 'draft' as 'draft' | 'submit',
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

    const itemTotal = (item: Item) =>
        Number(item.quantity || 0) * Number(item.unit_price || 0);
    const grandTotal = data.items.reduce(
        (sum, item) => sum + itemTotal(item),
        0,
    );
    const totalQuantity = data.items.reduce(
        (sum, item) => sum + Number(item.quantity || 0),
        0,
    );

    const submit = (action: 'draft' | 'submit') => {
        transform((formData) => ({ ...formData, action }));
        post('/pengadaan', {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Rencana Pengadaan" />

            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    submit('draft');
                }}
                className="flex flex-col gap-5 p-4 md:p-6"
            >
                <PageHeader
                    eyebrow="Persediaan"
                    title="Rencana & Usulan Pengadaan"
                    description="Catat kebutuhan, daftar barang, volume, anggaran, penyedia, dan dokumen. Stok belum bertambah pada tahap rencana maupun usulan."
                    backHref="/pengadaan"
                    backLabel="Kembali ke daftar pengadaan"
                    actions={
                        <>
                            <Button
                                asChild
                                type="button"
                                variant="outline"
                                size="sm"
                            >
                                <Link href="/pengadaan">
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
                                <CheckCircle2 className="size-4" /> Ajukan Usulan
                            </Button>
                        </>
                    }
                />

                <div className="grid gap-4 xl:grid-cols-3">
                    <SectionCard
                        title="Informasi Kebutuhan & Pengadaan"
                        className="xl:col-span-2"
                    >
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field label={t('common.date')} required error={errors.date}>
                                <DatePicker
                                    
                                    className={inputClass}
                                    value={data.date}
                                    onChange={(event) =>
                                        setData('date', event.target.value)
                                    }
                                />
                            </Field>
                            <Field label="Sumber Dana / Program" error={errors.source}>
                                <input
                                    className={inputClass}
                                    value={data.source}
                                    onChange={(event) =>
                                        setData('source', event.target.value)
                                    }
                                    placeholder="APBD / DAK / Program"
                                />
                            </Field>
                            <Field label="Penyedia" error={errors.supplier}>
                                <input
                                    className={inputClass}
                                    value={data.supplier}
                                    onChange={(event) =>
                                        setData('supplier', event.target.value)
                                    }
                                    placeholder="Nama distributor"
                                />
                            </Field>
                            <Field
                                label="Nomor Dokumen"
                                error={errors.document_number}
                            >
                                <input
                                    className={inputClass}
                                    value={data.document_number}
                                    onChange={(event) =>
                                        setData(
                                            'document_number',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="SP/PO/BA"
                                />
                            </Field>
                            <Field label="Pagu Anggaran" error={errors.budget_amount}>
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    className={inputClass}
                                    value={data.budget_amount}
                                    onChange={(event) =>
                                        setData('budget_amount', event.target.value)
                                    }
                                    placeholder="Kosongkan untuk memakai estimasi"
                                />
                            </Field>
                            <Field
                                label="Dokumen Pendukung"
                                error={errors.document}
                                hint="PDF/JPG/PNG maks. 5 MB"
                            >
                                <input
                                    type="file"
                                    accept="application/pdf,image/jpeg,image/png"
                                    className={inputClass}
                                    onChange={(event) =>
                                        setData(
                                            'document',
                                            event.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Rencana Kebutuhan"
                                error={errors.requirement}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    rows={2}
                                    value={data.requirement}
                                    onChange={(event) =>
                                        setData('requirement', event.target.value)
                                    }
                                    placeholder="Dasar kebutuhan, sasaran, dan alasan pengadaan"
                                />
                            </Field>
                            <Field
                                label="Catatan"
                                error={errors.notes}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    rows={2}
                                    value={data.notes}
                                    onChange={(event) =>
                                        setData('notes', event.target.value)
                                    }
                                />
                            </Field>
                        </div>
                    </SectionCard>

                    <SectionCard
                        title="Ringkasan"
                        icon={<Truck className="size-4" />}
                    >
                        <SummaryRow
                            label="Jumlah Item"
                            value={String(data.items.length)}
                        />
                        <SummaryRow
                            label="Total Kuantitas"
                            value={num(totalQuantity, 2)}
                        />
                        <SummaryRow
                            label="Estimasi Pengadaan"
                            value={
                                <span className="text-emerald-700 dark:text-emerald-400">
                                    {currency(grandTotal)}
                                </span>
                            }
                            strong
                        />
                        <div className="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-[11px] leading-relaxed text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                            Nilai dan volume ini adalah rencana. Data batch,
                            jumlah aktual, serta dokumen penerimaan dicatat
                            terpisah dan harus diverifikasi sebelum stok masuk.
                        </div>
                    </SectionCard>
                </div>

                <SectionCard
                    title="Rincian Barang"
                    subtitle="Daftar barang dan volume yang direncanakan"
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
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-160 text-sm">
                            <thead className="bg-muted/50 text-left text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th className="px-3 py-2.5">{t('common.pesticide')}</th>
                                    <th className="px-3 py-2.5">{t('common.volume')}</th>
                                    <th className="px-3 py-2.5">{t('common.unit')}</th>
                                    <th className="px-3 py-2.5">
                                        Harga Satuan
                                    </th>
                                    <th className="px-3 py-2.5 text-right">
                                        Subtotal
                                    </th>
                                    <th className="px-3 py-2.5"></th>
                                </tr>
                            </thead>
                            <tbody>
                                {data.items.map((item, index) => (
                                    <tr
                                        key={index}
                                        className="border-t border-border/60 align-top"
                                    >
                                        <td className="px-3 py-2">
                                            <NativeSelect
                                                className="min-w-44 text-xs"
                                                value={item.pesticide_id}
                                                onChange={(event) => {
                                                    const selected =
                                                        pesticides.find(
                                                            (pesticide) =>
                                                                String(
                                                                    pesticide.id,
                                                                ) ===
                                                                event.target
                                                                    .value,
                                                        );
                                                    setItem(index, {
                                                        pesticide_id:
                                                            event.target.value,
                                                        unit:
                                                            selected?.unit ??
                                                            item.unit,
                                                    });
                                                }}
                                            >
                                                <option value="">{t('common.selectProduct')}</option>
                                                {pesticides.map((pesticide) => (
                                                    <option
                                                        key={pesticide.id}
                                                        value={pesticide.id}
                                                    >
                                                        {pesticide.trade_name}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                            {(errors as Record<string, string>)[
                                                `items.${index}.pesticide_id`
                                            ] && (
                                                <p className="mt-1 text-[10px] text-rose-600">
                                                    {
                                                        (
                                                            errors as Record<
                                                                string,
                                                                string
                                                            >
                                                        )[
                                                            `items.${index}.pesticide_id`
                                                        ]
                                                    }
                                                </p>
                                            )}
                                        </td>
                                        <td className="px-3 py-2">
                                            <input
                                                type="number"
                                                min="0.01"
                                                step="0.01"
                                                className={`${inputClass} w-24 text-xs`}
                                                value={item.quantity}
                                                onChange={(event) =>
                                                    setItem(index, {
                                                        quantity:
                                                            event.target.value,
                                                    })
                                                }
                                            />
                                        </td>
                                        <td className="px-3 py-2">
                                            <input
                                                className={`${inputClass} w-20 text-xs`}
                                                value={item.unit}
                                                onChange={(event) =>
                                                    setItem(index, {
                                                        unit: event.target
                                                            .value,
                                                    })
                                                }
                                            />
                                        </td>
                                        <td className="px-3 py-2">
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                className={`${inputClass} w-32 text-xs`}
                                                value={item.unit_price}
                                                onChange={(event) =>
                                                    setItem(index, {
                                                        unit_price:
                                                            event.target.value,
                                                    })
                                                }
                                            />
                                        </td>
                                        <td className="px-3 py-2 text-right text-xs font-semibold whitespace-nowrap">
                                            {currency(itemTotal(item))}
                                        </td>
                                        <td className="px-3 py-2">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="size-7 text-rose-600"
                                                onClick={() =>
                                                    removeItem(index)
                                                }
                                            >
                                                <Trash2 className="size-3.5" />
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot>
                                <tr className="border-t border-border bg-muted/40">
                                    <td
                                        colSpan={4}
                                        className="px-3 py-2.5 text-right text-xs font-semibold"
                                    >{t('common.total')}</td>
                                    <td className="px-3 py-2.5 text-right text-sm font-bold text-emerald-700 dark:text-emerald-400">
                                        {currency(grandTotal)}
                                    </td>
                                    <td />
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </SectionCard>
            </form>
        </>
    );
}

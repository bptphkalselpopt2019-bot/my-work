import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, PackageCheck } from 'lucide-react';
import { Field, inputClass, NativeTextarea } from '@/components/sim/form';
import type { FormEvent } from 'react';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import { currency, num, today } from '@/lib/format';
import type { Procurement } from '@/types';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Line = {
    id: number;
    pesticide_id: number;
    product: string;
    code: string;
    quantity: number;
    received_quantity: number;
    remaining_quantity: number;
    unit: string;
    unit_price: number;
};

type ReceiptItem = {
    procurement_detail_id: string;
    quantity: string;
    batch_number: string;
    storage_location: string;
    production_date: string;
    expiry_date: string;
    unit_price: string;
};

type Props = {
    procurement: Pick<Procurement, 'id' | 'number' | 'supplier'>;
    lines: Line[];
};

export default function ProcurementReceiptForm({ procurement, lines }: Props) {
    const { t } = useI18n();
    const { data, setData, post, processing, errors, transform } = useForm({
        received_on: today(),
        delivery_document_number: '',
        received_by: '',
        notes: '',
        document: null as File | null,
        items: lines.map((line) => ({
            procurement_detail_id: String(line.id),
            quantity: '',
            batch_number: '',
            storage_location: '',
            production_date: '',
            expiry_date: '',
            unit_price: String(line.unit_price),
        })) as ReceiptItem[],
    });

    const setItem = (index: number, patch: Partial<ReceiptItem>) => {
        setData(
            'items',
            data.items.map((item, position) =>
                position === index ? { ...item, ...patch } : item,
            ),
        );
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        transform((formData) => ({
            ...formData,
            items: formData.items.filter((item) => Number(item.quantity) > 0),
        }));
        post(`/pengadaan/${procurement.id}/penerimaan`, {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title={`Penerimaan ${procurement.number}`} />
            <form onSubmit={submit} className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Penerimaan Barang"
                    title={`Penerimaan ${procurement.number}`}
                    description={`Penyedia: ${procurement.supplier || 'Belum ditentukan'}. Catat barang yang benar-benar tiba; volume tidak boleh melebihi sisa pesanan.`}
                    backHref={`/pengadaan/${procurement.id}`}
                    backLabel="Kembali ke pengadaan"
                    actions={
                        <>
                            <Button
                                asChild
                                type="button"
                                variant="outline"
                                size="sm"
                            >
                                <Link href={`/pengadaan/${procurement.id}`}>
                                    <ArrowLeft className="size-4" />{t('common.cancel')}</Link>
                            </Button>
                            <Button
                                type="submit"
                                size="sm"
                                disabled={processing}
                            >
                                <CheckCircle2 className="size-4" /> Ajukan
                                Verifikasi
                            </Button>
                        </>
                    }
                />

                <SectionCard title="Informasi Pengiriman">
                    <div className="grid gap-4 md:grid-cols-2">
                        <Field
                            label="Tanggal Diterima"
                            required
                            error={errors.received_on}
                        >
                            <DatePicker
                                
                                className={inputClass}
                                value={data.received_on}
                                onChange={(event) =>
                                    setData('received_on', event.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Nomor Surat Jalan / Dokumen"
                            error={errors.delivery_document_number}
                        >
                            <input
                                className={inputClass}
                                value={data.delivery_document_number}
                                onChange={(event) =>
                                    setData(
                                        'delivery_document_number',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field label="Diterima Oleh" error={errors.received_by}>
                            <input
                                className={inputClass}
                                value={data.received_by}
                                onChange={(event) =>
                                    setData('received_by', event.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Dokumen Penerimaan"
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
                    title="Barang yang Diterima"
                    subtitle="Baris dengan volume kosong tidak diajukan"
                    icon={<PackageCheck className="size-4" />}
                    bodyClassName="p-0"
                >
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-280 text-sm">
                            <thead className="bg-muted/50 text-left text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th className="px-3 py-2.5">
                                        Barang / Sisa Pesanan
                                    </th>
                                    <th className="px-3 py-2.5">{t('common.received')}</th>
                                    <th className="px-3 py-2.5">{t('common.batch')}</th>
                                    <th className="px-3 py-2.5">{t('common.location')}</th>
                                    <th className="px-3 py-2.5">{t('common.production')}</th>
                                    <th className="px-3 py-2.5">{t('common.expiry')}</th>
                                    <th className="px-3 py-2.5">
                                        Harga Satuan
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {lines.map((line, index) => {
                                    const item = data.items[index];
                                    const itemError = (
                                        field: keyof ReceiptItem,
                                    ) =>
                                        (errors as Record<string, string>)[
                                            `items.${index}.${field}`
                                        ];
                                    return (
                                        <tr
                                            key={line.id}
                                            className="border-t border-border/60 align-top"
                                        >
                                            <td className="px-3 py-2">
                                                <p className="text-xs font-semibold">
                                                    {line.product}
                                                </p>
                                                <p className="text-[10px] text-muted-foreground">
                                                    Sisa{' '}
                                                    {num(
                                                        line.remaining_quantity,
                                                        2,
                                                    )}{' '}
                                                    {line.unit} dari{' '}
                                                    {num(line.quantity, 2)}{' '}
                                                    {line.unit}
                                                </p>
                                            </td>
                                            <td className="px-3 py-2">
                                                <input
                                                    type="number"
                                                    min="0"
                                                    max={
                                                        line.remaining_quantity
                                                    }
                                                    step="0.01"
                                                    className={`${inputClass} w-24 text-xs`}
                                                    value={item.quantity}
                                                    onChange={(event) =>
                                                        setItem(index, {
                                                            quantity:
                                                                event.target
                                                                    .value,
                                                        })
                                                    }
                                                    aria-label={`Jumlah diterima ${line.product}`}
                                                />
                                                {itemError('quantity') && (
                                                    <p className="mt-1 text-[10px] text-rose-600">
                                                        {itemError('quantity')}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-3 py-2">
                                                <input
                                                    className={`${inputClass} min-w-28 text-xs`}
                                                    required={
                                                        Number(item.quantity) >
                                                        0
                                                    }
                                                    value={item.batch_number}
                                                    onChange={(event) =>
                                                        setItem(index, {
                                                            batch_number:
                                                                event.target
                                                                    .value,
                                                        })
                                                    }
                                                    placeholder="Nomor batch"
                                                />
                                                {itemError('batch_number') && (
                                                    <p className="mt-1 text-[10px] text-rose-600">
                                                        {itemError(
                                                            'batch_number',
                                                        )}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-3 py-2">
                                                <input
                                                    className={`${inputClass} min-w-32 text-xs`}
                                                    value={
                                                        item.storage_location
                                                    }
                                                    onChange={(event) =>
                                                        setItem(index, {
                                                            storage_location:
                                                                event.target
                                                                    .value,
                                                        })
                                                    }
                                                    placeholder="Gudang / rak"
                                                />
                                                {itemError(
                                                    'storage_location',
                                                ) && (
                                                    <p className="mt-1 text-[10px] text-rose-600">
                                                        {itemError(
                                                            'storage_location',
                                                        )}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-3 py-2">
                                                <DatePicker
                                                    
                                                    className={`${inputClass} min-w-36 text-xs`}
                                                    value={item.production_date}
                                                    onChange={(event) =>
                                                        setItem(index, {
                                                            production_date:
                                                                event.target
                                                                    .value,
                                                        })
                                                    }
                                                />
                                            </td>
                                            <td className="px-3 py-2">
                                                <DatePicker
                                                    
                                                    className={`${inputClass} min-w-36 text-xs`}
                                                    value={item.expiry_date}
                                                    onChange={(event) =>
                                                        setItem(index, {
                                                            expiry_date:
                                                                event.target
                                                                    .value,
                                                        })
                                                    }
                                                    required={
                                                        Number(item.quantity) >
                                                        0
                                                    }
                                                />
                                                {itemError('expiry_date') && (
                                                    <p className="mt-1 text-[10px] text-rose-600">
                                                        {itemError(
                                                            'expiry_date',
                                                        )}
                                                    </p>
                                                )}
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
                                                                event.target
                                                                    .value,
                                                        })
                                                    }
                                                />
                                                {itemError('unit_price') && (
                                                    <p className="mt-1 text-[10px] text-rose-600">
                                                        {itemError(
                                                            'unit_price',
                                                        )}
                                                    </p>
                                                )}
                                                <p className="mt-1 text-[10px] text-muted-foreground">
                                                    Estimasi{' '}
                                                    {currency(line.unit_price)}
                                                </p>
                                            </td>
                                        </tr>
                                    );
                                })}
                                {lines.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="px-4 py-8 text-center text-xs text-muted-foreground"
                                        >
                                            Seluruh volume pesanan telah
                                            diterima.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    {typeof errors.items === 'string' && (
                        <p className="p-3 text-xs text-rose-600">
                            {errors.items}
                        </p>
                    )}
                </SectionCard>
            </form>
        </>
    );
}

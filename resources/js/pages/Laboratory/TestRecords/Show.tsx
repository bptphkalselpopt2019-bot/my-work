import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Download,
    Plus,
    Save,
    ShieldCheck,
    Trash2,
    Upload,
} from 'lucide-react';
import type { FormEvent } from 'react';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { date, dateTime } from '@/lib/format';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Person = { id: number; name: string; position: string };
type Result = {
    id?: number;
    parameter_name: string;
    result_value: string;
    unit: string;
    calculation: string;
};
type Reagent = {
    id: number;
    reagent_id: number;
    code: string;
    name: string;
    specification: string | null;
    used: boolean;
    lot_number: string;
    quantity_used: string;
    unit: string;
    notes: string;
};
type Equipment = {
    id: number;
    code: string;
    name: string;
    usage_notes: string;
};
type ArchiveFile = {
    id: number;
    type_label: string;
    version: number;
    original_name: string;
    file_size: number;
    notes: string | null;
    uploaded_by_name: string | null;
    uploaded_at: string | null;
    download_url: string;
};
type Event = {
    id: number;
    action: string;
    description: string | null;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    user_name: string | null;
    personnel_name: string | null;
    created_at: string | null;
};
type RecordData = {
    id: number;
    status: string;
    status_label: string;
    tested_on: string | null;
    analyst_personnel_id: number | null;
    analyst_name: string | null;
    technical_notes: string | null;
    sample: {
        id: number;
        sample_code: string;
        sample_name: string;
        request_number: string;
        customer_name: string;
        request_status: string;
        url: string;
    };
    method: {
        id: number;
        code: string;
        name: string;
        revision: string | null;
        description: string | null;
    };
    results: Result[];
    reagents: Reagent[];
    equipment: Equipment[];
    verified_by_name: string | null;
    verified_at: string | null;
    verification_notes: string | null;
    approved_by_name: string | null;
    approved_at: string | null;
    approval_notes: string | null;
    can_edit: boolean;
    can_verify: boolean;
    can_approve: boolean;
    can_archive: boolean;
    archive_upload_url: string;
    archives: ArchiveFile[];
};
type EquipmentOption = {
    id: number;
    code: string;
    name: string;
    next_calibration_on: string | null;
    suitability_status: string;
};
type FormData = {
    analyst_personnel_id: string;
    tested_on: string;
    technical_notes: string;
    results: Result[];
    equipment_ids: string[];
    equipment_notes: Record<string, string>;
    reagents: Reagent[];
};

const emptyResult = (): Result => ({
    parameter_name: '',
    result_value: '',
    unit: '',
    calculation: '',
});

export default function TestRecordShow({
    record,
    analysts,
    equipmentOptions,
    events,
    verificationUrl,
}: {
    record: RecordData;
    analysts: Person[];
    equipmentOptions: EquipmentOption[];
    events: Event[];
    verificationUrl: string;
}) {
    const { t } = useI18n();
    const initialResults = record.results.length
        ? record.results
        : [emptyResult()];
    const form = useForm<FormData>({
        analyst_personnel_id: String(
            record.analyst_personnel_id || analysts[0]?.id || '',
        ),
        tested_on: record.tested_on || new Date().toISOString().slice(0, 10),
        technical_notes: record.technical_notes || '',
        results: initialResults.map((result) => ({ ...result })),
        equipment_ids: record.equipment.map((item) => String(item.id)),
        equipment_notes: Object.fromEntries(
            record.equipment.map((item) => [String(item.id), item.usage_notes]),
        ),
        reagents: record.reagents.map((reagent) => ({ ...reagent })),
    });

    const updateResult = (index: number, key: keyof Result, value: string) => {
        const results = [...form.data.results];
        const row = results[index];
        if (!row) return;
        results[index] = { ...row, [key]: value };
        form.setData('results', results);
    };
    const updateReagent = (
        index: number,
        key: keyof Reagent,
        value: string | boolean,
    ) => {
        const reagents = [...form.data.reagents];
        const row = reagents[index];
        if (!row) return;
        reagents[index] = { ...row, [key]: value };
        form.setData('reagents', reagents);
    };
    const submitResults = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.patch(`/iso-17025/rekaman-pengujian/${record.id}`, {
            preserveScroll: true,
        });
    };

    const archiveForm = useForm<{ pdf_file: File | null; notes: string }>({
        pdf_file: null,
        notes: '',
    });
    const submitArchive = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        archiveForm.post(record.archive_upload_url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => archiveForm.reset(),
        });
    };

    return (
        <>
            <Head
                title={`Rekaman ${record.sample.sample_code} · ${record.method.code}`}
            />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Rekaman Pengujian"
                    title={`${record.sample.sample_code} · ${record.method.code}`}
                    description={`${record.method.name}${record.method.revision ? ` · ${record.method.revision}` : ''}`}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            {(record.can_verify || record.can_approve) && (
                                <Button asChild size="sm">
                                    <Link href={verificationUrl}>
                                        <ShieldCheck className="size-4" />
                                        Verifikasi Hasil Uji
                                    </Link>
                                </Button>
                            )}
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/rekaman-pengujian">
                                    <ArrowLeft className="size-4" /> Daftar
                                    Rekaman
                                </Link>
                            </Button>
                            <Button asChild size="sm" variant="outline">
                                <Link href={record.sample.url}>
                                    Permohonan {record.sample.request_number}
                                </Link>
                            </Button>
                        </div>
                    }
                />
                <SectionCard
                    title="Identitas Pengujian"
                    actions={
                        <StatusBadge
                            value={record.status}
                            label={record.status_label}
                        />
                    }
                >
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Sampel
                            </p>
                            <p className="mt-1 font-semibold">
                                {record.sample.sample_name}
                            </p>
                            <p className="text-xs">
                                {record.sample.sample_code}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Pemohon
                            </p>
                            <p className="mt-1 text-sm">
                                {record.sample.customer_name}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Metode
                            </p>
                            <p className="mt-1 text-sm font-medium">
                                {record.method.name}
                            </p>
                            <p className="text-xs">
                                {record.method.code}
                                {record.method.revision
                                    ? ` · ${record.method.revision}`
                                    : ''}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Analis / Tanggal
                            </p>
                            <p className="mt-1 text-sm">
                                {record.analyst_name || 'Belum ditugaskan'}
                            </p>
                            <p className="text-xs">{date(record.tested_on)}</p>
                        </div>
                    </div>
                    {record.method.description && (
                        <p className="mt-4 text-sm whitespace-pre-wrap text-muted-foreground">
                            {record.method.description}
                        </p>
                    )}
                </SectionCard>

                {record.can_edit && (
                    <SectionCard
                        title="Pencatatan Hasil"
                        subtitle="Simpan hasil aktual, perhitungan, peralatan, dan lot reagen yang benar-benar digunakan."
                    >
                        <form onSubmit={submitResults} className="space-y-5">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field
                                    label="Analis"
                                    required
                                    error={form.errors.analyst_personnel_id}
                                >
                                    <NativeSelect
                                        value={form.data.analyst_personnel_id}
                                        onChange={(event) =>
                                            form.setData(
                                                'analyst_personnel_id',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {analysts.map((person) => (
                                            <option
                                                key={person.id}
                                                value={person.id}
                                            >
                                                {person.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </Field>
                                <Field
                                    label="Tanggal Pengujian"
                                    required
                                    error={form.errors.tested_on}
                                >
                                    <DatePicker
                                        
                                        className={inputClass}
                                        value={form.data.tested_on}
                                        onChange={(event) =>
                                            form.setData(
                                                'tested_on',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                            </div>
                            <div className="space-y-3">
                                <div className="flex items-center justify-between gap-2">
                                    <div>
                                        <h3 className="text-sm font-semibold">
                                            Parameter dan Hasil
                                        </h3>
                                        <p className="text-xs text-muted-foreground">
                                            Catat setiap parameter, nilai,
                                            satuan, dan perhitungan secara
                                            terpisah.
                                        </p>
                                    </div>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            form.setData('results', [
                                                ...form.data.results,
                                                emptyResult(),
                                            ])
                                        }
                                    >
                                        <Plus className="size-4" /> Parameter
                                    </Button>
                                </div>
                                {form.data.results.map((result, index) => (
                                    <div
                                        key={index}
                                        className="grid gap-3 rounded-md border p-3 md:grid-cols-2 xl:grid-cols-[1fr_1fr_140px_1.5fr_auto]"
                                    >
                                        <Field
                                            label="Parameter"
                                            required
                                            error={
                                                (
                                                    form.errors as Record<
                                                        string,
                                                        string
                                                    >
                                                )[
                                                    `results.${index}.parameter_name`
                                                ]
                                            }
                                        >
                                            <input
                                                className={inputClass}
                                                value={result.parameter_name}
                                                onChange={(event) =>
                                                    updateResult(
                                                        index,
                                                        'parameter_name',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Hasil"
                                            required
                                            error={
                                                (
                                                    form.errors as Record<
                                                        string,
                                                        string
                                                    >
                                                )[
                                                    `results.${index}.result_value`
                                                ]
                                            }
                                        >
                                            <input
                                                className={inputClass}
                                                value={result.result_value}
                                                onChange={(event) =>
                                                    updateResult(
                                                        index,
                                                        'result_value',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label={t('common.unit')}
                                            error={
                                                (
                                                    form.errors as Record<
                                                        string,
                                                        string
                                                    >
                                                )[`results.${index}.unit`]
                                            }
                                        >
                                            <input
                                                className={inputClass}
                                                value={result.unit}
                                                onChange={(event) =>
                                                    updateResult(
                                                        index,
                                                        'unit',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Perhitungan / Rumus"
                                            error={
                                                (
                                                    form.errors as Record<
                                                        string,
                                                        string
                                                    >
                                                )[
                                                    `results.${index}.calculation`
                                                ]
                                            }
                                        >
                                            <input
                                                className={inputClass}
                                                value={result.calculation}
                                                onChange={(event) =>
                                                    updateResult(
                                                        index,
                                                        'calculation',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Button
                                            type="button"
                                            size="icon"
                                            variant="ghost"
                                            aria-label="Hapus parameter"
                                            disabled={
                                                form.data.results.length === 1
                                            }
                                            onClick={() =>
                                                form.setData(
                                                    'results',
                                                    form.data.results.filter(
                                                        (_, row) =>
                                                            row !== index,
                                                    ),
                                                )
                                            }
                                        >
                                            <Trash2 className="size-4" />
                                        </Button>
                                    </div>
                                ))}
                                {form.errors.results && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.results}
                                    </p>
                                )}
                            </div>
                            <div className="grid gap-5 lg:grid-cols-2">
                                <div className="space-y-2">
                                    <h3 className="text-sm font-semibold">
                                        Peralatan
                                    </h3>
                                    {equipmentOptions.length === 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            Belum ada peralatan aktif.
                                        </p>
                                    )}
                                    {equipmentOptions.map((equipment) => {
                                        const id = String(equipment.id);
                                        const checked =
                                            form.data.equipment_ids.includes(
                                                id,
                                            );
                                        return (
                                            <label
                                                key={equipment.id}
                                                className="flex items-start gap-2 rounded-md border p-3 text-sm"
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={checked}
                                                    onChange={(event) => {
                                                        form.setData(
                                                            'equipment_ids',
                                                            event.target.checked
                                                                ? [
                                                                      ...form
                                                                          .data
                                                                          .equipment_ids,
                                                                      id,
                                                                  ]
                                                                : form.data.equipment_ids.filter(
                                                                      (value) =>
                                                                          value !==
                                                                          id,
                                                                  ),
                                                        );
                                                    }}
                                                />
                                                <span className="flex-1">
                                                    {equipment.name}
                                                    <span className="block text-xs text-muted-foreground">
                                                        {equipment.code} ·
                                                        Kalibrasi berikutnya:{' '}
                                                        {date(
                                                            equipment.next_calibration_on,
                                                        )}{' '}
                                                        · Kelayakan:{' '}
                                                        {equipment.suitability_status ===
                                                        'layak'
                                                            ? 'Layak'
                                                            : 'Belum dievaluasi'}
                                                    </span>
                                                    {checked && (
                                                        <input
                                                            className={`${inputClass} mt-2`}
                                                            placeholder="Catatan penggunaan (opsional)"
                                                            value={
                                                                form.data
                                                                    .equipment_notes[
                                                                    id
                                                                ] || ''
                                                            }
                                                            onChange={(event) =>
                                                                form.setData(
                                                                    'equipment_notes',
                                                                    {
                                                                        ...form
                                                                            .data
                                                                            .equipment_notes,
                                                                        [id]: event
                                                                            .target
                                                                            .value,
                                                                    },
                                                                )
                                                            }
                                                        />
                                                    )}
                                                </span>
                                            </label>
                                        );
                                    })}
                                    {form.errors.equipment_ids && (
                                        <p className="text-sm text-destructive">
                                            {form.errors.equipment_ids}
                                        </p>
                                    )}
                                </div>
                                <div className="space-y-2">
                                    <h3 className="text-sm font-semibold">
                                        Bahan / Reagen
                                    </h3>
                                    {form.data.reagents.length === 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            Tidak ada reagen direncanakan pada
                                            permohonan ini.
                                        </p>
                                    )}
                                    {form.data.reagents.map(
                                        (reagent, index) => (
                                            <div
                                                key={reagent.reagent_id}
                                                className="rounded-md border p-3"
                                            >
                                                <label className="flex items-start gap-2 text-sm font-medium">
                                                    <input
                                                        type="checkbox"
                                                        checked={reagent.used}
                                                        onChange={(event) =>
                                                            updateReagent(
                                                                index,
                                                                'used',
                                                                event.target
                                                                    .checked,
                                                            )
                                                        }
                                                    />
                                                    <span>
                                                        {reagent.name}
                                                        <span className="block text-xs font-normal text-muted-foreground">
                                                            {reagent.code}
                                                            {reagent.specification
                                                                ? ` · ${reagent.specification}`
                                                                : ''}
                                                        </span>
                                                    </span>
                                                </label>
                                                {reagent.used && (
                                                    <div className="mt-3 grid gap-3 sm:grid-cols-3">
                                                        <Field
                                                            label="Nomor Lot"
                                                            required
                                                            error={
                                                                (
                                                                    form.errors as Record<
                                                                        string,
                                                                        string
                                                                    >
                                                                )[
                                                                    `reagents.${index}.lot_number`
                                                                ]
                                                            }
                                                        >
                                                            <input
                                                                className={
                                                                    inputClass
                                                                }
                                                                value={
                                                                    reagent.lot_number
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    updateReagent(
                                                                        index,
                                                                        'lot_number',
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                        </Field>
                                                        <Field
                                                            label="Jumlah"
                                                            required
                                                            error={
                                                                (
                                                                    form.errors as Record<
                                                                        string,
                                                                        string
                                                                    >
                                                                )[
                                                                    `reagents.${index}.quantity_used`
                                                                ]
                                                            }
                                                        >
                                                            <input
                                                                type="number"
                                                                step="0.0001"
                                                                min="0.0001"
                                                                className={
                                                                    inputClass
                                                                }
                                                                value={
                                                                    reagent.quantity_used
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    updateReagent(
                                                                        index,
                                                                        'quantity_used',
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                        </Field>
                                                        <Field
                                                            label={t('common.unit')}
                                                            required
                                                            error={
                                                                (
                                                                    form.errors as Record<
                                                                        string,
                                                                        string
                                                                    >
                                                                )[
                                                                    `reagents.${index}.unit`
                                                                ]
                                                            }
                                                        >
                                                            <input
                                                                className={
                                                                    inputClass
                                                                }
                                                                value={
                                                                    reagent.unit
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    updateReagent(
                                                                        index,
                                                                        'unit',
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                        </Field>
                                                        <Field
                                                            label="Catatan penggunaan"
                                                            error={
                                                                (
                                                                    form.errors as Record<
                                                                        string,
                                                                        string
                                                                    >
                                                                )[
                                                                    `reagents.${index}.notes`
                                                                ]
                                                            }
                                                            className="sm:col-span-3"
                                                        >
                                                            <input
                                                                className={
                                                                    inputClass
                                                                }
                                                                value={
                                                                    reagent.notes
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    updateReagent(
                                                                        index,
                                                                        'notes',
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                        </Field>
                                                    </div>
                                                )}
                                            </div>
                                        ),
                                    )}
                                    {form.errors.reagents && (
                                        <p className="text-sm text-destructive">
                                            {form.errors.reagents}
                                        </p>
                                    )}
                                </div>
                            </div>
                            <Field
                                label="Catatan Teknis"
                                error={form.errors.technical_notes}
                            >
                                <NativeTextarea
                                    rows={3}
                                    value={form.data.technical_notes}
                                    onChange={(event) =>
                                        form.setData(
                                            'technical_notes',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <div className="flex justify-end">
                                <Button disabled={form.processing}>
                                    <Save className="size-4" />
                                    {form.processing
                                        ? 'Menyimpan...'
                                        : 'Simpan & Ajukan Verifikasi'}
                                </Button>
                            </div>
                        </form>
                    </SectionCard>
                )}

                <SectionCard
                    title="Pengesahan"
                    subtitle="Jejak verifikasi dan persetujuan pada rekaman ini."
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="rounded-md border p-3">
                            <p className="text-xs text-muted-foreground">
                                Verifikasi
                            </p>
                            <p className="mt-1 text-sm font-medium">
                                {record.verified_by_name ||
                                    'Belum diverifikasi'}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {record.verified_at
                                    ? new Date(
                                          record.verified_at,
                                      ).toLocaleString('id-ID')
                                    : ''}
                            </p>
                            {record.verification_notes && (
                                <p className="mt-2 text-sm whitespace-pre-wrap">
                                    {record.verification_notes}
                                </p>
                            )}
                        </div>
                        <div className="rounded-md border p-3">
                            <p className="text-xs text-muted-foreground">
                                Persetujuan
                            </p>
                            <p className="mt-1 text-sm font-medium">
                                {record.approved_by_name || 'Belum disetujui'}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {record.approved_at
                                    ? new Date(
                                          record.approved_at,
                                      ).toLocaleString('id-ID')
                                    : ''}
                            </p>
                            {record.approval_notes && (
                                <p className="mt-2 text-sm whitespace-pre-wrap">
                                    {record.approval_notes}
                                </p>
                            )}
                        </div>
                    </div>
                </SectionCard>

                <SectionCard
                    title="Arsip Lembar Kerja Analis"
                    subtitle="Unggah lembar kerja hasil pengujian dalam format PDF. Versi baru menambah arsip, bukan menimpa berkas lama."
                >
                    <div className="space-y-4">
                        {record.can_archive && (
                            <form
                                onSubmit={submitArchive}
                                className="grid gap-4 rounded-lg border border-emerald-200 bg-emerald-50/50 p-4 md:grid-cols-[minmax(220px,1fr)_minmax(220px,1fr)_auto] md:items-end"
                            >
                                <Field
                                    label="Berkas PDF"
                                    required
                                    error={archiveForm.errors.pdf_file}
                                    hint="Maksimal 10 MB"
                                >
                                    <input
                                        type="file"
                                        accept="application/pdf,.pdf"
                                        className={inputClass}
                                        onChange={(event) =>
                                            archiveForm.setData(
                                                'pdf_file',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Catatan Arsip"
                                    error={archiveForm.errors.notes}
                                >
                                    <input
                                        className={inputClass}
                                        placeholder="Mis. lembar kerja yang telah ditandatangani"
                                        value={archiveForm.data.notes}
                                        onChange={(event) =>
                                            archiveForm.setData(
                                                'notes',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Button
                                    type="submit"
                                    disabled={archiveForm.processing}
                                    data-test="upload-worksheet"
                                >
                                    <Upload className="size-4" /> Unggah Arsip
                                </Button>
                            </form>
                        )}
                        {record.archives.length > 0 ? (
                            <div className="divide-y rounded-lg border">
                                {record.archives.map((archive) => (
                                    <div
                                        key={archive.id}
                                        className="flex flex-wrap items-center gap-3 p-3"
                                    >
                                        <div className="min-w-48 flex-1">
                                            <p className="text-sm font-medium">
                                                {archive.original_name}{' '}
                                                <span className="text-xs text-muted-foreground">
                                                    · Versi {archive.version}
                                                </span>
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {archive.uploaded_by_name ||
                                                    'Sistem'}{' '}
                                                ·{' '}
                                                {dateTime(archive.uploaded_at)}{' '}
                                                ·{' '}
                                                {(
                                                    archive.file_size / 1024
                                                ).toFixed(0)}{' '}
                                                KB
                                            </p>
                                            {archive.notes && (
                                                <p className="mt-1 text-xs">
                                                    {archive.notes}
                                                </p>
                                            )}
                                        </div>
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                        >
                                            <a href={archive.download_url}>
                                                <Download className="size-4" />{' '}
                                                Unduh
                                            </a>
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                Belum ada lembar kerja yang diarsipkan untuk
                                rekaman ini.
                            </p>
                        )}
                    </div>
                </SectionCard>

                <SectionCard
                    title="Riwayat Perubahan"
                    subtitle={`${events.length} aktivitas tercatat`}
                >
                    <div className="space-y-3">
                        {events.map((event) => (
                            <details
                                key={event.id}
                                className="rounded-md border p-3"
                            >
                                <summary className="cursor-pointer">
                                    <span className="font-medium">
                                        {event.action}
                                    </span>
                                    <span className="ml-2 text-xs text-muted-foreground">
                                        {event.personnel_name ||
                                            event.user_name ||
                                            'Sistem'}{' '}
                                        ·{' '}
                                        {event.created_at
                                            ? new Date(
                                                  event.created_at,
                                              ).toLocaleString('id-ID')
                                            : '—'}
                                    </span>
                                    {event.description && (
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {event.description}
                                        </p>
                                    )}
                                </summary>
                                {(event.old_values || event.new_values) && (
                                    <div className="mt-3 grid gap-3 border-t pt-3 md:grid-cols-2">
                                        {event.old_values && (
                                            <div>
                                                <p className="text-xs font-semibold text-muted-foreground">
                                                    Sebelum
                                                </p>
                                                <pre className="mt-1 overflow-x-auto text-xs whitespace-pre-wrap">
                                                    {JSON.stringify(
                                                        event.old_values,
                                                        null,
                                                        2,
                                                    )}
                                                </pre>
                                            </div>
                                        )}
                                        {event.new_values && (
                                            <div>
                                                <p className="text-xs font-semibold text-muted-foreground">
                                                    Sesudah
                                                </p>
                                                <pre className="mt-1 overflow-x-auto text-xs whitespace-pre-wrap">
                                                    {JSON.stringify(
                                                        event.new_values,
                                                        null,
                                                        2,
                                                    )}
                                                </pre>
                                            </div>
                                        )}
                                    </div>
                                )}
                            </details>
                        ))}
                        {events.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                Belum ada riwayat.
                            </p>
                        )}
                    </div>
                </SectionCard>
            </div>
        </>
    );
}

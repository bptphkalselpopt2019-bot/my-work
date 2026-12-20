import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ClipboardCheck, Plus, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    MasterDataReferenceBar,
    type MasterDataLink,
} from '@/components/master-data';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Person = {
    id: number;
    name: string;
    position: string;
    position_label: string;
};
type Commodity = { id: number; name: string };
type Region = {
    id: number;
    name: string;
    level: string;
    parent_id: number | null;
};
type TestParameter = {
    id: number;
    code: string;
    name: string;
    unit: string | null;
    method: string | null;
    instruction_number: string | null;
    work_form: string | null;
};
type SampleInput = {
    id?: number | null;
    sample_code?: string | null;
    sample_name: string;
    sample_type: string;
    sample_condition: string;
    sample_count: string;
    commodity_id: string;
    sampling_region_id: string;
    sampling_location_detail: string;
    parameter_ids: string[];
};
type FormData = {
    customer_name: string;
    customer_contact: string;
    customer_address: string;
    samples: SampleInput[];
    received_on: string;
    received_by_personnel_id: string;
    notes: string;
    mode: 'draft' | 'ajukan';
};
type EditableRequest = {
    id: number;
    request_number: string;
    status: string;
    status_label: string;
    customer_name: string;
    customer_contact: string | null;
    customer_address: string | null;
    received_on: string | null;
    received_by_personnel_id: number | null;
    notes: string | null;
    samples: {
        id: number;
        sample_code: string;
        sample_name: string;
        sample_type: string | null;
        sample_condition: string | null;
        sample_count: number;
        commodity_id: number | null;
        sampling_region_id: number | null;
        sampling_location_detail: string | null;
        parameter_ids: string[];
    }[];
};

const MAX_TARGET_DAYS = 15;

const emptySample = (): SampleInput => ({
    sample_name: '',
    sample_type: 'Agens Hayati',
    sample_condition: '',
    sample_count: '1',
    commodity_id: '',
    sampling_region_id: '',
    sampling_location_detail: '',
    parameter_ids: [],
});

const pad = (value: number) => String(value).padStart(2, '0');

const localDate = () => {
    const now = new Date();

    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
};

const addDays = (date: string, days: number) => {
    const parts = date.split('-').map(Number);
    if (parts.length !== 3 || parts.some(Number.isNaN)) return '';

    const value = new Date(parts[0], parts[1] - 1, parts[2]);
    value.setDate(value.getDate() + days);

    return `${value.getFullYear()}-${pad(value.getMonth() + 1)}-${pad(value.getDate())}`;
};

function SampleSection({
    title,
    subtitle,
    children,
    action,
}: {
    title: string;
    subtitle?: string;
    children: ReactNode;
    action?: ReactNode;
}) {
    return (
        <div className="rounded-lg border border-border">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-border bg-muted/30 px-4 py-3">
                <div>
                    <p className="text-sm font-semibold">{title}</p>
                    {subtitle && (
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            {subtitle}
                        </p>
                    )}
                </div>
                {action}
            </div>
            <div className="p-4">{children}</div>
        </div>
    );
}

export default function TestRequestCreate({
    personnel,
    commodities,
    regions,
    parameters,
    testRequest,
    masterLinks = [],
    canManageMaster = false,
}: {
    personnel: Person[];
    commodities: Commodity[];
    regions: Region[];
    parameters: TestParameter[];
    testRequest?: EditableRequest;
    masterLinks?: MasterDataLink[];
    canManageMaster?: boolean;
}) {
    const { t } = useI18n();
    const isEdit = testRequest !== undefined;
    const receiverOptions = personnel.filter(
        (person) => person.position === 'pelayanan_konsumen',
    );
    const { data, setData, post, put, processing, errors } = useForm<FormData>({
        customer_name: testRequest?.customer_name ?? '',
        customer_contact: testRequest?.customer_contact ?? '',
        customer_address: testRequest?.customer_address ?? '',
        samples: testRequest
            ? testRequest.samples.map((sample) => ({
                  id: sample.id,
                  sample_code: sample.sample_code,
                  sample_name: sample.sample_name,
                  sample_type: sample.sample_type ?? '',
                  sample_condition: sample.sample_condition ?? '',
                  sample_count: String(sample.sample_count),
                  commodity_id: sample.commodity_id
                      ? String(sample.commodity_id)
                      : '',
                  sampling_region_id: sample.sampling_region_id
                      ? String(sample.sampling_region_id)
                      : '',
                  sampling_location_detail:
                      sample.sampling_location_detail ?? '',
                  parameter_ids: sample.parameter_ids,
              }))
            : [emptySample()],
        received_on: testRequest?.received_on ?? localDate(),
        received_by_personnel_id: testRequest?.received_by_personnel_id
            ? String(testRequest.received_by_personnel_id)
            : receiverOptions[0]
              ? String(receiverOptions[0].id)
              : '',
        notes: testRequest?.notes ?? '',
        mode: isEdit ? 'draft' : 'ajukan',
    });
    const errorsByPath = errors as Record<string, string | undefined>;
    const regionsById = new Map(regions.map((region) => [region.id, region]));
    const regionLabel = (region: Region) => {
        const path = [region.name];
        let parentId = region.parent_id;

        while (parentId !== null) {
            const parent = regionsById.get(parentId);
            if (!parent) break;
            path.unshift(parent.name);
            parentId = parent.parent_id;
        }

        return path.join(' · ');
    };
    const targetCompletion = addDays(data.received_on, MAX_TARGET_DAYS);

    const setSample = (
        index: number,
        key: keyof SampleInput,
        value: string,
    ) => {
        const samples = [...data.samples];
        const sample = samples[index];
        if (!sample) return;
        samples[index] = { ...sample, [key]: value };
        setData('samples', samples);
    };

    const toggleSampleParameter = (
        index: number,
        parameterId: number,
        checked: boolean,
    ) => {
        const samples = [...data.samples];
        const sample = samples[index];
        if (!sample) return;

        samples[index] = {
            ...sample,
            parameter_ids: checked
                ? [...sample.parameter_ids, String(parameterId)]
                : sample.parameter_ids.filter(
                      (value) => value !== String(parameterId),
                  ),
        };
        setData('samples', samples);
    };

    const submit = (
        event: { preventDefault: () => void },
        mode: 'draft' | 'ajukan',
    ) => {
        event.preventDefault();
        if (isEdit && testRequest) {
            put(`/iso-17025/permohonan-pengujian/${testRequest.id}`);

            return;
        }
        setData('mode', mode);
        post('/iso-17025/permohonan-pengujian');
    };

    return (
        <>
            <Head
                title={
                    isEdit && testRequest
                        ? `Ubah ${testRequest.request_number}`
                        : 'Registrasi Sampel Laboratorium'
                }
            />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Laboratorium ISO 17025"
                    title={isEdit ? 'Ubah Permohonan' : 'Registrasi Sampel'}
                    description={
                        isEdit && testRequest
                            ? `Perbarui ${testRequest.request_number} (${testRequest.status_label}) sebelum diajukan. Perubahan tidak memindahkan tahap permohonan.`
                            : 'Catat pemohon dan sampel yang diterima. Kode sampel, target selesai, dan metode uji ditentukan sistem dari data parameter yang dipilih.'
                    }
                    actions={
                        <Button asChild variant="outline" size="sm">
                            <Link
                                href={
                                    isEdit && testRequest
                                        ? `/iso-17025/permohonan-pengujian/${testRequest.id}`
                                        : '/iso-17025/permohonan-pengujian'
                                }
                            >
                                <ArrowLeft className="size-4" />
                                {isEdit ? 'Kembali ke Permohonan' : 'Daftar Permohonan'}
                            </Link>
                        </Button>
                    }
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                <form
                    onSubmit={(event) => submit(event, 'ajukan')}
                    className="space-y-5"
                >
                    <SectionCard
                        title="Data Pemohon dan Penerimaan"
                        subtitle="Berlaku untuk seluruh sampel dalam satu permohonan."
                    >
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Nama Pemohon"
                                required
                                error={errors.customer_name}
                            >
                                <input
                                    required
                                    value={data.customer_name}
                                    onChange={(event) =>
                                        setData('customer_name', event.target.value)
                                    }
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Kontak Pemohon"
                                error={errors.customer_contact}
                            >
                                <input
                                    value={data.customer_contact}
                                    onChange={(event) =>
                                        setData('customer_contact', event.target.value)
                                    }
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Alamat Pemohon"
                                error={errors.customer_address}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    rows={2}
                                    value={data.customer_address}
                                    onChange={(event) =>
                                        setData('customer_address', event.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Tanggal Penerimaan"
                                required
                                error={errors.received_on}
                                hint="Menjadi dasar perhitungan target penyelesaian."
                            >
                                <DatePicker
                                    
                                    required
                                    value={data.received_on}
                                    onChange={(event) =>
                                        setData('received_on', event.target.value)
                                    }
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Target Selesai"
                                hint={`Otomatis maksimal ${MAX_TARGET_DAYS} hari sejak penerimaan sampel.`}
                            >
                                <DatePicker
                                    
                                    value={targetCompletion}
                                    readOnly
                                    disabled
                                    className={`${inputClass} bg-muted`}
                                />
                            </Field>
                            <Field
                                label="Penanggung Jawab Penerimaan"
                                required
                                error={errors.received_by_personnel_id}
                            >
                                <NativeSelect
                                    value={data.received_by_personnel_id}
                                    required
                                    onChange={(event) =>
                                        setData(
                                            'received_by_personnel_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">
                                        Pilih petugas penerima
                                    </option>
                                    {receiverOptions.map((person) => (
                                        <option key={person.id} value={person.id}>
                                            {person.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                        </div>
                    </SectionCard>

                    <SectionCard
                        title="Registrasi Sampel dan Parameter Pengujian"
                        subtitle="Setiap sampel memiliki kode unik otomatis dan pilihan parameter yang akan diuji."
                    >
                        <div className="space-y-4">
                            {data.samples.map((sample, index) => (
                                <SampleSection
                                    key={index}
                                    title={`Sampel ${index + 1}`}
                                    subtitle="Identitas sampel dan parameter yang diminta pelanggan."
                                    action={
                                        data.samples.length > 1 ? (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                onClick={() =>
                                                    setData(
                                                        'samples',
                                                        data.samples.filter(
                                                            (_, row) => row !== index,
                                                        ),
                                                    )
                                                }
                                            >
                                                <Trash2 className="size-4" />{t('common.delete')}</Button>
                                        ) : undefined
                                    }
                                >
                                    <div className="space-y-4">
                                        <div className="grid gap-4 md:grid-cols-2">
                                            <Field
                                                label="Nama / Identitas Sampel"
                                                required
                                                error={
                                                    errorsByPath[
                                                        `samples.${index}.sample_name`
                                                    ]
                                                }
                                            >
                                                <input
                                                    required
                                                    value={sample.sample_name}
                                                    onChange={(event) =>
                                                        setSample(
                                                            index,
                                                            'sample_name',
                                                            event.target.value,
                                                        )
                                                    }
                                                    className={inputClass}
                                                />
                                            </Field>
                                            <Field
                                                label="Kode Sampel"
                                                hint="Dibuat otomatis oleh sistem sebagai kode unik."
                                            >
                                                <input
                                                    value={
                                                        sample.sample_code ??
                                                        'Otomatis dari sistem'
                                                    }
                                                    readOnly
                                                    disabled
                                                    className={`${inputClass} bg-muted`}
                                                />
                                            </Field>
                                            <Field
                                                label="Jenis Sampel"
                                                required
                                                error={
                                                    errorsByPath[
                                                        `samples.${index}.sample_type`
                                                    ]
                                                }
                                            >
                                                <input
                                                    required
                                                    value={sample.sample_type}
                                                    onChange={(event) =>
                                                        setSample(
                                                            index,
                                                            'sample_type',
                                                            event.target.value,
                                                        )
                                                    }
                                                    className={inputClass}
                                                />
                                            </Field>
                                            <Field
                                                label="Jumlah Unit"
                                                required
                                                error={
                                                    errorsByPath[
                                                        `samples.${index}.sample_count`
                                                    ]
                                                }
                                            >
                                                <input
                                                    type="number"
                                                    min="1"
                                                    max="1000"
                                                    required
                                                    value={sample.sample_count}
                                                    onChange={(event) =>
                                                        setSample(
                                                            index,
                                                            'sample_count',
                                                            event.target.value,
                                                        )
                                                    }
                                                    className={inputClass}
                                                />
                                            </Field>
                                            <Field
                                                label="Kondisi Sampel"
                                                error={
                                                    errorsByPath[
                                                        `samples.${index}.sample_condition`
                                                    ]
                                                }
                                            >
                                                <input
                                                    value={sample.sample_condition}
                                                    onChange={(event) =>
                                                        setSample(
                                                            index,
                                                            'sample_condition',
                                                            event.target.value,
                                                        )
                                                    }
                                                    className={inputClass}
                                                />
                                            </Field>
                                            <Field
                                                label="Komoditas (Opsional)"
                                                error={
                                                    errorsByPath[
                                                        `samples.${index}.commodity_id`
                                                    ]
                                                }
                                            >
                                                <NativeSelect
                                                    value={sample.commodity_id}
                                                    onChange={(event) =>
                                                        setSample(
                                                            index,
                                                            'commodity_id',
                                                            event.target.value,
                                                        )
                                                    }
                                                >
                                                    <option value="">
                                                        Tanpa komoditas
                                                    </option>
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
                                            <Field
                                                label="Lokasi Pengambilan (Opsional)"
                                                error={
                                                    errorsByPath[
                                                        `samples.${index}.sampling_region_id`
                                                    ]
                                                }
                                            >
                                                <NativeSelect
                                                    value={sample.sampling_region_id}
                                                    onChange={(event) =>
                                                        setSample(
                                                            index,
                                                            'sampling_region_id',
                                                            event.target.value,
                                                        )
                                                    }
                                                >
                                                    <option value="">
                                                        Tanpa wilayah
                                                    </option>
                                                    {regions.map((region) => (
                                                        <option
                                                            key={region.id}
                                                            value={region.id}
                                                        >
                                                            {regionLabel(region)}
                                                        </option>
                                                    ))}
                                                </NativeSelect>
                                            </Field>
                                            <Field
                                                label="Detail Lokasi (Opsional)"
                                                error={
                                                    errorsByPath[
                                                        `samples.${index}.sampling_location_detail`
                                                    ]
                                                }
                                            >
                                                <input
                                                    value={
                                                        sample.sampling_location_detail
                                                    }
                                                    onChange={(event) =>
                                                        setSample(
                                                            index,
                                                            'sampling_location_detail',
                                                            event.target.value,
                                                        )
                                                    }
                                                    className={inputClass}
                                                    placeholder="Dusun, lahan, atau titik pengambilan"
                                                />
                                            </Field>
                                        </div>

                                        <div className="rounded-lg border border-emerald-200 bg-emerald-50/50 p-4 dark:border-emerald-900 dark:bg-emerald-950/20">
                                            <p className="text-sm font-semibold">
                                                Parameter yang Akan Diuji
                                            </p>
                                            <p className="mt-0.5 mb-3 text-xs text-muted-foreground">
                                                Pilih satu atau lebih parameter sesuai
                                                permintaan pada sampel ini. Metode dan
                                                bahan/reagen ditetapkan pada tahap kaji
                                                ulang.
                                            </p>
                                            {parameters.length === 0 ? (
                                                <p className="text-sm text-muted-foreground">
                                                    Belum ada parameter aktif. Koordinator
                                                    Teknis dapat menambahkannya pada menu
                                                    Parameter Pengujian.
                                                </p>
                                            ) : (
                                                <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                                    {parameters.map((parameter) => (
                                                        <label
                                                            key={parameter.id}
                                                            className="flex cursor-pointer items-start gap-2 rounded-md border border-border bg-background px-3 py-2 text-sm hover:bg-muted/50"
                                                        >
                                                            <input
                                                                type="checkbox"
                                                                className="mt-0.5"
                                                                checked={sample.parameter_ids.includes(
                                                                    String(parameter.id),
                                                                )}
                                                                onChange={(event) =>
                                                                    toggleSampleParameter(
                                                                        index,
                                                                        parameter.id,
                                                                        event.target
                                                                            .checked,
                                                                    )
                                                                }
                                                            />
                                                            <span>
                                                                <span className="font-medium">
                                                                    {parameter.code} —{' '}
                                                                    {parameter.name}
                                                                </span>
                                                                <span className="block text-xs text-muted-foreground">
                                                                    {[
                                                                        parameter.unit,
                                                                        parameter.method,
                                                                        parameter.instruction_number,
                                                                    ]
                                                                        .filter(Boolean)
                                                                        .join(' · ') ||
                                                                        'Tanpa spesifikasi tambahan'}
                                                                </span>
                                                            </span>
                                                        </label>
                                                    ))}
                                                </div>
                                            )}
                                            {errorsByPath[
                                                `samples.${index}.parameter_ids`
                                            ] && (
                                                <p className="mt-2 text-xs text-destructive">
                                                    {
                                                        errorsByPath[
                                                            `samples.${index}.parameter_ids`
                                                        ]
                                                    }
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                </SampleSection>
                            ))}

                            {errors.samples && (
                                <p className="text-sm text-destructive">
                                    {errors.samples}
                                </p>
                            )}

                            <Button
                                type="button"
                                variant="outline"
                                onClick={() =>
                                    setData('samples', [
                                        ...data.samples,
                                        emptySample(),
                                    ])
                                }
                            >
                                <Plus className="size-4" /> Tambah Sampel
                            </Button>
                        </div>
                    </SectionCard>

                    <SectionCard title="Catatan Permohonan">
                        <Field label="Catatan" error={errors.notes}>
                            <NativeTextarea
                                rows={3}
                                value={data.notes}
                                onChange={(event) =>
                                    setData('notes', event.target.value)
                                }
                            />
                        </Field>
                    </SectionCard>

                    <div className="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() =>
                                router.visit(
                                    isEdit && testRequest
                                        ? `/iso-17025/permohonan-pengujian/${testRequest.id}`
                                        : '/iso-17025/permohonan-pengujian',
                                )
                            }
                        >{t('common.cancel')}</Button>
                        {isEdit ? (
                            <Button type="submit" disabled={processing}>
                                <ClipboardCheck className="size-4" />
                                {processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Perubahan'}
                            </Button>
                        ) : (
                            <>
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={processing}
                                    onClick={(event) => submit(event, 'draft')}
                                >
                                    Simpan Draft
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    <ClipboardCheck className="size-4" />
                                    {processing
                                        ? 'Menyimpan...'
                                        : 'Ajukan Permohonan'}
                                </Button>
                            </>
                        )}
                    </div>
                </form>
            </div>
        </>
    );
}

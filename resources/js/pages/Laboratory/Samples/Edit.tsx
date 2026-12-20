import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import type { FormEvent } from 'react';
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
type Person = { id: number; name: string };
type Commodity = { id: number; name: string };
type Region = {
    id: number;
    name: string;
    level: string;
    parent_id: number | null;
};
type Sample = {
    id: number;
    sample_code: string;
    sample_name: string;
    sample_type: string | null;
    sample_condition: string | null;
    sample_count: number;
    commodity_id: number | null;
    sampling_region_id: number | null;
    sampling_location_detail: string | null;
};
type RequestData = {
    id: number;
    request_number: string;
    customer_name: string;
    customer_contact: string | null;
    customer_address: string | null;
    received_on: string | null;
    received_by_personnel_id: number | null;
    target_completion_on: string | null;
    test_parameters: string | null;
    notes: string | null;
};
type FormData = {
    customer_name: string;
    customer_contact: string;
    customer_address: string;
    received_on: string;
    received_by_personnel_id: string;
    target_completion_on: string;
    test_parameters: string;
    notes: string;
    sample_name: string;
    sample_type: string;
    sample_condition: string;
    sample_count: string;
    commodity_id: string;
    sampling_region_id: string;
    sampling_location_detail: string;
};

export default function SampleEdit({
    sample,
    testRequest,
    personnel,
    commodities,
    regions,
}: {
    sample: Sample;
    testRequest: RequestData;
    personnel: Person[];
    commodities: Commodity[];
    regions: Region[];
}) {
    const { t } = useI18n();
    const { data, setData, patch, processing, errors } = useForm<FormData>({
        customer_name: testRequest.customer_name,
        customer_contact: testRequest.customer_contact || '',
        customer_address: testRequest.customer_address || '',
        received_on: testRequest.received_on || '',
        received_by_personnel_id: String(
            testRequest.received_by_personnel_id || '',
        ),
        target_completion_on: testRequest.target_completion_on || '',
        test_parameters: testRequest.test_parameters || '',
        notes: testRequest.notes || '',
        sample_name: sample.sample_name,
        sample_type: sample.sample_type || '',
        sample_condition: sample.sample_condition || '',
        sample_count: String(sample.sample_count),
        commodity_id: String(sample.commodity_id || ''),
        sampling_region_id: String(sample.sampling_region_id || ''),
        sampling_location_detail: sample.sampling_location_detail || '',
    });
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

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        patch(`/iso-17025/sampel/${sample.id}`);
    };

    return (
        <>
            <Head title={`Edit Sampel ${sample.sample_code}`} />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pengelolaan Sampel"
                    title={`Edit ${sample.sample_code}`}
                    description="Data dapat diperbarui sampai permohonan memasuki tahap kaji ulang."
                    actions={
                        <Button asChild size="sm" variant="outline">
                            <Link href={`/iso-17025/sampel/${sample.id}`}>
                                <ArrowLeft className="size-4" /> Kembali ke
                                Detail
                            </Link>
                        </Button>
                    }
                />
                <form onSubmit={submit} className="space-y-5">
                    <SectionCard
                        title="Data Pemohon dan Permohonan"
                        subtitle={`Nomor ${testRequest.request_number}. Perubahan di bagian ini berlaku untuk seluruh sampel dalam permohonan.`}
                    >
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Nama Pemohon"
                                required
                                error={errors.customer_name}
                            >
                                <input
                                    required
                                    className={inputClass}
                                    value={data.customer_name}
                                    onChange={(event) =>
                                        setData(
                                            'customer_name',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Kontak Pemohon"
                                error={errors.customer_contact}
                            >
                                <input
                                    className={inputClass}
                                    value={data.customer_contact}
                                    onChange={(event) =>
                                        setData(
                                            'customer_contact',
                                            event.target.value,
                                        )
                                    }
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
                                        setData(
                                            'customer_address',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Tanggal Penerimaan"
                                required
                                error={errors.received_on}
                            >
                                <DatePicker
                                    
                                    required
                                    className={inputClass}
                                    value={data.received_on}
                                    onChange={(event) =>
                                        setData(
                                            'received_on',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Target Penyelesaian"
                                error={errors.target_completion_on}
                            >
                                <DatePicker
                                    
                                    className={inputClass}
                                    value={data.target_completion_on}
                                    onChange={(event) =>
                                        setData(
                                            'target_completion_on',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Penanggung Jawab Penerimaan"
                                required
                                error={errors.received_by_personnel_id}
                            >
                                <NativeSelect
                                    value={data.received_by_personnel_id}
                                    onChange={(event) =>
                                        setData(
                                            'received_by_personnel_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">Pilih petugas</option>
                                    {personnel.map((person) => (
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
                                label="Catatan / parameter umum"
                                error={errors.test_parameters}
                            >
                                <NativeTextarea
                                    rows={2}
                                    value={data.test_parameters}
                                    onChange={(event) =>
                                        setData(
                                            'test_parameters',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Catatan Permohonan"
                                error={errors.notes}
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
                        title="Data Sampel"
                        subtitle="Kode sampel tidak dapat diubah agar ketertelusuran tetap terjaga."
                    >
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Nama / Identitas Sampel"
                                required
                                error={errors.sample_name}
                            >
                                <input
                                    required
                                    className={inputClass}
                                    value={data.sample_name}
                                    onChange={(event) =>
                                        setData(
                                            'sample_name',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Jenis Sampel"
                                required
                                error={errors.sample_type}
                            >
                                <input
                                    required
                                    className={inputClass}
                                    value={data.sample_type}
                                    onChange={(event) =>
                                        setData(
                                            'sample_type',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Komoditas"
                                required
                                error={errors.commodity_id}
                            >
                                <NativeSelect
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
                            <Field
                                label="Lokasi Pengambilan (Wilayah)"
                                required
                                error={errors.sampling_region_id}
                            >
                                <NativeSelect
                                    value={data.sampling_region_id}
                                    onChange={(event) =>
                                        setData(
                                            'sampling_region_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">Pilih wilayah</option>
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
                                label="Detail Lokasi Pengambilan"
                                error={errors.sampling_location_detail}
                            >
                                <input
                                    className={inputClass}
                                    value={data.sampling_location_detail}
                                    onChange={(event) =>
                                        setData(
                                            'sampling_location_detail',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Kondisi Sampel"
                                error={errors.sample_condition}
                            >
                                <input
                                    className={inputClass}
                                    value={data.sample_condition}
                                    onChange={(event) =>
                                        setData(
                                            'sample_condition',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Jumlah Unit"
                                required
                                error={errors.sample_count}
                            >
                                <input
                                    type="number"
                                    min="1"
                                    max="1000"
                                    required
                                    className={inputClass}
                                    value={data.sample_count}
                                    onChange={(event) =>
                                        setData(
                                            'sample_count',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </div>
                    </SectionCard>
                    <div className="flex justify-end">
                        <Button disabled={processing}>
                            <Save className="size-4" />
                            {processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

import { Link, useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import type { FormEvent } from 'react';
import { Field, inputClass, NativeSelect } from '@/components/sim/form';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';

export type Analyst = { id: number; name: string; position: string };

export type ParameterValues = {
    id: number;
    code: string;
    name: string;
    unit: string | null;
    method: string | null;
    instruction_number: string | null;
    work_form: string | null;
    has_work_form_file: boolean;
    work_form_download_url: string | null;
    default_analyst_personnel_id: number | null;
    is_active: boolean;
};

type FormState = {
    code: string;
    name: string;
    unit: string;
    method: string;
    instruction_number: string;
    work_form: string;
    work_form_file: File | null;
    default_analyst_personnel_id: string;
    is_active: boolean;
};

type Props = {
    analysts: Analyst[];
    submitUrl: string;
    method: 'post' | 'put';
    submitLabel: string;
    cancelHref: string;
    parameter?: ParameterValues;
};

export function ParameterForm({
    analysts,
    submitUrl,
    method,
    submitLabel,
    cancelHref,
    parameter,
}: Props) {
    const form = useForm<FormState>({
        code: parameter?.code ?? '',
        name: parameter?.name ?? '',
        unit: parameter?.unit ?? '',
        method: parameter?.method ?? '',
        instruction_number: parameter?.instruction_number ?? '',
        work_form: parameter?.work_form ?? '',
        work_form_file: null,
        default_analyst_personnel_id: parameter?.default_analyst_personnel_id
            ? String(parameter.default_analyst_personnel_id)
            : '',
        is_active: parameter?.is_active ?? true,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        const options = { forceFormData: true, preserveScroll: true };
        if (method === 'put') {
            form.put(submitUrl, options);
        } else {
            form.post(submitUrl, options);
        }
    };

    return (
        <SectionCard
            title="Spesifikasi Parameter"
            subtitle="Formulir kerja PDF dapat diunggah agar analis mengunduhnya langsung dari halaman pengujian."
        >
            <form onSubmit={submit} className="space-y-4">
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <Field label="Kode Parameter" required error={form.errors.code}>
                        <input
                            className={inputClass}
                            value={form.data.code}
                            onChange={(event) => form.setData('code', event.target.value)}
                            placeholder="Mis. PARAM-01"
                        />
                    </Field>
                    <Field label="Nama Parameter" required error={form.errors.name}>
                        <input
                            className={inputClass}
                            value={form.data.name}
                            onChange={(event) => form.setData('name', event.target.value)}
                            placeholder="Mis. Jumlah mikroba"
                        />
                    </Field>
                    <Field label="Satuan" error={form.errors.unit}>
                        <input
                            className={inputClass}
                            value={form.data.unit}
                            onChange={(event) => form.setData('unit', event.target.value)}
                            placeholder="CFU/g"
                        />
                    </Field>
                    <Field label="Metode Uji" error={form.errors.method}>
                        <input
                            className={inputClass}
                            value={form.data.method}
                            onChange={(event) => form.setData('method', event.target.value)}
                            placeholder="SNI ..."
                        />
                    </Field>
                    <Field label="Nomor IK" error={form.errors.instruction_number}>
                        <input
                            className={inputClass}
                            value={form.data.instruction_number}
                            onChange={(event) => form.setData('instruction_number', event.target.value)}
                            placeholder="IK/LAB/..."
                        />
                    </Field>
                    <Field
                        label="Analis Utama"
                        error={form.errors.default_analyst_personnel_id}
                    >
                        <NativeSelect
                            value={form.data.default_analyst_personnel_id}
                            onChange={(event) =>
                                form.setData('default_analyst_personnel_id', event.target.value)
                            }
                        >
                            <option value="">Belum ditetapkan</option>
                            {analysts.map((analyst) => (
                                <option key={analyst.id} value={analyst.id}>
                                    {analyst.name}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Field label="Formulir Kerja" error={form.errors.work_form}>
                        <input
                            className={inputClass}
                            value={form.data.work_form}
                            onChange={(event) => form.setData('work_form', event.target.value)}
                            placeholder="Nama/formulir kerja"
                        />
                    </Field>
                    <Field
                        label="Berkas Formulir (PDF)"
                        error={form.errors.work_form_file}
                        hint="Maksimal 10 MB"
                    >
                        <input
                            type="file"
                            accept="application/pdf,.pdf"
                            className={inputClass}
                            onChange={(event) =>
                                form.setData('work_form_file', event.target.files?.[0] ?? null)
                            }
                        />
                        {parameter?.work_form_download_url && (
                            <a
                                href={parameter.work_form_download_url}
                                className="mt-1 inline-block text-xs text-emerald-700 hover:underline"
                            >
                                Formulir saat ini: {parameter.work_form || 'Unduh PDF'}
                            </a>
                        )}
                    </Field>
                    <label className="flex items-end gap-2 pb-2 text-sm">
                        <input
                            type="checkbox"
                            checked={form.data.is_active}
                            onChange={(event) => form.setData('is_active', event.target.checked)}
                        />
                        Parameter aktif
                    </label>
                </div>
                <div className="flex justify-end gap-2">
                    <Button asChild type="button" variant="outline">
                        <Link href={cancelHref}>Batal</Link>
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        <Save className="size-4" />
                        {submitLabel}
                    </Button>
                </div>
            </form>
        </SectionCard>
    );
}

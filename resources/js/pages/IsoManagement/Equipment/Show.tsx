import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Wrench } from 'lucide-react';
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
import { date } from '@/lib/format';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type History = {
    id: number;
    type: string;
    type_label: string;
    performed_on: string | null;
    performed_by_name: string | null;
    description: string;
    result: string | null;
    next_due_on: string | null;
    duration_minutes: number | null;
    created_by_name: string | null;
    created_at: string | null;
};
type Assessment = {
    id: number;
    type: string;
    type_label: string;
    performed_on: string | null;
    provider: string | null;
    certificate_number: string | null;
    certificate_url: string | null;
    result: string;
    acceptance_criteria: string;
    evaluation: string;
    evaluation_label: string;
    evaluation_notes: string;
    next_due_on: string | null;
    evaluator_name: string | null;
    evaluated_at: string | null;
    created_by_name: string | null;
};
type Equipment = {
    id: number;
    code: string;
    name: string;
    brand: string | null;
    model: string | null;
    serial_number: string | null;
    manufacturer: string | null;
    location: string | null;
    acquired_on: string | null;
    last_calibrated_on: string | null;
    next_calibration_on: string | null;
    last_interim_check_on: string | null;
    next_interim_check_on: string | null;
    status: string;
    status_label: string;
    condition: string | null;
    condition_label: string | null;
    suitability_status: string;
    suitability_status_label: string;
    suitability_evaluated_at: string | null;
    responsible_personnel_id: number | null;
    responsible_personnel_name: string | null;
    notes: string | null;
    histories: History[];
    assessments: Assessment[];
    calibration_due: boolean;
    interim_check_due: boolean;
};
type FormData = {
    type: string;
    performed_on: string;
    performed_by_personnel_id: string;
    performed_by_name: string;
    description: string;
    result: string;
    next_due_on: string;
    duration_minutes: string;
};
type AssessmentFormData = {
    type: string;
    performed_on: string;
    provider: string;
    certificate_number: string;
    certificate: File | null;
    result: string;
    acceptance_criteria: string;
    evaluation: string;
    evaluation_notes: string;
    next_due_on: string;
};
type Person = { id: number; name: string; position_label: string };

export default function EquipmentShow({
    equipment,
    historyTypes,
    assessmentTypes,
    evaluations,
    personnel,
}: {
    equipment: Equipment;
    historyTypes: Record<string, string>;
    assessmentTypes: Record<string, string>;
    evaluations: Record<string, string>;
    personnel: Person[];
}) {
    const { t } = useI18n();
    const { data, setData, post, processing, errors, reset } =
        useForm<FormData>({
            type: 'penggunaan',
            performed_on: new Date().toISOString().slice(0, 10),
            performed_by_personnel_id: '',
            performed_by_name: '',
            description: '',
            result: '',
            next_due_on: '',
            duration_minutes: '',
        });
    const assessmentForm = useForm<AssessmentFormData>({
        type: 'kalibrasi',
        performed_on: new Date().toISOString().slice(0, 10),
        provider: '',
        certificate_number: '',
        certificate: null,
        result: '',
        acceptance_criteria: '',
        evaluation: '',
        evaluation_notes: '',
        next_due_on: '',
    });
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post(`/iso-17025/peralatan/${equipment.id}/riwayat`, {
            preserveScroll: true,
            onSuccess: () =>
                reset(
                    'performed_by_name',
                    'description',
                    'result',
                    'next_due_on',
                    'duration_minutes',
                ),
        });
    };
    const submitAssessment = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        assessmentForm.post(`/iso-17025/peralatan/${equipment.id}/penilaian`, {
            preserveScroll: true,
            onSuccess: () =>
                assessmentForm.reset(
                    'provider',
                    'certificate_number',
                    'certificate',
                    'result',
                    'acceptance_criteria',
                    'evaluation',
                    'evaluation_notes',
                    'next_due_on',
                ),
        });
    };
    const item = (label: string, value: string | null) => (
        <div key={label}>
            <p className="text-xs text-muted-foreground">{label}</p>
            <p className="mt-1 text-sm font-medium">{value || '—'}</p>
        </div>
    );

    return (
        <>
            <Head title={`Peralatan ${equipment.code}`} />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Daftar Peralatan"
                    title={equipment.name}
                    description={`${equipment.code} · ${equipment.brand || 'Tanpa merek'} ${equipment.model || ''}`}
                    actions={
                        <Button asChild size="sm" variant="outline">
                            <Link href="/iso-17025/peralatan">
                                <ArrowLeft className="size-4" /> Kembali ke
                                Daftar
                            </Link>
                        </Button>
                    }
                />
                <SectionCard
                    title="Identitas Peralatan"
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <StatusBadge
                                value={equipment.status}
                                label={equipment.status_label}
                            />
                            <StatusBadge
                                value={equipment.suitability_status}
                                label={equipment.suitability_status_label}
                            />
                        </div>
                    }
                >
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {item('Kode', equipment.code)}
                        {item('Nomor Seri', equipment.serial_number)}
                        {item('Pabrikan', equipment.manufacturer)}
                        {item('Lokasi', equipment.location)}
                        {item('Tanggal Perolehan', date(equipment.acquired_on))}
                        {item('Kondisi', equipment.condition_label)}
                        {item(
                            'Penanggung Jawab',
                            equipment.responsible_personnel_name,
                        )}
                        {item(
                            'Kalibrasi Terakhir',
                            date(equipment.last_calibrated_on),
                        )}
                        {item(
                            'Kalibrasi Berikutnya',
                            date(equipment.next_calibration_on),
                        )}
                        {item(
                            'Pengecekan Antara Terakhir',
                            date(equipment.last_interim_check_on),
                        )}
                        {item(
                            'Pengecekan Antara Berikutnya',
                            date(equipment.next_interim_check_on),
                        )}
                        {item(
                            'Evaluasi Kelayakan Terakhir',
                            equipment.suitability_evaluated_at
                                ? date(
                                      equipment.suitability_evaluated_at.slice(
                                          0,
                                          10,
                                      ),
                                  )
                                : null,
                        )}
                        {item('Catatan', equipment.notes)}
                    </div>
                    {(equipment.calibration_due ||
                        equipment.interim_check_due) && (
                        <p className="mt-4 rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
                            Pengingat:{' '}
                            {equipment.calibration_due
                                ? 'jadwal kalibrasi '
                                : ''}
                            {equipment.calibration_due &&
                            equipment.interim_check_due
                                ? 'dan '
                                : ''}
                            {equipment.interim_check_due
                                ? 'jadwal pengecekan antara '
                                : ''}
                            telah jatuh tempo atau akan jatuh tempo dalam 30
                            hari.
                        </p>
                    )}
                </SectionCard>
                <SectionCard
                    title="Rekam Kalibrasi / Pengecekan Antara"
                    subtitle="Status kelayakan hanya berubah setelah hasil, kriteria penerimaan, dan evaluasi dicatat."
                >
                    <form
                        onSubmit={submitAssessment}
                        encType="multipart/form-data"
                        className="grid gap-4 md:grid-cols-2"
                    >
                        <Field
                            label="Jenis Rekaman"
                            required
                            error={assessmentForm.errors.type}
                        >
                            <NativeSelect
                                value={assessmentForm.data.type}
                                onChange={(event) =>
                                    assessmentForm.setData(
                                        'type',
                                        event.target.value,
                                    )
                                }
                            >
                                {Object.entries(assessmentTypes).map(
                                    ([key, label]) => (
                                        <option key={key} value={key}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </NativeSelect>
                        </Field>
                        <Field
                            label="Tanggal Pelaksanaan"
                            required
                            error={assessmentForm.errors.performed_on}
                        >
                            <DatePicker
                                
                                className={inputClass}
                                value={assessmentForm.data.performed_on}
                                onChange={(event) =>
                                    assessmentForm.setData(
                                        'performed_on',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        {assessmentForm.data.type === 'kalibrasi' && (
                            <>
                                <Field
                                    label="Penyedia Kalibrasi"
                                    required
                                    error={assessmentForm.errors.provider}
                                >
                                    <input
                                        className={inputClass}
                                        value={assessmentForm.data.provider}
                                        onChange={(event) =>
                                            assessmentForm.setData(
                                                'provider',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Nomor Sertifikat"
                                    error={
                                        assessmentForm.errors.certificate_number
                                    }
                                >
                                    <input
                                        className={inputClass}
                                        value={
                                            assessmentForm.data
                                                .certificate_number
                                        }
                                        onChange={(event) =>
                                            assessmentForm.setData(
                                                'certificate_number',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="File Sertifikat (PDF/JPG/PNG)"
                                    error={assessmentForm.errors.certificate}
                                >
                                    <input
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        className={inputClass}
                                        onChange={(event) =>
                                            assessmentForm.setData(
                                                'certificate',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </Field>
                            </>
                        )}
                        <Field
                            label="Jadwal Berikutnya"
                            required
                            error={assessmentForm.errors.next_due_on}
                        >
                            <DatePicker
                                
                                className={inputClass}
                                value={assessmentForm.data.next_due_on}
                                onChange={(event) =>
                                    assessmentForm.setData(
                                        'next_due_on',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Hasil Pengukuran / Pengecekan"
                            required
                            error={assessmentForm.errors.result}
                            className="md:col-span-2"
                        >
                            <NativeTextarea
                                rows={3}
                                value={assessmentForm.data.result}
                                onChange={(event) =>
                                    assessmentForm.setData(
                                        'result',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Kriteria Penerimaan"
                            required
                            error={assessmentForm.errors.acceptance_criteria}
                            className="md:col-span-2"
                        >
                            <NativeTextarea
                                rows={2}
                                value={assessmentForm.data.acceptance_criteria}
                                onChange={(event) =>
                                    assessmentForm.setData(
                                        'acceptance_criteria',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Evaluasi"
                            required
                            error={assessmentForm.errors.evaluation}
                        >
                            <NativeSelect
                                value={assessmentForm.data.evaluation}
                                onChange={(event) =>
                                    assessmentForm.setData(
                                        'evaluation',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">{t('common.selectEvaluation')}</option>
                                {Object.entries(evaluations).map(
                                    ([key, label]) => (
                                        <option key={key} value={key}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </NativeSelect>
                        </Field>
                        <Field
                            label="Catatan Evaluasi"
                            required
                            error={assessmentForm.errors.evaluation_notes}
                        >
                            <input
                                className={inputClass}
                                value={assessmentForm.data.evaluation_notes}
                                onChange={(event) =>
                                    assessmentForm.setData(
                                        'evaluation_notes',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <div className="md:col-span-2">
                            <Button disabled={assessmentForm.processing}>
                                <Plus className="size-4" />{' '}
                                {assessmentForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Rekaman dan Evaluasi'}
                            </Button>
                        </div>
                    </form>
                </SectionCard>
                <SectionCard
                    title="Riwayat Kalibrasi dan Pengecekan Antara"
                    subtitle={`${equipment.assessments.length} evaluasi tercatat`}
                >
                    {equipment.assessments.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Belum ada rekaman kalibrasi atau pengecekan antara.
                        </p>
                    ) : (
                        <ol className="space-y-4">
                            {equipment.assessments.map((assessment) => (
                                <li
                                    key={assessment.id}
                                    className="rounded-lg border p-4"
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                <strong className="text-sm">
                                                    {assessment.type_label}
                                                </strong>
                                                <StatusBadge
                                                    value={
                                                        assessment.evaluation
                                                    }
                                                    label={
                                                        assessment.evaluation_label
                                                    }
                                                />
                                            </div>
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {date(assessment.performed_on)}
                                                {assessment.provider
                                                    ? ` · ${assessment.provider}`
                                                    : ''}
                                                {assessment.certificate_number
                                                    ? ` · Sertifikat ${assessment.certificate_number}`
                                                    : ''}
                                            </p>
                                        </div>
                                        {assessment.certificate_url && (
                                            <Button
                                                asChild
                                                size="sm"
                                                variant="outline"
                                            >
                                                <a
                                                    href={
                                                        assessment.certificate_url
                                                    }
                                                >
                                                    Unduh Sertifikat
                                                </a>
                                            </Button>
                                        )}
                                    </div>
                                    <div className="mt-3 grid gap-3 text-sm md:grid-cols-2">
                                        <div>
                                            <p className="text-xs text-muted-foreground">
                                                Hasil
                                            </p>
                                            <p className="mt-1 whitespace-pre-wrap">
                                                {assessment.result}
                                            </p>
                                        </div>
                                        <div>
                                            <p className="text-xs text-muted-foreground">
                                                Kriteria Penerimaan
                                            </p>
                                            <p className="mt-1 whitespace-pre-wrap">
                                                {assessment.acceptance_criteria}
                                            </p>
                                        </div>
                                        <div className="md:col-span-2">
                                            <p className="text-xs text-muted-foreground">
                                                Catatan Evaluasi
                                            </p>
                                            <p className="mt-1 whitespace-pre-wrap">
                                                {assessment.evaluation_notes}
                                            </p>
                                        </div>
                                    </div>
                                    <p className="mt-3 text-xs text-muted-foreground">
                                        Evaluasi oleh{' '}
                                        {assessment.evaluator_name || '—'} ·
                                        Jadwal berikutnya{' '}
                                        {date(assessment.next_due_on)}
                                    </p>
                                </li>
                            ))}
                        </ol>
                    )}
                </SectionCard>
                <SectionCard
                    title="Tambah Riwayat Pemeliharaan / Aktivitas"
                    subtitle="Catat penggunaan, pemeliharaan, perbaikan, atau aktivitas operasional lain. Kalibrasi dan pengecekan antara dicatat pada formulir evaluasi di atas."
                >
                    <form
                        onSubmit={submit}
                        className="grid gap-4 md:grid-cols-2"
                    >
                        <Field
                            label="Jenis Aktivitas"
                            required
                            error={errors.type}
                        >
                            <NativeSelect
                                value={data.type}
                                onChange={(event) =>
                                    setData('type', event.target.value)
                                }
                            >
                                {Object.entries(historyTypes).map(
                                    ([key, label]) => (
                                        <option key={key} value={key}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </NativeSelect>
                        </Field>
                        <Field
                            label={t('common.date')}
                            required
                            error={errors.performed_on}
                        >
                            <DatePicker
                                
                                className={inputClass}
                                value={data.performed_on}
                                onChange={(event) =>
                                    setData('performed_on', event.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Personil"
                            error={errors.performed_by_personnel_id}
                        >
                            <NativeSelect
                                value={data.performed_by_personnel_id}
                                onChange={(event) =>
                                    setData(
                                        'performed_by_personnel_id',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">{t('common.manualEntry')}</option>
                                {personnel.map((person) => (
                                    <option key={person.id} value={person.id}>
                                        {person.name} · {person.position_label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        {!data.performed_by_personnel_id && (
                            <Field
                                label="Nama Pelaksana"
                                error={errors.performed_by_name}
                            >
                                <input
                                    className={inputClass}
                                    value={data.performed_by_name}
                                    onChange={(event) =>
                                        setData(
                                            'performed_by_name',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        )}
                        <Field
                            label="Durasi (menit)"
                            error={errors.duration_minutes}
                        >
                            <input
                                type="number"
                                min="0"
                                className={inputClass}
                                value={data.duration_minutes}
                                onChange={(event) =>
                                    setData(
                                        'duration_minutes',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Jadwal Berikutnya"
                            error={errors.next_due_on}
                        >
                            <DatePicker
                                
                                className={inputClass}
                                value={data.next_due_on}
                                onChange={(event) =>
                                    setData('next_due_on', event.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Deskripsi Kegiatan"
                            required
                            error={errors.description}
                            className="md:col-span-2"
                        >
                            <NativeTextarea
                                rows={3}
                                value={data.description}
                                onChange={(event) =>
                                    setData('description', event.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Hasil / Catatan"
                            error={errors.result}
                            className="md:col-span-2"
                        >
                            <NativeTextarea
                                rows={2}
                                value={data.result}
                                onChange={(event) =>
                                    setData('result', event.target.value)
                                }
                            />
                        </Field>
                        <div className="md:col-span-2">
                            <Button disabled={processing}>
                                <Plus className="size-4" /> Simpan Riwayat
                            </Button>
                        </div>
                    </form>
                </SectionCard>
                <SectionCard
                    title="Riwayat Peralatan"
                    subtitle={`${equipment.histories.length} aktivitas tercatat`}
                >
                    {equipment.histories.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Belum ada riwayat.
                        </p>
                    ) : (
                        <ol className="space-y-4">
                            {equipment.histories.map((history) => (
                                <li
                                    key={history.id}
                                    className="rounded-lg border p-4"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <Wrench className="size-4 text-emerald-700" />
                                            <strong className="text-sm">
                                                {history.type_label}
                                            </strong>
                                        </div>
                                        <span className="text-xs text-muted-foreground">
                                            {date(history.performed_on)}
                                        </span>
                                    </div>
                                    <p className="mt-2 text-sm whitespace-pre-wrap">
                                        {history.description}
                                    </p>
                                    {history.result && (
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            Hasil: {history.result}
                                        </p>
                                    )}
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Pelaksana:{' '}
                                        {history.performed_by_name || '—'}
                                        {history.duration_minutes !== null
                                            ? ` · ${history.duration_minutes} menit`
                                            : ''}
                                        {history.next_due_on
                                            ? ` · Jadwal berikutnya ${date(history.next_due_on)}`
                                            : ''}
                                    </p>
                                </li>
                            ))}
                        </ol>
                    )}
                </SectionCard>
            </div>
        </>
    );
}

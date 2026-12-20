import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ClipboardCheck, History } from 'lucide-react';
import type { FormEvent } from 'react';
import { Field, NativeSelect, NativeTextarea } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { date } from '@/lib/format';

import { useI18n } from '@/hooks/use-i18n';
type Event = {
    id: number;
    action: string;
    description: string | null;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    user_name: string | null;
    created_at: string | null;
};
type RecordDetail = {
    id: number;
    control_type: string;
    control_type_label: string;
    parameter_name: string;
    scope: string;
    performed_on: string | null;
    method: { code: string; name: string; revision: string | null };
    plan: { id: number; frequency: string };
    test_record: {
        id: number;
        sample_code: string;
        request_number: string;
        url: string;
    } | null;
    analyst_name: string | null;
    comparison_analyst_name: string | null;
    provider: string | null;
    result_value: string;
    comparison_value: string | null;
    reference_value: string | null;
    unit: string | null;
    z_score: string | null;
    acceptance_criteria: string;
    analysis: string;
    conformity_status: string;
    conformity_status_label: string;
    follow_up: string | null;
    evaluated_by_name: string | null;
    evaluated_at: string | null;
    created_by_name: string | null;
};
type Props = {
    record: RecordDetail;
    events: Event[];
    conformityStatuses: Record<string, string>;
    canEvaluate: boolean;
};
type EvaluationFormData = {
    analysis: string;
    conformity_status: string;
    follow_up: string;
};

export default function QualityControlShow({
    record,
    events,
    conformityStatuses,
    canEvaluate,
}: Props) {
    const { t } = useI18n();
    const form = useForm<EvaluationFormData>({
        analysis: record.analysis,
        conformity_status: record.conformity_status,
        follow_up: record.follow_up || '',
    });
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.patch(`/iso-17025/pengendalian-mutu/${record.id}/evaluasi`, {
            preserveScroll: true,
        });
    };
    const item = (label: string, value: string | null) => (
        <div key={label}>
            <p className="text-xs text-muted-foreground">{label}</p>
            <p className="mt-1 text-sm font-medium whitespace-pre-wrap">
                {value || '—'}
            </p>
        </div>
    );
    const valueLabel = (key: string) =>
        ({
            analysis: 'Analisis',
            conformity_status: 'Kesesuaian',
            follow_up: 'Tindak Lanjut',
            evaluated_by: 'ID Evaluator',
            evaluated_at: 'Waktu Evaluasi',
        })[key] || key;
    const displayAuditValue = (value: unknown) => {
        if (value === null || value === undefined) {
            return '—';
        }

        if (
            typeof value === 'string' ||
            typeof value === 'number' ||
            typeof value === 'boolean'
        ) {
            return `${value}`;
        }

        return JSON.stringify(value) ?? '—';
    };

    return (
        <>
            <Head title={`Pengendalian Mutu #${record.id}`} />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pengendalian Mutu"
                    title={`${record.method.name} · ${record.parameter_name}`}
                    description={`${record.method.code}${record.method.revision ? ` · Revisi ${record.method.revision}` : ''} · ${record.scope}`}
                    actions={
                        <Button asChild size="sm" variant="outline">
                            <Link href="/iso-17025/pengendalian-mutu">
                                <ArrowLeft className="size-4" />{t('common.back')}</Link>
                        </Button>
                    }
                />
                <SectionCard
                    title="Ringkasan Evaluasi"
                    actions={
                        <StatusBadge
                            value={record.conformity_status}
                            label={record.conformity_status_label}
                        />
                    }
                >
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {item('Jenis Pengendalian', record.control_type_label)}
                        {item('Tanggal', date(record.performed_on))}
                        {item('Frekuensi Rencana', record.plan.frequency)}
                        {item('Analis', record.analyst_name)}
                        {item(
                            'Analis Pembanding',
                            record.comparison_analyst_name,
                        )}
                        {item('Penyelenggara', record.provider)}
                        {item(
                            'Nilai Hasil',
                            `${record.result_value}${record.unit ? ` ${record.unit}` : ''}`,
                        )}
                        {item(
                            'Nilai Pembanding / Hasil Awal',
                            record.comparison_value
                                ? `${record.comparison_value}${record.unit ? ` ${record.unit}` : ''}`
                                : null,
                        )}
                        {item(
                            'Nilai Acuan / Target',
                            record.reference_value
                                ? `${record.reference_value}${record.unit ? ` ${record.unit}` : ''}`
                                : null,
                        )}
                        {item('z-score', record.z_score)}
                        {item(
                            'Rekaman Sumber',
                            record.test_record
                                ? `${record.test_record.sample_code} · ${record.test_record.request_number}`
                                : null,
                        )}
                        {item('Dievaluasi Oleh', record.evaluated_by_name)}
                        {item(
                            'Waktu Evaluasi',
                            record.evaluated_at
                                ? new Date(record.evaluated_at).toLocaleString(
                                      'id-ID',
                                  )
                                : null,
                        )}
                        {item('Dibuat Oleh', record.created_by_name)}
                    </div>
                    {record.test_record && (
                        <div className="mt-4">
                            <Button asChild size="sm" variant="outline">
                                <Link href={record.test_record.url}>
                                    <ClipboardCheck className="size-4" /> Buka
                                    Rekaman Pengujian Sumber
                                </Link>
                            </Button>
                        </div>
                    )}
                </SectionCard>
                <SectionCard title="Kriteria dan Analisis">
                    <div className="grid gap-5 md:grid-cols-2">
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Kriteria Penerimaan
                            </p>
                            <p className="mt-1 text-sm whitespace-pre-wrap">
                                {record.acceptance_criteria}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Analisis Hasil
                            </p>
                            <p className="mt-1 text-sm whitespace-pre-wrap">
                                {record.analysis}
                            </p>
                        </div>
                        <div className="md:col-span-2">
                            <p className="text-xs text-muted-foreground">
                                Tindak Lanjut
                            </p>
                            <p className="mt-1 text-sm whitespace-pre-wrap">
                                {record.follow_up || 'Tidak diperlukan.'}
                            </p>
                        </div>
                    </div>
                </SectionCard>
                {canEvaluate && (
                    <SectionCard
                        title="Evaluasi Ulang"
                        subtitle="Perubahan analisis atau status kesesuaian akan ditambahkan ke riwayat evaluasi."
                    >
                        <form
                            onSubmit={submit}
                            className="grid gap-4 md:grid-cols-2"
                        >
                            <Field
                                label="Status Kesesuaian"
                                required
                                error={form.errors.conformity_status}
                            >
                                <NativeSelect
                                    value={form.data.conformity_status}
                                    onChange={(event) =>
                                        form.setData(
                                            'conformity_status',
                                            event.target.value,
                                        )
                                    }
                                >
                                    {Object.entries(conformityStatuses).map(
                                        ([key, label]) => (
                                            <option key={key} value={key}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Analisis"
                                required
                                error={form.errors.analysis}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    rows={3}
                                    value={form.data.analysis}
                                    onChange={(event) =>
                                        form.setData(
                                            'analysis',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            {form.data.conformity_status === 'tidak_sesuai' && (
                                <Field
                                    label="Tindak Lanjut"
                                    required
                                    error={form.errors.follow_up}
                                    className="md:col-span-2"
                                >
                                    <NativeTextarea
                                        rows={3}
                                        value={form.data.follow_up}
                                        onChange={(event) =>
                                            form.setData(
                                                'follow_up',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                            )}
                            <div className="md:col-span-2">
                                <Button disabled={form.processing}>
                                    {form.processing
                                        ? 'Menyimpan...'
                                        : 'Simpan Evaluasi Ulang'}
                                </Button>
                            </div>
                        </form>
                    </SectionCard>
                )}
                <SectionCard
                    title="Riwayat Evaluasi"
                    subtitle={`${events.length} perubahan tercatat`}
                >
                    {events.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Belum ada riwayat evaluasi.
                        </p>
                    ) : (
                        <ol className="space-y-4">
                            {events.map((event) => (
                                <li
                                    key={event.id}
                                    className="rounded-lg border p-4"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <History className="size-4 text-emerald-700" />
                                            <strong className="text-sm">
                                                {event.action === 'created'
                                                    ? 'Evaluasi Awal'
                                                    : 'Evaluasi Ulang'}
                                            </strong>
                                        </div>
                                        <span className="text-xs text-muted-foreground">
                                            {event.created_at
                                                ? new Date(
                                                      event.created_at,
                                                  ).toLocaleString('id-ID')
                                                : '—'}
                                        </span>
                                    </div>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        {event.description} · Oleh{' '}
                                        {event.user_name || '—'}
                                    </p>
                                    <div className="mt-3 grid gap-3 md:grid-cols-2">
                                        {event.old_values && (
                                            <div>
                                                <p className="text-xs font-medium text-muted-foreground">
                                                    Sebelumnya
                                                </p>
                                                <dl className="mt-1 space-y-1 text-xs">
                                                    {Object.entries(
                                                        event.old_values,
                                                    ).map(([key, value]) => (
                                                        <div key={key}>
                                                            <dt className="inline font-medium">
                                                                {valueLabel(
                                                                    key,
                                                                )}
                                                                :{' '}
                                                            </dt>
                                                            <dd className="inline whitespace-pre-wrap">
                                                                {displayAuditValue(
                                                                    value,
                                                                )}
                                                            </dd>
                                                        </div>
                                                    ))}
                                                </dl>
                                            </div>
                                        )}
                                        {event.new_values && (
                                            <div>
                                                <p className="text-xs font-medium text-muted-foreground">
                                                    Terekam
                                                </p>
                                                <dl className="mt-1 space-y-1 text-xs">
                                                    {Object.entries(
                                                        event.new_values,
                                                    ).map(([key, value]) => (
                                                        <div key={key}>
                                                            <dt className="inline font-medium">
                                                                {valueLabel(
                                                                    key,
                                                                )}
                                                                :{' '}
                                                            </dt>
                                                            <dd className="inline whitespace-pre-wrap">
                                                                {displayAuditValue(
                                                                    value,
                                                                )}
                                                            </dd>
                                                        </div>
                                                    ))}
                                                </dl>
                                            </div>
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ol>
                    )}
                </SectionCard>
            </div>
        </>
    );
}

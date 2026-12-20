import { Head, Link, router, useForm } from '@inertiajs/react';
import { ClipboardCheck, Eye, Plus, Search, ShieldCheck } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { date } from '@/lib/format';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Plan = {
    id: number;
    method_id: number;
    method_code: string;
    method_name: string;
    method_revision: string | null;
    parameter_name: string;
    scope: string;
    control_type: string;
    control_type_label: string;
    frequency: string;
    acceptance_criteria: string;
    is_active: boolean;
    records_count: number;
};
type RecordRow = {
    id: number;
    control_type: string;
    control_type_label: string;
    parameter_name: string;
    scope: string;
    method_code: string;
    method_name: string;
    performed_on: string | null;
    conformity_status: string;
    conformity_status_label: string;
    analyst_name: string | null;
    sample_code: string | null;
};
type Method = {
    id: number;
    code: string;
    name: string;
    revision: string | null;
};
type Analyst = { id: number; name: string };
type SourceResult = {
    test_record_id: number;
    method_id: number;
    parameter_name: string;
    result_value: string;
    unit: string | null;
    sample_code: string;
    method_code: string;
    method_name: string;
    analyst_personnel_id: number | null;
    analyst_name: string | null;
};
type PlanFormData = {
    iso_test_method_id: string;
    parameter_name: string;
    scope: string;
    control_type: string;
    frequency: string;
    acceptance_criteria: string;
    is_active: boolean;
};
type RecordFormData = {
    iso_quality_control_plan_id: string;
    iso_test_record_id: string;
    performed_on: string;
    analyst_personnel_id: string;
    comparison_analyst_personnel_id: string;
    provider: string;
    result_value: string;
    comparison_value: string;
    reference_value: string;
    unit: string;
    z_score: string;
    analysis: string;
    conformity_status: string;
    follow_up: string;
};
type Props = {
    plans: Plan[];
    records: Paginator<RecordRow>;
    filters: { search: string; status: string; type: string };
    controlTypes: Record<string, string>;
    conformityStatuses: Record<string, string>;
    methods: Method[];
    analysts: Analyst[];
    sourceResults: SourceResult[];
    canManage: boolean;
    stats: {
        active_plans: number;
        records: number;
        nonconforming: number;
        conforming: number;
    };
};

const emptyPlan: PlanFormData = {
    iso_test_method_id: '',
    parameter_name: '',
    scope: '',
    control_type: 'pemeriksaan_internal',
    frequency: '',
    acceptance_criteria: '',
    is_active: true,
};
const emptyRecord: RecordFormData = {
    iso_quality_control_plan_id: '',
    iso_test_record_id: '',
    performed_on: new Date().toISOString().slice(0, 10),
    analyst_personnel_id: '',
    comparison_analyst_personnel_id: '',
    provider: '',
    result_value: '',
    comparison_value: '',
    reference_value: '',
    unit: '',
    z_score: '',
    analysis: '',
    conformity_status: '',
    follow_up: '',
};

export default function QualityControlIndex({
    plans,
    records,
    filters,
    controlTypes,
    conformityStatuses,
    methods,
    analysts,
    sourceResults,
    canManage,
    stats,
}: Props) {
    const { t } = useI18n();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [type, setType] = useState(filters.type);
    const [planOpen, setPlanOpen] = useState(false);
    const [recordOpen, setRecordOpen] = useState(false);
    const [editingPlan, setEditingPlan] = useState<Plan | null>(null);
    const planForm = useForm<PlanFormData>({ ...emptyPlan });
    const recordForm = useForm<RecordFormData>({ ...emptyRecord });

    const selectedPlan = plans.find(
        (plan) =>
            String(plan.id) === recordForm.data.iso_quality_control_plan_id,
    );
    const eligibleSourceResults = useMemo(
        () =>
            sourceResults.filter(
                (item) =>
                    selectedPlan &&
                    item.method_id === selectedPlan.method_id &&
                    item.parameter_name === selectedPlan.parameter_name,
            ),
        [selectedPlan, sourceResults],
    );
    const selectedSourceResult = eligibleSourceResults.find(
        (item) =>
            String(item.test_record_id) === recordForm.data.iso_test_record_id,
    );

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/iso-17025/pengendalian-mutu',
            {
                search: search || undefined,
                status: status || undefined,
                type: type || undefined,
            },
            { preserveState: true, replace: true },
        );
    };
    const openPlan = (plan?: Plan) => {
        setEditingPlan(plan ?? null);
        planForm.clearErrors();
        planForm.setData(
            plan
                ? {
                      iso_test_method_id: String(plan.method_id),
                      parameter_name: plan.parameter_name,
                      scope: plan.scope,
                      control_type: plan.control_type,
                      frequency: plan.frequency,
                      acceptance_criteria: plan.acceptance_criteria,
                      is_active: plan.is_active,
                  }
                : { ...emptyPlan },
        );
        setPlanOpen(true);
    };
    const closePlan = () => {
        setPlanOpen(false);
        setEditingPlan(null);
        planForm.reset();
        planForm.clearErrors();
    };
    const submitPlan = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: closePlan };
        if (editingPlan) {
            planForm.patch(
                `/iso-17025/pengendalian-mutu/rencana/${editingPlan.id}`,
                options,
            );
        } else {
            planForm.post('/iso-17025/pengendalian-mutu/rencana', options);
        }
    };
    const closeRecord = () => {
        setRecordOpen(false);
        recordForm.reset();
        recordForm.clearErrors();
    };
    const submitRecord = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        recordForm.post('/iso-17025/pengendalian-mutu/rekaman', {
            preserveScroll: true,
            onSuccess: closeRecord,
        });
    };
    const columns: Column<RecordRow>[] = [
        {
            key: 'method',
            label: 'Metode / Parameter',
            render: (row) => (
                <div className="min-w-48">
                    <p className="font-semibold">{row.method_name}</p>
                    <p className="text-xs text-muted-foreground">
                        {row.method_code} · {row.parameter_name}
                    </p>
                </div>
            ),
        },
        {
            key: 'scope',
            label: 'Ruang Lingkup',
            render: (row) => <span className="text-xs">{row.scope}</span>,
        },
        {
            key: 'type',
            label: 'Jenis / Tanggal',
            render: (row) => (
                <div className="text-xs">
                    <p>{row.control_type_label}</p>
                    <p className="text-muted-foreground">
                        {date(row.performed_on)}
                    </p>
                </div>
            ),
        },
        {
            key: 'sample',
            label: 'Sampel / Analis',
            render: (row) => (
                <div className="text-xs">
                    <p>{row.sample_code || '—'}</p>
                    <p className="text-muted-foreground">
                        {row.analyst_name || '—'}
                    </p>
                </div>
            ),
        },
        {
            key: 'status',
            label: 'Kesesuaian',
            render: (row) => (
                <StatusBadge
                    value={row.conformity_status}
                    label={row.conformity_status_label}
                />
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <Button asChild size="sm" variant="outline" className="h-8">
                    <Link href={`/iso-17025/pengendalian-mutu/${row.id}`}>
                        <Eye className="size-3.5" />{t('common.detail')}</Link>
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title="Pengendalian Mutu Hasil Pengujian" />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Laboratorium ISO 17025"
                    title="Pengendalian Mutu Hasil Pengujian"
                    description="Rencanakan dan evaluasi pemeriksaan internal, pengujian ulang, perbandingan analis, serta uji banding sesuai metode dan ruang lingkup."
                    actions={
                        canManage ? (
                            <>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() => openPlan()}
                                >
                                    <Plus className="size-4" /> Rencana
                                </Button>
                                <Button
                                    size="sm"
                                    onClick={() => {
                                        recordForm.reset();
                                        recordForm.clearErrors();
                                        setRecordOpen(true);
                                    }}
                                    disabled={plans.every(
                                        (plan) => !plan.is_active,
                                    )}
                                >
                                    <ClipboardCheck className="size-4" /> Catat
                                    Pengendalian
                                </Button>
                            </>
                        ) : undefined
                    }
                />
                <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                    <StatCard
                        label="Rencana Aktif"
                        value={String(stats.active_plans)}
                        icon={ClipboardCheck}
                        tone="slate"
                    />
                    <StatCard
                        label="Total Rekaman"
                        value={String(stats.records)}
                        icon={ShieldCheck}
                        tone="slate"
                    />
                    <StatCard
                        label="Hasil Sesuai"
                        value={String(stats.conforming)}
                        icon={ShieldCheck}
                        tone="emerald"
                    />
                    <StatCard
                        label="Perlu Tindak Lanjut"
                        value={String(stats.nonconforming)}
                        icon={ShieldCheck}
                        tone="rose"
                    />
                </div>
                <SectionCard
                    title="Rencana Pengendalian Mutu"
                    subtitle={`${plans.length} rencana · parameter dan ruang lingkup mengacu ke katalog metode aktif`}
                >
                    {plans.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Belum ada rencana pengendalian mutu.
                        </p>
                    ) : (
                        <div className="space-y-3">
                            {plans.map((plan) => (
                                <article
                                    key={plan.id}
                                    className="flex flex-col gap-3 rounded-lg border p-4 lg:flex-row lg:items-start lg:justify-between"
                                >
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h3 className="text-sm font-semibold">
                                                {plan.method_name} ·{' '}
                                                {plan.parameter_name}
                                            </h3>
                                            <StatusBadge
                                                value={
                                                    plan.is_active
                                                        ? 'aktif'
                                                        : 'nonaktif'
                                                }
                                                label={
                                                    plan.is_active
                                                        ? 'Aktif'
                                                        : 'Nonaktif'
                                                }
                                            />
                                        </div>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {plan.method_code}
                                            {plan.method_revision
                                                ? ` · Revisi ${plan.method_revision}`
                                                : ''}{' '}
                                            · {plan.control_type_label} · Ruang
                                            lingkup: {plan.scope}
                                        </p>
                                        <p className="mt-2 text-xs">
                                            <span className="font-medium">
                                                Frekuensi:
                                            </span>{' '}
                                            {plan.frequency} ·{' '}
                                            <span className="font-medium">
                                                Kriteria:
                                            </span>{' '}
                                            {plan.acceptance_criteria}
                                        </p>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {plan.records_count} rekaman
                                        </p>
                                    </div>
                                    {canManage && (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            className="shrink-0"
                                            onClick={() => openPlan(plan)}
                                        >
                                            Ubah Rencana
                                        </Button>
                                    )}
                                </article>
                            ))}
                        </div>
                    )}
                </SectionCard>
                <SectionCard
                    title="Rekaman Pengendalian Mutu"
                    subtitle={`${records.total} rekaman evaluasi`}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-[minmax(220px,1fr)_220px_240px_auto]"
                    >
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Cari metode, parameter, ruang lingkup..."
                                className={`${inputClass} pl-9`}
                                aria-label="Cari rekaman pengendalian mutu"
                            />
                        </div>
                        <NativeSelect
                            value={type}
                            onChange={(event) => setType(event.target.value)}
                            aria-label="Filter jenis pengendalian"
                        >
                            <option value="">{t('common.allTypes')}</option>
                            {Object.entries(controlTypes).map(
                                ([key, label]) => (
                                    <option key={key} value={key}>
                                        {label}
                                    </option>
                                ),
                            )}
                        </NativeSelect>
                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            aria-label="Filter kesesuaian"
                        >
                            <option value="">Semua kesesuaian</option>
                            {Object.entries(conformityStatuses).map(
                                ([key, label]) => (
                                    <option key={key} value={key}>
                                        {label}
                                    </option>
                                ),
                            )}
                        </NativeSelect>
                        <Button type="submit" variant="outline">
                            <Search className="size-4" />{t('common.filter')}</Button>
                    </form>
                    <DataTable
                        columns={columns}
                        rows={records.data}
                        rowKey={(row) => row.id}
                        empty="Belum ada rekaman pengendalian mutu."
                    />
                    <Pagination paginator={records} />
                </SectionCard>
            </div>
            <Dialog
                open={planOpen}
                onOpenChange={(open) => !open && closePlan()}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            {editingPlan
                                ? 'Ubah Rencana Pengendalian Mutu'
                                : 'Tambah Rencana Pengendalian Mutu'}
                        </DialogTitle>
                        <DialogDescription>
                            Tetapkan metode, parameter, ruang lingkup,
                            frekuensi, dan kriteria penerimaan.
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        onSubmit={submitPlan}
                        className="grid gap-4 sm:grid-cols-2"
                    >
                        <Field
                            label="Metode"
                            required
                            error={planForm.errors.iso_test_method_id}
                            className="sm:col-span-2"
                        >
                            <NativeSelect
                                value={planForm.data.iso_test_method_id}
                                onChange={(event) =>
                                    planForm.setData(
                                        'iso_test_method_id',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">Pilih metode aktif</option>
                                {methods.map((method) => (
                                    <option key={method.id} value={method.id}>
                                        {method.code} · {method.name}
                                        {method.revision
                                            ? ` · Rev. ${method.revision}`
                                            : ''}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field
                            label="Parameter"
                            required
                            error={planForm.errors.parameter_name}
                        >
                            <input
                                className={inputClass}
                                value={planForm.data.parameter_name}
                                onChange={(event) =>
                                    planForm.setData(
                                        'parameter_name',
                                        event.target.value,
                                    )
                                }
                                placeholder="Sesuai parameter metode"
                            />
                        </Field>
                        <Field
                            label="Ruang Lingkup"
                            required
                            error={planForm.errors.scope}
                        >
                            <input
                                className={inputClass}
                                value={planForm.data.scope}
                                onChange={(event) =>
                                    planForm.setData(
                                        'scope',
                                        event.target.value,
                                    )
                                }
                                placeholder="Matriks / komoditas / rentang uji"
                            />
                        </Field>
                        <Field
                            label="Jenis Pengendalian"
                            required
                            error={planForm.errors.control_type}
                        >
                            <NativeSelect
                                value={planForm.data.control_type}
                                onChange={(event) =>
                                    planForm.setData(
                                        'control_type',
                                        event.target.value,
                                    )
                                }
                            >
                                {Object.entries(controlTypes).map(
                                    ([key, label]) => (
                                        <option key={key} value={key}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </NativeSelect>
                        </Field>
                        <Field
                            label="Frekuensi"
                            required
                            error={planForm.errors.frequency}
                        >
                            <input
                                className={inputClass}
                                value={planForm.data.frequency}
                                onChange={(event) =>
                                    planForm.setData(
                                        'frequency',
                                        event.target.value,
                                    )
                                }
                                placeholder="Contoh: setiap batch pengujian"
                            />
                        </Field>
                        <Field
                            label="Kriteria Penerimaan"
                            required
                            error={planForm.errors.acceptance_criteria}
                            className="sm:col-span-2"
                        >
                            <NativeTextarea
                                rows={3}
                                value={planForm.data.acceptance_criteria}
                                onChange={(event) =>
                                    planForm.setData(
                                        'acceptance_criteria',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        {editingPlan && (
                            <Field
                                label="Status Rencana"
                                error={planForm.errors.is_active}
                            >
                                <NativeSelect
                                    value={planForm.data.is_active ? '1' : '0'}
                                    onChange={(event) =>
                                        planForm.setData(
                                            'is_active',
                                            event.target.value === '1',
                                        )
                                    }
                                >
                                    <option value="1">{t('common.active')}</option>
                                    <option value="0">{t('common.inactive')}</option>
                                </NativeSelect>
                            </Field>
                        )}
                        <DialogFooter className="sm:col-span-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={closePlan}
                                disabled={planForm.processing}
                            >{t('common.cancel')}</Button>
                            <Button
                                type="submit"
                                disabled={planForm.processing}
                            >
                                {planForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Rencana'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
            <Dialog
                open={recordOpen}
                onOpenChange={(open) => !open && closeRecord()}
            >
                <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-3xl">
                    <DialogHeader>
                        <DialogTitle>Catat Pengendalian Mutu</DialogTitle>
                        <DialogDescription>
                            Isi data pembanding sesuai jenis rencana, analisis
                            hasil terhadap kriteria, dan tetapkan kesesuaian.
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        onSubmit={submitRecord}
                        className="grid gap-4 sm:grid-cols-2"
                    >
                        <Field
                            label="Rencana"
                            required
                            error={
                                recordForm.errors.iso_quality_control_plan_id
                            }
                            className="sm:col-span-2"
                        >
                            <NativeSelect
                                value={
                                    recordForm.data.iso_quality_control_plan_id
                                }
                                onChange={(event) => {
                                    recordForm.setData(
                                        'iso_quality_control_plan_id',
                                        event.target.value,
                                    );
                                    recordForm.setData(
                                        'iso_test_record_id',
                                        '',
                                    );
                                }}
                            >
                                <option value="">Pilih rencana aktif</option>
                                {plans
                                    .filter((plan) => plan.is_active)
                                    .map((plan) => (
                                        <option key={plan.id} value={plan.id}>
                                            {plan.method_code} ·{' '}
                                            {plan.parameter_name} · {plan.scope}{' '}
                                            · {plan.control_type_label}
                                        </option>
                                    ))}
                            </NativeSelect>
                        </Field>
                        <Field
                            label="Tanggal Pemeriksaan"
                            required
                            error={recordForm.errors.performed_on}
                        >
                            <DatePicker
                                
                                className={inputClass}
                                value={recordForm.data.performed_on}
                                onChange={(event) =>
                                    recordForm.setData(
                                        'performed_on',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        {selectedPlan?.control_type === 'pengujian_ulang' && (
                            <Field
                                label="Rekaman Sumber"
                                required
                                error={recordForm.errors.iso_test_record_id}
                                className="sm:col-span-2"
                            >
                                <NativeSelect
                                    value={recordForm.data.iso_test_record_id}
                                    onChange={(event) => {
                                        const selected =
                                            eligibleSourceResults.find(
                                                (item) =>
                                                    String(
                                                        item.test_record_id,
                                                    ) === event.target.value,
                                            );
                                        recordForm.setData((current) => ({
                                            ...current,
                                            iso_test_record_id:
                                                event.target.value,
                                            analyst_personnel_id:
                                                selected?.analyst_personnel_id
                                                    ? String(
                                                          selected.analyst_personnel_id,
                                                      )
                                                    : '',
                                        }));
                                    }}
                                >
                                    <option value="">
                                        Pilih rekaman dengan metode dan
                                        parameter yang sama
                                    </option>
                                    {eligibleSourceResults.map(
                                        (item, index) => (
                                            <option
                                                key={`${item.test_record_id}-${index}`}
                                                value={item.test_record_id}
                                            >
                                                {item.sample_code} ·{' '}
                                                {item.method_code} ·{' '}
                                                {item.parameter_name} ={' '}
                                                {item.result_value}{' '}
                                                {item.unit || ''} ·{' '}
                                                {item.analyst_name ||
                                                    'Analis belum dicatat'}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </Field>
                        )}
                        {(selectedPlan?.control_type ===
                            'pemeriksaan_internal' ||
                            selectedPlan?.control_type === 'pengujian_ulang' ||
                            selectedPlan?.control_type ===
                                'perbandingan_analis') && (
                            <Field
                                label="Analis"
                                required
                                error={recordForm.errors.analyst_personnel_id}
                            >
                                <NativeSelect
                                    value={recordForm.data.analyst_personnel_id}
                                    onChange={(event) =>
                                        recordForm.setData(
                                            'analyst_personnel_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">Pilih analis</option>
                                    {analysts.map((analyst) => (
                                        <option
                                            key={analyst.id}
                                            value={analyst.id}
                                        >
                                            {analyst.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                        )}
                        {selectedPlan?.control_type ===
                            'perbandingan_analis' && (
                            <Field
                                label="Analis Pembanding"
                                required
                                error={
                                    recordForm.errors
                                        .comparison_analyst_personnel_id
                                }
                            >
                                <NativeSelect
                                    value={
                                        recordForm.data
                                            .comparison_analyst_personnel_id
                                    }
                                    onChange={(event) =>
                                        recordForm.setData(
                                            'comparison_analyst_personnel_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">Pilih analis lain</option>
                                    {analysts
                                        .filter(
                                            (analyst) =>
                                                String(analyst.id) !==
                                                recordForm.data
                                                    .analyst_personnel_id,
                                        )
                                        .map((analyst) => (
                                            <option
                                                key={analyst.id}
                                                value={analyst.id}
                                            >
                                                {analyst.name}
                                            </option>
                                        ))}
                                </NativeSelect>
                            </Field>
                        )}
                        {selectedPlan?.control_type === 'uji_profisiensi' && (
                            <Field
                                label="Penyelenggara"
                                required
                                error={recordForm.errors.provider}
                            >
                                <input
                                    className={inputClass}
                                    value={recordForm.data.provider}
                                    onChange={(event) =>
                                        recordForm.setData(
                                            'provider',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        )}
                        <Field
                            label="Hasil Pengujian / Pengamatan"
                            required
                            error={recordForm.errors.result_value}
                        >
                            <input
                                className={inputClass}
                                value={recordForm.data.result_value}
                                onChange={(event) =>
                                    recordForm.setData(
                                        'result_value',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field label={t('common.unit')} error={recordForm.errors.unit}>
                            <input
                                className={inputClass}
                                value={recordForm.data.unit}
                                onChange={(event) =>
                                    recordForm.setData(
                                        'unit',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        {selectedPlan?.control_type ===
                            'pemeriksaan_internal' && (
                            <Field
                                label="Nilai Acuan"
                                required
                                error={recordForm.errors.reference_value}
                            >
                                <input
                                    className={inputClass}
                                    value={recordForm.data.reference_value}
                                    onChange={(event) =>
                                        recordForm.setData(
                                            'reference_value',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        )}
                        {selectedPlan?.control_type === 'uji_profisiensi' && (
                            <>
                                <Field
                                    label="Nilai Target Penyelenggara"
                                    required
                                    error={recordForm.errors.reference_value}
                                >
                                    <input
                                        className={inputClass}
                                        value={recordForm.data.reference_value}
                                        onChange={(event) =>
                                            recordForm.setData(
                                                'reference_value',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="z-score"
                                    required
                                    error={recordForm.errors.z_score}
                                >
                                    <input
                                        type="number"
                                        step="any"
                                        className={inputClass}
                                        value={recordForm.data.z_score}
                                        onChange={(event) =>
                                            recordForm.setData(
                                                'z_score',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                            </>
                        )}
                        {selectedPlan?.control_type ===
                            'perbandingan_analis' && (
                            <Field
                                label="Hasil Analis Pembanding"
                                required
                                error={recordForm.errors.comparison_value}
                            >
                                <input
                                    className={inputClass}
                                    value={recordForm.data.comparison_value}
                                    onChange={(event) =>
                                        recordForm.setData(
                                            'comparison_value',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        )}
                        {selectedPlan?.control_type === 'pengujian_ulang' && (
                            <Field
                                label="Hasil Awal (rekaman sumber)"
                                error={recordForm.errors.comparison_value}
                            >
                                <input
                                    className={inputClass}
                                    value={
                                        selectedSourceResult
                                            ? `${selectedSourceResult.result_value} ${selectedSourceResult.unit || ''}`
                                            : ''
                                    }
                                    readOnly
                                />
                            </Field>
                        )}
                        <Field
                            label="Analisis terhadap Kriteria"
                            required
                            error={recordForm.errors.analysis}
                            className="sm:col-span-2"
                        >
                            <NativeTextarea
                                rows={3}
                                value={recordForm.data.analysis}
                                onChange={(event) =>
                                    recordForm.setData(
                                        'analysis',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Status Kesesuaian"
                            required
                            error={recordForm.errors.conformity_status}
                        >
                            <NativeSelect
                                value={recordForm.data.conformity_status}
                                onChange={(event) =>
                                    recordForm.setData(
                                        'conformity_status',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">Pilih hasil evaluasi</option>
                                {Object.entries(conformityStatuses).map(
                                    ([key, label]) => (
                                        <option key={key} value={key}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </NativeSelect>
                        </Field>
                        {recordForm.data.conformity_status ===
                            'tidak_sesuai' && (
                            <Field
                                label="Tindak Lanjut"
                                required
                                error={recordForm.errors.follow_up}
                                className="sm:col-span-2"
                            >
                                <NativeTextarea
                                    rows={3}
                                    value={recordForm.data.follow_up}
                                    onChange={(event) =>
                                        recordForm.setData(
                                            'follow_up',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Catat investigasi, koreksi, atau tindakan korektif yang diperlukan."
                                />
                            </Field>
                        )}
                        <DialogFooter className="sm:col-span-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={closeRecord}
                                disabled={recordForm.processing}
                            >{t('common.cancel')}</Button>
                            <Button
                                type="submit"
                                disabled={
                                    recordForm.processing || !selectedPlan
                                }
                            >
                                {recordForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Rekaman dan Evaluasi'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

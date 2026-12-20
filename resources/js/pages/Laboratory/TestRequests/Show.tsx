import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowDownToLine,
    ArrowLeft,
    ClipboardCheck,
    Download,
    FileCheck2,
    FileText,
    Pencil,
    Printer,
    ReceiptText,
    ShieldCheck,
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
type Person = {
    id: number;
    name: string;
    position: string;
    position_label: string;
};
type Event = {
    id: number;
    stage: string;
    action: string;
    description: string | null;
    decision: string | null;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    user_name: string | null;
    personnel_name: string | null;
    created_at: string | null;
};
type TestRecord = {
    id: number;
    method: string;
    method_code: string;
    status: string;
    status_label: string;
};
type Sample = {
    id: number;
    sample_code: string;
    sample_name: string;
    sample_type: string | null;
    sample_condition: string | null;
    sample_count: number;
    commodity: string | null;
    sampling_location: string;
    parameters: TestParameter[];
    test_records: TestRecord[];
};
type TestParameter = {
    id: number;
    pivot_id: number;
    sample_code?: string | null;
    sample_name?: string | null;
    code: string;
    name: string;
    unit: string | null;
    method: string | null;
    instruction_number: string | null;
    work_form: string | null;
    analyst_personnel_id: number | null;
    analyst_name: string | null;
    target_completion_on: string | null;
};
type Decision = {
    stage: string;
    decision: string;
    label: string;
    notes: string | null;
    reviewer_personnel_id: number | null;
    decided_at: string | null;
};
type LhuAmendment = {
    id: number;
    amendment_number: number;
    lhu_number: string;
    previous_lhu_number: string;
    reason: string;
    original_name: string;
    created_at: string | null;
    download_url: string;
};
type ArchiveFile = {
    id: number;
    record_type: string;
    type_label: string;
    version: number;
    original_name: string;
    file_size: number;
    notes: string | null;
    uploaded_by_name: string | null;
    uploaded_at: string | null;
    download_url: string;
};
type RequestRecord = {
    id: number;
    request_number: string;
    customer_name: string;
    customer_contact: string | null;
    customer_address: string | null;
    samples: Sample[];
    received_on: string | null;
    target_completion_on: string | null;
    test_method: string;
    test_parameters: string | null;
    parameters: TestParameter[];
    status: string;
    status_label: string;
    notes: string | null;
    received_by_name: string | null;
    reviewer_name: string | null;
    reviewed_at: string | null;
    review_decision: string | null;
    review_notes: string | null;
    decision_history: Decision[];
    has_signed_form: boolean;
    signed_form_original_name: string | null;
    signed_form_uploaded_at: string | null;
    signed_form_by_name: string | null;
    signed_form_download_url: string | null;
    analyst_name: string | null;
    test_started_on: string | null;
    test_completed_on: string | null;
    test_result: string | null;
    lhu_number: string | null;
    lhu_issued_on: string | null;
    lhu_conclusion: string | null;
    lhu_notes: string | null;
    lhu_prepared_by_name: string | null;
    lhu_revision: number;
    lhu_amendment_reason: string | null;
    lhu_approved_by_name: string | null;
    lhu_approved_at: string | null;
    lhu_approval_notes: string | null;
    lhu_amendments: LhuAmendment[];
    has_lhu_file: boolean;
    lhu_file_url: string | null;
    handover_on: string | null;
    handover_recipient: string | null;
    handover_method: string | null;
    handover_notes: string | null;
    has_handover_receipt: boolean;
    handover_receipt_original_name: string | null;
    handover_by_name: string | null;
    completed_at: string | null;
    created_by_name: string | null;
    created_at: string | null;
    can_submit: boolean;
    can_edit: boolean;
    edit_url: string;
    can_upload_signed_form: boolean;
    can_review: boolean;
    can_assign_parameters: boolean;
    can_start_test: boolean;
    can_complete_test: boolean;
    has_test_records: boolean;
    can_issue_lhu: boolean;
    can_prepare_lhu: boolean;
    can_submit_lhu: boolean;
    can_approve_lhu: boolean;
    can_amend_lhu: boolean;
    can_handover: boolean;
    can_complete: boolean;
    print_lhu_draft_url: string;
    print_lhu_url: string;
    print_lhu_receipt_url: string;
    print_lhu_combined_url: string;
    print_labels_url: string;
    print_request_form_url: string;
    print_request_form_with_labels_url: string;
    can_archive: boolean;
    archives: ArchiveFile[];
    archive_upload_urls: Record<string, string>;
};

const fieldClass = inputClass;
const today = () => new Date().toISOString().slice(0, 10);

const decisionOptions = [
    { value: 'disetujui', label: 'Disetujui' },
    { value: 'dikembalikan', label: 'Dikembalikan (perlu perbaikan)' },
    {
        value: 'tidak_dapat_dilaksanakan',
        label: 'Tidak Dapat Dilaksanakan',
    },
    { value: 'tolak', label: 'Ditolak' },
];

export default function TestRequestShow({
    testRequest: item,
    events,
    personnel,
    actorPosition,
    isReadOnly,
}: {
    testRequest: RequestRecord;
    events: Event[];
    personnel: Person[];
    actorPosition: string;
    isReadOnly: boolean;
}) {
    const { t } = useI18n();
    const reviewers = personnel.filter(
        (person) => person.position === 'koordinator_teknis',
    );
    const analysts = personnel.filter((person) => person.position === 'analis');
    const adminCoordinators = personnel.filter(
        (person) => person.position === 'koordinator_administrasi',
    );
    const labHeads = personnel.filter(
        (person) => person.position === 'kepala_laboratorium',
    );
    const receivers = personnel.filter(
        (person) => person.position === 'pelayanan_konsumen',
    );
    const can = (stage: string) =>
        actorPosition === 'admin' || actorPosition === stage;

    const submit = useForm({ notes: '' });
    const signedForm = useForm<{
        signed_form_file: File | null;
        notes: string;
    }>({ signed_form_file: null, notes: '' });
    const assignmentForm = useForm<{
        assignments: { pivot_id: number; parameter_id: number; analyst_personnel_id: string; target_completion_on: string }[];
    }>({
        assignments: item.parameters.map((parameter) => ({
            pivot_id: parameter.pivot_id,
            parameter_id: parameter.id,
            analyst_personnel_id: parameter.analyst_personnel_id
                ? String(parameter.analyst_personnel_id)
                : analysts[0]
                  ? String(analysts[0].id)
                  : '',
            target_completion_on: parameter.target_completion_on ?? '',
        })),
    });
    const review = useForm({
        decision: 'disetujui',
        reviewer_personnel_id: reviewers[0] ? String(reviewers[0].id) : '',
        review_notes: '',
    });
    const start = useForm({
        analyst_personnel_id: analysts[0] ? String(analysts[0].id) : '',
        test_started_on: today(),
        notes: '',
    });
    const complete = useForm({
        test_completed_on: today(),
        test_result: '',
        notes: '',
    });
    const prepare = useForm({
        lhu_number: item.lhu_number ?? '',
        lhu_conclusion: '',
        lhu_notes: '',
        lhu_prepared_by_personnel_id: adminCoordinators[0]
            ? String(adminCoordinators[0].id)
            : '',
    });
    const submitLhu = useForm({ notes: '' });
    const approve = useForm<{
        approved_by_personnel_id: string;
        lhu_approval_notes: string;
        lhu_file: File | null;
    }>({
        approved_by_personnel_id: labHeads[0] ? String(labHeads[0].id) : '',
        lhu_approval_notes: '',
        lhu_file: null,
    });
    const amend = useForm<{ reason: string; lhu_file: File | null }>({
        reason: '',
        lhu_file: null,
    });
    const handover = useForm({
        handover_on: today(),
        handover_recipient: item.customer_name,
        handover_method: 'langsung',
        handover_by_personnel_id: receivers[0] ? String(receivers[0].id) : '',
        handover_notes: '',
        handover_receipt_file: null as File | null,
    });
    const finish = useForm({ notes: '' });
    const lhuArchive = useForm<{ pdf_file: File | null; notes: string }>({
        pdf_file: null,
        notes: '',
    });
    const receiptArchive = useForm<{ pdf_file: File | null; notes: string }>({
        pdf_file: null,
        notes: '',
    });

    const base = `/iso-17025/permohonan-pengujian/${item.id}`;

    const post = (
        event: FormEvent<HTMLFormElement>,
        url: string,
        form: { post: (url: string, options?: Record<string, unknown>) => void },
    ) => {
        event.preventDefault();
        form.post(url, { preserveScroll: true, forceFormData: true });
    };

    const submitLhuArchive = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        lhuArchive.post(item.archive_upload_urls.lhu, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => lhuArchive.reset(),
        });
    };
    const submitReceiptArchive = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        receiptArchive.post(item.archive_upload_urls.tanda_terima, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => receiptArchive.reset(),
        });
    };

    const details = [
        ['Pelanggan', item.customer_name],
        ['Kontak', item.customer_contact],
        ['Alamat', item.customer_address],
        ['Tanggal diterima', date(item.received_on)],
        ['Target selesai', date(item.target_completion_on)],
        ['Pelayanan Konsumen', item.received_by_name],
        ['Metode uji', item.test_method],
        ['Parameter', item.test_parameters],
        ['Catatan', item.notes],
    ] as const;

    return (
        <>
            <Head title={`Permohonan ${item.request_number}`} />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Permohonan Pengujian"
                    title={item.request_number}
                    description="Rekam tahapan permohonan pengujian Agens Hayati sesuai alur ISO/IEC 17025:2017."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/permohonan-pengujian">
                                    <ArrowLeft className="size-4" /> Daftar
                                </Link>
                            </Button>
                            <Button asChild size="sm" variant="outline">
                                <a
                                    href={item.print_request_form_url}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <FileText className="size-4" /> Cetak
                                    Formulir
                                </a>
                            </Button>
                            {item.can_edit && can('pelayanan_konsumen') && (
                                <Button asChild size="sm" variant="outline">
                                    <Link href={item.edit_url}>
                                        <Pencil className="size-4" /> Ubah
                                        Permohonan
                                    </Link>
                                </Button>
                            )}
                            {can('koordinator_administrasi') &&
                                ['pengujian_selesai', 'menunggu_penerbitan_lhu', 'menunggu_pengesahan_lhu'].includes(
                                    item.status,
                                ) && (
                                    <Button asChild size="sm" variant="outline">
                                        <a
                                            href={item.print_lhu_draft_url}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <Printer className="size-4" /> Cetak
                                            Draft LHU
                                        </a>
                                    </Button>
                                )}
                            {item.lhu_number &&
                                can('koordinator_administrasi') && (
                                    <Button asChild size="sm" variant="outline">
                                        <a
                                            href={item.print_lhu_url}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <Printer className="size-4" /> Cetak
                                            LHU
                                        </a>
                                    </Button>
                                )}
                        </div>
                    }
                />
                {isReadOnly && (
                    <div className="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                        Akun Anda terutama memantau alur permohonan ini. Form
                        tahapan tertentu (seperti penyerahan LHU) tetap tersedia
                        sesuai posisi dan tahap yang berjalan.
                    </div>
                )}

                {item.can_submit && can('pelayanan_konsumen') && (
                    <SectionCard
                        title="Ajukan Permohonan"
                        subtitle={
                            item.status === 'perlu_perbaikan_permohonan'
                                ? 'Permohonan dikembalikan Koordinator Teknis. Perbaiki lalu ajukan kembali.'
                                : 'Draft siap diajukan. Jika formulir bertanda tangan belum diunggah, permohonan akan menunggu dokumen terlebih dahulu.'
                        }
                    >
                        <form
                            onSubmit={(event) =>
                                post(event, `${base}/ajukan`, submit)
                            }
                            className="space-y-3"
                        >
                            <Field
                                label="Catatan Pengajuan"
                                error={submit.errors.notes}
                            >
                                <NativeTextarea
                                    rows={2}
                                    value={submit.data.notes}
                                    onChange={(event) =>
                                        submit.setData('notes', event.target.value)
                                    }
                                />
                            </Field>
                            <Button disabled={submit.processing}>
                                <ClipboardCheck className="size-4" /> Ajukan
                                Permohonan
                            </Button>
                        </form>
                    </SectionCard>
                )}

                {['draft_permohonan', 'menunggu_dokumen_bertanda_tangan', 'menunggu_kaji_ulang', 'perlu_perbaikan_permohonan'].includes(
                    item.status,
                ) && (
                    <SectionCard
                        title="Formulir Permohonan & Label Sampel"
                        subtitle="Cetak formulir untuk ditandatangani pelanggan dan label sampel sebelum sampel fisik diserahkan kepada Koordinator Teknis."
                    >
                        <div className="flex flex-wrap items-center gap-3">
                            <Button asChild size="sm">
                                <a
                                    href={item.print_request_form_with_labels_url}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer className="size-4" /> Cetak
                                    Formulir + Label Sampel
                                </a>
                            </Button>
                            {item.status === 'menunggu_kaji_ulang' && (
                                <Button asChild size="sm" variant="outline">
                                    <a
                                        href={item.print_labels_url}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <Printer className="size-4" /> Cetak
                                        Label Sampel Saja
                                    </a>
                                </Button>
                            )}
                            <p className="text-sm text-muted-foreground">
                                Tempelkan satu label pada setiap sampel sesuai
                                kode yang tercatat pada permohonan.
                            </p>
                        </div>
                    </SectionCard>
                )}

                {!isReadOnly &&
                    item.can_upload_signed_form &&
                    can('pelayanan_konsumen') && (
                        <SectionCard
                            title="Unggah Formulir Bertanda Tangan"
                            subtitle="Unggah PDF formulir permohonan yang telah ditandatangani pelanggan. Permohonan otomatis diteruskan ke Koordinator Teknis."
                        >
                            <form
                                onSubmit={(event) =>
                                    post(
                                        event,
                                        `${base}/formulir-bertanda-tangan`,
                                        signedForm,
                                    )
                                }
                                className="grid gap-4 md:grid-cols-2"
                            >
                                <Field
                                    label="Berkas PDF Bertanda Tangan"
                                    required
                                    error={signedForm.errors.signed_form_file}
                                >
                                    <input
                                        type="file"
                                        accept="application/pdf,.pdf"
                                        className={fieldClass}
                                        onChange={(event) =>
                                            signedForm.setData(
                                                'signed_form_file',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Catatan"
                                    error={signedForm.errors.notes}
                                >
                                    <NativeTextarea
                                        rows={2}
                                        value={signedForm.data.notes}
                                        onChange={(event) =>
                                            signedForm.setData(
                                                'notes',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <div className="md:col-span-2">
                                    <Button disabled={signedForm.processing}>
                                        <Upload className="size-4" /> Unggah &
                                        Teruskan
                                    </Button>
                                </div>
                            </form>
                        </SectionCard>
                    )}

                {item.has_signed_form && (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50/60 p-4 text-sm">
                        <div>
                            <p className="font-semibold">
                                Formulir bertanda tangan tersimpan
                            </p>
                            <p className="text-muted-foreground">
                                {item.signed_form_original_name || 'Berkas PDF'} ·{' '}
                                {item.signed_form_by_name || '—'} ·{' '}
                                {dateTime(item.signed_form_uploaded_at)}
                            </p>
                        </div>
                        {item.signed_form_download_url && (
                            <Button asChild size="sm" variant="outline">
                                <a href={item.signed_form_download_url}>
                                    <Download className="size-4" />{t('common.download')}</a>
                            </Button>
                        )}
                    </div>
                )}

                {item.parameters.length > 0 && (
                    <SectionCard
                        title="Parameter Pengujian"
                        subtitle="Parameter yang dipilih pada masing-masing sampel saat penerimaan."
                    >
                        <div className="divide-y rounded-lg border">
                            {item.parameters.map((parameter) => (
                                <div
                                    key={parameter.pivot_id}
                                    className="grid gap-2 p-3 text-sm sm:grid-cols-2 lg:grid-cols-4"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {parameter.code} — {parameter.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            Sampel: {parameter.sample_code || '—'}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {[parameter.unit, parameter.method, parameter.instruction_number]
                                                .filter(Boolean)
                                                .join(' · ') || 'Tanpa spesifikasi'}
                                        </p>
                                    </div>
                                    <div>
                                        <p className="text-xs text-muted-foreground">Analis</p>
                                        <p>{parameter.analyst_name || 'Belum ditetapkan'}</p>
                                    </div>
                                    <div>
                                        <p className="text-xs text-muted-foreground">Target</p>
                                        <p>{date(parameter.target_completion_on) || '—'}</p>
                                    </div>
                                    <div>
                                        <p className="text-xs text-muted-foreground">Formulir Kerja</p>
                                        <p className="break-all">{parameter.work_form || '—'}</p>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </SectionCard>
                )}

                {!isReadOnly &&
                    item.can_assign_parameters &&
                    can('koordinator_teknis') && (
                        <SectionCard
                            title="Penetapan Analis per Parameter"
                            subtitle="Tetapkan analis dan target penyelesaian untuk masing-masing parameter sebelum pengujian dimulai."
                        >
                            <form
                                onSubmit={(event) =>
                                    post(
                                        event,
                                        `${base}/penunjukan-analis`,
                                        assignmentForm,
                                    )
                                }
                                className="space-y-4"
                            >
                                {assignmentForm.data.assignments.map(
                                    (assignment, index) => (
                                        <div
                                            key={assignment.pivot_id}
                                            className="grid gap-3 rounded-lg border p-3 md:grid-cols-3"
                                        >
                                            <div className="md:col-span-3">
                                                <p className="text-sm font-medium">
                                                    {item.parameters.find(
                                                        (parameter) =>
                                                            parameter.pivot_id ===
                                                            assignment.pivot_id,
                                                    )?.name || 'Parameter'}
                                                    {' · '}
                                                    {item.parameters.find(
                                                        (parameter) =>
                                                            parameter.pivot_id ===
                                                            assignment.pivot_id,
                                                    )?.sample_code || 'Tanpa sampel'}
                                                </p>
                                            </div>
                                            <Field
                                                label="Analis"
                                                error={
                                                    assignmentForm.errors[
                                                        `assignments.${index}.analyst_personnel_id`
                                                    ]
                                                }
                                            >
                                                <NativeSelect
                                                    value={
                                                        assignment.analyst_personnel_id
                                                    }
                                                    onChange={(event) =>
                                                        assignmentForm.setData(
                                                            `assignments.${index}.analyst_personnel_id`,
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
                                                label="Target Selesai"
                                                error={
                                                    assignmentForm.errors[
                                                        `assignments.${index}.target_completion_on`
                                                    ]
                                                }
                                            >
                                                <DatePicker
                                                    
                                                    className={fieldClass}
                                                    value={
                                                        assignment.target_completion_on
                                                    }
                                                    onChange={(event) =>
                                                        assignmentForm.setData(
                                                            `assignments.${index}.target_completion_on`,
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                            </Field>
                                        </div>
                                    ),
                                )}
                                <Button disabled={assignmentForm.processing}>
                                    <ClipboardCheck className="size-4" /> Simpan
                                    Penunjukan
                                </Button>
                            </form>
                        </SectionCard>
                    )}

                <SectionCard
                    title="Ringkasan Permohonan"
                    subtitle={`Dibuat oleh ${item.created_by_name || '—'} · ${date(item.created_at)}`}
                    actions={
                        <StatusBadge
                            value={item.status}
                            label={item.status_label}
                        />
                    }
                >
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {details.map(([label, value]) => (
                            <div key={label}>
                                <p className="text-xs text-muted-foreground">
                                    {label}
                                </p>
                                <p className="mt-1 text-sm font-medium whitespace-pre-wrap">
                                    {value || '—'}
                                </p>
                            </div>
                        ))}
                    </div>
                </SectionCard>

                <SectionCard title="Sampel Uji" subtitle={`${item.samples.length} catatan sampel`}>
                    <div className="space-y-3">
                        {item.samples.map((sample) => (
                            <div
                                key={sample.id}
                                className="rounded-md border border-border p-4"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p className="text-xs text-muted-foreground">
                                            {sample.sample_code}
                                        </p>
                                        <p className="font-semibold">
                                            {sample.sample_name}
                                        </p>
                                    </div>
                                    <span className="text-xs text-muted-foreground">
                                        {sample.sample_count} unit
                                    </span>
                                </div>
                                <div className="mt-3 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                                    <p>
                                        <span className="text-muted-foreground">Jenis:</span>{' '}
                                        {sample.sample_type || '—'}
                                    </p>
                                    <p>
                                        <span className="text-muted-foreground">Kondisi:</span>{' '}
                                        {sample.sample_condition || '—'}
                                    </p>
                                    <p>
                                        <span className="text-muted-foreground">Komoditas:</span>{' '}
                                        {sample.commodity || '—'}
                                    </p>
                                    <p className="sm:col-span-2 lg:col-span-3">
                                        <span className="text-muted-foreground">Lokasi pengambilan:</span>{' '}
                                        {sample.sampling_location || '—'}
                                    </p>
                                    <p className="sm:col-span-2 lg:col-span-3">
                                        <span className="text-muted-foreground">Parameter diuji:</span>{' '}
                                        {sample.parameters.length > 0
                                            ? sample.parameters
                                                  .map(
                                                      (parameter) =>
                                                          `${parameter.code} — ${parameter.name}`,
                                                  )
                                                  .join(', ')
                                            : '—'}
                                    </p>
                                </div>
                                {sample.test_records.length > 0 && (
                                    <div className="mt-4 border-t pt-3">
                                        <p className="mb-2 text-xs font-semibold text-muted-foreground">
                                            Rekaman Metode Pengujian
                                        </p>
                                        <div className="flex flex-wrap gap-2">
                                            {sample.test_records.map((record) => (
                                                <Link
                                                    key={record.id}
                                                    href={`/iso-17025/rekaman-pengujian/${record.id}`}
                                                    className="inline-flex items-center gap-2 rounded-md border px-3 py-2 text-xs hover:bg-muted"
                                                >
                                                    <span>
                                                        {record.method} ·{' '}
                                                        {record.method_code}
                                                    </span>
                                                    <StatusBadge
                                                        value={record.status}
                                                        label={record.status_label}
                                                    />
                                                </Link>
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                </SectionCard>

                {item.decision_history.length > 0 && (
                    <SectionCard
                        title="Riwayat Keputusan"
                        subtitle={`${item.decision_history.length} keputusan tercatat`}
                    >
                        <div className="divide-y rounded-lg border">
                            {item.decision_history.map((decision, index) => (
                                <div key={index} className="p-3 text-sm">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <p className="font-semibold">
                                            {decision.label}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {dateTime(decision.decided_at)}
                                        </p>
                                    </div>
                                    {decision.notes && (
                                        <p className="mt-1 whitespace-pre-wrap text-muted-foreground">
                                            {decision.notes}
                                        </p>
                                    )}
                                </div>
                            ))}
                        </div>
                    </SectionCard>
                )}

                {!isReadOnly &&
                    item.can_review &&
                    can('koordinator_teknis') && (
                        <SectionCard
                            title="Kaji Ulang Koordinator Teknis"
                            subtitle="Tinjau kesesuaian permohonan dengan kemampuan laboratorium: metode, peralatan, dan ketersediaan analis."
                        >
                            <form
                                onSubmit={(event) =>
                                    post(event, `${base}/kaji-ulang`, review)
                                }
                                className="grid gap-4 md:grid-cols-2"
                            >
                                <Field
                                    label="Keputusan"
                                    required
                                    error={review.errors.decision}
                                >
                                    <NativeSelect
                                        value={review.data.decision}
                                        onChange={(event) =>
                                            review.setData(
                                                'decision',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {decisionOptions.map((option) => (
                                            <option
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </Field>
                                <Field
                                    label="Koordinator Teknis"
                                    required
                                    error={review.errors.reviewer_personnel_id}
                                >
                                    <NativeSelect
                                        value={review.data.reviewer_personnel_id}
                                        onChange={(event) =>
                                            review.setData(
                                                'reviewer_personnel_id',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {reviewers.map((person) => (
                                            <option key={person.id} value={person.id}>
                                                {person.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </Field>
                                <Field
                                    label="Catatan Kaji Ulang"
                                    error={review.errors.review_notes}
                                    className="md:col-span-2"
                                >
                                    <NativeTextarea
                                        rows={3}
                                        value={review.data.review_notes}
                                        onChange={(event) =>
                                            review.setData(
                                                'review_notes',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <div className="md:col-span-2">
                                    <Button disabled={review.processing}>
                                        <ClipboardCheck className="size-4" />{' '}
                                        Simpan Kaji Ulang
                                    </Button>
                                </div>
                            </form>
                        </SectionCard>
                    )}

                {item.has_test_records && ['pengujian', 'pengujian_selesai'].includes(item.status) && (
                    <SectionCard
                        title="Progres Rekaman Pengujian"
                        subtitle="Setiap metode pada masing-masing sampel harus dicatat, diverifikasi, dan disetujui sebelum LHU dapat diterbitkan."
                    >
                        <div className="flex flex-wrap gap-2">
                            {item.samples.flatMap((sample) =>
                                sample.test_records.map((record) => (
                                    <Button
                                        key={record.id}
                                        asChild
                                        size="sm"
                                        variant="outline"
                                    >
                                        <Link
                                            href={`/iso-17025/rekaman-pengujian/${record.id}`}
                                        >
                                            {sample.sample_code} ·{' '}
                                            {record.method_code} ·{' '}
                                            {record.status_label}
                                        </Link>
                                    </Button>
                                )),
                            )}
                        </div>
                    </SectionCard>
                )}

                {!isReadOnly && item.can_start_test && can('analis') && (
                    <SectionCard
                        title="Mulai Pengujian"
                        subtitle="Penugasan analis dan tanggal mulai pelaksanaan."
                    >
                        <form
                            onSubmit={(event) =>
                                post(event, `${base}/pengujian`, start)
                            }
                            className="grid gap-4 md:grid-cols-3"
                        >
                            <Field
                                label="Analis"
                                required
                                error={start.errors.analyst_personnel_id}
                            >
                                <NativeSelect
                                    value={start.data.analyst_personnel_id}
                                    onChange={(event) =>
                                        start.setData(
                                            'analyst_personnel_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    {analysts.map((person) => (
                                        <option key={person.id} value={person.id}>
                                            {person.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Tanggal Mulai"
                                required
                                error={start.errors.test_started_on}
                            >
                                <DatePicker
                                    
                                    className={fieldClass}
                                    value={start.data.test_started_on}
                                    onChange={(event) =>
                                        start.setData(
                                            'test_started_on',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Catatan" error={start.errors.notes}>
                                <input
                                    className={fieldClass}
                                    value={start.data.notes}
                                    onChange={(event) =>
                                        start.setData('notes', event.target.value)
                                    }
                                />
                            </Field>
                            <div className="md:col-span-3">
                                <Button disabled={start.processing}>
                                    Mulai Pengujian
                                </Button>
                            </div>
                        </form>
                    </SectionCard>
                )}

                {!isReadOnly && item.can_complete_test && can('analis') && (
                    <SectionCard
                        title="Catat Hasil Pengujian"
                        subtitle={`Pengujian dimulai ${date(item.test_started_on)} oleh ${item.analyst_name || 'analis'}.`}
                    >
                        <form
                            onSubmit={(event) =>
                                post(event, `${base}/selesai-uji`, complete)
                            }
                            className="grid gap-4 md:grid-cols-2"
                        >
                            <Field
                                label="Tanggal Selesai"
                                required
                                error={complete.errors.test_completed_on}
                            >
                                <DatePicker
                                    
                                    className={fieldClass}
                                    value={complete.data.test_completed_on}
                                    onChange={(event) =>
                                        complete.setData(
                                            'test_completed_on',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Catatan" error={complete.errors.notes}>
                                <input
                                    className={fieldClass}
                                    value={complete.data.notes}
                                    onChange={(event) =>
                                        complete.setData('notes', event.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Hasil Pengujian"
                                required
                                error={complete.errors.test_result}
                                className="md:col-span-2"
                            >
                                <NativeTextarea
                                    rows={5}
                                    value={complete.data.test_result}
                                    onChange={(event) =>
                                        complete.setData(
                                            'test_result',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <div className="md:col-span-2">
                                <Button disabled={complete.processing}>
                                    Simpan Hasil Pengujian
                                </Button>
                            </div>
                        </form>
                    </SectionCard>
                )}

                {!isReadOnly &&
                    item.can_prepare_lhu &&
                    can('koordinator_administrasi') && (
                        <SectionCard
                            title="Siapkan Draft LHU"
                            subtitle="Draft disusun Administrasi Laboratorium dari identitas permohonan dan hasil pengujian yang telah disetujui. Cetak draft untuk ditinjau sebelum pengesahan."
                        >
                            <form
                                onSubmit={(event) =>
                                    post(event, `${base}/lhu/draft`, prepare)
                                }
                                className="grid gap-4 md:grid-cols-2"
                            >
                                <Field
                                    label="Nomor LHU"
                                    error={prepare.errors.lhu_number}
                                >
                                    <input
                                        className={fieldClass}
                                        value={prepare.data.lhu_number}
                                        onChange={(event) =>
                                            prepare.setData(
                                                'lhu_number',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Kosongkan untuk nomor otomatis"
                                    />
                                </Field>
                                <Field
                                    label="Koordinator Administrasi"
                                    required
                                    error={
                                        prepare.errors.lhu_prepared_by_personnel_id
                                    }
                                >
                                    <NativeSelect
                                        value={
                                            prepare.data.lhu_prepared_by_personnel_id
                                        }
                                        onChange={(event) =>
                                            prepare.setData(
                                                'lhu_prepared_by_personnel_id',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {adminCoordinators.map((person) => (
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
                                    label="Kesimpulan"
                                    required
                                    error={prepare.errors.lhu_conclusion}
                                    className="md:col-span-2"
                                >
                                    <NativeTextarea
                                        rows={4}
                                        value={prepare.data.lhu_conclusion}
                                        onChange={(event) =>
                                            prepare.setData(
                                                'lhu_conclusion',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Catatan LHU"
                                    error={prepare.errors.lhu_notes}
                                    className="md:col-span-2"
                                >
                                    <NativeTextarea
                                        rows={2}
                                        value={prepare.data.lhu_notes}
                                        onChange={(event) =>
                                            prepare.setData(
                                                'lhu_notes',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <div className="md:col-span-2">
                                    <Button disabled={prepare.processing}>
                                        Simpan Draft LHU
                                    </Button>
                                </div>
                            </form>
                        </SectionCard>
                    )}

                {!isReadOnly &&
                    item.can_submit_lhu &&
                    can('koordinator_administrasi') && (
                        <SectionCard
                            title="Ajukan LHU untuk Pengesahan"
                            subtitle="Pastikan draft sudah dicetak dan ditinjau. Seluruh hasil uji harus berstatus disetujui."
                        >
                            <form
                                onSubmit={(event) =>
                                    post(
                                        event,
                                        `${base}/lhu/pengesahan-ajuan`,
                                        submitLhu,
                                    )
                                }
                                className="space-y-3"
                            >
                                <Field
                                    label="Catatan"
                                    error={submitLhu.errors.notes}
                                >
                                    <NativeTextarea
                                        rows={2}
                                        value={submitLhu.data.notes}
                                        onChange={(event) =>
                                            submitLhu.setData(
                                                'notes',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Button disabled={submitLhu.processing}>
                                    <ShieldCheck className="size-4" /> Ajukan
                                    Pengesahan
                                </Button>
                            </form>
                        </SectionCard>
                    )}

                {!isReadOnly &&
                    item.can_approve_lhu &&
                    can('kepala_laboratorium') && (
                        <SectionCard
                            title="Pengesahan Kepala Laboratorium"
                            subtitle={`LHU ${item.lhu_number || ''} menunggu pengesahan. Unggah PDF final setelah ditandatangani.`}
                        >
                            <form
                                onSubmit={(event) =>
                                    post(event, `${base}/lhu/pengesahan`, approve)
                                }
                                className="grid gap-4 md:grid-cols-2"
                            >
                                <Field
                                    label="Kepala Laboratorium"
                                    required
                                    error={approve.errors.approved_by_personnel_id}
                                >
                                    <NativeSelect
                                        value={approve.data.approved_by_personnel_id}
                                        onChange={(event) =>
                                            approve.setData(
                                                'approved_by_personnel_id',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {labHeads.map((person) => (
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
                                    label="File LHU Final (PDF)"
                                    error={approve.errors.lhu_file}
                                >
                                    <input
                                        type="file"
                                        accept="application/pdf,.pdf"
                                        className={fieldClass}
                                        onChange={(event) =>
                                            approve.setData(
                                                'lhu_file',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Catatan Pengesahan"
                                    error={approve.errors.lhu_approval_notes}
                                    className="md:col-span-2"
                                >
                                    <NativeTextarea
                                        rows={2}
                                        value={approve.data.lhu_approval_notes}
                                        onChange={(event) =>
                                            approve.setData(
                                                'lhu_approval_notes',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <div className="md:col-span-2">
                                    <Button disabled={approve.processing}>
                                        <FileCheck2 className="size-4" /> Setujui
                                        & Terbitkan LHU
                                    </Button>
                                </div>
                            </form>
                        </SectionCard>
                    )}

                {item.lhu_issued_on && !item.lhu_approved_by_name && (
                    <SectionCard
                        title="LHU Historis"
                        subtitle="Dokumen ini diterbitkan sebelum alur pengesahan Kepala Laboratorium diberlakukan."
                    >
                        <p className="text-sm text-muted-foreground">
                            Data historis dipertahankan apa adanya. Penerbitan
                            baru wajib melalui draft, pengajuan, dan pengesahan.
                        </p>
                    </SectionCard>
                )}

                {(item.lhu_number || item.can_handover) && (
                    <SectionCard
                        title="Laporan Hasil Uji"
                        subtitle="Status dokumen dan serah terima fisik kepada pelanggan."
                    >
                        {item.lhu_number && (
                            <div className="mb-4 flex flex-wrap items-center gap-3 rounded-lg border p-4">
                                <div className="flex-1">
                                    <p className="text-xs text-muted-foreground">
                                        Nomor LHU
                                    </p>
                                    <p className="font-semibold">
                                        {item.lhu_number}
                                        {item.lhu_revision > 1 && (
                                            <span className="ml-2 text-xs text-amber-600">
                                                Amandemen ke-{item.lhu_revision - 1}
                                            </span>
                                        )}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Terbit {date(item.lhu_issued_on)} ·{' '}
                                        {item.lhu_prepared_by_name || '—'}
                                        {item.lhu_approved_by_name &&
                                            ` · Disetujui ${item.lhu_approved_by_name}`}
                                    </p>
                                </div>
                                {item.lhu_file_url &&
                                    can('koordinator_administrasi') && (
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                        >
                                            <a href={item.lhu_file_url}>
                                                <ArrowDownToLine className="size-4" />{' '}
                                                Unduh PDF
                                            </a>
                                        </Button>
                                    )}
                                {can('koordinator_administrasi') && (
                                    <div className="flex flex-wrap gap-2">
                                        <Button asChild size="sm" variant="outline">
                                            <a
                                                href={item.print_lhu_receipt_url}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <ReceiptText className="size-4" />{' '}
                                                Tanda Terima LHU
                                            </a>
                                        </Button>
                                        <Button asChild size="sm">
                                            <a
                                                href={item.print_lhu_combined_url}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <Printer className="size-4" />{' '}
                                                LHU + Tanda Terima
                                            </a>
                                        </Button>
                                    </div>
                                )}
                            </div>
                        )}
                        {item.lhu_amendments.length > 0 && (
                            <div className="mb-4 rounded-lg border p-4">
                                <p className="mb-2 text-sm font-semibold">
                                    Riwayat Amandemen LHU
                                </p>
                                <div className="divide-y">
                                    {item.lhu_amendments.map((amendment) => (
                                        <div
                                            key={amendment.id}
                                            className="flex flex-wrap items-center justify-between gap-2 py-2 text-sm"
                                        >
                                            <div>
                                                <p className="font-medium">
                                                    {amendment.lhu_number}
                                                    <span className="ml-2 text-xs text-muted-foreground">
                                                        dari{' '}
                                                        {amendment.previous_lhu_number}
                                                    </span>
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {amendment.reason} ·{' '}
                                                    {dateTime(amendment.created_at)}
                                                </p>
                                            </div>
                                            <Button asChild size="sm" variant="outline">
                                                <a href={amendment.download_url}>
                                                    <Download className="size-4" />{t('common.download')}</a>
                                            </Button>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}
                        {!isReadOnly &&
                            item.can_amend_lhu &&
                            can('koordinator_administrasi') && (
                                <form
                                    onSubmit={(event) =>
                                        post(event, `${base}/lhu/amandemen`, amend)
                                    }
                                    className="mb-4 grid gap-3 rounded-lg border border-amber-200 bg-amber-50/50 p-4 md:grid-cols-2"
                                >
                                    <div className="md:col-span-2">
                                        <p className="text-sm font-semibold">
                                            Amandemen LHU
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            Versi baru diterbitkan sebagai amandemen; berkas dan nomor LHU sebelumnya tetap tersimpan.
                                        </p>
                                    </div>
                                    <Field
                                        label="Alasan Amandemen"
                                        required
                                        error={amend.errors.reason}
                                    >
                                        <NativeTextarea
                                            rows={2}
                                            value={amend.data.reason}
                                            onChange={(event) =>
                                                amend.setData('reason', event.target.value)
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Berkas LHU Amandemen (PDF)"
                                        required
                                        error={amend.errors.lhu_file}
                                    >
                                        <input
                                            type="file"
                                            accept="application/pdf,.pdf"
                                            className={fieldClass}
                                            onChange={(event) =>
                                                amend.setData(
                                                    'lhu_file',
                                                    event.target.files?.[0] ?? null,
                                                )
                                            }
                                        />
                                    </Field>
                                    <div className="md:col-span-2">
                                        <Button disabled={amend.processing}>
                                            Terbitkan Amandemen
                                        </Button>
                                    </div>
                                </form>
                            )}
                        {item.can_handover &&
                            can('pelayanan_konsumen') && (
                                <form
                                    onSubmit={(event) =>
                                        post(event, `${base}/serah-terima`, handover)
                                    }
                                    className="grid gap-4 md:grid-cols-2"
                                >
                                    <Field
                                        label="Tanggal Penyerahan"
                                        required
                                        error={handover.errors.handover_on}
                                    >
                                        <DatePicker
                                            
                                            className={fieldClass}
                                            value={handover.data.handover_on}
                                            onChange={(event) =>
                                                handover.setData(
                                                    'handover_on',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Penerima LHU"
                                        required
                                        error={handover.errors.handover_recipient}
                                    >
                                        <input
                                            className={fieldClass}
                                            value={handover.data.handover_recipient}
                                            onChange={(event) =>
                                                handover.setData(
                                                    'handover_recipient',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Metode Penyerahan"
                                        required
                                        error={handover.errors.handover_method}
                                    >
                                        <NativeSelect
                                            value={handover.data.handover_method}
                                            onChange={(event) =>
                                                handover.setData(
                                                    'handover_method',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="langsung">Langsung</option>
                                            <option value="elektronik">Elektronik</option>
                                        </NativeSelect>
                                    </Field>
                                    <Field
                                        label="Petugas Penyerah"
                                        required
                                        error={
                                            handover.errors.handover_by_personnel_id
                                        }
                                    >
                                        <NativeSelect
                                            value={
                                                handover.data.handover_by_personnel_id
                                            }
                                            onChange={(event) =>
                                                handover.setData(
                                                    'handover_by_personnel_id',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            {receivers.map((person) => (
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
                                        label="Bukti Tanda Terima / Kirim (PDF)"
                                        error={
                                            handover.errors.handover_receipt_file
                                        }
                                    >
                                        <input
                                            type="file"
                                            accept="application/pdf,.pdf"
                                            className={fieldClass}
                                            onChange={(event) =>
                                                handover.setData(
                                                    'handover_receipt_file',
                                                    event.target.files?.[0] ?? null,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Catatan"
                                        error={handover.errors.handover_notes}
                                    >
                                        <input
                                            className={fieldClass}
                                            value={handover.data.handover_notes}
                                            onChange={(event) =>
                                                handover.setData(
                                                    'handover_notes',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <div className="md:col-span-2">
                                        <Button disabled={handover.processing}>
                                            Catat Serah Terima
                                        </Button>
                                    </div>
                                </form>
                            )}
                        {item.handover_on && (
                            <div className="mt-4 rounded-lg border p-4 text-sm">
                                <p>
                                    Diserahkan kepada{' '}
                                    <strong>{item.handover_recipient}</strong> pada{' '}
                                    {date(item.handover_on)} secara{' '}
                                    {item.handover_method === 'elektronik'
                                        ? 'elektronik'
                                        : 'langsung'}{' '}
                                    oleh {item.handover_by_name || '—'}.
                                </p>
                                {item.handover_notes && (
                                    <p className="text-muted-foreground">
                                        {item.handover_notes}
                                    </p>
                                )}
                                {item.has_handover_receipt && (
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Bukti: {item.handover_receipt_original_name}
                                    </p>
                                )}
                            </div>
                        )}
                        {!isReadOnly &&
                            item.can_complete &&
                            can('koordinator_administrasi') && (
                                <form
                                    onSubmit={(event) =>
                                        post(event, `${base}/selesai`, finish)
                                    }
                                    className="mt-4 space-y-3 rounded-lg border border-emerald-200 bg-emerald-50/50 p-4"
                                >
                                    <p className="text-sm font-semibold">
                                        Tutup Permohonan
                                    </p>
                                    <Field
                                        label="Catatan Penutupan"
                                        error={finish.errors.notes}
                                    >
                                        <NativeTextarea
                                            rows={2}
                                            value={finish.data.notes}
                                            onChange={(event) =>
                                                finish.setData(
                                                    'notes',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Button disabled={finish.processing}>
                                        <FileCheck2 className="size-4" /> Selesaikan
                                        Permohonan
                                    </Button>
                                </form>
                            )}
                    </SectionCard>
                )}

                {(item.lhu_number || item.archives.length > 0 || item.has_signed_form) && (
                    <SectionCard
                        title="Arsip Dokumen Pengujian"
                        subtitle="Formulir bertanda tangan, lembar kerja, verifikasi, LHU, dan bukti penyerahan diarsipkan per nomor permohonan. Unggah versi baru tidak menghapus arsip sebelumnya."
                        actions={
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/arsip-pengujian">
                                    Lihat Rekap Arsip
                                </Link>
                            </Button>
                        }
                    >
                        <div className="space-y-5">
                            {item.can_archive && item.lhu_number && (
                                <div className="grid gap-4 lg:grid-cols-2">
                                    <form
                                        onSubmit={submitLhuArchive}
                                        className="space-y-3 rounded-lg border border-emerald-200 bg-emerald-50/50 p-4"
                                    >
                                        <p className="text-sm font-semibold">
                                            Unggah LHU
                                        </p>
                                        <Field
                                            label="Berkas PDF LHU"
                                            required
                                            error={lhuArchive.errors.pdf_file}
                                        >
                                            <input
                                                type="file"
                                                accept="application/pdf,.pdf"
                                                className={fieldClass}
                                                onChange={(event) =>
                                                    lhuArchive.setData(
                                                        'pdf_file',
                                                        event.target.files?.[0] ?? null,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Catatan Arsip"
                                            error={lhuArchive.errors.notes}
                                        >
                                            <input
                                                className={fieldClass}
                                                value={lhuArchive.data.notes}
                                                onChange={(event) =>
                                                    lhuArchive.setData(
                                                        'notes',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Button
                                            type="submit"
                                            size="sm"
                                            disabled={lhuArchive.processing}
                                            data-test="upload-lhu"
                                        >
                                            <Upload className="size-4" /> Unggah
                                            LHU
                                        </Button>
                                    </form>
                                    <form
                                        onSubmit={submitReceiptArchive}
                                        className="space-y-3 rounded-lg border border-emerald-200 bg-emerald-50/50 p-4"
                                    >
                                        <p className="text-sm font-semibold">
                                            Unggah Tanda Terima LHU
                                        </p>
                                        <Field
                                            label="Berkas PDF Tanda Terima"
                                            required
                                            error={receiptArchive.errors.pdf_file}
                                        >
                                            <input
                                                type="file"
                                                accept="application/pdf,.pdf"
                                                className={fieldClass}
                                                onChange={(event) =>
                                                    receiptArchive.setData(
                                                        'pdf_file',
                                                        event.target.files?.[0] ?? null,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Catatan Arsip"
                                            error={receiptArchive.errors.notes}
                                        >
                                            <input
                                                className={fieldClass}
                                                value={receiptArchive.data.notes}
                                                onChange={(event) =>
                                                    receiptArchive.setData(
                                                        'notes',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Button
                                            type="submit"
                                            size="sm"
                                            disabled={receiptArchive.processing}
                                            data-test="upload-receipt"
                                        >
                                            <Upload className="size-4" /> Unggah
                                            Tanda Terima
                                        </Button>
                                    </form>
                                </div>
                            )}
                            {[
                                'formulir_bertanda_tangan',
                                'lhu',
                                'tanda_terima',
                                'bukti_penyerahan',
                            ].map((type) => {
                                const files = item.archives.filter(
                                    (archive) => archive.record_type === type,
                                );
                                if (files.length === 0) return null;
                                const labels: Record<string, string> = {
                                    formulir_bertanda_tangan: 'Formulir Bertanda Tangan',
                                    lhu: 'Laporan Hasil Uji',
                                    tanda_terima: 'Tanda Terima LHU',
                                    bukti_penyerahan: 'Bukti Penyerahan',
                                };
                                return (
                                    <div key={type}>
                                        <p className="mb-2 text-sm font-semibold">
                                            {labels[type]}
                                        </p>
                                        <div className="divide-y rounded-lg border">
                                            {files.map((archive) => (
                                                <div
                                                    key={archive.id}
                                                    className="flex flex-wrap items-center gap-3 p-3"
                                                >
                                                    <div className="min-w-48 flex-1">
                                                        <p className="text-sm font-medium">
                                                            {archive.original_name}{' '}
                                                            <span className="text-xs text-muted-foreground">
                                                                · Versi{' '}
                                                                {archive.version}
                                                            </span>
                                                        </p>
                                                        <p className="text-xs text-muted-foreground">
                                                            {archive.uploaded_by_name || 'Sistem'}{' '}
                                                            ·{' '}
                                                            {dateTime(archive.uploaded_at)}
                                                        </p>
                                                    </div>
                                                    <Button
                                                        asChild
                                                        size="sm"
                                                        variant="outline"
                                                    >
                                                        <a href={archive.download_url}>
                                                            <Download className="size-4" />{t('common.download')}</a>
                                                    </Button>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </SectionCard>
                )}

                <SectionCard
                    title="Riwayat Proses"
                    subtitle={`${events.length} aktivitas tercatat`}
                >
                    <ol className="space-y-4">
                        {events.map((event) => (
                            <li
                                key={event.id}
                                className="border-l-2 border-emerald-200 pl-4"
                            >
                                <div className="flex flex-wrap items-center gap-2">
                                    <p className="text-sm font-medium">
                                        {event.action}
                                    </p>
                                    {event.decision && (
                                        <span className="rounded bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">
                                            {event.decision}
                                        </span>
                                    )}
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    {date(event.created_at)} ·{' '}
                                    {event.personnel_name ||
                                        event.user_name ||
                                        'Sistem'}
                                    {event.description
                                        ? ` · ${event.description}`
                                        : ''}
                                </p>
                            </li>
                        ))}
                    </ol>
                </SectionCard>
            </div>
        </>
    );
}

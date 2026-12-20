import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, CalendarDays, Pencil, Printer, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Field, inputClass, NativeTextarea } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Audit = {
    id: number;
    audit_code: string;
    status: string;
    status_label: string;
    scheduled_on: string | null;
    date_to: string | null;
    scope: string;
    lab_name: string | null;
    program: { name: string; year: number };
    auditor: { id: number; name: string; position: string };
};
type PlanItem = {
    id: number;
    day_date: string;
    time_start: string | null;
    time_end: string | null;
    area: string;
    activity: string;
    auditee_pic: string | null;
    auditor: string | null;
    auditor_origin_function: string | null;
};
type PlanForm = {
    day_date: string;
    time_start: string;
    time_end: string;
    area: string;
    activity: string;
    auditee_pic: string;
    auditor: string;
    auditor_origin_function: string;
};
type Props = {
    audit: Audit;
    planItems: PlanItem[];
    clauseOptions: string[];
    canManage: boolean;
};

const emptyForm = (date: string | null): PlanForm => ({
    day_date: date ?? new Date().toISOString().slice(0, 10),
    time_start: '',
    time_end: '',
    area: '',
    activity: '',
    auditee_pic: '',
    auditor: '',
    auditor_origin_function: '',
});

export default function AuditPlan({
    audit,
    planItems,
    clauseOptions,
}: Props) {
    const { t } = useI18n();
    const [editing, setEditing] = useState<number | null>(null);
    const form = useForm<PlanForm>(emptyForm(audit.scheduled_on));

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const url = `/iso-17025/audit-internal/${audit.id}/audit-plan`;
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setEditing(null);
            },
        };
        if (editing !== null) {
            form.patch(`${url}/${editing}`, options);
        } else {
            form.post(url, options);
        }
    };

    const openEdit = (item: PlanItem) => {
        setEditing(item.id);
        form.setData({
            day_date: item.day_date,
            time_start: item.time_start ?? '',
            time_end: item.time_end ?? '',
            area: item.area,
            activity: item.activity,
            auditee_pic: item.auditee_pic ?? '',
            auditor: item.auditor ?? '',
            auditor_origin_function: item.auditor_origin_function ?? '',
        });
    };

    const remove = (item: PlanItem) => {
        if (!window.confirm('Hapus jadwal audit ini?')) {
            return;
        }
        router.delete(
            `/iso-17025/audit-internal/${audit.id}/audit-plan/${item.id}`,
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title={`Audit Plan ${audit.audit_code}`} />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Laboratorium ISO 17025"
                    title="Jadwal / Audit Plan"
                    description="Ketua auditor menyusun jadwal pelaksanaan berdasarkan area, klausul, auditi, dan auditor."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/audit-internal">
                                    <ArrowLeft className="size-4" /> Daftar Audit
                                </Link>
                            </Button>
                            <Button asChild size="sm" variant="outline">
                                <Link href={`/iso-17025/audit-internal/${audit.id}`}>
                                    <CalendarDays className="size-4" /> Detail Audit
                                </Link>
                            </Button>
                            <Button asChild size="sm">
                                <a
                                    href={`/iso-17025/audit-internal/${audit.id}/audit-plan/cetak`}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer className="size-4" /> Cetak Audit Plan
                                </a>
                            </Button>
                        </div>
                    }
                />

                <SectionCard
                    title={audit.audit_code}
                    subtitle={`${audit.program.name} ${audit.program.year} · Ketua Auditor: ${audit.auditor.name}`}
                    icon={<CalendarDays className="size-4" />}
                >
                    <p className="text-sm text-muted-foreground">
                        Rencana pelaksanaan: {audit.scheduled_on || '-'}
                        {audit.date_to ? ` s.d. ${audit.date_to}` : ''} ·{' '}
                        {audit.lab_name || 'Laboratorium'}
                    </p>
                </SectionCard>

                <SectionCard
                    title={editing === null ? 'Tambah Jadwal' : 'Sunting Jadwal'}
                    subtitle="Isi hari/tanggal, waktu, area audit, kegiatan audit, auditi, dan auditor."
                    icon={<CalendarDays className="size-4" />}
                >
                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-4 md:grid-cols-3">
                            <Field
                                label={t('common.dayDate')}
                                required
                                error={form.errors.day_date}
                            >
                                <DatePicker
                                    className={inputClass}
                                    
                                    value={form.data.day_date}
                                    onChange={(event) =>
                                        form.setData(
                                            'day_date',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Waktu Mulai" error={form.errors.time_start}>
                                <input
                                    className={inputClass}
                                    type="time"
                                    value={form.data.time_start}
                                    onChange={(event) =>
                                        form.setData(
                                            'time_start',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Waktu Selesai" error={form.errors.time_end}>
                                <input
                                    className={inputClass}
                                    type="time"
                                    value={form.data.time_end}
                                    onChange={(event) =>
                                        form.setData(
                                            'time_end',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </div>
                        <Field label="Area Audit" required error={form.errors.area}>
                            <input
                                className={inputClass}
                                value={form.data.area}
                                onChange={(event) =>
                                    form.setData('area', event.target.value)
                                }
                                placeholder="Contoh: Laboratorium Kimia"
                            />
                        </Field>
                        <Field
                            label="Kegiatan Audit (Klausul ISO 17025:2017)"
                            required
                            error={form.errors.activity}
                        >
                            <NativeTextarea
                                value={form.data.activity}
                                onChange={(event) =>
                                    form.setData('activity', event.target.value)
                                }
                                placeholder="Contoh: Wawancara dan penelusuran bukti klausul 7.2"
                            />
                        </Field>
                        {clauseOptions.length > 0 && (
                            <div className="flex flex-wrap gap-2">
                                <span className="text-xs text-muted-foreground">
                                    Klausul tersedia:
                                </span>
                                {clauseOptions.map((clause) => (
                                    <button
                                        key={clause}
                                        type="button"
                                        className="rounded border px-2 py-0.5 text-xs hover:bg-muted"
                                        onClick={() =>
                                            form.setData(
                                                'activity',
                                                form.data.activity
                                                    ? `${form.data.activity}, ${clause}`
                                                    : `Pemeriksaan klausul ${clause}`,
                                            )
                                        }
                                    >
                                        {clause}
                                    </button>
                                ))}
                            </div>
                        )}
                        <div className="grid gap-4 md:grid-cols-3">
                            <Field label="Auditi (PIC)" error={form.errors.auditee_pic}>
                                <input
                                    className={inputClass}
                                    value={form.data.auditee_pic}
                                    onChange={(event) =>
                                        form.setData(
                                            'auditee_pic',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field label={t('common.auditor')} error={form.errors.auditor}>
                                <input
                                    className={inputClass}
                                    value={form.data.auditor}
                                    onChange={(event) =>
                                        form.setData('auditor', event.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Fungsi Asal Auditor"
                                error={form.errors.auditor_origin_function}
                            >
                                <input
                                    className={inputClass}
                                    value={form.data.auditor_origin_function}
                                    onChange={(event) =>
                                        form.setData(
                                            'auditor_origin_function',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </div>
                        <div className="flex justify-end gap-2">
                            {editing !== null && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        setEditing(null);
                                        form.reset();
                                    }}
                                >{t('common.cancel')}</Button>
                            )}
                            <Button type="submit" disabled={form.processing}>
                                {editing === null
                                    ? 'Tambah Jadwal'
                                    : 'Simpan Perubahan'}
                            </Button>
                        </div>
                    </form>
                </SectionCard>

                <SectionCard
                    title={`Daftar Jadwal (${planItems.length})`}
                    subtitle="Susunan kegiatan audit yang akan dicetak pada audit plan."
                    icon={<CalendarDays className="size-4" />}
                >
                    {planItems.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                            Belum ada jadwal. Gunakan formulir di atas untuk
                            menambah kegiatan audit.
                        </p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-225 text-sm">
                                <thead>
                                    <tr className="border-b text-left text-xs text-muted-foreground">
                                        <th className="px-2 py-2">{t('common.dayDate')}</th>
                                        <th className="px-2 py-2">{t('common.time')}</th>
                                        <th className="px-2 py-2">{t('common.area')}</th>
                                        <th className="px-2 py-2">{t('common.activity')}</th>
                                        <th className="px-2 py-2">{t('common.auditee')}</th>
                                        <th className="px-2 py-2">{t('common.auditor')}</th>
                                        <th className="px-2 py-2 text-right">{t('common.actions')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {planItems.map((item) => (
                                        <tr key={item.id}>
                                            <td className="px-2 py-3 align-top">
                                                {item.day_date}
                                            </td>
                                            <td className="px-2 py-3 align-top">
                                                {item.time_start || '-'}
                                                {item.time_end
                                                    ? ` - ${item.time_end}`
                                                    : ''}
                                            </td>
                                            <td className="px-2 py-3 align-top">
                                                {item.area}
                                            </td>
                                            <td className="px-2 py-3 align-top">
                                                {item.activity}
                                            </td>
                                            <td className="px-2 py-3 align-top">
                                                {item.auditee_pic || '-'}
                                            </td>
                                            <td className="px-2 py-3 align-top">
                                                {item.auditor || '-'}
                                            </td>
                                            <td className="px-2 py-3 text-right">
                                                <div className="flex justify-end gap-1">
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={() =>
                                                            openEdit(item)
                                                        }
                                                        aria-label="Sunting jadwal"
                                                    >
                                                        <Pencil className="size-4" />
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={() => remove(item)}
                                                        aria-label="Hapus jadwal"
                                                    >
                                                        <Trash2 className="size-4 text-rose-600" />
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </SectionCard>
            </div>
        </>
    );
}

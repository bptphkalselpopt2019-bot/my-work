import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, FileText, Plus, Printer, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import {
    Field,
    inputClass,
    NativeTextarea,
} from '@/components/sim/form';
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
type Personnel = {
    id: number;
    name: string;
    employee_number: string | null;
    position: string;
};
type AssignmentItem = {
    id?: number;
    iso_personnel_id: string;
    name: string;
    employee_number: string;
    position: string;
    team: string;
    is_lead: boolean;
};
type Props = {
    audit: Audit;
    letter: {
        id: number;
        letter_number: string | null;
        issued_on: string | null;
        notes: string | null;
        items: AssignmentItem[];
    } | null;
    personnel: Personnel[];
    canManage: boolean;
};

const emptyItem = (): AssignmentItem => ({
    iso_personnel_id: '',
    name: '',
    employee_number: '',
    position: '',
    team: 'Tim Audit Internal',
    is_lead: false,
});

export default function AuditAssignment({ audit, letter, personnel }: Props) {
    const { t } = useI18n();
    const [items, setItems] = useState<AssignmentItem[]>(
        letter?.items.length
            ? letter.items.map((item) => ({
                  ...item,
                  iso_personnel_id: item.iso_personnel_id
                      ? String(item.iso_personnel_id)
                      : '',
              }))
            : [emptyItem()],
    );
    const form = useForm({
        letter_number: letter?.letter_number ?? '',
        issued_on: letter?.issued_on ?? new Date().toISOString().slice(0, 10),
        notes: letter?.notes ?? '',
        items,
    });

    const updateItem = (index: number, patch: Partial<AssignmentItem>) => {
        const next = items.map((item, position) =>
            position === index ? { ...item, ...patch } : item,
        );
        setItems(next);
        form.setData('items', next);
    };

    const choosePerson = (index: number, personnelId: string) => {
        const person = personnel.find((entry) => String(entry.id) === personnelId);
        updateItem(index, {
            iso_personnel_id: personnelId,
            name: person?.name ?? '',
            employee_number: person?.employee_number ?? '',
            position: person?.position ?? '',
        });
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(`/iso-17025/audit-internal/${audit.id}/surat-tugas`, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title={`Surat Tugas ${audit.audit_code}`} />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Laboratorium ISO 17025"
                    title="Surat Tugas Audit Internal"
                    description="Susun daftar personel yang ditugaskan dalam audit berdasarkan program audit yang telah disetujui."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/audit-internal">
                                    <ArrowLeft className="size-4" /> Daftar Audit
                                </Link>
                            </Button>
                            <Button asChild size="sm" variant="outline">
                                <Link href={`/iso-17025/audit-internal/${audit.id}`}>
                                    <FileText className="size-4" /> Detail Audit
                                </Link>
                            </Button>
                            {letter && (
                                <Button asChild size="sm">
                                    <a
                                        href={`/iso-17025/audit-internal/${audit.id}/surat-tugas/cetak`}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <Printer className="size-4" /> Cetak Surat
                                        Tugas
                                    </a>
                                </Button>
                            )}
                        </div>
                    }
                />

                <SectionCard
                    title={audit.audit_code}
                    subtitle={`${audit.program.name} ${audit.program.year} · ${audit.scope}`}
                    icon={<FileText className="size-4" />}
                >
                    <div className="grid gap-3 text-sm md:grid-cols-3">
                        <div>
                            <span className="text-muted-foreground">{t('common.auditee')}</span>
                            <p className="font-medium">
                                {audit.lab_name || 'Belum diisi'}
                            </p>
                        </div>
                        <div>
                            <span className="text-muted-foreground">
                                Mulai Audit
                            </span>
                            <p className="font-medium">
                                {audit.scheduled_on || '-'}
                            </p>
                        </div>
                        <div>
                            <span className="text-muted-foreground">
                                Ketua Auditor
                            </span>
                            <p className="font-medium">
                                {audit.auditor.name}
                            </p>
                        </div>
                    </div>
                </SectionCard>

                <SectionCard
                    title="Formulir Surat Tugas"
                    subtitle="Nomor surat, tanggal penerbitan, dan daftar personel tim audit internal."
                    icon={<FileText className="size-4" />}
                >
                    <form onSubmit={submit} className="space-y-5">
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Nomor Surat"
                                error={form.errors.letter_number}
                            >
                                <input
                                    className={inputClass}
                                    value={form.data.letter_number}
                                    onChange={(event) =>
                                        form.setData(
                                            'letter_number',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Diotomatis jika kosong"
                                />
                            </Field>
                            <Field
                                label="Tanggal Penerbitan"
                                required
                                error={form.errors.issued_on}
                            >
                                <DatePicker
                                    className={inputClass}
                                    
                                    value={form.data.issued_on}
                                    onChange={(event) =>
                                        form.setData(
                                            'issued_on',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </div>

                        <div className="space-y-3">
                            <div className="flex items-center justify-between">
                                <div>
                                    <p className="text-sm font-semibold">
                                        Daftar Personel
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        Nama, NIP, jabatan, dan tim audit internal.
                                    </p>
                                </div>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() => {
                                        const next = [...items, emptyItem()];
                                        setItems(next);
                                        form.setData('items', next);
                                    }}
                                >
                                    <Plus className="size-4" /> Tambah Personel
                                </Button>
                            </div>

                            {items.map((item, index) => (
                                <div
                                    key={`${item.id ?? 'new'}-${index}`}
                                    className="grid gap-3 rounded-lg border bg-muted/20 p-3 md:grid-cols-[1.2fr_1fr_1fr_1fr_auto]"
                                >
                                    <Field label="Personel">
                                        <select
                                            className={inputClass}
                                            value={item.iso_personnel_id}
                                            onChange={(event) =>
                                                choosePerson(
                                                    index,
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">{t('common.manual')}</option>
                                            {personnel.map((person) => (
                                                <option
                                                    key={person.id}
                                                    value={person.id}
                                                >
                                                    {person.name} · {person.position}
                                                </option>
                                            ))}
                                        </select>
                                    </Field>
                                    <Field label={t('common.name')} required>
                                        <input
                                            className={inputClass}
                                            value={item.name}
                                            onChange={(event) =>
                                                updateItem(index, {
                                                    name: event.target.value,
                                                })
                                            }
                                        />
                                    </Field>
                                    <Field label="NIP">
                                        <input
                                            className={inputClass}
                                            value={item.employee_number ?? ''}
                                            onChange={(event) =>
                                                updateItem(index, {
                                                    employee_number:
                                                        event.target.value,
                                                })
                                            }
                                        />
                                    </Field>
                                    <Field label="Jabatan">
                                        <input
                                            className={inputClass}
                                            value={item.position ?? ''}
                                            onChange={(event) =>
                                                updateItem(index, {
                                                    position: event.target.value,
                                                })
                                            }
                                        />
                                    </Field>
                                    <div className="flex items-end gap-2">
                                        <label className="flex items-center gap-1 text-xs">
                                            <input
                                                type="checkbox"
                                                checked={item.is_lead}
                                                onChange={(event) =>
                                                    updateItem(index, {
                                                        is_lead:
                                                            event.target.checked,
                                                    })
                                                }
                                            />
                                            Ketua
                                        </label>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => {
                                                if (items.length === 1) {
                                                    return;
                                                }
                                                const next = items.filter(
                                                    (_, position) =>
                                                        position !== index,
                                                );
                                                setItems(next);
                                                form.setData('items', next);
                                            }}
                                            aria-label="Hapus personel"
                                        >
                                            <Trash2 className="size-4 text-rose-600" />
                                        </Button>
                                    </div>
                                    <div className="md:col-span-5">
                                        <Field label="Tim Audit Internal">
                                            <input
                                                className={inputClass}
                                                value={item.team ?? ''}
                                                onChange={(event) =>
                                                    updateItem(index, {
                                                        team: event.target.value,
                                                    })
                                                }
                                            />
                                        </Field>
                                    </div>
                                </div>
                            ))}
                            {form.errors['items.0.name'] && (
                                <p className="text-sm text-rose-600">
                                    {form.errors['items.0.name']}
                                </p>
                            )}
                        </div>

                        <Field label="Keterangan" error={form.errors.notes}>
                            <NativeTextarea
                                value={form.data.notes}
                                onChange={(event) =>
                                    form.setData('notes', event.target.value)
                                }
                            />
                        </Field>

                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                Simpan Surat Tugas
                            </Button>
                        </div>
                    </form>
                </SectionCard>
            </div>
        </>
    );
}

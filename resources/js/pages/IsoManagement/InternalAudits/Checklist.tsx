import { useI18n } from '@/hooks/use-i18n';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ClipboardList,
    ExternalLink,
    Pencil,
    Plus,
    Printer,
    Trash2,
} from 'lucide-react';
import { useMemo, useState } from 'react';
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

type Audit = {
    id: number;
    audit_code: string;
    status: string;
    status_label: string;
    program_name: string;
    year: number;
    scope: string;
    auditor_name: string;
};
type ChecklistItem = {
    id: number;
    parent_id: number | null;
    kind: string;
    sort_order: number;
    clause: string | null;
    requirement: string;
    considerations: string | null;
    status: string;
    status_label: string;
    notes: string | null;
    evidence: string | null;
};
type ItemForm = {
    parent_id: string;
    kind: string;
    clause: string;
    requirement: string;
    considerations: string;
};
type Props = {
    audits: Audit[];
    selectedAudit: Audit | null;
    selectedAuditId: number | null;
    checklistItems: ChecklistItem[];
    checklistKinds: Record<string, string>;
    checkResults: Record<string, string>;
    printUrl: string | null;
    canManage: boolean;
};

type ChecklistNode = ChecklistItem & { depth: number };

function orderHierarchy(items: ChecklistItem[]): ChecklistNode[] {
    const children = new Map<number | null, ChecklistItem[]>();
    items.forEach((item) => {
        const key = item.parent_id ?? null;
        children.set(key, [...(children.get(key) ?? []), item]);
    });
    const result: ChecklistNode[] = [];
    const visited = new Set<number>();
    const walk = (parentId: number | null, depth: number) => {
        (children.get(parentId) ?? []).forEach((item) => {
            if (visited.has(item.id)) {
                return;
            }
            visited.add(item.id);
            result.push({ ...item, depth });
            walk(item.id, depth + 1);
        });
    };
    walk(null, 0);
    items.forEach((item) => {
        if (!visited.has(item.id)) {
            result.push({ ...item, depth: 0 });
        }
    });

    return result;
}

export default function InternalAuditChecklist({
    audits,
    selectedAudit,
    selectedAuditId,
    checklistItems,
    checklistKinds,
    checkResults,
    printUrl,
}: Props) {
    const { t } = useI18n();
    const [createOpen, setCreateOpen] = useState(false);
    const [editing, setEditing] = useState<ChecklistItem | null>(null);
    const emptyForm = useMemo<ItemForm>(
        () => ({
            parent_id: '',
            kind: 'item',
            clause: '',
            requirement: '',
            considerations: '',
        }),
        [],
    );
    const createForm = useForm<ItemForm>({ ...emptyForm });
    const editForm = useForm<ItemForm>({ ...emptyForm });
    const orderedItems = useMemo(
        () => orderHierarchy(checklistItems),
        [checklistItems],
    );

    const switchAudit = (auditId: string) => {
        router.get(
            '/iso-17025/audit-internal/daftar-periksa',
            { audit: auditId },
            { preserveState: true, replace: true },
        );
    };

    const openEdit = (item: ChecklistItem) => {
        setEditing(item);
        editForm.setData({
            parent_id: item.parent_id ? String(item.parent_id) : '',
            kind: item.kind || 'item',
            clause: item.clause || '',
            requirement: item.requirement,
            considerations: item.considerations || '',
        });
    };

    const closeEdit = () => {
        setEditing(null);
        editForm.reset();
    };

    const submitCreate = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!selectedAudit) {
            return;
        }
        createForm.post(
            `/iso-17025/audit-internal/daftar-periksa/${selectedAudit.id}/butir`,
            {
                preserveScroll: true,
                onSuccess: () => {
                    createForm.reset();
                    setCreateOpen(false);
                },
            },
        );
    };

    const submitEdit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!selectedAudit || !editing) {
            return;
        }
        editForm.patch(
            `/iso-17025/audit-internal/daftar-periksa/${selectedAudit.id}/butir/${editing.id}`,
            {
                preserveScroll: true,
                onSuccess: closeEdit,
            },
        );
    };

    const removeItem = (item: ChecklistItem) => {
        if (!selectedAudit || !window.confirm('Hapus butir checklist ini?')) {
            return;
        }
        router.delete(
            `/iso-17025/audit-internal/daftar-periksa/${selectedAudit.id}/butir/${item.id}`,
            { preserveScroll: true },
        );
    };

    const parentOptions = (
        <>
            <option value="">{t('common.noParent')}</option>
            {checklistItems.map((item) => (
                <option key={item.id} value={item.id}>
                    {item.clause ? `${item.clause} · ` : ''}
                    {item.requirement.slice(0, 80)}
                </option>
            ))}
        </>
    );

    const formFields = (form: typeof createForm) => (
        <>
            <div className="grid gap-3 md:grid-cols-2">
                <Field label="Jenis Butir" error={form.errors.kind}>
                    <NativeSelect
                        value={form.data.kind}
                        onChange={(event) =>
                            form.setData('kind', event.target.value)
                        }
                    >
                        {Object.entries(checklistKinds).map(
                            ([key, label]) => (
                                <option key={key} value={key}>
                                    {label}
                                </option>
                            ),
                        )}
                    </NativeSelect>
                </Field>
                <Field label="Butir Induk" error={form.errors.parent_id}>
                    <NativeSelect
                        value={form.data.parent_id}
                        onChange={(event) =>
                            form.setData('parent_id', event.target.value)
                        }
                    >
                        {parentOptions}
                    </NativeSelect>
                </Field>
            </div>
            <Field label="Klausul" error={form.errors.clause}>
                <input
                    className={inputClass}
                    value={form.data.clause}
                    onChange={(event) =>
                        form.setData('clause', event.target.value)
                    }
                    placeholder="Contoh: 4.1.2 atau 4. Ketentuan Umum"
                />
            </Field>
            <Field
                label="Deskripsi / Pertanyaan"
                required
                error={form.errors.requirement}
            >
                <NativeTextarea
                    rows={3}
                    value={form.data.requirement}
                    onChange={(event) =>
                        form.setData('requirement', event.target.value)
                    }
                />
            </Field>
            <Field
                label="Pertimbangan (opsional)"
                error={form.errors.considerations}
            >
                <NativeTextarea
                    rows={3}
                    value={form.data.considerations}
                    onChange={(event) =>
                        form.setData('considerations', event.target.value)
                    }
                    placeholder="Satu pertimbangan per baris, misalnya: Tinjauan Manajemen"
                />
            </Field>
        </>
    );

    return (
        <>
            <Head title="Daftar Periksa Audit Internal" />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Laboratorium ISO 17025"
                    title="Daftar Periksa Audit Internal"
                    description="Susun daftar periksa bertingkat sesuai SNI ISO/IEC 17025:2017; hasil Yes, No, dan N.A. menjadi bukti pelaksanaan klausul."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/audit-internal">
                                    <ArrowLeft className="size-4" /> Daftar Audit
                                </Link>
                            </Button>
                            {selectedAudit && (
                                <>
                                    <Button asChild size="sm" variant="outline">
                                        <Link
                                            href={`/iso-17025/audit-internal/${selectedAudit.id}`}
                                        >
                                            <ExternalLink className="size-4" />{' '}
                                            Detail Audit
                                        </Link>
                                    </Button>
                                    {printUrl && (
                                        <Button asChild size="sm" variant="outline">
                                            <a
                                                href={printUrl}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <Printer className="size-4" />{' '}
                                                Cetak
                                            </a>
                                        </Button>
                                    )}
                                </>
                            )}
                        </div>
                    }
                />

                <SectionCard
                    title="Audit Tujuan"
                    subtitle="Pilih jadwal audit yang daftar periksanya akan dikelola."
                    icon={<ClipboardList className="size-4" />}
                >
                    {audits.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                            Belum ada audit terjadwal atau berlangsung yang
                            dapat diakses.
                        </p>
                    ) : (
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field label="Jadwal Audit" required>
                                <NativeSelect
                                    value={
                                        selectedAuditId
                                            ? String(selectedAuditId)
                                            : ''
                                    }
                                    onChange={(event) =>
                                        switchAudit(event.target.value)
                                    }
                                >
                                    {audits.map((audit) => (
                                        <option
                                            key={audit.id}
                                            value={audit.id}
                                        >
                                            {audit.audit_code} ·{' '}
                                            {audit.program_name} {audit.year}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            {selectedAudit && (
                                <div className="rounded-lg border bg-muted/20 p-3 text-sm">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-semibold">
                                            {selectedAudit.audit_code}
                                        </span>
                                        <StatusBadge
                                            value={selectedAudit.status}
                                            label={selectedAudit.status_label}
                                        />
                                    </div>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Auditor: {selectedAudit.auditor_name}
                                    </p>
                                    <p className="mt-1 line-clamp-2 text-xs">
                                        {selectedAudit.scope}
                                    </p>
                                </div>
                            )}
                        </div>
                    )}
                </SectionCard>

                <SectionCard
                    title={`Daftar Periksa (${checklistItems.length})`}
                    subtitle="Struktur bertingkat: kelompok klausul, klausul, lalu pertanyaan pemeriksaan."
                    icon={<ClipboardList className="size-4" />}
                    actions={
                        <Button
                            size="sm"
                            onClick={() => setCreateOpen(true)}
                            disabled={!selectedAudit}
                        >
                            <Plus className="size-4" /> Tambah Butir
                        </Button>
                    }
                >
                    {!selectedAudit ? (
                        <p className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                            Pilih audit terlebih dahulu.
                        </p>
                    ) : checklistItems.length === 0 ? (
                        <div className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                            Daftar periksa masih kosong. Gunakan tombol
                            <span className="font-semibold text-foreground">
                                {' '}
                                Tambah Butir
                            </span>{' '}
                            di atas untuk membuat butir pertama.
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-225 text-sm">
                                <thead>
                                    <tr className="border-b text-left text-xs text-muted-foreground">
                                        <th className="w-32 px-3 py-2">
                                            Klausul
                                        </th>
                                        <th className="px-3 py-2">
                                            Deskripsi / Pertanyaan
                                        </th>
                                        <th className="w-32 px-3 py-2">
                                            Hasil
                                        </th>
                                        <th className="w-28 px-3 py-2 text-right">{t('common.actions')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {orderedItems.map((item) => {
                                        const heading =
                                            item.kind === 'group' ||
                                            item.kind === 'clause';
                                        const result =
                                            item.status === 'sesuai'
                                                ? 'yes'
                                                : item.status ===
                                                    'tidak_sesuai'
                                                  ? 'no'
                                                  : item.status ===
                                                      'tidak_berlaku'
                                                    ? 'na'
                                                    : null;
                                        return (
                                            <tr
                                                key={item.id}
                                                className={
                                                    heading
                                                        ? 'bg-muted/40 font-semibold'
                                                        : ''
                                                }
                                            >
                                                <td
                                                    className="px-3 py-3 align-top font-mono text-xs font-semibold text-emerald-700"
                                                    style={{
                                                        paddingLeft: `${
                                                            12 + item.depth * 18
                                                        }px`,
                                                    }}
                                                >
                                                    {item.clause || '—'}
                                                </td>
                                                <td className="px-3 py-3 align-top">
                                                    <p>{item.requirement}</p>
                                                    {item.considerations && (
                                                        <div className="mt-1 text-xs text-muted-foreground">
                                                            <span className="font-semibold">
                                                                Pertimbangkan:
                                                            </span>
                                                            <ul className="mt-0.5 list-inside list-disc">
                                                                {item.considerations
                                                                    .split('\n')
                                                                    .filter(
                                                                        Boolean,
                                                                    )
                                                                    .map(
                                                                        (
                                                                            line,
                                                                            index,
                                                                        ) => (
                                                                            <li
                                                                                key={
                                                                                    index
                                                                                }
                                                                            >
                                                                                {line}
                                                                            </li>
                                                                        ),
                                                                    )}
                                                            </ul>
                                                        </div>
                                                    )}
                                                    {item.notes && (
                                                        <p className="mt-1 text-xs text-muted-foreground">
                                                            Keterangan:{' '}
                                                            {item.notes}
                                                        </p>
                                                    )}
                                                    {item.evidence && (
                                                        <p className="mt-1 text-xs text-muted-foreground">
                                                            Bukti: {item.evidence}
                                                        </p>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 align-top">
                                                    {heading ? (
                                                        <span className="text-xs text-muted-foreground">
                                                            {checklistKinds[
                                                                item.kind
                                                            ] || item.kind}
                                                        </span>
                                                    ) : (
                                                        <div className="space-y-1">
                                                            <StatusBadge
                                                                value={
                                                                    item.status
                                                                }
                                                                label={
                                                                    result
                                                                        ? checkResults[
                                                                              result
                                                                          ] ||
                                                                          item.status_label
                                                                        : item.status_label
                                                                }
                                                            />
                                                            {result && (
                                                                <p className="text-xs text-muted-foreground">
                                                                    {
                                                                        checkResults[
                                                                            result
                                                                        ]
                                                                    }
                                                                </p>
                                                            )}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 align-top text-right">
                                                    <div className="flex justify-end gap-1">
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="ghost"
                                                            onClick={() =>
                                                                openEdit(item)
                                                            }
                                                            aria-label="Sunting butir"
                                                        >
                                                            <Pencil className="size-4" />
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="ghost"
                                                            onClick={() =>
                                                                removeItem(item)
                                                            }
                                                            aria-label="Hapus butir"
                                                            className="text-rose-600 hover:text-rose-700"
                                                        >
                                                            <Trash2 className="size-4" />
                                                        </Button>
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}
                </SectionCard>
            </div>

            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tambah Butir Daftar Periksa</DialogTitle>
                        <DialogDescription>
                            Tulis klausul, deskripsi, dan pertimbangan pemeriksaan
                            untuk {selectedAudit?.audit_code}.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitCreate} className="space-y-4">
                        {formFields(createForm)}
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setCreateOpen(false)}
                            >{t('common.cancel')}</Button>
                            <Button
                                type="submit"
                                disabled={createForm.processing}
                            >
                                Simpan Butir
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={editing !== null}
                onOpenChange={(open) => !open && closeEdit()}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Sunting Butir Daftar Periksa</DialogTitle>
                        <DialogDescription>
                            Ubah hierarki, klausul, atau redaksi kriteria sesuai
                            daftar periksa Anda.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitEdit} className="space-y-4">
                        {formFields(editForm)}
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={closeEdit}
                            >{t('common.cancel')}</Button>
                            <Button
                                type="submit"
                                disabled={editForm.processing}
                            >
                                Simpan Perubahan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

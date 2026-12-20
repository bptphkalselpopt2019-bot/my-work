import { Head, useForm } from '@inertiajs/react';
import { Beaker, FlaskConical, Pencil, Plus, Save } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Field, inputClass, NativeTextarea } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';

import { useI18n } from '@/hooks/use-i18n';
type Method = {
    id: number;
    code: string;
    name: string;
    revision: string | null;
    description: string | null;
    is_active: boolean;
};
type Reagent = {
    id: number;
    code: string;
    name: string;
    specification: string | null;
    manufacturer: string | null;
    is_active: boolean;
};
type MethodData = {
    code: string;
    name: string;
    revision: string;
    description: string;
    is_active: boolean;
};
type ReagentData = {
    code: string;
    name: string;
    specification: string;
    manufacturer: string;
    is_active: boolean;
};

const emptyMethod: MethodData = {
    code: '',
    name: '',
    revision: '',
    description: '',
    is_active: true,
};
const emptyReagent: ReagentData = {
    code: '',
    name: '',
    specification: '',
    manufacturer: '',
    is_active: true,
};

export default function TestCatalogIndex({
    methods,
    reagents,
    canManage,
}: {
    methods: Method[];
    reagents: Reagent[];
    canManage: boolean;
}) {
    const { t } = useI18n();
    const [methodId, setMethodId] = useState<number | null>(null);
    const [reagentId, setReagentId] = useState<number | null>(null);
    const methodForm = useForm<MethodData>({ ...emptyMethod });
    const reagentForm = useForm<ReagentData>({ ...emptyReagent });

    const saveMethod = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                methodForm.reset();
                setMethodId(null);
            },
        };
        if (methodId) {
            methodForm.patch(
                `/iso-17025/metode-reagen/metode/${methodId}`,
                options,
            );
        } else {
            methodForm.post('/iso-17025/metode-reagen/metode', options);
        }
    };
    const saveReagent = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                reagentForm.reset();
                setReagentId(null);
            },
        };
        if (reagentId) {
            reagentForm.patch(
                `/iso-17025/metode-reagen/reagen/${reagentId}`,
                options,
            );
        } else {
            reagentForm.post('/iso-17025/metode-reagen/reagen', options);
        }
    };

    return (
        <>
            <Head title="Metode dan Reagen ISO 17025" />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Laboratorium ISO 17025"
                    title="Metode & Bahan Pengujian"
                    description="Kelola pilihan metode dan reagen yang tersedia untuk dicantumkan pada permohonan pengujian."
                />
                <div className="grid gap-5 xl:grid-cols-2">
                    <SectionCard
                        title="Metode Pengujian"
                        subtitle={`${methods.length} metode terdaftar`}
                    >
                        {canManage && (
                            <form
                                onSubmit={saveMethod}
                                className="mb-5 space-y-3 rounded-lg border p-4"
                            >
                                <h3 className="flex items-center gap-2 text-sm font-semibold">
                                    {methodId ? (
                                        <Pencil className="size-4" />
                                    ) : (
                                        <Plus className="size-4" />
                                    )}
                                    {methodId ? 'Ubah Metode' : 'Tambah Metode'}
                                </h3>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <Field
                                        label="Kode Metode"
                                        required
                                        error={methodForm.errors.code}
                                    >
                                        <input
                                            required
                                            className={inputClass}
                                            value={methodForm.data.code}
                                            onChange={(event) =>
                                                methodForm.setData(
                                                    'code',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Nama Metode"
                                        required
                                        error={methodForm.errors.name}
                                    >
                                        <input
                                            required
                                            className={inputClass}
                                            value={methodForm.data.name}
                                            onChange={(event) =>
                                                methodForm.setData(
                                                    'name',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Versi / Revisi"
                                        error={methodForm.errors.revision}
                                    >
                                        <input
                                            className={inputClass}
                                            value={methodForm.data.revision}
                                            onChange={(event) =>
                                                methodForm.setData(
                                                    'revision',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label={t('common.description')}
                                        error={methodForm.errors.description}
                                        className="sm:col-span-2"
                                    >
                                        <NativeTextarea
                                            rows={2}
                                            value={methodForm.data.description}
                                            onChange={(event) =>
                                                methodForm.setData(
                                                    'description',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    {methodId && (
                                        <label className="flex items-center gap-2 text-sm sm:col-span-2">
                                            <input
                                                type="checkbox"
                                                checked={
                                                    methodForm.data.is_active
                                                }
                                                onChange={(event) =>
                                                    methodForm.setData(
                                                        'is_active',
                                                        event.target.checked,
                                                    )
                                                }
                                            />
                                            Aktif untuk permohonan baru
                                        </label>
                                    )}
                                </div>
                                <div className="flex gap-2">
                                    <Button
                                        type="submit"
                                        size="sm"
                                        disabled={methodForm.processing}
                                    >
                                        <Save className="size-4" />{' '}
                                        {methodForm.processing
                                            ? 'Menyimpan...'
                                            : 'Simpan Metode'}
                                    </Button>
                                    {methodId && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() => {
                                                methodForm.reset();
                                                setMethodId(null);
                                            }}
                                        >{t('common.cancel')}</Button>
                                    )}
                                </div>
                            </form>
                        )}
                        <div className="space-y-2">
                            {methods.map((method) => (
                                <div
                                    key={method.id}
                                    className="flex flex-wrap items-center gap-3 rounded-md border p-3"
                                >
                                    <FlaskConical className="size-4 shrink-0 text-emerald-700" />
                                    <div className="min-w-0 flex-1">
                                        <p className="text-sm font-semibold">
                                            {method.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {method.code}
                                            {method.revision
                                                ? ` · ${method.revision}`
                                                : ''}
                                        </p>
                                    </div>
                                    <StatusBadge
                                        value={
                                            method.is_active
                                                ? 'aktif'
                                                : 'nonaktif'
                                        }
                                        label={
                                            method.is_active
                                                ? 'Aktif'
                                                : 'Nonaktif'
                                        }
                                    />
                                    {canManage && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() => {
                                                setMethodId(method.id);
                                                methodForm.setData({
                                                    code: method.code,
                                                    name: method.name,
                                                    revision:
                                                        method.revision || '',
                                                    description:
                                                        method.description ||
                                                        '',
                                                    is_active: method.is_active,
                                                });
                                            }}
                                        >
                                            <Pencil className="size-3.5" />{t('common.edit')}</Button>
                                    )}
                                </div>
                            ))}
                            {methods.length === 0 && (
                                <p className="py-4 text-center text-sm text-muted-foreground">
                                    Belum ada metode pengujian.
                                </p>
                            )}
                        </div>
                    </SectionCard>

                    <SectionCard
                        title="Bahan / Reagen"
                        subtitle={`${reagents.length} bahan/reagen terdaftar`}
                    >
                        {canManage && (
                            <form
                                onSubmit={saveReagent}
                                className="mb-5 space-y-3 rounded-lg border p-4"
                            >
                                <h3 className="flex items-center gap-2 text-sm font-semibold">
                                    {reagentId ? (
                                        <Pencil className="size-4" />
                                    ) : (
                                        <Plus className="size-4" />
                                    )}
                                    {reagentId
                                        ? 'Ubah Bahan / Reagen'
                                        : 'Tambah Bahan / Reagen'}
                                </h3>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <Field
                                        label="Kode"
                                        required
                                        error={reagentForm.errors.code}
                                    >
                                        <input
                                            required
                                            className={inputClass}
                                            value={reagentForm.data.code}
                                            onChange={(event) =>
                                                reagentForm.setData(
                                                    'code',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label={t('common.name')}
                                        required
                                        error={reagentForm.errors.name}
                                    >
                                        <input
                                            required
                                            className={inputClass}
                                            value={reagentForm.data.name}
                                            onChange={(event) =>
                                                reagentForm.setData(
                                                    'name',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Spesifikasi / Grade"
                                        error={reagentForm.errors.specification}
                                    >
                                        <input
                                            className={inputClass}
                                            value={
                                                reagentForm.data.specification
                                            }
                                            onChange={(event) =>
                                                reagentForm.setData(
                                                    'specification',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Produsen"
                                        error={reagentForm.errors.manufacturer}
                                    >
                                        <input
                                            className={inputClass}
                                            value={
                                                reagentForm.data.manufacturer
                                            }
                                            onChange={(event) =>
                                                reagentForm.setData(
                                                    'manufacturer',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    {reagentId && (
                                        <label className="flex items-center gap-2 text-sm sm:col-span-2">
                                            <input
                                                type="checkbox"
                                                checked={
                                                    reagentForm.data.is_active
                                                }
                                                onChange={(event) =>
                                                    reagentForm.setData(
                                                        'is_active',
                                                        event.target.checked,
                                                    )
                                                }
                                            />
                                            Aktif untuk permohonan baru
                                        </label>
                                    )}
                                </div>
                                <div className="flex gap-2">
                                    <Button
                                        type="submit"
                                        size="sm"
                                        disabled={reagentForm.processing}
                                    >
                                        <Save className="size-4" />{' '}
                                        {reagentForm.processing
                                            ? 'Menyimpan...'
                                            : 'Simpan Bahan / Reagen'}
                                    </Button>
                                    {reagentId && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() => {
                                                reagentForm.reset();
                                                setReagentId(null);
                                            }}
                                        >{t('common.cancel')}</Button>
                                    )}
                                </div>
                            </form>
                        )}
                        <div className="space-y-2">
                            {reagents.map((reagent) => (
                                <div
                                    key={reagent.id}
                                    className="flex flex-wrap items-center gap-3 rounded-md border p-3"
                                >
                                    <Beaker className="size-4 shrink-0 text-sky-700" />
                                    <div className="min-w-0 flex-1">
                                        <p className="text-sm font-semibold">
                                            {reagent.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {reagent.code}
                                            {reagent.specification
                                                ? ` · ${reagent.specification}`
                                                : ''}
                                            {reagent.manufacturer
                                                ? ` · ${reagent.manufacturer}`
                                                : ''}
                                        </p>
                                    </div>
                                    <StatusBadge
                                        value={
                                            reagent.is_active
                                                ? 'aktif'
                                                : 'nonaktif'
                                        }
                                        label={
                                            reagent.is_active
                                                ? 'Aktif'
                                                : 'Nonaktif'
                                        }
                                    />
                                    {canManage && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() => {
                                                setReagentId(reagent.id);
                                                reagentForm.setData({
                                                    code: reagent.code,
                                                    name: reagent.name,
                                                    specification:
                                                        reagent.specification ||
                                                        '',
                                                    manufacturer:
                                                        reagent.manufacturer ||
                                                        '',
                                                    is_active:
                                                        reagent.is_active,
                                                });
                                            }}
                                        >
                                            <Pencil className="size-3.5" />{t('common.edit')}</Button>
                                    )}
                                </div>
                            ))}
                            {reagents.length === 0 && (
                                <p className="py-4 text-center text-sm text-muted-foreground">
                                    Belum ada bahan atau reagen.
                                </p>
                            )}
                        </div>
                    </SectionCard>
                </div>
            </div>
        </>
    );
}

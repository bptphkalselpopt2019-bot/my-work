import { Head, router, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    LoaderCircle,
    Save,
    Search,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { optService } from '@/api';
import { AreaInput } from '@/components/domain';
import { MasterDataReferenceBar } from '@/components/master-data';
import { Field, inputClass, NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import { useLoading } from '@/hooks/use-loading';
import { AREA_FIELD_GROUPS, formatArea, groupSum } from '@/lib/opt-area';
import type { FormProps, OptAreaRecord } from '@/types/opt-area';

import { useI18n } from '@/hooks/use-i18n';
type Errors = Record<string, string>;

type DuplicateResult = {
    duplicate: boolean;
    record?: {
        id: number;
        label: string;
        url: string;
        edit_url: string;
    } | null;
    errors?: Record<string, string>;
};

const emptyValues = (record: OptAreaRecord | null): Record<string, string> => {
    const now = new Date();
    const values: Record<string, string> = {
        provinsi_id: record ? String(record.provinsi_id) : '',
        kabupaten_id: record ? String(record.kabupaten_id) : '',
        kode_kabupaten: record?.kode_kabupaten ?? '',
        kecamatan_id: record ? String(record.kecamatan_id) : '',
        desa_id: record ? String(record.desa_id) : '',
        year: record ? String(record.year) : String(now.getFullYear()),
        month: record ? String(record.month) : String(now.getMonth() + 1),
        period: record?.period ?? 'I',
        category: record?.category ?? '',
        commodity_id: record ? String(record.commodity_id) : '',
        area_unit: record?.area_unit ?? 'Ha',
        opt_target_id: record ? String(record.opt_target_id) : '',
    };

    for (const group of AREA_FIELD_GROUPS) {
        for (const field of group.fields) {
            const value = record?.[field.name as keyof OptAreaRecord];
            values[field.name] =
                value === null || value === undefined
                    ? ''
                    : String(value as string | number | boolean);
        }
    }

    return values;
};

export default function OptAreaRecordForm({
    record,
    master,
    masterLinks = [],
    canManageMaster = false,
}: FormProps) {
    const { t } = useI18n();
    const page = usePage();
    const csrfToken = (page.props.csrf_token as string | undefined) ?? '';
    const [values, setValues] = useState<Record<string, string>>(() =>
        emptyValues(record),
    );
    const [errors, setErrors] = useState<Errors>(
        (page.props.errors as Errors | undefined) ?? {},
    );
    const [processing, setProcessing] = useState(false);
    const { loading: checking, run: runCheck } = useLoading();
    const [duplicate, setDuplicate] = useState<DuplicateResult | null>(null);

    const regions = master.regions ?? [];
    const provinsiOptions = regions.filter((item) => item.level === 'provinsi');
    const kabupatenOptions = regions.filter(
        (item) =>
            item.level === 'kabupaten' &&
            String(item.parent_id) === values.provinsi_id,
    );
    const kecamatanOptions = regions.filter(
        (item) =>
            item.level === 'kecamatan' &&
            String(item.parent_id) === values.kabupaten_id,
    );
    const desaOptions = regions.filter(
        (item) =>
            item.level === 'desa' &&
            String(item.parent_id) === values.kecamatan_id,
    );
    const categoryOptions = master.categories ?? [];
    const commodityOptions = (master.commodities ?? []).filter((item) => {
        if (item.id === Number(values.commodity_id)) {
            return true;
        }

        if (!values.category) {
            return true;
        }

        return (
            item.group_name === values.category ||
            item.group_name?.startsWith(values.category)
        );
    });
    const optOptions = (master.optTargets ?? []).filter(
        (item) =>
            item.id === Number(values.opt_target_id) ||
            item.commodity_ids.includes(Number(values.commodity_id)),
    );
    const selectedKabupaten = kabupatenOptions.find(
        (item) => String(item.id) === values.kabupaten_id,
    );
    const areaUnit = values.area_unit || 'Ha';

    const totals = useMemo(
        () => ({
            lss: groupSum(
                values,
                AREA_FIELD_GROUPS[0].fields.map((field) => field.name),
            ),
            lts: groupSum(
                values,
                AREA_FIELD_GROUPS[2].fields.map((field) => field.name),
            ),
            lp: groupSum(
                values,
                AREA_FIELD_GROUPS[3].fields.map((field) => field.name),
            ),
            lks: groupSum(
                values,
                AREA_FIELD_GROUPS[4].fields.map((field) => field.name),
            ),
        }),
        [values],
    );

    const setValue = (name: string, value: string) => {
        setValues((current) => ({ ...current, [name]: value }));
        setErrors((current) => {
            if (!current[name]) {
                return current;
            }

            const next = { ...current };
            delete next[name];

            return next;
        });
    };

    const resetRegion = (level: 'provinsi' | 'kabupaten' | 'kecamatan') => {
        setValues((current) => {
            const next = { ...current };

            if (level === 'provinsi') {
                next.kabupaten_id = '';
                next.kode_kabupaten = '';
            }

            if (level === 'provinsi' || level === 'kabupaten') {
                next.kecamatan_id = '';
            }

            next.desa_id = '';

            return next;
        });
    };

    const checkDuplicate = async () => {
        setDuplicate(null);

        const result = await runCheck(async () => {
            const response = await optService.area.duplicateCheck(
                {
                    ...values,
                    exclude_id: record?.id ?? null,
                },
                { csrfToken },
            );

            return response as DuplicateResult;
        });

        setDuplicate(
            result ?? {
                duplicate: false,
                errors: {
                    duplicate:
                        'Pemeriksaan duplikat gagal. Lengkapi data terlebih dahulu.',
                },
            },
        );
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setErrors({});
        setDuplicate(null);
        setProcessing(true);

        const payload = { ...values };
        const options = {
            onError: (nextErrors: Errors) => setErrors(nextErrors),
            onFinish: () => setProcessing(false),
        };

        if (record) {
            router.put(`/pendataan-opt/${record.id}`, payload, options);
        } else {
            router.post('/pendataan-opt', payload, options);
        }
    };

    const errorFor = (name: string) =>
        errors[name] ?? duplicate?.errors?.[name];

    return (
        <>
            <Head
                title={
                    record
                        ? 'Ubah Pendataan Luas OPT'
                        : 'Tambah Pendataan Luas OPT'
                }
            />
            <div className="mx-auto w-full max-w-7xl space-y-5">
                <PageHeader
                    backHref="/pendataan-opt"
                    backLabel="Kembali ke daftar"
                    eyebrow="Pelaporan POPT"
                    title={
                        record
                            ? 'Ubah Pendataan Luas Serangan OPT'
                            : 'Tambah Pendataan Luas Serangan OPT'
                    }
                    description="Isi data wilayah, periode, komoditas, dan luas serangan OPT. Kolom luas yang dikosongkan akan disimpan sebagai 0 tanpa mengubah data lain."
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                <form onSubmit={handleSubmit} className="space-y-5">
                    <SectionCard
                        title="1. Wilayah"
                        subtitle="Pilih wilayah secara bertingkat hingga ke desa."
                    >
                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
                            <Field
                                label="Provinsi"
                                required
                                error={errorFor('provinsi_id')}
                            >
                                <NativeSelect
                                    value={values.provinsi_id}
                                    onChange={(event) => {
                                        setValue(
                                            'provinsi_id',
                                            event.target.value,
                                        );
                                        resetRegion('provinsi');
                                    }}
                                >
                                    <option value="">{t('common.selectProvince')}</option>
                                    {provinsiOptions.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Kabupaten/Kota"
                                required
                                error={errorFor('kabupaten_id')}
                            >
                                <NativeSelect
                                    value={values.kabupaten_id}
                                    onChange={(event) => {
                                        setValue(
                                            'kabupaten_id',
                                            event.target.value,
                                        );
                                        resetRegion('kabupaten');
                                    }}
                                >
                                    <option value="">{t('common.selectRegency')}</option>
                                    {kabupatenOptions.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Kode Kabupaten"
                                hint="Diisi otomatis dari master wilayah."
                                error={errorFor('kode_kabupaten')}
                            >
                                <input
                                    className={`${inputClass} bg-muted/40`}
                                    value={
                                        values.kode_kabupaten ||
                                        selectedKabupaten?.code ||
                                        ''
                                    }
                                    readOnly
                                />
                            </Field>
                            <Field
                                label="Kecamatan"
                                required
                                error={errorFor('kecamatan_id')}
                            >
                                <NativeSelect
                                    value={values.kecamatan_id}
                                    onChange={(event) => {
                                        setValue(
                                            'kecamatan_id',
                                            event.target.value,
                                        );
                                        resetRegion('kecamatan');
                                    }}
                                >
                                    <option value="">{t('common.selectDistrict')}</option>
                                    {kecamatanOptions.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Desa"
                                required
                                error={errorFor('desa_id')}
                            >
                                <NativeSelect
                                    value={values.desa_id}
                                    onChange={(event) =>
                                        setValue('desa_id', event.target.value)
                                    }
                                >
                                    <option value="">{t('common.selectVillage')}</option>
                                    {desaOptions.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                        </div>
                    </SectionCard>

                    <SectionCard
                        title="2. Periode dan Objek Pengamatan"
                        subtitle="Tentukan waktu pelaporan, kategori, komoditas, satuan, dan jenis OPT."
                    >
                        <div className="grid gap-4 md:grid-cols-3 xl:grid-cols-4">
                            <Field
                                label={t('common.month')}
                                required
                                error={errorFor('month')}
                            >
                                <NativeSelect
                                    value={values.month}
                                    onChange={(event) =>
                                        setValue('month', event.target.value)
                                    }
                                >
                                    <option value="">{t('common.selectMonth')}</option>
                                    {master.months.map((month) => (
                                        <option
                                            key={month.value}
                                            value={month.value}
                                        >
                                            {month.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label={t('common.year')}
                                required
                                error={errorFor('year')}
                            >
                                <input
                                    type="number"
                                    min={2000}
                                    max={2100}
                                    className={inputClass}
                                    value={values.year}
                                    onChange={(event) =>
                                        setValue('year', event.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label={t('common.period')}
                                required
                                error={errorFor('period')}
                            >
                                <NativeSelect
                                    value={values.period}
                                    onChange={(event) =>
                                        setValue('period', event.target.value)
                                    }
                                >
                                    {master.periods.map((period) => (
                                        <option key={period} value={period}>
                                            Periode {period}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Kategori"
                                required
                                error={errorFor('category')}
                            >
                                <NativeSelect
                                    value={values.category}
                                    onChange={(event) => {
                                        setValue(
                                            'category',
                                            event.target.value,
                                        );
                                        setValue('commodity_id', '');
                                        setValue('opt_target_id', '');
                                    }}
                                >
                                    <option value="">{t('common.selectCategory')}</option>
                                    {categoryOptions.map((category) => (
                                        <option key={category} value={category}>
                                            {category}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Komoditas"
                                required
                                error={errorFor('commodity_id')}
                            >
                                <NativeSelect
                                    value={values.commodity_id}
                                    onChange={(event) => {
                                        setValue(
                                            'commodity_id',
                                            event.target.value,
                                        );
                                        setValue('opt_target_id', '');
                                    }}
                                >
                                    <option value="">{t('common.selectCommodity')}</option>
                                    {commodityOptions.map((commodity) => (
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
                                label={t('common.unit')}
                                required
                                error={errorFor('area_unit')}
                            >
                                <NativeSelect
                                    value={values.area_unit}
                                    onChange={(event) =>
                                        setValue(
                                            'area_unit',
                                            event.target.value,
                                        )
                                    }
                                >
                                    {master.units.map((unit) => (
                                        <option key={unit} value={unit}>
                                            {unit}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Jenis OPT"
                                required
                                error={errorFor('opt_target_id')}
                                className="md:col-span-2"
                            >
                                <NativeSelect
                                    value={values.opt_target_id}
                                    onChange={(event) =>
                                        setValue(
                                            'opt_target_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">Pilih jenis OPT</option>
                                    {optOptions.map((target) => (
                                        <option
                                            key={target.id}
                                            value={target.id}
                                        >
                                            {target.name}
                                            {target.type
                                                ? ` · ${target.type}`
                                                : ''}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                        </div>
                        <div className="mt-4 flex flex-wrap items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={checkDuplicate}
                                disabled={checking}
                            >
                                {checking ? (
                                    <LoaderCircle className="size-4 animate-spin" />
                                ) : (
                                    <Search className="size-4" />
                                )}
                                Cek duplikat
                            </Button>
                            <span className="text-xs text-muted-foreground">
                                Duplikat dicek atas kombinasi wilayah, periode,
                                kategori, komoditas, satuan, dan jenis OPT.
                            </span>
                        </div>
                        {duplicate?.duplicate ? (
                            <div className="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200">
                                <span className="flex items-center gap-2">
                                    <AlertTriangle className="size-4 shrink-0" />
                                    Data serupa sudah tersimpan:{' '}
                                    {duplicate.record?.label}
                                </span>
                                {duplicate.record ? (
                                    <a
                                        href={duplicate.record.edit_url}
                                        className="font-semibold underline"
                                    >
                                        Edit data tersebut
                                    </a>
                                ) : null}
                            </div>
                        ) : null}
                        {duplicate && !duplicate.duplicate ? (
                            <div className="mt-3 flex items-center gap-2 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-200">
                                <CheckCircle2 className="size-4" />
                                Tidak ditemukan duplikat untuk kombinasi ini.
                            </div>
                        ) : null}
                        {errorFor('duplicate') ? (
                            <p className="mt-3 text-sm font-medium text-rose-600">
                                {errorFor('duplicate')}
                            </p>
                        ) : null}
                    </SectionCard>

                    {AREA_FIELD_GROUPS.map((group) => {
                        const names = group.fields.map((field) => field.name);

                        return (
                            <SectionCard
                                key={group.key}
                                title={group.title}
                                subtitle={group.description}
                                actions={
                                    <span className="rounded-full bg-muted px-3 py-1 text-xs font-semibold tabular-nums">
                                        Jumlah:{' '}
                                        {formatArea(groupSum(values, names))}{' '}
                                        {areaUnit}
                                    </span>
                                }
                            >
                                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                    {group.fields.map((field) => (
                                        <AreaInput
                                            key={field.name}
                                            label={field.label}
                                            value={values[field.name] ?? ''}
                                            unit={areaUnit}
                                            error={errorFor(field.name)}
                                            onChange={(value) =>
                                                setValue(field.name, value)
                                            }
                                        />
                                    ))}
                                </div>
                            </SectionCard>
                        );
                    })}

                    <div className="sticky bottom-0 z-10 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-card/95 px-5 py-4 shadow-lg backdrop-blur">
                        <div className="flex flex-wrap gap-4 text-xs text-muted-foreground">
                            <span>
                                LSS:{' '}
                                <b className="tabular-nums">
                                    {formatArea(totals.lss)}
                                </b>
                            </span>
                            <span>
                                LTS:{' '}
                                <b className="tabular-nums">
                                    {formatArea(totals.lts)}
                                </b>
                            </span>
                            <span>
                                LP:{' '}
                                <b className="tabular-nums">
                                    {formatArea(totals.lp)}
                                </b>
                            </span>
                            <span>
                                LKS:{' '}
                                <b className="tabular-nums">
                                    {formatArea(totals.lks)}
                                </b>
                            </span>
                        </div>
                        <div className="flex items-center gap-2">
                            <Button type="button" variant="ghost" asChild>
                                <a href="/pendataan-opt">
                                    <ArrowLeft className="size-4" />{t('common.cancel')}</a>
                            </Button>
                            <Button type="submit" disabled={processing}>
                                {processing ? (
                                    <LoaderCircle className="size-4 animate-spin" />
                                ) : (
                                    <Save className="size-4" />
                                )}
                                {record ? 'Simpan Perubahan' : 'Simpan Data'}
                            </Button>
                        </div>
                    </div>
                </form>
            </div>
        </>
    );
}

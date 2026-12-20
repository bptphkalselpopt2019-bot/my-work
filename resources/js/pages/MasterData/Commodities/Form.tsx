import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ImagePlus,
    Leaf,
    Save,
    Sparkles,
    Wheat,
} from 'lucide-react';
import { useEffect, useMemo, useRef } from 'react';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import { useUnsavedChangesGuard } from '@/hooks/use-unsaved-changes-guard';
import type { Commodity } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    commodity: Commodity | null;
    groups: string[];
};

export default function CommodityForm({ commodity, groups }: Props) {
    const { t } = useI18n();
    const fileInput = useRef<HTMLInputElement>(null);
    const editing = Boolean(commodity);

    const { data, setData, post, processing, errors, progress, isDirty } =
        useForm({
            code: commodity?.code ?? '',
            name: commodity?.name ?? '',
            scientific_name: commodity?.scientific_name ?? '',
            group_name: commodity?.group_name ?? 'Pangan',
            population_per_ha: String(commodity?.population_per_ha ?? ''),
            description: commodity?.description ?? '',
            is_active: commodity?.is_active ?? true,
            image: null as File | null,
        });

    const imagePreviewUrl = useMemo(
        () => (data.image ? URL.createObjectURL(data.image) : null),
        [data.image],
    );

    useEffect(() => {
        return () => {
            if (imagePreviewUrl) {
                URL.revokeObjectURL(imagePreviewUrl);
            }
        };
    }, [imagePreviewUrl]);

    const { allowNext } = useUnsavedChangesGuard(isDirty);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        allowNext();

        if (editing && commodity) {
            post(`/master-data/commodities/${commodity.id}?_method=put`, {
                forceFormData: true,
            });
        } else {
            post('/master-data/commodities', { forceFormData: true });
        }
    };

    return (
        <>
            <Head title={editing ? 'Ubah Komoditas' : 'Tambah Komoditas'} />

            <form onSubmit={submit} className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Master Data"
                    title={editing ? 'Ubah Data Komoditas' : 'Tambah Komoditas'}
                    description="Lengkapi identitas komoditas, nama latin, kategori, populasi per hektar, dan gambar komoditas."
                    backHref="/master-data/commodities"
                    backLabel="Kembali ke daftar komoditas"
                    actions={
                        <>
                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                type="button"
                            >
                                <Link href="/master-data/commodities">
                                    <ArrowLeft className="size-4" />{t('common.cancel')}</Link>
                            </Button>
                            <Button
                                type="submit"
                                size="sm"
                                disabled={processing}
                            >
                                <Save className="size-4" />
                                {editing
                                    ? 'Simpan Perubahan'
                                    : 'Simpan Komoditas'}
                            </Button>
                        </>
                    }
                />

                <div className="grid gap-4 xl:grid-cols-3">
                    <div className="space-y-4 xl:col-span-2">
                        <SectionCard
                            title="Identitas Komoditas"
                            icon={<Wheat className="size-4" />}
                        >
                            <div className="grid gap-4 md:grid-cols-2">
                                <Field
                                    label="Kode Komoditas"
                                    required
                                    error={errors.code}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.code}
                                        onChange={(event) =>
                                            setData(
                                                'code',
                                                event.target.value.toUpperCase(),
                                            )
                                        }
                                        placeholder="PADI"
                                    />
                                </Field>
                                <Field
                                    label="Nama Komoditas"
                                    required
                                    error={errors.name}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.name}
                                        onChange={(event) =>
                                            setData('name', event.target.value)
                                        }
                                        placeholder="Padi Sawah"
                                    />
                                </Field>
                                <Field
                                    label="Nama Latin"
                                    error={errors.scientific_name}
                                >
                                    <input
                                        className={inputClass}
                                        value={data.scientific_name}
                                        onChange={(event) =>
                                            setData(
                                                'scientific_name',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Oryza sativa"
                                    />
                                </Field>
                                <Field
                                    label="Kategori"
                                    required
                                    error={errors.group_name}
                                >
                                    <NativeSelect
                                        value={data.group_name}
                                        onChange={(event) =>
                                            setData(
                                                'group_name',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {groups.map((group) => (
                                            <option key={group} value={group}>
                                                {group}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </Field>
                                <Field
                                    label="Populasi per Hektar"
                                    error={errors.population_per_ha}
                                    hint="Jumlah tanaman/rumpun per hektar."
                                >
                                    <input
                                        type="number"
                                        min="0"
                                        step="1"
                                        className={inputClass}
                                        value={data.population_per_ha}
                                        onChange={(event) =>
                                            setData(
                                                'population_per_ha',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="250000"
                                    />
                                </Field>
                                <Field
                                    label={t('common.description')}
                                    error={errors.description}
                                    className="md:col-span-2"
                                >
                                    <NativeTextarea
                                        rows={3}
                                        value={data.description}
                                        onChange={(event) =>
                                            setData(
                                                'description',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Keterangan singkat komoditas, varietas umum, atau pola tanam."
                                    />
                                </Field>
                                <Field
                                    label="Status Komoditas"
                                    className="md:col-span-2"
                                >
                                    <label className="flex h-9 items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            className="size-4 rounded border-input accent-emerald-600"
                                            checked={data.is_active}
                                            onChange={(event) =>
                                                setData(
                                                    'is_active',
                                                    event.target.checked,
                                                )
                                            }
                                        />
                                        Komoditas aktif dan dapat dipilih pada
                                        data OPT maupun pestisida
                                    </label>
                                </Field>
                            </div>
                        </SectionCard>
                    </div>

                    <div className="space-y-4">
                        <SectionCard
                            title="Gambar Komoditas"
                            icon={<ImagePlus className="size-4" />}
                        >
                            <div className="space-y-3">
                                <div className="flex aspect-4/3 items-center justify-center overflow-hidden rounded-lg border border-dashed border-border bg-muted/40">
                                    {imagePreviewUrl ? (
                                        <img
                                            src={imagePreviewUrl}
                                            alt="Pratinjau gambar komoditas"
                                            className="size-full object-cover"
                                            loading="lazy"
                                            decoding="async"
                                        />
                                    ) : commodity?.image_path ? (
                                        <img
                                            src={`/master-data/commodities/${commodity.id}/gambar?thumb=320&v=${encodeURIComponent(commodity.image_path)}`}
                                            alt={commodity.name}
                                            className="size-full object-cover"
                                            loading="eager"
                                            decoding="async"
                                        />
                                    ) : (
                                        <div className="flex flex-col items-center gap-2 text-muted-foreground">
                                            <Leaf className="size-8" />
                                            <span className="text-[11px]">
                                                Belum ada gambar
                                            </span>
                                        </div>
                                    )}
                                </div>
                                <input
                                    ref={fileInput}
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    className="hidden"
                                    disabled={processing}
                                    onChange={(event) =>
                                        setData(
                                            'image',
                                            event.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="w-full"
                                    disabled={processing}
                                    onClick={() => fileInput.current?.click()}
                                >
                                    <ImagePlus className="size-4" />
                                    {data.image
                                        ? 'Ganti Gambar'
                                        : 'Pilih Gambar'}
                                </Button>
                                {data.image && (
                                    <p
                                        className="truncate text-[10px] text-muted-foreground"
                                        title={data.image.name}
                                    >
                                        {data.image.name} ·{' '}
                                        {Math.max(
                                            1,
                                            Math.round(data.image.size / 1024),
                                        )}{' '}
                                        KB
                                    </p>
                                )}
                                {errors.image && (
                                    <p className="text-[11px] font-medium text-rose-600">
                                        {errors.image}
                                    </p>
                                )}
                                <p className="text-[10px] text-muted-foreground">
                                    Format JPG, PNG, atau WEBP maksimal 2 MB.
                                </p>
                                {data.image && (
                                    <div
                                        aria-live="polite"
                                        className="space-y-1.5"
                                    >
                                        <div className="flex items-center justify-between gap-2 text-[10px] text-muted-foreground">
                                            <span>
                                                {processing
                                                    ? progress?.percentage ===
                                                      100
                                                        ? 'Menyelesaikan penyimpanan...'
                                                        : progress
                                                          ? 'Mengunggah gambar...'
                                                          : 'Menyiapkan unggahan...'
                                                    : 'Gambar siap diunggah'}
                                            </span>
                                            {processing && progress && (
                                                <span>
                                                    {progress.percentage}%
                                                </span>
                                            )}
                                        </div>
                                        {processing && (
                                            <div
                                                role="progressbar"
                                                aria-label="Progres unggah komoditas"
                                                aria-valuemin={0}
                                                aria-valuemax={100}
                                                aria-valuenow={
                                                    progress?.percentage
                                                }
                                                className="h-2 overflow-hidden rounded-full bg-muted"
                                            >
                                                <div
                                                    className={`h-full rounded-full bg-emerald-500 transition-all duration-200 ${progress ? '' : 'w-1/4 animate-pulse'}`}
                                                    style={
                                                        progress
                                                            ? {
                                                                  width: `${progress.percentage}%`,
                                                              }
                                                            : undefined
                                                    }
                                                />
                                            </div>
                                        )}
                                    </div>
                                )}
                            </div>
                        </SectionCard>

                        <SectionCard
                            title="Ringkasan"
                            icon={<Sparkles className="size-4" />}
                        >
                            <div className="space-y-2 text-xs text-muted-foreground">
                                <p>
                                    Kategori menentukan pengelompokan komoditas
                                    pada referensi pengendalian OPT.
                                </p>
                                <p>
                                    Populasi per hektar menjadi informasi dasar
                                    rekomendasi dosis dan kebutuhan
                                    pengendalian.
                                </p>
                            </div>
                        </SectionCard>
                    </div>
                </div>
            </form>
        </>
    );
}

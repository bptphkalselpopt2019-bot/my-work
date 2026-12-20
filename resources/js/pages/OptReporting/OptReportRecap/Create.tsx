import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    FileImage,
    MapPin,
    Save,
    Upload,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import type { ChangeEvent, FormEvent, ReactNode } from 'react';
import { optService } from '@/api';
import { AreaGroup, AreaInput } from '@/components/domain';
import { MasterDataReferenceBar } from '@/components/master-data';
import { Field, inputClass, NativeSelect } from '@/components/sim/form';
import { Loading } from '@/components/shared';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import type { User } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Severity = 'ringan' | 'sedang' | 'berat' | 'puso';
type SeverityValues = Record<Severity, string>;
type ControlValues = {
    sintetis: string;
    hayati: string;
    caraLain: string;
    eradikasi: string;
};

type RegionOption = {
    id: number;
    parent_id: number | null;
    level: 'provinsi' | 'kabupaten' | 'kecamatan' | 'desa';
    name: string;
};

type CommodityOption = {
    id: number;
    name: string;
    group_name: string | null;
};

type OptOption = {
    id: number;
    name: string;
    type: string;
    commodity_ids: number[];
};

type Props = {
    commodities: CommodityOption[];
    optTargets: OptOption[];
    regions: RegionOption[];
    masterLinks?: {
        key: string;
        label: string;
        href: string;
        auditHref: string;
    }[];
    canManageMaster?: boolean;
};

const severityItems: { key: Severity; label: string }[] = [
    { key: 'ringan', label: 'Ringan' },
    { key: 'sedang', label: 'Sedang' },
    { key: 'berat', label: 'Berat' },
    { key: 'puso', label: 'Puso' },
];

const months = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

const initialAreas: SeverityValues = {
    ringan: '0',
    sedang: '0',
    berat: '0',
    puso: '0',
};

const emptyControl: ControlValues = {
    sintetis: '',
    hayati: '',
    caraLain: '',
    eradikasi: '',
};

function sumAreas(values: SeverityValues): number {
    return severityItems.reduce(
        (total, item) => total + (Number(values[item.key]) || 0),
        0,
    );
}

function formatArea(value: number): string {
    return value.toLocaleString('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    });
}

function sameRegionName(left?: string | null, right?: string | null): boolean {
    const normalize = (value: string) =>
        value
            .toLocaleLowerCase('id')
            .replace(/^(kabupaten|kota)\s+/i, '')
            .trim();

    return Boolean(left && right && normalize(left) === normalize(right));
}

function SectionTitle({
    number,
    title,
    description,
    children,
}: {
    number: string;
    title: string;
    description: string;
    children: ReactNode;
}) {
    return (
        <SectionCard title={`${number}. ${title}`} subtitle={description}>
            {children}
        </SectionCard>
    );
}

export default function CreateOptReport() {
    const { t } = useI18n();
    const page = usePage();
    const user = page.props.auth.user as User;
    const { commodities, optTargets, regions, masterLinks = [], canManageMaster = false } =
        page.props as typeof page.props & Props;
    const isAdmin = user.role === 'admin';
    const now = new Date();
    const assignedKabupaten = regions.find(
        (region) =>
            region.level === 'kabupaten' &&
            sameRegionName(region.name, user.kabupaten),
    );
    const assignedKecamatan = regions.find(
        (region) =>
            region.level === 'kecamatan' &&
            sameRegionName(region.name, user.kecamatan),
    );
    const assignedDesa = regions.find(
        (region) =>
            region.level === 'desa' &&
            sameRegionName(region.name, user.desa) &&
            (!assignedKecamatan || region.parent_id === assignedKecamatan.id),
    );
    const defaultKabupatenId =
        assignedKabupaten?.id ?? assignedKecamatan?.parent_id ?? '';
    const [year, setYear] = useState(String(now.getFullYear()));
    const [month, setMonth] = useState(months[now.getMonth()]);
    const [period, setPeriod] = useState<'I' | 'II'>('I');
    const [kabupatenId, setKabupatenId] = useState(String(defaultKabupatenId));
    const [kecamatanId, setKecamatanId] = useState(
        assignedKecamatan ? String(assignedKecamatan.id) : '',
    );
    const [desaId, setDesaId] = useState(
        assignedDesa ? String(assignedDesa.id) : '',
    );
    const [commodityId, setCommodityId] = useState('');
    const [variety, setVariety] = useState('');
    const [plantAge, setPlantAge] = useState('');
    const [plantingArea, setPlantingArea] = useState('');
    const [areaUnit, setAreaUnit] = useState('Ha');
    const [optTargetId, setOptTargetId] = useState('');
    const [previous, setPrevious] = useState<SeverityValues>(initialAreas);
    const [previousExists, setPreviousExists] = useState(false);
    const [previousLoading, setPreviousLoading] = useState(false);
    const [previousError, setPreviousError] = useState('');
    const [remaining, setRemaining] = useState<SeverityValues>(initialAreas);
    const [controlledArea, setControlledArea] = useState('0');
    const [harvestedArea, setHarvestedArea] = useState('0');
    const [added, setAdded] = useState<SeverityValues>(initialAreas);
    const [control, setControl] = useState<ControlValues>(emptyControl);
    const [photos, setPhotos] = useState<File[]>([]);
    const [coordinates, setCoordinates] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const previousTotal = useMemo(() => sumAreas(previous), [previous]);
    const addedTotal = useMemo(() => sumAreas(added), [added]);
    const shouldVerifyPrevious = previousTotal > 0;
    const current = useMemo(
        () =>
            Object.fromEntries(
                severityItems.map(({ key }) => [
                    key,
                    String(
                        Math.round(
                            ((Number(remaining[key]) || 0) +
                                (Number(added[key]) || 0) +
                                Number.EPSILON) *
                                100,
                        ) / 100,
                    ),
                ]),
            ) as SeverityValues,
        [remaining, added],
    );
    const currentTotal = useMemo(() => sumAreas(current), [current]);
    const controlTotal = useMemo(
        () =>
            Object.values(control).reduce(
                (total, value) => total + (Number(value) || 0),
                0,
            ),
        [control],
    );
    const kabupatenOptions = regions.filter(
        (region) => region.level === 'kabupaten',
    );
    const kecamatanOptions = regions.filter(
        (region) =>
            region.level === 'kecamatan' &&
            String(region.parent_id) === kabupatenId &&
            (isAdmin ||
                !user.kecamatan ||
                (assignedKecamatan && region.id === assignedKecamatan.id)),
    );
    const desaOptions = regions.filter(
        (region) =>
            region.level === 'desa' &&
            String(region.parent_id) === kecamatanId &&
            (isAdmin ||
                !user.desa ||
                (assignedDesa && region.id === assignedDesa.id)),
    );
    const optOptions = optTargets.filter((target) =>
        target.commodity_ids.includes(Number(commodityId)),
    );

    useEffect(() => {
        const valuesReady =
            year !== '' &&
            month !== '' &&
            kabupatenId !== '' &&
            kecamatanId !== '' &&
            desaId !== '' &&
            commodityId !== '' &&
            optTargetId !== '';

        if (!valuesReady) {
            setPrevious(initialAreas);
            setPreviousExists(false);
            setRemaining(initialAreas);
            setControlledArea('0');
            setHarvestedArea('0');
            setPreviousError('');
            setPreviousLoading(false);

            return;
        }

        const abortController = new AbortController();
        const params: Record<string, string | number> = {
            year,
            month: months.indexOf(month) + 1,
            period,
            desa_id: desaId,
            commodity_id: commodityId,
            opt_target_id: optTargetId,
            variety,
        };

        setPreviousLoading(true);
        setPreviousError('');
        setPreviousExists(false);
        setPrevious(initialAreas);
        setRemaining(initialAreas);
        setControlledArea('0');
        setHarvestedArea('0');

        void (async () => {
            try {
                const state = await optService.report.previousState(params, {
                    signal: abortController.signal,
                });
                const light = state.light ?? 0;
                const medium = state.medium ?? 0;
                const heavy = state.heavy ?? 0;
                const puso = state.puso ?? 0;

                setPrevious({
                    ringan: String(light),
                    sedang: String(medium),
                    berat: String(heavy),
                    puso: String(puso),
                });
                setRemaining({
                    ringan: String(light),
                    sedang: String(medium),
                    berat: String(heavy),
                    puso: String(puso),
                });
                setPreviousExists(state.exists);
                if (
                    state.exists &&
                    light + medium + heavy + puso > 0 &&
                    state.area_unit
                ) {
                    setAreaUnit(state.area_unit);
                }
            } catch (error: unknown) {
                if (
                    error instanceof DOMException &&
                    error.name === 'AbortError'
                ) {
                    return;
                }

                setPreviousError(
                    error instanceof Error
                        ? error.message
                        : 'Keadaan periode sebelumnya gagal dimuat.',
                );
            } finally {
                if (!abortController.signal.aborted) {
                    setPreviousLoading(false);
                }
            }
        })();

        return () => abortController.abort();
    }, [
        year,
        month,
        period,
        kabupatenId,
        kecamatanId,
        desaId,
        commodityId,
        optTargetId,
        variety,
    ]);

    const updateArea = (
        setter: (value: SeverityValues) => void,
        currentValues: SeverityValues,
        key: Severity,
        value: string,
    ) => setter({ ...currentValues, [key]: value });

    const addPhotos = (event: ChangeEvent<HTMLInputElement>) => {
        const selected = Array.from(event.target.files ?? []).filter((file) =>
            file.type.startsWith('image/'),
        );
        setPhotos((currentFiles) => [...currentFiles, ...selected]);
        event.target.value = '';
    };

    const updateControl = (key: keyof ControlValues, value: string) => {
        setControl((currentValues) => ({ ...currentValues, [key]: value }));
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setErrors({});
        setProcessing(true);

        const formData = {
            year,
            month: String(months.indexOf(month) + 1),
            period,
            kabupaten_id: kabupatenId,
            kecamatan_id: kecamatanId,
            desa_id: desaId,
            commodity_id: commodityId,
            variety,
            plant_age: plantAge,
            planting_area: plantingArea,
            area_unit: areaUnit,
            opt_target_id: optTargetId,
            remaining_light_area: remaining.ringan,
            remaining_medium_area: remaining.sedang,
            remaining_heavy_area: remaining.berat,
            remaining_puso_area: remaining.puso,
            controlled_area: controlledArea,
            harvested_area: harvestedArea,
            added_light_area: added.ringan,
            added_medium_area: added.sedang,
            added_heavy_area: added.berat,
            added_puso_area: added.puso,
            control_synthetic_area: control.sintetis || '0',
            control_biological_area: control.hayati || '0',
            control_other_area: control.caraLain || '0',
            control_eradication_area: control.eradikasi || '0',
            coordinates,
            photos,
        };

        router.post('/rekapitulasi-opt', formData, {
            forceFormData: true,
            preserveScroll: true,
            onError: (validationErrors) => {
                setErrors(validationErrors as Record<string, string>);
                setProcessing(false);
            },
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <>
            <Head title="Tambah Laporan OPT" />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pelaporan POPT"
                    title="Tambah Laporan OPT"
                    description="Catat pengamatan serangan, perkembangan kondisi aktual, dan upaya pengendalian pada satu periode."
                    backHref="/rekapitulasi-opt"
                    backLabel="Kembali ke rekapitulasi"
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline">
                                <Link href="/rekapitulasi-opt">
                                    <ArrowLeft className="size-4" />{t('common.cancel')}</Link>
                            </Button>
                            <Button
                                type="submit"
                                form="opt-report-form"
                                disabled={
                                    processing ||
                                    previousLoading ||
                                    Boolean(previousError)
                                }
                                className="bg-emerald-700 text-white hover:bg-emerald-800"
                            >
                                <Save className="size-4" />
                                {processing
                                    ? 'Memverifikasi dan menyimpan…'
                                    : 'Simpan Laporan'}
                            </Button>
                        </div>
                    }
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                <div
                    role="status"
                    className="flex items-start gap-3 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-xs leading-5 text-sky-900 dark:border-sky-900 dark:bg-sky-950/30 dark:text-sky-200"
                >
                    <AlertCircle className="mt-0.5 size-4 shrink-0" />
                    <p>
                        Laporan disimpan ke database setelah validasi
                        konsistensi dan menunggu pemeriksaan oleh Pemeriksa
                        Laporan. Keadaan periode sebelumnya diambil dari laporan
                        terdahulu untuk objek yang sama.
                    </p>
                </div>
                {Object.keys(errors).length > 0 && (
                    <div
                        role="alert"
                        className="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-200"
                    >
                        <strong>{t('common.reportNotAcceptable')}</strong>
                        <ul className="mt-1 list-inside list-disc">
                            {Object.entries(errors).map(([field, message]) => (
                                <li key={field}>{message}</li>
                            ))}
                        </ul>
                    </div>
                )}

                <form
                    id="opt-report-form"
                    onSubmit={handleSubmit}
                    className="space-y-4"
                >
                    <SectionTitle
                        number="01"
                        title="Periode dan Wilayah"
                        description="Tentukan periode pelaporan dan lokasi pengamatan."
                    >
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <Field label={t('common.year')} required>
                                <input
                                    type="number"
                                    min="2000"
                                    max="2100"
                                    required
                                    className={inputClass}
                                    value={year}
                                    onChange={(event) =>
                                        setYear(event.target.value)
                                    }
                                />
                                {errors.year && (
                                    <p className="text-xs text-rose-600">
                                        {errors.year}
                                    </p>
                                )}
                            </Field>
                            <Field label={t('common.month')} required>
                                <NativeSelect
                                    required
                                    value={month}
                                    onChange={(event) =>
                                        setMonth(event.target.value)
                                    }
                                >
                                    {months.map((item) => (
                                        <option key={item}>{item}</option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field label={t('common.period')} required>
                                <NativeSelect
                                    value={period}
                                    onChange={(event) =>
                                        setPeriod(
                                            event.target.value as 'I' | 'II',
                                        )
                                    }
                                >
                                    <option value="I">
                                        Periode I (tanggal 1–15)
                                    </option>
                                    <option value="II">
                                        Periode II (tanggal 16–akhir bulan)
                                    </option>
                                </NativeSelect>
                                {errors.period && (
                                    <p className="text-xs text-rose-600">
                                        {errors.period}
                                    </p>
                                )}
                            </Field>
                            {isAdmin && (
                                <Field label="Kabupaten" required>
                                    <NativeSelect
                                        required
                                        value={kabupatenId}
                                        onChange={(event) => {
                                            setKabupatenId(event.target.value);
                                            setKecamatanId('');
                                            setDesaId('');
                                        }}
                                    >
                                        <option value="">
                                            Pilih kabupaten
                                        </option>
                                        {kabupatenOptions.map((region) => (
                                            <option
                                                key={region.id}
                                                value={region.id}
                                            >
                                                {region.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                    {errors.kabupaten_id && (
                                        <p className="text-xs text-rose-600">
                                            {errors.kabupaten_id}
                                        </p>
                                    )}
                                </Field>
                            )}
                            <Field label="Kecamatan" required>
                                <NativeSelect
                                    required
                                    value={kecamatanId}
                                    disabled={!kabupatenId}
                                    onChange={(event) => {
                                        setKecamatanId(event.target.value);
                                        setDesaId('');
                                    }}
                                >
                                    <option value="">
                                        {kabupatenId
                                            ? 'Pilih kecamatan'
                                            : 'Pilih kabupaten terlebih dahulu'}
                                    </option>
                                    {kecamatanOptions.map((region) => (
                                        <option
                                            key={region.id}
                                            value={region.id}
                                        >
                                            {region.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                                {errors.kecamatan_id && (
                                    <p className="text-xs text-rose-600">
                                        {errors.kecamatan_id}
                                    </p>
                                )}
                            </Field>
                            <Field label="Desa / Kelurahan" required>
                                <NativeSelect
                                    required
                                    value={desaId}
                                    disabled={!kecamatanId}
                                    onChange={(event) =>
                                        setDesaId(event.target.value)
                                    }
                                >
                                    <option value="">
                                        {kecamatanId
                                            ? 'Pilih desa / kelurahan'
                                            : 'Pilih kecamatan terlebih dahulu'}
                                    </option>
                                    {desaOptions.map((region) => (
                                        <option
                                            key={region.id}
                                            value={region.id}
                                        >
                                            {region.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                                {errors.desa_id && (
                                    <p className="text-xs text-rose-600">
                                        {errors.desa_id}
                                    </p>
                                )}
                            </Field>
                        </div>
                    </SectionTitle>

                    <SectionTitle
                        number="02"
                        title="Identitas Pengamatan"
                        description="Lengkapi informasi komoditas, umur tanaman, dan OPT yang ditemukan."
                    >
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <Field label="Komoditi" required>
                                <NativeSelect
                                    required
                                    value={commodityId}
                                    onChange={(event) => {
                                        setCommodityId(event.target.value);
                                        setOptTargetId('');
                                    }}
                                >
                                    <option value="">{t('common.selectCommodity2')}</option>
                                    {commodities.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                                {errors.commodity_id && (
                                    <p className="text-xs text-rose-600">
                                        {errors.commodity_id}
                                    </p>
                                )}
                            </Field>
                            <Field
                                label="Varietas"
                                hint="Master varietas belum tersedia; isi varietas secara manual."
                            >
                                <input
                                    className={inputClass}
                                    placeholder="Nama varietas"
                                    value={variety}
                                    onChange={(event) =>
                                        setVariety(event.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Umur Tanaman"
                                hint="Masukkan umur tanaman dalam hari."
                            >
                                <div className="relative">
                                    <input
                                        type="number"
                                        min="0"
                                        className={`${inputClass} pr-14`}
                                        placeholder="Contoh: 42"
                                        value={plantAge}
                                        onChange={(event) =>
                                            setPlantAge(event.target.value)
                                        }
                                    />
                                    <span className="absolute inset-y-0 right-3 flex items-center text-[11px] text-muted-foreground">
                                        hari
                                    </span>
                                </div>
                            </Field>
                            <Field label="Luas Tanam" required>
                                <div className="flex gap-2">
                                    <input
                                        required
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        className={inputClass}
                                        placeholder="0,00"
                                        value={plantingArea}
                                        onChange={(event) =>
                                            setPlantingArea(event.target.value)
                                        }
                                    />
                                    <NativeSelect
                                        className="w-24 shrink-0"
                                        value={areaUnit}
                                        disabled={shouldVerifyPrevious}
                                        onChange={(event) =>
                                            setAreaUnit(event.target.value)
                                        }
                                    >
                                        <option>Ha</option>
                                        <option>m²</option>
                                    </NativeSelect>
                                </div>
                                {errors.area_unit && (
                                    <p className="text-xs text-rose-600">
                                        {errors.area_unit}
                                    </p>
                                )}
                            </Field>
                            <Field
                                label="Jenis OPT"
                                required
                                className="sm:col-span-2 xl:col-span-4"
                            >
                                <NativeSelect
                                    required
                                    value={optTargetId}
                                    disabled={!commodityId}
                                    onChange={(event) =>
                                        setOptTargetId(event.target.value)
                                    }
                                >
                                    <option value="">
                                        {!commodityId
                                            ? 'Pilih komoditi terlebih dahulu'
                                            : optOptions.length
                                              ? 'Pilih jenis OPT'
                                              : 'Belum ada OPT aktif yang terhubung dengan komoditi ini'}
                                    </option>
                                    {optOptions.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.name} ({item.type})
                                        </option>
                                    ))}
                                </NativeSelect>
                                {errors.opt_target_id && (
                                    <p className="text-xs text-rose-600">
                                        {errors.opt_target_id}
                                    </p>
                                )}
                            </Field>
                        </div>
                    </SectionTitle>

                    <SectionTitle
                        number="03"
                        title="Keadaan Sebelumnya"
                        description="Kondisi akhir periode terdahulu untuk objek pengamatan yang sama, dimuat otomatis dari laporan tersimpan."
                    >
                        <div className="space-y-4">
                            {previousLoading && (
                                <Loading
                                    label="Memuat keadaan periode sebelumnya…"
                                    size="sm"
                                    className="rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-900"
                                />
                            )}
                            {previousError && (
                                <p
                                    role="alert"
                                    className="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-900"
                                >
                                    {previousError}
                                </p>
                            )}
                            {!previousLoading && !previousError && (
                                <p
                                    className={`rounded-lg border px-3 py-2 text-xs ${previousExists ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-amber-200 bg-amber-50 text-amber-900'}`}
                                >
                                    {shouldVerifyPrevious
                                        ? 'Keadaan diambil dari laporan terakhir sebelumnya.'
                                        : previousExists
                                          ? 'Keadaan sebelumnya 0 Ha; ini dapat dicatat sebagai tambahan kejadian baru tanpa verifikasi sisa.'
                                          : `Belum ada laporan periode sebelumnya untuk objek ini; keadaan awal dianggap 0 ${areaUnit}.`}
                                </p>
                            )}
                            <AreaGroup
                                fields={severityItems}
                                title="Keadaan Akhir Periode Sebelumnya"
                                description="Nilai otomatis dan hanya-baca; menjadi dasar verifikasi periode ini."
                                values={previous}
                                readOnly
                                total={formatArea(previousTotal)}
                                unit={areaUnit}
                                tone="border-amber-200 bg-amber-50/60 dark:border-amber-900 dark:bg-amber-950/20"
                            />
                        </div>
                    </SectionTitle>

                    <SectionTitle
                        number="04"
                        title="Luas Sisa, Tambahan, dan Keadaan"
                        description="Laporkan pembagian kondisi awal periode ini, luas serangan baru, serta hasil perhitungan kondisi akhir."
                    >
                        <div className="space-y-4">
                            <AreaGroup
                                fields={severityItems}
                                title="Luas Sisa Periode Berjalan"
                                description={
                                    shouldVerifyPrevious
                                        ? 'Nilai awal mengikuti keadaan sebelumnya. Jumlah sisa, terkendali, dan panen harus sama dengan keadaan sebelumnya.'
                                        : 'Tidak ada keadaan terdahulu yang perlu direkonsiliasi; catat kejadian baru pada luas tambah.'
                                }
                                values={remaining}
                                onChange={(key, value) =>
                                    updateArea(
                                        setRemaining,
                                        remaining,
                                        key as Severity,
                                        value,
                                    )
                                }
                                total={formatArea(sumAreas(remaining))}
                                unit={areaUnit}
                                tone="border-amber-200 bg-amber-50/60 dark:border-amber-900 dark:bg-amber-950/20"
                            />
                            <div className="grid gap-3 sm:grid-cols-2">
                                <AreaInput
                                    label="Terkendali periode ini"
                                    value={controlledArea}
                                    onChange={setControlledArea}
                                    unit={areaUnit}
                                />
                                <AreaInput
                                    label="Panen periode ini"
                                    value={harvestedArea}
                                    onChange={setHarvestedArea}
                                    unit={areaUnit}
                                />
                            </div>
                            {errors.remaining_light_area &&
                                shouldVerifyPrevious && (
                                    <p
                                        role="alert"
                                        className="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-900"
                                    >
                                        {errors.remaining_light_area}
                                    </p>
                                )}
                            <div
                                className={`rounded-lg border px-3 py-2 text-xs ${!shouldVerifyPrevious || Math.round((sumAreas(remaining) + (Number(controlledArea) || 0) + (Number(harvestedArea) || 0)) * 100) === Math.round(previousTotal * 100) ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-amber-200 bg-amber-50 text-amber-900'}`}
                            >
                                {shouldVerifyPrevious ? (
                                    <>
                                        Rekonsiliasi: sisa{' '}
                                        {formatArea(sumAreas(remaining))}{' '}
                                        {areaUnit} + terkendali{' '}
                                        {formatArea(
                                            Number(controlledArea) || 0,
                                        )}{' '}
                                        {areaUnit} + panen{' '}
                                        {formatArea(Number(harvestedArea) || 0)}{' '}
                                        {areaUnit} ={' '}
                                        {formatArea(
                                            sumAreas(remaining) +
                                                (Number(controlledArea) || 0) +
                                                (Number(harvestedArea) || 0),
                                        )}{' '}
                                        {areaUnit}; keadaan sebelumnya{' '}
                                        {formatArea(previousTotal)} {areaUnit}.
                                    </>
                                ) : (
                                    <>
                                        Keadaan sebelumnya{' '}
                                        {formatArea(previousTotal)} {areaUnit};
                                        verifikasi sisa tidak diperlukan. Luas
                                        tambah akan dicatat sebagai kejadian
                                        baru.
                                    </>
                                )}
                            </div>
                            <AreaGroup
                                fields={severityItems}
                                title="Luas Tambah"
                                description="Hanya luas serangan baru pada periode berjalan, bukan serangan lama."
                                values={added}
                                onChange={(key, value) =>
                                    updateArea(
                                        setAdded,
                                        added,
                                        key as Severity,
                                        value,
                                    )
                                }
                                total={formatArea(addedTotal)}
                                unit={areaUnit}
                                tone="border-orange-200 bg-orange-50/60 dark:border-orange-900 dark:bg-orange-950/20"
                            />
                            <AreaGroup
                                fields={severityItems}
                                title="Luas Keadaan Saat Ini"
                                description="Dihitung otomatis per kategori: luas sisa + luas tambah."
                                values={current}
                                readOnly
                                total={formatArea(currentTotal)}
                                unit={areaUnit}
                                tone="border-emerald-200 bg-emerald-50/60 dark:border-emerald-900 dark:bg-emerald-950/20"
                            />
                            <p className="rounded-lg bg-muted/50 px-3 py-2 text-xs leading-5 text-muted-foreground">
                                Luas keadaan dihitung per kategori sebagai luas
                                sisa ditambah luas tambah. Luas pengendalian
                                tidak otomatis mengurangi luas serangan.
                            </p>
                        </div>
                    </SectionTitle>

                    <SectionTitle
                        number="05"
                        title="Luas Pengendalian"
                        description="Catat luas penanganan berdasarkan metode. Pengendalian tidak otomatis mengurangi luas serangan."
                    >
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <AreaInput
                                label="Pestisida sintetik"
                                value={control.sintetis}
                                onChange={(value) =>
                                    updateControl('sintetis', value)
                                }
                                unit={areaUnit}
                            />
                            <AreaInput
                                label="Agens hayati"
                                value={control.hayati}
                                onChange={(value) =>
                                    updateControl('hayati', value)
                                }
                                unit={areaUnit}
                            />
                            <AreaInput
                                label="Cara lain"
                                value={control.caraLain}
                                onChange={(value) =>
                                    updateControl('caraLain', value)
                                }
                                unit={areaUnit}
                            />
                            <AreaInput
                                label="Eradikasi"
                                value={control.eradikasi}
                                onChange={(value) =>
                                    updateControl('eradikasi', value)
                                }
                                unit={areaUnit}
                            />
                        </div>
                        <div className="mt-4 flex justify-end">
                            <span className="rounded-lg bg-violet-50 px-3 py-2 text-xs font-semibold text-violet-900 dark:bg-violet-950/40 dark:text-violet-200">
                                Total luas pengendalian:{' '}
                                {formatArea(controlTotal)} {areaUnit}
                            </span>
                        </div>
                    </SectionTitle>

                    <SectionTitle
                        number="06"
                        title="Dokumentasi dan Geotagging"
                        description="Lampirkan foto pengamatan dan catat koordinat lokasi."
                    >
                        <div className="grid gap-5 lg:grid-cols-2">
                            <Field
                                label="Foto Pengamatan"
                                hint="Pilih satu atau beberapa foto. Unggahan hanya ditampilkan pada pratinjau."
                            >
                                <label className="flex min-h-28 cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-border bg-muted/20 px-4 py-5 text-center transition hover:border-emerald-500 hover:bg-emerald-50/40 dark:hover:bg-emerald-950/20">
                                    <span className="mb-2 flex size-9 items-center justify-center rounded-full bg-background text-emerald-700 shadow-sm dark:text-emerald-300">
                                        <Upload className="size-4" />
                                    </span>
                                    <span className="text-xs font-semibold">
                                        Pilih foto pengamatan
                                    </span>
                                    <span className="mt-1 text-[11px] text-muted-foreground">
                                        Format gambar JPG, PNG, atau WEBP
                                    </span>
                                    <input
                                        type="file"
                                        accept="image/*"
                                        multiple
                                        className="sr-only"
                                        onChange={addPhotos}
                                    />
                                </label>
                                {photos.length > 0 && (
                                    <ul className="mt-2 space-y-1">
                                        {photos.map((file, index) => (
                                            <li
                                                key={`${file.name}-${file.size}-${index}`}
                                                className="flex items-center gap-2 text-xs text-muted-foreground"
                                            >
                                                <FileImage className="size-3.5 text-emerald-700" />
                                                <span className="truncate">
                                                    {file.name}
                                                </span>
                                                <span className="shrink-0">
                                                    (
                                                    {(file.size / 1024).toFixed(
                                                        0,
                                                    )}{' '}
                                                    KB)
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </Field>
                            <div className="space-y-3">
                                <Field
                                    label="Koordinat Geotagging"
                                    hint="Format lintang, bujur. Koordinat dapat dilengkapi dari informasi foto."
                                >
                                    <div className="relative">
                                        <MapPin className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
                                        <input
                                            className={`${inputClass} pl-9`}
                                            placeholder="Contoh: -7.7692, 110.2945"
                                            value={coordinates}
                                            onChange={(event) =>
                                                setCoordinates(
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                </Field>
                                <p className="rounded-lg border border-border bg-muted/30 px-3 py-2 text-[11px] leading-5 text-muted-foreground">
                                    Pembacaan koordinat EXIF dari foto belum
                                    aktif pada pratinjau ini.
                                </p>
                            </div>
                        </div>
                    </SectionTitle>

                    <div className="flex flex-col-reverse justify-between gap-3 border-t border-border pt-4 sm:flex-row sm:items-center">
                        <Button asChild variant="outline">
                            <Link href="/rekapitulasi-opt">
                                <ArrowLeft className="size-4" />
                                Kembali ke Rekap
                            </Link>
                        </Button>
                        <Button
                            type="submit"
                            disabled={
                                processing ||
                                previousLoading ||
                                Boolean(previousError)
                            }
                            className="bg-emerald-700 text-white hover:bg-emerald-800"
                        >
                            <Save className="size-4" />
                            Simpan Laporan
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

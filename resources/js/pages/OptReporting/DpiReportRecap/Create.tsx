import { Head, Link, router, usePage } from '@inertiajs/react';
import { AlertCircle, ArrowLeft, MapPin, Save, Upload } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import type { ChangeEvent, FormEvent } from 'react';
import { optService } from '@/api';
import { AreaGroup } from '@/components/domain';
import { Field, inputClass, NativeSelect } from '@/components/sim/form';
import { Loading } from '@/components/shared';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import type { User } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Hazard = 'banjir' | 'kekeringan' | 'kebakaran';
type Region = {
    id: number;
    parent_id: number | null;
    level: string;
    name: string;
};
type Commodity = { id: number; name: string; group_name: string | null };
type EventOption = {
    event_code: string;
    label: string;
    kabupaten_id: number;
    kecamatan_id: number;
    desa_id: number;
    commodity_id: number;
    variety: string;
    plant_age: number | null;
    planting_area: number;
    area_unit: string;
};
type Props = {
    hazardType: Hazard;
    hazardLabel: string;
    mitigationOptions: string[];
    activeEvents: EventOption[];
    commodities: Commodity[];
    regions: Region[];
};
type AreaState = Record<string, string>;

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
const droughtKeys = ['ringan', 'sedang', 'berat', 'puso'];
const droughtLabels: Record<string, string> = {
    ringan: 'Ringan',
    sedang: 'Sedang',
    berat: 'Berat',
    puso: 'Puso',
};
function emptyValues(keys: string[]): AreaState {
    return Object.fromEntries(keys.map((key) => [key, '0']));
}

export default function CreateDpiReport() {
    const { t } = useI18n();
    const { props } = usePage();
    const user = props.auth.user as User;
    const {
        hazardType,
        hazardLabel,
        mitigationOptions,
        activeEvents,
        commodities,
        regions,
    } = props as typeof props & Props;
    const recapPath = `/rekapitulasi-dpi/${hazardType}`;
    const isAdmin = user.role === 'admin';
    const now = new Date();
    const regionMatches = (name?: string | null, assigned?: string | null) =>
        Boolean(
            name &&
            assigned &&
            name
                .toLocaleLowerCase('id')
                .replace(/^(kabupaten|kota)\s+/i, '')
                .trim() ===
                assigned
                    .toLocaleLowerCase('id')
                    .replace(/^(kabupaten|kota)\s+/i, '')
                    .trim(),
        );
    const assignedKabupaten = regions.find(
        (item) =>
            item.level === 'kabupaten' &&
            regionMatches(item.name, user.kabupaten),
    );
    const assignedKecamatan = regions.find(
        (item) =>
            item.level === 'kecamatan' &&
            regionMatches(item.name, user.kecamatan),
    );
    const assignedDesa = regions.find(
        (item) =>
            item.level === 'desa' &&
            regionMatches(item.name, user.desa) &&
            (!assignedKecamatan || item.parent_id === assignedKecamatan.id),
    );
    const [year, setYear] = useState(String(now.getFullYear()));
    const [month, setMonth] = useState(String(now.getMonth() + 1));
    const [period, setPeriod] = useState<'I' | 'II'>('I');
    const [eventCode, setEventCode] = useState('');
    const [kabupatenId, setKabupatenId] = useState(
        String(assignedKabupaten?.id ?? assignedKecamatan?.parent_id ?? ''),
    );
    const [kecamatanId, setKecamatanId] = useState(
        String(assignedKecamatan?.id ?? ''),
    );
    const [desaId, setDesaId] = useState(String(assignedDesa?.id ?? ''));
    const [commodityId, setCommodityId] = useState('');
    const [variety, setVariety] = useState('');
    const [plantAge, setPlantAge] = useState('');
    const [plantingArea, setPlantingArea] = useState('');
    const [areaUnit, setAreaUnit] = useState('Ha');
    const drought = hazardType === 'kekeringan';
    const remainingKeys = useMemo(
        () =>
            drought
                ? [...droughtKeys, 'terkendali', 'panen']
                : ['terkena', 'puso', 'surut'],
        [drought],
    );
    const addedKeys = useMemo(
        () => (drought ? droughtKeys : ['terkena', 'puso']),
        [drought],
    );
    const [previous, setPrevious] = useState<AreaState>(
        emptyValues(drought ? droughtKeys : ['terkena', 'puso']),
    );
    const [remaining, setRemaining] = useState<AreaState>(
        emptyValues(remainingKeys),
    );
    const [added, setAdded] = useState<AreaState>(emptyValues(addedKeys));
    const [previousLoading, setPreviousLoading] = useState(false);
    const [previousError, setPreviousError] = useState('');
    const [mitigationMethods, setMitigationMethods] = useState<string[]>([]);
    const [mitigationNotes, setMitigationNotes] = useState('');
    const [photos, setPhotos] = useState<File[]>([]);
    const [coordinates, setCoordinates] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);
    const kabupatenOptions = regions.filter(
        (item) => item.level === 'kabupaten',
    );
    const kecamatanOptions = regions.filter(
        (item) =>
            item.level === 'kecamatan' &&
            String(item.parent_id) === kabupatenId &&
            (isAdmin || !assignedKecamatan || item.id === assignedKecamatan.id),
    );
    const desaOptions = regions.filter(
        (item) =>
            item.level === 'desa' &&
            String(item.parent_id) === kecamatanId &&
            (isAdmin || !assignedDesa || item.id === assignedDesa.id),
    );
    const previousFields = useMemo(
        () =>
            drought
                ? droughtKeys.map((key) => ({ key, label: droughtLabels[key] }))
                : [
                      { key: 'terkena', label: 'Terkena' },
                      { key: 'puso', label: 'Puso' },
                  ],
        [drought],
    );
    const remainingFields = drought
        ? [
              ...previousFields,
              { key: 'terkendali', label: 'Terkendali' },
              { key: 'panen', label: 'Panen' },
          ]
        : [
              { key: 'terkena', label: 'Terkena' },
              { key: 'puso', label: 'Puso' },
              { key: 'surut', label: 'Surut' },
          ];
    const addedFields = drought
        ? previousFields
        : [
              { key: 'terkena', label: 'Terkena' },
              { key: 'puso', label: 'Puso' },
          ];
    const current: AreaState = drought
        ? Object.fromEntries(
              droughtKeys.map((key) => [
                  key,
                  String(
                      Math.round(
                          ((Number(remaining[key]) || 0) +
                              (Number(added[key]) || 0)) *
                              100,
                      ) / 100,
                  ),
              ]),
          )
        : {
              terkena: String(
                  Math.round(
                      ((Number(remaining.terkena) || 0) +
                          (Number(added.terkena) || 0)) *
                          100,
                  ) / 100,
              ),
              puso: String(
                  Math.round(
                      ((Number(remaining.puso) || 0) +
                          (Number(added.puso) || 0)) *
                          100,
                  ) / 100,
              ),
          };
    const priorTotal = previousFields.reduce(
        (sum, field) => sum + (Number(previous[field.key]) || 0),
        0,
    );
    const reportedRemainder = remainingFields.reduce(
        (sum, field) => sum + (Number(remaining[field.key]) || 0),
        0,
    );
    const needsVerification = priorTotal > 0;

    useEffect(() => {
        const abortController = new AbortController();
        const params: Record<string, string | number> = {
            hazard_type: hazardType,
            year,
            month,
            period,
            event_code: eventCode,
        };
        setPreviousLoading(true);
        setPreviousError('');
        void (async () => {
            try {
                const response = await optService.dpi.previousState(params, {
                    signal: abortController.signal,
                });
                const state = response.state ?? {};

                const loadedPrevious = Object.fromEntries(
                    (drought ? droughtKeys : ['terkena', 'puso']).map((key) => [
                        key,
                        String(state[key] ?? 0),
                    ]),
                );
                const loadedRemaining = Object.fromEntries(
                    remainingKeys.map((key) => [key, String(state[key] ?? 0)]),
                );
                if (!drought) loadedRemaining.surut = '0';
                loadedRemaining.terkendali = loadedRemaining.terkendali ?? '0';
                loadedRemaining.panen = loadedRemaining.panen ?? '0';
                setPrevious(loadedPrevious);
                setRemaining(loadedRemaining);
                setAdded(emptyValues(addedKeys));
                if (response.area_unit) setAreaUnit(response.area_unit);
            } catch (error: unknown) {
                if (
                    error instanceof DOMException &&
                    error.name === 'AbortError'
                )
                    return;
                setPreviousError(
                    error instanceof Error
                        ? error.message
                        : 'Keadaan sebelumnya gagal dimuat.',
                );
            } finally {
                if (!abortController.signal.aborted) setPreviousLoading(false);
            }
        })();
        return () => abortController.abort();
    }, [
        hazardType,
        year,
        month,
        period,
        eventCode,
        drought,
        remainingKeys,
        addedKeys,
    ]);

    const changeState = (
        setter: (value: AreaState) => void,
        currentState: AreaState,
        key: string,
        value: string,
    ) => setter({ ...currentState, [key]: value });
    const addPhotos = (event: ChangeEvent<HTMLInputElement>) => {
        const selected = Array.from(event.target.files ?? []).filter((file) =>
            file.type.startsWith('image/'),
        );
        setPhotos((currentFiles) => [...currentFiles, ...selected]);
        event.target.value = '';
    };
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setErrors({});
        setProcessing(true);
        router.post(
            recapPath,
            {
                hazard_type: hazardType,
                event_code: eventCode || null,
                year,
                month,
                period,
                kabupaten_id: kabupatenId,
                kecamatan_id: kecamatanId,
                desa_id: desaId,
                commodity_id: commodityId,
                variety,
                plant_age: plantAge,
                planting_area: plantingArea,
                area_unit: areaUnit,
                remaining_state: remaining,
                added_state: added,
                mitigation_methods: mitigationMethods,
                mitigation_notes: mitigationNotes,
                coordinates,
                photos,
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onError: (validationErrors) => {
                    setErrors(validationErrors as Record<string, string>);
                    setProcessing(false);
                },
                onFinish: () => setProcessing(false),
            },
        );
    };
    const selectEvent = (code: string) => {
        setEventCode(code);
        const selected = activeEvents.find((item) => item.event_code === code);
        if (!selected) {
            setKabupatenId(
                String(
                    assignedKabupaten?.id ?? assignedKecamatan?.parent_id ?? '',
                ),
            );
            setKecamatanId(String(assignedKecamatan?.id ?? ''));
            setDesaId(String(assignedDesa?.id ?? ''));
            setCommodityId('');
            setVariety('');
            setPlantAge('');
            setPlantingArea('');
            setAreaUnit('Ha');
            return;
        }
        setKabupatenId(String(selected.kabupaten_id));
        setKecamatanId(String(selected.kecamatan_id));
        setDesaId(String(selected.desa_id));
        setCommodityId(String(selected.commodity_id));
        setVariety(selected.variety);
        setPlantAge(
            selected.plant_age === null ? '' : String(selected.plant_age),
        );
        setPlantingArea(String(selected.planting_area));
        setAreaUnit(selected.area_unit);
    };

    return (
        <>
            <Head title={`Tambah Laporan ${hazardLabel}`} />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pelaporan POPT"
                    title={`Tambah Laporan ${hazardLabel}`}
                    description="Catat perkembangan satu kejadian bencana pada periode terpilih."
                    backHref={recapPath}
                    backLabel="Kembali ke rekapitulasi"
                    actions={
                        <Button asChild variant="outline">
                            <Link href={recapPath}>
                                <ArrowLeft className="size-4" />{t('common.cancel')}</Link>
                        </Button>
                    }
                />
                <div className="flex items-start gap-3 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-xs leading-5 text-sky-900">
                    <AlertCircle className="mt-0.5 size-4 shrink-0" />
                    <p>
                        Keadaan awal dimuat dari laporan kejadian sebelumnya.
                        Laporan dengan luas sisa tidak nol harus lolos
                        rekonsiliasi sebelum disimpan.
                    </p>
                </div>
                {Object.keys(errors).length > 0 && (
                    <div
                        role="alert"
                        className="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900"
                    >
                        <strong>{t('common.reportNotAcceptable')}</strong>
                        <ul className="mt-1 list-inside list-disc">
                            {Object.entries(errors).map(([field, message]) => (
                                <li key={field}>{message}</li>
                            ))}
                        </ul>
                    </div>
                )}
                <form onSubmit={submit} className="space-y-4">
                    <SectionCard
                        title="01. Periode, Kejadian, dan Wilayah"
                        subtitle="Pilih kejadian yang masih berlangsung untuk melanjutkan riwayatnya."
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
                            </Field>
                            <Field label={t('common.month')} required>
                                <NativeSelect
                                    value={month}
                                    onChange={(event) =>
                                        setMonth(event.target.value)
                                    }
                                >
                                    {months.map((item, index) => (
                                        <option key={item} value={index + 1}>
                                            {item}
                                        </option>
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
                            </Field>
                            <Field
                                label="ID Kejadian"
                                hint="Pilih kejadian aktif untuk memperbarui; kosongkan untuk kejadian baru."
                            >
                                <NativeSelect
                                    value={eventCode}
                                    onChange={(event) =>
                                        selectEvent(event.target.value)
                                    }
                                >
                                    <option value="">Buat kejadian baru</option>
                                    {activeEvents.map((item) => (
                                        <option
                                            key={item.event_code}
                                            value={item.event_code}
                                        >
                                            {item.label}
                                        </option>
                                    ))}
                                </NativeSelect>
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
                                        {kabupatenOptions.map((item) => (
                                            <option
                                                key={item.id}
                                                value={item.id}
                                            >
                                                {item.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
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
                                    <option value="">{t('common.selectDistrict')}</option>
                                    {kecamatanOptions.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.name}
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
                                        Pilih desa / kelurahan
                                    </option>
                                    {desaOptions.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.name}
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
                    </SectionCard>
                    <SectionCard
                        title="02. Objek Terdampak"
                        subtitle="Gunakan identitas objek yang sama saat memperbarui kejadian."
                    >
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <Field label="Komoditi" required>
                                <NativeSelect
                                    required
                                    value={commodityId}
                                    onChange={(event) =>
                                        setCommodityId(event.target.value)
                                    }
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
                            <Field label="Varietas">
                                <input
                                    className={inputClass}
                                    value={variety}
                                    onChange={(event) =>
                                        setVariety(event.target.value)
                                    }
                                    placeholder="Nama varietas"
                                />
                            </Field>
                            <Field label="Umur Tanaman (Hari)">
                                <input
                                    type="number"
                                    min="0"
                                    className={inputClass}
                                    value={plantAge}
                                    onChange={(event) =>
                                        setPlantAge(event.target.value)
                                    }
                                />
                            </Field>
                            <Field label="Luas Tanam" required>
                                <div className="flex gap-2">
                                    <input
                                        required
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        className={inputClass}
                                        value={plantingArea}
                                        onChange={(event) =>
                                            setPlantingArea(event.target.value)
                                        }
                                    />
                                    <NativeSelect
                                        className="w-24 shrink-0"
                                        value={areaUnit}
                                        disabled={needsVerification}
                                        onChange={(event) =>
                                            setAreaUnit(event.target.value)
                                        }
                                    >
                                        <option>Ha</option>
                                        <option>m²</option>
                                    </NativeSelect>
                                </div>
                            </Field>
                        </div>
                    </SectionCard>
                    <SectionCard
                        title="03. Perkembangan Luas"
                        subtitle={
                            drought
                                ? 'Kekeringan memakai kategori tingkat dampak seperti laporan OPT.'
                                : `${hazardLabel} menggunakan luas terdampak, puso, dan luas yang telah surut.`
                        }
                    >
                        {previousError && (
                            <p
                                role="alert"
                                className="mb-3 text-sm text-rose-700"
                            >
                                {previousError}
                            </p>
                        )}
                        {previousLoading && (
                            <Loading
                                label="Memuat keadaan periode sebelumnya…"
                                size="sm"
                                className="mb-3 text-xs text-muted-foreground"
                            />
                        )}
                        <div className="space-y-4">
                            <AreaGroup
                                title="Keadaan Sebelumnya"
                                description="Terisi otomatis dari periode terakhir pada kejadian yang sama."
                                values={previous}
                                fields={previousFields}
                                unit={areaUnit}
                                tone="border-slate-200 bg-slate-50/70"
                                readOnly
                            />
                            <AreaGroup
                                title="Sisa pada Periode Berjalan"
                                description={
                                    drought
                                        ? 'Masukkan luas yang masih mengalami tingkat kekeringan; luas terkendali/panen dipisahkan untuk verifikasi.'
                                        : 'Masukkan luas yang masih terkena, menjadi puso, atau sudah surut.'
                                }
                                values={remaining}
                                fields={remainingFields}
                                unit={areaUnit}
                                tone="border-amber-200 bg-amber-50/50"
                                onChange={(key, value) =>
                                    changeState(
                                        setRemaining,
                                        remaining,
                                        key,
                                        value,
                                    )
                                }
                            />
                            <AreaGroup
                                title="Tambah pada Periode Berjalan"
                                description="Hanya kejadian/luas baru yang dicatat; jangan mengulang sisa periode sebelumnya."
                                values={added}
                                fields={addedFields}
                                unit={areaUnit}
                                tone="border-orange-200 bg-orange-50/50"
                                onChange={(key, value) =>
                                    changeState(setAdded, added, key, value)
                                }
                            />
                            <AreaGroup
                                title="Keadaan Akhir (Otomatis)"
                                description={
                                    drought
                                        ? 'Jumlah sisa dan tambahan pada setiap kategori.'
                                        : 'Jumlah sisa dan tambahan pada kategori terkena dan puso; luas surut tidak termasuk keadaan aktif.'
                                }
                                values={current}
                                fields={previousFields}
                                unit={areaUnit}
                                tone="border-emerald-200 bg-emerald-50/50"
                                readOnly
                            />
                            {needsVerification && (
                                <p
                                    className={`rounded-lg px-3 py-2 text-xs ${Math.round(reportedRemainder * 100) === Math.round(priorTotal * 100) ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-900'}`}
                                >
                                    Verifikasi kondisi sebelumnya: total
                                    sisa/terkendali/panen{' '}
                                    {reportedRemainder.toLocaleString('id-ID', {
                                        maximumFractionDigits: 2,
                                    })}{' '}
                                    {areaUnit} dari keadaan sebelumnya{' '}
                                    {priorTotal.toLocaleString('id-ID', {
                                        maximumFractionDigits: 2,
                                    })}{' '}
                                    {areaUnit}.
                                </p>
                            )}
                        </div>
                    </SectionCard>
                    <SectionCard
                        title="04. Upaya Penanggulangan"
                        subtitle={`Pilih upaya yang telah dilakukan untuk ${hazardLabel.toLocaleLowerCase()}.`}
                    >
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {mitigationOptions.map((item) => (
                                <label
                                    key={item}
                                    className="flex items-center gap-2 rounded-lg border border-border px-3 py-2.5 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        checked={mitigationMethods.includes(
                                            item,
                                        )}
                                        onChange={(event) =>
                                            setMitigationMethods(
                                                (currentMethods) =>
                                                    event.target.checked
                                                        ? [
                                                              ...currentMethods,
                                                              item,
                                                          ]
                                                        : currentMethods.filter(
                                                              (method) =>
                                                                  method !==
                                                                  item,
                                                          ),
                                            )
                                        }
                                        className="size-4 accent-emerald-700"
                                    />
                                    {item}
                                </label>
                            ))}
                        </div>
                        <Field label="Catatan / rincian upaya" className="mt-4">
                            <textarea
                                className={inputClass}
                                rows={3}
                                maxLength={2000}
                                value={mitigationNotes}
                                onChange={(event) =>
                                    setMitigationNotes(event.target.value)
                                }
                                placeholder="Jelaskan sarana, pelaksana, atau hasil penanggulangan."
                            />
                        </Field>
                    </SectionCard>
                    <SectionCard
                        title="05. Dokumentasi dan Lokasi"
                        subtitle="Tambahkan foto kejadian dan koordinat lokasi jika tersedia."
                    >
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field label="Foto kejadian">
                                <label className="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-dashed border-border px-4 py-6 text-sm text-muted-foreground hover:bg-muted/30">
                                    <Upload className="size-4" />
                                    Pilih foto
                                    <input
                                        type="file"
                                        accept="image/*"
                                        multiple
                                        className="sr-only"
                                        onChange={addPhotos}
                                    />
                                </label>
                                {photos.length > 0 && (
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        {photos.length} foto dipilih
                                    </p>
                                )}
                            </Field>
                            <Field
                                label="Koordinat"
                                hint="Contoh: -3.32, 114.59"
                            >
                                <div className="relative">
                                    <MapPin className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
                                    <input
                                        className={`${inputClass} pl-9`}
                                        value={coordinates}
                                        onChange={(event) =>
                                            setCoordinates(event.target.value)
                                        }
                                        placeholder="Lintang, bujur"
                                    />
                                </div>
                            </Field>
                        </div>
                    </SectionCard>
                    <div className="flex justify-end">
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
                            {processing
                                ? 'Memverifikasi dan menyimpan…'
                                : 'Simpan Laporan'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

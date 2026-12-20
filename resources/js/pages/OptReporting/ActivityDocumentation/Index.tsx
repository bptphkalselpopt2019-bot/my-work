import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarDays,
    Check,
    CloudRain,
    FileText,
    Image,
    MapPin,
    Paperclip,
    Plus,
    Sprout,
    Users,
    X,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import type { ChangeEvent, FormEvent } from 'react';
import {
    MasterDataReferenceBar,
    type MasterDataLink,
} from '@/components/master-data';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Attachment = {
    id: string;
    file: File;
};

type Region = {
    id: number;
    parent_id: number | null;
    level: 'kabupaten' | 'kecamatan' | 'desa';
    name: string;
};

type LinkOption = {
    id: number;
    label: string;
    commodityId: number | null;
    desaId?: number;
};

type ActivityRecord = {
    id: number;
    activityDate: string;
    activityType: string;
    activityName: string;
    category: string;
    incidentName: string | null;
    commodity: string | null;
    optTarget: string | null;
    location: string;
    participants: number | null;
    affectedArea: number | string | null;
    handledArea: number | string | null;
    methods: string[];
    stockTransaction: {
        number: string;
        date: string;
        items: {
            pesticideId: number;
            name: string | null;
            inventoryType: string | null;
            batch: string | null;
            quantity: number | string;
            unit: string;
        }[];
    } | null;
    distribution: { id: number; number: string } | null;
    optReport: { year: number; month: number; period: string } | null;
    dpiReport: {
        year: number;
        month: number;
        period: string;
        hazardType: string;
    } | null;
    attachments: { name: string; url: string }[];
    monitorings: {
        id: number;
        date: string;
        result: string;
        followUpRequired: boolean;
        followUp: string | null;
        monitorer: string | null;
        attachments: { name: string; url: string }[];
    }[];
    canAddMonitoring: boolean;
    status: string;
};

type StockItemOption = {
    id: number;
    code: string;
    name: string;
    type: string;
    typeLabel: string;
    unit: string;
    available: number;
};

type Props = {
    records: Paginator<ActivityRecord>;
    filters: {
        year: string | number;
        category: string;
        region_id: string;
        search: string;
    };
    regions: Region[];
    commodities: { id: number; name: string }[];
    optTargets: { id: number; name: string; type: string }[];
    stockItems: StockItemOption[];
    distributions: LinkOption[];
    selectedDistributionId: number | null;
    optReports: LinkOption[];
    dpiReports: LinkOption[];
    masterLinks?: MasterDataLink[];
    canManageMaster?: boolean;
};

const activityTypes = [
    'Gerakan Pengendalian',
    'Gerakan Penanganan',
    'Monitoring / Survei',
    'Sosialisasi / Penyuluhan',
    'Lainnya',
];

const controlMethods = [
    'Mekanis',
    'Kultur teknis',
    'Agens hayati',
    'Pestisida',
    'Mitigasi dampak iklim',
    'Lainnya',
];

function localDate(): string {
    const now = new Date();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${now.getFullYear()}-${month}-${day}`;
}

function formatFileSize(size: number): string {
    return size < 1024 * 1024
        ? `${Math.max(1, Math.round(size / 1024))} KB`
        : `${(size / (1024 * 1024)).toFixed(1)} MB`;
}

export default function ActivityDocumentationIndex({
    records,
    filters,
    regions,
    commodities,
    optTargets,
    stockItems,
    distributions,
    selectedDistributionId,
    optReports,
    dpiReports,
    masterLinks = [],
    canManageMaster = false,
}: Props) {
    const { t } = useI18n();
    const [attachments, setAttachments] = useState<Attachment[]>([]);
    const [materials, setMaterials] = useState([
        { productId: '', quantity: '' },
    ]);
    const [notice, setNotice] = useState(false);
    const [saving, setSaving] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [monitoringErrors, setMonitoringErrors] = useState<
        Record<string, string>
    >({});
    const [monitoringSavingId, setMonitoringSavingId] = useState<number | null>(
        null,
    );
    const [followUpRequired, setFollowUpRequired] = useState<
        Record<number, boolean>
    >({});
    const [kabupatenId, setKabupatenId] = useState('');
    const [kecamatanId, setKecamatanId] = useState('');
    const [desaId, setDesaId] = useState('');
    const [filterYear, setFilterYear] = useState(String(filters.year));
    const [filterCategory, setFilterCategory] = useState(filters.category);
    const [filterRegion, setFilterRegion] = useState(filters.region_id);
    const [filterSearch, setFilterSearch] = useState(filters.search);

    const kabupatenOptions = useMemo(
        () => regions.filter((region) => region.level === 'kabupaten'),
        [regions],
    );
    const kecamatanOptions = useMemo(
        () =>
            regions.filter(
                (region) =>
                    region.level === 'kecamatan' &&
                    (!kabupatenId || String(region.parent_id) === kabupatenId),
            ),
        [kabupatenId, regions],
    );
    const desaOptions = useMemo(
        () =>
            regions.filter(
                (region) =>
                    region.level === 'desa' &&
                    (!kecamatanId || String(region.parent_id) === kecamatanId),
            ),
        [kecamatanId, regions],
    );

    const handleFiles = (event: ChangeEvent<HTMLInputElement>) => {
        const files = Array.from(event.target.files ?? []).filter(
            (file) =>
                file.type.startsWith('image/') ||
                file.type === 'application/pdf',
        );

        setAttachments((current) => [
            ...current,
            ...files.map((file) => ({
                id: `${file.name}-${file.size}-${file.lastModified}`,
                file,
            })),
        ]);
        event.target.value = '';
        setNotice(false);
    };

    const removeAttachment = (id: string) => {
        setAttachments((current) =>
            current.filter((attachment) => attachment.id !== id),
        );
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const form = event.currentTarget;
        const formData = new FormData(form);
        const selectedMaterials = materials.filter(
            (material) => material.productId !== '' || material.quantity !== '',
        );
        if (
            selectedMaterials.some(
                (material) =>
                    material.productId === '' || material.quantity === '',
            )
        ) {
            setErrors({
                materials:
                    'Pilih barang dan jumlah untuk setiap bahan yang digunakan.',
            });
            return;
        }
        for (const [index, material] of selectedMaterials.entries()) {
            const product = stockItems.find(
                (item) => String(item.id) === material.productId,
            );
            if (product && Number(material.quantity) > product.available) {
                setErrors({
                    [`materials.${index}.quantity`]: `Stok tersedia hanya ${product.available} ${product.unit}.`,
                });
                return;
            }
            formData.append(
                `materials[${index}][pesticide_id]`,
                material.productId,
            );
            formData.append(`materials[${index}][quantity]`, material.quantity);
        }
        attachments.forEach(({ file }) =>
            formData.append('attachments[]', file),
        );
        setSaving(true);
        setErrors({});
        router.post('/dokumentasi-kegiatan', formData, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setNotice(true);
                setAttachments([]);
                setMaterials([{ productId: '', quantity: '' }]);
            },
            onError: setErrors,
            onFinish: () => setSaving(false),
        });
    };

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/dokumentasi-kegiatan',
            {
                year: filterYear || undefined,
                category: filterCategory || undefined,
                region_id: filterRegion || undefined,
                search: filterSearch || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const submitMonitoring = (
        event: FormEvent<HTMLFormElement>,
        activityId: number,
    ) => {
        event.preventDefault();
        const form = event.currentTarget;
        setMonitoringErrors({});
        setMonitoringSavingId(activityId);

        router.post(
            `/dokumentasi-kegiatan/${activityId}/pemantauan`,
            new FormData(form),
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    form.reset();
                    setMonitoringErrors({});
                    setFollowUpRequired((current) => ({
                        ...current,
                        [activityId]: false,
                    }));
                },
                onError: setMonitoringErrors,
                onFinish: () => setMonitoringSavingId(null),
            },
        );
    };

    return (
        <>
            <Head title="Kegiatan Pengendalian OPT/DPI" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pengamatan Lapangan"
                    title="Kegiatan Pengendalian OPT/DPI"
                    description="Catat kegiatan, lokasi, sasaran, luas, metode, penggunaan bahan stok, bukti, dan hasil pemantauan pascatindakan."
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                {notice && (
                    <div
                        className="flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900"
                        role="status"
                    >
                        <Check
                            className="mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <p>
                            <strong>Dokumentasi tersimpan.</strong> Data
                            kegiatan tercatat dan dapat ditelusuri pada riwayat.
                        </p>
                    </div>
                )}
                {Object.keys(errors).length > 0 && (
                    <div
                        className="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900"
                        role="alert"
                    >
                        <p className="font-semibold">
                            Periksa kembali data dokumentasi:
                        </p>
                        <ul className="mt-1 list-disc pl-5">
                            {Object.entries(errors).map(([field, message]) => (
                                <li key={field}>{message}</li>
                            ))}
                        </ul>
                    </div>
                )}

                <form
                    onSubmit={handleSubmit}
                    onReset={() => {
                        setAttachments([]);
                        setNotice(false);
                        setErrors({});
                        setKabupatenId('');
                        setKecamatanId('');
                        setDesaId('');
                        setMaterials([{ productId: '', quantity: '' }]);
                    }}
                    className="space-y-4"
                >
                    <SectionCard
                        title="Informasi Kegiatan"
                        subtitle="Jenis, waktu, dan pelaksana kegiatan di lapangan."
                        icon={<CalendarDays className="size-4" />}
                    >
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            <Field label="Jenis Kegiatan" required>
                                <NativeSelect
                                    name="activity_type"
                                    defaultValue=""
                                    required
                                >
                                    <option value="" disabled>
                                        Pilih jenis kegiatan
                                    </option>
                                    {activityTypes.map((activityType) => (
                                        <option
                                            key={activityType}
                                            value={activityType}
                                        >
                                            {activityType}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field label="Tanggal Kegiatan" required>
                                <DatePicker
                                    
                                    name="activity_date"
                                    defaultValue={localDate()}
                                    required
                                    className={inputClass}
                                />
                            </Field>
                            <Field label="Nama / Tema Kegiatan" required>
                                <input
                                    type="text"
                                    name="activity_name"
                                    required
                                    placeholder="Contoh: Gerakan pengendalian wereng"
                                    className={inputClass}
                                />
                            </Field>
                            <Field label="Kategori Kejadian" required>
                                <NativeSelect
                                    name="incident_category"
                                    aria-label="Kategori kejadian"
                                    defaultValue=""
                                    required
                                >
                                    <option value="" disabled>{t('common.selectCategory')}</option>
                                    <option value="opt">{t('common.optAttack')}</option>
                                    <option value="dpi">
                                        Dampak Perubahan Iklim (DPI)
                                    </option>
                                    <option value="opt-dpi">{t('common.optAndDpi')}</option>
                                </NativeSelect>
                                <NativeSelect
                                    aria-label="Wilayah kegiatan"
                                    value={filterRegion}
                                    onChange={(event) =>
                                        setFilterRegion(event.target.value)
                                    }
                                >
                                    <option value="">{t('common.allRegions')}</option>
                                    {regions.map((region) => (
                                        <option
                                            key={region.id}
                                            value={region.id}
                                        >
                                            {region.name} · {region.level}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field label="Nama OPT / Jenis Dampak DPI">
                                <input
                                    type="text"
                                    name="incident_name"
                                    placeholder="Contoh: tikus, banjir, atau kekeringan"
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="OPT Sasaran"
                                error={errors.opt_target_id}
                            >
                                <NativeSelect
                                    name="opt_target_id"
                                    defaultValue=""
                                >
                                    <option value="">
                                        Pilih OPT (opsional)
                                    </option>
                                    {optTargets.map((target) => (
                                        <option
                                            key={target.id}
                                            value={target.id}
                                        >
                                            {target.name} ({target.type})
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Komoditas Terdampak"
                                error={errors.commodity_id}
                            >
                                <NativeSelect
                                    name="commodity_id"
                                    defaultValue=""
                                >
                                    <option value="">
                                        Pilih komoditas (opsional)
                                    </option>
                                    {commodities.map((commodity) => (
                                        <option
                                            key={commodity.id}
                                            value={commodity.id}
                                        >
                                            {commodity.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field label="Penanggung Jawab / POPT">
                                <input
                                    type="text"
                                    name="officer"
                                    placeholder="Nama petugas kegiatan"
                                    className={inputClass}
                                />
                            </Field>
                            <Field label="Pengeluaran Pestisida">
                                <NativeSelect
                                    name="distribution_id"
                                    defaultValue={String(
                                        selectedDistributionId ?? '',
                                    )}
                                >
                                    <option value="">
                                        Tidak terkait pengeluaran
                                    </option>
                                    {distributions.map((distribution) => (
                                        <option
                                            key={distribution.id}
                                            value={distribution.id}
                                        >
                                            {distribution.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field label="Laporan OPT Terkait">
                                <NativeSelect
                                    name="opt_report_id"
                                    defaultValue=""
                                >
                                    <option value="">
                                        Tidak terkait laporan OPT
                                    </option>
                                    {optReports.map((report) => (
                                        <option
                                            key={report.id}
                                            value={report.id}
                                        >
                                            {report.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field label="Laporan DPI Terkait">
                                <NativeSelect
                                    name="dpi_report_id"
                                    defaultValue=""
                                >
                                    <option value="">
                                        Tidak terkait laporan DPI
                                    </option>
                                    {dpiReports.map((report) => (
                                        <option
                                            key={report.id}
                                            value={report.id}
                                        >
                                            {report.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field label="Jumlah Peserta">
                                <div className="relative">
                                    <Users
                                        className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                    <input
                                        type="number"
                                        name="participants"
                                        aria-label="Jumlah peserta"
                                        min="0"
                                        placeholder="0"
                                        className={`${inputClass} pl-9`}
                                    />
                                </div>
                            </Field>
                        </div>
                    </SectionCard>

                    <SectionCard
                        title="Lokasi dan Luas Terdampak"
                        subtitle="Lokasi pelaksanaan serta perkiraan dampak dan penanganan."
                        icon={<MapPin className="size-4" />}
                    >
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <Field
                                label="Kabupaten / Kota"
                                required
                                error={errors.kabupaten_id}
                            >
                                <NativeSelect
                                    name="kabupaten_id"
                                    value={kabupatenId}
                                    onChange={(event) => {
                                        setKabupatenId(event.target.value);
                                        setKecamatanId('');
                                        setDesaId('');
                                    }}
                                    required
                                >
                                    <option value="">
                                        Pilih kabupaten / kota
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
                            </Field>
                            <Field
                                label="Kecamatan"
                                required
                                error={errors.kecamatan_id}
                            >
                                <NativeSelect
                                    name="kecamatan_id"
                                    value={kecamatanId}
                                    onChange={(event) => {
                                        setKecamatanId(event.target.value);
                                        setDesaId('');
                                    }}
                                    required
                                >
                                    <option value="">{t('common.selectDistrict')}</option>
                                    {kecamatanOptions.map((region) => (
                                        <option
                                            key={region.id}
                                            value={region.id}
                                        >
                                            {region.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Desa / Kelurahan"
                                error={errors.desa_id}
                            >
                                <NativeSelect
                                    name="desa_id"
                                    value={desaId}
                                    onChange={(event) =>
                                        setDesaId(event.target.value)
                                    }
                                >
                                    <option value="">
                                        Pilih desa (opsional)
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
                            </Field>
                            <Field label="Kelompok Tani">
                                <input
                                    type="text"
                                    name="farmer_group"
                                    placeholder="Nama kelompok tani"
                                    className={inputClass}
                                />
                            </Field>
                            <Field label="Luas Terdampak (Ha)">
                                <input
                                    type="number"
                                    name="affected_area"
                                    min="0"
                                    step="0.01"
                                    placeholder="0,00"
                                    className={inputClass}
                                />
                            </Field>
                            <Field label="Luas Ditangani (Ha)">
                                <input
                                    type="number"
                                    name="handled_area"
                                    min="0"
                                    step="0.01"
                                    placeholder="0,00"
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Koordinat / Keterangan Lokasi"
                                className="sm:col-span-2"
                            >
                                <input
                                    type="text"
                                    name="location_detail"
                                    placeholder="Nama hamparan, blok, atau titik koordinat"
                                    className={inputClass}
                                />
                            </Field>
                        </div>
                    </SectionCard>

                    <div className="grid gap-4 xl:grid-cols-2">
                        <SectionCard
                            title="Bentuk Penanganan"
                            subtitle="Pilih metode yang diterapkan pada kegiatan."
                            icon={<Sprout className="size-4" />}
                        >
                            <div className="grid gap-2 sm:grid-cols-2">
                                {controlMethods.map((method) => (
                                    <label
                                        key={method}
                                        className="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-md border border-border px-3 py-2 text-sm text-foreground transition-colors hover:bg-muted/60"
                                    >
                                        <input
                                            type="checkbox"
                                            name="methods[]"
                                            value={method}
                                            className="size-4 accent-emerald-600"
                                        />
                                        {method}
                                    </label>
                                ))}
                            </div>
                            <div className="mt-4 space-y-4">
                                <Field label="Uraian Pelaksanaan">
                                    <NativeTextarea
                                        name="activity_description"
                                        rows={4}
                                        placeholder="Jelaskan kegiatan, sasaran, dan tahapan pelaksanaan..."
                                    />
                                </Field>
                                <Field label="Rencana Tindak Lanjut Awal">
                                    <NativeTextarea
                                        name="follow_up"
                                        rows={3}
                                        placeholder="Catat rencana awal; hasil pemantauan pascatindakan dicatat pada riwayat kegiatan..."
                                    />
                                </Field>
                            </div>
                        </SectionCard>

                        <SectionCard
                            title="Dokumentasi Pendukung"
                            subtitle="Lampirkan foto kegiatan atau dokumen pendukung."
                            icon={<Paperclip className="size-4" />}
                        >
                            <label className="flex min-h-44 cursor-pointer flex-col items-center justify-center rounded-lg border border-dashed border-emerald-300 bg-emerald-50/50 px-5 py-7 text-center transition-colors hover:bg-emerald-50">
                                <span className="mb-3 flex size-11 items-center justify-center rounded-full bg-white text-emerald-700 shadow-sm ring-1 ring-emerald-100">
                                    <CloudRain
                                        className="size-5"
                                        aria-hidden="true"
                                    />
                                </span>
                                <span className="text-sm font-semibold text-foreground">
                                    Pilih foto atau dokumen
                                </span>
                                <span className="mt-1 text-xs text-muted-foreground">
                                    JPG, PNG, WEBP, atau PDF
                                </span>
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp,application/pdf"
                                    multiple
                                    onChange={handleFiles}
                                    className="sr-only"
                                />
                            </label>

                            {attachments.length > 0 && (
                                <ul className="mt-4 divide-y divide-border rounded-md border border-border">
                                    {attachments.map(({ id, file }) => (
                                        <li
                                            key={id}
                                            className="flex items-center gap-3 px-3 py-2.5"
                                        >
                                            {file.type.startsWith('image/') ? (
                                                <Image
                                                    className="size-4 shrink-0 text-emerald-700"
                                                    aria-hidden="true"
                                                />
                                            ) : (
                                                <FileText
                                                    className="size-4 shrink-0 text-rose-700"
                                                    aria-hidden="true"
                                                />
                                            )}
                                            <span className="min-w-0 flex-1 truncate text-sm text-foreground">
                                                {file.name}
                                            </span>
                                            <span className="shrink-0 text-xs text-muted-foreground">
                                                {formatFileSize(file.size)}
                                            </span>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    removeAttachment(id)
                                                }
                                                aria-label={`Hapus ${file.name}`}
                                                className="flex size-8 shrink-0 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                                            >
                                                <X className="size-4" />
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </SectionCard>
                    </div>

                    <SectionCard
                        title="Bahan yang Digunakan"
                        subtitle="Penggunaan bahan akan membuat transaksi stok keluar otomatis dengan alokasi batch FEFO."
                        icon={<Sprout className="size-4" />}
                    >
                        <div className="space-y-3">
                            {materials.map((material, index) => {
                                const selected = stockItems.find(
                                    (item) =>
                                        String(item.id) === material.productId,
                                );
                                const usedIds = materials
                                    .filter((_, position) => position !== index)
                                    .map((item) => item.productId);

                                return (
                                    <div
                                        key={index}
                                        className="grid gap-3 rounded-lg border border-border p-3 sm:grid-cols-[minmax(0,1fr)_180px_auto]"
                                    >
                                        <Field
                                            label={`Barang ${index + 1}`}
                                            error={
                                                errors[
                                                    `materials.${index}.pesticide_id`
                                                ]
                                            }
                                        >
                                            <NativeSelect
                                                value={material.productId}
                                                onChange={(event) =>
                                                    setMaterials((current) =>
                                                        current.map(
                                                            (item, position) =>
                                                                position ===
                                                                index
                                                                    ? {
                                                                          ...item,
                                                                          productId:
                                                                              event
                                                                                  .target
                                                                                  .value,
                                                                      }
                                                                    : item,
                                                        ),
                                                    )
                                                }
                                            >
                                                <option value="">
                                                    Tidak menggunakan bahan stok
                                                </option>
                                                {stockItems.map((item) => (
                                                    <option
                                                        key={item.id}
                                                        value={item.id}
                                                        disabled={
                                                            item.available <=
                                                                0 ||
                                                            usedIds.includes(
                                                                String(item.id),
                                                            )
                                                        }
                                                    >
                                                        {item.code} ·{' '}
                                                        {item.name} ·{' '}
                                                        {item.typeLabel} (stok{' '}
                                                        {item.available}{' '}
                                                        {item.unit})
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                        </Field>
                                        <Field
                                            label="Jumlah"
                                            error={
                                                errors[
                                                    `materials.${index}.quantity`
                                                ]
                                            }
                                        >
                                            <input
                                                type="number"
                                                min="0.01"
                                                max={selected?.available}
                                                step="0.01"
                                                className={inputClass}
                                                value={material.quantity}
                                                onChange={(event) =>
                                                    setMaterials((current) =>
                                                        current.map(
                                                            (item, position) =>
                                                                position ===
                                                                index
                                                                    ? {
                                                                          ...item,
                                                                          quantity:
                                                                              event
                                                                                  .target
                                                                                  .value,
                                                                      }
                                                                    : item,
                                                        ),
                                                    )
                                                }
                                                placeholder={
                                                    selected
                                                        ? `Satuan ${selected.unit}`
                                                        : '0,00'
                                                }
                                            />
                                        </Field>
                                        <div className="flex items-end">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="icon"
                                                aria-label={`Hapus bahan ${index + 1}`}
                                                title="Hapus bahan"
                                                disabled={
                                                    materials.length === 1
                                                }
                                                onClick={() =>
                                                    setMaterials((current) =>
                                                        current.filter(
                                                            (_, position) =>
                                                                position !==
                                                                index,
                                                        ),
                                                    )
                                                }
                                            >
                                                <X className="size-4" />
                                            </Button>
                                        </div>
                                    </div>
                                );
                            })}
                            <div className="flex items-center justify-between gap-3">
                                <p className="text-xs text-muted-foreground">
                                    {stockItems.length === 0
                                        ? 'Tidak ada barang stok aktif yang dapat dipilih.'
                                        : 'Stok akan diperiksa kembali dan dikeluarkan saat kegiatan disimpan.'}
                                </p>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        setMaterials((current) => [
                                            ...current,
                                            { productId: '', quantity: '' },
                                        ])
                                    }
                                >
                                    <Plus className="size-4" /> Tambah Barang
                                </Button>
                            </div>
                            {errors.materials && (
                                <p className="text-xs font-medium text-rose-600">
                                    {errors.materials}
                                </p>
                            )}
                        </div>
                    </SectionCard>

                    <div className="flex flex-col-reverse justify-end gap-2 border-t border-border pt-4 sm:flex-row">
                        <Button type="reset" variant="outline">
                            Reset Formulir
                        </Button>
                        <Button
                            type="submit"
                            disabled={saving}
                            className="bg-emerald-700 text-white hover:bg-emerald-800"
                        >
                            <Plus className="size-4" />
                            {saving ? 'Menyimpan...' : 'Simpan Dokumentasi'}
                        </Button>
                    </div>
                </form>

                <SectionCard
                    title="Riwayat Dokumentasi"
                    subtitle={`${records.total} kegiatan tercatat`}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-2 border-b border-border p-4 sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <input
                            type="number"
                            min="2000"
                            max="2100"
                            aria-label="Tahun kegiatan"
                            placeholder={t('common.allYears')}
                            className={inputClass}
                            value={filterYear}
                            onChange={(event) =>
                                setFilterYear(event.target.value)
                            }
                        />
                        <NativeSelect
                            aria-label="Kategori kejadian"
                            value={filterCategory}
                            onChange={(event) =>
                                setFilterCategory(event.target.value)
                            }
                        >
                            <option value="">{t('common.allCategories')}</option>
                            <option value="opt">{t('common.optAttack')}</option>
                            <option value="dpi">Dampak DPI</option>
                            <option value="opt-dpi">{t('common.optAndDpi')}</option>
                        </NativeSelect>
                        <input
                            type="search"
                            aria-label="Cari dokumentasi"
                            placeholder="Cari kegiatan, lokasi, komoditas..."
                            className={inputClass}
                            value={filterSearch}
                            onChange={(event) =>
                                setFilterSearch(event.target.value)
                            }
                        />
                        <Button type="submit">Terapkan Filter</Button>
                    </form>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-225 text-left text-sm">
                            <thead className="bg-muted/50 text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">{t('common.date')}</th>
                                    <th className="px-4 py-3">{t('common.activity')}</th>
                                    <th className="px-4 py-3">Kategori</th>
                                    <th className="px-4 py-3">
                                        Komoditas / Lokasi
                                    </th>
                                    <th className="px-4 py-3">Terkait</th>
                                    <th className="px-4 py-3">Dokumen</th>
                                    <th className="px-4 py-3">
                                        Pemantauan Pascatindakan
                                    </th>
                                    <th className="px-4 py-3">{t('common.status')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {records.data.map((record) => (
                                    <tr
                                        key={record.id}
                                        className="border-t border-border"
                                    >
                                        <td className="px-4 py-3 whitespace-nowrap">
                                            {new Date(
                                                `${record.activityDate}T00:00:00`,
                                            ).toLocaleDateString('id-ID')}
                                        </td>
                                        <td className="px-4 py-3">
                                            <p className="font-medium">
                                                {record.activityName}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {record.activityType}
                                                {record.incidentName
                                                    ? ` · ${record.incidentName}`
                                                    : ''}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            {record.category === 'opt-dpi'
                                                ? 'OPT dan DPI'
                                                : record.category.toUpperCase()}
                                        </td>
                                        <td className="px-4 py-3">
                                            <p>{record.commodity ?? '-'}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {record.location}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            <div className="flex flex-col gap-1">
                                                {record.distribution && (
                                                    <Link
                                                        href={`/pengeluaran/${record.distribution.id}`}
                                                        className="font-medium text-emerald-700 underline"
                                                    >
                                                        {
                                                            record.distribution
                                                                .number
                                                        }
                                                    </Link>
                                                )}
                                                {record.optReport && (
                                                    <Link
                                                        href={`/rekapitulasi-opt?year=${record.optReport.year}&month=${record.optReport.month}&period=${record.optReport.period}`}
                                                        className="font-medium text-emerald-700 underline"
                                                    >
                                                        Laporan OPT · Periode{' '}
                                                        {
                                                            record.optReport
                                                                .period
                                                        }
                                                    </Link>
                                                )}
                                                {record.dpiReport && (
                                                    <Link
                                                        href={`/rekapitulasi-dpi/${record.dpiReport.hazardType}?year=${record.dpiReport.year}&month=${record.dpiReport.month}&period=${record.dpiReport.period}`}
                                                        className="font-medium text-sky-700 underline"
                                                    >
                                                        Laporan DPI · Periode{' '}
                                                        {
                                                            record.dpiReport
                                                                .period
                                                        }
                                                    </Link>
                                                )}
                                                {record.stockTransaction && (
                                                    <div className="flex flex-col gap-1">
                                                        <span className="font-medium">
                                                            Stok keluar{' '}
                                                            {
                                                                record
                                                                    .stockTransaction
                                                                    .number
                                                            }
                                                        </span>
                                                        {record.stockTransaction.items.map(
                                                            (item, index) => (
                                                                <Link
                                                                    key={`${item.pesticideId}-${index}`}
                                                                    href={`/stok/${item.pesticideId}/kartu`}
                                                                    className="text-[11px] text-emerald-700 underline"
                                                                >
                                                                    {item.name}:{' '}
                                                                    {
                                                                        item.quantity
                                                                    }{' '}
                                                                    {item.unit}{' '}
                                                                    · batch{' '}
                                                                    {item.batch ??
                                                                        '-'}
                                                                </Link>
                                                            ),
                                                        )}
                                                    </div>
                                                )}
                                                {!record.distribution &&
                                                    !record.optReport &&
                                                    !record.dpiReport &&
                                                    !record.stockTransaction &&
                                                    '-'}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {record.attachments.length > 0 ? (
                                                <div className="flex flex-col gap-1">
                                                    {record.attachments.map(
                                                        (attachment) => (
                                                            <a
                                                                key={
                                                                    attachment.url
                                                                }
                                                                href={
                                                                    attachment.url
                                                                }
                                                                target="_blank"
                                                                rel="noreferrer"
                                                                className="max-w-48 truncate text-xs font-medium text-emerald-700 underline"
                                                            >
                                                                {
                                                                    attachment.name
                                                                }
                                                            </a>
                                                        ),
                                                    )}
                                                </div>
                                            ) : (
                                                '0 berkas'
                                            )}
                                        </td>
                                        <td className="px-4 py-3 align-top">
                                            <div className="min-w-72 space-y-3">
                                                {record.monitorings.map(
                                                    (monitoring) => (
                                                        <div
                                                            key={monitoring.id}
                                                            className="rounded-md border border-border p-2.5 text-xs"
                                                        >
                                                            <p className="font-semibold">
                                                                Pemantauan{' '}
                                                                {new Date(
                                                                    `${monitoring.date}T00:00:00`,
                                                                ).toLocaleDateString(
                                                                    'id-ID',
                                                                )}
                                                                {monitoring.monitorer
                                                                    ? ` · ${monitoring.monitorer}`
                                                                    : ''}
                                                            </p>
                                                            <p className="mt-1 whitespace-pre-wrap text-muted-foreground">
                                                                {
                                                                    monitoring.result
                                                                }
                                                            </p>
                                                            {monitoring.followUpRequired && (
                                                                <p className="mt-1 text-amber-700">
                                                                    Tindak
                                                                    lanjut:{' '}
                                                                    {
                                                                        monitoring.followUp
                                                                    }
                                                                </p>
                                                            )}
                                                            {monitoring.attachments.map(
                                                                (
                                                                    attachment,
                                                                ) => (
                                                                    <a
                                                                        key={
                                                                            attachment.url
                                                                        }
                                                                        href={
                                                                            attachment.url
                                                                        }
                                                                        target="_blank"
                                                                        rel="noreferrer"
                                                                        className="mt-1 block text-emerald-700 underline"
                                                                    >
                                                                        Bukti:{' '}
                                                                        {
                                                                            attachment.name
                                                                        }
                                                                    </a>
                                                                ),
                                                            )}
                                                        </div>
                                                    ),
                                                )}

                                                {record.canAddMonitoring && (
                                                    <details className="rounded-md border border-emerald-200 bg-emerald-50/40 p-2.5">
                                                        <summary className="cursor-pointer text-xs font-semibold text-emerald-800">
                                                            Catat hasil
                                                            pemantauan
                                                        </summary>
                                                        <form
                                                            className="mt-3 space-y-3"
                                                            onSubmit={(event) =>
                                                                submitMonitoring(
                                                                    event,
                                                                    record.id,
                                                                )
                                                            }
                                                        >
                                                            <Field
                                                                label="Tanggal pemantauan"
                                                                error={
                                                                    monitoringErrors.monitoring_date
                                                                }
                                                            >
                                                                <DatePicker
                                                                    
                                                                    name="monitoring_date"
                                                                    defaultValue={localDate()}
                                                                    required
                                                                    className={
                                                                        inputClass
                                                                    }
                                                                />
                                                            </Field>
                                                            <Field
                                                                label="Hasil pemantauan"
                                                                error={
                                                                    monitoringErrors.result
                                                                }
                                                            >
                                                                <NativeTextarea
                                                                    name="result"
                                                                    rows={3}
                                                                    required
                                                                    maxLength={
                                                                        5000
                                                                    }
                                                                    placeholder="Catat kondisi OPT/DPI setelah tindakan dan hasil evaluasinya..."
                                                                />
                                                            </Field>
                                                            <Field
                                                                label="Tindak lanjut diperlukan?"
                                                                error={
                                                                    monitoringErrors.follow_up_required
                                                                }
                                                            >
                                                                <NativeSelect
                                                                    name="follow_up_required"
                                                                    value={
                                                                        followUpRequired[
                                                                            record
                                                                                .id
                                                                        ]
                                                                            ? '1'
                                                                            : '0'
                                                                    }
                                                                    onChange={(
                                                                        event,
                                                                    ) =>
                                                                        setFollowUpRequired(
                                                                            {
                                                                                ...followUpRequired,
                                                                                [record.id]:
                                                                                    event
                                                                                        .target
                                                                                        .value ===
                                                                                    '1',
                                                                            },
                                                                        )
                                                                    }
                                                                >
                                                                    <option value="0">{t('common.no')}</option>
                                                                    <option value="1">{t('common.yes')}</option>
                                                                </NativeSelect>
                                                            </Field>
                                                            {followUpRequired[
                                                                record.id
                                                            ] && (
                                                                <Field
                                                                    label="Rencana tindak lanjut"
                                                                    error={
                                                                        monitoringErrors.follow_up
                                                                    }
                                                                >
                                                                    <NativeTextarea
                                                                        name="follow_up"
                                                                        rows={2}
                                                                        required
                                                                        maxLength={
                                                                            3000
                                                                        }
                                                                        placeholder="Uraikan tindakan lanjutan dan kebutuhan pemantauan berikutnya..."
                                                                    />
                                                                </Field>
                                                            )}
                                                            <Field
                                                                label="Bukti dokumentasi (wajib)"
                                                                error={
                                                                    monitoringErrors.attachments
                                                                }
                                                            >
                                                                <input
                                                                    type="file"
                                                                    name="attachments[]"
                                                                    accept="image/jpeg,image/png,image/webp,application/pdf"
                                                                    multiple
                                                                    required
                                                                    className={
                                                                        inputClass
                                                                    }
                                                                />
                                                            </Field>
                                                            {Object.entries(
                                                                monitoringErrors,
                                                            )
                                                                .filter(
                                                                    ([key]) =>
                                                                        key.startsWith(
                                                                            'attachments.',
                                                                        ),
                                                                )
                                                                .map(
                                                                    ([
                                                                        key,
                                                                        message,
                                                                    ]) => (
                                                                        <p
                                                                            key={
                                                                                key
                                                                            }
                                                                            className="text-xs text-rose-600"
                                                                        >
                                                                            {
                                                                                message
                                                                            }
                                                                        </p>
                                                                    ),
                                                                )}
                                                            <Button
                                                                type="submit"
                                                                size="sm"
                                                                disabled={
                                                                    monitoringSavingId ===
                                                                    record.id
                                                                }
                                                            >
                                                                {monitoringSavingId ===
                                                                record.id
                                                                    ? 'Menyimpan...'
                                                                    : 'Simpan Pemantauan'}
                                                            </Button>
                                                        </form>
                                                    </details>
                                                )}
                                                {!record.canAddMonitoring &&
                                                    record.monitorings
                                                        .length === 0 &&
                                                    'Belum ada hasil pemantauan.'}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            <span className="rounded-full bg-emerald-100 px-2 py-1 text-[10px] font-semibold text-emerald-800">
                                                Tercatat
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                                {records.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={8}
                                            className="px-4 py-10 text-center text-sm text-muted-foreground"
                                        >
                                            Belum ada dokumentasi yang sesuai
                                            filter.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination paginator={records} />
                </SectionCard>
            </div>
        </>
    );
}

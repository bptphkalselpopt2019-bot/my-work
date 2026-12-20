import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    CloudRain,
    Flame,
    ImagePlus,
    MapPin,
    Sun,
    Waves,
    X,
} from 'lucide-react';
import { useState } from 'react';
import type { ChangeEvent, FormEvent } from 'react';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type IncidentType = 'banjir' | 'kekeringan' | 'kebakaran';

type Attachment = {
    id: string;
    file: File;
};

const incidentTypes = [
    {
        id: 'banjir',
        title: 'Kebanjiran',
        description:
            'Genangan atau luapan air yang berdampak pada lahan pertanian.',
        icon: Waves,
        tone: 'border-sky-300 bg-sky-50 text-sky-800',
        iconTone: 'bg-sky-100 text-sky-700',
        tag: 'Hidrometeorologi',
    },
    {
        id: 'kekeringan',
        title: 'Kekeringan',
        description:
            'Kekurangan air yang mengganggu pertumbuhan dan produksi tanaman.',
        icon: Sun,
        tone: 'border-amber-300 bg-amber-50 text-amber-900',
        iconTone: 'bg-amber-100 text-amber-800',
        tag: 'Ketersediaan air',
    },
    {
        id: 'kebakaran',
        title: 'Kebakaran',
        description:
            'Kebakaran lahan atau area pertanian yang membutuhkan penanganan.',
        icon: Flame,
        tone: 'border-orange-300 bg-orange-50 text-orange-900',
        iconTone: 'bg-orange-100 text-orange-800',
        tag: 'Kejadian kebakaran',
    },
] as const;

function localDate(): string {
    const now = new Date();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${now.getFullYear()}-${month}-${day}`;
}

function DpiPrototype() {
    const { t } = useI18n();
    const [incidentType, setIncidentType] = useState<IncidentType>('banjir');
    const [attachments, setAttachments] = useState<Attachment[]>([]);
    const [notice, setNotice] = useState(false);
    const selectedIncident = incidentTypes.find(
        (item) => item.id === incidentType,
    )!;

    const handleFiles = (event: ChangeEvent<HTMLInputElement>) => {
        const files = Array.from(event.target.files ?? []).filter((file) =>
            file.type.startsWith('image/'),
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
        setAttachments((current) => current.filter((item) => item.id !== id));
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setNotice(true);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    return (
        <>
            <Head title="Pelaporan DPI" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Kegiatan Lapangan"
                    title="Pelaporan Dampak Perubahan Iklim"
                    description="Laporkan kejadian kebanjiran, kekeringan, atau kebakaran yang berdampak pada lahan dan kegiatan pertanian."
                />

                <div className="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    <AlertTriangle
                        className="mt-0.5 size-4 shrink-0"
                        aria-hidden="true"
                    />
                    <p>
                        Formulir tampilan awal. Laporan dan lampiran belum
                        dikirim atau disimpan.
                    </p>
                </div>

                {notice && (
                    <div
                        className="flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900"
                        role="status"
                    >
                        <CheckCircle2
                            className="mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <p>
                            <strong>Pratinjau laporan berhasil.</strong> Data
                            belum disimpan.
                        </p>
                    </div>
                )}

                <form
                    onSubmit={handleSubmit}
                    onReset={() => {
                        setIncidentType('banjir');
                        setAttachments([]);
                        setNotice(false);
                    }}
                    className="space-y-4"
                >
                    <SectionCard
                        title="Pilih Jenis Kejadian"
                        subtitle="Jenis kejadian menentukan rincian informasi yang perlu dicatat."
                        icon={<CloudRain className="size-4" />}
                    >
                        <div className="grid gap-3 md:grid-cols-3">
                            {incidentTypes.map((incident) => {
                                const Icon = incident.icon;
                                const isSelected = incidentType === incident.id;

                                return (
                                    <button
                                        key={incident.id}
                                        type="button"
                                        aria-pressed={isSelected}
                                        onClick={() => {
                                            setIncidentType(incident.id);
                                            setNotice(false);
                                        }}
                                        className={`flex min-h-36 flex-col rounded-lg border p-4 text-left transition focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 focus-visible:outline-none ${
                                            isSelected
                                                ? incident.tone
                                                : 'border-border bg-card hover:border-muted-foreground/30 hover:bg-muted/40'
                                        }`}
                                    >
                                        <span
                                            className={`mb-3 flex size-10 items-center justify-center rounded-lg ${
                                                isSelected
                                                    ? incident.iconTone
                                                    : 'bg-muted text-muted-foreground'
                                            }`}
                                        >
                                            <Icon
                                                className="size-5"
                                                aria-hidden="true"
                                            />
                                        </span>
                                        <span className="flex w-full items-center justify-between gap-2">
                                            <span className="font-semibold">
                                                {incident.title}
                                            </span>
                                            <span className="text-[10px] font-medium tracking-wide uppercase opacity-75">
                                                {incident.tag}
                                            </span>
                                        </span>
                                        <span className="mt-1.5 text-sm leading-5 opacity-80">
                                            {incident.description}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    </SectionCard>

                    <div className="grid gap-4 xl:grid-cols-2">
                        <SectionCard
                            title="Informasi Laporan"
                            subtitle="Waktu kejadian, pelapor, dan lokasi terdampak."
                            icon={<MapPin className="size-4" />}
                        >
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field label="Tanggal Laporan" required>
                                    <DatePicker
                                        
                                        name="report_date"
                                        defaultValue={localDate()}
                                        required
                                        className={inputClass}
                                    />
                                </Field>
                                <Field label="Tanggal Kejadian" required>
                                    <DatePicker
                                        
                                        name="incident_date"
                                        defaultValue={localDate()}
                                        required
                                        className={inputClass}
                                    />
                                </Field>
                                <Field label="Nama Pelapor / POPT" required>
                                    <input
                                        type="text"
                                        name="reporter"
                                        required
                                        placeholder="Nama petugas atau pelapor"
                                        className={inputClass}
                                    />
                                </Field>
                                <Field label="Kabupaten / Kota" required>
                                    <input
                                        type="text"
                                        name="district"
                                        required
                                        placeholder="Nama kabupaten / kota"
                                        className={inputClass}
                                    />
                                </Field>
                                <Field label="Kecamatan" required>
                                    <input
                                        type="text"
                                        name="subdistrict"
                                        required
                                        placeholder="Nama kecamatan"
                                        className={inputClass}
                                    />
                                </Field>
                                <Field label="Desa / Kelurahan">
                                    <input
                                        type="text"
                                        name="village"
                                        placeholder="Nama desa / kelurahan"
                                        className={inputClass}
                                    />
                                </Field>
                                <Field label="Kelompok Tani">
                                    <input
                                        type="text"
                                        name="farmer_group"
                                        placeholder="Nama kelompok tani"
                                        className={inputClass}
                                    />
                                </Field>
                                <Field label="Titik Koordinat / Lokasi">
                                    <input
                                        type="text"
                                        name="location_detail"
                                        placeholder="Contoh: nama hamparan atau titik koordinat"
                                        className={inputClass}
                                    />
                                </Field>
                            </div>
                        </SectionCard>

                        <SectionCard
                            title={`Rincian ${selectedIncident.title}`}
                            subtitle="Isi kondisi dan dampak kejadian berdasarkan pengamatan lapangan."
                            icon={<selectedIncident.icon className="size-4" />}
                        >
                            {incidentType === 'banjir' && (
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="Sumber / Jenis Genangan">
                                        <NativeSelect
                                            name="flood_source"
                                            defaultValue=""
                                        >
                                            <option value="">{t('common.selectType')}</option>
                                            <option value="luapan-sungai">
                                                Luapan sungai
                                            </option>
                                            <option value="hujan">
                                                Hujan / drainase
                                            </option>
                                            <option value="rob">Rob</option>
                                            <option value="lainnya">{t('common.other')}</option>
                                        </NativeSelect>
                                    </Field>
                                    <Field label="Ketinggian Genangan (cm)">
                                        <input
                                            type="number"
                                            name="water_depth"
                                            min="0"
                                            step="1"
                                            placeholder="Contoh: 30"
                                            className={inputClass}
                                        />
                                    </Field>
                                    <Field label="Lama Genangan (hari)">
                                        <input
                                            type="number"
                                            name="flood_duration"
                                            min="0"
                                            step="1"
                                            placeholder="Jumlah hari"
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
                                    <Field
                                        label="Komoditas / Fase Tanaman"
                                        className="sm:col-span-2"
                                    >
                                        <input
                                            type="text"
                                            name="flood_commodity"
                                            placeholder="Contoh: padi, fase vegetatif"
                                            className={inputClass}
                                        />
                                    </Field>
                                </div>
                            )}

                            {incidentType === 'kekeringan' && (
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="Perkiraan Lama Tidak Hujan (hari)">
                                        <input
                                            type="number"
                                            name="dry_days"
                                            min="0"
                                            step="1"
                                            placeholder="Jumlah hari"
                                            className={inputClass}
                                        />
                                    </Field>
                                    <Field label="Ketersediaan Sumber Air">
                                        <NativeSelect
                                            name="water_availability"
                                            defaultValue=""
                                        >
                                            <option value="">{t('common.selectCondition')}</option>
                                            <option value="cukup">Cukup</option>
                                            <option value="terbatas">
                                                Terbatas
                                            </option>
                                            <option value="tidak-tersedia">
                                                Tidak tersedia
                                            </option>
                                        </NativeSelect>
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
                                    <Field label="Luas Puso / Rusak Berat (Ha)">
                                        <input
                                            type="number"
                                            name="severe_area"
                                            min="0"
                                            step="0.01"
                                            placeholder="0,00"
                                            className={inputClass}
                                        />
                                    </Field>
                                    <Field
                                        label="Komoditas / Fase Tanaman"
                                        className="sm:col-span-2"
                                    >
                                        <input
                                            type="text"
                                            name="drought_commodity"
                                            placeholder="Contoh: jagung, fase generatif"
                                            className={inputClass}
                                        />
                                    </Field>
                                </div>
                            )}

                            {incidentType === 'kebakaran' && (
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="Sumber Api (jika diketahui)">
                                        <NativeSelect
                                            name="fire_source"
                                            defaultValue=""
                                        >
                                            <option value="">
                                                Pilih sumber
                                            </option>
                                            <option value="aktivitas-lahan">
                                                Aktivitas pembukaan lahan
                                            </option>
                                            <option value="cuaca">
                                                Kondisi cuaca
                                            </option>
                                            <option value="belum-diketahui">
                                                Belum diketahui
                                            </option>
                                            <option value="lainnya">{t('common.other')}</option>
                                        </NativeSelect>
                                    </Field>
                                    <Field label="Status Penanganan">
                                        <NativeSelect
                                            name="fire_status"
                                            defaultValue=""
                                        >
                                            <option value="">{t('common.selectStatus')}</option>
                                            <option value="ditangani">
                                                Sedang ditangani
                                            </option>
                                            <option value="terkendali">
                                                Terkendali
                                            </option>
                                            <option value="selesai">
                                                Selesai
                                            </option>
                                        </NativeSelect>
                                    </Field>
                                    <Field label="Luas Terbakar (Ha)">
                                        <input
                                            type="number"
                                            name="burned_area"
                                            min="0"
                                            step="0.01"
                                            placeholder="0,00"
                                            className={inputClass}
                                        />
                                    </Field>
                                    <Field label="Luas Lahan Pertanian Terdampak (Ha)">
                                        <input
                                            type="number"
                                            name="affected_area"
                                            min="0"
                                            step="0.01"
                                            placeholder="0,00"
                                            className={inputClass}
                                        />
                                    </Field>
                                    <Field
                                        label="Komoditas / Area Terdampak"
                                        className="sm:col-span-2"
                                    >
                                        <input
                                            type="text"
                                            name="fire_commodity"
                                            placeholder="Komoditas, fasilitas, atau area yang terdampak"
                                            className={inputClass}
                                        />
                                    </Field>
                                </div>
                            )}

                            <div className="mt-4">
                                <Field label="Uraian Dampak dan Penanganan">
                                    <NativeTextarea
                                        name="incident_description"
                                        rows={4}
                                        placeholder="Jelaskan dampak kejadian, kondisi tanaman atau lahan, dan penanganan yang sudah dilakukan..."
                                    />
                                </Field>
                            </div>
                        </SectionCard>
                    </div>

                    <SectionCard
                        title="Dokumentasi Foto"
                        subtitle="Tambahkan foto lokasi atau kondisi terdampak sebagai pendukung laporan."
                        icon={<ImagePlus className="size-4" />}
                    >
                        <label className="flex min-h-32 cursor-pointer flex-col items-center justify-center rounded-lg border border-dashed border-emerald-300 bg-emerald-50/40 px-5 py-6 text-center transition-colors hover:bg-emerald-50">
                            <ImagePlus
                                className="mb-2 size-6 text-emerald-700"
                                aria-hidden="true"
                            />
                            <span className="text-sm font-semibold text-foreground">
                                Pilih foto kejadian
                            </span>
                            <span className="mt-1 text-xs text-muted-foreground">
                                JPG, PNG, atau WEBP
                            </span>
                            <input
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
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
                                        <ImagePlus
                                            className="size-4 shrink-0 text-emerald-700"
                                            aria-hidden="true"
                                        />
                                        <span className="min-w-0 flex-1 truncate text-sm text-foreground">
                                            {file.name}
                                        </span>
                                        <button
                                            type="button"
                                            onClick={() => removeAttachment(id)}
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

                    <div className="flex flex-col-reverse justify-end gap-2 border-t border-border pt-4 sm:flex-row">
                        <Button type="reset" variant="outline">
                            Reset Laporan
                        </Button>
                        <Button
                            type="submit"
                            className="bg-emerald-700 text-white hover:bg-emerald-800"
                        >
                            Simpan Laporan DPI
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

const DPI_PROTOTYPE_ENABLED = false;

export default function DpiReportingIndex() {
    const { t } = useI18n();
    if (!DPI_PROTOTYPE_ENABLED) {
        return (
            <>
                <Head title="Pelaporan DPI — Belum Tersedia" />
                <div className="flex flex-col gap-5 p-4 md:p-6">
                    <PageHeader
                        eyebrow="Kegiatan Lapangan"
                        title="Pelaporan DPI"
                        description="Formulir pelaporan dampak perubahan iklim sedang disiapkan."
                    />
                    <div className="flex flex-col gap-3 rounded-lg border border-amber-200 bg-amber-50 p-5 text-sm text-amber-950">
                        <div className="flex items-start gap-3">
                            <AlertTriangle
                                className="mt-0.5 size-4 shrink-0"
                                aria-hidden="true"
                            />
                            <div>
                                <p className="font-semibold">Belum tersedia</p>
                                <p className="mt-1">
                                    Halaman ini masih berupa rancangan
                                    antarmuka. Tidak ada formulir aktif dan
                                    tidak ada data yang dikirim atau disimpan.
                                </p>
                            </div>
                        </div>
                        <div>
                            <Link
                                href="/rekapitulasi-dpi/banjir"
                                className="font-medium text-emerald-800 underline underline-offset-4"
                            >
                                Buka rekap DPI yang tersedia
                            </Link>
                        </div>
                    </div>
                </div>
            </>
        );
    }

    return <DpiPrototype />;
}

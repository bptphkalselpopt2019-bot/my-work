import React, { useEffect, useMemo, useState } from 'react';
import type { ChangeEvent, FormEvent, ReactNode } from 'react';
import { Head, Link } from '@inertiajs/react';
import { AlertTriangle } from 'lucide-react';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
/**
 * Halaman Input Serangan OPT - Prototype frontend.
 * Belum terhubung ke database, controller penyimpanan, atau API.
 */

const inputClass =
    'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100';

const labelClass = 'mb-1.5 block text-sm font-medium text-slate-700';

type FieldProps = {
    label: string;
    children: ReactNode;
    hint?: string;
    className?: string;
};

function Field({ label, children, hint, className = '' }: FieldProps) {
    return (
        <div className={className}>
            <label className={labelClass}>{label}</label>
            {children}
            {hint ? <p className="mt-1 text-xs text-slate-400">{hint}</p> : null}
        </div>
    );
}

type SectionProps = {
    number: string;
    title: string;
    description: string;
    children: ReactNode;
};

function Section({ number, title, description, children }: SectionProps) {
    return (
        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div className="mb-5 flex items-start gap-3">
                <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-sm font-semibold text-blue-700">
                    {number}
                </div>
                <div>
                    <h2 className="font-semibold text-slate-800">{title}</h2>
                    <p className="mt-1 text-sm text-slate-500">{description}</p>
                </div>
            </div>
            {children}
        </section>
    );
}

type Severity = 'ringan' | 'sedang' | 'berat';
type AttackPeriod = 'kondisiLalu' | 'penambahan' | 'kondisiSaatIni';
type ControlMethod =
    | 'pestisidaSintetik'
    | 'agensHayati'
    | 'eradikasi'
    | 'caraLain';

type AttackState = Record<AttackPeriod, Record<Severity, string>>;
type ControlState = Record<ControlMethod, string>;

type PhotoPreview = {
    id: string;
    file: File;
    url: string;
    caption: string;
};

const initialAttackState: AttackState = {
    kondisiLalu: { ringan: '', sedang: '', berat: '' },
    penambahan: { ringan: '', sedang: '', berat: '' },
    kondisiSaatIni: { ringan: '', sedang: '', berat: '' },
};

const initialControlState: ControlState = {
    pestisidaSintetik: '',
    agensHayati: '',
    eradikasi: '',
    caraLain: '',
};

const attackPeriods: { key: AttackPeriod; label: string }[] = [
    { key: 'kondisiLalu', label: 'Kondisi Lalu' },
    { key: 'penambahan', label: 'Penambahan Kejadian' },
    { key: 'kondisiSaatIni', label: 'Kondisi Saat Ini' },
];

const severityColumns: { key: Severity; label: string }[] = [
    { key: 'ringan', label: 'Ringan' },
    { key: 'sedang', label: 'Sedang' },
    { key: 'berat', label: 'Berat' },
];

const controlMethods: {
    key: ControlMethod;
    label: string;
    description: string;
}[] = [
    {
        key: 'pestisidaSintetik',
        label: 'Pestisida Sintetik',
        description: 'Pengendalian menggunakan pestisida kimia sintetik.',
    },
    {
        key: 'agensHayati',
        label: 'Agens Hayati',
        description: 'Pengendalian menggunakan agens pengendali hayati.',
    },
    {
        key: 'eradikasi',
        label: 'Eradikasi',
        description: 'Pemusnahan tanaman atau bagian tanaman yang terserang.',
    },
    {
        key: 'caraLain',
        label: 'Cara Lain',
        description: 'Pengendalian mekanis, kultur teknis, atau metode lainnya.',
    },
];

function getLocalDate(): string {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function formatHa(value: number): string {
    return value.toLocaleString('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function SeranganOptPrototype() {
    const { t } = useI18n();
    const [attack, setAttack] = useState<AttackState>(initialAttackState);
    const [control, setControl] = useState<ControlState>(initialControlState);
    const [photos, setPhotos] = useState<PhotoPreview[]>([]);
    const [notice, setNotice] = useState(false);
    const [formVersion, setFormVersion] = useState(0);

    // Membuat dan membersihkan URL pratinjau foto di browser.
    const photoPreviews = useMemo(
        () =>
            photos.map((photo) => ({
                ...photo,
                url: URL.createObjectURL(photo.file),
            })),
        [photos],
    );

    useEffect(() => {
        return () => {
            photoPreviews.forEach((photo) => URL.revokeObjectURL(photo.url));
        };
    }, [photoPreviews]);

    const updateAttack = (
        period: AttackPeriod,
        severity: Severity,
        value: string,
    ) => {
        setAttack((previous) => ({
            ...previous,
            [period]: {
                ...previous[period],
                [severity]: value,
            },
        }));
        setNotice(false);
    };

    const updateControl = (method: ControlMethod, value: string) => {
        setControl((previous) => ({ ...previous, [method]: value }));
        setNotice(false);
    };

    const totalAttack = (period: AttackPeriod): number =>
        severityColumns.reduce(
            (total, severity) => total + (Number(attack[period][severity.key]) || 0),
            0,
        );

    const totalControl = controlMethods.reduce(
        (total, method) => total + (Number(control[method.key]) || 0),
        0,
    );

    const handlePhotoChange = (event: ChangeEvent<HTMLInputElement>) => {
        const selectedFiles = Array.from(event.target.files ?? []);
        const imageFiles = selectedFiles.filter((file) => file.type.startsWith('image/'));

        setPhotos((previous) => [
            ...previous,
            ...imageFiles.map((file) => ({
                id: `${file.name}-${file.size}-${file.lastModified}-${Math.random()}`,
                file,
                url: '',
                caption: '',
            })),
        ]);
        event.target.value = '';
        setNotice(false);
    };

    const updatePhotoCaption = (id: string, caption: string) => {
        setPhotos((previous) =>
            previous.map((photo) => (photo.id === id ? { ...photo, caption } : photo)),
        );
    };

    const removePhoto = (id: string) => {
        setPhotos((previous) => previous.filter((photo) => photo.id !== id));
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setNotice(true);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const handleReset = () => {
        setAttack(initialAttackState);
        setControl(initialControlState);
        setPhotos([]);
        setNotice(false);
        // Mengulang form agar seluruh input biasa kembali kosong/default.
        setFormVersion((version) => version + 1);
    };

    return (
        <>
            <Head title="Input Serangan OPT" />

            <div className="min-h-screen space-y-6 bg-slate-50 p-4 sm:p-6 lg:p-8">
                {/* Header halaman */}
                <div>
                    <div className="mb-2 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                        <span>Pengamatan</span>
                        <span>/</span>
                        <span className="font-medium text-blue-600">Input Serangan OPT</span>
                    </div>

                    <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div>
                            <h1 className="text-2xl font-bold text-slate-800">
                                Input Serangan OPT
                            </h1>
                            <p className="mt-1 max-w-3xl text-sm text-slate-500">
                                Formulir pencatatan perkembangan serangan Organisme Pengganggu
                                Tumbuhan dan luas pengendaliannya.
                            </p>
                        </div>
                        <span className="inline-flex w-fit items-center rounded-full bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700">
                            Formulir Pengamatan OPT
                        </span>
                    </div>
                </div>

                {/* Peringatan bahwa halaman masih prototype */}
                <div
                    className={`rounded-lg border p-4 text-sm ${
                        notice
                            ? 'border-blue-200 bg-blue-50 text-blue-800'
                            : 'border-amber-200 bg-amber-50 text-amber-800'
                    }`}
                    role="status"
                >
                    {notice ? (
                        <>
                            <strong>Simulasi berhasil.</strong> Formulir telah diuji pada sisi
                            tampilan, tetapi data belum disimpan ke database.
                        </>
                    ) : (
                        <>
                            <strong>Mode prototype:</strong> Halaman ini baru mencakup tampilan
                            dan interaksi dasar. Data belum dikirim atau disimpan ke database.
                        </>
                    )}
                </div>

                <form key={formVersion} onSubmit={handleSubmit} className="space-y-5">
                    {/* 01 - Informasi Pengamatan */}
                    <Section
                        number="01"
                        title="Informasi Pengamatan"
                        description="Informasi dasar pelaksanaan dan periode pengamatan OPT."
                    >
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            <Field label="Tanggal Pengamatan">
                                <DatePicker
                                    
                                    name="tanggal_pengamatan"
                                    defaultValue={getLocalDate()}
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Nama Petugas POPT">
                                <input
                                    type="text"
                                    name="nama_petugas"
                                    placeholder="Masukkan nama petugas"
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Sumber Informasi">
                                <select name="sumber_informasi" defaultValue="" className={inputClass}>
                                    <option value="" disabled>
                                        Pilih sumber informasi
                                    </option>
                                    <option value="Pengamatan rutin POPT">Pengamatan rutin POPT</option>
                                    <option value="Laporan petani">Laporan petani</option>
                                    <option value="Laporan kelompok tani">Laporan kelompok tani</option>
                                    <option value="Laporan instansi">Laporan instansi</option>
                                </select>
                            </Field>
                        </div>
                    </Section>

                    {/* 02 - Lokasi */}
                    <Section
                        number="02"
                        title="Lokasi Pengamatan"
                        description="Lokasi hamparan atau lahan yang menjadi objek pengamatan."
                    >
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            <Field label="Kabupaten / Kota">
                                <input
                                    type="text"
                                    name="kabupaten_kota"
                                    placeholder="Nama kabupaten atau kota"
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Kecamatan">
                                <input
                                    type="text"
                                    name="kecamatan"
                                    placeholder="Nama kecamatan"
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Desa / Kelurahan">
                                <input
                                    type="text"
                                    name="desa_kelurahan"
                                    placeholder="Nama desa atau kelurahan"
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Kelompok Tani">
                                <input
                                    type="text"
                                    name="kelompok_tani"
                                    placeholder="Nama kelompok tani"
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Nama Pemilik / Penggarap">
                                <input
                                    type="text"
                                    name="nama_petani"
                                    placeholder="Nama petani"
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Lokasi / Blok Lahan">
                                <input
                                    type="text"
                                    name="lokasi_lahan"
                                    placeholder="Keterangan lokasi atau blok lahan"
                                    className={inputClass}
                                />
                            </Field>
                        </div>
                    </Section>

                    {/* 03 - Komoditas */}
                    <Section
                        number="03"
                        title="Informasi Komoditas"
                        description="Identifikasi komoditas dan kondisi pertumbuhan tanaman yang diamati."
                    >
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            <Field
                                label="Kategori Tanaman"
                                hint="Pilihan contoh; nantinya dapat dihubungkan dengan master kategori tanaman."
                            >
                                <select name="kategori_tanaman" defaultValue="" className={inputClass}>
                                    <option value="" disabled>
                                        Pilih kategori tanaman
                                    </option>
                                    <option value="Tanaman Pangan">Tanaman Pangan</option>
                                    <option value="Tanaman Hortikultura">Tanaman Hortikultura</option>
                                    <option value="Tanaman Perkebunan">Tanaman Perkebunan</option>
                                </select>
                            </Field>

                            <Field label="Komoditas">
                                <select name="komoditas" defaultValue="" className={inputClass}>
                                    <option value="" disabled>{t('common.selectCommodity')}</option>
                                    <option value="Padi">Padi</option>
                                    <option value="Jagung">Jagung</option>
                                    <option value="Kedelai">Kedelai</option>
                                    <option value="Cabai">Cabai</option>
                                    <option value="Bawang Merah">Bawang Merah</option>
                                    <option value="Tomat">Tomat</option>
                                    <option value="Terung">Terung</option>
                                    <option value="Kacang Panjang">Kacang Panjang</option>
                                    <option value="Lainnya">{t('common.other')}</option>
                                </select>
                            </Field>

                            <Field label="Varietas">
                                <input
                                    type="text"
                                    name="varietas"
                                    placeholder="Nama varietas"
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Umur Tanaman (HST)" hint="Hari Setelah Tanam.">
                                <input
                                    type="number"
                                    name="umur_tanaman"
                                    min="0"
                                    step="1"
                                    placeholder="Contoh: 35"
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Fase Pertumbuhan">
                                <select name="fase_pertumbuhan" defaultValue="" className={inputClass}>
                                    <option value="" disabled>
                                        Pilih fase pertumbuhan
                                    </option>
                                    <option value="Persemaian">Persemaian</option>
                                    <option value="Vegetatif">Vegetatif</option>
                                    <option value="Generatif">Generatif</option>
                                    <option value="Panen">{t('common.harvest')}</option>
                                </select>
                            </Field>

                            <Field label="Luas Tanam (Ha)">
                                <input
                                    type="number"
                                    name="luas_tanam"
                                    min="0"
                                    step="0.01"
                                    placeholder="Contoh: 2.50"
                                    className={inputClass}
                                />
                            </Field>
                        </div>
                    </Section>

                    {/* 04 - Perkembangan serangan */}
                    <Section
                        number="04"
                        title="Perkembangan Serangan OPT"
                        description="Pencatatan kondisi serangan periode lalu, penambahan kejadian, dan kondisi terkini berdasarkan kategori serangan."
                    >
                        <div className="mb-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                            <Field label="Nama OPT">
                                <select name="nama_opt" defaultValue="" className={inputClass}>
                                    <option value="" disabled>
                                        Pilih OPT
                                    </option>
                                    <option value="Wereng Batang Cokelat">Wereng Batang Cokelat</option>
                                    <option value="Penggerek Batang Padi">Penggerek Batang Padi</option>
                                    <option value="Walang Sangit">Walang Sangit</option>
                                    <option value="Ulat Grayak">Ulat Grayak</option>
                                    <option value="Trips">Trips</option>
                                    <option value="Kutu Kebul">Kutu Kebul</option>
                                    <option value="Layu Bakteri">Layu Bakteri</option>
                                    <option value="Fusarium">Fusarium</option>
                                    <option value="Lainnya">{t('common.other')}</option>
                                </select>
                            </Field>

                            <Field label="Luas Pengamatan (Ha)">
                                <input
                                    type="number"
                                    name="luas_pengamatan"
                                    min="0"
                                    step="0.01"
                                    placeholder="Contoh: 5.00"
                                    className={inputClass}
                                />
                            </Field>
                        </div>

                        <div className="mb-3">
                            <h3 className="text-sm font-semibold text-slate-800">
                                Luas Serangan Berdasarkan Kategori
                            </h3>
                            <p className="mt-1 text-xs text-slate-500">
                                Isi luas serangan dalam hektare (Ha) untuk setiap kondisi.
                            </p>
                        </div>

                        <div className="overflow-x-auto rounded-lg border border-slate-200">
                            <table className="w-full min-w-175 text-sm">
                                <thead className="bg-slate-50 text-slate-600">
                                    <tr>
                                        <th className="px-4 py-3 text-left font-semibold">
                                            Perkembangan Serangan
                                        </th>
                                        {severityColumns.map((severity) => (
                                            <th
                                                key={severity.key}
                                                className="px-3 py-3 text-center font-semibold"
                                            >
                                                {severity.label} (Ha)
                                            </th>
                                        ))}
                                        <th className="px-3 py-3 text-center font-semibold">
                                            Jumlah (Ha)
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-200">
                                    {attackPeriods.map((period) => (
                                        <tr key={period.key}>
                                            <td className="px-4 py-3 font-medium text-slate-700">
                                                {period.label}
                                            </td>
                                            {severityColumns.map((severity) => (
                                                <td key={severity.key} className="px-2 py-3">
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        step="0.01"
                                                        value={attack[period.key][severity.key]}
                                                        onChange={(event) =>
                                                            updateAttack(
                                                                period.key,
                                                                severity.key,
                                                                event.target.value,
                                                            )
                                                        }
                                                        placeholder="0.00"
                                                        aria-label={`${period.label} - ${severity.label} (Ha)`}
                                                        className="w-full min-w-22.5 rounded-md border border-slate-300 px-2 py-2 text-center text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-100"
                                                    />
                                                </td>
                                            ))}
                                            <td className="px-3 py-3 text-center font-semibold text-blue-700">
                                                {formatHa(totalAttack(period.key))}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                                <tfoot className="bg-slate-50">
                                    <tr>
                                        <td className="px-4 py-3 font-semibold text-slate-700">
                                            Total kondisi saat ini
                                        </td>
                                        <td colSpan={3} className="px-3 py-3 text-right text-xs text-slate-500">
                                            Ringan + Sedang + Berat
                                        </td>
                                        <td className="px-3 py-3 text-center font-bold text-blue-700">
                                            {formatHa(totalAttack('kondisiSaatIni'))}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div className="mt-4 rounded-lg border border-blue-100 bg-blue-50 p-3 text-xs leading-relaxed text-blue-800">
                            <strong>Petunjuk pengisian:</strong> Kondisi lalu merupakan luas
                            serangan yang tercatat pada periode sebelumnya. Penambahan kejadian
                            merupakan tambahan serangan yang ditemukan selama periode berjalan.
                            Kondisi saat ini diisi berdasarkan hasil pengamatan terbaru, bukan
                            dihitung otomatis dari dua baris sebelumnya.
                        </div>

                        <div className="mt-4">
                            <Field label="Uraian Gejala dan Perkembangan Serangan">
                                <textarea
                                    name="uraian_gejala"
                                    rows={4}
                                    placeholder="Deskripsikan gejala, perkembangan serangan, dan kondisi tanaman di lapangan..."
                                    className={inputClass}
                                />
                            </Field>
                        </div>
                    </Section>

                    {/* 05 - Luas pengendalian */}
                    <Section
                        number="05"
                        title="Luas Pengendalian OPT"
                        description="Catat luas lahan yang telah mendapatkan tindakan pengendalian menurut metode yang digunakan."
                    >
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            {controlMethods.map((method) => (
                                <div
                                    key={method.key}
                                    className="rounded-xl border border-slate-200 p-4"
                                >
                                    <label className={labelClass}>{method.label}</label>
                                    <div className="relative">
                                        <input
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            value={control[method.key]}
                                            onChange={(event) =>
                                                updateControl(method.key, event.target.value)
                                            }
                                            placeholder="Masukkan luas pengendalian"
                                            aria-label={`Luas pengendalian ${method.label} (Ha)`}
                                            className={`${inputClass} pr-12`}
                                        />
                                        <span className="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-slate-400">
                                            Ha
                                        </span>
                                    </div>
                                    <p className="mt-2 text-xs text-slate-500">
                                        {method.description}
                                    </p>
                                </div>
                            ))}
                        </div>

                        <div className="mt-4 flex flex-col gap-2 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p className="text-sm font-semibold text-slate-700">
                                    Jumlah luas berdasarkan seluruh metode
                                </p>
                                <p className="mt-1 text-xs text-slate-500">
                                    Penjumlahan angka dari empat metode pengendalian.
                                </p>
                            </div>
                            <p className="text-xl font-bold tabular-nums text-blue-700">
                                {formatHa(totalControl)} Ha
                            </p>
                        </div>

                        <div className="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-800">
                            <strong>Catatan:</strong> Satu hamparan dapat menerima lebih dari satu
                            metode pengendalian. Karena itu, jumlah luas seluruh metode belum tentu
                            merupakan luas unik lahan yang dikendalikan dan tidak boleh langsung
                            dianggap sebagai luas total tanpa pemeriksaan tumpang tindih.
                        </div>
                    </Section>

                    {/* 06 - Dokumentasi */}
                    <Section
                        number="06"
                        title="Dokumentasi Lapangan"
                        description="Unggah foto organisme pengganggu tumbuhan, gejala serangan, atau kondisi tanaman di lapangan."
                    >
                        <div className="rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-6 text-center">
                            <div className="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-blue-100 text-2xl font-light text-blue-600">
                                +
                            </div>
                            <p className="font-medium text-slate-700">
                                Tambahkan Foto Dokumentasi
                            </p>
                            <p className="mt-1 text-sm text-slate-500">
                                Pilih satu atau beberapa gambar dari perangkat.
                            </p>
                            <label className="mt-4 inline-flex cursor-pointer items-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700">
                                Pilih Foto
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    multiple
                                    onChange={handlePhotoChange}
                                    className="sr-only"
                                />
                            </label>
                            <p className="mt-3 text-xs text-slate-400">
                                Format yang disarankan: JPG, PNG, atau WEBP.
                            </p>
                        </div>

                        {photoPreviews.length > 0 ? (
                            <div className="mt-5">
                                <div className="mb-3 flex items-center justify-between">
                                    <h3 className="text-sm font-semibold text-slate-800">
                                        Galeri dokumentasi
                                    </h3>
                                    <span className="text-xs text-slate-500">
                                        {photoPreviews.length} foto dipilih
                                    </span>
                                </div>
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    {photoPreviews.map((photo) => (
                                        <div
                                            key={photo.id}
                                            className="overflow-hidden rounded-xl border border-slate-200 bg-white"
                                        >
                                            <img
                                                src={photo.url}
                                                alt={photo.file.name}
                                                className="h-44 w-full bg-slate-100 object-cover"
                                                loading="lazy"
                                                decoding="async"
                                            />
                                            <div className="space-y-3 p-3">
                                                <p className="truncate text-xs font-medium text-slate-600">
                                                    {photo.file.name}
                                                </p>
                                                <Field label="Keterangan foto">
                                                    <input
                                                        type="text"
                                                        value={photo.caption}
                                                        onChange={(event) =>
                                                            updatePhotoCaption(photo.id, event.target.value)
                                                        }
                                                        placeholder="Contoh: Gejala serangan pada daun"
                                                        className={inputClass}
                                                    />
                                                </Field>
                                                <button
                                                    type="button"
                                                    onClick={() => removePhoto(photo.id)}
                                                    className="text-sm font-medium text-red-600 hover:text-red-700"
                                                >
                                                    Hapus foto
                                                </button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        ) : null}
                    </Section>

                    {/* 07 - Rekomendasi dan tindak lanjut */}
                    <Section
                        number="07"
                        title="Rekomendasi dan Tindak Lanjut"
                        description="Catat saran teknis serta tindakan yang telah atau akan dilakukan."
                    >
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <Field label="Rekomendasi Pengendalian">
                                <textarea
                                    name="rekomendasi_pengendalian"
                                    rows={4}
                                    placeholder="Masukkan rekomendasi pengendalian OPT..."
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Tindakan yang Telah Dilakukan">
                                <textarea
                                    name="tindakan_pengendalian"
                                    rows={4}
                                    placeholder="Masukkan tindakan pengendalian yang telah dilakukan..."
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Keterangan Tambahan" className="md:col-span-2">
                                <textarea
                                    name="keterangan_tambahan"
                                    rows={3}
                                    placeholder="Masukkan keterangan lain yang diperlukan..."
                                    className={inputClass}
                                />
                            </Field>
                        </div>
                    </Section>

                    {/* Tombol aksi */}
                    <div className="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                        <button
                            type="button"
                            onClick={handleReset}
                            className="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Reset Formulir
                        </button>
                        <button
                            type="submit"
                            className="rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300 focus:ring-offset-2"
                        >
                            Simpan Data
                        </button>
                    </div>
                </form>
            </div>
        </>
    );
}

const SERANGAN_OPT_PROTOTYPE_ENABLED = false;

export default function Index() {
    const { t } = useI18n();
    if (!SERANGAN_OPT_PROTOTYPE_ENABLED) {
        return (
            <>
                <Head title="Serangan OPT — Belum Tersedia" />
                <div className="flex flex-col gap-5 p-4 md:p-6">
                    <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div className="flex items-start gap-3">
                            <AlertTriangle
                                className="mt-0.5 size-4 shrink-0 text-amber-600"
                                aria-hidden="true"
                            />
                            <div>
                                <h1 className="text-lg font-semibold text-slate-800">
                                    Serangan OPT — Belum tersedia
                                </h1>
                                <p className="mt-1 text-sm text-slate-600">
                                    Halaman ini masih berupa rancangan
                                    antarmuka. Tidak ada formulir aktif dan
                                    tidak ada data yang dikirim atau disimpan.
                                </p>
                                <p className="mt-2 text-sm">
                                    <Link
                                        href="/rekapitulasi-opt"
                                        className="font-medium text-blue-700 underline underline-offset-4"
                                    >
                                        Buka rekapitulasi OPT yang tersedia
                                    </Link>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </>
        );
    }

    return <SeranganOptPrototype />;
}

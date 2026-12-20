export type AreaField = { name: string; label: string };

export type AreaFieldGroup = {
    key: string;
    title: string;
    description: string;
    tone: string;
    fields: AreaField[];
};

export const AREA_FIELD_GROUPS: AreaFieldGroup[] = [
    {
        key: 'lss',
        title: 'LSS — Luas Serangan Saat Ini',
        description: 'Luas tanaman yang terserang OPT pada periode berjalan.',
        tone: 'border-rose-200 bg-rose-50/60 dark:border-rose-900 dark:bg-rose-950/20',
        fields: [
            { name: 'lss_light', label: 'Ringan' },
            { name: 'lss_medium', label: 'Sedang' },
            { name: 'lss_heavy', label: 'Berat' },
            { name: 'lss_puso', label: 'Puso' },
        ],
    },
    {
        key: 'control',
        title: 'Terkendali & Panen',
        description: 'Luas yang berhasil dikendalikan dan luas yang dipanen.',
        tone: 'border-emerald-200 bg-emerald-50/60 dark:border-emerald-900 dark:bg-emerald-950/20',
        fields: [
            { name: 'controlled_area', label: 'Terkendali' },
            { name: 'harvested_area', label: 'Panen' },
        ],
    },
    {
        key: 'lts',
        title: 'LTS — Luas Tambah Serangan',
        description: 'Penambahan luas serangan sejak periode sebelumnya.',
        tone: 'border-amber-200 bg-amber-50/60 dark:border-amber-900 dark:bg-amber-950/20',
        fields: [
            { name: 'lts_light', label: 'Ringan' },
            { name: 'lts_medium', label: 'Sedang' },
            { name: 'lts_heavy', label: 'Berat' },
            { name: 'lts_puso', label: 'Puso' },
        ],
    },
    {
        key: 'lp',
        title: 'LP — Luas Pengendalian',
        description: 'Luas perlakuan pengendalian OPT menurut cara pengendalian.',
        tone: 'border-sky-200 bg-sky-50/60 dark:border-sky-900 dark:bg-sky-950/20',
        fields: [
            { name: 'lp_eradication', label: 'Pemusnahan' },
            { name: 'lp_chemical', label: 'Pestisida Kimia' },
            { name: 'lp_other', label: 'Cara Lain' },
            { name: 'lp_biological', label: 'Agens Hayati' },
        ],
    },
    {
        key: 'lks',
        title: 'LKS — Luas Keadaan Akhir Serangan',
        description: 'Kondisi luas serangan setelah kegiatan pengendalian.',
        tone: 'border-indigo-200 bg-indigo-50/60 dark:border-indigo-900 dark:bg-indigo-950/20',
        fields: [
            { name: 'lks_light', label: 'Ringan' },
            { name: 'lks_medium', label: 'Sedang' },
            { name: 'lks_heavy', label: 'Berat' },
            { name: 'lks_puso', label: 'Puso' },
        ],
    },
];

export const AREA_FIELD_NAMES: string[] = AREA_FIELD_GROUPS.flatMap((group) =>
    group.fields.map((field) => field.name),
);

export const EXPORT_HEADERS = [
    'Provinsi',
    'Kab/Kota',
    'Kode Kabupaten',
    'Kecamatan',
    'Desa',
    'Bulan',
    'Tahun',
    'Periode',
    'Kategori',
    'Komoditas',
    'Satuan',
    'Jenis OPT',
    'LSS Ringan',
    'LSS Sedang',
    'LSS Berat',
    'LSS Puso',
    'Terkendali',
    'Panen',
    'LTS Ringan',
    'LTS Sedang',
    'LTS Berat',
    'LTS Puso',
    'LP (Pemusnahan)',
    'LP (Pestisida Kimia)',
    'LP (Cara Lain)',
    'LP (Agens Hayati)',
    'LKS Ringan',
    'LKS Sedang',
    'LKS Berat',
    'LKS Puso',
];

export function formatArea(value: number | null | undefined): string {
    if (value === null || value === undefined) {
        return '—';
    }

    return value.toLocaleString('id-ID', { maximumFractionDigits: 2 });
}

export function groupSum(
    values: Record<string, string>,
    names: string[],
): number {
    return names.reduce((total, name) => total + (Number(values[name]) || 0), 0);
}

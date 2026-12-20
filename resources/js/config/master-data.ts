import type {
    MasterDataFilters,
    MasterDataResource,
} from '@/api/services/masterDataApi.service';

export type MasterDataOption = {
    value: string;
    label: string;
};

export type MasterDataFieldType =
    | 'text'
    | 'textarea'
    | 'select'
    | 'checkbox'
    | 'list';

/** Resource yang dipakai sebagai sumber opsi dynamically. */
export type MasterDataOptionSource =
    | 'regions'
    | 'categories'
    | 'workUnits'
    | 'measurementUnits';

export type MasterDataField = {
    name: string;
    label: string;
    type?: MasterDataFieldType;
    required?: boolean;
    placeholder?: string;
    hint?: string;
    options?: MasterDataOption[];
    optionsFrom?: MasterDataOptionSource;
    /** Field sensitif (mis. kata sandi) tidak ditampilkan pada panel detail. */
    writeOnly?: boolean;
};

export type MasterDataColumn = {
    key: string;
    label: string;
    className?: string;
};

export type MasterDataResourceConfig = {
    key: MasterDataResource;
    label: string;
    singular: string;
    description: string;
    collectionKey:
        | 'categories'
        | 'ingredients'
        | 'regions'
        | 'users'
        | 'commodities'
        | 'targets'
        | 'pesticides'
        | 'workUnits'
        | 'measurementUnits';
    itemKey:
        | 'category'
        | 'ingredient'
        | 'region'
        | 'user'
        | 'commodity'
        | 'target'
        | 'pesticide'
        | 'workUnit'
        | 'measurementUnit';
    modelType: string;
    filters: Array<keyof MasterDataFilters>;
    fields: MasterDataField[];
    columns: MasterDataColumn[];
};

export const regionLevels = [
    { value: 'provinsi', label: 'Provinsi' },
    { value: 'kabupaten', label: 'Kabupaten/Kota' },
    { value: 'kecamatan', label: 'Kecamatan' },
    { value: 'desa', label: 'Desa/Kelurahan' },
] as const;

export const commodityGroups = [
    { value: 'Pangan', label: 'Pangan' },
    { value: 'Hortikultura', label: 'Hortikultura' },
    { value: 'Perkebunan', label: 'Perkebunan' },
] as const;

export const optTypes = [
    { value: 'Hama', label: 'Hama' },
    { value: 'Penyakit', label: 'Penyakit' },
    { value: 'Gulma', label: 'Gulma' },
    { value: 'Lainnya', label: 'Lainnya' },
] as const;

export const userRoles = [
    { value: 'admin', label: 'Admin' },
    { value: 'petugas', label: 'Petugas' },
] as const;

export const accessModuleOptions = [
    {
        value: 'iso',
        label: 'ISO 17025 / Manajemen Laboratorium',
    },
    { value: 'brigade', label: 'Brigade Perlindungan Tanaman' },
    { value: 'reporting', label: 'Pelaporan POPT' },
    { value: 'master_data', label: 'Master Data' },
] as const;

export const inventoryTypes = [
    { value: 'pestisida', label: 'Pestisida' },
    { value: 'aph', label: 'Agens Pengendali Hayati' },
    { value: 'bahan_lain', label: 'Bahan Lain' },
] as const;

export const registrationStatuses = [
    { value: 'belum_diverifikasi', label: 'Belum diverifikasi' },
    { value: 'aktif', label: 'Aktif' },
    { value: 'kedaluwarsa', label: 'Kedaluwarsa' },
    { value: 'dicabut', label: 'Dicabut' },
] as const;

export const measurementDimensions = [
    { value: 'volume', label: 'Volume' },
    { value: 'massa', label: 'Massa' },
    { value: 'panjang', label: 'Panjang' },
    { value: 'luas', label: 'Luas' },
    { value: 'jumlah', label: 'Jumlah' },
    { value: 'waktu', label: 'Waktu' },
    { value: 'lainnya', label: 'Lainnya' },
] as const;

export const masterDataResources: Record<
    MasterDataResource,
    MasterDataResourceConfig
> = {
    'pesticide-categories': {
        key: 'pesticide-categories',
        label: 'Golongan Pestisida',
        singular: 'golongan pestisida',
        description:
            'Klasifikasi produk pestisida yang dipakai di seluruh modul.',
        collectionKey: 'categories',
        itemKey: 'category',
        modelType: 'App\\Models\\PesticideCategory',
        filters: ['search', 'status'],
        fields: [
            {
                name: 'code',
                label: 'Kode',
                required: true,
                placeholder: 'Contoh: INS',
                hint: 'Kode unik akan disimpan dalam huruf kapital.',
            },
            { name: 'name', label: 'Nama golongan', required: true },
            {
                name: 'description',
                label: 'Keterangan',
                type: 'textarea',
            },
            { name: 'is_active', label: 'Aktif', type: 'checkbox' },
        ],
        columns: [
            { key: 'code', label: 'Kode' },
            { key: 'name', label: 'Nama' },
            { key: 'pesticides_count', label: 'Produk' },
            { key: 'is_active', label: 'Status' },
            { key: 'actions', label: 'Aksi' },
        ],
    },
    'active-ingredients': {
        key: 'active-ingredients',
        label: 'Bahan Aktif',
        singular: 'bahan aktif',
        description: 'Bahan aktif yang menjadi komponen produk pestisida.',
        collectionKey: 'ingredients',
        itemKey: 'ingredient',
        modelType: 'App\\Models\\ActiveIngredient',
        filters: ['search', 'status'],
        fields: [
            { name: 'name', label: 'Nama bahan aktif', required: true },
            { name: 'common_name', label: 'Nama umum' },
            { name: 'chemical_group', label: 'Kelompok kimia' },
            { name: 'mechanism', label: 'Mekanisme kerja' },
            {
                name: 'description',
                label: 'Keterangan',
                type: 'textarea',
            },
            { name: 'is_active', label: 'Aktif', type: 'checkbox' },
        ],
        columns: [
            { key: 'name', label: 'Bahan aktif' },
            { key: 'chemical_group', label: 'Kelompok kimia' },
            { key: 'pesticides_count', label: 'Produk' },
            { key: 'is_active', label: 'Status' },
            { key: 'actions', label: 'Aksi' },
        ],
    },
    regions: {
        key: 'regions',
        label: 'Wilayah Administrasi',
        singular: 'wilayah',
        description: 'Hierarki provinsi, kabupaten/kota, kecamatan, dan desa.',
        collectionKey: 'regions',
        itemKey: 'region',
        modelType: 'App\\Models\\Region',
        filters: ['search', 'status', 'level'],
        fields: [
            {
                name: 'level',
                label: 'Tingkat',
                type: 'select',
                required: true,
                options: [...regionLevels],
            },
            {
                name: 'code',
                label: 'Kode wilayah',
                placeholder: 'Contoh: 6303',
                hint: 'Kosongkan bila kode resmi belum ditetapkan.',
            },
            { name: 'name', label: 'Nama wilayah', required: true },
            {
                name: 'parent_id',
                label: 'Induk wilayah',
                type: 'select',
                optionsFrom: 'regions',
                hint: 'Wajib untuk kabupaten/kota, kecamatan, dan desa.',
            },
            { name: 'is_active', label: 'Aktif', type: 'checkbox' },
        ],
        columns: [
            { key: 'code', label: 'Kode' },
            { key: 'name', label: 'Nama wilayah' },
            { key: 'level', label: 'Tingkat' },
            { key: 'children_count', label: 'Turunan' },
            { key: 'is_active', label: 'Status' },
            { key: 'actions', label: 'Aksi' },
        ],
    },
    users: {
        key: 'users',
        label: 'Pegawai dan Petugas',
        singular: 'pengguna',
        description:
            'Akun dan hak akses pengguna; paritas dengan halaman Pengguna legacy.',
        collectionKey: 'users',
        itemKey: 'user',
        modelType: 'App\\Models\\User',
        filters: ['search', 'status', 'role'],
        fields: [
            { name: 'name', label: 'Nama lengkap', required: true },
            { name: 'email', label: 'Email', required: true },
            {
                name: 'password',
                label: 'Kata sandi',
                required: true,
                writeOnly: true,
                hint: 'Minimal 6 karakter. Kosongkan saat mengubah bila tidak ingin diganti.',
            },
            {
                name: 'role',
                label: 'Peran',
                type: 'select',
                required: true,
                options: [...userRoles],
            },
            {
                name: 'access_modules',
                label: 'Akses modul',
                type: 'list',
                hint: 'Daftar kode modul dipisah koma: iso, brigade, reporting, master_data.',
            },
            {
                name: 'can_verify_reports',
                label: 'Dapat memeriksa laporan',
                type: 'checkbox',
            },
            { name: 'nip', label: 'NIP' },
            { name: 'phone', label: 'Telepon' },
            { name: 'kabupaten', label: 'Kabupaten' },
            { name: 'kecamatan', label: 'Kecamatan' },
            { name: 'desa', label: 'Desa/Kelurahan' },
            { name: 'kelompok_tani', label: 'Kelompok tani' },
            { name: 'is_active', label: 'Aktif', type: 'checkbox' },
        ],
        columns: [
            { key: 'name', label: 'Nama' },
            { key: 'email', label: 'Email' },
            { key: 'role', label: 'Peran' },
            { key: 'nip', label: 'NIP' },
            { key: 'is_active', label: 'Status' },
            { key: 'actions', label: 'Aksi' },
        ],
    },
    commodities: {
        key: 'commodities',
        label: 'Komoditas Pertanian',
        singular: 'komoditas',
        description: 'Komoditas yang dipakai pada pelaporan dan rekomendasi OPT.',
        collectionKey: 'commodities',
        itemKey: 'commodity',
        modelType: 'App\\Models\\Commodity',
        filters: ['search', 'status', 'group_name'],
        fields: [
            {
                name: 'code',
                label: 'Kode',
                required: true,
                placeholder: 'Contoh: PADI',
            },
            { name: 'name', label: 'Nama komoditas', required: true },
            { name: 'scientific_name', label: 'Nama ilmiah' },
            {
                name: 'group_name',
                label: 'Kelompok',
                type: 'select',
                required: true,
                options: [...commodityGroups],
            },
            { name: 'population_per_ha', label: 'Populasi per Ha' },
            {
                name: 'description',
                label: 'Keterangan',
                type: 'textarea',
            },
            { name: 'is_active', label: 'Aktif', type: 'checkbox' },
        ],
        columns: [
            { key: 'code', label: 'Kode' },
            { key: 'name', label: 'Komoditas' },
            { key: 'group_name', label: 'Kelompok' },
            { key: 'optTargets_count', label: 'OPT' },
            { key: 'is_active', label: 'Status' },
            { key: 'actions', label: 'Aksi' },
        ],
    },
    'opt-targets': {
        key: 'opt-targets',
        label: 'Jenis OPT',
        singular: 'jenis OPT',
        description: 'Organisme pengganggu tanaman yang menjadi sasaran laporan.',
        collectionKey: 'targets',
        itemKey: 'target',
        modelType: 'App\\Models\\OptTarget',
        filters: ['search', 'status', 'type'],
        fields: [
            {
                name: 'code',
                label: 'Kode',
                placeholder: 'Contoh: WRP',
            },
            { name: 'name', label: 'Nama OPT', required: true },
            { name: 'scientific_name', label: 'Nama ilmiah' },
            {
                name: 'type',
                label: 'Jenis',
                type: 'select',
                required: true,
                options: [...optTypes],
            },
            { name: 'plant_parts', label: 'Bagian tanaman' },
            {
                name: 'commodity_ids',
                label: 'Komoditas terkait',
                type: 'list',
                hint: 'Daftar ID komoditas dipisah koma.',
            },
            {
                name: 'description',
                label: 'Keterangan',
                type: 'textarea',
            },
            {
                name: 'symptoms',
                label: 'Gejala',
                type: 'textarea',
            },
            { name: 'notes', label: 'Catatan', type: 'textarea' },
            { name: 'is_active', label: 'Aktif', type: 'checkbox' },
        ],
        columns: [
            { key: 'code', label: 'Kode' },
            { key: 'name', label: 'OPT' },
            { key: 'type', label: 'Jenis' },
            { key: 'commodityLinks_count', label: 'Komoditas' },
            { key: 'is_active', label: 'Status' },
            { key: 'actions', label: 'Aksi' },
        ],
    },
    pesticides: {
        key: 'pesticides',
        label: 'Produk Pestisida',
        singular: 'produk pestisida',
        description:
            'Master produk/stok pestisida yang dipakai permohonan dan inventaris.',
        collectionKey: 'pesticides',
        itemKey: 'pesticide',
        modelType: 'App\\Models\\Pesticide',
        filters: ['search', 'status'],
        fields: [
            {
                name: 'code',
                label: 'Kode produk',
                required: true,
                placeholder: 'Contoh: PST-001',
            },
            { name: 'trade_name', label: 'Nama dagang', required: true },
            {
                name: 'category_id',
                label: 'Golongan',
                type: 'select',
                required: true,
                optionsFrom: 'categories',
            },
            {
                name: 'inventory_type',
                label: 'Jenis inventaris',
                type: 'select',
                required: true,
                options: [...inventoryTypes],
            },
            {
                name: 'active_ingredient',
                label: 'Bahan aktif',
                hint: 'Wajib untuk jenis pestisida.',
            },
            { name: 'concentration', label: 'Konsentrasi' },
            {
                name: 'unit',
                label: 'Satuan',
                type: 'select',
                required: true,
                optionsFrom: 'measurementUnits',
                hint: 'Pilih dari Master Satuan Pengukuran; data lama tetap memakai nilai historisnya.',
            },
            { name: 'min_stock', label: 'Stok minimum' },
            {
                name: 'registration_status',
                label: 'Status registrasi',
                type: 'select',
                options: [...registrationStatuses],
            },
            { name: 'registration_number', label: 'Nomor registrasi' },
            { name: 'type', label: 'Tipe' },
            { name: 'formulation', label: 'Formulasi' },
            { name: 'manufacturer', label: 'Produsen' },
            {
                name: 'description',
                label: 'Keterangan',
                type: 'textarea',
            },
            { name: 'is_active', label: 'Aktif', type: 'checkbox' },
        ],
        columns: [
            { key: 'code', label: 'Kode' },
            { key: 'trade_name', label: 'Nama dagang' },
            { key: 'active_ingredient', label: 'Bahan aktif' },
            { key: 'unit', label: 'Satuan' },
            { key: 'is_active', label: 'Status' },
            { key: 'actions', label: 'Aksi' },
        ],
    },
    'work-units': {
        key: 'work-units',
        label: 'Unit Kerja',
        singular: 'unit kerja',
        description:
            'Struktur organisasi/unit kerja yang dapat direferensikan modul lain.',
        collectionKey: 'workUnits',
        itemKey: 'workUnit',
        modelType: 'App\\Models\\WorkUnit',
        filters: ['search', 'status'],
        fields: [
            {
                name: 'code',
                label: 'Kode unit',
                required: true,
                placeholder: 'Contoh: DINSAT',
            },
            { name: 'name', label: 'Nama unit kerja', required: true },
            { name: 'short_name', label: 'Nama singkat' },
            {
                name: 'parent_id',
                label: 'Unit induk',
                type: 'select',
                optionsFrom: 'workUnits',
            },
            {
                name: 'description',
                label: 'Keterangan',
                type: 'textarea',
            },
            { name: 'is_active', label: 'Aktif', type: 'checkbox' },
        ],
        columns: [
            { key: 'code', label: 'Kode' },
            { key: 'name', label: 'Unit kerja' },
            { key: 'short_name', label: 'Singkat' },
            { key: 'children_count', label: 'Turunan' },
            { key: 'is_active', label: 'Status' },
            { key: 'actions', label: 'Aksi' },
        ],
    },
    'measurement-units': {
        key: 'measurement-units',
        label: 'Satuan Pengukuran',
        singular: 'satuan pengukuran',
        description:
            'Daftar satuan resmi untuk form transaksi tanpa mengubah data historis.',
        collectionKey: 'measurementUnits',
        itemKey: 'measurementUnit',
        modelType: 'App\\Models\\MeasurementUnit',
        filters: ['search', 'status', 'dimension'],
        fields: [
            {
                name: 'code',
                label: 'Kode satuan',
                required: true,
                placeholder: 'Contoh: L, KG, PCS',
            },
            { name: 'name', label: 'Nama satuan', required: true },
            { name: 'symbol', label: 'Simbol' },
            {
                name: 'dimension',
                label: 'Dimensi',
                type: 'select',
                required: true,
                options: [...measurementDimensions],
            },
            {
                name: 'description',
                label: 'Keterangan',
                type: 'textarea',
            },
            { name: 'is_active', label: 'Aktif', type: 'checkbox' },
        ],
        columns: [
            { key: 'code', label: 'Kode' },
            { key: 'name', label: 'Satuan' },
            { key: 'symbol', label: 'Simbol' },
            { key: 'dimension', label: 'Dimensi' },
            { key: 'is_active', label: 'Status' },
            { key: 'actions', label: 'Aksi' },
        ],
    },
};

export function parentLevel(level: unknown): string | undefined {
    const index = regionLevels.findIndex((item) => item.value === level);

    return index > 0 ? regionLevels[index - 1].value : undefined;
}

/** Konversi aman untuk nilai API yang bertipe `unknown`. */
export function textValue(value: unknown, fallback = ''): string {
    if (value === null || value === undefined) return fallback;
    if (Array.isArray(value)) return value.map((item) => textValue(item)).join(', ');
    if (typeof value === 'string') return value;
    if (typeof value === 'number' || typeof value === 'bigint') {
        return value.toString();
    }
    if (typeof value === 'boolean') return value ? 'Ya' : 'Tidak';

    return fallback;
}

export function levelLabel(level: unknown): string {
    return (
        regionLevels.find((item) => item.value === level)?.label ??
        textValue(level, '-')
    );
}

export function dimensionLabel(dimension: unknown): string {
    return (
        measurementDimensions.find((item) => item.value === dimension)?.label ??
        textValue(dimension, '-')
    );
}

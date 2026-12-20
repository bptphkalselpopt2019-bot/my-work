import type { Paginator } from '@/components/sim/pagination';

export type RegionOption = {
    id: number;
    parent_id: number | null;
    level: 'provinsi' | 'kabupaten' | 'kecamatan' | 'desa';
    name: string;
    code?: string | null;
};

export type CommodityOption = {
    id: number;
    name: string;
    group_name: string | null;
};

export type OptOption = {
    id: number;
    name: string;
    type: string;
    commodity_ids: number[];
};

export type MonthOption = { value: number; label: string };

export type OptAreaMaster = {
    commodities: CommodityOption[];
    optTargets: OptOption[];
    regions: RegionOption[];
    years: number[];
    months: MonthOption[];
    periods: string[];
    categories: string[];
    units: string[];
    groupOptions: Record<string, string>;
};

export type OptAreaTotals = {
    luas_serangan: number;
    luas_terkendali: number;
    luas_panen: number;
    luas_tambah_serangan: number;
    luas_pengendalian: number;
    luas_kerusakan: number;
    luas_keadaan_akhir: number;
};

export type OptAreaRecord = {
    id: number;
    provinsi_id: number;
    kabupaten_id: number;
    kecamatan_id: number;
    desa_id: number;
    provinsi: string;
    kabupaten: string;
    kode_kabupaten: string | null;
    kecamatan: string;
    desa: string;
    year: number;
    month: number;
    month_label: string;
    period: 'I' | 'II';
    category: string;
    commodity_id: number;
    commodity: string;
    area_unit: string;
    opt_target_id: number;
    opt: string;
    lss_light: number | null;
    lss_medium: number | null;
    lss_heavy: number | null;
    lss_puso: number | null;
    controlled_area: number | null;
    harvested_area: number | null;
    lts_light: number | null;
    lts_medium: number | null;
    lts_heavy: number | null;
    lts_puso: number | null;
    lp_eradication: number | null;
    lp_chemical: number | null;
    lp_other: number | null;
    lp_biological: number | null;
    lks_light: number | null;
    lks_medium: number | null;
    lks_heavy: number | null;
    lks_puso: number | null;
    totals: OptAreaTotals;
    created_by_name: string | null;
    updated_by_name: string | null;
    created_at: string | null;
    updated_at: string | null;
};

export type OptAreaFilters = Record<string, string> & {
    per_page: string;
    sort: string;
    direction: string;
    group_by: string;
};

export type ImportRow = {
    row: number;
    status: 'valid' | 'duplicate' | 'error';
    errors: string[];
    values: Record<string, string>;
    existing_id: number | null;
    duplicate_row: number | null;
};

export type ImportPreview = {
    token: string;
    rows: ImportRow[];
    summary: { total: number; valid: number; error: number; duplicate: number };
    file_name: string;
};

export type MasterDataLink = {
    key: string;
    label: string;
    href: string;
    auditHref: string;
};

export type IndexProps = {
    records: Paginator<OptAreaRecord>;
    filters: OptAreaFilters;
    master: OptAreaMaster;
    masterLinks: MasterDataLink[];
    canManage: boolean;
    canManageMaster: boolean;
    stats: { total: number; units: string[] };
    importPreview: ImportPreview | null;
    importToken: string | null;
};

export type FormProps = {
    record: OptAreaRecord | null;
    master: OptAreaMaster;
    masterLinks: MasterDataLink[];
    canManage: boolean;
    canManageMaster: boolean;
    duplicateCheckUrl: string;
};

export type ShowProps = {
    record: OptAreaRecord;
    canManage: boolean;
};

export type RecapRow = OptAreaTotals & {
    key: string;
    label: string;
    satuan: string;
    records: number;
};

export type RecapProps = {
    rows: RecapRow[];
    totalsByUnit: (OptAreaTotals & { satuan: string; records: number })[];
    filters: OptAreaFilters;
    groupBy: string;
    groupOptions: Record<string, string>;
    master: OptAreaMaster;
    stats: { records: number; groups: number };
};

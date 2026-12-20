import { useEffect, useState } from 'react';
import { Button, Field, NativeSelect, SearchFilter } from '@/components/shared';
import type { MasterDataFilters as ApiFilters } from '@/api/services/masterDataApi.service';
import {
    commodityGroups,
    dimensionLabel,
    levelLabel,
    measurementDimensions,
    optTypes,
    regionLevels,
    userRoles,
    type MasterDataOption,
} from '@/config/master-data';

export type MasterDataUiFilters = ApiFilters & {
    /** Filter sisi klien untuk kelompok/kategori yang tidak ada di API. */
    category?: string;
};

export type MasterDataFiltersProps = {
    value: MasterDataUiFilters;
    onChange: (filters: MasterDataUiFilters) => void;
    available: Array<keyof MasterDataUiFilters>;
    categoryOptions?: MasterDataOption[];
    disabled?: boolean;
};

const selectOptions: Partial<
    Record<keyof MasterDataUiFilters, ReadonlyArray<MasterDataOption>>
> = {
    level: regionLevels,
    group_name: commodityGroups,
    type: optTypes,
    role: userRoles,
    dimension: measurementDimensions,
};

const filterLabels: Partial<Record<keyof MasterDataUiFilters, string>> = {
    level: 'Tingkat wilayah',
    group_name: 'Kelompok komoditas',
    type: 'Jenis OPT',
    role: 'Peran pengguna',
    dimension: 'Dimensi satuan',
};

/** Baris filter konsisten untuk pencarian kode/nama, status, dan kategori. */
export function MasterDataFilters({
    value,
    onChange,
    available,
    categoryOptions = [],
    disabled = false,
}: MasterDataFiltersProps) {
    const [search, setSearch] = useState(value.search ?? '');
    const [status, setStatus] = useState(value.status ?? '');
    const [level, setLevel] = useState(value.level ?? '');
    const [category, setCategory] = useState(value.category ?? '');
    const [groupName, setGroupName] = useState(value.group_name ?? '');
    const [type, setType] = useState(value.type ?? '');
    const [role, setRole] = useState(value.role ?? '');
    const [dimension, setDimension] = useState(value.dimension ?? '');

    useEffect(() => {
        setSearch(value.search ?? '');
        setStatus(value.status ?? '');
        setLevel(value.level ?? '');
        setCategory(value.category ?? '');
        setGroupName(value.group_name ?? '');
        setType(value.type ?? '');
        setRole(value.role ?? '');
        setDimension(value.dimension ?? '');
    }, [value]);

    const has = (key: keyof MasterDataUiFilters) => available.includes(key);

    const apply = () => {
        const next: MasterDataUiFilters = {};
        if (search.trim()) next.search = search.trim();
        if (status === 'aktif' || status === 'nonaktif') next.status = status;
        if (level) next.level = level as NonNullable<ApiFilters['level']>;
        if (category) next.category = category;
        if (groupName) next.group_name = groupName;
        if (type) next.type = type;
        if (role) next.role = role;
        if (dimension) next.dimension = dimension;
        onChange(next);
    };

    const reset = () => {
        setSearch('');
        setStatus('');
        setLevel('');
        setCategory('');
        setGroupName('');
        setType('');
        setRole('');
        setDimension('');
        onChange({});
    };

    const selectFilter = (
        key: keyof MasterDataUiFilters,
        current: string,
        setCurrent: (next: string) => void,
        options: ReadonlyArray<MasterDataOption>,
        label: string,
    ) => (
        <Field label={label}>
            <NativeSelect
                value={current}
                onChange={(event) => setCurrent(event.target.value)}
                disabled={disabled}
                aria-label={label}
            >
                <option value="">Semua</option>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </NativeSelect>
        </Field>
    );

    return (
        <div className="grid gap-3 border-b border-border px-5 py-4 md:grid-cols-2 xl:grid-cols-4">
            {has('search') && (
                <Field label="Pencarian" hint="Kode, nama, atau sinonim">
                    <SearchFilter
                        value={search}
                        onChange={setSearch}
                        disabled={disabled}
                        placeholder="Cari kode atau nama..."
                        aria-label="Cari data master"
                    />
                </Field>
            )}
            {has('status') && (
                <Field label="Status">
                    <NativeSelect
                        value={status}
                        onChange={(event) => setStatus(event.target.value)}
                        disabled={disabled}
                        aria-label="Filter status"
                    >
                        <option value="">Semua status</option>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </NativeSelect>
                </Field>
            )}
            {(['level', 'group_name', 'type', 'role', 'dimension'] as const)
                .filter((key) => has(key))
                .map((key) =>
                    selectFilter(
                        key,
                        {
                            level,
                            group_name: groupName,
                            type,
                            role,
                            dimension,
                        }[key],
                        {
                            level: setLevel,
                            group_name: setGroupName,
                            type: setType,
                            role: setRole,
                            dimension: setDimension,
                        }[key],
                        selectOptions[key] ?? [],
                        filterLabels[key] ?? 'Filter',
                    ),
                )}
            {has('category') && categoryOptions.length > 0 &&
                selectFilter(
                    'category',
                    category,
                    setCategory,
                    categoryOptions,
                    'Kategori / kelompok',
                )}
            <div className="flex items-end gap-2 md:col-span-2 xl:col-span-4">
                <Button
                    type="button"
                    onClick={apply}
                    disabled={disabled}
                    data-testid="master-data-filter-apply"
                >
                    Terapkan
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    onClick={reset}
                    disabled={disabled}
                >
                    Reset
                </Button>
                {value.level && (
                    <span className="text-xs text-muted-foreground">
                        {levelLabel(value.level)}
                    </span>
                )}
                {value.dimension && (
                    <span className="text-xs text-muted-foreground">
                        {dimensionLabel(value.dimension)}
                    </span>
                )}
            </div>
        </div>
    );
}

import { useI18n } from '@/hooks/use-i18n';
import { usePage } from '@inertiajs/react';
import { Eye, Pencil, Plus, Power, RefreshCw, Trash2 } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { useApiMutation, useApiQuery } from '@/api/hooks';
import {
    masterDataApiService,
    type MasterDataFilters as ApiFilters,
    type MasterDataHistoryResponse,
    type MasterDataItemResponse,
    type MasterDataListResponse,
    type MasterDataResource,
} from '@/api/services/masterDataApi.service';
import { captureApiState } from '@/api/response';
import type { ApiError } from '@/api/errors';
import {
    MasterDataDataTable,
    MasterDataDetail,
    MasterDataFilters,
    MasterDataForm,
    MasterDataHeader,
    MasterDataLayout,
    type MasterDataFormValues,
    type MasterDataHistoryFilters,
    type MasterDataRow,
    type MasterDataUiFilters,
} from '@/components/master-data';
import {
    Button,
    EmptyState,
    ErrorState,
    Loading,
    NativeSelect,
    SectionCard,
    StatusBadge,
    toast,
    useConfirm,
    type Column,
} from '@/components/shared';
import {
    dimensionLabel,
    levelLabel,
    masterDataResources,
    parentLevel,
    textValue,
    type MasterDataOption,
} from '@/config/master-data';


type Props = {
    resource: MasterDataResource;
    resourceLabel: string;
    auditHref: string;
};

type StatusVariables = { id: number; is_active: boolean };
type UpdateVariables = { id: number; payload: Record<string, unknown> };

function toOptions(
    items: MasterDataRow[] | undefined,
    labelKey: string,
    valueKey = 'id',
): MasterDataOption[] {
    return (items ?? []).map((row) => ({
        value: textValue(row[valueKey]),
        label: `${textValue(row[labelKey], '-')} (${textValue(row[valueKey])})`,
    }));
}

export default function MasterDataResourceIndex({
    resource,
    resourceLabel,
    auditHref,
}: Props) {
    const { t } = useI18n();
    const config = masterDataResources[resource];
    const csrfToken = (usePage().props.csrf_token as string | undefined) ?? '';
    const { confirm, dialog } = useConfirm();

    const [filters, setFilters] = useState<MasterDataUiFilters>({});
    const [actionError, setActionError] = useState<string | null>(null);
    const [formOpen, setFormOpen] = useState(false);
    const [editing, setEditing] = useState<MasterDataRow | null>(null);
    const [formValues, setFormValues] = useState<MasterDataFormValues>({});
    const [detailOpen, setDetailOpen] = useState(false);
    const [detailData, setDetailData] = useState<MasterDataItemResponse | null>(
        null,
    );
    const [detailLoading, setDetailLoading] = useState(false);
    const [historyRecordId, setHistoryRecordId] = useState<number | null>(null);
    const [history, setHistory] = useState<MasterDataHistoryResponse | null>(
        null,
    );
    const [historyLoading, setHistoryLoading] = useState(false);
    const [historyPage, setHistoryPage] = useState(1);
    const [historyFilters, setHistoryFilters] =
        useState<MasterDataHistoryFilters>({});

    const [page, setPage] = useState(1);
    const [perPage, setPerPage] = useState(15);

    const apiFilters = useMemo<ApiFilters>(
        () => ({
            ...(filters.search ? { search: filters.search } : {}),
            ...(filters.status ? { status: filters.status } : {}),
            ...(filters.level ? { level: filters.level } : {}),
            ...(filters.group_name ? { group_name: filters.group_name } : {}),
            ...(filters.type ? { type: filters.type } : {}),
            ...(filters.role ? { role: filters.role } : {}),
            ...(filters.dimension ? { dimension: filters.dimension } : {}),
            page,
            per_page: perPage,
        }),
        [
            filters.search,
            filters.status,
            filters.level,
            filters.group_name,
            filters.type,
            filters.role,
            filters.dimension,
            page,
            perPage,
        ],
    );

    const listKey = `master-data.list.${resource}`;
    const listQuery = useApiQuery<MasterDataListResponse, ApiFilters>({
        key: listKey,
        params: apiFilters,
        fetcher: (params, context) =>
            masterDataApiService.list(resource, params, context),
    });

    const rows = useMemo<MasterDataRow[]>(
        () => (listQuery.data?.[config.collectionKey] ?? []) as MasterDataRow[],
        [listQuery.data, config.collectionKey],
    );

    const pagination = listQuery.data?.pagination;
    const lastPage = pagination?.last_page ?? 1;
    const totalRows = pagination?.total ?? rows.length;
    const firstRow = totalRows === 0 ? 0 : (page - 1) * perPage + 1;
    const lastRow = Math.min(page * perPage, totalRows);

    useEffect(() => {
        if (page > lastPage) {
            setPage(lastPage);
        }
    }, [lastPage, page]);

    const optionSources = useMemo(
        () => new Set(config.fields.map((field) => field.optionsFrom)),
        [config.fields],
    );

    const optionParams: ApiFilters = { status: 'aktif', per_page: 100 };

    const regionOptionsQuery = useApiQuery<MasterDataListResponse, ApiFilters>({
        key: 'master-data.list.regions.options',
        enabled: optionSources.has('regions'),
        params: optionParams,
        fetcher: (params, context) =>
            masterDataApiService.list('regions', params, context),
    });
    const categoryOptionsQuery = useApiQuery<MasterDataListResponse, ApiFilters>({
        key: 'master-data.list.categories.options',
        enabled: optionSources.has('categories'),
        params: optionParams,
        fetcher: (params, context) =>
            masterDataApiService.list('pesticide-categories', params, context),
    });
    const workUnitOptionsQuery = useApiQuery<MasterDataListResponse, ApiFilters>({
        key: 'master-data.list.workUnits.options',
        enabled: optionSources.has('workUnits'),
        params: optionParams,
        fetcher: (params, context) =>
            masterDataApiService.list('work-units', params, context),
    });
    const measurementUnitOptionsQuery = useApiQuery<
        MasterDataListResponse,
        ApiFilters
    >({
        key: 'master-data.list.measurementUnits.options',
        enabled: optionSources.has('measurementUnits'),
        params: optionParams,
        fetcher: (params, context) =>
            masterDataApiService.list('measurement-units', params, context),
    });

    const regionOptions = useMemo<MasterDataOption[]>(
        () =>
            toOptions(
                regionOptionsQuery.data?.regions as MasterDataRow[] | undefined,
                'name',
            ),
        [regionOptionsQuery.data],
    );

    const workUnitOptions = useMemo<MasterDataOption[]>(
        () =>
            toOptions(
                workUnitOptionsQuery.data?.workUnits as
                    | MasterDataRow[]
                    | undefined,
                'name',
            ),
        [workUnitOptionsQuery.data],
    );

    const measurementUnitOptions = useMemo<MasterDataOption[]>(
        () =>
            toOptions(
                measurementUnitOptionsQuery.data?.measurementUnits as
                    | MasterDataRow[]
                    | undefined,
                'name',
                'code',
            ),
        [measurementUnitOptionsQuery.data],
    );

    const parentSource = config.fields.find(
        (field) => field.name === 'parent_id',
    )?.optionsFrom;

    const parentOptions = useMemo(() => {
        if (parentSource === 'workUnits') return workUnitOptions;

        if (config.key !== 'regions') return regionOptions;
        const expected = parentLevel(formValues.level);

        if (!expected) return regionOptions;

        const all = (regionOptionsQuery.data?.regions ?? []) as MasterDataRow[];

        return regionOptions.filter((option) => {
            const row = all.find(
                (candidate) => textValue(candidate.id) === option.value,
            );

            return row?.level === expected;
        });
    }, [
        config.key,
        formValues.level,
        parentSource,
        regionOptions,
        regionOptionsQuery.data,
        workUnitOptions,
    ]);

    const optionsBySource: Record<string, MasterDataOption[]> = {
        regions: regionOptions,
        categories: toOptions(
            categoryOptionsQuery.data?.categories as MasterDataRow[] | undefined,
            'name',
        ),
        workUnits: workUnitOptions,
        measurementUnits: measurementUnitOptions,
    };

    const formOptions: Record<string, MasterDataOption[]> = { parent_id: parentOptions };
    config.fields.forEach((field) => {
        if (!field.optionsFrom || field.name === 'parent_id') return;
        formOptions[field.name] = optionsBySource[field.optionsFrom] ?? [];
    });

    const handleApiError = (error: ApiError) => {
        setActionError(error.message);
        toast.error(error.message);
    };

    const refreshList = () => {
        listQuery.refetch();
        if (optionSources.has('regions')) regionOptionsQuery.refetch();
        if (optionSources.has('categories')) categoryOptionsQuery.refetch();
        if (optionSources.has('workUnits')) workUnitOptionsQuery.refetch();
        if (optionSources.has('measurementUnits')) {
            measurementUnitOptionsQuery.refetch();
        }
    };

    const createMutation = useApiMutation({
        mutation: (payload: Record<string, unknown>) =>
            masterDataApiService.create(resource, payload, { csrfToken }),
        invalidateKeys: [listKey],
        successMessage: `${config.label} berhasil ditambahkan.`,
        onSuccess: () => {
            setFormOpen(false);
            setActionError(null);
            refreshList();
        },
        onError: handleApiError,
    });

    const updateMutation = useApiMutation({
        mutation: ({ id, payload }: UpdateVariables) =>
            masterDataApiService.update(resource, id, payload, { csrfToken }),
        invalidateKeys: [listKey],
        successMessage: `${config.label} berhasil diperbarui.`,
        onSuccess: () => {
            setFormOpen(false);
            setActionError(null);
            refreshList();
        },
        onError: handleApiError,
    });

    const statusMutation = useApiMutation({
        mutation: ({ id, is_active }: StatusVariables) =>
            masterDataApiService.setStatus(resource, id, is_active, {
                csrfToken,
            }),
        invalidateKeys: [listKey],
        successMessage: 'Status data master berhasil diperbarui.',
        onSuccess: refreshList,
        onError: handleApiError,
    });

    const deleteMutation = useApiMutation({
        mutation: (id: number) =>
            masterDataApiService.destroy(resource, id, { csrfToken }),
        invalidateKeys: [listKey],
        successMessage: `${config.label} berhasil dihapus.`,
        onSuccess: () => {
            setDetailOpen(false);
            refreshList();
        },
        onError: handleApiError,
    });

    const blankValues = (): MasterDataFormValues => {
        const values: MasterDataFormValues = {};
        config.fields.forEach((field) => {
            values[field.name] =
                field.type === 'checkbox' ? true : field.type === 'list' ? [] : '';
        });

        return values;
    };

    const valuesFromRow = (row: MasterDataRow): MasterDataFormValues => {
        const values: MasterDataFormValues = {};
        config.fields.forEach((field) => {
            const value = row[field.name];
            if (field.type === 'checkbox') {
                values[field.name] = value === true;
            } else if (field.type === 'list') {
                values[field.name] = Array.isArray(value)
                    ? value.map((item) => textValue(item))
                    : textValue(value)
                          .split(',')
                          .map((item) => item.trim())
                          .filter(Boolean);
            } else {
                values[field.name] = textValue(value);
            }
        });

        return values;
    };

    const buildPayload = (values: MasterDataFormValues) => {
        const payload: Record<string, unknown> = {};

        config.fields.forEach((field) => {
            if (field.name === 'is_active') {
                payload.is_active = values.is_active === true;
                return;
            }

            if (field.name === 'parent_id') {
                const value = String(values.parent_id ?? '').trim();
                payload.parent_id = value === '' ? null : Number(value);
                return;
            }

            if (field.type === 'list') {
                const raw = values[field.name];
                const items = Array.isArray(raw)
                    ? raw
                    : String(raw ?? '')
                          .split(',')
                          .map((item) => item.trim())
                          .filter(Boolean);
                payload[field.name] =
                    field.name === 'commodity_ids'
                        ? items.map(Number).filter(Number.isInteger)
                        : items;
                return;
            }

            const value = String(values[field.name] ?? '').trim();
            payload[field.name] = value === '' ? null : value;
        });

        // Kata sandi kosong saat mengubah tidak boleh dikirim sebagai NULL.
        if (editing && payload.password === null) {
            delete payload.password;
        }

        return payload;
    };

    const openCreate = () => {
        setEditing(null);
        setFormValues(blankValues());
        setActionError(null);
        createMutation.reset();
        setFormOpen(true);
    };

    const openEdit = (row: MasterDataRow) => {
        setEditing(row);
        setFormValues(valuesFromRow(row));
        setActionError(null);
        updateMutation.reset();
        setFormOpen(true);
    };

    const submitForm = async () => {
        const payload = buildPayload(formValues);
        const result = editing
            ? await updateMutation.mutate({
                  id: Number(editing.id),
                  payload,
              })
            : await createMutation.mutate(payload);

        if (result.ok) {
            setFormOpen(false);
        }
    };

    const toggleStatus = async (row: MasterDataRow) => {
        const next = row.is_active !== true;
        const accepted = await confirm({
            title: next ? 'Aktifkan data master' : 'Nonaktifkan data master',
            message: `${textValue(row.name, 'Data')} akan ${next ? 'aktif' : 'nonaktif'} digunakan pada form transaksi.`,
            confirmLabel: next ? 'Aktifkan' : 'Nonaktifkan',
        });
        if (!accepted) return;

        setActionError(null);
        await statusMutation.mutate({
            id: Number(row.id),
            is_active: next,
        });
    };

    const removeRow = async (row: MasterDataRow) => {
        const accepted = await confirm({
            title: `Hapus ${config.singular}`,
            message: `${textValue(row.name, 'Data')} akan dihapus permanen bila tidak digunakan. Jika masih dipakai, nonaktifkan sebagai gantinya.`,
            confirmLabel: 'Hapus',
            variant: 'destructive',
        });
        if (!accepted) return;

        setActionError(null);
        await deleteMutation.mutate(Number(row.id));
    };

    const loadHistory = async (
        record: number,
        nextPage: number,
        filters: MasterDataHistoryFilters,
    ) => {
        setHistoryRecordId(record);
        setHistoryLoading(true);

        const state = await captureApiState(() =>
            masterDataApiService.history(
                resource,
                record,
                { ...filters, page: nextPage },
                { csrfToken },
            ),
        );
        setHistoryLoading(false);

        if (state.data) {
            setHistoryPage(nextPage);
            setHistory(state.data);
        } else {
            setHistory(null);
            handleApiError(state.error);
        }
    };

    const openDetail = async (row: MasterDataRow) => {
        const id = Number(row.id);
        setDetailOpen(true);
        setDetailData(null);
        setDetailLoading(true);
        setHistory(null);
        setHistoryPage(1);
        setHistoryFilters({});
        setActionError(null);

        const state = await captureApiState(() =>
            masterDataApiService.show(resource, id, { csrfToken }),
        );
        setDetailLoading(false);

        if (state.data) {
            setDetailData(state.data);
            void loadHistory(id, 1, {});
        } else {
            handleApiError(state.error);
        }
    };

    const columns = useMemo<Column<MasterDataRow>[]>(
        () =>
            config.columns
                .filter((column) => column.key !== 'actions')
                .map((column) => ({
                    key: column.key,
                    label: column.label,
                    className: column.className,
                    render: (row) => {
                        if (column.key === 'is_active') {
                            return (
                                <StatusBadge
                                    value={row.is_active ? 'aktif' : 'nonaktif'}
                                />
                            );
                        }
                        if (column.key === 'level') {
                            return levelLabel(row.level);
                        }
                        if (column.key === 'dimension') {
                            return dimensionLabel(row.dimension);
                        }
                        if (column.key.endsWith('_count')) {
                            return (
                                <span className="font-medium tabular-nums">
                                    {textValue(row[column.key], '0')}
                                </span>
                            );
                        }

                        return textValue(row[column.key], '-');
                    },
                })),
        [config.columns],
    );

    const availableFilters = config.filters as Array<keyof MasterDataUiFilters>;

    return (
        <MasterDataLayout
            title={config.label}
            description={config.description}
            actions={
                <Button type="button" onClick={openCreate}>
                    <Plus className="size-4" />
                    Tambah {config.singular}
                </Button>
            }
        >
            <MasterDataHeader
                title={resourceLabel}
                description="Kelola master melalui JSON API 9.8B dengan hak akses admin."
            />

            {actionError && (
                <ErrorState
                    message={actionError}
                    retryLabel="Muat ulang"
                    onRetry={refreshList}
                />
            )}

            {listQuery.isLoading ? (
                <Loading fullPage label="Memuat data master..." />
            ) : listQuery.error ? (
                <ErrorState
                    message={listQuery.error.message}
                    onRetry={listQuery.refetch}
                />
            ) : (
                <SectionCard
                    title={`Daftar ${config.label}`}
                    subtitle={`${totalRows} data ditemukan`}
                    bodyClassName="p-0"
                    actions={
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={listQuery.refetch}
                        >
                            <RefreshCw className="size-3.5" />{t('common.reset')}</Button>
                    }
                >
                    <MasterDataFilters
                        value={filters}
                        onChange={(next) => {
                            setFilters(next);
                            setPage(1);
                        }}
                        available={availableFilters}
                        disabled={listQuery.isLoading}
                    />

                    {rows.length === 0 ? (
                        <EmptyState
                            className="m-4"
                            icon={config.key === 'regions' ? Eye : Plus}
                            title="Tidak ada data master"
                            description="Ubah filter atau tambahkan data baru."
                            action={
                                <Button type="button" onClick={openCreate}>
                                    Tambah data
                                </Button>
                            }
                        />
                    ) : (
                        <>
                            <MasterDataDataTable
                                rows={rows}
                                columns={columns}
                                rowKey={(row) => Number(row.id)}
                                actions={(row) => [
                                    {
                                        key: 'detail',
                                        label: 'Detail',
                                        icon: <Eye className="size-3.5" />,
                                        onSelect: () => void openDetail(row),
                                    },
                                    {
                                        key: 'edit',
                                        label: 'Ubah',
                                        icon: <Pencil className="size-3.5" />,
                                        onSelect: () => openEdit(row),
                                    },
                                    {
                                        key: 'status',
                                        label:
                                            row.is_active === true
                                                ? 'Nonaktifkan'
                                                : 'Aktifkan',
                                        icon: <Power className="size-3.5" />,
                                        separatorBefore: true,
                                        onSelect: () => void toggleStatus(row),
                                    },
                                    {
                                        key: 'delete',
                                        label: 'Hapus',
                                        icon: <Trash2 className="size-3.5" />,
                                        destructive: true,
                                        onSelect: () => void removeRow(row),
                                    },
                                ]}
                            />
                            <div className="flex flex-col gap-3 border-t border-border px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <p className="text-xs text-muted-foreground">
                                    Menampilkan {firstRow}–{lastRow} dari{' '}
                                    {totalRows} data
                                </p>
                                <div className="flex flex-wrap items-center gap-2">
                                    <NativeSelect
                                        value={perPage}
                                        onChange={(event) => {
                                            setPerPage(
                                                Number(event.target.value),
                                            );
                                            setPage(1);
                                        }}
                                        aria-label="Baris per halaman"
                                        className="h-8 w-auto text-xs"
                                    >
                                        {[15, 25, 50, 100].map((size) => (
                                            <option key={size} value={size}>
                                                {size} / halaman
                                            </option>
                                        ))}
                                    </NativeSelect>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        disabled={page <= 1}
                                        onClick={() => setPage(page - 1)}
                                    >
                                        Sebelumnya
                                    </Button>
                                    <span className="text-xs tabular-nums">
                                        {page} / {lastPage}
                                    </span>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        disabled={page >= lastPage}
                                        onClick={() => setPage(page + 1)}
                                    >
                                        Berikutnya
                                    </Button>
                                </div>
                            </div>
                        </>
                    )}
                </SectionCard>
            )}

            <MasterDataForm
                open={formOpen}
                onOpenChange={setFormOpen}
                mode={editing ? 'edit' : 'create'}
                title={config.singular}
                fields={config.fields}
                values={formValues}
                errors={editing ? updateMutation.errors : createMutation.errors}
                options={formOptions}
                submitting={
                    editing ? updateMutation.mutating : createMutation.mutating
                }
                onChange={(name, value) =>
                    setFormValues((current) => ({
                        ...current,
                        [name]: value,
                    }))
                }
                onSubmit={() => void submitForm()}
            />

            <MasterDataDetail
                open={detailOpen}
                onOpenChange={setDetailOpen}
                config={config}
                item={
                    (detailData?.[config.itemKey] ??
                        null) as MasterDataRow | null
                }
                dependencies={detailData?.dependencies ?? []}
                auditHref={auditHref}
                loading={detailLoading}
                history={history}
                historyLoading={historyLoading}
                onHistoryFiltersChange={(next) => {
                    setHistoryFilters(next);
                    if (historyRecordId !== null) {
                        void loadHistory(historyRecordId, 1, next);
                    }
                }}
                onHistoryPageChange={(next) => {
                    if (historyRecordId !== null) {
                        void loadHistory(historyRecordId, next, historyFilters);
                    }
                }}
            />

            {dialog}
        </MasterDataLayout>
    );
}

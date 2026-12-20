import { Head, router } from '@inertiajs/react';
import {
    BarChart3,
    CalendarRange,
    Download,
    FileSpreadsheet,
    Filter,
    Printer,
    Search,
} from 'lucide-react';
import { useState } from 'react';
import { DataTable, type Column } from '@/components/sim/data-table';
import {
    Field,
    inputClass,
    NativeSelect,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { EmptyState } from '@/components/sim/empty-state';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type ColumnDef = { key: string; label: string };
type Row = Record<string, string | number | null>;

type Filters = {
    from?: string;
    to?: string;
    search?: string;
    category_id?: string;
    opt_target_id?: string;
    kabupaten?: string;
    kecamatan?: string;
    status?: string;
    user_id?: string;
};

type Props = {
    types: Record<string, string>;
    type: string;
    title: string;
    columns: ColumnDef[];
    rows: Row[];
    summary: Record<string, string | number>;
    filters: Filters;
    categories: { id: number; name: string }[];
    optTargets: { id: number; name: string }[];
    petugas: { id: number; name: string }[];
};

const requestStatuses: Record<string, string> = {
    draft: 'Draft',
    diajukan: 'Diajukan',
    dalam_verifikasi: 'Dalam Verifikasi',
    perlu_perbaikan: 'Perlu Perbaikan',
    disetujui: 'Disetujui',
    ditolak: 'Ditolak',
    diproses: 'Diproses',
    selesai: 'Selesai',
    dibatalkan: 'Dibatalkan',
};

const bastStatuses: Record<string, string> = {
    menunggu_upload: 'Menunggu Upload',
    menunggu_verifikasi: 'Menunggu Verifikasi',
    perlu_perbaikan: 'Perlu Perbaikan',
    terverifikasi: 'Terverifikasi',
    selesai: 'Selesai',
};

const procurementStatuses: Record<string, string> = {
    draft: 'Draft',
    received: 'Diterima',
    cancelled: 'Dibatalkan',
};

export default function ReportsIndex({
    types,
    type,
    title,
    columns,
    rows,
    summary,
    filters,
    categories,
    optTargets,
    petugas,
}: Props) {
    const { t } = useI18n();
    const [state, setState] = useState<Filters>({
        from: filters.from ?? '',
        to: filters.to ?? '',
        search: filters.search ?? '',
        category_id: filters.category_id ?? '',
        opt_target_id: filters.opt_target_id ?? '',
        kabupaten: filters.kabupaten ?? '',
        kecamatan: filters.kecamatan ?? '',
        status: filters.status ?? '',
        user_id: filters.user_id ?? '',
    });

    const clean = (values: Filters) =>
        Object.fromEntries(
            Object.entries(values).filter(([, value]) => value !== '' && value !== undefined),
        ) as Record<string, string>;

    const query = (extra: Filters = {}) =>
        new URLSearchParams({ type, ...clean({ ...state, ...extra }) }).toString();

    const apply = () => router.get('/laporan', { type, ...clean(state) }, { preserveState: true, replace: true });

    const changeType = (next: string) => {
        setState({
            from: '',
            to: '',
            search: '',
            category_id: '',
            opt_target_id: '',
            kabupaten: '',
            kecamatan: '',
            status: '',
            user_id: '',
        });
        router.get('/laporan', { type: next }, { preserveState: false });
    };

    const reset = () => {
        setState({});
        router.get('/laporan', { type }, { preserveState: true, replace: true });
    };

    const showCategory = ['stock', 'incoming', 'outgoing'].includes(type);
    const showOpt = type === 'usage_opt';
    const showPetugas = ['requests', 'assistance'].includes(type);
    const showRegion = ['requests', 'assistance', 'distribution_region'].includes(type);
    const statusOptions =
        type === 'requests'
            ? requestStatuses
            : type === 'bast'
              ? bastStatuses
              : type === 'procurement'
                ? procurementStatuses
                : null;

    const tableColumns: Column<Row>[] = columns.map((column) => ({
        key: column.key,
        label: column.label,
        render: (row) => (
            <span className="text-xs">{row[column.key] ?? '-'}</span>
        ),
    }));

    return (
        <>
            <Head title={title} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Analitik"
                    title="Laporan"
                    description="Pilih jenis laporan, terapkan filter periode dan wilayah, lalu ekspor ke CSV atau cetak sebagai PDF."
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <a href={`/laporan/export?${query()}`}>
                                    <Download className="size-4" /> CSV
                                </a>
                            </Button>
                            <Button asChild variant="outline" size="sm">
                                <a
                                    href={`/laporan/cetak?${query()}`}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer className="size-4" /> Cetak / PDF
                                </a>
                            </Button>
                        </>
                    }
                />

                <SectionCard
                    title="Jenis Laporan"
                    subtitle="Sepuluh jenis laporan siap pakai sesuai kebutuhan pelaporan"
                    icon={<BarChart3 className="size-4" />}
                >
                    <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                        {Object.entries(types).map(([value, label]) => (
                            <button
                                key={value}
                                type="button"
                                onClick={() => changeType(value)}
                                aria-pressed={value === type}
                                className={
                                    value === type
                                        ? 'rounded-lg border border-emerald-600 bg-emerald-50 px-3 py-2.5 text-left text-[11px] font-semibold text-emerald-700 shadow-sm dark:border-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300'
                                        : 'rounded-lg border border-border px-3 py-2.5 text-left text-[11px] font-medium text-muted-foreground transition hover:border-emerald-300 hover:bg-emerald-50/50 dark:hover:bg-emerald-950/20'
                                }
                            >
                                {label}
                            </button>
                        ))}
                    </div>
                </SectionCard>

                <SectionCard
                    title="Filter Laporan"
                    subtitle="Sesuaikan periode, kata kunci, dan dimensi data"
                    icon={<Filter className="size-4" />}
                >
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            apply();
                        }}
                        className="grid gap-3 md:grid-cols-2 xl:grid-cols-4"
                    >
                        <Field label="Dari Tanggal" className="xl:col-span-1">
                            <DatePicker
                                
                                className={inputClass}
                                value={state.from ?? ''}
                                onChange={(event) =>
                                    setState({ ...state, from: event.target.value })
                                }
                            />
                        </Field>
                        <Field label="Sampai Tanggal">
                            <DatePicker
                                
                                className={inputClass}
                                value={state.to ?? ''}
                                onChange={(event) =>
                                    setState({ ...state, to: event.target.value })
                                }
                            />
                        </Field>
                        <Field label="Pencarian">
                            <div className="relative">
                                <Search className="absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                                <input
                                    className={`${inputClass} pl-8`}
                                    placeholder="Nomor, produk, petugas..."
                                    value={state.search ?? ''}
                                    onChange={(event) =>
                                        setState({ ...state, search: event.target.value })
                                    }
                                />
                            </div>
                        </Field>

                        {showCategory && (
                            <Field label="Golongan">
                                <NativeSelect
                                    value={state.category_id ?? ''}
                                    onChange={(event) =>
                                        setState({ ...state, category_id: event.target.value })
                                    }
                                >
                                    <option value="">{t('common.allGroups')}</option>
                                    {categories.map((category) => (
                                        <option key={category.id} value={category.id}>
                                            {category.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                        )}

                        {showOpt && (
                            <Field label="OPT Sasaran">
                                <NativeSelect
                                    value={state.opt_target_id ?? ''}
                                    onChange={(event) =>
                                        setState({ ...state, opt_target_id: event.target.value })
                                    }
                                >
                                    <option value="">{t('common.allOpt')}</option>
                                    {optTargets.map((target) => (
                                        <option key={target.id} value={target.id}>
                                            {target.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                        )}

                        {showPetugas && (
                            <Field label="Petugas">
                                <NativeSelect
                                    value={state.user_id ?? ''}
                                    onChange={(event) =>
                                        setState({ ...state, user_id: event.target.value })
                                    }
                                >
                                    <option value="">{t('common.allOfficers')}</option>
                                    {petugas.map((user) => (
                                        <option key={user.id} value={user.id}>
                                            {user.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                        )}

                        {showRegion && (
                            <>
                                <Field label="Kabupaten">
                                    <input
                                        className={inputClass}
                                        value={state.kabupaten ?? ''}
                                        onChange={(event) =>
                                            setState({ ...state, kabupaten: event.target.value })
                                        }
                                        placeholder="Nama kabupaten"
                                    />
                                </Field>
                                <Field label="Kecamatan">
                                    <input
                                        className={inputClass}
                                        value={state.kecamatan ?? ''}
                                        onChange={(event) =>
                                            setState({ ...state, kecamatan: event.target.value })
                                        }
                                        placeholder="Nama kecamatan"
                                    />
                                </Field>
                            </>
                        )}

                        {statusOptions && (
                            <Field label={t('common.status')}>
                                <NativeSelect
                                    value={state.status ?? ''}
                                    onChange={(event) =>
                                        setState({ ...state, status: event.target.value })
                                    }
                                >
                                    <option value="">{t('common.allStatus')}</option>
                                    {Object.entries(statusOptions).map(([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                        )}

                        <div className="flex items-end gap-2">
                            <Button type="submit" size="sm" className="flex-1">
                                <Filter className="size-3.5" />{t('common.filter')}</Button>
                            <Button type="button" variant="outline" size="sm" onClick={reset}>{t('common.reset')}</Button>
                        </div>
                    </form>
                </SectionCard>

                {Object.keys(summary).length > 0 && (
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        {Object.entries(summary).map(([label, value]) => (
                            <div
                                key={label}
                                className="rounded-xl border border-border bg-card p-4 shadow-sm"
                            >
                                <p className="text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                    {label}
                                </p>
                                <p className="mt-1 text-xl font-bold">{value}</p>
                            </div>
                        ))}
                    </div>
                )}

                <SectionCard
                    title={title}
                    subtitle={`${rows.length} baris data • diperbarui otomatis dari transaksi`}
                    icon={<FileSpreadsheet className="size-4" />}
                    bodyClassName="p-0"
                    actions={
                        <div className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                            <CalendarRange className="size-3" />
                            {state.from || 'Awal'} – {state.to || 'Sekarang'}
                        </div>
                    }
                >
                    {rows.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                icon={BarChart3}
                                title="Tidak ada data"
                                description="Ubah periode atau filter laporan untuk menampilkan data."
                            />
                        </div>
                    ) : (
                        <DataTable
                            columns={tableColumns}
                            rows={rows}
                            rowKey={(_, index) => index}
                        />
                    )}
                </SectionCard>

                <p className="text-[10px] text-muted-foreground">
                    Ekspor CSV menggunakan pemisah koma dan encoding UTF-8. Untuk PDF, gunakan
                    tombol cetak lalu pilih "Simpan sebagai PDF" pada dialog cetak browser.
                </p>
            </div>
        </>
    );
}

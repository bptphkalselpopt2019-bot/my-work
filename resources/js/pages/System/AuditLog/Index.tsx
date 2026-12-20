import { Head, router } from '@inertiajs/react';
import {
    Activity,
    CalendarRange,
    ChevronDown,
    ChevronRight,
    Filter,
    History,
    ShieldCheck,
} from 'lucide-react';
import { useState } from 'react';
import {
    Button,
    DataTable,
    DatePicker,
    EmptyState,
    Field,
    NativeSelect,
    PageHeader,
    Pagination,
    SearchFilter,
    SectionCard,
    StatusBadge,
    inputClass,
    type Column,
    type Paginator,
} from '@/components/shared';
import { dateTime, humanize } from '@/lib/format';
import type { AuditLog } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type AuditFilters = {
    search?: string;
    from?: string;
    to?: string;
    model_type?: string;
    model_id?: number;
    action?: string;
    user_id?: number;
    per_page?: number;
};

type Props = {
    logs: Paginator<AuditLog>;
    filters: AuditFilters;
};

function shortModel(type?: string | null): string {
    if (!type) {
        return '-';
    }

    return type.split('\\').pop() ?? type;
}

const actionMeta: Record<string, { label: string; tone: string }> = {
    'procurement.created': { label: 'Pengadaan Dibuat', tone: 'draft' },
    'procurement.received': { label: 'Pengadaan Diterima', tone: 'diterima' },
    'procurement.cancelled': { label: 'Pengadaan Dibatalkan', tone: 'dibatalkan' },
    'distribution.issued': { label: 'Pengeluaran Diproses', tone: 'diproses' },
    'bast.uploaded': { label: 'BAST Diunggah', tone: 'menunggu_verifikasi' },
    'bast.verified': { label: 'BAST Terverifikasi', tone: 'terverifikasi' },
    'bast.revision': { label: 'BAST Perlu Perbaikan', tone: 'perlu_perbaikan' },
    'request.created': { label: 'Permohonan Dibuat', tone: 'draft' },
    'request.updated': { label: 'Permohonan Diubah', tone: 'draft' },
    'request.submitted': { label: 'Permohonan Diajukan', tone: 'diajukan' },
    'request.approved': { label: 'Permohonan Disetujui', tone: 'disetujui' },
    'request.rejected': { label: 'Permohonan Ditolak', tone: 'ditolak' },
    'request.revision': { label: 'Permohonan Perlu Perbaikan', tone: 'perlu_perbaikan' },
    'request.cancelled': { label: 'Permohonan Dibatalkan', tone: 'dibatalkan' },
    'stock_request.created': { label: 'Usulan Stok Dibuat', tone: 'draft' },
    'stock_request.updated': { label: 'Usulan Stok Diubah', tone: 'draft' },
    'stock_request.status': { label: 'Status Usulan Stok', tone: 'diproses' },
    'user.created': { label: 'Pengguna Ditambahkan', tone: 'aktif' },
    'user.updated': { label: 'Pengguna Diperbarui', tone: 'aktif' },
    'user.deleted': { label: 'Pengguna Dihapus', tone: 'nonaktif' },
    'category.created': { label: 'Golongan Ditambahkan', tone: 'aktif' },
    'category.updated': { label: 'Golongan Diperbarui', tone: 'aktif' },
    'category.deleted': { label: 'Golongan Dihapus', tone: 'nonaktif' },
    'opt.created': { label: 'OPT Ditambahkan', tone: 'aktif' },
    'opt.updated': { label: 'OPT Diperbarui', tone: 'aktif' },
    'opt.deleted': { label: 'OPT Dihapus', tone: 'nonaktif' },
    'pesticide.created': { label: 'Pestisida Ditambahkan', tone: 'aktif' },
    'pesticide.updated': { label: 'Pestisida Diperbarui', tone: 'aktif' },
    'pesticide.deleted': { label: 'Pestisida Dihapus', tone: 'nonaktif' },
};

function actionOf(action: string) {
    return actionMeta[action.toLowerCase()] ?? {
        label: humanize(action.replace(/\./g, ' ')),
        tone: action,
    };
}

export default function AuditIndex({ logs, filters }: Props) {
    const { t } = useI18n();
    const [state, setState] = useState({
        search: filters.search ?? '',
        from: filters.from ?? '',
        to: filters.to ?? '',
        model_type: filters.model_type ?? '',
        model_id: filters.model_id ? String(filters.model_id) : '',
        action: filters.action ?? '',
        user_id: filters.user_id ? String(filters.user_id) : '',
        per_page: String(filters.per_page ?? 20),
    });
    const [expanded, setExpanded] = useState<number | null>(null);

    const apply = () =>
        router.get('/log-aktivitas', state, { preserveState: true, replace: true });

    const reset = () => {
        const cleared = {
            search: '',
            from: '',
            to: '',
            model_type: '',
            model_id: '',
            action: '',
            user_id: '',
            per_page: '20',
        };
        setState(cleared);
        router.get('/log-aktivitas', {}, { preserveState: true, replace: true });
    };

    const columns: Column<AuditLog>[] = [
        {
            key: 'expand',
            label: '',
            className: 'w-8',
            render: (row) => {
                const hasDetail =
                    (row.old_values && Object.keys(row.old_values).length > 0) ||
                    (row.new_values && Object.keys(row.new_values).length > 0);
                const open = expanded === row.id;

                const detailId = `log-detail-${row.id}`;

                return (
                    <button
                        type="button"
                        onClick={() => setExpanded(open ? null : row.id)}
                        disabled={!hasDetail}
                        aria-label={
                            hasDetail
                                ? `${open ? 'Sembunyikan' : 'Lihat'} detail perubahan log ${row.id}`
                                : `Tidak ada detail untuk log ${row.id}`
                        }
                        aria-expanded={hasDetail ? open : false}
                        aria-controls={hasDetail ? detailId : undefined}
                        className="flex size-6 items-center justify-center rounded text-muted-foreground transition hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-25"
                        title={hasDetail ? 'Lihat detail perubahan' : 'Tidak ada detail'}
                    >
                        {open ? (
                            <ChevronDown className="size-3.5" />
                        ) : (
                            <ChevronRight className="size-3.5" />
                        )}
                    </button>
                );
            },
        },
        {
            key: 'created_at',
            label: 'Waktu',
            render: (row) => (
                <span className="text-[11px] whitespace-nowrap">{dateTime(row.created_at)}</span>
            ),
        },
        {
            key: 'user',
            label: 'Pengguna',
            render: (row) => (
                <div>
                    <p className="text-xs font-semibold">{row.user?.name ?? 'Sistem'}</p>
                    <p className="text-[10px] text-muted-foreground">
                        {row.user?.email ?? 'Proses otomatis'}
                    </p>
                </div>
            ),
        },
        {
            key: 'action',
            label: 'Aksi',
            render: (row) => {
                const meta = actionOf(row.action);

                return <StatusBadge value={meta.tone} label={meta.label} />;
            },
        },
        {
            key: 'description',
            label: 'Keterangan',
            render: (row) => (
                <span className="text-[11px] text-muted-foreground">{row.description}</span>
            ),
        },
        {
            key: 'model',
            label: 'Objek',
            render: (row) => (
                <div className="text-[10px]">
                    <p className="font-medium">{shortModel(row.model_type)}</p>
                    <p className="text-muted-foreground">
                        {row.target_exists === false
                            ? `Target tidak tersedia/arsip${row.model_id ? ` (#${row.model_id})` : ''}`
                            : row.target_label
                                ? `${row.target_label}${row.model_id ? ` (#${row.model_id})` : ''}`
                                : row.model_id
                                    ? `#${row.model_id}`
                                    : '-'}
                    </p>
                </div>
            ),
        },
        {
            key: 'ip',
            label: 'IP',
            render: (row) => (
                <span className="font-mono text-[10px] text-muted-foreground">
                    {row.ip_address ?? '-'}
                </span>
            ),
        },
    ];

    return (
        <>
            <Head title="Log Aktivitas" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Analitik"
                    title="Log Aktivitas"
                    description="Jejak audit seluruh transaksi penting: pengadaan, stok, permohonan, verifikasi, pengeluaran, dan BAST."
                    actions={
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300">
                            <ShieldCheck className="size-3.5" /> Tidak dapat diubah
                        </span>
                    }
                />

                <SectionCard bodyClassName="p-0">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            apply();
                        }}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-2 xl:grid-cols-4"
                    >
                        <Field label="Pencarian" className="xl:col-span-2">
                            <SearchFilter
                                value={state.search}
                                onChange={(search) => setState({ ...state, search })}
                                placeholder="Keterangan, aksi, atau nama pengguna..."
                                aria-label="Cari log aktivitas"
                            />
                        </Field>
                        <Field label="Objek (model_type)" hint="Mis. App\\Models\\PesticideCategory">
                            <input
                                type="text"
                                className={inputClass}
                                value={state.model_type}
                                onChange={(event) =>
                                    setState({ ...state, model_type: event.target.value })
                                }
                                placeholder="Semua objek"
                                aria-label="Filter objek log"
                            />
                        </Field>
                        <Field label="ID objek">
                            <input
                                type="number"
                                min={1}
                                className={inputClass}
                                value={state.model_id}
                                onChange={(event) =>
                                    setState({ ...state, model_id: event.target.value })
                                }
                                placeholder="Semua ID"
                                aria-label="Filter ID objek log"
                            />
                        </Field>
                        <Field label={t('common.actions')} hint="Awalan aksi, mis. master_data.">
                            <input
                                type="text"
                                className={inputClass}
                                value={state.action}
                                onChange={(event) =>
                                    setState({ ...state, action: event.target.value })
                                }
                                placeholder="Semua aksi"
                                aria-label="Filter aksi log"
                            />
                        </Field>
                        <Field label="ID pengguna">
                            <input
                                type="number"
                                min={1}
                                className={inputClass}
                                value={state.user_id}
                                onChange={(event) =>
                                    setState({ ...state, user_id: event.target.value })
                                }
                                placeholder="Semua pengguna"
                                aria-label="Filter pengguna log"
                            />
                        </Field>
                        <Field label="Dari Tanggal">
                            <DatePicker
                                value={state.from}
                                onChange={(event) =>
                                    setState({ ...state, from: event.target.value })
                                }
                            />
                        </Field>
                        <Field label="Sampai Tanggal">
                            <DatePicker
                                value={state.to}
                                onChange={(event) =>
                                    setState({ ...state, to: event.target.value })
                                }
                            />
                        </Field>
                        <Field label="Baris per halaman">
                            <NativeSelect
                                value={state.per_page}
                                onChange={(event) =>
                                    setState({ ...state, per_page: event.target.value })
                                }
                                aria-label="Baris per halaman log"
                            >
                                {[20, 50, 100].map((size) => (
                                    <option key={size} value={size}>
                                        {size} / halaman
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <div className="flex items-end gap-2 md:col-span-2 xl:col-span-4">
                            <Button type="submit" size="sm">
                                <Filter className="size-3.5" />{t('common.filter')}</Button>
                            <Button type="button" variant="outline" size="sm" onClick={reset}>{t('common.reset')}</Button>
                            <span className="ml-auto flex items-center gap-1.5 text-[10px] text-muted-foreground">
                                <CalendarRange className="size-3" />
                                {state.from || 'Awal'} – {state.to || 'Sekarang'}
                            </span>
                        </div>
                    </form>

                    {logs.data.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                icon={History}
                                title="Belum ada aktivitas"
                                description="Log akan tercatat otomatis saat pengguna melakukan transaksi pada sistem."
                            />
                        </div>
                    ) : (
                        <>
                            <DataTable
                                columns={columns}
                                rows={logs.data}
                                rowKey={(row) => row.id}
                            />

                            {logs.data.map((row) => {
                                return (
                                    <div
                                        key={`detail-${row.id}`}
                                        id={`log-detail-${row.id}`}
                                        hidden={expanded !== row.id}
                                        className="border-t border-border bg-muted/30 px-4 py-3"
                                    >
                                        <div className="grid gap-3 md:grid-cols-2">
                                            <div>
                                                <p className="mb-1 text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                                    Nilai Sebelum
                                                </p>
                                                <pre className="max-h-48 overflow-auto rounded-lg border border-border bg-background p-2.5 font-mono text-[10px] leading-relaxed">
                                                    {row.old_values &&
                                                    Object.keys(row.old_values).length > 0
                                                        ? JSON.stringify(row.old_values, null, 2)
                                                        : 'Tidak ada'}
                                                </pre>
                                            </div>
                                            <div>
                                                <p className="mb-1 text-[10px] font-semibold tracking-wide text-muted-foreground uppercase">
                                                    Nilai Sesudah
                                                </p>
                                                <pre className="max-h-48 overflow-auto rounded-lg border border-border bg-background p-2.5 font-mono text-[10px] leading-relaxed">
                                                    {row.new_values &&
                                                    Object.keys(row.new_values).length > 0
                                                        ? JSON.stringify(row.new_values, null, 2)
                                                        : 'Tidak ada'}
                                                </pre>
                                            </div>
                                        </div>
                                    </div>
                                );
                            })}

                            <Pagination paginator={logs} />
                        </>
                    )}
                </SectionCard>

                <div className="grid gap-3 sm:grid-cols-3">
                    <div className="flex items-start gap-2.5 rounded-xl border border-border bg-card p-4 text-xs">
                        <Activity className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                        <span className="text-muted-foreground">
                            Setiap perubahan stok dan status tercatat dengan pengguna, waktu, dan
                            alamat IP.
                        </span>
                    </div>
                    <div className="flex items-start gap-2.5 rounded-xl border border-border bg-card p-4 text-xs">
                        <ShieldCheck className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                        <span className="text-muted-foreground">
                            Log tidak dapat diubah atau dihapus melalui antarmuka untuk menjaga
                            integritas audit.
                        </span>
                    </div>
                    <div className="flex items-start gap-2.5 rounded-xl border border-border bg-card p-4 text-xs">
                        <History className="mt-0.5 size-4 shrink-0 text-sky-600" />
                        <span className="text-muted-foreground">
                            Gunakan filter tanggal saat menelusuri insiden atau selisih stok
                            tertentu.
                        </span>
                    </div>
                </div>
            </div>
        </>
    );
}

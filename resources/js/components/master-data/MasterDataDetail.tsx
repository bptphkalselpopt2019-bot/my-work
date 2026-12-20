import { Link } from '@inertiajs/react';
import { ChevronDown, ChevronRight, History, Info } from 'lucide-react';
import { useState } from 'react';
import type {
    MasterDataHistoryResponse,
    MasterDataHistoryEntry,
} from '@/api/services/masterDataApi.service';
import {
    Button,
    DatePicker,
    Field,
    Modal,
    NativeSelect,
    SectionCard,
    StatusBadge,
    SummaryRow,
    inputClass,
} from '@/components/shared';
import { dateTime, humanize } from '@/lib/format';
import type { MasterDataResourceConfig } from '@/config/master-data';
import { levelLabel, textValue } from '@/config/master-data';

export type MasterDataHistoryFilters = {
    action?: string;
    user_id?: number;
    from?: string;
    to?: string;
};

export type MasterDataDetailProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    config: MasterDataResourceConfig;
    item: Record<string, unknown> | null;
    dependencies: string[];
    auditHref: string;
    loading?: boolean;
    history?: MasterDataHistoryResponse | null;
    historyLoading?: boolean;
    onHistoryFiltersChange?: (filters: MasterDataHistoryFilters) => void;
    onHistoryPageChange?: (page: number) => void;
};

function displayValue(name: string, value: unknown): string {
    if (value === null || value === undefined || value === '') return '-';
    if (name === 'level') return levelLabel(value);
    if (name === 'parent_id') return `#${textValue(value)}`;
    return textValue(value, '-');
}

function actionPrefix(modelType: string): string {
    const model = modelType.split('\\').pop() ?? '';
    const snake = model
        .replace(/([a-z0-9])([A-Z])/g, '$1_$2')
        .replace(/([A-Z])([A-Z][a-z])/g, '$1_$2')
        .toLowerCase();

    return `master_data.${snake}`;
}

function valuesOf(entry: MasterDataHistoryEntry): string[] {
    const values: string[] = [];
    if (entry.old_values && Object.keys(entry.old_values).length > 0) {
        values.push(
            `Sebelum: ${JSON.stringify(entry.old_values, null, 2)}`,
        );
    }
    if (entry.new_values && Object.keys(entry.new_values).length > 0) {
        values.push(`Sesudah: ${JSON.stringify(entry.new_values, null, 2)}`);
    }

    return values;
}

/** Detail Master Data + riwayat per record, penggunaan lintas modul, dan audit. */
export function MasterDataDetail({
    open,
    onOpenChange,
    config,
    item,
    dependencies,
    auditHref,
    loading = false,
    history = null,
    historyLoading = false,
    onHistoryFiltersChange,
    onHistoryPageChange,
}: MasterDataDetailProps) {
    const [expandedHistory, setExpandedHistory] = useState<number | null>(null);
    const [action, setAction] = useState('');
    const [userId, setUserId] = useState('');
    const [from, setFrom] = useState('');
    const [to, setTo] = useState('');

    const prefix = actionPrefix(config.modelType);
    const actionOptions = [
        '',
        `${prefix}.created`,
        `${prefix}.updated`,
        `${prefix}.status_updated`,
        `${prefix}.deleted`,
    ];

    const applyHistoryFilters = () => {
        onHistoryFiltersChange?.({
            ...(action ? { action } : {}),
            ...(userId ? { user_id: Number(userId) } : {}),
            ...(from ? { from } : {}),
            ...(to ? { to } : {}),
        });
    };

    const resetHistoryFilters = () => {
        setAction('');
        setUserId('');
        setFrom('');
        setTo('');
        onHistoryFiltersChange?.({});
    };

    const recordAuditHref = item
        ? `${auditHref}${auditHref.includes('?') ? '&' : '?'}model_id=${encodeURIComponent(textValue(item.id))}`
        : auditHref;

    return (
        <Modal
            open={open}
            onOpenChange={onOpenChange}
            title={config.label}
            description={config.description}
            size="lg"
            footer={
                <Button type="button" onClick={() => onOpenChange(false)}>
                    Tutup
                </Button>
            }
        >
            {loading && (
                <p className="py-6 text-center text-sm text-muted-foreground">
                    Memuat detail...
                </p>
            )}

            {!loading && !item && (
                <p className="py-6 text-center text-sm text-muted-foreground">
                    Detail tidak tersedia.
                </p>
            )}

            {!loading && item && (
                <div className="space-y-4">
                    <div className="flex items-center justify-between gap-3 rounded-lg bg-muted/50 px-3 py-2">
                        <span className="text-sm font-semibold">
                            {textValue(item.name, `#${textValue(item.id)}`)}
                        </span>
                        <StatusBadge
                            value={item.is_active ? 'aktif' : 'nonaktif'}
                        />
                    </div>

                    <div className="space-y-1">
                        {config.fields
                            .filter(
                                (field) =>
                                    field.name !== 'is_active' &&
                                    !field.writeOnly,
                            )
                            .map((field) => (
                                <SummaryRow
                                    key={field.name}
                                    label={field.label}
                                    value={displayValue(
                                        field.name,
                                        item[field.name],
                                    )}
                                />
                            ))}
                    </div>

                    <SectionCard
                        title="Riwayat perubahan"
                        icon={<History className="size-4" />}
                    >
                        <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                            <Field label="Aksi">
                                <NativeSelect
                                    value={action}
                                    onChange={(event) =>
                                        setAction(event.target.value)
                                    }
                                    aria-label="Filter aksi riwayat"
                                >
                                    {actionOptions.map((option) => (
                                        <option key={option} value={option}>
                                            {option === ''
                                                ? 'Semua aksi'
                                                : humanize(
                                                      option
                                                          .slice(prefix.length + 1)
                                                          .replace(/\./g, ' '),
                                                  )}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field label="ID pengguna">
                                <input
                                    type="number"
                                    min={1}
                                    className={inputClass}
                                    value={userId}
                                    onChange={(event) =>
                                        setUserId(event.target.value)
                                    }
                                    placeholder="Semua pengguna"
                                    aria-label="Filter pengguna riwayat"
                                />
                            </Field>
                            <Field label="Dari tanggal">
                                <DatePicker
                                    value={from}
                                    onChange={(event) =>
                                        setFrom(event.target.value)
                                    }
                                />
                            </Field>
                            <Field label="Sampai tanggal">
                                <DatePicker
                                    value={to}
                                    onChange={(event) => setTo(event.target.value)}
                                />
                            </Field>
                        </div>
                        <div className="mt-3 flex gap-2">
                            <Button
                                type="button"
                                size="sm"
                                onClick={applyHistoryFilters}
                                disabled={historyLoading}
                            >
                                Terapkan
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={resetHistoryFilters}
                                disabled={historyLoading}
                            >
                                Reset
                            </Button>
                        </div>

                        {historyLoading ? (
                            <p className="py-6 text-center text-xs text-muted-foreground">
                                Memuat riwayat...
                            </p>
                        ) : !history || history.data.length === 0 ? (
                            <p className="py-4 text-center text-xs text-muted-foreground">
                                Belum ada riwayat untuk filter ini.
                            </p>
                        ) : (
                            <div className="mt-3 space-y-2">
                                {history.data.map((entry) => {
                                    const details = valuesOf(entry);
                                    const openRow = expandedHistory === entry.id;

                                    return (
                                        <div
                                            key={entry.id}
                                            className="rounded-lg border border-border px-3 py-2"
                                        >
                                            <button
                                                type="button"
                                                className="flex w-full items-start gap-2 text-left"
                                                onClick={() =>
                                                    setExpandedHistory(
                                                        openRow ? null : entry.id,
                                                    )
                                                }
                                                disabled={details.length === 0}
                                            >
                                                {openRow ? (
                                                    <ChevronDown className="mt-0.5 size-3.5 shrink-0 text-muted-foreground" />
                                                ) : (
                                                    <ChevronRight className="mt-0.5 size-3.5 shrink-0 text-muted-foreground" />
                                                )}
                                                <span className="min-w-0 flex-1 space-y-0.5">
                                                    <span className="flex flex-wrap items-center gap-2">
                                                        <span className="text-xs font-semibold">
                                                            {humanize(
                                                                entry.action.replace(
                                                                    /\./g,
                                                                    ' ',
                                                                ),
                                                            )}
                                                        </span>
                                                        <span className="text-[10px] text-muted-foreground">
                                                            {dateTime(
                                                                entry.created_at,
                                                            )}
                                                        </span>
                                                    </span>
                                                    <span className="block text-[11px] text-muted-foreground">
                                                        {entry.description} ·{' '}
                                                        {entry.actor}
                                                    </span>
                                                </span>
                                            </button>
                                            {openRow && details.length > 0 && (
                                                <div className="mt-2 grid gap-2 md:grid-cols-2">
                                                    {details.map((detail) => (
                                                        <pre
                                                            key={detail}
                                                            className="max-h-40 overflow-auto rounded border border-border bg-muted/30 p-2 font-mono text-[10px] leading-relaxed"
                                                        >
                                                            {detail}
                                                        </pre>
                                                    ))}
                                                </div>
                                            )}
                                        </div>
                                    );
                                })}

                                <div className="flex items-center justify-between gap-2 border-t border-border pt-2">
                                    <span className="text-[10px] text-muted-foreground">
                                        {history.total} entri · halaman{' '}
                                        {history.current_page}/
                                        {history.last_page}
                                    </span>
                                    <div className="flex gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={history.current_page <= 1}
                                            onClick={() =>
                                                onHistoryPageChange?.(
                                                    history.current_page - 1,
                                                )
                                            }
                                        >
                                            Sebelumnya
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={
                                                history.current_page >=
                                                history.last_page
                                            }
                                            onClick={() =>
                                                onHistoryPageChange?.(
                                                    history.current_page + 1,
                                                )
                                            }
                                        >
                                            Berikutnya
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        )}

                        <Link
                            href={recordAuditHref}
                            className="mt-3 inline-flex items-center gap-2 text-xs font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                        >
                            <History className="size-3.5" />
                            Lihat riwayat lengkap di Log Aktivitas
                        </Link>
                    </SectionCard>

                    <SectionCard
                        title="Penggunaan lintas modul"
                        icon={<Info className="size-4" />}
                    >
                        {dependencies.length > 0 ? (
                            <div className="space-y-2">
                                <p className="text-xs text-muted-foreground">
                                    Data ini masih direferensikan sehingga tidak
                                    dapat dihapus permanen. Nonaktifkan sebagai
                                    gantinya.
                                </p>
                                <ul className="flex flex-wrap gap-2">
                                    {dependencies.map((dependency) => (
                                        <li
                                            key={dependency}
                                            className="rounded-full bg-warning/10 px-2.5 py-0.5 text-xs font-medium text-warning"
                                        >
                                            {dependency}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ) : (
                            <p className="text-xs text-muted-foreground">
                                Tidak ada ketergantungan aktif yang tercatat.
                            </p>
                        )}
                    </SectionCard>
                </div>
            )}
        </Modal>
    );
}

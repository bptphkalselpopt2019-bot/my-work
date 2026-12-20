import { Link } from '@inertiajs/react';
import { History } from 'lucide-react';
import { EmptyState, SectionCard } from '@/components/shared';
import type { MasterDataHistoryItem } from './types';

export type MasterDataHistoryProps = {
    items: MasterDataHistoryItem[];
    auditHref: string;
};

function formatTime(value?: string | null): string {
    if (!value) return '-';
    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? '-'
        : date.toLocaleString('id-ID', {
              dateStyle: 'short',
              timeStyle: 'short',
          });
}

/** Ringkasan aktivitas master dari audit log existing (bukan data dummy). */
export function MasterDataHistory({
    items,
    auditHref,
}: MasterDataHistoryProps) {
    return (
        <SectionCard
            title="Aktivitas perubahan terbaru"
            subtitle="Perubahan master yang tercatat di audit log"
            icon={<History className="size-4" />}
            actions={
                <Link
                    href={auditHref}
                    className="text-xs font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                >
                    Lihat semua
                </Link>
            }
            bodyClassName="p-0"
        >
            {items.length === 0 ? (
                <EmptyState
                    className="m-4"
                    icon={History}
                    title="Belum ada aktivitas master"
                    description="Perubahan data master akan muncul setelah ada tambah, ubah, status, atau hapus."
                />
            ) : (
                <ul className="divide-y divide-border">
                    {items.map((item) => (
                        <li
                            key={item.id}
                            className="flex flex-col gap-1 px-5 py-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div className="min-w-0 space-y-0.5">
                                <p className="truncate text-sm font-medium">
                                    {item.description || item.action}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {item.actor} · {item.action}
                                </p>
                            </div>
                            <span className="shrink-0 text-[11px] text-muted-foreground">
                                {formatTime(item.created_at)}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </SectionCard>
    );
}

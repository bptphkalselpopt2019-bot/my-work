import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { useI18n } from '@/hooks/use-i18n';

export type Column<T> = {
    key: string;
    label: string;
    className?: string;
    headerClassName?: string;
    render?: (row: T, index: number) => ReactNode;
};

type Props<T> = {
    columns: Column<T>[];
    rows: T[];
    rowKey: (row: T, index: number) => string | number;
    empty?: string;
    footer?: ReactNode;
    className?: string;
};

export function DataTable<T>({
    columns,
    rows,
    rowKey,
    empty,
    footer,
    className,
}: Props<T>) {
    const { t } = useI18n();
    const resolvedEmpty = empty ?? t('common.noData');
    return (
        <div className={cn('w-full overflow-x-auto', className)}>
            <table className="w-full min-w-[640px] border-collapse text-sm">
                <thead>
                    <tr className="border-b border-border bg-primary/10 text-left text-[11px] font-semibold tracking-wider text-primary uppercase">
                        {columns.map((column) => (
                            <th
                                key={column.key}
                                className={cn(
                                    'px-4 py-3 whitespace-nowrap',
                                    column.headerClassName,
                                )}
                            >
                                {column.label}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.length === 0 ? (
                        <tr>
                            <td
                                colSpan={columns.length}
                                className="px-4 py-12 text-center text-sm text-muted-foreground"
                            >
                                {resolvedEmpty}
                            </td>
                        </tr>
                    ) : (
                        rows.map((row, index) => (
                            <tr
                                key={rowKey(row, index)}
                                className="border-b border-border/70 transition-colors last:border-0 hover:bg-primary/5"
                            >
                                {columns.map((column) => (
                                    <td
                                        key={column.key}
                                        className={cn(
                                            'px-4 py-3 align-middle',
                                            column.className,
                                        )}
                                    >
                                        {column.render
                                            ? column.render(row, index)
                                            : ((row as Record<string, unknown>)[
                                                  column.key
                                              ] as ReactNode) ?? '-'}
                                    </td>
                                ))}
                            </tr>
                        ))
                    )}
                </tbody>
                {footer && <tfoot>{footer}</tfoot>}
            </table>
        </div>
    );
}

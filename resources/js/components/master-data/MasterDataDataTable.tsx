import {
    ActionMenu,
    DataTable,
    type ActionItem,
    type Column,
} from '@/components/shared';
import type { MasterDataAction } from './types';

export type MasterDataDataTableProps<T> = {
    rows: T[];
    columns: Column<T>[];
    rowKey: (row: T, index: number) => string | number;
    actions?: (row: T) => MasterDataAction[];
    empty?: string;
};

/** Tabel daftar Master Data: DataTable kanonik + kolom aksi opsional. */
export function MasterDataDataTable<T>({
    rows,
    columns,
    rowKey,
    actions,
    empty = 'Belum ada data master.',
}: MasterDataDataTableProps<T>) {
    const renderedColumns: Column<T>[] = actions
        ? [
              ...columns,
              {
                  key: '__actions',
                  label: 'Aksi',
                  headerClassName: 'text-right',
                  className: 'text-right',
                  render: (row) => {
                      const items: ActionItem[] = actions(row).map(
                          (action) => ({
                              key: action.key,
                              label: action.label,
                              icon: action.icon,
                              onSelect: action.onSelect,
                              destructive: action.destructive,
                              disabled: action.disabled,
                              separatorBefore: action.separatorBefore,
                          }),
                      );

                      return <ActionMenu items={items} />;
                  },
              },
          ]
        : columns;

    return (
        <DataTable
            columns={renderedColumns}
            rows={rows}
            rowKey={rowKey}
            empty={empty}
        />
    );
}

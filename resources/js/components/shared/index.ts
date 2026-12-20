// Satu permukaan import untuk seluruh komponen reusable lintas modul.
// Path lama (@/components/sim/*, @/components/ui/*, dll.) tetap berfungsi,
// tetapi halaman baru sebaiknya mengimpor dari sini. Lihat DESIGN_SYSTEM.md.

export * from './ui/primitives';
export * from './ui/modal';
export * from './ui/action-menu';
export * from './ui/loading';

export { DataTable } from '@/components/sim/data-table';
export type { Column } from '@/components/sim/data-table';
export { StatCard } from '@/components/sim/stat-card';
export { EmptyState } from '@/components/sim/empty-state';
export { StatusBadge, StatusBadge as StatusIndicator } from '@/components/sim/status-badge';
export { Pagination } from '@/components/sim/pagination';
export type { Paginator } from '@/components/sim/pagination';

export { Field, Field as FormField, SummaryRow } from '@/components/sim/form';
export { inputClass, textareaClass, NativeTextarea } from '@/components/sim/form';
export * from './form/select';
export * from './form/date-picker';
export * from './form/file-upload';
export * from './form/search-filter';

export { Alert, AlertTitle, AlertDescription } from '@/components/ui/alert';
export { default as AlertError } from '@/components/alert-error';
export { ErrorState } from './feedback/error-state';
export type { ErrorStateProps } from './feedback/error-state';
export * from './feedback/toast';
export * from './feedback/confirm-dialog';
export * from './feedback/use-confirm';

export { PageHeader } from '@/components/sim/page-header';
export { SectionCard } from '@/components/sim/section-card';
export * from './layout/breadcrumb';
export * from './layout/skip-link';

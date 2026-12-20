import { AreaInput } from '@/components/domain/opt/area-input';
import { cn } from '@/lib/utils';

export type AreaField = {
    key: string;
    label: string;
};

export type AreaGroupProps = {
    title: string;
    description?: string;
    fields: AreaField[];
    values: Record<string, string>;
    onChange?: (key: string, value: string) => void;
    unit?: string;
    tone?: string;
    readOnly?: boolean;
    /** Jika tidak diisi, total dihitung dari values. */
    total?: string;
    gridClassName?: string;
    className?: string;
};

/** Grup input luas untuk rekapitulasi OPT/DPI (dipakai >1 halaman). */
export function AreaGroup({
    title,
    description,
    fields,
    values,
    onChange,
    unit = 'Ha',
    tone = 'border-border bg-muted/30',
    readOnly = false,
    total,
    gridClassName = 'grid gap-3 sm:grid-cols-2 xl:grid-cols-4',
    className,
}: AreaGroupProps) {
    const computedTotal =
        total ??
        fields
            .reduce((sum, field) => sum + (Number(values[field.key]) || 0), 0)
            .toLocaleString('id-ID', { maximumFractionDigits: 2 });

    return (
        <div className={cn('rounded-xl border p-4', tone, className)}>
            <div className="mb-4 flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h3 className="text-sm font-semibold text-foreground">{title}</h3>
                    {description && (
                        <p className="mt-1 text-xs text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
                <span className="rounded-full bg-background/80 px-2.5 py-1 text-xs font-semibold text-foreground">
                    Jumlah: {computedTotal} {unit}
                </span>
            </div>
            <div className={gridClassName}>
                {fields.map((field) => (
                    <AreaInput
                        key={field.key}
                        label={field.label}
                        value={values[field.key] ?? '0'}
                        readOnly={readOnly}
                        unit={unit}
                        onChange={(value) => onChange?.(field.key, value)}
                    />
                ))}
            </div>
        </div>
    );
}

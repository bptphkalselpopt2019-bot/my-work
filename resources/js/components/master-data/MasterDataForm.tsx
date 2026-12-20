import {
    Button,
    Field,
    Modal,
    NativeSelect,
    NativeTextarea,
    inputClass,
} from '@/components/shared';
import type { MasterDataField, MasterDataOption } from '@/config/master-data';

export type MasterDataFormValues = Record<string, string | boolean | string[]>;

export type MasterDataFormProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    mode: 'create' | 'edit';
    title: string;
    fields: MasterDataField[];
    values: MasterDataFormValues;
    errors: Record<string, string>;
    options?: Record<string, MasterDataOption[]>;
    submitting?: boolean;
    onChange: (name: string, value: string | boolean | string[]) => void;
    onSubmit: () => void;
};

/** Form tambah/ubah Master Data di atas Modal kanonik. */
export function MasterDataForm({
    open,
    onOpenChange,
    mode,
    title,
    fields,
    values,
    errors,
    options = {},
    submitting = false,
    onChange,
    onSubmit,
}: MasterDataFormProps) {
    return (
        <Modal
            open={open}
            onOpenChange={onOpenChange}
            title={mode === 'create' ? `Tambah ${title}` : `Ubah ${title}`}
            description="Perubahan dicatat pada riwayat aktivitas."
            size="lg"
            footer={
                <>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                        disabled={submitting}
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        onClick={onSubmit}
                        disabled={submitting}
                        data-testid="master-data-form-submit"
                    >
                        {submitting
                            ? 'Menyimpan...'
                            : mode === 'create'
                              ? 'Simpan'
                              : 'Perbarui'}
                    </Button>
                </>
            }
        >
            <form
                className="space-y-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    onSubmit();
                }}
            >
                {fields.map((field) => {
                    const value = values[field.name] ?? '';

                    if (field.type === 'checkbox') {
                        return (
                            <label
                                key={field.name}
                                className="flex cursor-pointer items-start gap-3 rounded-lg border border-border px-3 py-2.5"
                            >
                                <input
                                    type="checkbox"
                                    checked={value === true}
                                    onChange={(event) =>
                                        onChange(
                                            field.name,
                                            event.target.checked,
                                        )
                                    }
                                    className="mt-0.5 size-4 accent-emerald-600"
                                />
                                <span className="space-y-0.5">
                                    <span className="block text-sm font-medium">
                                        {field.label}
                                    </span>
                                    {field.hint && (
                                        <span className="block text-xs text-muted-foreground">
                                            {field.hint}
                                        </span>
                                    )}
                                </span>
                            </label>
                        );
                    }

                    if (field.type === 'list') {
                        const listValue = Array.isArray(value)
                            ? value.join(', ')
                            : String(value ?? '');

                        return (
                            <Field
                                key={field.name}
                                label={field.label}
                                required={field.required}
                                error={errors[field.name]}
                                hint={field.hint}
                                htmlFor={`master-data-${field.name}`}
                            >
                                <input
                                    id={`master-data-${field.name}`}
                                    type="text"
                                    className={inputClass}
                                    value={listValue}
                                    onChange={(event) =>
                                        onChange(
                                            field.name,
                                            event.target.value
                                                .split(',')
                                                .map((item) => item.trim())
                                                .filter(Boolean),
                                        )
                                    }
                                />
                            </Field>
                        );
                    }

                    return (
                        <Field
                            key={field.name}
                            label={field.label}
                            required={field.required}
                            error={errors[field.name]}
                            hint={field.hint}
                            htmlFor={`master-data-${field.name}`}
                        >
                            {field.type === 'textarea' ? (
                                <NativeTextarea
                                    id={`master-data-${field.name}`}
                                    value={String(value)}
                                    placeholder={field.placeholder}
                                    onChange={(event) =>
                                        onChange(field.name, event.target.value)
                                    }
                                />
                            ) : field.type === 'select' ? (
                                <NativeSelect
                                    id={`master-data-${field.name}`}
                                    value={String(value)}
                                    onChange={(event) =>
                                        onChange(field.name, event.target.value)
                                    }
                                >
                                    <option value="">
                                        Pilih {field.label.toLowerCase()}
                                    </option>
                                    {(
                                        field.options ??
                                        options[field.name] ??
                                        []
                                    ).map((option) => (
                                        <option
                                            key={option.value}
                                            value={option.value}
                                        >
                                            {option.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            ) : (
                                <input
                                    id={`master-data-${field.name}`}
                                    type="text"
                                    className={inputClass}
                                    value={String(value)}
                                    placeholder={field.placeholder}
                                    onChange={(event) =>
                                        onChange(field.name, event.target.value)
                                    }
                                />
                            )}
                        </Field>
                    );
                })}
            </form>
        </Modal>
    );
}

import {
    Head,
    Link,
    useForm,
    usePage,
    type InertiaFormProps,
} from '@inertiajs/react';
import {
    ArrowLeft,
    Check,
    ClipboardList,
    RotateCcw,
    Save,
    Wrench,
} from 'lucide-react';
import { QRCodeSVG } from 'qrcode.react';
import { useEffect, useMemo, useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import { MasterDataReferenceBar, type MasterDataLink } from '@/components/master-data';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
    SummaryRow,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { date, num, today } from '@/lib/format';
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Attachment = { name: string; url: string };
type AssetUnit = {
    id: number;
    unit_code: string;
    status: string;
    qr_url: string;
};
type Loan = {
    id: number;
    borrower_name: string;
    borrower_contact: string | null;
    purpose: string;
    location: string | null;
    quantity: number;
    returned_quantity: number;
    borrowed_on: string;
    due_on: string | null;
    status: string;
    created_by: number | null;
    unit?: Pick<AssetUnit, 'unit_code'> | null;
};
type AssetEvent = {
    id: number;
    event_type: string;
    quantity: number;
    performed_on: string;
    completed_on: string | null;
    next_due_on: string | null;
    person_name: string | null;
    location: string | null;
    condition: string | null;
    status: string | null;
    repairs_damage: boolean;
    service_provider: string | null;
    cost: string | number | null;
    notes: string | null;
    attachments: Attachment[];
    loan?: Pick<Loan, 'borrower_name'> | null;
    unit?: Pick<AssetUnit, 'unit_code'> | null;
};
type Asset = {
    id: number;
    inventory_code: string;
    name: string;
    asset_type: string;
    specifications: string | null;
    quantity: number;
    damaged_quantity: number;
    available_quantity: number;
    condition: string;
    condition_label: string;
    location: string;
    region: string;
    kabupaten_id: number | null;
    kecamatan_id: number | null;
    desa_id: number | null;
    kabupaten?: { id: number; name: string } | null;
    kecamatan?: { id: number; name: string } | null;
    desa?: { id: number; name: string } | null;
    acquired_year: number | null;
    maintenance_interval_months: number | null;
    tracks_units: boolean;
    usage_status: string;
    usage_status_label: string;
    notes: string | null;
    attachments: Attachment[];
    loans: Loan[];
    events: AssetEvent[];
    units: AssetUnit[];
};
type Region = {
    id: number;
    parent_id: number | null;
    level: 'kabupaten' | 'kecamatan' | 'desa';
    name: string;
};
type Props = {
    asset: Asset;
    focusUnitId: number | null;
    regions: Region[];
    conditions: Record<string, string>;
    canManage: boolean;
    canReturnLoanIds: number[];
    masterLinks?: MasterDataLink[];
    canManageMaster?: boolean;
};

type AssetFormValue =
    | string
    | number
    | boolean
    | File
    | File[]
    | null
    | undefined;
type AssetFormData = Record<string, AssetFormValue>;
type AssetFormRequest = InertiaFormProps<AssetFormData>;

function firstFormError(form: AssetFormRequest): string {
    return Object.values(form.errors)
        .flatMap((value) => (Array.isArray(value) ? value : [value]))
        .find((message): message is string => typeof message === 'string' && !!message) ?? '';
}

const initialBorrow = {
    borrower_name: '',
    borrower_contact: '',
    purpose: '',
    location: '',
    quantity: '1',
    unit_id: '',
    borrowed_on: today(),
    due_on: '',
    notes: '',
};
const initialDamage = {
    quantity: '1',
    unit_id: '',
    performed_on: today(),
    repairs_damage: false,
    person_name: '',
    condition: 'perlu_perbaikan',
    notes: '',
};
const initialMaintenance = {
    quantity: '1',
    unit_id: '',
    performed_on: today(),
    next_due_on: '',
    service_provider: '',
    cost: '',
    repairs_damage: false,
    notes: '',
};

export default function BrigadeAssetShow({
    asset,
    focusUnitId,
    regions,
    conditions,
    canManage,
    canReturnLoanIds,
    masterLinks = [],
    canManageMaster = false,
}: Props) {
    const { t } = useI18n();
    const errors = usePage().props.errors as Record<string, string | undefined>;
    const editRequest = useForm<AssetFormData>({});
    const borrowRequest = useForm<AssetFormData>({});
    const damageRequest = useForm<AssetFormData>({});
    const maintenanceRequest = useForm<AssetFormData>({});
    const returnRequest = useForm<AssetFormData>({});
    const completionRequest = useForm<AssetFormData>({});
    const [activeKey, setActiveKey] = useState<string | null>(null);
    const [edit, setEdit] = useState({
        name: asset.name,
        asset_type: asset.asset_type,
        specifications: asset.specifications ?? '',
        quantity: String(asset.quantity),
        condition: asset.condition,
        kabupaten_id: String(asset.kabupaten_id ?? ''),
        kecamatan_id: String(asset.kecamatan_id ?? ''),
        desa_id: String(asset.desa_id ?? ''),
        location: asset.location,
        acquired_year: asset.acquired_year ? String(asset.acquired_year) : '',
        maintenance_interval_months: asset.maintenance_interval_months
            ? String(asset.maintenance_interval_months)
            : '',
        tracks_units: asset.tracks_units ? '1' : '0',
        usage_status: asset.usage_status,
        notes: asset.notes ?? '',
    });
    const [borrow, setBorrow] = useState(initialBorrow);
    const [damage, setDamage] = useState(initialDamage);
    const [maintenance, setMaintenance] = useState(initialMaintenance);
    const [editFiles, setEditFiles] = useState<File[]>([]);
    const [damageFiles, setDamageFiles] = useState<File[]>([]);
    const [maintenanceFiles, setMaintenanceFiles] = useState<File[]>([]);
    const [returnForms, setReturnForms] = useState<
        Record<
            number,
            {
                quantity: string;
                returned_on: string;
                condition: string;
                damaged_quantity: string;
                notes: string;
            }
        >
    >({});
    const [completionForms, setCompletionForms] = useState<
        Record<
            number,
            {
                completed_on: string;
                condition: string;
                service_provider: string;
                cost: string;
                notes: string;
            }
        >
    >({});
    const kabupatenOptions = useMemo(
        () => regions.filter((region) => region.level === 'kabupaten'),
        [regions],
    );
    const kecamatanOptions = useMemo(
        () =>
            regions.filter(
                (region) =>
                    region.level === 'kecamatan' &&
                    String(region.parent_id) === edit.kabupaten_id,
            ),
        [edit.kabupaten_id, regions],
    );
    const desaOptions = useMemo(
        () =>
            regions.filter(
                (region) =>
                    region.level === 'desa' &&
                    String(region.parent_id) === edit.kecamatan_id,
            ),
        [edit.kecamatan_id, regions],
    );
    const availableUnits = useMemo(
        () => asset.units.filter((unit) => unit.status === 'tersedia'),
        [asset.units],
    );
    const maintenanceUnits = useMemo(
        () =>
            asset.units.filter((unit) =>
                maintenance.repairs_damage
                    ? unit.status === 'rusak'
                    : unit.status === 'tersedia',
            ),
        [asset.units, maintenance.repairs_damage],
    );

    useEffect(() => {
        if (focusUnitId) {
            document
                .getElementById(`asset-unit-${focusUnitId}`)
                ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }, [focusUnitId]);

    const submit = (
        event: FormEvent<HTMLFormElement>,
        url: string,
        data: AssetFormData,
        form: AssetFormRequest,
        method: 'post' | 'put' = 'post',
        hasAttachments = false,
        key = 'form',
    ) => {
        event.preventDefault();
        const payload: AssetFormData =
            method === 'put' && hasAttachments
                ? { ...data, _method: 'put' }
                : data;
        form.transform(() => payload);

        const options = {
            preserveScroll: true,
            onStart: () => setActiveKey(key),
            onFinish: () => setActiveKey(null),
        };

        if (method === 'put' && hasAttachments) {
            form.post(url, { ...options, forceFormData: true });
            return;
        }

        form[method](url, options);
    };

    const returnFormFor = (loan: Loan) =>
        returnForms[loan.id] ?? {
            quantity: String(loan.quantity - loan.returned_quantity),
            returned_on: today(),
            condition: '',
            damaged_quantity: '0',
            notes: '',
        };
    const completionFormFor = (event: AssetEvent) =>
        completionForms[event.id] ?? {
            completed_on: today(),
            condition: event.condition ?? 'baik',
            service_provider: event.service_provider ?? '',
            cost: event.cost == null ? '' : String(event.cost),
            notes: event.notes ?? '',
        };

    return (
        <>
            <Head title={`Aset ${asset.name}`} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={`Inventaris ${asset.inventory_code}`}
                    title={asset.name}
                    description={`${asset.asset_type} · ${asset.region || 'Wilayah belum ditetapkan'} · ${asset.location}`}
                    actions={
                        <Button asChild variant="outline" className="gap-2">
                            <Link href="/brigade/inventaris-aset">
                                <ArrowLeft className="size-4" /> Daftar Aset
                            </Link>
                        </Button>
                    }
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                {Object.keys(errors).length > 0 && (
                    <div className="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
                        {Object.values(errors).filter(Boolean).join(' ')}
                    </div>
                )}

                <div className="grid gap-4 lg:grid-cols-[1fr_2fr]">
                    <SectionCard title="Ringkasan Aset">
                        <SummaryRow
                            label="Kode inventaris"
                            value={asset.inventory_code}
                        />
                        <SummaryRow label="Jenis" value={asset.asset_type} />
                        <SummaryRow
                            label="Spesifikasi"
                            value={asset.specifications || '-'}
                        />
                        <SummaryRow
                            label="Tahun perolehan"
                            value={asset.acquired_year ?? '-'}
                        />
                        <SummaryRow
                            label="Wilayah administratif"
                            value={asset.region || 'Belum dipetakan'}
                        />
                        <SummaryRow
                            label="Detail lokasi"
                            value={asset.location}
                        />
                        <SummaryRow
                            label="Jumlah"
                            value={`${asset.available_quantity} tersedia dari ${asset.quantity}`}
                            strong
                        />
                        <SummaryRow
                            label="Unit rusak"
                            value={asset.damaged_quantity}
                        />
                        <SummaryRow
                            label="Interval pemeliharaan"
                            value={
                                asset.maintenance_interval_months
                                    ? `${asset.maintenance_interval_months} bulan`
                                    : 'Tidak diatur'
                            }
                        />
                        <SummaryRow
                            label="Kondisi"
                            value={
                                <StatusBadge
                                    value={asset.condition}
                                    label={asset.condition_label}
                                />
                            }
                        />
                        <SummaryRow
                            label="Status penggunaan"
                            value={
                                <StatusBadge
                                    value={asset.usage_status}
                                    label={asset.usage_status_label}
                                />
                            }
                        />
                        <p className="pt-3 text-sm text-muted-foreground">
                            {asset.notes || 'Tidak ada catatan.'}
                        </p>
                        {asset.attachments.length > 0 && (
                            <div className="mt-4 flex flex-wrap gap-2">
                                {asset.attachments.map((file, index) => (
                                    <a
                                        key={`${file.url}-${index}`}
                                        href={file.url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="text-xs text-emerald-700 underline"
                                    >
                                        {file.name}
                                    </a>
                                ))}
                            </div>
                        )}
                    </SectionCard>

                    {canManage && (
                        <SectionCard
                            title="Perbarui Data Aset"
                            subtitle="Perubahan jumlah dibatasi unit yang sedang dipinjam atau rusak."
                        >
                            <form
                                onSubmit={(event) =>
                                    submit(
                                        event,
                                        `/brigade/inventaris-aset/${asset.id}`,
                                        { ...edit, attachments: editFiles },
                                        editRequest,
                                        'put',
                                        editFiles.length > 0,
                                        'edit',
                                    )
                                }
                                className="grid gap-3 md:grid-cols-2"
                            >
                                <Field label="Nama aset" required>
                                    <input
                                        className={inputClass}
                                        value={edit.name}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                name: event.target.value,
                                            })
                                        }
                                        required
                                        maxLength={180}
                                    />
                                </Field>
                                <Field label="Jenis alat" required>
                                    <input
                                        className={inputClass}
                                        value={edit.asset_type}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                asset_type: event.target.value,
                                            })
                                        }
                                        required
                                        maxLength={100}
                                    />
                                </Field>
                                <Field label="Spesifikasi">
                                    <NativeTextarea
                                        value={edit.specifications}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                specifications:
                                                    event.target.value,
                                            })
                                        }
                                        maxLength={5000}
                                    />
                                </Field>
                                <Field label="Jumlah unit" required>
                                    <input
                                        className={inputClass}
                                        type="number"
                                        min={
                                            asset.tracks_units
                                                ? asset.quantity
                                                : 1
                                        }
                                        value={edit.quantity}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                quantity: event.target.value,
                                            })
                                        }
                                        required
                                    />
                                </Field>
                                <Field label="Interval pemeliharaan (bulan)">
                                    <input
                                        className={inputClass}
                                        type="number"
                                        min="1"
                                        max="120"
                                        value={edit.maintenance_interval_months}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                maintenance_interval_months:
                                                    event.target.value,
                                            })
                                        }
                                    />
                                </Field>
                                <Field label="Pelacakan unit individual">
                                    <NativeSelect
                                        value={edit.tracks_units}
                                        disabled={asset.tracks_units}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                tracks_units:
                                                    event.target.value,
                                            })
                                        }
                                    >
                                        <option value="0">
                                            Tidak, kelola jumlah agregat
                                        </option>
                                        <option value="1">
                                            Ya, buat kode dan QR per unit
                                        </option>
                                    </NativeSelect>
                                    {asset.tracks_units && (
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Pelacakan yang sudah aktif tidak
                                            dapat dinonaktifkan agar kode unit
                                            tetap konsisten.
                                        </p>
                                    )}
                                </Field>
                                <Field label="Kondisi" required>
                                    <NativeSelect
                                        value={edit.condition}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                condition: event.target.value,
                                            })
                                        }
                                    >
                                        {Object.entries(conditions).map(
                                            ([key, label]) => (
                                                <option key={key} value={key}>
                                                    {label}
                                                </option>
                                            ),
                                        )}
                                    </NativeSelect>
                                </Field>
                                <Field
                                    label="Kabupaten / Kota"
                                    required
                                    error={errors.kabupaten_id}
                                >
                                    <NativeSelect
                                        value={edit.kabupaten_id}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                kabupaten_id:
                                                    event.target.value,
                                                kecamatan_id: '',
                                                desa_id: '',
                                            })
                                        }
                                        required
                                    >
                                        <option value="">
                                            Pilih kabupaten / kota
                                        </option>
                                        {kabupatenOptions.map((region) => (
                                            <option
                                                key={region.id}
                                                value={region.id}
                                            >
                                                {region.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </Field>
                                <Field
                                    label="Kecamatan"
                                    required
                                    error={errors.kecamatan_id}
                                >
                                    <NativeSelect
                                        value={edit.kecamatan_id}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                kecamatan_id:
                                                    event.target.value,
                                                desa_id: '',
                                            })
                                        }
                                        disabled={!edit.kabupaten_id}
                                        required
                                    >
                                        <option value="">{t('common.selectDistrict')}</option>
                                        {kecamatanOptions.map((region) => (
                                            <option
                                                key={region.id}
                                                value={region.id}
                                            >
                                                {region.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </Field>
                                <Field
                                    label="Desa / Kelurahan"
                                    error={errors.desa_id}
                                >
                                    <NativeSelect
                                        value={edit.desa_id}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                desa_id: event.target.value,
                                            })
                                        }
                                        disabled={!edit.kecamatan_id}
                                    >
                                        <option value="">
                                            Pilih desa (opsional)
                                        </option>
                                        {desaOptions.map((region) => (
                                            <option
                                                key={region.id}
                                                value={region.id}
                                            >
                                                {region.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </Field>
                                <Field
                                    label="Detail lokasi penyimpanan"
                                    required
                                >
                                    <input
                                        className={inputClass}
                                        value={edit.location}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                location: event.target.value,
                                            })
                                        }
                                        required
                                        maxLength={180}
                                    />
                                </Field>
                                <Field label="Tahun perolehan">
                                    <input
                                        className={inputClass}
                                        type="number"
                                        min="1900"
                                        max={new Date().getFullYear()}
                                        value={edit.acquired_year}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                acquired_year:
                                                    event.target.value,
                                            })
                                        }
                                    />
                                </Field>
                                <Field label="Status penggunaan">
                                    <NativeSelect
                                        value={edit.usage_status}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                usage_status:
                                                    event.target.value,
                                            })
                                        }
                                    >
                                        <option value="tersedia">{t('common.available')}</option>
                                        <option value="pemeliharaan">
                                            Dalam Pemeliharaan
                                        </option>
                                        <option value="nonaktif">{t('common.inactive')}</option>
                                    </NativeSelect>
                                </Field>
                                <Field label="Dokumentasi tambahan">
                                    <input
                                        className={inputClass}
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                                        multiple
                                        onChange={(event) =>
                                            setEditFiles(
                                                Array.from(
                                                    event.target.files ?? [],
                                                ),
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Catatan"
                                    className="md:col-span-2"
                                >
                                    <NativeTextarea
                                        value={edit.notes}
                                        onChange={(event) =>
                                            setEdit({
                                                ...edit,
                                                notes: event.target.value,
                                            })
                                        }
                                        maxLength={5000}
                                    />
                                </Field>
                                <InputError
                                    message={firstFormError(editRequest)}
                                    className="md:col-span-2"
                                />
                                <Button
                                    type="submit"
                                    className="gap-2 md:col-span-2"
                                    disabled={editRequest.processing}
                                >
                                    <Save className="size-4" /> Simpan Perubahan
                                </Button>
                            </form>
                        </SectionCard>
                    )}
                </div>

                {asset.tracks_units && (
                    <SectionCard
                        title="Unit Terlacak & QR"
                        subtitle="Pindai QR untuk membuka aset dengan unit terkait. Kode unit tetap melekat pada riwayatnya."
                    >
                        {asset.units.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada unit terdaftar.
                            </p>
                        ) : (
                            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                {asset.units.map((unit) => (
                                    <div
                                        id={`asset-unit-${unit.id}`}
                                        key={unit.id}
                                        className={`flex items-center gap-4 rounded-lg border p-3 ${
                                            focusUnitId === unit.id
                                                ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-300'
                                                : ''
                                        }`}
                                    >
                                        <QRCodeSVG
                                            value={unit.qr_url}
                                            size={88}
                                            level="M"
                                            title={`QR ${unit.unit_code}`}
                                        />
                                        <div className="min-w-0">
                                            <p className="font-semibold break-all">
                                                {unit.unit_code}
                                            </p>
                                            <StatusBadge
                                                value={unit.status}
                                                label={
                                                    {
                                                        tersedia: 'Tersedia',
                                                        dipinjam: 'Dipinjam',
                                                        rusak: 'Rusak',
                                                        pemeliharaan:
                                                            'Pemeliharaan',
                                                        nonaktif: 'Nonaktif',
                                                    }[unit.status] ??
                                                    unit.status
                                                }
                                            />
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </SectionCard>
                )}

                <div className="grid gap-4 xl:grid-cols-2">
                    <SectionCard
                        title="Peminjaman"
                        subtitle="Catat peminjam, tujuan, jumlah, dan tenggat pengembalian."
                    >
                        <form
                            onSubmit={(event) =>
                                submit(
                                    event,
                                    `/brigade/inventaris-aset/${asset.id}/pinjam`,
                                    borrow,
                                    borrowRequest,
                                    'post',
                                    false,
                                    'borrow',
                                )
                            }
                            className="grid gap-3 sm:grid-cols-2"
                        >
                            <Field label="Nama peminjam" required>
                                <input
                                    className={inputClass}
                                    value={borrow.borrower_name}
                                    onChange={(event) =>
                                        setBorrow({
                                            ...borrow,
                                            borrower_name: event.target.value,
                                        })
                                    }
                                    required
                                    maxLength={180}
                                />
                            </Field>
                            <Field label="Kontak">
                                <input
                                    className={inputClass}
                                    value={borrow.borrower_contact}
                                    onChange={(event) =>
                                        setBorrow({
                                            ...borrow,
                                            borrower_contact:
                                                event.target.value,
                                        })
                                    }
                                    maxLength={100}
                                />
                            </Field>
                            <Field label="Tujuan" required>
                                <input
                                    className={inputClass}
                                    value={borrow.purpose}
                                    onChange={(event) =>
                                        setBorrow({
                                            ...borrow,
                                            purpose: event.target.value,
                                        })
                                    }
                                    required
                                    maxLength={500}
                                />
                            </Field>
                            <Field label="Lokasi penggunaan">
                                <input
                                    className={inputClass}
                                    value={borrow.location}
                                    onChange={(event) =>
                                        setBorrow({
                                            ...borrow,
                                            location: event.target.value,
                                        })
                                    }
                                    maxLength={180}
                                />
                            </Field>
                            <Field
                                label={`Jumlah (maks. ${asset.available_quantity})`}
                                required
                            >
                                <input
                                    className={inputClass}
                                    type="number"
                                    min="1"
                                    max={
                                        asset.tracks_units
                                            ? 1
                                            : asset.available_quantity
                                    }
                                    value={
                                        asset.tracks_units
                                            ? '1'
                                            : borrow.quantity
                                    }
                                    onChange={(event) =>
                                        setBorrow({
                                            ...borrow,
                                            quantity: event.target.value,
                                        })
                                    }
                                    required
                                    disabled={asset.available_quantity < 1}
                                    readOnly={asset.tracks_units}
                                />
                            </Field>
                            {asset.tracks_units && (
                                <Field
                                    label="Unit yang dipinjam"
                                    required
                                    error={errors.unit_id}
                                >
                                    <NativeSelect
                                        value={borrow.unit_id}
                                        onChange={(event) =>
                                            setBorrow({
                                                ...borrow,
                                                unit_id: event.target.value,
                                            })
                                        }
                                        required
                                    >
                                        <option value="">{t('common.selectUnit')}</option>
                                        {availableUnits.map((unit) => (
                                            <option
                                                key={unit.id}
                                                value={unit.id}
                                            >
                                                {unit.unit_code}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </Field>
                            )}
                            <Field label="Tanggal pinjam" required>
                                <DatePicker
                                    className={inputClass}
                                    
                                    max={today()}
                                    value={borrow.borrowed_on}
                                    onChange={(event) =>
                                        setBorrow({
                                            ...borrow,
                                            borrowed_on: event.target.value,
                                        })
                                    }
                                    required
                                />
                            </Field>
                            <Field label="Batas pengembalian">
                                <DatePicker
                                    className={inputClass}
                                    
                                    min={borrow.borrowed_on}
                                    value={borrow.due_on}
                                    onChange={(event) =>
                                        setBorrow({
                                            ...borrow,
                                            due_on: event.target.value,
                                        })
                                    }
                                />
                            </Field>
                            <Field label="Catatan">
                                <input
                                    className={inputClass}
                                    value={borrow.notes}
                                    onChange={(event) =>
                                        setBorrow({
                                            ...borrow,
                                            notes: event.target.value,
                                        })
                                    }
                                    maxLength={3000}
                                />
                            </Field>
                            <InputError
                                message={firstFormError(borrowRequest)}
                                className="sm:col-span-2"
                            />
                            <Button
                                type="submit"
                                disabled={
                                    asset.available_quantity < 1 ||
                                    borrowRequest.processing
                                }
                                className="gap-2 sm:col-span-2"
                            >
                                <ClipboardList className="size-4" /> Catat
                                Peminjaman
                            </Button>
                        </form>
                    </SectionCard>

                    <SectionCard title="Kerusakan & Pemeliharaan">
                        <div className="grid gap-6">
                            <form
                                onSubmit={(event) =>
                                    submit(
                                        event,
                                        `/brigade/inventaris-aset/${asset.id}/kerusakan`,
                                        { ...damage, attachments: damageFiles },
                                        damageRequest,
                                        'post',
                                        false,
                                        'damage',
                                    )
                                }
                                className="grid gap-3 sm:grid-cols-2"
                            >
                                <h3 className="font-semibold sm:col-span-2">
                                    Laporan Kerusakan
                                </h3>
                                <Field label="Jumlah unit" required>
                                    <input
                                        className={inputClass}
                                        type="number"
                                        min="1"
                                        max={
                                            asset.tracks_units
                                                ? 1
                                                : asset.available_quantity
                                        }
                                        value={
                                            asset.tracks_units
                                                ? '1'
                                                : damage.quantity
                                        }
                                        onChange={(event) =>
                                            setDamage({
                                                ...damage,
                                                quantity: event.target.value,
                                            })
                                        }
                                        required
                                        readOnly={asset.tracks_units}
                                    />
                                </Field>
                                {asset.tracks_units && (
                                    <Field
                                        label="Unit rusak"
                                        required
                                        error={errors.unit_id}
                                    >
                                        <NativeSelect
                                            value={damage.unit_id}
                                            onChange={(event) =>
                                                setDamage({
                                                    ...damage,
                                                    unit_id: event.target.value,
                                                })
                                            }
                                            required
                                        >
                                            <option value="">{t('common.selectUnit')}</option>
                                            {availableUnits.map((unit) => (
                                                <option
                                                    key={unit.id}
                                                    value={unit.id}
                                                >
                                                    {unit.unit_code}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </Field>
                                )}
                                <Field label={t('common.date')} required>
                                    <DatePicker
                                        className={inputClass}
                                        
                                        max={today()}
                                        value={damage.performed_on}
                                        onChange={(event) =>
                                            setDamage({
                                                ...damage,
                                                performed_on:
                                                    event.target.value,
                                            })
                                        }
                                        required
                                    />
                                </Field>
                                <Field label="Kondisi" required>
                                    <NativeSelect
                                        value={damage.condition}
                                        onChange={(event) =>
                                            setDamage({
                                                ...damage,
                                                condition: event.target.value,
                                            })
                                        }
                                    >
                                        {Object.entries(conditions).map(
                                            ([key, label]) => (
                                                <option key={key} value={key}>
                                                    {label}
                                                </option>
                                            ),
                                        )}
                                    </NativeSelect>
                                </Field>
                                <Field label="Dilaporkan oleh">
                                    <input
                                        className={inputClass}
                                        value={damage.person_name}
                                        onChange={(event) =>
                                            setDamage({
                                                ...damage,
                                                person_name: event.target.value,
                                            })
                                        }
                                        maxLength={180}
                                    />
                                </Field>
                                <Field
                                    label="Keterangan"
                                    required
                                    className="sm:col-span-2"
                                >
                                    <NativeTextarea
                                        value={damage.notes}
                                        onChange={(event) =>
                                            setDamage({
                                                ...damage,
                                                notes: event.target.value,
                                            })
                                        }
                                        required
                                        maxLength={3000}
                                    />
                                </Field>
                                <Field label="Dokumentasi">
                                    <input
                                        className={inputClass}
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                                        multiple
                                        onChange={(event) =>
                                            setDamageFiles(
                                                Array.from(
                                                    event.target.files ?? [],
                                                ),
                                            )
                                        }
                                    />
                                </Field>
                                <label className="flex items-center gap-2 text-sm sm:col-span-2">
                                    <input
                                        type="checkbox"
                                        checked={damage.repairs_damage}
                                        onChange={(event) =>
                                            setDamage({
                                                ...damage,
                                                repairs_damage:
                                                    event.target.checked,
                                            })
                                        }
                                    />{' '}
                                    Aset direncanakan untuk diperbaiki
                                </label>
                                <InputError
                                    message={firstFormError(damageRequest)}
                                    className="sm:col-span-2"
                                />
                                <Button
                                    type="submit"
                                    variant="outline"
                                    className="gap-2 sm:col-span-2"
                                    disabled={damageRequest.processing}
                                >
                                    <Wrench className="size-4" /> Catat
                                    Kerusakan
                                </Button>
                            </form>

                            {canManage && (
                                <form
                                    onSubmit={(event) =>
                                        submit(
                                            event,
                                            `/brigade/inventaris-aset/${asset.id}/pemeliharaan`,
                                            {
                                                ...maintenance,
                                                attachments: maintenanceFiles,
                                            },
                                            maintenanceRequest,
                                            'post',
                                            false,
                                            'maintenance',
                                        )
                                    }
                                    className="grid gap-3 border-t pt-5 sm:grid-cols-2"
                                >
                                    <h3 className="font-semibold sm:col-span-2">
                                        Mulai Pemeliharaan
                                    </h3>
                                    <Field label="Jumlah unit" required>
                                        <input
                                            className={inputClass}
                                            type="number"
                                            min="1"
                                            max={
                                                asset.tracks_units
                                                    ? 1
                                                    : asset.quantity
                                            }
                                            value={
                                                asset.tracks_units
                                                    ? '1'
                                                    : maintenance.quantity
                                            }
                                            onChange={(event) =>
                                                setMaintenance({
                                                    ...maintenance,
                                                    quantity:
                                                        event.target.value,
                                                })
                                            }
                                            required
                                            readOnly={asset.tracks_units}
                                        />
                                    </Field>
                                    {asset.tracks_units && (
                                        <Field
                                            label="Unit yang dipelihara"
                                            required
                                            error={errors.unit_id}
                                        >
                                            <NativeSelect
                                                value={maintenance.unit_id}
                                                onChange={(event) =>
                                                    setMaintenance({
                                                        ...maintenance,
                                                        unit_id:
                                                            event.target.value,
                                                    })
                                                }
                                                required
                                            >
                                                <option value="">{t('common.selectUnit')}</option>
                                                {maintenanceUnits.map(
                                                    (unit) => (
                                                        <option
                                                            key={unit.id}
                                                            value={unit.id}
                                                        >
                                                            {unit.unit_code} ·{' '}
                                                            {unit.status}
                                                        </option>
                                                    ),
                                                )}
                                            </NativeSelect>
                                        </Field>
                                    )}
                                    <Field label={t('common.date')} required>
                                        <DatePicker
                                            className={inputClass}
                                            
                                            max={today()}
                                            value={maintenance.performed_on}
                                            onChange={(event) =>
                                                setMaintenance({
                                                    ...maintenance,
                                                    performed_on:
                                                        event.target.value,
                                                })
                                            }
                                            required
                                        />
                                    </Field>
                                    <Field label="Jadwal pemeliharaan berikutnya">
                                        <DatePicker
                                            className={inputClass}
                                            
                                            min={maintenance.performed_on}
                                            value={maintenance.next_due_on}
                                            onChange={(event) =>
                                                setMaintenance({
                                                    ...maintenance,
                                                    next_due_on:
                                                        event.target.value,
                                                })
                                            }
                                        />
                                    </Field>
                                    <Field label="Penyedia jasa">
                                        <input
                                            className={inputClass}
                                            value={maintenance.service_provider}
                                            onChange={(event) =>
                                                setMaintenance({
                                                    ...maintenance,
                                                    service_provider:
                                                        event.target.value,
                                                })
                                            }
                                            maxLength={180}
                                        />
                                    </Field>
                                    <Field label="Biaya">
                                        <input
                                            className={inputClass}
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            value={maintenance.cost}
                                            onChange={(event) =>
                                                setMaintenance({
                                                    ...maintenance,
                                                    cost: event.target.value,
                                                })
                                            }
                                        />
                                    </Field>
                                    <label className="flex items-center gap-2 text-sm sm:col-span-2">
                                        <input
                                            type="checkbox"
                                            checked={maintenance.repairs_damage}
                                            onChange={(event) =>
                                                setMaintenance({
                                                    ...maintenance,
                                                    repairs_damage:
                                                        event.target.checked,
                                                    unit_id: '',
                                                })
                                            }
                                        />{' '}
                                        Pemeliharaan memperbaiki unit rusak
                                    </label>
                                    <Field
                                        label="Keterangan"
                                        required
                                        className="sm:col-span-2"
                                    >
                                        <NativeTextarea
                                            value={maintenance.notes}
                                            onChange={(event) =>
                                                setMaintenance({
                                                    ...maintenance,
                                                    notes: event.target.value,
                                                })
                                            }
                                            required
                                            maxLength={3000}
                                        />
                                    </Field>
                                    <Field
                                        label="Lampiran"
                                        className="sm:col-span-2"
                                    >
                                        <input
                                            className={inputClass}
                                            type="file"
                                            accept=".jpg,.jpeg,.png,.webp,.pdf"
                                            multiple
                                            onChange={(event) =>
                                                setMaintenanceFiles(
                                                    Array.from(
                                                        event.target.files ??
                                                            [],
                                                    ),
                                                )
                                            }
                                        />
                                    </Field>
                                    <InputError
                                        message={firstFormError(maintenanceRequest)}
                                        className="sm:col-span-2"
                                    />
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        className="gap-2 sm:col-span-2"
                                        disabled={maintenanceRequest.processing}
                                    >
                                        <Wrench className="size-4" /> Mulai
                                        Pemeliharaan
                                    </Button>
                                </form>
                            )}
                        </div>
                    </SectionCard>
                </div>

                <SectionCard title="Riwayat Peminjaman">
                    <div className="space-y-4">
                        {asset.loans.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                Belum ada riwayat peminjaman.
                            </p>
                        )}
                        {asset.loans.map((loan) => {
                            const remaining =
                                loan.quantity - loan.returned_quantity;
                            const returnForm = returnFormFor(loan);
                            return (
                                <div
                                    key={loan.id}
                                    className="rounded-lg border p-4"
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <p className="font-semibold">
                                                {loan.borrower_name} ·{' '}
                                                {loan.quantity} unit
                                                {loan.unit && (
                                                    <>
                                                        {' '}
                                                        · {loan.unit.unit_code}
                                                    </>
                                                )}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {loan.purpose} ·{' '}
                                                {loan.location ||
                                                    'Lokasi tidak dicatat'}
                                            </p>
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                Pinjam {date(loan.borrowed_on)}{' '}
                                                · Tenggat {date(loan.due_on)} ·
                                                Kembali {loan.returned_quantity}
                                            </p>
                                        </div>
                                        <StatusBadge value={loan.status} />
                                    </div>
                                    {remaining > 0 &&
                                        canReturnLoanIds.includes(loan.id) && (
                                            <form
                                                onSubmit={(event) =>
                                                    submit(
                                                        event,
                                                        `/brigade/peminjaman-aset/${loan.id}/kembali`,
                                                        returnForm,
                                                        returnRequest,
                                                        'post',
                                                        false,
                                                        `return-${loan.id}`,
                                                    )
                                                }
                                                className="mt-4 grid gap-3 border-t pt-4 sm:grid-cols-2 xl:grid-cols-5"
                                            >
                                                <Field
                                                    label={`Jumlah kembali (maks. ${remaining})`}
                                                    required
                                                >
                                                    <input
                                                        className={inputClass}
                                                        type="number"
                                                        min="1"
                                                        max={remaining}
                                                        value={
                                                            returnForm.quantity
                                                        }
                                                        onChange={(event) =>
                                                            setReturnForms({
                                                                ...returnForms,
                                                                [loan.id]: {
                                                                    ...returnForm,
                                                                    quantity:
                                                                        event
                                                                            .target
                                                                            .value,
                                                                },
                                                            })
                                                        }
                                                        required
                                                    />
                                                </Field>
                                                <Field
                                                    label="Tanggal kembali"
                                                    required
                                                >
                                                    <DatePicker
                                                        className={inputClass}
                                                        
                                                        max={today()}
                                                        value={
                                                            returnForm.returned_on
                                                        }
                                                        onChange={(event) =>
                                                            setReturnForms({
                                                                ...returnForms,
                                                                [loan.id]: {
                                                                    ...returnForm,
                                                                    returned_on:
                                                                        event
                                                                            .target
                                                                            .value,
                                                                },
                                                            })
                                                        }
                                                        required
                                                    />
                                                </Field>
                                                <Field label="Kondisi setelah kembali">
                                                    <NativeSelect
                                                        value={
                                                            returnForm.condition
                                                        }
                                                        onChange={(event) =>
                                                            setReturnForms({
                                                                ...returnForms,
                                                                [loan.id]: {
                                                                    ...returnForm,
                                                                    condition:
                                                                        event
                                                                            .target
                                                                            .value,
                                                                },
                                                            })
                                                        }
                                                    >
                                                        <option value="">
                                                            Tidak mengubah
                                                            kondisi
                                                        </option>
                                                        {Object.entries(
                                                            conditions,
                                                        ).map(
                                                            ([key, label]) => (
                                                                <option
                                                                    key={key}
                                                                    value={key}
                                                                >
                                                                    {label}
                                                                </option>
                                                            ),
                                                        )}
                                                    </NativeSelect>
                                                </Field>
                                                <Field label="Unit rusak">
                                                    <input
                                                        className={inputClass}
                                                        type="number"
                                                        min="0"
                                                        max={
                                                            returnForm.quantity
                                                        }
                                                        value={
                                                            returnForm.damaged_quantity
                                                        }
                                                        onChange={(event) =>
                                                            setReturnForms({
                                                                ...returnForms,
                                                                [loan.id]: {
                                                                    ...returnForm,
                                                                    damaged_quantity:
                                                                        event
                                                                            .target
                                                                            .value,
                                                                },
                                                            })
                                                        }
                                                    />
                                                </Field>
                                                <Field label="Catatan">
                                                    <input
                                                        className={inputClass}
                                                        value={returnForm.notes}
                                                        onChange={(event) =>
                                                            setReturnForms({
                                                                ...returnForms,
                                                                [loan.id]: {
                                                                    ...returnForm,
                                                                    notes: event
                                                                        .target
                                                                        .value,
                                                                },
                                                            })
                                                        }
                                                        maxLength={3000}
                                                    />
                                                </Field>
                                                <InputError
                                                    message={firstFormError(returnRequest)}
                                                    className="sm:col-span-2 xl:col-span-5"
                                                />
                                                <Button
                                                    type="submit"
                                                    variant="outline"
                                                    className="gap-2 sm:col-span-2 xl:col-span-5"
                                                    disabled={
                                                        returnRequest.processing &&
                                                        activeKey ===
                                                            `return-${loan.id}`
                                                    }
                                                >
                                                    <RotateCcw className="size-4" />{' '}
                                                    Catat Pengembalian
                                                </Button>
                                            </form>
                                        )}
                                </div>
                            );
                        })}
                    </div>
                </SectionCard>

                <SectionCard title="Riwayat Aset">
                    <div className="space-y-3">
                        {asset.events.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                Belum ada riwayat aset.
                            </p>
                        )}
                        {asset.events.map((event) => (
                            <div
                                key={event.id}
                                className="flex flex-col gap-3 rounded-lg border p-4 sm:flex-row sm:items-start sm:justify-between"
                            >
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <StatusBadge value={event.event_type} />
                                        <span className="text-xs text-muted-foreground">
                                            {date(event.performed_on)}
                                        </span>
                                        {event.status && (
                                            <StatusBadge value={event.status} />
                                        )}
                                    </div>
                                    {event.next_due_on && (
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Jadwal pemeliharaan berikutnya:{' '}
                                            {date(event.next_due_on)}
                                        </p>
                                    )}
                                    <p className="mt-2 text-sm font-medium">
                                        {event.quantity > 0
                                            ? `${event.quantity} unit · `
                                            : ''}
                                        {event.person_name ||
                                            event.loan?.borrower_name ||
                                            event.service_provider ||
                                            'Peristiwa aset'}
                                    </p>
                                    <p className="text-sm whitespace-pre-wrap text-muted-foreground">
                                        {event.notes || '-'}
                                    </p>
                                    {event.completed_on && (
                                        <p className="mt-1 text-xs">
                                            Selesai {date(event.completed_on)} ·
                                            kondisi{' '}
                                            {conditions[
                                                event.condition ?? ''
                                            ] ?? event.condition}
                                        </p>
                                    )}
                                    {event.unit && (
                                        <p className="mt-1 text-xs">
                                            Unit: {event.unit.unit_code}
                                        </p>
                                    )}
                                    {event.cost != null && (
                                        <p className="text-xs">
                                            Biaya Rp {num(event.cost, 0)}
                                        </p>
                                    )}
                                    {event.attachments?.length > 0 && (
                                        <div className="mt-2 flex flex-wrap gap-2">
                                            {event.attachments.map(
                                                (file, index) => (
                                                    <a
                                                        key={`${file.url}-${index}`}
                                                        href={file.url}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="text-xs text-emerald-700 underline"
                                                    >
                                                        {file.name}
                                                    </a>
                                                ),
                                            )}
                                        </div>
                                    )}
                                </div>
                                {canManage &&
                                    event.event_type === 'pemeliharaan' &&
                                    event.status === 'dalam_proses' && (
                                        <form
                                            onSubmit={(formEvent) =>
                                                submit(
                                                    formEvent,
                                                    `/brigade/pemeliharaan-aset/${event.id}/selesai`,
                                                    completionFormFor(event),
                                                    completionRequest,
                                                    'post',
                                                    false,
                                                    `completion-${event.id}`,
                                                )
                                            }
                                            className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3"
                                        >
                                            <DatePicker
                                                className={inputClass}
                                                
                                                max={today()}
                                                aria-label="Tanggal selesai pemeliharaan"
                                                value={
                                                    completionForms[event.id]
                                                        ?.completed_on ??
                                                    today()
                                                }
                                                onChange={(change) =>
                                                    setCompletionForms({
                                                        ...completionForms,
                                                        [event.id]: {
                                                            ...completionFormFor(
                                                                event,
                                                            ),
                                                            completed_on:
                                                                change.target
                                                                    .value,
                                                        },
                                                    })
                                                }
                                                required
                                            />
                                            <NativeSelect
                                                aria-label="Kondisi setelah pemeliharaan"
                                                value={
                                                    completionForms[event.id]
                                                        ?.condition ??
                                                    event.condition ??
                                                    'baik'
                                                }
                                                onChange={(change) =>
                                                    setCompletionForms({
                                                        ...completionForms,
                                                        [event.id]: {
                                                            ...completionFormFor(
                                                                event,
                                                            ),
                                                            condition:
                                                                change.target
                                                                    .value,
                                                        },
                                                    })
                                                }
                                            >
                                                {Object.entries(conditions).map(
                                                    ([key, label]) => (
                                                        <option
                                                            key={key}
                                                            value={key}
                                                        >
                                                            {label}
                                                        </option>
                                                    ),
                                                )}
                                            </NativeSelect>
                                            <input
                                                className={inputClass}
                                                aria-label="Penyedia jasa aktual"
                                                placeholder="Penyedia jasa"
                                                maxLength={180}
                                                value={
                                                    completionFormFor(event)
                                                        .service_provider
                                                }
                                                onChange={(change) =>
                                                    setCompletionForms({
                                                        ...completionForms,
                                                        [event.id]: {
                                                            ...completionFormFor(
                                                                event,
                                                            ),
                                                            service_provider:
                                                                change.target
                                                                    .value,
                                                        },
                                                    })
                                                }
                                            />
                                            <input
                                                className={inputClass}
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                aria-label="Biaya aktual pemeliharaan"
                                                placeholder="Biaya aktual"
                                                value={
                                                    completionFormFor(event)
                                                        .cost
                                                }
                                                onChange={(change) =>
                                                    setCompletionForms({
                                                        ...completionForms,
                                                        [event.id]: {
                                                            ...completionFormFor(
                                                                event,
                                                            ),
                                                            cost: change.target
                                                                .value,
                                                        },
                                                    })
                                                }
                                            />
                                            <InputError
                                                message={firstFormError(completionRequest)}
                                                className="sm:col-span-2 lg:col-span-3"
                                            />
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                size="sm"
                                                className="gap-2"
                                                disabled={
                                                    completionRequest.processing &&
                                                    activeKey ===
                                                        `completion-${event.id}`
                                                }
                                            >
                                                <Check className="size-4" />{' '}
                                                Selesaikan
                                            </Button>
                                        </form>
                                    )}
                            </div>
                        ))}
                    </div>
                </SectionCard>
            </div>
        </>
    );
}

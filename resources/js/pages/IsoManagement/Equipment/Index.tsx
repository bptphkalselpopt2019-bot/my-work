import { Head, Link, router, useForm } from '@inertiajs/react';
import { ClipboardCheck, Plus, Search, Wrench } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import {
    MasterDataReferenceBar,
    type MasterDataLink,
} from '@/components/master-data';
import { DataTable, type Column } from '@/components/sim/data-table';
import {
    Field,
    inputClass,
    NativeSelect,
    NativeTextarea,
} from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { Pagination, type Paginator } from '@/components/sim/pagination';
import { SectionCard } from '@/components/sim/section-card';
import { StatCard } from '@/components/sim/stat-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { date } from '@/lib/format';

import { useI18n } from '@/hooks/use-i18n';
type Equipment = {
    id: number;
    code: string;
    name: string;
    brand: string | null;
    model: string | null;
    serial_number: string | null;
    manufacturer: string | null;
    location: string | null;
    acquired_on: string | null;
    next_calibration_on: string | null;
    next_interim_check_on: string | null;
    status: string;
    status_label: string;
    suitability_status: string;
    suitability_status_label: string;
    condition: string | null;
    condition_label: string | null;
    responsible_personnel_name: string | null;
    histories_count: number;
    calibration_due: boolean;
    interim_check_due: boolean;
};
type Person = { id: number; name: string; position_label: string };
type FormData = Record<
    | 'code'
    | 'name'
    | 'brand'
    | 'model'
    | 'serial_number'
    | 'manufacturer'
    | 'location'
    | 'acquired_on'
    | 'last_calibrated_on'
    | 'next_calibration_on'
    | 'status'
    | 'condition'
    | 'responsible_personnel_id'
    | 'notes',
    string
>;
type Props = {
    equipment: Paginator<Equipment>;
    filters: { search: string; status: string };
    statuses: Record<string, string>;
    conditions: Record<string, string>;
    personnel: Person[];
    stats: {
        total: number;
        active: number;
        calibration_due: number;
        interim_check_due: number;
        broken: number;
    };
    masterLinks?: MasterDataLink[];
    canManageMaster?: boolean;
};
const empty: FormData = {
    code: '',
    name: '',
    brand: '',
    model: '',
    serial_number: '',
    manufacturer: '',
    location: '',
    acquired_on: '',
    last_calibrated_on: '',
    next_calibration_on: '',
    status: 'aktif',
    condition: 'baik',
    responsible_personnel_id: '',
    notes: '',
};

export default function EquipmentIndex({
    equipment,
    filters,
    statuses,
    conditions,
    personnel,
    stats,
    masterLinks = [],
    canManageMaster = false,
}: Props) {
    const { t } = useI18n();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [open, setOpen] = useState(false);
    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm<FormData>({ ...empty });
    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/iso-17025/peralatan',
            { search: search || undefined, status: status || undefined },
            { preserveState: true, replace: true },
        );
    };
    const close = () => {
        setOpen(false);
        reset();
        clearErrors();
    };
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/iso-17025/peralatan', {
            preserveScroll: true,
            onSuccess: close,
        });
    };
    const columns: Column<Equipment>[] = [
        {
            key: 'name',
            label: 'Peralatan',
            render: (row) => (
                <div className="min-w-52">
                    <Link
                        href={`/iso-17025/peralatan/${row.id}`}
                        className="font-semibold hover:text-emerald-700"
                    >
                        {row.name}
                    </Link>
                    <p className="text-[11px] text-muted-foreground">
                        {row.code} · {row.brand || 'Tanpa merek'}{' '}
                        {row.model || ''}
                    </p>
                </div>
            ),
        },
        {
            key: 'serial',
            label: 'Nomor Seri',
            render: (row) => (
                <span className="text-xs">{row.serial_number || '—'}</span>
            ),
        },
        {
            key: 'location',
            label: 'Lokasi / Penanggung Jawab',
            render: (row) => (
                <div className="text-xs">
                    {row.location || '—'}
                    <p className="text-muted-foreground">
                        {row.responsible_personnel_name || 'Belum ditetapkan'}
                    </p>
                </div>
            ),
        },
        {
            key: 'calibration',
            label: 'Kalibrasi Berikutnya',
            render: (row) => (
                <span
                    className={`text-xs ${row.calibration_due ? 'font-semibold text-amber-700' : ''}`}
                >
                    {date(row.next_calibration_on)}
                </span>
            ),
        },
        {
            key: 'interim',
            label: 'Pengecekan Berikutnya',
            render: (row) => (
                <span
                    className={`text-xs ${row.interim_check_due ? 'font-semibold text-amber-700' : ''}`}
                >
                    {date(row.next_interim_check_on)}
                </span>
            ),
        },
        {
            key: 'history',
            label: 'Riwayat',
            render: (row) => (
                <span className="text-xs">{row.histories_count} catatan</span>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => (
                <StatusBadge value={row.status} label={row.status_label} />
            ),
        },
        {
            key: 'suitability',
            label: 'Kelayakan',
            render: (row) => (
                <StatusBadge
                    value={row.suitability_status}
                    label={row.suitability_status_label}
                />
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <Button asChild size="sm" variant="outline" className="h-8">
                    <Link href={`/iso-17025/peralatan/${row.id}`}>{t('common.history')}</Link>
                </Button>
            ),
        },
    ];
    const textField = (
        key: keyof FormData,
        label: string,
        type = 'text',
        required = false,
    ) => (
        <Field label={label} required={required} error={errors[key]}>
            <input
                type={type}
                className={inputClass}
                value={data[key]}
                onChange={(event) => setData(key, event.target.value)}
            />
        </Field>
    );

    return (
        <>
            <Head title="Peralatan ISO/IEC 17025" />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Manajemen Mutu"
                    title="Daftar Peralatan"
                    description="Inventaris peralatan laboratorium, status kesiapan, kalibrasi, pemeliharaan, dan rekaman penggunaan."
                    actions={
                        <>
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/kalibrasi">
                                    <ClipboardCheck className="size-4" /> Jadwal
                                    & Evaluasi
                                </Link>
                            </Button>
                            <Button
                                size="sm"
                                onClick={() => {
                                    clearErrors();
                                    setOpen(true);
                                }}
                            >
                                <Plus className="size-4" />{t('common.addEquipment')}</Button>
                        </>
                    }
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                <div className="grid grid-cols-2 gap-3 xl:grid-cols-5">
                    <StatCard
                        label="Total Peralatan"
                        value={String(stats.total)}
                        icon={Wrench}
                        tone="slate"
                    />
                    <StatCard
                        label={t('common.active')}
                        value={String(stats.active)}
                        icon={Wrench}
                        tone="emerald"
                    />
                    <StatCard
                        label="Kalibrasi ≤ 30 Hari"
                        value={String(stats.calibration_due)}
                        icon={Wrench}
                        tone="amber"
                    />
                    <StatCard
                        label="Pengecekan ≤ 30 Hari"
                        value={String(stats.interim_check_due)}
                        icon={ClipboardCheck}
                        tone="amber"
                    />
                    <StatCard
                        label="Rusak / Nonaktif"
                        value={String(stats.broken)}
                        icon={Wrench}
                        tone="rose"
                    />
                </div>
                <SectionCard
                    title="Inventaris Laboratorium"
                    subtitle={`${equipment.total} peralatan`}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-[minmax(220px,1fr)_220px_auto]"
                    >
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Cari kode, nama, merek, atau lokasi..."
                                className={`${inputClass} pl-9`}
                                aria-label="Cari peralatan"
                            />
                        </div>
                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            aria-label="Filter status"
                        >
                            <option value="">{t('common.allStatus')}</option>
                            {Object.entries(statuses).map(([key, label]) => (
                                <option key={key} value={key}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>
                        <Button type="submit" variant="outline">
                            <Search className="size-4" />{t('common.filter')}</Button>
                    </form>
                    <DataTable
                        columns={columns}
                        rows={equipment.data}
                        rowKey={(row) => row.id}
                        empty="Belum ada peralatan terdaftar."
                    />
                    <Pagination paginator={equipment} />
                </SectionCard>
            </div>
            <Dialog open={open} onOpenChange={(value) => !value && close()}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                    <DialogHeader>
                        <DialogTitle>{t('common.addEquipment')}</DialogTitle>
                        <DialogDescription>
                            Isi identitas inventaris dan informasi kalibrasi
                            awal.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            {textField('code', 'Kode Peralatan', 'text', true)}
                            {textField('name', 'Nama Peralatan', 'text', true)}
                            {textField('brand', 'Merek')}
                            {textField('model', 'Model / Tipe')}
                            {textField('serial_number', 'Nomor Seri')}
                            {textField('manufacturer', 'Pabrikan')}
                            {textField('location', 'Lokasi')}
                            {textField(
                                'acquired_on',
                                'Tanggal Perolehan',
                                'date',
                            )}
                            {textField(
                                'last_calibrated_on',
                                'Kalibrasi Terakhir',
                                'date',
                            )}
                            {textField(
                                'next_calibration_on',
                                'Kalibrasi Berikutnya',
                                'date',
                            )}
                            <Field
                                label={t('common.status')}
                                required
                                error={errors.status}
                            >
                                <NativeSelect
                                    value={data.status}
                                    onChange={(event) =>
                                        setData('status', event.target.value)
                                    }
                                >
                                    {Object.entries(statuses).map(
                                        ([key, label]) => (
                                            <option key={key} value={key}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </Field>
                            <Field label="Kondisi" error={errors.condition}>
                                <NativeSelect
                                    value={data.condition}
                                    onChange={(event) =>
                                        setData('condition', event.target.value)
                                    }
                                >
                                    <option value="">{t('common.selectCondition')}</option>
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
                                label="Penanggung Jawab"
                                error={errors.responsible_personnel_id}
                            >
                                <NativeSelect
                                    value={data.responsible_personnel_id}
                                    onChange={(event) =>
                                        setData(
                                            'responsible_personnel_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">{t('common.notSet')}</option>
                                    {personnel.map((person) => (
                                        <option
                                            key={person.id}
                                            value={person.id}
                                        >
                                            {person.name} ·{' '}
                                            {person.position_label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Catatan"
                                error={errors.notes}
                                className="sm:col-span-2"
                            >
                                <NativeTextarea
                                    rows={2}
                                    value={data.notes}
                                    onChange={(event) =>
                                        setData('notes', event.target.value)
                                    }
                                />
                            </Field>
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={close}
                                disabled={processing}
                            >{t('common.cancel')}</Button>
                            <Button type="submit" disabled={processing}>
                                {processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Peralatan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    GraduationCap,
    Microscope,
    Pencil,
    Plus,
    Search,
    ShieldCheck,
    UserRound,
    UsersRound,
} from 'lucide-react';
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
import { DatePicker, StatusIndicator } from '@/components/shared';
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
type Personnel = {
    id: number;
    user_id: number | null;
    name: string;
    employee_number: string | null;
    email: string | null;
    phone: string | null;
    position: string;
    position_label: string;
    responsibilities: string | null;
    education: string | null;
    joined_on: string | null;
    is_active: boolean;
    notes: string | null;
    trainings_count: number;
};

type FormData = {
    user_id: string;
    position: string;
    responsibilities: string;
    education: string;
    joined_on: string;
    is_active: boolean;
    notes: string;
};

type Props = {
    personnel: Paginator<Personnel>;
    filters: { search: string; position: string; status: string };
    positions: Record<string, string>;
    accounts: { id: number; name: string; email: string }[];
    canManageAccounts: boolean;
    stats: { total: number; active: number; analis: number; koordinator: number };
    masterLinks?: MasterDataLink[];
    canManageMaster?: boolean;
};

const emptyForm: FormData = {
    user_id: '',
    position: 'analis',
    responsibilities: '',
    education: '',
    joined_on: '',
    is_active: true,
    notes: '',
};

export default function IsoPersonnelIndex({
    personnel,
    filters,
    positions,
    accounts,
    canManageAccounts,
    stats,
    masterLinks = [],
    canManageMaster = false,
}: Props) {
    const { t } = useI18n();
    const [editing, setEditing] = useState<Personnel | null>(null);
    const [dialogOpen, setDialogOpen] = useState(false);
    const [search, setSearch] = useState(filters.search);
    const [position, setPosition] = useState(filters.position);
    const [status, setStatus] = useState(filters.status);

    const { data, setData, post, patch, processing, errors, reset, clearErrors } =
        useForm<FormData>({ ...emptyForm });

    const closeDialog = () => {
        setDialogOpen(false);
        setEditing(null);
        reset();
        clearErrors();
    };

    const startCreate = () => {
        setEditing(null);
        setData({ ...emptyForm });
        clearErrors();
        setDialogOpen(true);
    };

    const startEdit = (person: Personnel) => {
        setEditing(person);
        setData({
            user_id: person.user_id ? String(person.user_id) : '',
            position: person.position,
            responsibilities: person.responsibilities ?? '',
            education: person.education ?? '',
            joined_on: person.joined_on ?? '',
            is_active: person.is_active,
            notes: person.notes ?? '',
        });
        clearErrors();
        setDialogOpen(true);
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: closeDialog,
        };

        if (editing) {
            patch(`/iso-17025/personil/${editing.id}`, options);
            return;
        }

        post('/iso-17025/personil', options);
    };

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            '/iso-17025/personil',
            {
                search: search || undefined,
                position: position || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true, preserveScroll: true },
        );
    };

    const columns: Column<Personnel>[] = [
        {
            key: 'name',
            label: 'Personil',
            render: (row) => (
                <div className="min-w-52">
                    <Link
                        href={`/iso-17025/personil/${row.id}`}
                        className="font-semibold text-foreground hover:text-emerald-700"
                    >
                        {row.name}
                    </Link>
                    <p className="mt-0.5 text-[11px] text-muted-foreground">
                        {row.employee_number || 'Tanpa NIP'} ·{' '}
                        {row.email || 'Tanpa email'}
                    </p>
                </div>
            ),
        },
        {
            key: 'position',
            label: 'Jabatan / Penanggung Jawab',
            render: (row) => (
                <div className="min-w-44 text-xs">
                    <p className="font-medium text-foreground">
                        {row.position_label}
                    </p>
                    <p className="mt-0.5 line-clamp-2 max-w-56 text-muted-foreground">
                        {row.responsibilities || 'Belum ada uraian tanggung jawab'}
                    </p>
                </div>
            ),
        },
        {
            key: 'trainings',
            label: 'Pelatihan',
            render: (row) => (
                <div className="flex items-center gap-2 text-xs">
                    <GraduationCap className="size-4 text-emerald-700" />
                    <span>{row.trainings_count} riwayat</span>
                </div>
            ),
        },
        {
            key: 'joined_on',
            label: 'Bergabung',
            render: (row) => (
                <span className="text-xs">{date(row.joined_on)}</span>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => (
                <StatusIndicator
                    value={row.is_active ? 'aktif' : 'nonaktif'}
                    label={row.is_active ? 'Aktif' : 'Nonaktif'}
                />
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <div className="flex justify-end gap-1">
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="size-8"
                        onClick={() => startEdit(row)}
                        title="Ubah personil"
                    >
                        <Pencil className="size-3.5" />
                        <span className="sr-only">Ubah {row.name}</span>
                    </Button>
                    {canManageAccounts && row.user_id && (
                        <Button
                            asChild
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-8"
                            title="Ubah akun dan grup akses"
                        >
                            <Link
                                href={`/pengguna/${row.user_id}/edit`}
                                aria-label={`Ubah akun dan grup akses ${row.name}`}
                            >
                                <ShieldCheck className="size-4" />
                            </Link>
                        </Button>
                    )}
                    <Button asChild variant="outline" size="sm" className="h-8">
                        <Link href={`/iso-17025/personil/${row.id}`}>{t('common.detail')}</Link>
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Personil ISO/IEC 17025" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Manajemen Mutu"
                    title="Daftar Personil"
                    description="Kelola personil laboratorium, jabatan, penanggung jawab kegiatan, serta riwayat pelatihan dan kompetensinya."
                    actions={
                        <>
                            <Button asChild variant="outline" size="sm">
                                <Link href="/iso-17025">
                                    <ArrowLeft className="size-4" />
                                    Ringkasan ISO
                                </Link>
                            </Button>
                            <Button size="sm" onClick={startCreate}>
                                <Plus className="size-4" />
                                Tambah Personil
                            </Button>
                        </>
                    }
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                    <StatCard
                        label="Total Personil"
                        value={String(stats.total)}
                        icon={UsersRound}
                        tone="slate"
                    />
                    <StatCard
                        label="Personil Aktif"
                        value={String(stats.active)}
                        icon={UserRound}
                        tone="emerald"
                    />
                    <StatCard
                        label="Analis"
                        value={String(stats.analis)}
                        icon={Microscope}
                        tone="sky"
                    />
                    <StatCard
                        label="Koordinator"
                        value={String(stats.koordinator)}
                        icon={GraduationCap}
                        tone="violet"
                    />
                </div>

                <SectionCard
                    title="Personil Laboratorium"
                    subtitle={`${personnel.total} personil terdaftar`}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-[minmax(220px,1fr)_210px_170px_auto]"
                    >
                        <div className="relative">
                            <Search
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Cari nama, NIP, atau email..."
                                aria-label="Cari personil"
                                className={`${inputClass} pl-9`}
                            />
                        </div>

                        <NativeSelect
                            value={position}
                            onChange={(event) =>
                                setPosition(event.target.value)
                            }
                            aria-label="Filter jabatan"
                        >
                            <option value="">{t('common.allPositions')}</option>
                            {Object.entries(positions).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>

                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            aria-label="Filter status personil"
                        >
                            <option value="">{t('common.allStatus')}</option>
                            <option value="aktif">{t('common.active')}</option>
                            <option value="nonaktif">{t('common.inactive')}</option>
                        </NativeSelect>

                        <Button type="submit" variant="outline">
                            <Search className="size-4" />{t('common.filter')}</Button>
                    </form>

                    <DataTable
                        columns={columns}
                        rows={personnel.data}
                        rowKey={(row) => row.id}
                        empty="Belum ada personil. Tambahkan personil laboratorium untuk memulai pengelolaan kompetensi."
                    />
                    <Pagination paginator={personnel} />
                </SectionCard>
            </div>

            <Dialog
                open={dialogOpen}
                onOpenChange={(open) => !open && closeDialog()}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Ubah Data Personil' : 'Tambah Personil'}
                        </DialogTitle>
                        <DialogDescription>
                            Pilih akun yang sudah terdaftar di menu Pengguna,
                            lalu tetapkan jabatan dan tanggung jawab ISO.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Akun Petugas Terdaftar"
                                required
                                error={errors.user_id}
                            >
                                <NativeSelect
                                    value={data.user_id}
                                    onChange={(event) =>
                                        setData('user_id', event.target.value)
                                    }
                                >
                                    <option value="">{t('common.selectOfficerAccount')}</option>
                                    {accounts.map((account) => (
                                        <option
                                            key={account.id}
                                            value={account.id}
                                        >
                                            {account.name} · {account.email}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>

                            <Field
                                label="Jabatan / Penanggung Jawab"
                                required
                                error={errors.position}
                            >
                                <NativeSelect
                                    value={data.position}
                                    onChange={(event) =>
                                        setData('position', event.target.value)
                                    }
                                >
                                    {Object.entries(positions).map(
                                        ([value, label]) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </Field>

                            <Field
                                label="Pendidikan"
                                error={errors.education}
                            >
                                <input
                                    value={data.education}
                                    onChange={(event) =>
                                        setData('education', event.target.value)
                                    }
                                    className={inputClass}
                                    placeholder="S1 Proteksi Tanaman"
                                />
                            </Field>

                            <Field
                                label="Tanggal Bergabung"
                                error={errors.joined_on}
                            >
                                <DatePicker
                                    value={data.joined_on}
                                    onChange={(event) =>
                                        setData('joined_on', event.target.value)
                                    }
                                />
                            </Field>

                            <Field label={t('common.status')}>
                                <label className="flex h-9 items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={data.is_active}
                                        onChange={(event) =>
                                            setData(
                                                'is_active',
                                                event.target.checked,
                                            )
                                        }
                                        className="size-4 rounded border-input accent-emerald-600"
                                    />
                                    Personil aktif
                                </label>
                            </Field>

                            <Field
                                label="Uraian Tanggung Jawab"
                                error={errors.responsibilities}
                                className="sm:col-span-2"
                            >
                                <NativeTextarea
                                    rows={3}
                                    value={data.responsibilities}
                                    onChange={(event) =>
                                        setData(
                                            'responsibilities',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Contoh: Melaksanakan pengujian agens hayati dan memverifikasi keabsahan hasil."
                                />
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
                                    placeholder="Catatan tambahan mengenai personil"
                                />
                            </Field>
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={closeDialog}
                                disabled={processing}
                            >{t('common.cancel')}</Button>
                            <Button type="submit" disabled={processing}>
                                {processing ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

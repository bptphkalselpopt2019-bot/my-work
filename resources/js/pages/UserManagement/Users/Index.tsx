import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Shield, Trash2, UserCog, Users } from 'lucide-react';
import { useState } from 'react';
import {
    ActionMenu,
    Button,
    DataTable,
    NativeSelect,
    PageHeader,
    SearchFilter,
    SectionCard,
    StatCard,
    StatusIndicator,
    useConfirm,
    type Column,
} from '@/components/shared';
import type { SimpleUser } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    users: SimpleUser[];
    filters: { search?: string; role?: string };
    stats: { total: number; admin: number; petugas: number; active: number };
};

const accessOptions = [
    { value: 'iso', label: 'ISO 17025 / Manajemen Laboratorium' },
    { value: 'brigade', label: 'Brigade Perlindungan Tanaman' },
    { value: 'reporting', label: 'Pelaporan POPT' },
    { value: 'master_data', label: 'Master Data' },
];

export default function UsersIndex({ users, filters, stats }: Props) {
    const { t } = useI18n();
    const [search, setSearch] = useState(filters.search ?? '');
    const [role, setRole] = useState(filters.role ?? '');
    const { confirm, dialog } = useConfirm();

    const filter = () => {
        router.get(
            '/pengguna',
            { search, role },
            { preserveState: true, replace: true },
        );
    };

    const remove = async (user: SimpleUser) => {
        const approved = await confirm({
            title: 'Hapus Pengguna',
            message: `Hapus akun "${user.name}"?`,
            confirmLabel: 'Hapus',
        });

        if (approved) {
            router.delete(`/pengguna/${user.id}`, { preserveScroll: true });
        }
    };

    const columns: Column<SimpleUser>[] = [
        {
            key: 'name',
            label: 'Pengguna',
            render: (row) => (
                <div className="flex items-center gap-2.5">
                    <div className="flex size-9 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                        {row.name
                            .split(' ')
                            .slice(0, 2)
                            .map((part) => part[0])
                            .join('')}
                    </div>
                    <div>
                        <p className="text-sm font-semibold">{row.name}</p>
                        <p className="text-[11px] text-muted-foreground">
                            {row.email}
                        </p>
                    </div>
                </div>
            ),
        },
        {
            key: 'role',
            label: 'Peran',
            render: (row) => (
                <StatusIndicator
                    value={row.role === 'admin' ? 'disetujui' : 'diajukan'}
                    label={row.role === 'admin' ? 'Super Admin' : 'Petugas'}
                    dot={false}
                />
            ),
        },
        {
            key: 'modules',
            label: 'Akses Menu',
            render: (row) => (
                <span className="text-xs">
                    {row.role === 'admin'
                        ? 'Semua grup'
                        : (row.access_modules ?? [])
                              .map(
                                  (module) =>
                                      accessOptions.find(
                                          (option) =>
                                              option.value === module,
                                      )?.label ?? module,
                              )
                              .join(', ') || 'Belum ada akses'}
                </span>
            ),
        },
        { key: 'nip', label: 'NIP', render: (row) => row.nip || '-' },
        {
            key: 'region',
            label: 'Wilayah',
            render: (row) => (
                <div className="text-[11px]">
                    <p className="font-medium">{row.kabupaten || '-'}</p>
                    <p className="text-muted-foreground">
                        {row.kecamatan || '-'}
                    </p>
                </div>
            ),
        },
        { key: 'phone', label: 'Telepon', render: (row) => row.phone || '-' },
        {
            key: 'is_active',
            label: 'Status',
            render: (row) => (
                <div className="space-y-1">
                    <StatusIndicator
                        value={row.is_active ? 'aktif' : 'nonaktif'}
                        label={row.is_active ? 'Aktif' : 'Nonaktif'}
                    />
                    {row.must_change_password && (
                        <p className="text-[9px] text-amber-600">
                            Wajib ganti sandi
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <ActionMenu
                    label={`Aksi akun ${row.name}`}
                    items={[
                        {
                            key: 'edit',
                            label: 'Ubah',
                            icon: <Pencil className="size-4" />,
                            href: `/pengguna/${row.id}/edit`,
                        },
                        {
                            key: 'delete',
                            label: 'Hapus',
                            icon: <Trash2 className="size-4" />,
                            destructive: true,
                            onSelect: () => void remove(row),
                        },
                    ]}
                />
            ),
        },
    ];

    return (
        <>
            <Head title="Manajemen Pengguna" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Master Data"
                    title="Manajemen Pengguna"
                    description="Daftarkan akun satu kali, lalu atur akses grup aplikasi. Jabatan ISO ditetapkan pada menu Personil ISO."
                    actions={
                        <Button asChild size="sm">
                            <Link href="/pengguna/tambah">
                                <Plus className="size-4" />
                                Tambah Pengguna
                            </Link>
                        </Button>
                    }
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard
                        label="Total Akun"
                        value={String(stats.total)}
                        icon={Users}
                    />
                    <StatCard
                        label="Super Admin"
                        value={String(stats.admin)}
                        icon={Shield}
                        tone="violet"
                    />
                    <StatCard
                        label="Petugas"
                        value={String(stats.petugas)}
                        icon={UserCog}
                        tone="sky"
                    />
                    <StatCard
                        label="Akun Aktif"
                        value={String(stats.active)}
                        icon={UserCog}
                        tone="emerald"
                    />
                </div>

                <SectionCard bodyClassName="p-3">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            filter();
                        }}
                        className="flex flex-col gap-2 sm:flex-row"
                    >
                        <SearchFilter
                            value={search}
                            onChange={setSearch}
                            placeholder="Cari nama, email, NIP, wilayah..."
                            aria-label="Cari pengguna"
                            className="flex-1 sm:max-w-none"
                        />
                        <NativeSelect
                            className="sm:w-40"
                            value={role}
                            onChange={(event) =>
                                setRole(event.target.value)
                            }
                        >
                            <option value="">Semua peran</option>
                            <option value="admin">Super Admin</option>
                            <option value="petugas">Petugas</option>
                        </NativeSelect>
                        <Button type="submit" size="sm">{t('common.search')}</Button>
                    </form>
                </SectionCard>

                <SectionCard
                    title="Daftar Akun"
                    subtitle={`${users.length} akun ditemukan`}
                    icon={<Users className="size-4" />}
                    bodyClassName="p-0"
                >
                    <DataTable
                        columns={columns}
                        rows={users}
                        rowKey={(row) => row.id}
                    />
                </SectionCard>
            </div>
            {dialog}
        </>
    );
}

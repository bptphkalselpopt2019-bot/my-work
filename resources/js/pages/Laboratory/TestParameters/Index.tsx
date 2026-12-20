import { useI18n } from '@/hooks/use-i18n';
import { Head, Link, router } from '@inertiajs/react';
import {
    CircleCheck,
    Download,
    FileText,
    Pencil,
    Plus,
    Search,
    SlidersHorizontal,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import {
    MasterDataReferenceBar,
    type MasterDataLink,
} from '@/components/master-data';
import {
    ActionMenu,
    Button,
    DataTable,
    NativeSelect,
    PageHeader,
    Pagination,
    SearchFilter,
    SectionCard,
    StatCard,
    StatusIndicator,
    useConfirm,
    type Column,
    type Paginator,
} from '@/components/shared';

const INDEX_URL = '/iso-17025/parameter-pengujian';

type Parameter = {
    id: number;
    code: string;
    name: string;
    unit: string | null;
    method: string | null;
    instruction_number: string | null;
    work_form: string | null;
    has_work_form_file: boolean;
    work_form_download_url: string | null;
    is_active: boolean;
    default_analyst_name: string | null;
    test_requests_count: number;
};

type Props = {
    parameters: Paginator<Parameter>;
    filters: { search: string; status: string };
    stats: { total: number; active: number; with_work_form: number };
    masterLinks?: MasterDataLink[];
    canManageMaster?: boolean;
};

export default function TestParameterIndex({
    parameters,
    filters,
    stats,
    masterLinks = [],
    canManageMaster = false,
}: Props) {
    const { t } = useI18n();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const { confirm, dialog } = useConfirm();

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            INDEX_URL,
            { search: search || undefined, status: status || undefined },
            { preserveState: true, replace: true },
        );
    };

    const destroy = async (parameter: Parameter) => {
        const approved = await confirm({
            title: 'Konfirmasi Hapus Parameter',
            message: `Hapus parameter ${parameter.code} — ${parameter.name}? Tindakan ini tidak dapat dibatalkan.`,
            confirmLabel: 'Hapus',
        });

        if (approved) {
            router.delete(`${INDEX_URL}/${parameter.id}`, { preserveScroll: true });
        }
    };

    const columns: Column<Parameter>[] = [
        {
            key: 'code',
            label: 'Kode & Nama',
            render: (row) => (
                <div className="min-w-48">
                    <p className="font-semibold">{row.code}</p>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {row.name}
                    </p>
                    {row.default_analyst_name && (
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            Analis utama: {row.default_analyst_name}
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'spec',
            label: 'Spesifikasi',
            render: (row) => (
                <div className="text-xs text-muted-foreground">
                    <p>Satuan: {row.unit || '-'}</p>
                    <p>Metode: {row.method || '-'}</p>
                    <p>IK: {row.instruction_number || '-'}</p>
                </div>
            ),
        },
        {
            key: 'work_form',
            label: 'Formulir Kerja',
            render: (row) => (
                <div className="text-xs">
                    <p>{row.work_form || '-'}</p>
                    {row.work_form_download_url && (
                        <Button asChild size="sm" variant="ghost" className="h-7">
                            <a href={row.work_form_download_url}>
                                <Download className="size-3.5" /> Unduh PDF
                            </a>
                        </Button>
                    )}
                </div>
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
            key: 'usage',
            label: 'Digunakan',
            render: (row) => (
                <span className="text-xs">
                    {row.test_requests_count} permohonan
                </span>
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            className: 'text-right',
            headerClassName: 'text-right',
            render: (row) => (
                <ActionMenu
                    label="Aksi Parameter"
                    items={[
                        {
                            key: 'edit',
                            label: 'Ubah',
                            icon: <Pencil className="size-4" />,
                            href: `${INDEX_URL}/${row.id}/edit`,
                        },
                        {
                            key: 'delete',
                            label: 'Hapus',
                            icon: <Trash2 className="size-4" />,
                            destructive: true,
                            disabled: row.test_requests_count > 0,
                            onSelect: () => void destroy(row),
                        },
                    ]}
                />
            ),
        },
    ];

    return (
        <>
            <Head title="Parameter Pengujian ISO/IEC 17025" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Manajemen Pengujian"
                    title="Parameter Pengujian"
                    description="Kelola parameter uji aktif beserta satuan, metode, nomor IK, dan formulir kerja yang dapat dipilih saat membuat permohonan."
                    actions={
                        <Button asChild size="sm">
                            <Link href={`${INDEX_URL}/tambah`}>
                                <Plus className="size-4" />
                                Tambah Parameter
                            </Link>
                        </Button>
                    }
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <StatCard
                        label="Total Parameter"
                        value={String(stats.total)}
                        icon={SlidersHorizontal}
                        tone="emerald"
                    />
                    <StatCard
                        label={t('common.active')}
                        value={String(stats.active)}
                        icon={CircleCheck}
                        tone="emerald"
                    />
                    <StatCard
                        label="Berkas Formulir"
                        value={String(stats.with_work_form)}
                        icon={FileText}
                        tone="amber"
                    />
                </div>

                <SectionCard
                    title="Daftar Parameter Pengujian"
                    subtitle={`${parameters.total} parameter tercatat`}
                    bodyClassName="p-0"
                >
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-3 border-b border-border p-4 md:grid-cols-[minmax(220px,1fr)_200px_auto]"
                    >
                        <SearchFilter
                            value={search}
                            onChange={setSearch}
                            placeholder="Cari kode, nama, metode, atau nomor IK..."
                            aria-label="Cari parameter pengujian"
                        />
                        <NativeSelect
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            aria-label="Filter status parameter"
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
                        rows={parameters.data}
                        rowKey={(row) => row.id}
                        empty="Belum ada parameter pengujian."
                    />
                    <Pagination paginator={parameters} />
                </SectionCard>
            </div>
            {dialog}
        </>
    );
}

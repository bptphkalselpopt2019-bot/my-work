import { Head, router } from "@inertiajs/react";
import {
    Activity,
    Archive,
    Boxes,
    CalendarRange,
    Download,
    FileCheck2,
    Filter,
    PackageCheck,
    Printer,
    Search,
    Truck,
} from "lucide-react";
import { useState, type FormEvent } from "react";
import {
    MasterDataReferenceBar,
    type MasterDataLink,
} from "@/components/master-data";
import { DataTable, type Column } from "@/components/sim/data-table";
import { Field, inputClass, NativeSelect } from "@/components/sim/form";
import { PageHeader } from "@/components/sim/page-header";
import { SectionCard } from "@/components/sim/section-card";
import { StatCard } from "@/components/sim/stat-card";
import { Button } from "@/components/ui/button";
import { LineChart } from "@/components/sim/charts";
import { num } from "@/lib/format";
import { DatePicker } from '@/components/shared';

import { useI18n } from '@/hooks/use-i18n';
type Row = Record<string, string | number | null>;
type Filters = {
    from: string;
    to: string;
    region_id: string;
    inventory_type: string;
    activity_type: string;
    search: string;
};
type Section = { title: string; columns: { key: string; label: string }[] };
type Props = {
    filters: Filters;
    regions: { id: number; level: string; name: string }[];
    inventoryTypes: Record<string, string>;
    activityTypes: string[];
    summary: Record<string, number>;
    sections: Record<string, Row[]>;
    masterLinks?: MasterDataLink[];
    canManageMaster?: boolean;
};

const sectionDefinitions: Section[] = [
    {
        title: "Stok Saat Ini",
        columns: [
            { key: "code", label: "Kode" },
            { key: "product", label: "Barang" },
            { key: "type", label: "Jenis" },
            { key: "batch", label: "Batch" },
            { key: "quantity", label: "Sisa" },
            { key: "unit", label: "Satuan" },
            { key: "location", label: "Lokasi" },
        ],
    },
    {
        title: "Transaksi Stok",
        columns: [
            { key: "number", label: "Nomor" },
            { key: "date", label: "Tanggal" },
            { key: "type", label: "Jenis" },
            { key: "items", label: "Barang dan Batch" },
            { key: "quantity", label: "Jumlah" },
            { key: "notes", label: "Catatan" },
        ],
    },
    {
        title: "Tren Stok Masuk/Keluar",
        columns: [
            { key: "period", label: "Bulan" },
            { key: "unit", label: "Satuan" },
            { key: "incoming_quantity", label: "Masuk" },
            { key: "outgoing_quantity", label: "Keluar" },
        ],
    },
    {
        title: "Permohonan",
        columns: [
            { key: "number", label: "Nomor" },
            { key: "date", label: "Tanggal" },
            { key: "applicant", label: "Pemohon" },
            { key: "region", label: "Wilayah" },
            { key: "commodity", label: "Komoditas" },
            { key: "opt_dpi", label: "OPT/DPI" },
            { key: "status", label: "Status" },
        ],
    },
    {
        title: "Distribusi Bantuan",
        columns: [
            { key: "number", label: "Nomor" },
            { key: "date", label: "Tanggal" },
            { key: "recipient", label: "Penerima" },
            { key: "location", label: "Lokasi" },
            { key: "quantity", label: "Jumlah" },
            { key: "officer", label: "Petugas" },
            { key: "status", label: "Status" },
        ],
    },
    {
        title: "Distribusi per Wilayah/Periode",
        columns: [
            { key: "period", label: "Bulan" },
            { key: "region", label: "Wilayah" },
            { key: "unit", label: "Satuan" },
            { key: "quantity", label: "Jumlah" },
        ],
    },
    {
        title: "Inventaris Aset",
        columns: [
            { key: "code", label: "Kode" },
            { key: "name", label: "Aset" },
            { key: "type", label: "Jenis" },
            { key: "quantity", label: "Jumlah" },
            { key: "damaged", label: "Rusak" },
            { key: "available", label: "Tersedia" },
            { key: "condition", label: "Kondisi" },
            { key: "location", label: "Lokasi" },
            { key: "status", label: "Status" },
        ],
    },
    {
        title: "Peminjaman Aset",
        columns: [
            { key: "asset", label: "Aset" },
            { key: "borrower", label: "Peminjam" },
            { key: "purpose", label: "Tujuan" },
            { key: "quantity", label: "Jumlah" },
            { key: "returned", label: "Kembali" },
            { key: "borrowed_on", label: "Tanggal Pinjam" },
            { key: "due_on", label: "Tenggat" },
            { key: "status", label: "Status" },
        ],
    },
    {
        title: "Kegiatan Pengendalian OPT/DPI",
        columns: [
            { key: "date", label: "Tanggal" },
            { key: "activity", label: "Kegiatan" },
            { key: "opt_dpi", label: "OPT/DPI" },
            { key: "commodity", label: "Komoditas" },
            { key: "region", label: "Wilayah" },
            { key: "affected_area", label: "Luas Sasaran" },
            { key: "handled_area", label: "Luas Dikendalikan" },
            { key: "methods", label: "Metode" },
            { key: "materials", label: "Bahan dari Stok" },
        ],
    },
    {
        title: "Tren Luas Sasaran dan Tertangani",
        columns: [
            { key: "period", label: "Bulan" },
            { key: "affected_area", label: "Luas Sasaran (ha)" },
            { key: "handled_area", label: "Luas Tertangani (ha)" },
        ],
    },
];

const statIcons = [
    Archive,
    Boxes,
    CalendarRange,
    FileCheck2,
    Truck,
    PackageCheck,
    Activity,
    Activity,
];

export default function BrigadeSummary({
    filters,
    regions,
    inventoryTypes,
    activityTypes,
    summary,
    sections,
    masterLinks = [],
    canManageMaster = false,
}: Props) {
    const { t } = useI18n();
    const [state, setState] = useState(filters);
    const stockTrend = sections["Tren Stok Masuk/Keluar"] ?? [];
    const stockUnits = [...new Set(stockTrend.map((row) => String(row.unit)))];
    const activityTrend = sections["Tren Luas Sasaran dan Tertangani"] ?? [];
    const clean = (values: Filters) =>
        Object.fromEntries(Object.entries(values).filter(([, value]) => value !== "")) as Record<
            string,
            string
        >;
    const query = new URLSearchParams(clean(state)).toString();
    const apply = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get("/rekap-brigade", clean(state), {
            preserveState: true,
            replace: true,
        });
    };

    return (
        <>
            <Head title="Rekapitulasi dan Evaluasi Brigade" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Analitik Operasional"
                    title="Rekapitulasi dan Evaluasi Brigade"
                    description="Ringkasan bersumber dari transaksi stok, permohonan, penyaluran, inventaris, peminjaman, dan dokumentasi kegiatan."
                    actions={
                        <>
                            <Button asChild variant="outline" className="gap-2">
                                <a href={`/rekap-brigade/ekspor?${query}`}>
                                    <Download className="size-4" /> Excel
                                </a>
                            </Button>
                            <Button asChild variant="outline" className="gap-2">
                                <a
                                    href={`/rekap-brigade/cetak?${query}`}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer className="size-4" /> Cetak / PDF
                                </a>
                            </Button>
                        </>
                    }
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                <SectionCard
                    title="Filter Rekap"
                    subtitle="Periode membatasi seluruh transaksi dan kegiatan; wilayah dan jenis barang menyaring data terkait."
                    icon={<Filter className="size-4" />}
                >
                    <form onSubmit={apply} className="grid gap-3 md:grid-cols-2 xl:grid-cols-6">
                        <Field label="Dari tanggal">
                            <DatePicker
                                className={inputClass}
                                
                                value={state.from}
                                onChange={(event) =>
                                    setState({ ...state, from: event.target.value })
                                }
                            />
                        </Field>
                        <Field label="Sampai tanggal">
                            <DatePicker
                                className={inputClass}
                                
                                value={state.to}
                                min={state.from}
                                onChange={(event) => setState({ ...state, to: event.target.value })}
                            />
                        </Field>
                        <Field label="Wilayah">
                            <NativeSelect
                                value={state.region_id}
                                onChange={(event) =>
                                    setState({ ...state, region_id: event.target.value })
                                }
                            >
                                <option value="">{t('common.allRegions')}</option>
                                {regions.map((region) => (
                                    <option key={region.id} value={region.id}>
                                        {region.name} · {region.level}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field label="Jenis barang">
                            <NativeSelect
                                value={state.inventory_type}
                                onChange={(event) =>
                                    setState({ ...state, inventory_type: event.target.value })
                                }
                            >
                                <option value="">{t('common.allTypes')}</option>
                                {Object.entries(inventoryTypes).map(([key, label]) => (
                                    <option key={key} value={key}>
                                        {label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field label="Jenis kegiatan">
                            <NativeSelect
                                value={state.activity_type}
                                onChange={(event) =>
                                    setState({ ...state, activity_type: event.target.value })
                                }
                            >
                                <option value="">{t('common.allActivities')}</option>
                                {activityTypes.map((type) => (
                                    <option key={type}>{type}</option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field label="Pencarian">
                            <div className="relative">
                                <Search className="absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                                <input
                                    className={`${inputClass} pl-8`}
                                    value={state.search}
                                    maxLength={120}
                                    placeholder="Nama, nomor, kode, OPT"
                                    onChange={(event) =>
                                        setState({ ...state, search: event.target.value })
                                    }
                                />
                            </div>
                        </Field>
                        <div className="flex gap-2 xl:col-span-6">
                            <Button type="submit" className="gap-2">
                                <Search className="size-4" /> Terapkan Filter
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    const reset = {
                                        from: "",
                                        to: "",
                                        region_id: "",
                                        inventory_type: "",
                                        activity_type: "",
                                        search: "",
                                    };
                                    setState(reset);
                                    router.get(
                                        "/rekap-brigade",
                                        {},
                                        { preserveState: false, replace: true },
                                    );
                                }}
                            >{t('common.reset')}</Button>
                        </div>
                    </form>
                </SectionCard>

                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    {Object.entries(summary).map(([label, value], index) => {
                        const Icon = statIcons[index % statIcons.length];
                        return (
                            <StatCard key={label} label={label} value={String(value)} icon={Icon} />
                        );
                    })}
                </div>

                <div className="grid gap-4 xl:grid-cols-2">
                    <SectionCard
                        title="Tren Stok Masuk/Keluar"
                        subtitle="Kuantitas bulanan dipisahkan menurut satuan agar tidak menjumlahkan unit yang berbeda."
                    >
                        {stockUnits.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada transaksi stok pada periode ini.
                            </p>
                        ) : (
                            <div className="space-y-6">
                                {stockUnits.map((unit) => {
                                    const monthlyRows = stockTrend.filter(
                                        (row) => row.unit === unit,
                                    );

                                    return (
                                        <div key={unit} className="grid gap-4 sm:grid-cols-2">
                                            <div>
                                                <p className="mb-2 text-xs font-semibold text-muted-foreground">
                                                    Masuk · {unit}
                                                </p>
                                                <LineChart
                                                    data={monthlyRows.map((row) => ({
                                                        label: String(row.period),
                                                        value: Number(row.incoming_quantity ?? 0),
                                                    }))}
                                                    valueFormatter={(value) =>
                                                        `${num(value, 2)} ${unit}`
                                                    }
                                                />
                                            </div>
                                            <div>
                                                <p className="mb-2 text-xs font-semibold text-muted-foreground">
                                                    Keluar · {unit}
                                                </p>
                                                <LineChart
                                                    data={monthlyRows.map((row) => ({
                                                        label: String(row.period),
                                                        value: Number(row.outgoing_quantity ?? 0),
                                                    }))}
                                                    color="#0ea5e9"
                                                    valueFormatter={(value) =>
                                                        `${num(value, 2)} ${unit}`
                                                    }
                                                />
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </SectionCard>
                    <SectionCard
                        title="Luas Sasaran vs. Tertangani"
                        subtitle={`Realisasi periode ini: ${summary["Realisasi luas tertangani (%)"] ?? 0}%`}
                    >
                        {activityTrend.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada kegiatan pada periode ini.
                            </p>
                        ) : (
                            <div className="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <p className="mb-2 text-xs font-semibold text-muted-foreground">
                                        Luas sasaran (ha)
                                    </p>
                                    <LineChart
                                        data={activityTrend.map((row) => ({
                                            label: String(row.period),
                                            value: Number(row.affected_area ?? 0),
                                        }))}
                                        color="#f59e0b"
                                        valueFormatter={(value) => `${num(value, 2)} ha`}
                                    />
                                </div>
                                <div>
                                    <p className="mb-2 text-xs font-semibold text-muted-foreground">
                                        Luas tertangani (ha)
                                    </p>
                                    <LineChart
                                        data={activityTrend.map((row) => ({
                                            label: String(row.period),
                                            value: Number(row.handled_area ?? 0),
                                        }))}
                                        valueFormatter={(value) => `${num(value, 2)} ha`}
                                    />
                                </div>
                            </div>
                        )}
                    </SectionCard>
                </div>

                {sectionDefinitions.map((section) => (
                    <SectionCard
                        key={section.title}
                        title={section.title}
                        subtitle={`${sections[section.title]?.length ?? 0} baris data`}
                    >
                        <DataTable
                            columns={section.columns.map((column): Column<Row> => ({
                                key: column.key,
                                label: column.label,
                                render: (row) => (
                                    <span className="text-xs">{row[column.key] ?? "-"}</span>
                                ),
                            }))}
                            rows={sections[section.title] ?? []}
                            rowKey={(_, index) => `${section.title}-${index}`}
                            empty="Tidak ada data untuk filter yang dipilih."
                        />
                    </SectionCard>
                ))}
                <p className="text-xs text-muted-foreground">
                    Stok masuk/keluar dihitung dari detail ledger dan dipisahkan per satuan.
                    Permohonan terpenuhi adalah permohonan non-draft yang selesai dengan detail
                    penyaluran aktual; distribusi wilayah dihitung dari detail barang tersalur.
                </p>
            </div>
        </>
    );
}

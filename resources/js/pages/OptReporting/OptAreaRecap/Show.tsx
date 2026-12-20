import { Head, router } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { InfoRow } from '@/components/domain';
import { useConfirm } from '@/components/shared';
import { Button } from '@/components/ui/button';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { SummaryRow } from '@/components/sim/form';
import { AREA_FIELD_GROUPS, formatArea } from '@/lib/opt-area';
import type { ShowProps } from '@/types/opt-area';

import { useI18n } from '@/hooks/use-i18n';
export default function OptAreaRecordShow({ record, canManage }: ShowProps) {
    const { t } = useI18n();
    const { confirm, dialog } = useConfirm();

    const deleteRecord = async () => {
        const approved = await confirm({
            title: 'Konfirmasi Hapus Data',
            message: `Hapus data pendataan OPT ${record.kabupaten} · ${record.kecamatan} · ${record.desa} (${record.month_label} ${record.year}, Periode ${record.period})? Tindakan ini tidak dapat dibatalkan.`,
            confirmLabel: 'Hapus',
        });

        if (!approved) {
            return;
        }

        router.delete(`/pendataan-opt/${record.id}`);
    };

    return (
        <>
            <Head title="Detail Pendataan Luas OPT" />
            <div className="mx-auto w-full max-w-7xl space-y-5">
                <PageHeader
                    backHref="/pendataan-opt"
                    backLabel="Kembali ke daftar"
                    eyebrow="Pelaporan POPT"
                    title="Detail Pendataan Luas Serangan OPT"
                    description={`${record.provinsi} · ${record.kabupaten} · ${record.kecamatan} · ${record.desa}`}
                    actions={
                        canManage ? (
                            <>
                                <Button variant="outline" asChild>
                                    <a href={`/pendataan-opt/${record.id}/edit`}>
                                        <Pencil className="size-4" />{t('common.edit')}</a>
                                </Button>
                                <Button variant="destructive" onClick={deleteRecord}>
                                    <Trash2 className="size-4" />{t('common.delete')}</Button>
                            </>
                        ) : null
                    }
                />

                <SectionCard title="Informasi Umum" subtitle="Identitas wilayah dan periode pelaporan.">
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <InfoRow
                            className="rounded-lg border border-border/70 bg-muted/30 px-3 py-2"
                            label="Provinsi"
                            value={record.provinsi ?? '—'}
                        />
                        <InfoRow
                            className="rounded-lg border border-border/70 bg-muted/30 px-3 py-2"
                            label="Kabupaten/Kota"
                            value={record.kabupaten ?? '—'}
                        />
                        <InfoRow
                            className="rounded-lg border border-border/70 bg-muted/30 px-3 py-2"
                            label="Kode Kabupaten"
                            value={record.kode_kabupaten ?? '—'}
                        />
                        <InfoRow
                            className="rounded-lg border border-border/70 bg-muted/30 px-3 py-2"
                            label="Kecamatan"
                            value={record.kecamatan ?? '—'}
                        />
                        <InfoRow
                            className="rounded-lg border border-border/70 bg-muted/30 px-3 py-2"
                            label="Desa"
                            value={record.desa ?? '—'}
                        />
                        <InfoRow
                            className="rounded-lg border border-border/70 bg-muted/30 px-3 py-2"
                            label="Bulan / Tahun"
                            value={`${record.month_label} ${record.year}`}
                        />
                        <InfoRow
                            className="rounded-lg border border-border/70 bg-muted/30 px-3 py-2"
                            label={t('common.period')}
                            value={`Periode ${record.period}`}
                        />
                        <InfoRow
                            className="rounded-lg border border-border/70 bg-muted/30 px-3 py-2"
                            label={t('common.unit')}
                            value={record.area_unit}
                        />
                        <InfoRow
                            className="rounded-lg border border-border/70 bg-muted/30 px-3 py-2"
                            label="Kategori"
                            value={record.category}
                        />
                        <InfoRow
                            className="rounded-lg border border-border/70 bg-muted/30 px-3 py-2"
                            label="Komoditas"
                            value={record.commodity ?? '—'}
                        />
                        <InfoRow
                            className="rounded-lg border border-border/70 bg-muted/30 px-3 py-2"
                            label="Jenis OPT"
                            value={record.opt ?? '—'}
                        />
                    </div>
                </SectionCard>

                <div className="grid gap-5 xl:grid-cols-3">
                    {AREA_FIELD_GROUPS.map((group) => (
                        <SectionCard
                            key={group.key}
                            title={group.title}
                            subtitle={group.description}
                        >
                            <div className="space-y-0.5">
                                {group.fields.map((field) => (
                                    <SummaryRow
                                        key={field.name}
                                        label={field.label}
                                        value={`${formatArea(
                                            record[field.name as keyof typeof record] as number | null,
                                        )} ${record.area_unit}`}
                                    />
                                ))}
                            </div>
                        </SectionCard>
                    ))}
                </div>

                <div className="grid gap-5 lg:grid-cols-2">
                    <SectionCard title="Rekapitulasi Otomatis" subtitle="Dihitung dari kolom luas yang telah diisi.">
                        <SummaryRow
                            label="Luas serangan (LSS)"
                            value={`${formatArea(record.totals.luas_serangan)} ${record.area_unit}`}
                            strong
                        />
                        <SummaryRow
                            label="Luas tambah serangan (LTS)"
                            value={`${formatArea(record.totals.luas_tambah_serangan)} ${record.area_unit}`}
                        />
                        <SummaryRow
                            label="Luas terkendali"
                            value={`${formatArea(record.totals.luas_terkendali)} ${record.area_unit}`}
                        />
                        <SummaryRow
                            label="Luas panen"
                            value={`${formatArea(record.totals.luas_panen)} ${record.area_unit}`}
                        />
                        <SummaryRow
                            label="Luas pengendalian (LP)"
                            value={`${formatArea(record.totals.luas_pengendalian)} ${record.area_unit}`}
                        />
                        <SummaryRow
                            label="Luas kerusakan (Puso)"
                            value={`${formatArea(record.totals.luas_kerusakan)} ${record.area_unit}`}
                        />
                        <SummaryRow
                            label="Luas keadaan akhir (LKS)"
                            value={`${formatArea(record.totals.luas_keadaan_akhir)} ${record.area_unit}`}
                            strong
                        />
                    </SectionCard>
                    <SectionCard title="Audit" subtitle="Catatan pembuat dan perubahan terakhir.">
                        <SummaryRow label="Dibuat oleh" value={record.created_by_name ?? '—'} />
                        <SummaryRow
                            label="Waktu dibuat"
                            value={
                                record.created_at
                                    ? new Date(record.created_at).toLocaleString('id-ID')
                                    : '—'
                            }
                        />
                        <SummaryRow label="Diubah oleh" value={record.updated_by_name ?? '—'} />
                        <SummaryRow
                            label="Waktu diubah"
                            value={
                                record.updated_at
                                    ? new Date(record.updated_at).toLocaleString('id-ID')
                                    : '—'
                            }
                        />
                    </SectionCard>
                </div>
            </div>
            {dialog}
        </>
    );
}

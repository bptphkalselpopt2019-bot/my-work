import { Head, Link, router } from '@inertiajs/react';
import {
    Bug,
    FlaskConical,
    ShieldCheck,
    Wheat,
} from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/sim/empty-state';
import { Field, inputClass, NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { num } from '@/lib/format';
import { useI18n } from '@/hooks/use-i18n';
import type {
    Commodity,
    OptTarget,
    PestisidaOpt,
} from '@/types';

type Props = {
    commodities: Pick<Commodity, 'id' | 'name' | 'code' | 'group_name'>[];
    selectedCommodity: Commodity | null;
    optTargets: (Pick<
        OptTarget,
        'id' | 'name' | 'type' | 'code' | 'symptoms' | 'plant_parts'
    > & {
        verified_products_count?: number;
    })[];
    verifiedPesticides: PestisidaOpt[];
    filters: {
        commodity_id?: number | null;
        opt_target_id?: number | null;
    };
};

const typeTone: Record<string, string> = {
    Hama: 'rendah',
    Penyakit: 'menunggu',
    Gulma: 'aktif',
    Lainnya: 'nonaktif',
};

export default function ReferenceIndex({
    commodities,
    selectedCommodity,
    optTargets,
    verifiedPesticides,
    filters,
}: Props) {
    const { t } = useI18n();
    const [commodityId, setCommodityId] = useState('');

    const navigate = (optTargetId?: number) => {
        const params = new URLSearchParams();

        if (selectedCommodity) {
            params.set('commodity_id', String(selectedCommodity.id));
        }

        if (optTargetId) {
            params.set('opt_target_id', String(optTargetId));
        }

        router.get(
            `/referensi-pengendalian?${params.toString()}`,
            {},
            { preserveState: true, replace: true },
        );
    };

    const goCommodity = () => {
        const id = Number(commodityId);

        if (id > 0) {
            router.get(
                `/referensi-pengendalian?commodity_id=${id}`,
                {},
                { preserveState: true, replace: true },
            );
        }
    };

    return (
        <>
            <Head title="Referensi Pengendalian OPT" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Referensi Teknis"
                    title="Referensi Pengendalian OPT"
                    description="Daftar produk pestisida terverifikasi yang didaftarkan untuk mengendalikan OPT pada komoditas tertentu sesuai label dan no. pendaftaran."
                />

                <SectionCard title="Pilih Komoditas" icon={<Wheat className="size-4" />}>
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            goCommodity();
                        }}
                        className="grid gap-3 md:grid-cols-[minmax(0,1fr)_auto]"
                    >
                        <Field
                            label="Komoditas"
                            hint="Hanya komoditas aktif pada master data yang dapat dipilih."
                        >
                            <NativeSelect
                                value={commodityId}
                                onChange={(event) =>
                                    setCommodityId(event.target.value)
                                }
                            >
                                <option value="">{t('common.selectCommodity')}</option>
                                {commodities.map((commodity) => (
                                    <option
                                        key={commodity.id}
                                        value={commodity.id}
                                    >
                                        {commodity.name}
                                        {commodity.code
                                            ? ` — ${commodity.code}`
                                            : ''}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <div className="flex items-end">
                            <Button type="submit" size="sm">
                                Tampilkan Referensi
                            </Button>
                        </div>
                    </form>

                    {selectedCommodity && (
                        <div className="mt-3 flex flex-wrap gap-2 text-xs">
                            <StatusBadge
                                value={selectedCommodity.group_name ?? ''}
                                label={`Kategori: ${selectedCommodity.group_name ?? 'Tanpa kategori'}`}
                                dot={false}
                            />
                            <span className="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-1 font-medium text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                                {optTargets.length} OPT sasaran
                            </span>
                            <span className="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 font-medium text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                <ShieldCheck className="mr-1 size-3" />
                                {verifiedPesticides.length} relasi produk
                                terverifikasi
                            </span>
                        </div>
                    )}
                </SectionCard>

                {!selectedCommodity ? (
                    <SectionCard>
                        <EmptyState
                            icon={Wheat}
                            title="Pilih komoditas terlebih dahulu"
                            description="Referensi pengendalian disusun per komoditas. Pilih komoditas di atas untuk melihat daftar OPT dan produk terverifikasi."
                        />
                    </SectionCard>
                ) : (
                    <>
                        <SectionCard
                            title={`OPT Sasaran pada ${selectedCommodity.name}`}
                            subtitle="Pilih OPT untuk memfilter daftar produk di bawah."
                            icon={<Bug className="size-4" />}
                            bodyClassName="p-0"
                        >
                            <div className="flex flex-wrap gap-2 p-4">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant={
                                        !filters.opt_target_id
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() => navigate()}
                                >{t('common.allOpt')}</Button>
                                {optTargets.map((target) => (
                                    <Button
                                        key={target.id}
                                        type="button"
                                        size="sm"
                                        variant={
                                            String(
                                                filters.opt_target_id ?? '',
                                            ) === String(target.id)
                                                ? 'default'
                                                : 'outline'
                                        }
                                        onClick={() => navigate(target.id)}
                                    >
                                        <StatusBadge
                                            value={
                                                typeTone[target.type] ??
                                                'nonaktif'
                                            }
                                            label={target.type}
                                            dot={false}
                                        />
                                        {target.name}
                                        <span className="text-[10px] text-muted-foreground">
                                            ({target.verified_products_count ?? 0})
                                        </span>
                                    </Button>
                                ))}
                                {optTargets.length === 0 && (
                                    <p className="text-xs text-muted-foreground">
                                        Belum ada OPT terdaftar pada komoditas
                                        ini. Tambahkan melalui menu{' '}
                                        <Link
                                            className="underline"
                                            href="/opt-sasaran"
                                        >
                                            Daftar OPT
                                        </Link>
                                        .
                                    </p>
                                )}
                            </div>
                        </SectionCard>

                        {verifiedPesticides.length === 0 ? (
                            <SectionCard>
                                <EmptyState
                                    icon={ShieldCheck}
                                    title="Belum tersedia data referensi yang terverifikasi"
                                    description={`Belum ada relasi produk pestisida berstatus terverifikasi untuk ${selectedCommodity.name}${filters.opt_target_id ? ' dan OPT yang dipilih' : ''}. Verifikasi relasi pada detail produk di menu Daftar Pestisida.`}
                                />
                            </SectionCard>
                        ) : (
                            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                {verifiedPesticides.map((relation) => (
                                    <article
                                        key={relation.id}
                                        className="flex flex-col gap-3 rounded-xl border border-border bg-card p-4 shadow-sm"
                                    >
                                        <div className="flex items-start justify-between gap-2">
                                            <div>
                                                <Link
                                                    href={`/pestisida/${relation.pesticide?.id}`}
                                                    className="text-sm font-semibold hover:text-emerald-700"
                                                >
                                                    {relation.pesticide?.trade_name}
                                                </Link>
                                                <p className="text-[11px] text-muted-foreground">
                                                    {relation.pesticide?.code}
                                                    {' • '}
                                                    {relation.pesticide?.category
                                                        ?.name ?? '-'}
                                                </p>
                                            </div>
                                            <StatusBadge
                                                value="aktif"
                                                label="Terverifikasi"
                                            />
                                        </div>

                                        <div className="rounded-lg bg-muted/50 p-2.5 text-[11px]">
                                            <p className="font-semibold">
                                                OPT: {relation.opt_target?.name}
                                                {' '}
                                                <span className="font-normal text-muted-foreground">
                                                    ({relation.opt_target?.type})
                                                </span>
                                            </p>
                                            {relation.pesticide
                                                ?.active_ingredients?.length ? (
                                                <p className="mt-1 text-muted-foreground">
                                                    Bahan aktif:{' '}
                                                    {relation.pesticide.active_ingredients
                                                        .map((ingredient) => ingredient.name)
                                                        .join(' + ')}
                                                </p>
                                            ) : null}
                                        </div>

                                        <div className="grid grid-cols-2 gap-2 text-[11px]">
                                            <div>
                                                <p className="text-muted-foreground">
                                                    Dosis anjuran
                                                </p>
                                                <p className="font-semibold">
                                                    {relation.dose
                                                        ? `${relation.dose} ${relation.dose_unit ?? ''}`
                                                        : '-'}
                                                </p>
                                            </div>
                                            <div>
                                                <p className="text-muted-foreground">
                                                    Cara aplikasi
                                                </p>
                                                <p className="font-semibold">
                                                    {relation.application_method || '-'}
                                                </p>
                                            </div>
                                        </div>

                                        {relation.pesticide?.registration_number && (
                                            <p className="text-[11px] text-muted-foreground">
                                                <FlaskConical className="mr-1 inline size-3" />
                                                No. Pendaftaran:{' '}
                                                {relation.pesticide.registration_number}
                                                {relation.pesticide?.registration_expiry_date
                                                    ? ` • Berlaku s.d. ${relation.pesticide.registration_expiry_date}`
                                                    : ''}
                                            </p>
                                        )}

                                        {relation.pesticide && (
                                            <p className="mt-auto text-[10px] text-muted-foreground">
                                                Stok aktif: {' '}
                                                <span className="font-semibold">
                                                    {num(relation.pesticide.stock_sum ?? 0, 2)}
                                                    {' '}
                                                    {relation.pesticide.unit}
                                                </span>
                                                {relation.verifier
                                                    ? ` • Diverifikasi oleh ${relation.verifier.name}`
                                                    : ''}
                                            </p>
                                        )}
                                    </article>
                                ))}
                            </div>
                        )}
                    </>
                )}
            </div>
        </>
    );
}

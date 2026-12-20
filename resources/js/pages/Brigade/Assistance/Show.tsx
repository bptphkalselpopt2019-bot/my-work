import { Head } from '@inertiajs/react';
import { BastDetail } from '@/components/sim/bast-detail';
import { PageHeader } from '@/components/sim/page-header';
import { date } from '@/lib/format';
import type { BastDocument } from '@/types';

type Props = {
    bast: BastDocument;
    canUpload: boolean;
};

export default function AssistanceShow({ bast, canUpload }: Props) {
    return (
        <>
            <Head title={`Bantuan ${bast.number}`} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Riwayat Bantuan"
                    title={bast.number}
                    description={`Bantuan untuk permohonan ${bast.request?.number ?? '-'} tanggal ${date(bast.date)}.`}
                    backHref="/riwayat-bantuan"
                    backLabel="Kembali ke riwayat bantuan"
                />

                <BastDetail bast={bast} canUpload={canUpload} />
            </div>
        </>
    );
}

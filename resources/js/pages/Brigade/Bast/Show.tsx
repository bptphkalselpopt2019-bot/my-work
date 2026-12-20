import { Head } from '@inertiajs/react';
import { BastDetail } from '@/components/sim/bast-detail';
import { PageHeader } from '@/components/sim/page-header';
import { date } from '@/lib/format';
import type { BastDocument } from '@/types';

type Props = {
    bast: BastDocument;
    canUpload: boolean;
    canVerify: boolean;
};

export default function BastShow({ bast, canUpload, canVerify }: Props) {
    return (
        <>
            <Head title={`BAST ${bast.number}`} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Dokumen BAST"
                    title={bast.number}
                    description={`Berita Acara Serah Terima tanggal ${date(bast.date)} untuk permohonan ${bast.request?.number ?? '-'}.`}
                    backHref="/bast"
                    backLabel="Kembali ke daftar BAST"
                />

                <BastDetail bast={bast} canUpload={canUpload} canVerify={canVerify} />
            </div>
        </>
    );
}

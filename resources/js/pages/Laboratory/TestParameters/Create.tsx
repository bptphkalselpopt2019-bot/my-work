import { Head } from '@inertiajs/react';
import {
    MasterDataReferenceBar,
    type MasterDataLink,
} from '@/components/master-data';
import { PageHeader } from '@/components/sim/page-header';
import { ParameterForm, type Analyst } from '@/components/forms/ParameterForm';

const INDEX_URL = '/iso-17025/parameter-pengujian';

export default function TestParameterCreate({
    analysts,
    masterLinks = [],
    canManageMaster = false,
}: {
    analysts: Analyst[];
    masterLinks?: MasterDataLink[];
    canManageMaster?: boolean;
}) {
    return (
        <>
            <Head title="Tambah Parameter Pengujian - SIM-BPT" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    backHref={INDEX_URL}
                    backLabel="Daftar Parameter Pengujian"
                    eyebrow="Manajemen Pengujian"
                    title="Tambah Parameter Pengujian"
                    description="Daftarkan parameter uji beserta satuan, metode, nomor IK, dan formulir kerja yang dapat dipilih saat membuat permohonan."
                />

                <MasterDataReferenceBar
                    links={masterLinks}
                    canManage={canManageMaster}
                />

                <ParameterForm
                    analysts={analysts}
                    submitUrl={INDEX_URL}
                    method="post"
                    submitLabel="Tambah Parameter"
                    cancelHref={INDEX_URL}
                />
            </div>
        </>
    );
}

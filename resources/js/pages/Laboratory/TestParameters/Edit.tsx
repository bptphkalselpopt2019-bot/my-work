import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/sim/page-header';
import {
    ParameterForm,
    type Analyst,
    type ParameterValues,
} from '@/components/forms/ParameterForm';

const INDEX_URL = '/iso-17025/parameter-pengujian';

export default function TestParameterEdit({
    parameter,
    analysts,
}: {
    parameter: ParameterValues;
    analysts: Analyst[];
}) {
    return (
        <>
            <Head title={`Edit Parameter ${parameter.code} - SIM-BPT`} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    backHref={INDEX_URL}
                    backLabel="Daftar Parameter Pengujian"
                    eyebrow="Manajemen Pengujian"
                    title={`Edit Parameter ${parameter.code}`}
                    description="Perbarui spesifikasi parameter uji. Perubahan tidak menghapus arsip dan riwayat yang sudah tercatat."
                />

                <ParameterForm
                    analysts={analysts}
                    parameter={parameter}
                    submitUrl={`${INDEX_URL}/${parameter.id}`}
                    method="put"
                    submitLabel="Simpan Perubahan"
                    cancelHref={INDEX_URL}
                />
            </div>
        </>
    );
}

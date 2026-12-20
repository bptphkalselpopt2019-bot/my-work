import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ClipboardCheck, Pencil, PackageOpen } from 'lucide-react';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { Button } from '@/components/ui/button';
import { date } from '@/lib/format';

type Sample = {
    id: number;
    sample_code: string;
    sample_name: string;
    sample_type: string | null;
    sample_condition: string | null;
    sample_count: number;
    commodity: string | null;
    sampling_location: string;
};
type TestRequest = {
    id: number;
    request_number: string;
    customer_name: string;
    customer_contact: string | null;
    customer_address: string | null;
    received_on: string | null;
    received_by_name: string | null;
    status: string;
    status_label: string;
    test_method: string;
    test_parameters: string | null;
    can_edit: boolean;
    url: string;
};
type Event = {
    id: number;
    stage: string;
    action: string;
    description: string | null;
    user_name: string | null;
    personnel_name: string | null;
    created_at: string | null;
};

export default function SampleShow({
    sample,
    testRequest,
    events,
}: {
    sample: Sample;
    testRequest: TestRequest;
    events: Event[];
}) {
    const details = [
        ['Jenis sampel', sample.sample_type],
        ['Kondisi sampel', sample.sample_condition],
        ['Komoditas', sample.commodity],
        ['Jumlah unit', String(sample.sample_count)],
        ['Lokasi pengambilan', sample.sampling_location],
        ['Tanggal penerimaan', date(testRequest.received_on)],
        ['Penanggung jawab penerimaan', testRequest.received_by_name],
        ['Metode pengujian', testRequest.test_method],
        ['Parameter pengujian', testRequest.test_parameters],
    ] as const;

    return (
        <>
            <Head title={`Sampel ${sample.sample_code}`} />
            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pengelolaan Sampel"
                    title={sample.sample_code}
                    description={sample.sample_name}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="sm" variant="outline">
                                <Link href="/iso-17025/sampel">
                                    <ArrowLeft className="size-4" /> Daftar
                                    Sampel
                                </Link>
                            </Button>
                            {testRequest.can_edit && (
                                <Button asChild size="sm">
                                    <Link
                                        href={`/iso-17025/sampel/${sample.id}/edit`}
                                    >
                                        <Pencil className="size-4" /> Edit
                                        Sampel
                                    </Link>
                                </Button>
                            )}
                        </div>
                    }
                />
                <SectionCard
                    title="Data Sampel"
                    subtitle="Data pemohon dan proses pengujian mengikuti permohonan yang menaungi sampel."
                    actions={
                        <StatusBadge
                            value={testRequest.status}
                            label={testRequest.status_label}
                        />
                    }
                    icon={<PackageOpen className="size-4" />}
                >
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {details.map(([label, value]) => (
                            <div key={label}>
                                <p className="text-xs text-muted-foreground">
                                    {label}
                                </p>
                                <p className="mt-1 text-sm font-medium whitespace-pre-wrap">
                                    {value || '—'}
                                </p>
                            </div>
                        ))}
                    </div>
                </SectionCard>
                <SectionCard
                    title="Identitas Pemohon dan Permohonan"
                    subtitle={testRequest.request_number}
                    actions={
                        <Button asChild size="sm" variant="outline">
                            <Link href={testRequest.url}>
                                <ClipboardCheck className="size-4" /> Alur
                                Pengujian
                            </Link>
                        </Button>
                    }
                >
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Nama pemohon
                            </p>
                            <p className="mt-1 text-sm font-medium">
                                {testRequest.customer_name}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Kontak pemohon
                            </p>
                            <p className="mt-1 text-sm font-medium">
                                {testRequest.customer_contact || '—'}
                            </p>
                        </div>
                        <div className="sm:col-span-2 lg:col-span-3">
                            <p className="text-xs text-muted-foreground">
                                Alamat pemohon
                            </p>
                            <p className="mt-1 text-sm font-medium whitespace-pre-wrap">
                                {testRequest.customer_address || '—'}
                            </p>
                        </div>
                    </div>
                </SectionCard>
                <SectionCard
                    title="Riwayat Sampel dan Pengujian"
                    subtitle={`${events.length} aktivitas pada permohonan; riwayat berlaku untuk sampel-sampel di dalamnya.`}
                >
                    {events.length ? (
                        <ol className="space-y-4">
                            {events.map((event) => (
                                <li
                                    key={event.id}
                                    className="border-l-2 border-emerald-200 pl-4"
                                >
                                    <p className="text-sm font-medium">
                                        {event.action}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {date(event.created_at)} ·{' '}
                                        {event.personnel_name ||
                                            event.user_name ||
                                            'Sistem'}
                                        {event.description
                                            ? ` · ${event.description}`
                                            : ''}
                                    </p>
                                </li>
                            ))}
                        </ol>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Belum ada riwayat proses.
                        </p>
                    )}
                </SectionCard>
            </div>
        </>
    );
}

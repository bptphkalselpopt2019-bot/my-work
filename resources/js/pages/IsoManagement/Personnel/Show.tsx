import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowDownToLine, ArrowLeft, GraduationCap, Plus, ShieldCheck, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { Field, inputClass, NativeTextarea } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { StatusBadge } from '@/components/sim/status-badge';
import { DatePicker, FileUpload } from '@/components/shared';
import { InfoRow } from '@/components/domain';
import { Button } from '@/components/ui/button';
import { date } from '@/lib/format';

type Training = {
    id: number; title: string; provider: string | null; started_on: string | null;
    completed_on: string | null; certificate_number: string | null; has_certificate: boolean;
    certificate_url: string | null; notes: string | null;
};
type Equipment = { id: number; code: string; name: string; status: string; status_label: string };
type Personnel = {
    id: number; user_id: number | null; name: string; employee_number: string | null; email: string | null;
    phone: string | null; position: string; position_label: string; responsibilities: string | null;
    education: string | null; joined_on: string | null; is_active: boolean; notes: string | null;
    trainings: Training[]; equipment: Equipment[];
};
type TrainingForm = {
    title: string; provider: string; started_on: string; completed_on: string;
    certificate_number: string; notes: string; certificate: File | null;
};

export default function PersonnelShow({
    personnel,
    canManageAccounts,
}: {
    personnel: Personnel;
    canManageAccounts: boolean;
}) {
    const { data, setData, post, processing, errors, reset } = useForm<TrainingForm>({
        title: '', provider: '', started_on: new Date().toISOString().slice(0, 10),
        completed_on: '', certificate_number: '', notes: '', certificate: null,
    });
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post(`/iso-17025/personil/${personnel.id}/pelatihan`, {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => reset('title', 'provider', 'completed_on', 'certificate_number', 'notes', 'certificate'),
        });
    };
    return <>
        <Head title={`Personil ${personnel.name}`} />
        <div className="flex flex-col gap-5 p-4 md:p-6">
            <PageHeader eyebrow="Daftar Personil" title={personnel.name} description={`${personnel.position_label} · ${personnel.employee_number || 'Tanpa NIP'}`} actions={<><Button asChild size="sm" variant="outline"><Link href="/iso-17025/personil"><ArrowLeft className="size-4" /> Kembali ke Daftar</Link></Button>{canManageAccounts && personnel.user_id && <Button asChild size="sm" variant="outline"><Link href={`/pengguna/${personnel.user_id}/edit`}><ShieldCheck className="size-4" /> Akun & Grup Akses</Link></Button>}</>} />
            <SectionCard title="Identitas dan Tanggung Jawab" actions={<StatusBadge value={personnel.is_active ? 'aktif' : 'nonaktif'} label={personnel.is_active ? 'Aktif' : 'Nonaktif'} />}>
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <InfoRow key="Jabatan" label="Jabatan" value={personnel.position_label || '—'} />
                    <InfoRow key="NIP" label="NIP / Nomor Pegawai" value={personnel.employee_number || '—'} />
                    <InfoRow key="Email" label="Email" value={personnel.email || '—'} />
                    <InfoRow key="Telepon" label="Telepon" value={personnel.phone || '—'} />
                    <InfoRow key="Pendidikan" label="Pendidikan" value={personnel.education || '—'} />
                    <InfoRow key="Bergabung" label="Tanggal Bergabung" value={date(personnel.joined_on)} />
                    <InfoRow key="Tanggung Jawab" label="Tanggung Jawab" value={personnel.responsibilities || '—'} />
                    <InfoRow key="Catatan" label="Catatan" value={personnel.notes || '—'} />
                </div>
            </SectionCard>
            <SectionCard title="Tambah Riwayat Pelatihan" subtitle="Simpan rekam kompetensi beserta sertifikat jika tersedia.">
                <form onSubmit={submit} className="grid gap-4 md:grid-cols-2">
                    <Field label="Nama Pelatihan" required error={errors.title}><input className={inputClass} value={data.title} onChange={(event) => setData('title', event.target.value)} /></Field>
                    <Field label="Penyelenggara" error={errors.provider}><input className={inputClass} value={data.provider} onChange={(event) => setData('provider', event.target.value)} /></Field>
                    <Field label="Tanggal Mulai" required error={errors.started_on}><DatePicker value={data.started_on} onChange={(event) => setData('started_on', event.target.value)} /></Field>
                    <Field label="Tanggal Selesai" error={errors.completed_on}><DatePicker value={data.completed_on} onChange={(event) => setData('completed_on', event.target.value)} /></Field>
                    <Field label="Nomor Sertifikat" error={errors.certificate_number}><input className={inputClass} value={data.certificate_number} onChange={(event) => setData('certificate_number', event.target.value)} /></Field>
                    <Field label="File Sertifikat (PDF/JPG/PNG)" error={errors.certificate}><FileUpload accept=".pdf,.jpg,.jpeg,.png" label="Pilih berkas sertifikat" hint="PDF, JPG, atau PNG" selectedName={data.certificate?.name} onClear={() => setData('certificate', null)} onChange={(event) => setData('certificate', event.target.files?.[0] ?? null)} /></Field>
                    <Field label="Catatan" error={errors.notes} className="md:col-span-2"><NativeTextarea rows={2} value={data.notes} onChange={(event) => setData('notes', event.target.value)} /></Field>
                    <div className="md:col-span-2"><Button disabled={processing}><Plus className="size-4" /> Simpan Pelatihan</Button></div>
                </form>
            </SectionCard>
            <SectionCard title="Riwayat Pelatihan" subtitle={`${personnel.trainings.length} pelatihan tercatat`}>
                {personnel.trainings.length === 0 ? <p className="text-sm text-muted-foreground">Belum ada riwayat pelatihan.</p> : <div className="space-y-3">{personnel.trainings.map((training) => <article key={training.id} className="flex flex-col gap-3 rounded-lg border p-4 sm:flex-row sm:items-start sm:justify-between"><div className="flex gap-3"><GraduationCap className="mt-0.5 size-5 shrink-0 text-emerald-700" /><div><h3 className="text-sm font-semibold">{training.title}</h3><p className="mt-1 text-xs text-muted-foreground">{training.provider || 'Penyelenggara tidak dicatat'} · {date(training.started_on)}{training.completed_on ? ` – ${date(training.completed_on)}` : ''}</p>{training.certificate_number && <p className="mt-1 text-xs">Sertifikat: {training.certificate_number}</p>}{training.notes && <p className="mt-2 whitespace-pre-wrap text-sm">{training.notes}</p>}</div></div><div className="flex gap-2">{training.certificate_url && <Button asChild variant="outline" size="sm"><a href={training.certificate_url}><ArrowDownToLine className="size-4" /> Sertifikat</a></Button>}<Button type="button" variant="ghost" size="icon" title="Hapus pelatihan" onClick={() => router.delete(`/iso-17025/personil/pelatihan/${training.id}`, { preserveScroll: true })}><Trash2 className="size-4" /><span className="sr-only">Hapus {training.title}</span></Button></div></article>)}</div>}
            </SectionCard>
            <SectionCard title="Peralatan yang Menjadi Tanggung Jawab" subtitle={`${personnel.equipment.length} peralatan`}>
                {personnel.equipment.length === 0 ? <p className="text-sm text-muted-foreground">Belum ada peralatan yang ditetapkan.</p> : <div className="divide-y">{personnel.equipment.map((equipment) => <Link key={equipment.id} href={`/iso-17025/peralatan/${equipment.id}`} className="flex items-center justify-between gap-3 py-3 text-sm hover:text-emerald-700"><span className="font-medium">{equipment.name}<span className="ml-2 font-mono text-xs text-muted-foreground">{equipment.code}</span></span><StatusBadge value={equipment.status} label={equipment.status_label} /></Link>)}</div>}
            </SectionCard>
        </div>
    </>;
}

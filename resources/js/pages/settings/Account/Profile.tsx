import { Form, Head, usePage } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import { FormField, PageHeader, SectionCard } from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';

type PageProps = {
    auth: Auth;
};

export default function Profile() {
    const { auth } = usePage<PageProps>().props;
    const user = auth.user;

    return (
        <>
            <Head title="Profil Saya" />

            <div className="space-y-6">
                <PageHeader
                    title="Profil Saya"
                    description="Perbarui identitas, kontak, dan wilayah kerja akun Anda."
                />

                <div className="grid gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-xs sm:grid-cols-3 dark:border-emerald-900 dark:bg-emerald-950/40">
                    <div>
                        <p className="text-[10px] font-semibold tracking-wide text-emerald-700 uppercase dark:text-emerald-400">
                            Peran Akun
                        </p>
                        <p className="mt-1 font-semibold text-emerald-900 dark:text-emerald-200">
                            {user.role === 'admin' ? 'Super Admin' : 'Petugas'}
                        </p>
                    </div>
                    <div>
                        <p className="text-[10px] font-semibold tracking-wide text-emerald-700 uppercase dark:text-emerald-400">
                            Status Akun
                        </p>
                        <p className="mt-1 font-semibold text-emerald-900 dark:text-emerald-200">
                            {user.is_active === false ? 'Nonaktif' : 'Aktif'}
                        </p>
                    </div>
                    <div>
                        <p className="text-[10px] font-semibold tracking-wide text-emerald-700 uppercase dark:text-emerald-400">
                            Email
                        </p>
                        <p className="mt-1 break-all font-semibold text-emerald-900 dark:text-emerald-200">
                            {user.email}
                        </p>
                    </div>
                </div>

                <SectionCard
                    title="Informasi Akun"
                    subtitle="Data identitas dan wilayah kerja yang digunakan di seluruh aplikasi."
                >
                    <Form
                        {...ProfileController.update.form()}
                        options={{
                            preserveScroll: true,
                        }}
                        className="space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <FormField
                                        label="Nama Lengkap"
                                        htmlFor="name"
                                        required
                                        error={errors.name}
                                    >
                                        <Input
                                            id="name"
                                            className="mt-1 block w-full"
                                            defaultValue={user.name}
                                            name="name"
                                            required
                                            autoComplete="name"
                                            placeholder="Nama lengkap"
                                        />
                                    </FormField>

                                    <FormField
                                        label="Alamat Email"
                                        htmlFor="email"
                                        required
                                        error={errors.email}
                                    >
                                        <Input
                                            id="email"
                                            type="email"
                                            className="mt-1 block w-full"
                                            defaultValue={user.email}
                                            name="email"
                                            required
                                            autoComplete="username"
                                            placeholder="Alamat email"
                                        />
                                    </FormField>

                                    <FormField
                                        label="NIP"
                                        htmlFor="nip"
                                        error={errors.nip}
                                    >
                                        <Input
                                            id="nip"
                                            className="mt-1 block w-full"
                                            defaultValue={user.nip ?? ''}
                                            name="nip"
                                            placeholder="Nomor induk pegawai"
                                        />
                                    </FormField>

                                    <FormField
                                        label="Telepon"
                                        htmlFor="phone"
                                        error={errors.phone}
                                    >
                                        <Input
                                            id="phone"
                                            className="mt-1 block w-full"
                                            defaultValue={user.phone ?? ''}
                                            name="phone"
                                            placeholder="Nomor telepon"
                                        />
                                    </FormField>

                                    <FormField
                                        label="Kabupaten"
                                        htmlFor="kabupaten"
                                        error={errors.kabupaten}
                                    >
                                        <Input
                                            id="kabupaten"
                                            className="mt-1 block w-full"
                                            defaultValue={user.kabupaten ?? ''}
                                            name="kabupaten"
                                            placeholder="Kabupaten"
                                        />
                                    </FormField>

                                    <FormField
                                        label="Kecamatan"
                                        htmlFor="kecamatan"
                                        error={errors.kecamatan}
                                    >
                                        <Input
                                            id="kecamatan"
                                            className="mt-1 block w-full"
                                            defaultValue={user.kecamatan ?? ''}
                                            name="kecamatan"
                                            placeholder="Kecamatan"
                                        />
                                    </FormField>

                                    <FormField
                                        label="Desa"
                                        htmlFor="desa"
                                        error={errors.desa}
                                    >
                                        <Input
                                            id="desa"
                                            className="mt-1 block w-full"
                                            defaultValue={user.desa ?? ''}
                                            name="desa"
                                            placeholder="Desa"
                                        />
                                    </FormField>

                                    <FormField
                                        label="Kelompok Tani"
                                        htmlFor="kelompok_tani"
                                        error={errors.kelompok_tani}
                                    >
                                        <Input
                                            id="kelompok_tani"
                                            className="mt-1 block w-full"
                                            defaultValue={user.kelompok_tani ?? ''}
                                            name="kelompok_tani"
                                            placeholder="Kelompok tani"
                                        />
                                    </FormField>
                                </div>

                                <div className="flex items-center gap-4">
                                    <Button
                                        disabled={processing}
                                        data-test="update-profile-button"
                                    >
                                        Simpan Perubahan
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </SectionCard>
            </div>
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profil Saya',
            href: edit(),
        },
    ],
};

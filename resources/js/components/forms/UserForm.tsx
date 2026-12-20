import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save, UserCog } from 'lucide-react';
import type { FormEvent } from 'react';
import { Field, inputClass, NativeSelect } from '@/components/sim/form';
import { PageHeader } from '@/components/sim/page-header';
import { SectionCard } from '@/components/sim/section-card';
import { Button } from '@/components/ui/button';
import type { SimpleUser, UserAuthorizationData } from '@/types';

type FormData = {
    name: string;
    email: string;
    password: string;
    role: 'admin' | 'petugas';
    access_modules: string[];
    nip: string;
    phone: string;
    kabupaten: string;
    kecamatan: string;
    desa: string;
    kelompok_tani: string;
    is_active: boolean;
    can_verify_reports: boolean;
    rbac_role_ids: number[];
    rbac_scope: {
        scope_type: string;
        region_id: number | '';
        work_unit_id: number | '';
        include_descendants: boolean;
    };
    rbac_work_unit_ids: number[];
};

type Props = {
    user?: SimpleUser;
    accessModules: Record<string, string>;
    rbac?: UserAuthorizationData;
};

const defaultModules = ['brigade', 'reporting'];
const nonAssignableModules = new Set(['master_data']);
const regionScopeTypes = ['provinsi', 'kabupaten', 'kecamatan', 'desa'];
const scopeTypeLabels: Record<string, string> = {
    national: 'Nasional',
    provinsi: 'Provinsi',
    kabupaten: 'Kabupaten/Kota',
    kecamatan: 'Kecamatan',
    desa: 'Desa/Kelurahan',
    work_unit: 'Unit Kerja',
};

export function UserForm({ user, accessModules, rbac }: Props) {
    const editing = Boolean(user);
    const selectableModules = Object.entries(accessModules).filter(
        ([value]) => !nonAssignableModules.has(value),
    );
    const initialModules = (user?.access_modules ?? defaultModules).filter(
        (module) => !nonAssignableModules.has(module),
    );
    const { data, setData, post, put, processing, errors } = useForm<FormData>({
        name: user?.name ?? '',
        email: user?.email ?? '',
        password: '',
        role: user?.role ?? 'petugas',
        access_modules: initialModules,
        nip: user?.nip ?? '',
        phone: user?.phone ?? '',
        kabupaten: user?.kabupaten ?? '',
        kecamatan: user?.kecamatan ?? '',
        desa: user?.desa ?? '',
        kelompok_tani: user?.kelompok_tani ?? '',
        is_active: user?.is_active ?? true,
        can_verify_reports: user?.can_verify_reports ?? false,
        rbac_role_ids: rbac?.assigned_role_ids ?? [],
        rbac_scope: {
            scope_type: '',
            region_id: '',
            work_unit_id: '',
            include_descendants: true,
        },
        rbac_work_unit_ids: rbac?.assigned_work_unit_ids ?? [],
    });

    const authorizationErrors = errors as Record<string, string | undefined>;
    const regionOptions =
        rbac?.regions.filter((region) =>
            regionScopeTypes.includes(data.rbac_scope.scope_type),
        ) ?? [];
    const activeScopes = (rbac?.scopes ?? []).filter((scope) => scope.is_active);

    const scopeLabel = (
        scope: UserAuthorizationData['scopes'][number],
    ): string => {
        if (scope.work_unit) {
            return `Unit kerja: ${scope.work_unit.name}`;
        }
        if (scope.region) {
            const level = scopeTypeLabels[scope.scope_type] ?? scope.scope_type;
            return `${level}: ${scope.region.name}`;
        }
        return scopeTypeLabels[scope.scope_type] ?? scope.scope_type;
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const options = { preserveScroll: true };

        if (user) {
            put(`/pengguna/${user.id}`, options);
        } else {
            post('/pengguna', options);
        }
    };

    return (
        <>
            <Head
                title={editing ? `Ubah Akun ${user?.name}` : 'Tambah Pengguna'}
            />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Master Data · Pengguna"
                    title={editing ? 'Ubah Akun Petugas' : 'Tambah Pengguna'}
                    description="Kelola identitas akun dan grup akses aplikasi. Jabatan ISO ditetapkan pada menu Personil ISO."
                    backHref="/pengguna"
                    backLabel="Kembali ke Daftar Pengguna"
                />

                <form onSubmit={submit} className="space-y-4">
                    <SectionCard
                        title="Identitas Akun"
                        icon={<UserCog className="size-4" />}
                    >
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Nama Lengkap"
                                required
                                error={errors.name}
                            >
                                <input
                                    className={inputClass}
                                    value={data.name}
                                    onChange={(event) =>
                                        setData('name', event.target.value)
                                    }
                                    autoComplete="name"
                                />
                            </Field>
                            <Field label="Email" required error={errors.email}>
                                <input
                                    type="email"
                                    className={inputClass}
                                    value={data.email}
                                    onChange={(event) =>
                                        setData('email', event.target.value)
                                    }
                                    autoComplete="email"
                                />
                            </Field>
                            <Field
                                label={
                                    editing ? 'Kata Sandi Baru' : 'Kata Sandi'
                                }
                                required={!editing}
                                error={errors.password}
                                hint={
                                    editing
                                        ? 'Kosongkan jika tidak ingin mengganti kata sandi.'
                                        : 'Minimal 6 karakter.'
                                }
                            >
                                <input
                                    type="password"
                                    className={inputClass}
                                    value={data.password}
                                    onChange={(event) =>
                                        setData('password', event.target.value)
                                    }
                                    autoComplete="new-password"
                                />
                            </Field>
                            <Field label="Peran" required error={errors.role}>
                                <NativeSelect
                                    value={data.role}
                                    onChange={(event) => {
                                        const role = event.target.value as
                                            | 'admin'
                                            | 'petugas';
                                        setData('role', role);
                                        if (
                                            role === 'petugas' &&
                                            data.access_modules.length === 0
                                        ) {
                                            setData(
                                                'access_modules',
                                                defaultModules,
                                            );
                                        }
                                    }}
                                >
                                    <option value="petugas">Petugas</option>
                                    <option value="admin">Super Admin</option>
                                </NativeSelect>
                            </Field>
                            <Field label="NIP" error={errors.nip}>
                                <input
                                    className={inputClass}
                                    value={data.nip}
                                    onChange={(event) =>
                                        setData('nip', event.target.value)
                                    }
                                />
                            </Field>
                            <Field label="Telepon" error={errors.phone}>
                                <input
                                    className={inputClass}
                                    value={data.phone}
                                    onChange={(event) =>
                                        setData('phone', event.target.value)
                                    }
                                    autoComplete="tel"
                                />
                            </Field>
                        </div>
                    </SectionCard>

                    <SectionCard
                        title="Grup Akses"
                        subtitle={
                            data.role === 'admin'
                                ? 'Super Admin otomatis memperoleh akses ke semua grup.'
                                : 'Pilih satu atau beberapa grup sesuai tugas petugas.'
                        }
                    >
                        {errors.access_modules && (
                            <p className="mb-3 text-xs font-medium text-rose-600">
                                {errors.access_modules}
                            </p>
                        )}
                        <div className="grid gap-2 sm:grid-cols-2">
                            {selectableModules.map(
                                ([value, label]) => (
                                    <label
                                        key={value}
                                        className="flex cursor-pointer items-start gap-3 rounded-md border p-3 text-sm transition-colors hover:bg-muted/70"
                                    >
                                        <input
                                            type="checkbox"
                                            className="mt-0.5 size-4 shrink-0 rounded border-input accent-emerald-600"
                                            checked={
                                                data.role === 'admin' ||
                                                data.access_modules.includes(
                                                    value,
                                                )
                                            }
                                            disabled={data.role === 'admin'}
                                            onChange={(event) => {
                                                const modules = event
                                                    .currentTarget.checked
                                                    ? Array.from(
                                                          new Set([
                                                              ...data.access_modules,
                                                              value,
                                                          ]),
                                                      )
                                                    : data.access_modules.filter(
                                                          (module) =>
                                                              module !== value,
                                                      );
                                                setData(
                                                    'access_modules',
                                                    modules,
                                                );
                                                if (
                                                    value === 'reporting' &&
                                                    !event.currentTarget.checked
                                                ) {
                                                    setData(
                                                        'can_verify_reports',
                                                        false,
                                                    );
                                                }
                                            }}
                                        />
                                        <span>{label}</span>
                                    </label>
                                ),
                            )}
                        </div>
                        <div className="mt-4 rounded-md border border-emerald-200 bg-emerald-50/60 p-3">
                            <label className="flex cursor-pointer items-start gap-2 text-sm font-medium">
                                <input
                                    type="checkbox"
                                    className="mt-0.5 size-4 rounded border-input accent-emerald-600"
                                    checked={
                                        data.role === 'admin' ||
                                        data.can_verify_reports
                                    }
                                    disabled={data.role === 'admin'}
                                    onChange={(event) => {
                                        const enabled =
                                            event.currentTarget.checked;
                                        setData('can_verify_reports', enabled);
                                        if (
                                            enabled &&
                                            !data.access_modules.includes(
                                                'reporting',
                                            )
                                        ) {
                                            setData('access_modules', [
                                                ...data.access_modules,
                                                'reporting',
                                            ]);
                                        }
                                    }}
                                />
                                <span>
                                    Pemeriksa Laporan
                                    <span className="mt-0.5 block text-xs font-normal text-muted-foreground">
                                        Dapat memeriksa dan mengesahkan laporan
                                        OPT/DPI. Super Admin otomatis memiliki
                                        kewenangan ini.
                                    </span>
                                </span>
                            </label>
                            {errors.can_verify_reports && (
                                <p className="mt-2 text-xs font-medium text-rose-600">
                                    {errors.can_verify_reports}
                                </p>
                            )}
                        </div>
                    </SectionCard>

                    {rbac?.ready && (
                        <SectionCard
                            title="Otorisasi Tambahan (RBAC/SBAC)"
                            subtitle="Disiapkan untuk enforcement RBAC/SBAC. Selama flag enforcement OFF, akses runtime tetap mengikuti peran dan modul legacy."
                        >
                            <div className="space-y-5">
                                <div>
                                    <p className="mb-2 text-xs font-semibold text-foreground">
                                        Peran Tambahan
                                    </p>
                                    {rbac.roles.length === 0 ? (
                                        <p className="text-xs text-muted-foreground">
                                            Katalog peran belum tersedia.
                                        </p>
                                    ) : (
                                        <div className="grid gap-2 sm:grid-cols-2">
                                            {rbac.roles.map((role) => {
                                                const locked =
                                                    rbac.legacy_role_ids.includes(
                                                        role.id,
                                                    );
                                                return (
                                                    <label
                                                        key={role.id}
                                                        className={`flex cursor-pointer items-start gap-3 rounded-md border p-3 text-sm transition-colors hover:bg-muted/70 ${
                                                            locked
                                                                ? 'cursor-not-allowed opacity-70'
                                                                : ''
                                                        }`}
                                                    >
                                                        <input
                                                            type="checkbox"
                                                            className="mt-0.5 size-4 shrink-0 rounded border-input accent-emerald-600"
                                                            checked={data.rbac_role_ids.includes(
                                                                role.id,
                                                            )}
                                                            disabled={locked}
                                                            onChange={(event) => {
                                                                const checked =
                                                                    event
                                                                        .currentTarget
                                                                        .checked;
                                                                const roleIds =
                                                                    checked
                                                                        ? Array.from(
                                                                              new Set(
                                                                                  [
                                                                                      ...data.rbac_role_ids,
                                                                                      role.id,
                                                                                  ],
                                                                              ),
                                                                          )
                                                                        : data.rbac_role_ids.filter(
                                                                              (id) =>
                                                                                  id !==
                                                                                  role.id,
                                                                          );
                                                                setData(
                                                                    'rbac_role_ids',
                                                                    roleIds,
                                                                );
                                                            }}
                                                        />
                                                        <span>
                                                            {role.label ||
                                                                role.name}
                                                            {locked && (
                                                                <span className="mt-0.5 block text-[11px] font-normal text-muted-foreground">
                                                                    Dari akses
                                                                    legacy; tidak
                                                                    dapat
                                                                    dihapus di sini.
                                                                </span>
                                                            )}
                                                        </span>
                                                    </label>
                                                );
                                            })}
                                        </div>
                                    )}
                                    {authorizationErrors['rbac_role_ids'] && (
                                        <p className="mt-2 text-xs font-medium text-rose-600">
                                            {
                                                authorizationErrors[
                                                    'rbac_role_ids'
                                                ]
                                            }
                                        </p>
                                    )}
                                </div>

                                <div className="border-t pt-5">
                                    <p className="mb-2 text-xs font-semibold text-foreground">
                                        Scope Wilayah / Unit Kerja
                                    </p>
                                    <div className="grid gap-4 md:grid-cols-2">
                                        <Field
                                            label="Jenis Scope"
                                            error={
                                                authorizationErrors[
                                                    'rbac_scope.scope_type'
                                                ]
                                            }
                                        >
                                            <NativeSelect
                                                value={
                                                    data.rbac_scope.scope_type
                                                }
                                                onChange={(event) =>
                                                    setData('rbac_scope', {
                                                        ...data.rbac_scope,
                                                        scope_type:
                                                            event.target.value,
                                                        region_id: '',
                                                        work_unit_id: '',
                                                    })
                                                }
                                            >
                                                <option value="">
                                                    Tidak menambah scope
                                                </option>
                                                {Object.entries(
                                                    scopeTypeLabels,
                                                ).map(([value, label]) => (
                                                    <option
                                                        key={value}
                                                        value={value}
                                                    >
                                                        {label}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                        </Field>

                                        {regionScopeTypes.includes(
                                            data.rbac_scope.scope_type,
                                        ) && (
                                            <Field
                                                label="Wilayah"
                                                error={
                                                    authorizationErrors[
                                                        'rbac_scope.region_id'
                                                    ]
                                                }
                                            >
                                                <NativeSelect
                                                    value={String(
                                                        data.rbac_scope.region_id,
                                                    )}
                                                    onChange={(event) =>
                                                        setData('rbac_scope', {
                                                            ...data.rbac_scope,
                                                            region_id:
                                                                Number(
                                                                    event.target
                                                                        .value,
                                                                ) || '',
                                                        })
                                                    }
                                                >
                                                    <option value="">
                                                        Pilih wilayah
                                                    </option>
                                                    {regionOptions.map(
                                                        (region) => (
                                                            <option
                                                                key={region.id}
                                                                value={region.id}
                                                            >
                                                                {region.name} (
                                                                {
                                                                    scopeTypeLabels[
                                                                        region.level
                                                                    ] ??
                                                                        region.level
                                                                }
                                                                )
                                                            </option>
                                                        ),
                                                    )}
                                                </NativeSelect>
                                            </Field>
                                        )}

                                        {data.rbac_scope.scope_type ===
                                            'work_unit' && (
                                            <Field
                                                label="Unit Kerja Scope"
                                                error={
                                                    authorizationErrors[
                                                        'rbac_scope.work_unit_id'
                                                    ]
                                                }
                                            >
                                                <NativeSelect
                                                    value={String(
                                                        data.rbac_scope.work_unit_id,
                                                    )}
                                                    onChange={(event) =>
                                                        setData('rbac_scope', {
                                                            ...data.rbac_scope,
                                                            work_unit_id:
                                                                Number(
                                                                    event.target
                                                                        .value,
                                                                ) || '',
                                                        })
                                                    }
                                                >
                                                    <option value="">
                                                        Pilih unit kerja
                                                    </option>
                                                    {rbac.work_units.map(
                                                        (workUnit) => (
                                                            <option
                                                                key={workUnit.id}
                                                                value={
                                                                    workUnit.id
                                                                }
                                                            >
                                                                {workUnit.code
                                                                    ? `${workUnit.code} — ${workUnit.name}`
                                                                    : workUnit.name}
                                                            </option>
                                                        ),
                                                    )}
                                                </NativeSelect>
                                            </Field>
                                        )}
                                    </div>

                                    {regionScopeTypes.includes(
                                        data.rbac_scope.scope_type,
                                    ) && (
                                        <label className="mt-3 flex cursor-pointer items-center gap-2 text-sm font-medium">
                                            <input
                                                type="checkbox"
                                                className="size-4 rounded border-input accent-emerald-600"
                                                checked={
                                                    data.rbac_scope
                                                        .include_descendants
                                                }
                                                onChange={(event) =>
                                                    setData('rbac_scope', {
                                                        ...data.rbac_scope,
                                                        include_descendants:
                                                            event.target.checked,
                                                    })
                                                }
                                            />
                                            Termasuk wilayah turunan
                                        </label>
                                    )}

                                    {authorizationErrors['rbac_scope'] && (
                                        <p className="mt-2 text-xs font-medium text-rose-600">
                                            {authorizationErrors['rbac_scope']}
                                        </p>
                                    )}

                                    {activeScopes.length > 0 && (
                                        <div className="mt-4 rounded-md border bg-muted/30 p-3">
                                            <p className="mb-2 text-xs font-semibold text-foreground">
                                                Scope tersimpan
                                            </p>
                                            <ul className="space-y-1 text-xs text-muted-foreground">
                                                {activeScopes.map((scope) => (
                                                    <li
                                                        key={scope.id}
                                                        className="flex flex-wrap items-center gap-2"
                                                    >
                                                        <span className="font-medium text-foreground">
                                                            {scopeLabel(scope)}
                                                        </span>
                                                        {scope.include_descendants && (
                                                            <span className="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-medium text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                                                Turunan
                                                            </span>
                                                        )}
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>
                                    )}
                                </div>

                                <div className="border-t pt-5">
                                    <p className="mb-2 text-xs font-semibold text-foreground">
                                        Unit Kerja
                                    </p>
                                    {rbac.work_units.length === 0 ? (
                                        <p className="text-xs text-muted-foreground">
                                            Belum ada unit kerja aktif.
                                        </p>
                                    ) : (
                                        <div className="grid gap-2 sm:grid-cols-2">
                                            {rbac.work_units.map((workUnit) => (
                                                <label
                                                    key={workUnit.id}
                                                    className="flex cursor-pointer items-start gap-3 rounded-md border p-3 text-sm transition-colors hover:bg-muted/70"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        className="mt-0.5 size-4 shrink-0 rounded border-input accent-emerald-600"
                                                        checked={data.rbac_work_unit_ids.includes(
                                                            workUnit.id,
                                                        )}
                                                        onChange={(event) => {
                                                            const checked =
                                                                event.currentTarget
                                                                    .checked;
                                                            const workUnitIds =
                                                                checked
                                                                    ? Array.from(
                                                                          new Set(
                                                                              [
                                                                                  ...data.rbac_work_unit_ids,
                                                                                  workUnit.id,
                                                                              ],
                                                                          ),
                                                                      )
                                                                    : data.rbac_work_unit_ids.filter(
                                                                          (id) =>
                                                                              id !==
                                                                              workUnit.id,
                                                                      );
                                                            setData(
                                                                'rbac_work_unit_ids',
                                                                workUnitIds,
                                                            );
                                                        }}
                                                    />
                                                    <span>
                                                        {workUnit.code
                                                            ? `${workUnit.code} — ${workUnit.name}`
                                                            : workUnit.name}
                                                    </span>
                                                </label>
                                            ))}
                                        </div>
                                    )}
                                    {authorizationErrors[
                                        'rbac_work_unit_ids'
                                    ] && (
                                        <p className="mt-2 text-xs font-medium text-rose-600">
                                            {
                                                authorizationErrors[
                                                    'rbac_work_unit_ids'
                                                ]
                                            }
                                        </p>
                                    )}
                                </div>
                            </div>
                        </SectionCard>
                    )}

                    <SectionCard title="Wilayah Petugas">
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field label="Kabupaten" error={errors.kabupaten}>
                                <input
                                    className={inputClass}
                                    value={data.kabupaten}
                                    onChange={(event) =>
                                        setData('kabupaten', event.target.value)
                                    }
                                />
                            </Field>
                            <Field label="Kecamatan" error={errors.kecamatan}>
                                <input
                                    className={inputClass}
                                    value={data.kecamatan}
                                    onChange={(event) =>
                                        setData('kecamatan', event.target.value)
                                    }
                                />
                            </Field>
                            <Field label="Desa" error={errors.desa}>
                                <input
                                    className={inputClass}
                                    value={data.desa}
                                    onChange={(event) =>
                                        setData('desa', event.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Kelompok Tani"
                                error={errors.kelompok_tani}
                            >
                                <input
                                    className={inputClass}
                                    value={data.kelompok_tani}
                                    onChange={(event) =>
                                        setData(
                                            'kelompok_tani',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </div>
                        <label className="mt-4 flex cursor-pointer items-center gap-2 text-sm font-medium">
                            <input
                                type="checkbox"
                                className="size-4 rounded border-input accent-emerald-600"
                                checked={data.is_active}
                                onChange={(event) =>
                                    setData('is_active', event.target.checked)
                                }
                            />
                            Akun aktif
                        </label>
                    </SectionCard>

                    <div className="flex justify-end gap-2">
                        <Button asChild type="button" variant="outline">
                            <Link href="/pengguna">
                                <ArrowLeft className="size-4" />
                                Batal
                            </Link>
                        </Button>
                        <Button type="submit" disabled={processing}>
                            <Save className="size-4" />
                            {processing
                                ? 'Menyimpan...'
                                : editing
                                  ? 'Simpan Perubahan'
                                  : 'Tambah Pengguna'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

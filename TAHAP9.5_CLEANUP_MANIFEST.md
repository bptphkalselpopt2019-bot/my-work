# Manifest Cleanup Tahap 9.5 — Batch 1

Checkpoint: `C:\Users\bptph_3f2bly8\AppData\Local\Temp\sim-bpt-stage9p5-checkpoint-20261124_104900`

Semua file di bawah sudah diverifikasi oleh tiga auditor dan grep mandiri: tidak ada import statis/dinamis, tidak ada target `Inertia::render`/`Route::inertia`, tidak ada referensi barrel UI, dan tidak ada pemakaian di dokumentasi selain catatan deprecated. Tidak ada file `UNCERTAIN` dalam batch ini.

| SHA256                                                             | File                                                              | Klasifikasi          | Alasan                                                                          |
| ------------------------------------------------------------------ | ----------------------------------------------------------------- | -------------------- | ------------------------------------------------------------------------------- |
| `D88D4F43271DAC3BAB3955D8B032BC8FACB06311B789A948BFE667E466776732` | `resources/js/layouts/app/app-header-layout.tsx`                  | `LEGACY / DUPLICATE` | Re-export deprecated, nol import; layout aktif `app-layout.tsx`.                |
| `C1C38C8609A65E8A6F8DE78AED149B6D79B95164F18FC5A3760065664218CE27` | `resources/js/layouts/auth/auth-card-layout.tsx`                  | `LEGACY / DUPLICATE` | Re-export deprecated, nol import; layout aktif `auth-layout.tsx`.               |
| `B84FFEDED19AB9BEB94EFE6B6C1F106BCE92487D0EB8F260E4956DF3FD4E302D` | `resources/js/layouts/auth/auth-split-layout.tsx`                 | `LEGACY / DUPLICATE` | Re-export deprecated, nol import.                                               |
| `40F857EAF08211A9B355BECF8C57D9EA8D5A6B1A7F6FD2FA63F130781DE72BBD` | `resources/js/lib/confirm.ts`                                     | `LEGACY / UNUSED`    | `confirmAction` hanya disebut komentar migrasi; pengganti aktif `useConfirm()`. |
| `73008E731E39E9213DB37841AF96A53E668CE3359D77BB6BD3629C21BD3FEC14` | `resources/js/components/app-header.tsx`                          | `LEGACY / UNUSED`    | Komponen starter; navigasi aktif dari `config/navigation.ts`.                   |
| `E168BD24C34C260D6D2B91EC5514176694066D200B10EBEC0D9B0D92DB787327` | `resources/js/components/nav-main.tsx`                            | `LEGACY / UNUSED`    | Komponen starter, nol import.                                                   |
| `357EEED7FDE8937DCB629272896526AB223343F540BD30C2A087504D8433550A` | `resources/js/components/nav-footer.tsx`                          | `LEGACY / UNUSED`    | Komponen starter, nol import.                                                   |
| `32E58456A6268F423B2AB1D4405497833584A52D72E210C29435B1D1AEF50A43` | `resources/js/components/delete-user.tsx`                         | `LEGACY / UNUSED`    | Tidak dirender halaman profil; teks starter Inggris.                            |
| `9DAB8DCB383661CB660482B41F22E819240D45519A6126232F0EAA35493DA1AE` | `resources/js/components/ui/toggle.tsx`                           | `UNUSED`             | Hanya dipakai `toggle-group.tsx` yang juga tak terpakai.                        |
| `AF297BDF6C9E996AF24B27943D6D6CF07AFD73D6189A03B71452DC8D8E952CB0` | `resources/js/components/ui/toggle-group.tsx`                     | `UNUSED`             | Rantai konsumsi hanya menuju `app-header.tsx` yang tak terpakai.                |
| `6C08AB109F9A0285DE6806714161B0E7FDCA443AFF9BEB23D8EE06112AF6F46C` | `resources/js/components/ui/navigation-menu.tsx`                  | `UNUSED`             | Satu-satunya konsumen `app-header.tsx` yang tak terpakai.                       |
| `91D8EF7A075067AAB8D270C70391D37B75095433633B6738254E6A944AFCFAE3` | `resources/js/components/ui/placeholder-pattern.tsx`              | `UNUSED`             | Nol import langsung.                                                            |
| `8B04F9BDCEFE76AC7D9F31AB6F325E6D2725A83BE29F1E4CCB47B16AB8D48F88` | `resources/js/components/ui/icon.tsx`                             | `UNUSED`             | Nol import langsung; tidak ada barrel `components/ui`.                          |
| `1DC505198AF20F2929AFD7F6EE0B68CAC1BCF8C38E7663BC2DD939E84E6F11B1` | `resources/js/pages/bridage/brigade-services/index.tsx`           | `UNUSED / DUPLICATE` | Route memakai `1bridage/brigade-services/index` (`routes/web.php:58`).          |
| `5A4B6779A1D9393F11AACACD79AC02C20562158C41C84DEEDB047A08D117F09F` | `resources/js/pages/iso-17025/test-parameters/parameter-form.tsx` | `UNUSED`             | Hanya wrapper; kanonik `components/forms/ParameterForm.tsx` Dipakai langsung.   |
| `60BBFF5448DAA852CEED1AF556C24BD4FF62301BFBE4C228D22273FFAA3AFAE3` | `resources/js/pages/master/users/user-form.tsx`                   | `UNUSED`             | Hanya wrapper; kanonik `components/forms/UserForm.tsx` dipakai langsung.        |

Rollback: salin file dari checkpoint ke path relatif di atas bila validasi gagal.

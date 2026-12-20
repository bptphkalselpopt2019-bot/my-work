# Laporan Akhir Tahap 9.5 — Legacy Cleanup & Codebase Stabilization

Tanggal: 24 November 2026  
Status: **Cleanup Batch 1 selesai dan tervalidasi. Cleanup lanjutan tidak dilakukan karena kandidat tersisa masuk `UNCERTAIN` atau memerlukan keputusan produk/ops.**

Checkpoint sebelum perubahan:

```text
C:\Users\bptph_3f2bly8\AppData\Local\Temp\sim-bpt-stage9p5-checkpoint-20261124_104900
```

Dokumen pendukung:

- `TAHAP9.5_CLASSIFICATION_REPORT.md` — audit dan klasifikasi ACTIVE/LEGACY/DUPLICATE/UNUSED/SHARED/UNCERTAIN.
- `TAHAP9.5_CLEANUP_MANIFEST.md` — 16 file yang dihapus, hash SHA256, dan prosedur rollback.

## 1. File lama ditemukan

Audit menyeluruh mencakup pages/views, components, layouts, routes, hooks, state management, API services, utilities, CSS/styles, assets, configurations, dependencies, backend, dan database migrations.

Temuan utama:

- **Duplikasi page tree bukan sampah.** Dari 205 file page, 104 adalah shim 2 baris yang tetap dipakai karena `resources/views/app.blade.php:36` memuat komponen secara dinamis melalui `@vite([... "resources/js/pages/{$page['component']}.tsx"])`. Direktori lowercase adalah entry point; direktori PascalCase adalah implementasi kanonik.
- **`1bridage` adalah typo aktif.** `routes/web.php:58` merender `'1bridage/brigade-services/index'`, jadi tidak boleh dirapikan tanpa perubahan rute.
- **Starter lama:** `app-header`, `nav-main`, `nav-footer`, `delete-user`, `ui/toggle`, `ui/toggle-group`, `ui/navigation-menu`, `ui/placeholder-pattern`, `ui/icon`, `lib/confirm.ts`, dan 3 layout re-export.
- **3 page-shim orphan:** `bridage/brigade-services/index`, `iso-17025/test-parameters/parameter-form`, `master/users/user-form`.
- **Backend sehat:** 294 pasangan `controller@method`, 305 nama route unik, 0 duplikat verb+URI, 56 controller semuanya punya referensi, 46/46 migrasi konsisten dengan tabel `migrations`.
- **Utang UX/desain:** 6 `window.confirm`, 7 tombol ikon tanpa `aria-label`, 1.047 palet hard-coded di `pages/**`, halaman prototipe DPI/Serangan OPT yang aktif tanpa penyimpanan.
- **API Tahap 7 tetap relevan:** `optService` dipakai 3 halaman produksi; hook API lain terutama dipakai test dan merupakan kontrak yang dipertahankan.
- **Storage aktif:** 80 file upload saat audit akhir, 10 path tercatat di DB, sisanya orphan; jumlah file bertambah selama audit, termasuk file yang ditulis pukul 10:52:19.

## 2. File dihapus

16 file dihapus pada Batch 1:

| Grup                      | Jumlah | Contoh                                                                                                                               |
| ------------------------- | -----: | ------------------------------------------------------------------------------------------------------------------------------------ |
| Layout deprecated         |      3 | `layouts/app/app-header-layout.tsx`, `layouts/auth/auth-card-layout.tsx`, `layouts/auth/auth-split-layout.tsx`                       |
| Legacy helper             |      1 | `lib/confirm.ts`                                                                                                                     |
| Komponen starter          |      4 | `components/app-header.tsx`, `nav-main.tsx`, `nav-footer.tsx`, `delete-user.tsx`                                                     |
| Primitive UI tak terpakai |      5 | `ui/toggle.tsx`, `toggle-group.tsx`, `navigation-menu.tsx`, `placeholder-pattern.tsx`, `icon.tsx`                                    |
| Page-shim orphan          |      3 | `pages/bridage/brigade-services/index.tsx`, `pages/iso-17025/test-parameters/parameter-form.tsx`, `pages/master/users/user-form.tsx` |

Bukti, hash SHA256, dan prosedur rollback ada di `TAHAP9.5_CLEANUP_MANIFEST.md`. Tidak ada file `UNCERTAIN`, upload, data pengguna, migrasi, `.env`, atau konfigurasi server yang dihapus.

## 3. File dipertahankan

Dipertahankan tanpa syarat:

- Semua shim page aktif dan implementasi PascalCase di baliknya, termasuk `1bridage`.
- Seluruh route, controller, middleware, provider, CRUD, business logic, auth/authz, session, CSRF, dan Wayfinder.
- Design System, komponen `components/shared`, `components/sim`, barrel kanonik, NativeSelect, dan `useConfirm()`.
- Hooks yang terbukti dipakai halaman/komponen produksi.
- Lapisan API Tahap 7, termasuk `optService`, `useApiQuery`/`useApiMutation`, validasi file, dan cache.
- Helper test, seluruh test JS/PHP, `tests/TestCase.php`, `scripts/restore-drill.php`.
- 46 migrasi, seeder, factory, database, seluruh file upload, dan storage.
- Dokumentasi pengguna dan artefak Tahap 8/9/9.5.
- `components/ui/select.tsx` dipertahankan karena dokumentasi menyatakan Radix Select sengaja tersedia untuk kasus khusus.

## 4. Package dihapus

**Tidak ada package yang dihapus.**

Kandidat `UNUSED` yang dilaporkan tetapi sengaja tidak dihapus: `laravel/chisel`, `concurrently`, `@laravel/multiplex`, `@radix-ui/react-navigation-menu`, `@radix-ui/react-toggle`, `@radix-ui/react-toggle-group`, dan `laravel/sail` (`UNCERTAIN`). Penghapusan dependency akan mengubah `composer.json`/`package.json` dan lockfile; standarisasi lockfile (`package-lock.json` vs `pnpm-lock.yaml`) juga memerlukan keputusan terpisah.

Dependency yang memang aktif dan jangan salah hapus: `mockery/mockery`, `fakerphp/faker`, `larastan/larastan`, `laravel/pint`, TypeScript/`@types/*`, `babel-plugin-react-compiler`, serta tooling Vite/Tailwind/Wayfinder/test.

## 5. Perubahan konfigurasi

**Tidak ada perubahan konfigurasi runtime.**

- `.env`, `.env.example`, `config/inertia.php`, `config/fortify.php`, `config/services.php`, `config/filesystems.php`, dan `phpunit.xml` tidak diubah.
- Lockfile tidak diubah.
- Tidak ada migrasi, seeder, atau perintah destruktif database yang dijalankan.
- Perubahan hanya penghapusan 16 file frontend, pembuatan 3 dokumen Tahap 9.5, dan regenerasi `public/build/` akibat `npm run build`.

## 6. Error ditemukan

Tidak ada error baru yang disebabkan oleh cleanup.

Temuan selama proses:

- `npm run check` sempat naik dari 95 ke 97 file karena dua dokumen Tahap 9.5 baru belum terformat. Kedua dokumen dirapikan dan gate kembali ke 95.
- Preview tetap gagal dengan `TypeError: Cannot read properties of null (reading 'innerText')` dan screenshot `Cannot read properties of null (reading 'ownerDocument')`. Error identik sudah ada di baseline Tahap 9; halaman HTML yang dikembalikan preview juga masih memakai Vite dev server `https://sim-bpt.test:5173` dan tidak memuat `<body>`, sehingga ini menjadi masalah tooling/preview, bukan regresi cleanup.
- Storage masih ditulis pihak lain selama audit (file NCR baru pukul 10:52:19), jadi rekonsiliasi upload tidak stabil.
- Gate pre-existing tetap gagal: Pint dan PHPStan (1199 findings), serta 95 file formatting JS/Markdown. Himpunannya tidak bertambah.

## 7. Hasil build/testing

| Gate                                           | Baseline                                     | Pasca-cleanup             | Hasil              |
| ---------------------------------------------- | -------------------------------------------- | ------------------------- | ------------------ |
| `php artisan test --compact`                   | 208 test, 206 lolos, 2 skip, 2149 assertions | Sama                      | Lolos              |
| `npm test`                                     | 7 file, 40 test                              | Sama                      | Lolos              |
| `npm run types:check`                          | Lolos                                        | Lolos                     | Lolos              |
| `npm run build`                                | Sukses, 3275 modul                           | Sukses, 3272 modul        | Lolos              |
| `php artisan route:list --json`                | 340 route                                    | 340 route                 | Lolos              |
| `npm run check`                                | 95 file formatting                           | 95 file formatting        | Sama, pre-existing |
| `php vendor/bin/pint --parallel --test`        | Gagal                                        | Gagal, himpunan file sama | Sama, pre-existing |
| `php vendor/bin/phpstan analyse --no-progress` | 1199 findings                                | 1199 findings             | Sama, pre-existing |

Penurunan 3 modul build konsisten dengan penghapusan 3 page-shim. Ukuran manifest turun dari 118,08 kB ke 116,97 kB dan CSS dari 153,06 kB ke 141,43 kB karena primitive UI starter tidak lagi dimasukkan. Warning opsional `fontaine` masih muncul.

## 8. Potensi masalah tersisa

1. **Produk:** halaman prototipe DPI dan Serangan OPT aktif di menu tetapi tidak menyimpan data; perlu keputusan aktifkan integrasi atau sembunyikan.
2. **Data/upload:** 70 indikasi orphan upload, termasuk 68 PDF NCR nol-byte dan PDF formulir duplikat hash. Dilarang dihapus tanpa konfirmasi pemilik data; storage masih berubah.
3. **Registrasi:** `FortifyServiceProvider.php:70` merender `auth/register` yang tidak ada, sementara fitur registrasi nonaktif dan 2 test diskip.
4. **SSR:** `config/inertia.php` aktif tetapi tidak ada entry/bundle SSR; perlu konfirmasi deployment.
5. **Utang aksesibilitas/UX:** 6 `window.confirm`, 7 tombol ikon tanpa `aria-label`, palet hard-coded masih masif.
6. **API/state:** `clearApiCache()` belum dipanggil saat logout; `useApiQuery`/`useApiMutation` dan hook test-only masih berupa kontrak, bukan konsumen produksi luas.
7. **Lockfile:** `package-lock.json` dan `pnpm-lock.yaml` keduanya ada; CI memakai npm. Jangan hapus sebelum standarisasi.
8. **Gate kualitas:** Pint, PHPStan, dan formatting JS/Markdown masih merah karena utang teknis Tahap 9. Status aplikasi tetap **belum production-ready** sampai residual tersebut ditutup.
9. **Preview tooling:** error `innerText`/`ownerDocument` masih menghalangi verifikasi visual otomatis; perlu penanganan terpisah.

## Kesimpulan

Tahap 9.5 menyelesaikan audit, klasifikasi, dan cleanup terkontrol Batch 1 tanpa regresi fungsional. Karena tidak ada package/konfigurasi yang diubah dan seluruh gate fungsional lolos, cleanup dinyatakan **stabil secara lokal**. Namun aplikasi **tetap belum production-ready** karena residual Tahap 9 dan daftar masalah di atas belum ditutup.

# Laporan Klasifikasi Tahap 9.5 — Legacy Cleanup & Codebase Stabilization

Status: **DRAFT — menunggu hasil audit menyeluruh. Belum ada penghapusan file.**

## 1. Konteks dan Ruang Lingkup

Tahap 9.5 diawali dengan audit seluruh area codebase sebelum perubahan apa pun dihilangkan:

- Pages/Views
- Components
- Layouts
- Routes
- Hooks
- State Management
- API Services
- Utilities
- CSS/Styles
- Assets
- Configurations
- Dependencies
- Backend
- Database migrations

Tujuan: memisahkan elemen yang benar-benar aktif dan harus dipertahankan dari sisa implementasi lama, duplikasi, dan file tak terpakai, tanpa mengubah business logic, tanpa fitur baru, tanpa redesign, dan tanpa migrasi destruktif.

Workspace ini **bukan repository Git**, sehingga cleanup tidak dimulai sebelum checkpoint filesystem dibuat dan diverifikasi.

## 2. Checkpoint Sebelum Perubahan

Lokasi checkpoint:

```text
C:\Users\bptph_3f2bly8\AppData\Local\Temp\sim-bpt-stage9p5-checkpoint-20261124_104900
```

Isi checkpoint:

- 2.534 file, 42.862.632 byte
- Source: `app`, `bootstrap`, `config`, `database`, `public`, `resources`, `routes`, `scripts`, `storage`, `tests`
- Dotfile/konfigurasi: `.github`, `.vscode`, `.env`, `.env.example`, lockfile, semua file root
- Termasuk database SQLite, file upload di `storage/app`, dan `public/build`
- Dikecualikan: `vendor/`, `node_modules/` (dapat direkonstruksi dari lockfile)

Hash SHA256 checkpoint terpilih:

| File                       | SHA256                                                             |
| -------------------------- | ------------------------------------------------------------------ |
| `.env`                     | `FE58C1649B441B78D5B4DB7A16571E0F92CD680989A21B50AD4FA3E026F3C7B6` |
| `composer.lock`            | `7808CAD28E36D725A96238E5B7DC9ADAC1A930B45738237A4E573C777F65F5BB` |
| `package-lock.json`        | `28A7864AD1B159F48AD08803224FD2CB5A0EFEB192DA4A23689FAC1E19E0ECD5` |
| `pnpm-lock.yaml`           | `9DCFBAC3B0F2026A9CA5B85F3782CE1BD9FFCE881E37290B1EE0549210E1E6EE` |
| `database/database.sqlite` | `2CEDBCBD4B73974CDA6B2CB3C9BB0B0324DD437346EB7744F36763EFD5337D26` |

Aturan checkpoint dipatuhi: tidak ada file yang dihapus, dipindahkan, atau ditimpa di workspace pada saat checkpoint dibuat. `.env`, database, upload, dan konfigurasi server tidak akan disentuh oleh cleanup.

## 3. Baseline Validasi Sebelum Cleanup

Hasil ini dipakai sebagai pembanding agar regresi akibat cleanup dapat dibedakan dari utang teknis yang sudah ada.

| Gate                                           | Baseline                                                                      | Catatan                                                       |
| ---------------------------------------------- | ----------------------------------------------------------------------------- | ------------------------------------------------------------- |
| `php artisan test --compact`                   | 208 test, 206 lolos, 2 skipped, 2149 assertions                               | Lolos                                                         |
| `npm test`                                     | 7 file, 40 test lolos                                                         | Lolos                                                         |
| `npm run types:check`                          | Lolos                                                                         | Lolos                                                         |
| `npm run build`                                | Sukses                                                                        | Warning opsional `fontaine`                                   |
| `npm run check`                                | Gagal, 95 file formatting                                                     | Pre-existing; termasuk 4 dokumen Markdown dan file page aktif |
| `php vendor/bin/pint --parallel --test`        | Gagal                                                                         | Pre-existing; banyak file model, controller, migrasi, test    |
| `php vendor/bin/phpstan analyse --no-progress` | Gagal, 1199 findings                                                          | Pre-existing; sesuai baseline Tahap 9                         |
| `php artisan route:list --json`                | 340 route                                                                     | Baseline routing                                              |
| Preview UI                                     | Pernaherror `TypeError: Cannot read properties of null (reading 'innerText')` | Perlu diverifikasi terpisah, bukan bukti cleanup              |

Kesimpulan baseline: test fungsional, tipe, dan build hijau. Gate formatting/statik merah karena utang teknis yang sudah didokumentasikan di Tahap 9. Cleanup tidak boleh menambah jumlah file yang gagal pada gate tersebut.

## 4. Definisi Klasifikasi

| Label       | Arti                                                                                      |
| ----------- | ----------------------------------------------------------------------------------------- |
| `ACTIVE`    | Dipakai langsung oleh rute, controller, Inertia render, komponen aktif, atau alur bisnis. |
| `SHARED`    | Dipakai lintas fitur atau merupakan kontrak kanonik yang harus dipertahankan.             |
| `DUPLICATE` | Implementasi/patch yang fungsinya sudah digantikan versi kanonik.                         |
| `LEGACY`    | Sisa implementasi website/starter lama yang sudah tidak menjadi jalur utama.              |
| `UNUSED`    | Tidak ditemukan konsumen nyata setelah verifikasi dinamis.                                |
| `UNCERTAIN` | Bukti tidak cukup; **dilarang dihapus** sampai diverifikasi atau diputuskan.              |

## 5. Area yang Dilindungi

Tidak akan dihapus atau diubah secara destruktif:

- Struktur pages POPT Workspace dan seluruh rute aktif
- Components baru dan Design System kanonik
- Layout admin/public/auth
- Routing/navigation, hooks, state management
- API Integration Tahap 7, kontrak Inertia-native + JSON internal
- CRUD dan business logic
- Auth/authz, session, CSRF, Wayfinder
- Dokumentasi pengguna dan artefak Tahap 9
- `database/database.sqlite`, data pengguna, file upload `storage/app`, `.env`, konfigurasi server
- Semua file yang masuk `UNCERTAIN`

## 6. Metode Verifikasi Ketergantungan

Untuk setiap kandidat `LEGACY`, `DUPLICATE`, atau `UNUSED`, verifikasi minimal mencakup:

1. Import statis dan dynamic import.
2. Nama render Inertia dari controller.
3. Nama route dan route name Wayfinder.
4. Referensi konfigurasi, provider, middleware, dan container.
5. Referensi di test, script CI, dan dokumentasi.
6. Kemungkinan pemakaian melalui string dinamis atau generator.

Penghapusan tidak akan didasarkan hanya pada hasil text search kosong.

## 7. Hasil Audit per Area

### 7.1 Database, migrations, seeders, storage/upload — selesai

| Objek                                                                                              | Klasifikasi                 | Bukti                                                                                                                                                     | Keyakinan                           | Tindakan                                                                                   |
| -------------------------------------------------------------------------------------------------- | --------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------- | ------------------------------------------------------------------------------------------ |
| 46 file `database/migrations` + tabel `migrations`                                                 | `ACTIVE / SHARED`           | 46 file = 46 baris; tidak ada file tanpa baris maupun baris tanpa file                                                                                    | Pasti                               | Pertahankan semua.                                                                         |
| `database/migrations/2026_11_12_000003_create_iso_test_requests_tables.php:17-20`                  | `LEGACY` sebagian kolom     | Kolom `sample_*` dihapus oleh `2026_11_14_000004_create_iso_samples_table.php:51-53`                                                                      | Pasti                               | File tetap dipertahankan sebagai histori. Tidak ada rollback/hapus.                        |
| 20+ migrasi lain dengan `dropColumn`                                                               | `ACTIVE`                    | Hanya 1 `dropColumn` di `up()`; sisanya di `down()` = rollback normal                                                                                     | Pasti                               | Jangan diubah.                                                                             |
| `database/seeders/DatabaseSeeder.php:422`                                                          | `LEGACY` artefak seeder     | Menulis `bast/demo-bast.pdf`; direktori `storage/app/private/bast` ada tapi kosong                                                                        | Pasti                               | Jangan hapus direktori. Jangan jalankan seeder tanpa backup.                               |
| `database/seeders/DatabaseSeeder.php:489-520`                                                      | `DUPLICATE / LEGACY` logika | Seeder menulis `commodities/*.svg`; storage aktual 0 `.svg`, DB berisi 7 `.jpg`                                                                           | Pasti                               | Jangan jalankan; dapat menimpa `image_path`.                                               |
| `database/seeders/IsoDemoSeeder.php:14-123`, `RegionSeeder.php:16-37`                              | `ACTIVE / SHARED`           | `IsoPersonnel` 6 baris, `IsoEquipment` 4 baris, `regions` 31 baris                                                                                        | Pasti                               | Pertahankan. Inkonsistensi demo Bogor vs Kalimantan Selatan = `UNCERTAIN`, jangan dihapus. |
| 10 path upload di DB                                                                               | `ACTIVE`                    | 7 `commodities.image_path`, 1 `iso_external_documents.file_path`, 1 `iso_test_parameters.work_form_path`, 1 `pesticides.photo_path`; semuanya ada di disk | Pasti                               | **Jangan dihapus.**                                                                        |
| 68 PDF nol-byte di `storage/app/private/iso-17025/nonconformity-evidence`                          | `UNUSED / UNCERTAIN`        | Semua SHA-256 `e3b0c44...`; `iso_nonconformities` 0 baris                                                                                                 | Pasti orphan / mungkin aman dihapus | **Jangan dihapus**; bisa berisi upload pengguna yang gagal commit.                         |
| `storage/app/private/iso-17025/formulir-kerja/sChXrPlt...pdf`                                      | `DUPLICATE`                 | Hash sama dengan `kHHmBQoP...pdf` yang tercatat di `iso_test_parameters#1`                                                                                | Pasti                               | **Jangan dihapus** tanpa konfirmasi pemilik data.                                          |
| `storage/app/public/commodities/UyC12TTD...png`                                                    | `UNUSED / UNCERTAIN`        | 551.986 byte, tidak ada di 7 path DB                                                                                                                      | Mungkin                             | **Jangan dihapus.**                                                                        |
| `storage/app/private/iso-17025/nonconformity-evidence/PfutCPqu...pdf`                              | `UNCERTAIN` aktif           | Ditulis 11/24/2026 10:52:19 saat audit berlangsung                                                                                                        | Pasti                               | **Jangan dihapus**; storage masih aktif dipakai pihak lain.                                |
| `storage/framework/testing/disks/local/**`                                                         | `UNUSED` residu test        | File 0/13 byte dari `Storage::fake()`                                                                                                                     | Pasti                               | Tidak disentuh audit ini.                                                                  |
| `storage/framework/views` (155 file)                                                               | `DUPLICATE / UNUSED` cache  | 53 source path punya 2 compiled akibat `/` vs `\`; 1 pasangan hash identik                                                                                | Pasti                               | Cache dapat diregenerasi, tetapi `view:clear` tidak dijalankan tanpa persetujuan.          |
| `public/storage`                                                                                   | `UNUSED` belum ada          | `config/filesystems.php:76-78`; `Test-Path = False`                                                                                                       | Pasti                               | Bukan penghapusan; perlu `storage:link` saat deployment setelah approval.                  |
| `public/hot`                                                                                       | `UNUSED` artefak dev        | Berisi `https://sim-bpt.test:5173`, ditulis 11/24/2026 08:07                                                                                              | Pasti                               | Tidak disentuh audit ini.                                                                  |
| `resources/js/pages/1bridage/brigade-services/index.tsx:1-2`                                       | `SHARED / ACTIVE`           | Dipakai `routes/web.php:58` lewat `Route::inertia('layanan-brigade', '1bridage/brigade-services/index')`                                                  | Pasti                               | Pertahankan meski nama janggal.                                                            |
| 25 shim `resources/js/pages/bridage/**`                                                            | `SHARED / ACTIVE`           | 25 referensi `Inertia::render('bridage/...')`, mis. `BastController.php:37`, `StockController.php:95`, `DashboardController.php:178`                      | Pasti                               | Pertahankan; bukan file usang.                                                             |
| `IsoManagement`, `Laboratory`, `MasterData`, `OptReporting`, `System`, `UserManagement`, `Brigade` | `SHARED / ACTIVE`           | Menjadi target re-export shim, mis. `iso-17025/index.tsx:1`, `master/index.tsx:1`, `dashboard.tsx:1`, `bridage/assets/index.tsx:1`                        | Pasti                               | Jangan hapus hanya karena tidakada referensi langsung.                                     |
| Tabel `iso_documents`, `iso_nonconformities`, `iso_record_archives`, `iso_lhu_amendments`          | `UNCERTAIN`                 | Semua 0 baris, tetapi ada file upload terkait                                                                                                             | Pasti kosong / mungkin tidak aktif  | Pertahankan data dan file.                                                                 |

Rekonsiliasi storage menunjukkan angka masih berubah selama audit: 78 → 79 → **80 file upload**, NCR nol-byte 64 → 67 → **68**, orphan 66 → 69 → **70**. Karena masih ada penulisan file eksternal, angka ini **tidak boleh** dipakai sebagai dasar penghapusan.

### 7.2 Frontend UI, CSS, assets — selesai; verifikasi Dinamis masih berjalan

Fakta penentu: `resources/views/app.blade.php:36` memuat page Inertia secara dinamis melalui `@vite([... "resources/js/pages/{$page['component']}.tsx"])`. Shim 2 baris tetap dibutuhkan walaupun pencarian teks kosong. Inventori: 205 file page, 104 shim (102 shim 2 baris + 2 shim 1 baris), 102 target render, 103 target import.

| Objek                                                                                                                    | Klasifikasi                 | Bukti                                                                                                                                                                                  | Keyakinan                    | Tindakan                                                                    |
| ------------------------------------------------------------------------------------------------------------------------ | --------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------- | --------------------------------------------------------------------------- |
| 104 shim di `resources/js/pages/**`                                                                                      | `ACTIVE / SHARED`           | Dirender controller, `Route::inertia` (`routes/web.php:51,470,531,665`; `routes/settings.php:26`), dan `@vite` (`app.blade.php:36`); `DESIGN_SYSTEM.md:212-213` sengaja mempertahankan | Pasti                        | Pertahankan semua.                                                          |
| Implementasi kanonik PascalCase (`Brigade`, `MasterData`, `IsoManagement`, `Laboratory`, `OptReporting`, `System`, dll.) | `SHARED`                    | Target `export { default }` shim di atas                                                                                                                                               | Pasti                        | Bukan duplikat; pertahankan.                                                |
| `resources/js/pages/1bridage/brigade-services/index.tsx:1-2`                                                             | `ACTIVE` typo               | `routes/web.php:58` merender `'1bridage/brigade-services/index'`                                                                                                                       | Pasti                        | Pertahankan; rename hanya bersamaan dengan route.                           |
| `resources/js/pages/bridage/brigade-services/index.tsx:1-2`                                                              | `UNUSED / DUPLICATE`        | Tidak ada render, `@vite`, atau import; route memakai saudara typo `1bridage/...`                                                                                                      | Pasti statis                 | Kandidat hapus setelah verifikasi Dinamis.                                  |
| `resources/js/pages/iso-17025/test-parameters/parameter-form.tsx:1`                                                      | `UNUSED`                    | Hanya re-export `components/forms/ParameterForm`; kanonik dipakai `Laboratory/TestParameters/Create.tsx:3` dan `Edit.tsx:7`                                                            | Pasti statis                 | Kandidat hapus setelah verifikasi Dinamis.                                  |
| `resources/js/pages/master/users/user-form.tsx:1`                                                                        | `UNUSED`                    | Hanya re-export `components/forms/UserForm`; kanonik dipakai `UserManagement/Users/Create.tsx:1` dan `Edit.tsx:1`                                                                      | Pasti statis                 | Kandidat hapus setelah verifikasi Dinamis.                                  |
| `pages/OptReporting/SeranganOpt/Index.tsx:5-7`, `pages/SeranganOPT/Index.tsx:1-2`                                        | `ACTIVE / LEGACY` prototipe | `routes/web.php:665-666` dan menu `navigation.ts:313` aktif; komentar menyatakan belum terhubung DB/API                                                                                | Pasti                        | **Dipertahankan dulu**; butuh keputusan produk, bukan penghapusan mendadak. |
| `pages/OptReporting/DpiReporting/Index.tsx:74-105,126,141`, `pages/dpi-reporting/index.tsx:1-2`                          | `ACTIVE / LEGACY` prototipe | `routes/web.php:166-168`; `handleSubmit` hanya `setNotice(true)`; teks menyatakan belum disimpan                                                                                       | Pasti                        | **Dipertahankan dulu**; butuh keputusan produk.                             |
| `components/app-header.tsx:1-32,80,182`, `nav-main.tsx:1-13`, `nav-footer.tsx:1-13`, `delete-user.tsx:1-40`              | `LEGACY / UNUSED` starter   | Nol import; layout aktif lewat `app-layout.tsx:2` → `app/app-sidebar-layout.tsx:1-6` → `app-sidebar-header.tsx`; navigasi aktif dari `config/navigation.ts`                            | Pasti                        | Kandidat hapus setelah verifikasi Dinamis.                                  |
| `components/ui/select.tsx:1-3`                                                                                           | `UNUSED / tersedia`         | Nol import langsung; kanonik `components/shared/form/select.ts:1-3` (`NativeSelect`); dokumentasi menyebut Radix tersedia untuk kasus khusus                                           | Pasti unused / mungkin hapus | **Perlu keputusan**; jangan hapus sebelum konfirmasi.                       |
| `components/ui/placeholder-pattern.tsx`, `icon.tsx`, `toggle-group.tsx:5`, `toggle.tsx`, `navigation-menu.tsx`           | `UNUSED` starter/Radix      | 0 import langsung untuk 3 pertama; `toggle` hanya dipakai `toggle-group`; `navigation-menu` hanya oleh `app-header` yang tak terpakai                                                  | Pasti/Mungkin                | Kandidat hapus setelah verifikasi Dinamis.                                  |
| `lib/confirm.ts:1-9`                                                                                                     | `LEGACY / UNUSED`           | `confirmAction` tanpa pemanggil; pengganti aktif `components/shared/feedback/use-confirm.tsx:9-15`                                                                                     | Pasti                        | Kandidat hapus.                                                             |
| `layouts/app/app-header-layout.tsx:5`, `auth/auth-card-layout.tsx:5`, `auth/auth-split-layout.tsx:5`                     | `UNUSED / DUPLICATE`        | Re-export deprecated, nol import; `DESIGN_SYSTEM.md:212-214` menyebut tidak aktif                                                                                                      | Pasti                        | Kandidat hapus setelah verifikasi Dinamis.                                  |
| `components/shared/index.ts:1-30`, `shared/form/select.ts:1`, `components/sim/**`                                        | `SHARED` kanonik/alias      | Barrel ke implementasi `sim/*`, dipakai banyak halaman; `DESIGN_SYSTEM.md:12,39-40` menetapkannya sebagai permukaan import                                                             | Pasti                        | Pertahankan.                                                                |
| 6 titik `window.confirm` (`sim/bast-detail.tsx:79`, 4 page aktif, `hooks/use-unsaved-changes-guard.ts:51`)               | `LEGACY` UX aktif           | Masih dirender pada UI produksi                                                                                                                                                        | Pasti                        | Utang aksesibilitas/UX; **bukan penghapusan file**.                         |
| Palet hard-coded                                                                                                         | `LEGACY` utang desain       | 1.047 kemunculan di `pages/**` (1.166 termasuk `components/**` + `lib/**`, 101 file); `DESIGN_SYSTEM.md:60` melarang palet baru                                                        | Pasti                        | Utang desain; tidak dibahasakan sebagai cleanup file.                       |
| 7 `<Button size="icon">` tanpa `aria-label`                                                                              | `LEGACY` a11y               | 4 tanpa nama aksesibel, 3 hanya `title`; `DESIGN_SYSTEM.md:131,205` mewajibkan `aria-label`                                                                                            | Pasti                        | Utang aksesibilitas; tidak dihapus.                                         |
| `public/hot:1`                                                                                                           | `UNCERTAIN` artefak dev     | Penanda HMR Vite `https://sim-bpt.test:5173`                                                                                                                                           | Mungkin                      | Tidak disentuh tanpa verifikasi lingkungan.                                 |
| `public/favicon.ico`, `favicon.svg`, `apple-touch-icon.png`                                                              | `ACTIVE`                    | Direferensikan `resources/views/app.blade.php:29-31`                                                                                                                                   | Pasti                        | Pertahankan.                                                                |
| `resources/js/routes/**` (94 file), `actions/**` (87 file), `wayfinder/index.ts`                                         | `SHARED` generated          | Dihasilkan plugin `vite.config.ts:15`; dipakai `System/Welcome/Index.tsx:16` dan `settings/Account/Profile.tsx:2`                                                                      | Pasti                        | Jangan hapus manual; hanya lewat generator.                                 |
| Dokumen `DESIGN_SYSTEM.md`, `TAHAP9_*.md`, `CRUD_BUSINESS_LOGIC_*.md`                                                    | `SHARED / UNCERTAIN` arsip  | Saling merujuk, mis. `TAHAP9_FINAL_REPORT.md:5`, `CRUD_BUSINESS_LOGIC_REPORT.md:3`                                                                                                     | Mungkin                      | Pertahankan tanpa kebijakan arsip.                                          |
| `resources/js/pages/auth/register.tsx` tidak ada                                                                         | `UNCERTAIN` celah           | `app/Providers/FortifyServiceProvider.php:70` merender `'auth/register'`; registrasi sedang nonaktif (`TAHAP9_AUDIT.md:159`)                                                           | Pasti absennya               | Ini file hilang, bukan sisa lama; jangan "dibersihkan".                     |

Catatan: subagent frontend masih menjalankan verifikasi reachability Dinamis (import graph dari entry point + target render). Hasilnya belum masuk; kandidat hapus di atas belum dieksekusi.

### 7.3 Hooks, API services, utilities, tests, dokumentasi — selesai

| Objek                                                                                                                                                                                                                                                                    | Klasifikasi                   | Bukti                                                                                                                                                                        | Keyakinan                                                   | Tindakan                                                                         |
| ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ----------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------- | -------------------------------------------------------------------------------- |
| `hooks/use-auth.ts:17`, `use-pagination.ts:22`, `use-filters.ts:17`, `use-search.ts:22`, `use-modal.ts:19`, `use-loading.ts:13`, `use-notification.ts:13`, `use-unsaved-changes-guard.ts:20`, `use-two-factor-auth.ts:20,22`                                             | `ACTIVE`                      | Dipakai halaman/komponen produksi, mis. `OptReportRecap/Index.tsx:20-21`, `Laboratory/Samples/Index.tsx:11`, `MasterData/Commodities/Form.tsx:20`, `manage-two-factor.tsx:8` | Pasti                                                       | Pertahankan. Koreksi fakta lama bahwa hook ini hanya dipakai test.               |
| `hooks/use-debounce.ts:7`, `use-disclosure.ts:12`, `use-media-query.ts:4`, `use-mobile.tsx:6`, `use-current-url.ts:29`, `use-initials.tsx:9`, `use-mobile-navigation.ts:5`, `use-clipboard.ts:8`, `use-appearance.tsx:73,90`, `use-flash-toast.ts:6`, `use-toast.ts:2-3` | `ACTIVE`                      | Pemakaian internal/runtime, mis. `use-search.ts:2,28`, `ui/sidebar.tsx:23`, `app.tsx:4`, `ui/sonner.tsx:1,8`, `api/hooks/use-api-mutation.ts:3`                              | Pasti                                                       | Pertahankan.                                                                     |
| `api/hooks/use-api-query.ts:43`, `use-api-mutation.ts:30`, `use-auth-api.ts:14`, `use-file-upload.ts:23`, barrel `api/hooks/index.ts:1-4`                                                                                                                                | `SHARED`                      | Test `api/api-hooks.test.tsx:26,37,104`; kontrak `API_INTEGRATION.md:24,67-70`; `useApiMutation` dipakai internal oleh `use-auth-api.ts`                                     | Pasti tanpa konsumen halaman / sedang untuk keputusan akhir | Pertahankan sebagai kontrak Tahap 7.                                             |
| `hooks/use-local-storage.ts:13`, `use-previous.ts:4`, `use-toggle.ts:10`, `use-selection.ts:19`, `use-sorting.ts:19`, `use-permission.ts:15`                                                                                                                             | `UNUSED`                      | Hanya test + barrel: `hooks/common.test.tsx`, `hooks/data.test.tsx`, `hooks/form-auth.test.tsx`, `hooks/index.ts`                                                            | Pasti                                                       | Kandidat review; jangan hapus sebelum keputusan API hook/state.                  |
| `hooks/index.ts:1-34`                                                                                                                                                                                                                                                    | `UNUSED`                      | Barrel tidak memiliki import konsumen; ekspor di dalamnya sebagian aktif lewat jalur langsung                                                                                | Pasti                                                       | Kandidat review barrel saja, bukan hook aktif di dalamnya.                       |
| `api/index.ts:1-45`, `api/endpoints/index.ts:1-12`, `api/services/index.ts:1-26`                                                                                                                                                                                         | `SHARED`                      | Kontrak publik/internal Tahap 7                                                                                                                                              | Pasti                                                       | Pertahankan lapisan API.                                                         |
| `api/services/opt.service.ts:33,62,102,139`                                                                                                                                                                                                                              | `ACTIVE`                      | Dipakai 3 halaman produksi: `OptReportRecap/Create.tsx:12,284`, `OptAreaRecap/Create.tsx:12,179`, `DpiReportRecap/Create.tsx:5,249`                                          | Pasti                                                       | Pertahankan; koreksi klaim lama “API tidak dipakai”.                             |
| `documentation.service.ts:55-56` (`galleryService`), `document.service.ts:9-16`, `notification.service.ts:1-4`, `file.service.ts:105-157` (`downloadFile`, `previewFile`, `fileService`, `fileRoutes`), `api/services/shared.ts:18-24` (`apiSend`)                       | `DUPLICATE / UNUSED`          | Alias/facade tanpa konsumen produksi; `API_INTEGRATION.md:177` menyatakan Gallery tidak aktif                                                                                | Pasti/Sedang                                                | Kandidat review; bukan sampah aktif.                                             |
| `api/cache.ts:14,26,31,46` / `clearApiCache()`                                                                                                                                                                                                                           | `SHARED`                      | Hanya test `api/api.test.ts:4,79,87`, `api/api-hooks.test.tsx:25,29`; tidak dipanggil saat logout `user-menu-content.tsx:55`                                                 | Pasti                                                       | Pertahankan kontrak; wiring logout adalah perubahan terpisah, bukan penghapusan. |
| `lib/format.ts:1-190`, `lib/opt-area.ts:11-122`, `lib/utils.ts:6-12`                                                                                                                                                                                                     | `ACTIVE`                      | 57 import `@/lib/format`; 4 halaman OPT memakai `opt-area`; `cn`/`toUrl` dipakai luas                                                                                        | Pasti                                                       | Pertahankan.                                                                     |
| `lib/format.ts:184-190` (`percent`), `lib/opt-area.ts:72-74` (`AREA_FIELD_NAMES`)                                                                                                                                                                                        | `UNUSED` ekspor               | Tidak ada pemanggil                                                                                                                                                          | Pasti                                                       | Kandidat review ekspor, bukan file.                                              |
| `components/shared/feedback/use-confirm.tsx:16`                                                                                                                                                                                                                          | `ACTIVE`                      | 26 pemakaian halaman, mis. `Users/Index.tsx:35`, `Verification/Show.tsx:52`, `Regions/Index.tsx:98`                                                                          | Pasti                                                       | Pertahankan sebagai pengganti `window.confirm`.                                  |
| `components/shared/feedback/toast.ts:1-2` vs `hooks/use-toast.ts:1-3`                                                                                                                                                                                                    | `DUPLICATE`                   | Keduanya mengekspor `toast` Sonner + `useFlashToast`; konsumen nyata memakai `hooks/use-toast.ts` dan `hooks/use-flash-toast.ts`                                             | Pasti                                                       | Tandai alias duplikat; perhatikan aturan T6: `toast` hanya re-export `sonner`.   |
| `config/route-map.ts:87-113`                                                                                                                                                                                                                                             | `LEGACY` nonaktif             | `blog.index`, `blog.show`, `gallery.index` ber-`enabled:false`; filter `activeRoutes` di `:641-644`; tidak ada rute Blog/Gallery                                             | Pasti                                                       | Pertahankan definisi nonaktif; jangan aktifkan.                                  |
| `config/route-map.ts:674-684` (`routePath`), `:46,665-671` (`routeGroups`, `getRouteByName`, `getRoutesByGroup`)                                                                                                                                                         | `UNUSED`                      | `routePath` hanya diimpor/dire-ekspor `navigation.ts:35,641`, tanpa pemanggil; `ROUTING.md:47,58` mendokumentasikan tetapi bukan konsumen runtime                            | Pasti/Sedang                                                | Kandidat review; koreksi narasi dokumen.                                         |
| `config/route-map.ts:602,641-663,735`, `config/navigation.ts:58,66,84,407,433,465,483,541,576,582,618,623`                                                                                                                                                               | `ACTIVE`                      | Dipakai `app-sidebar.tsx`, `app-layout.tsx`, `settings/layout.tsx`, `public-header.tsx`, `public-footer.tsx`                                                                 | Pasti                                                       | Pertahankan.                                                                     |
| `resources/js/test/setup.ts:1-3`, `render-hook.tsx:13-61`                                                                                                                                                                                                                | `ACTIVE`                      | `vite.config.ts:42-46`; dipakai 5 file test                                                                                                                                  | Pasti                                                       | Pertahankan.                                                                     |
| `tests/TestCase.php:10-14`, `tests/Feature/ExampleTest.php:3-6`, `tests/Feature/Auth/RegistrationTest.php:5-7`, `scripts/restore-drill.php`                                                                                                                              | `ACTIVE / SHARED`             | `skipUnlessFortifyHas` dipakai 10 test; smoke test home aktif; registrasi skipped karena fitur nonaktif; restore drill didokumentasikan                                      | Pasti                                                       | Pertahankan. Jangan hapus test hanya karena skipped.                             |
| `tests/Pest.php:32-34,47-50` (`toBeOne`, `something`), `tests/Unit/ExampleTest.php:3-4`                                                                                                                                                                                  | `UNUSED` scaffold             | Tidak ada pemanggil / hanya `expect(true)->toBeTrue()`                                                                                                                       | Pasti                                                       | Kandidat review stub.                                                            |
| Dokumen `API_INTEGRATION.md:142`, `ROUTING.md:47,58`, `STATE_MANAGEMENT.md:196-201,213`, `CRUD_BUSINESS_LOGIC_AUDIT.md:101`, `CRUD_BUSINESS_LOGIC_REPORT.md:95`                                                                                                          | `SHARED` perlu koreksi narasi | Klaim penggunaan hook/API sudah tidak presisi; kontrak dan artefak tetap dipertahankan                                                                                       | Pasti                                                       | Jangan hapus dokumen; koreksi factual dapat dilakukan terpisah.                  |
| `USER_GUIDE.md`, `ADMIN_GUIDE.md`, `TAHAP9_*.md`, `TAHAP9.5_CLASSIFICATION_REPORT.md`                                                                                                                                                                                    | `PROTECTED`                   | Dokumentasi pengguna dan artefak Tahap 9/9.5                                                                                                                                 | Pasti                                                       | Pertahankan.                                                                     |

Temuan paling penting: duplikasi page tree sebagian besar adalah kompatibilitas rute aktif, bukan sisa website lama. Sisa yang benar-benar tanpa konsumen lebih banyak berupa alias/facade, barrel, hook test-only, dan ekspor mati.

### 7.4 Routes, backend, konfigurasi, dependencies — selesai

| Objek                                                                                                                                                          | Klasifikasi               | Bukti                                                                                                                                                                       | Keyakinan                                    | Tindakan                                                                   |
| -------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------- | -------------------------------------------------------------------------- |
| Route + controller inti                                                                                                                                        | `ACTIVE / SHARED`         | `routes/web.php:1-705`, `routes/settings.php:8-34`; 294 pasangan `controller@method`, 305 nama route unik, 0 duplikat verb+URI, 56 controller semua punya referensi         | Pasti                                        | Pertahankan.                                                               |
| `IsoInternalAuditController::storeChecklistItem`                                                                                                               | `ACTIVE / SHARED`         | Dipakai 2 route berbeda (`web.php:213-214`, `:227-228`) untuk alur audit dan kelola checklist                                                                               | Pasti                                        | Bukan duplikat usang; pertahankan.                                         |
| Middleware + provider                                                                                                                                          | `ACTIVE`                  | `bootstrap/app.php:23-37`, `bootstrap/providers.php:6-9`, `app.blade.php:2,10`; hanya `AppServiceProvider` + `FortifyServiceProvider`                                       | Pasti                                        | Pertahankan.                                                               |
| `Fortify::registerView(...)`                                                                                                                                   | `LEGACY / UNUSED` minor   | `FortifyServiceProvider.php:70-72`; `Features::registration()` tidak aktif; test registrasi skipped; page `auth/register` tidak ada                                         | Pasti                                        | Kandidat review; jangan hapus dalam audit ini.                             |
| SSR Inertia                                                                                                                                                    | `LEGACY / UNCERTAIN`      | `config/inertia.php:18-23` aktif dengan URL 13714; tidak ada entry `resources/js/**/*ssr*`, bundle `bootstrap/ssr`, atau proses `inertia:start-ssr`; script `build:ssr` ada | Mungkin                                      | Review; jangan matikan tanpa konfirmasi deployment.                        |
| ENV `PULSE_ENABLED`, `TELESCOPE_ENABLED`, `NIGHTWATCH_ENABLED`                                                                                                 | `UNUSED` template test    | `phpunit.xml:32-34`; tidak ada package Pulse/Telescope/Nightwatch di dependency langsung; Nightwatch `false` di `boost.json:5`                                              | Pasti                                        | Kandidat cleanup test-only; **tidak menyentuh `.env`**.                    |
| `config/services.php` Postmark/Resend/SES/Slack                                                                                                                | `SHARED / UNUSED default` | `services.php:17-36`; pemakaian nyata hanya OpenAI (`BrigadeAssistant.php:25,32`, `AssistantController.php:48`); AWS keys dipakai bersama S3/cache/queue                    | Pasti tanpa konsumen / sedang untuk tindakan | Pertahankan; jangan hapus ENV produksi.                                    |
| `VITE_API_BASE_URL`, `VITE_API_TIMEOUT_MS`                                                                                                                     | `ACTIVE` bersyarat        | `.env.example:9-10`; hanya dipakai `api/config.ts`, `api/services/shared.ts`, `api/client.ts` untuk `rawJsonRequest`                                                        | Pasti                                        | Pertahankan sesuai kontrak T7; `.env` lokal tidak diubah.                  |
| Passkey endpoint + session/CSRF/JSON                                                                                                                           | `ACTIVE`                  | `routes/settings.php:29-34`; guard hanya `web` session; JSON untuk `api/*`/`expectsJson` dengan penanganan 419                                                              | Pasti                                        | Pertahankan; bukan Sanctum/CORS.                                           |
| `package-lock.json` + `pnpm-lock.yaml`                                                                                                                         | `DUPLICATE`               | CI `.github/workflows/tests.yml:34-38` menjalankan `npm install`; tidak ada invokasi pnpm                                                                                   | Pasti                                        | **Jangan hapus lockfile mana pun**; standarisasi perlu keputusan terpisah. |
| `bootstrap/cache/packages.php`, `services.php`                                                                                                                 | `SHARED / generated`      | Hasil `package:discover`; tidak ada provider Sanctum/CORS/Telescope/Pulse                                                                                                   | Pasti                                        | Jangan edit manual; regenerate bila perlu.                                 |
| 3 layout deprecated                                                                                                                                            | `LEGACY / DUPLICATE`      | `layouts/app/app-header-layout.tsx:1-5`, `auth/auth-card-layout.tsx:1-5`, `auth/auth-split-layout.tsx:1-5`; nol import; `DESIGN_SYSTEM.md:214-215`, `ROUTING.md:86-87`      | Pasti                                        | Kandidat review; sengaja dipertahankan untuk kompatibilitas lama.          |
| Starter components `app-header`, `nav-main`, `nav-footer`, `delete-user`, `ui/toggle*`, `ui/navigation-menu`                                                   | `LEGACY / UNUSED`         | Tidak ada import aktif; rantai konsumsinya hanya wrapper → wrapper → starter yang tak dipakai                                                                               | Sedang–Pasti                                 | Kandidat setelah verifikasi dinamis.                                       |
| `ui/select` / Radix Select                                                                                                                                     | `UNCERTAIN` bukan unused  | Tidak diimpor aktif, tetapi `DESIGN_SYSTEM.md:113`, `STATE_MANAGEMENT.md:309` menyatakan sengaja tersedia untuk kasus khusus                                                | Sedang                                       | **Pertahankan**, jangan masukkan daftar hapus.                             |
| Command `app:backup`, `app:verify-backup`                                                                                                                      | `UNCERTAIN`               | `BackupApplication.php:13`, `VerifyBackup.php:11`, `routes/console.php:11-21`; tidak masuk schedule, tapi operasional manual                                                | Sedang                                       | Pertahankan sampai owner menyatakan tidak dipakai.                         |
| Dependency `laravel/chisel`, `concurrently`, `@laravel/multiplex`, `@radix-ui/react-navigation-menu`, `@radix-ui/react-toggle`, `@radix-ui/react-toggle-group` | `UNUSED`                  | Hanya manifest/lock atau konsumen yang sendiri tak terpakai                                                                                                                 | Pasti/Sedang                                 | Kandidat review; belum dihapus.                                            |
| Dependency `mockery`, `faker`, `larastan`, `pint`, `typescript`, `@types/*`, `babel-plugin-react-compiler`, tooling build/test                                 | `SHARED / ACTIVE`         | Dipakai Pest, factory, `phpstan.neon`, script lint/type, `vite.config.ts`                                                                                                   | Pasti                                        | Jangan dilaporkan unused.                                                  |
| `laravel/sail`                                                                                                                                                 | `UNCERTAIN`               | Tidak ada `docker-compose*`, `boost.json:6` false, tetapi tool dev opsional                                                                                                 | Sedang                                       | Jangan hapus tanpa konfirmasi tim.                                         |

## 8. Kandidat Aman Dihapus

**Batch 1 telah dieksekusi: 16 file dihapus.** Rincian dan hash ada di `TAHAP9.5_CLEANUP_MANIFEST.md`. Status kandidat:

- Dari database/storage: tidak ada. Semua orphan/double/upload masuk `UNCERTAIN` dan dilarang dihapus tanpa konfirmasi.
- Dari frontend: 16 file terhapus terdiri dari 3 layout deprecated, `lib/confirm.ts`, 4 komponen starter, 5 primitive UI tak terpakai, dan 3 page-shim orphan. Verifikasi mencakup import statis/dinamis, target render Inertia, barrel UI, dan dokumentasi.
- Dari hooks/API/utils: kandidat berupa alias/facade, barrel tanpa konsumen, hook test-only, ekspor mati, dan stub test masih tahap review, tidak dieksekusi.
- Dari routing/config/dependencies: kandidat ENV template test, closure registrasi Fortify, dan dependency tak berkonsumen masih tahap review. Inti route/controller/middleware/provider dinyatakan sehat dan dipertahankan.

## 9. Kandidat Perlu Keputusan / `UNCERTAIN`

Dari database/storage:

- 68 PDF NCR nol-byte beserta file yang baru ditulis saat audit.
- PDF formulir kerja duplikat hash.
- PNG komoditas orphan.
- Inkonsistensi region seeder demo.
- Tabel ISO kosong tetapi memiliki file upload terkait.
- Apakah `public/hot`, cache `storage/framework/views`, dan residu `Storage::fake()` boleh dibersihkan setelah approval.

Dari frontend:

- 3 page dan komponen starter/layout yang semula masuk daftar ini sudah diverifikasi dan dihapus di Batch 1; tidak ada lagi yang perlu keputusan untuk grup tersebut.
- `components/ui/select.tsx` — kanonik `NativeSelect` tersedia, tetapi dokumentasi menyebut Radix sengaja tersedia untuk kasus khusus.
- Halaman prototipe DPI dan Serangan OPT — aktif di menu tetapi tidak menyimpan data; ini keputusan produk, bukan penghapusan teknis.
- `resources/js/pages/auth/register.tsx` tidak ada sementara provider merender nama tersebut — celah konfigurasi, bukan file lama.
- Arsip dokumentasi Tahap 8/9 — perlu kebijakan retensi, bukan duplikat yang aman dibuang.

Dari hooks/API/utils:

- `components/ui/select.tsx` dan alias `shared/form/select.ts` — dokumentasi menyebut Radix tersedia untuk kasus khusus.
- `galleryService`, `documentService`, `notificationService`, `fileService`/`fileRoutes`, `apiSend`, `shared/feedback/toast.ts` — alias/facade kompatibilitas.
- Hook test-only `useLocalStorage`, `usePrevious`, `useToggle`, `useSelection`, `useSorting`, `usePermission` serta barrel `hooks/index.ts`.
- Ekspor mati `percent()`, `AREA_FIELD_NAMES`, `routePath`, `getRouteByName`, `getRoutesByGroup`, `routeGroups`.
- Stub `tests/Pest.php` dan `tests/Unit/ExampleTest.php`.
- Entri Blog/Gallery `enabled:false` dan konfigurasi registrasi yang nonaktif — keputusan fitur, bukan cleanup.
- Narasi dokumen yang perlu dikoreksi (`API_INTEGRATION.md`, `ROUTING.md`, `STATE_MANAGEMENT.md`, `CRUD_BUSINESS_LOGIC_*.md`) — koreksi faktual terpisah, bukan penghapusan artefak.

Dari routing/config/dependencies:

- Konfigurasi SSR Inertia aktif tanpa entry/bundle SSR — perlu konfirmasi deployment.
- Command operasional `app:backup` dan `app:verify-backup` — bukan sisa website lama.
- `laravel/sail` — tool dev opsional, perlu konfirmasi tim.
- Duplikasi `package-lock.json` + `pnpm-lock.yaml` — jangan hapus lockfile tanpa standarisasi.
- `config/services.php` default Laravel dan konfigurasi auth/session/CSRF/fortify aktif — dipertahankan.

File dalam kategori ini tidak akan dihapus.

## 10. Keputusan Cleanup

Laporan klasifikasi dibuat dan diselesaikan terlebih dahulu. Setelah itu, Batch 1 dijalankan dengan ruang lingkup hanya file yang klasifikasinya `LEGACY`, `UNUSED`, atau `DUPLICATE` dan memiliki bukti konsumen kosong dari beberapa auditor.

Hasil validasi pasca-cleanup:

| Gate                         | Baseline                                   | Pasca-cleanup             | Status              |
| ---------------------------- | ------------------------------------------ | ------------------------- | ------------------- |
| `php artisan test --compact` | 208 / 206 lolos / 2 skip / 2149 assertions | Sama                      | Lolos               |
| `npm test`                   | 7 file / 40 test                           | Sama                      | Lolos               |
| `npm run types:check`        | Lolos                                      | Lolos                     | Lolos               |
| `npm run build`              | Sukses, 3275 modul                         | Sukses, 3272 modul        | Lolos               |
| `php artisan route:list`     | 340 route                                  | 340 route                 | Lolos               |
| `npm run check`              | 95 file formatting                         | 95 file formatting        | Sama (pre-existing) |
| Pint                         | Gagal, utang pre-existing                  | Gagal, himpunan file sama | Sama (pre-existing) |
| PHPStan                      | 1199 findings                              | 1199 findings             | Sama (pre-existing) |

Tidak ada regresi yang terdeteksi. Penurunan 3 modul build sesuai dengan 3 page-shim yang dihapus. `npm run check` sempat menjadi 97 karena dua dokumen baru Tahap 9.5, lalu kedua dokumen tersebut dirapikan sehingga kembali ke 95.

Keputusan lanjutan: tidak ada penghapusan lebih lanjut dalam tahap ini. Seluruh kandidat `UNCERTAIN` dipertahankan, termasuk upload, migrasi, alias/facade API, hook test-only, dependency, dan konfigurasi yang masih memerlukan keputusan produk/ops.

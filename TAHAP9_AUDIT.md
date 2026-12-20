# Audit Tahap 9 — Testing & Optimization SIM-BPT

## 1. Ruang lingkup dan metode

Audit dilakukan sebelum perbaikan, dengan pendekatan paralel:

| Lapis                      | Sumber bukti                                                                                        | Status                    |
| -------------------------- | --------------------------------------------------------------------------------------------------- | ------------------------- |
| Backend & keamanan         | Inspeksi middleware, controller, policy, konfigurasi, lalu reproduksi memakai test                  | Selesai                   |
| Database, storage & backup | Pembacaan read-only dari `database/database.sqlite`, migrasi, konfigurasi filesystem, `storage/app` | Selesai                   |
| Testing & performa         | Inspeksi test suite, CI, konfigurasi Vite/PHPUnit, query count, pagination, cache                   | Selesai                   |
| Frontend                   | Inspeksi struktur `resources/js`, resolver Inertia, hook/state, API layer, manifest build           | Selesai (statik, 2 audit) |
| UI runtime                 | Preview pada lebar 375/768/1280/1536 px                                                             | Parsial — lihat catatan   |

Prinsip yang dipertahankan: **Inertia-native + JSON internal**, tanpa TanStack/SWR/Redux/Zustand, tanpa Sanctum/CORS/bearer/mock, URL dari Wayfinder, session+CSRF, `VITE_API_BASE_URL` hanya untuk `rawJsonRequest`, API layer additif. Tidak ada library baru, tema/desain baru, data palsu, atau perubahan data produksi.

## 2. Struktur dan arsitektur (hasil audit)

- Aplikasi Laravel 12 + Inertia React, halaman di-resolve lewat `resources/js/app.tsx:12-38` dan URL Wayfinder.
- API internal bersifat tambahan; request Inertia tetap same-origin dengan cookie session + CSRF.
- Tidak ada global state manager; state lokal/hook sudah sesuai konvensi Tahap 6/7 (`toast` re-export `sonner`, `useConfirm()` berbentuk `{ confirm, dialog }`, `NativeSelect` kanonik).
- Build menghasilkan page-level code splitting. Manifest mengandung direktori ganda (`Brigade/…` vs `bridage/…`, `IsoManagement/…` vs `iso-17025/…`, `MasterData/…` vs `master/…`). Dari 205 file halaman, 102 adalah shim 2 baris; keduanya menjadi chunk. **Belum aman dihapus** tanpa verifikasi.
- Typo `1bridage` tertanam di `routes/web.php:58` dan nama folder page; URL publik tidak berubah bila direname, tetapi belum diubah pada Tahap 9.
- Tidak ada `React.lazy` tambahan; tidak ditambahkan pada Tahap 9.
- Kontrak state sudah diperjelas: props Inertia tetap sumber utama; `resources/js/api/cache.ts` hanya cache `Map` ringan untuk `useApiQuery` pada endpoint JSON internal.
- API layer tetap additif: `credentials: 'same-origin'`, CSRF `X-CSRF-TOKEN`, tanpa Bearer/Sanctum/axios/TanStack/SWR/Redux/Zustand. Hanya `optService` yang dipakai 3 halaman produksi; hook API sebagian besar masih scaffold/test.
- Duplikasi permukaan toast/select, helper lama tak terpakai, dan pemakaian `window.confirm` pada 5 titik menjadi utang teknis frontend (bukan regresi Tahap 9).

## 3. Temuan keamanan

### 3.1 Kritis — sudah diperbaiki

**F-SEC-01: `role:admin` bisa dilewati oleh petugas.**
`app/Http/Middleware/EnsureRole.php` sebelumnya memeriksa `canAccessModule()` dan memetakan path ke modul. Petugas dengan grant modul tertentu dapat lolos dari rute `role:admin`. Direproduksi dengan `tests/Feature/RoleBoundaryTest.php`: `Expected 403 but received 200`.

Perbaikan: middleware sekarang **role-only**. Jika petugas memang perlu melihat riwayat distribusi, rute baca dipindah ke grup `module:brigade,reporting`; penulisan (`distributions.store`) tetap admin-only. Regression: 18/18 lolos.

**F-SEC-02: CSV injection pada export laporan.**
Nilai diawali `= + - @ Tab CR` bisa dibaca spreadsheet sebagai rumus. Ditutup dengan `app/Support/CsvExport.php` dan dipakai `ReportController::export()`. Angka tetap angka agar akurasi perhitungan tidak berubah.

**F-SEC-03: flag `must_change_password` tidak dihapus setelah ganti password.**
`SecurityController::update()` kini menulis `must_change_password => false`. Diuji di `Settings/SecurityTest.php`.

### 3.2 Tidak ditemukan eksploitable pada audit terbatas

- SQL injection: query memakai Eloquent/parameter binding; tidak ada concat SQL mentah pada jalur yang diperiksa.
- XSS: output Inertia/React ter-escape; tidak ditemukan `dangerouslySetInnerHTML` pada jalur sensitif yang diaudit.
- CSRF: request Inertia/POST memakai perlindungan Laravel; tidak ada penghapusan middleware CSRF.
- Path traversal: unduhan memakai `Storage::download`/path tetap; tidak ditemukan path dari input bebas pada jalur yang diaudit.
- Info leakage: `APP_DEBUG=true` pada lingkungan saat ini berisiko jika dipakai produksi (lihat F-OPS-01).

### 3.3 Residual keamanan

| ID       | Keparahan | Temuan                                                                                                                                                                                                             | Bukti                                                                      | Tindakan                                                                                                               |
| -------- | --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| F-SEC-04 | Tinggi    | Upload sensitif sebagian masih di disk `public` (`PesticideRequestController`, `ProcurementController`, `ActivityDocumentationController`, `DpiReportController`, `CommodityController`, `BrigadeAssetController`) | Inspeksi controller                                                        | Belum diubah; butuh migrasi ke disk `local` + endpoint unduh terotorisasi. Jangan diubah tanpa uji unduh lintas modul. |
| F-SEC-05 | Tinggi    | Controller admin tidak punya defense-in-depth `abort_unless($request->user()->isAdmin(), 403)`                                                                                                                     | Inspeksi controller                                                        | Arsitektur sudah aman via middleware setelah F-SEC-01; penambahan menyeluruh ditunda agar tidak menggandakan aturan.   |
| F-SEC-06 | Tinggi    | Konfigurasi produksi belum hardened: `APP_ENV=local`, `APP_DEBUG=true`, `LOG_LEVEL=debug`, `SESSION_SECURE_COOKIE` belum diset                                                                                     | `.env` saat ini, `.env.example:1-26,35-39`                                 | Checklist produksi dibuat; `.env` lokal tidak diubah agar preview tidak rusak.                                         |
| F-SEC-07 | Sedang    | `public/storage` symlink belum ada                                                                                                                                                                                 | `Test-Path public/storage = False`                                         | Masuk deployment checklist; perlu `php artisan storage:link`.                                                          |
| F-SEC-08 | Rendah    | `store()` pada beberapa upload tidak mengecek hasil `false` meski disk `throw=false`                                                                                                                               | `IsoRecordArchiveController`, `IsoTestRequestController`, `BastController` | Dicatat; validasi `mimes`/`max` sudah ada.                                                                             |

## 4. Temuan database, storage, dan backup

### 4.1 Keadaan saat ini (read-only)

| Pemeriksaan                       | Hasil                                                     |
| --------------------------------- | --------------------------------------------------------- |
| File migrasi / baris `migrations` | 46 / 46, pending 0, stale 0                               |
| Tabel aplikasi                    | 84                                                        |
| Foreign key                       | 185 (CASCADE 47, RESTRICT 47, SET NULL 91)                |
| `PRAGMA foreign_key_check`        | 0 pelanggaran                                             |
| Unique index                      | 56                                                        |
| Kolom soft-delete                 | 0                                                         |
| Lokasi `DB::transaction`          | 80                                                        |
| Baris session / cache / jobs      | 36 / 12 / 0                                               |
| File di `storage/app`             | 78                                                        |
| Path file yang ditemukan di DB    | 10                                                        |
| Indikasi file orphan              | 66 (64 PDF NCR, 1 PDF formulir kerja, 1 gambar komoditas) |
| Backup sebelum Tahap 9            | **Tidak ada**                                             |

### 4.2 Kritis — sudah diperbaiki

**F-DB-01: tidak ada mekanisme backup/restore.**
Ditambahkan:

- `app/Support/Backup/SQLiteBackup.php` — `VACUUM INTO` + inspeksi integritas/FK/migrasi.
- `php artisan app:backup [--path=…]` — snapshot DB + `storage/app` + `manifest.json` berisi checksum SHA-256.
- `php artisan app:verify-backup <dir>` — verifikasi checksum, integritas, FK, dan daftar migrasi.
- `scripts/restore-drill.php` — restorasi simulasi **hanya ke direktori temp**, tidak pernah ke DB produksi.
- `tests/Unit/SQLiteBackupTest.php`.

Bukti drill: backup 78 berkas/84 tabel/46 migrasi; verifikasi lolos; restore drill `RESTORE_DRILL_OK`; `migrate:status` pada salinan 46/46 `Ran`.

### 4.3 Residual database

| ID      | Keparahan | Temuan                                                                                         | Tindakan                                                                         |
| ------- | --------- | ---------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------- |
| F-DB-02 | Tinggi    | SQLite produksi dipakai bersama session/cache/queue; copy file mentah berisiko saat ada writes | `VACUUM INTO` dipakai untuk backup; pisahkan store di produksi jika memungkinkan |
| F-DB-03 | Tinggi    | 66 indikasi file orphan; file tidak masuk backup DB                                            | Rekonsiliasi DB vs storage pada salinan, jangan hapus langsung di produksi       |
| F-DB-04 | Sedang    | 138 kolom FK tanpa index dengan kolom FK sebagai prefix                                        | Rencanakan migrasi index baru; uji pada salinan                                  |
| F-DB-05 | Sedang    | Unik `commodities.code`, `opt_targets.code`, `opt_targets.name` hanya di validasi aplikasi     | Tambah unique/partial index setelah verifikasi duplikat                          |
| F-DB-06 | Sedang    | Tidak ada soft delete/restore; `archive` hanya mengubah status                                 | Jangan klaim restore tersedia; gunakan backup untuk pemulihan                    |
| F-DB-07 | Sedang    | Operasi file+DB belum atomic pada beberapa controller                                          | Pola: simpan file → commit DB → hapus file lama; cleanup saat exception          |
| F-DB-08 | Rendah    | Auto-migrate saat `composer setup` dapat mengubah DB produksi                                  | Dilarang di checklist deploy produksi                                            |

## 5. Temuan testing dan performa

### 5.1 Yang sudah kuat

- 208 test PHP, 206 lolos, 2 skipped, 2149 assertions.
- 40 test JS pada 7 file, semua lolos.
- Modul inti memiliki test fungsional: auth, profil/keamanan, role boundary, dashboard, pestisida, wilayah, komoditas, stok/ledger, pengadaan/penerimaan, aset & bantuan Brigade, OPT/DPI, rekap area OPT, ISO 17025, dokumen/audit/QC/sampel ISO.
- `OptAreaImporter` punya regression query count: 60 baris < 30 query.

### 5.2 Gap automation dan coverage

| ID        | Keparahan     | Temuan                                                                                                                                                                                                                                                            | Status                                                                       |
| --------- | ------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| F-TEST-01 | Tinggi        | Test JS tidak punya script npm dan tidak masuk CI                                                                                                                                                                                                                 | **Diperbaiki**: `npm test = vp test run`, dipanggil dari `composer ci:check` |
| F-TEST-02 | Sedang        | 2 test registrasi selalu skip karena `Features::registration()` tidak aktif                                                                                                                                                                                       | Disengaja; dicatat sebagai coverage kosong, bukan kegagalan runtime          |
| F-TEST-03 | Tinggi        | Modul tanpa test route langsung: Active Ingredient, Pesticide Category, OPT Target, Stock Request, Assistant, Request Print, Notification read, Report, Iso Document Hub, Iso Equipment, Assistance history                                                       | Belum ditambahkan                                                            |
| F-TEST-04 | Sedang–Tinggi | N+1/unbounded query belum dilindungi test: `StockRequestController:36-55`, `VerificationController:69-71,209-218`, `ActivityDocumentationController:221-231`, `ReportController:38-51,105-120`, `IsoDocumentHubController:14-18,46-49`, `BrigadeReportController` | Belum ditambahkan                                                            |
| F-TEST-05 | Sedang        | Tidak ada coverage report/threshold; CI `coverage: none`                                                                                                                                                                                                          | Belum ditambahkan                                                            |
| F-TEST-06 | Sedang        | Duplikasi page tree ~110 chunk bukan target render langsung                                                                                                                                                                                                       | Perlu verifikasi shim sebelum cleanup                                        |

### 5.3 Gate yang gagal karena masalah pre-existing

Perintah berikut **gagal**, tetapi daftar file yang dilaporkan berada di luar file yang diubah Tahap 9:

| Gate                                    | Hasil                                                                           |
| --------------------------------------- | ------------------------------------------------------------------------------- |
| `npm run check` / `vp fmt --check`      | 95 file formatting issue                                                        |
| `vp lint`                               | warning `no-unused-vars`, `no-redundant-type-constituents`, `no-base-to-string` |
| `php vendor/bin/pint --parallel --test` | banyak file lama butuh formatting                                               |
| `php vendor/bin/phpstan analyse` (full) | 1199 temuan pre-existing                                                        |

Gate yang **lolos** untuk file Tahap 9: Pint targeted, PHPStan targeted (0 error), `tsc --noEmit`, `php artisan test`, `npm test`, `npm run build`.

## 6. Temuan UI/UX dan frontend lanjutan

- Teruji: lebar 375, 768, 1280 px pada `/master-database`; konten kartu master data, breadcrumb, sidebar desktop, dan toggle sidebar mobile terbaca.
- Selector sidebar yang benar: `button[data-sidebar="trigger"]` (bukan `button[aria-label="Toggle sidebar"]`).
- Belum teruji: lebar 1536 px dan halaman lain setelah preview mengalami `TypeError: Cannot read properties of null (reading 'innerText')`.
- Tidak ada perubahan desain; komponen/design system dipertahankan.

### Regresi pasca-hardening — sudah diperbaiki

- **Master Data menu vs backend**: 7 menu Master Data di `resources/js/config/navigation.ts` tidak ber-`adminOnly`, sehingga petugas dengan grant `master_data` melihat menu yang kembali 403. Sudah ditandai `adminOnly: true` dan ada regression test navigasi.
- **`useApiQuery` refetch loop**: `fetcher` inline masuk dependency `execute`/effect. Sudah disimpan di ref; regression test memastikan render ulang tidak memicu fetch, tetapi `refetch()` memakai fetcher terbaru.
- **Artifact CLI `query('PRAGMA`** di root workspace sudah dihapus (parse error dari perintah PHP CLI salah quoting, bukan file aplikasi).

### Residual frontend (bukan regresi Tahap 9)

- Duplikasi page tree/shim, typo `1bridage`, dan generated Wayfinder ganda.
- Contoh import di `DESIGN_SYSTEM.md` masih memakai jalur lama; 536 palet hard-coded di 101 file.
- Tombol ikon tanpa `aria-label`, error validasi tidak memakai prop `error` `Field`, 5 pemakaian `window.confirm`.
- Dua halaman prototipe (Pelaporan DPI, Serangan OPT) masih aktif di menu meski menyatakan data tidak tersimpan.
- `useApiQuery`/`useApiMutation` belum dipakai halaman produksi; `clearApiCache()` belum dipanggil saat logout; page tree duplikat belum dibersihkan.
- `Fortify::registerView` merender `auth/register` yang tidak ada, tetapi fitur registrasi tidak aktif.

## 7. Ringkasan prioritas

1. Tutup konfigurasi produksi & symlink storage (F-SEC-06, F-SEC-07).
2. Rekonsiliasi 66 file orphan dan jadwalkan backup rutin (F-DB-03, F-DB-01 tindak lanjut).
3. Pindahkan upload sensitif ke disk private + unduh terotorisasi (F-SEC-04).
4. Bersihkan gate formatting/lint/PHPStan pre-existing agar CI benar-benar hijau (F-TEST gate).
5. Tambah smoke test modul kosong & query-count regression (F-TEST-03, F-TEST-04).
6. Verifikasi page tree duplikat sebelum penghapusan (F-TEST-06).
7. Uji UI 1536 px dan halaman tambahan dengan preview/tooling yang stabil.
8. Tutup utang frontend: aksesibilitas tombol/error, migrasi `window.confirm`, dan keputusan menu prototipe DPI/Serangan OPT.
9. Tetapkan kebijakan canonical page/generated route sebelum membersihkan shim dan typo `1bridage`.

# Laporan Testing Tahap 9 — SIM-BPT

## 1. Ringkasan eksekusi

| Gate                    | Perintah                                                   | Hasil                                           | Kategori                          |
| ----------------------- | ---------------------------------------------------------- | ----------------------------------------------- | --------------------------------- |
| Backend regression      | `php artisan test --compact`                               | 208 test, 206 lolos, 2 skipped, 2149 assertions | **Teruji — lolos**                |
| Frontend unit/component | `npm test` (`vp test run`)                                 | 7 file, 40 test, semua lolos                    | **Teruji — lolos**                |
| Build produksi          | `npm run build`                                            | Sukses; warning opsional `fontaine`             | **Teruji — lolos dengan warning** |
| TypeScript              | `npm run types:check` (`tsc --noEmit`)                     | Sukses                                          | **Teruji — lolos**                |
| Pint file Tahap 9       | `php vendor/bin/pint --test <file yang diubah>`            | Sukses                                          | **Teruji — lolos**                |
| PHPStan file Tahap 9    | `php vendor/bin/phpstan analyse <file baru> --no-progress` | 0 error                                         | **Teruji — lolos**                |
| Pint seluruh proyek     | `php vendor/bin/pint --parallel --test`                    | Gagal pada file lama di luar Tahap 9            | **Gagal — pre-existing**          |
| PHPStan seluruh proyek  | `php vendor/bin/phpstan analyse`                           | 1199 temuan pre-existing                        | **Gagal — pre-existing**          |
| Format JS               | `npm run check` / `vp fmt --check`                         | 95 file pre-existing                            | **Gagal — pre-existing**          |
| Lint JS                 | `vp lint`                                                  | warning pre-existing (`no-unused-vars`, dll.)   | **Gagal — pre-existing**          |
| Backup                  | `php artisan app:backup --path=<temp>`                     | 84 tabel, 46 migrasi, 78 berkas                 | **Teruji — lolos**                |
| Verifikasi backup       | `php artisan app:verify-backup <temp>`                     | 78 berkas cocok, FK bersih                      | **Teruji — lolos**                |
| Restore drill           | `php scripts/restore-drill.php <backup> <temp>`            | `RESTORE_DRILL_OK`                              | **Teruji — lolos**                |
| Migrasi pada salinan    | `DB_DATABASE=<temp> php artisan migrate:status`            | 46/46 `Ran`                                     | **Teruji — lolos**                |

Catatan: tidak ada perintah yang dijalankan terhadap DB produksi selain pembacaan read-only dan pembuatan backup snapshot ke direktori temp. Restore drill hanya menimpa salinan di temp.

## 2. Teruji — per modul / kategori

### 2.1 Autentikasi, profil, dan otorisasi

| Area                                                            | Bukti                                        | Hasil                                                                |
| --------------------------------------------------------------- | -------------------------------------------- | -------------------------------------------------------------------- |
| Login/logout, throttling, verifikasi email, reset password, 2FA | `tests/Feature/Auth/*`                       | Lolos dalam regression penuh                                         |
| Update profil, hapus akun, ganti password                       | `ProfileUpdateTest`, `Settings/SecurityTest` | Lolos                                                                |
| Clear `must_change_password`                                    | `Settings/SecurityTest`                      | Lolos                                                                |
| Role `admin` vs `petugas`, module grant                         | `RoleBoundaryTest`, `UserModuleAccessTest`   | Lolos, 403 sesuai ekspektasi                                         |
| Bypass `role:admin`                                             | `RoleBoundaryTest`                           | **Gagal sebelum perbaikan → lolos sesudah perbaikan**                |
| Riwayat distribusi milik petugas                                | `BrigadeAssistanceWorkflowTest`              | **Gagal sebelum perbaikan (403) → lolos sesudah rute baca dipindah** |

### 2.2 CRUD, workflow, dan business logic

| Area                                                                      | Bukti                                                           | Hasil                      |
| ------------------------------------------------------------------------- | --------------------------------------------------------------- | -------------------------- |
| Master data pestisida, wilayah, komoditas                                 | `PesticideTest`, `RegionTest`, `CommodityDetailTest`            | Lolos                      |
| Stok, ledger, FEFO, reservation                                           | `StockLedgerTest`, `StockCardTest`                              | Lolos                      |
| Pengadaan + penerimaan (stok berubah hanya setelah receipt terverifikasi) | `ProcurementReceiptTest`                                        | Lolos                      |
| Permohonan → verifikasi → penyiapan → BAST                                | `BrigadeAssistanceWorkflowTest`                                 | Lolos                      |
| Aset, pinjam/kembali/rusak/pemeliharaan, QR, export                       | `BrigadeAssetsAndSummaryTest`                                   | Lolos                      |
| Alert deadline/maintenance                                                | `BrigadeOperationalAlertsTest`                                  | Lolos                      |
| OPT/DPI, verifikasi, rekonsiliasi, pagination                             | `OptAttackReportTest`, `DpiReportTest`                          | Lolos                      |
| Rekap area OPT, duplikat, import strategies, N+1 guard                    | `OptAreaRecordingTest`                                          | Lolos                      |
| ISO 17025 lifecycle, LHU, amandemen, arsip, cetak                         | `IsoTestRequestWorkflowTest`, `IsoDocumentManagementTest`, dll. | Lolos                      |
| Export CSV laporan                                                        | `CsvExportTest` + regression penuh                              | Lolos, angka tidak berubah |

### 2.3 Search / filter / sorting / pagination / import / export

- Teruji: filter dan pagination OPT/DPI (`per_page`, batas 200), rekap area OPT, master pestisida, wilayah, dokumen ISO.
- Teruji: template XLSX komoditas, impor OPT area, ekspor aset/Brigade, ekspor laporan CSV setelah sanitasi.
- Belum teruji: batas baris/ekspor untuk seluruh 10 jenis laporan, impor/ekspor Active Ingredient, OPT Target, Pesticide Category.

### 2.4 Upload / download

- Teruji pada test fitur: upload dokumen ISO, arsip, NCR, sampel/QC, foto komoditas, lampiran aset.
- Teruji: checksum file pada backup dan restore drill (78 berkas).
- Belum teruji: akses unduh public storage di lingkungan produksi; symlink `public/storage` belum dibuat.

### 2.5 Approval / archive / restore

- Teruji: verifikasi berurutan OPT/DPI, approval ISO/LHU, anti self-verify, arsip dokumen ISO (perubahan status).
- Belum teruji/tidak tersedia: restore data aplikasi. Tidak ada `SoftDeletes`; pemulihan hanya melalui backup yang baru ditambahkan.

### 2.6 Integrasi FE–BE

- Teruji oleh regression: Inertia same-origin, session+CSRF, URL Wayfinder, API layer additif, hook `useApiQuery`/`useApiMutation`, cache client, error/config/file/endpoint test pada `resources/js/api/*.test.ts`.
- Teruji: fetcher inline tidak memicu refetch loop; `refetch()` tetap memakai fetcher terbaru (`api-hooks.test.tsx`).
- Teruji: menu Master Data admin-only; petugas dengan grant `master_data` tidak melihat grup tersebut (`navigation.test.ts`).
- Teruji: build menghasilkan 3275 modul dan page chunks; tidak ada perubahan arsitektur API.
- Belum teruji: E2E browser penuh (tidak ada runner E2E); hanya preview manual + Vitest.

### 2.7 Database

- Teruji read-only: 46/46 migrasi, 84 tabel, 185 FK, 0 pelanggaran `foreign_key_check`, 56 unique index, 0 kolom soft-delete.
- Teruji: transaksi DB pada 80 lokasi kode (inspeksi statis) dan perilaku transaksi pada workflow kritis melalui test fitur.
- Teruji: backup/verify/restore drill pada salinan temp.
- Belum teruji: restore pada DB produksi sebenarnya; uji konkurensi/lock; kinerja index FK baru.

### 2.8 UI/UX

| Viewport                         | Hasil                                                         |
| -------------------------------- | ------------------------------------------------------------- |
| 375 px                           | Teruji: toggle sidebar, breadcrumb, kartu master data terbaca |
| 768 px                           | Teruji: sidebar desktop + konten terbaca                      |
| 1280 px                          | Teruji: sidebar desktop + konten terbaca                      |
| 1536 px                          | **Belum teruji** — preview error `innerText` null             |
| Navigasi `/komoditas` di preview | **Gagal/tooling**: teks kosong, console bersih                |

Tidak ada perubahan design system pada Tahap 9.

## 3. Gagal lalu diperbaiki (regresi)

| Iterasi                | Kegagalan                                                       | Perbaikan                                                                             | Regression                           |
| ---------------------- | --------------------------------------------------------------- | ------------------------------------------------------------------------------------- | ------------------------------------ |
| Regression PHP pertama | `BrigadeAssistanceWorkflowTest:362` mengharapkan 200, dapat 403 | Rute baca distribusi dipindah ke `module:brigade,reporting`; `store` tetap admin-only | 18/18 lolos                          |
| PHPStan file baru      | 6 error (`PDOStatement                                          | false`, `json_encode` string\|false)                                                  | Helper `query()` + cek `json_encode` | 0 error |
| Restore drill pertama  | `SplFileInfo::getRelativePathname()` undefined                  | Hitung relative path dari `realpath`                                                  | `RESTORE_DRILL_OK`                   |
| Audit frontend         | Menu Master Data muncul untuk petugas meski backend 403         | 7 item diberi `adminOnly: true`                                                       | `navigation.test.ts` lolos; JS 40/40 |
| Audit frontend         | `useApiQuery` berisiko refetch loop dengan fetcher inline       | `fetcherRef` + dependency diperbaiki                                                  | `api-hooks.test.tsx` lolos; JS 40/40 |
| Audit frontend         | Artifact `query('PRAGMA` di root                                | File parse-error dihapus                                                              | Root workspace bersih                |

## 4. Belum teruji (dilarang diklaim lolos)

1. Production deployment sungguhan (HTTPS, secure cookie, `APP_ENV=production`, `APP_DEBUG=false`).
2. Load/stress test dan pengukuran latency runtime.
3. Real device/browser lintas vendor; hanya preview studio pada 3 lebar.
4. E2E automation penuh.
5. Backup otomatis terjadwal dan retensi; yang ada adalah perintah manual + drill.
6. Restore produksi; hanya salinan temp yang diuji.
7. Soft delete/restore aplikasi (memang tidak diimplementasikan).
8. CSRF/XSS/SQLi dynamic scanning; audit bersifat statis + test fitur.
9. Semua modul tanpa test langsung (lihat `TAHAP9_AUDIT.md` F-TEST-03).
10. Page tree duplikat di manifest: belum diverifikasi aman dihapus.

## 5. Kesimpulan testing

Semua gate yang **berada dalam cakupan perbaikan Tahap 9 lolos**. Gate global masih **gagal** karena utang teknis formatting/lint/static analysis yang sudah ada sebelumnya, dan sebagian pengujian UI/E2E belum dapat dijalankan. Oleh karena itu laporan ini **tidak menyatakan production-ready**.

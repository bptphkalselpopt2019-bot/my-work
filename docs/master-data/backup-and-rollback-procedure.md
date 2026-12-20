# Backup & Rollback Procedure — Master Data

Dokumen ini menjelaskan mekanisme backup/verifikasi/restore yang **sudah ada di kode** dan bukti yang tersedia. Prosedur di bawah tidak dijalankan ulang pada 9.8E.7, kecuali audit read-only terhadap artefak yang sudah ada.

## 1. Komponen yang tersedia

| Komponen | Fungsi | Bukti |
|---|---|---|
| `app:backup` | Membuat snapshot SQLite via `VACUUM INTO`, menyalin `storage/app`, menulis `manifest.json` | `app/Console/Commands/BackupApplication.php`; `app/Support/Backup/SQLiteBackup.php:12-59` |
| `app:verify-backup <dir>` | Memverifikasi checksum manifest, `integrity_check`, `foreign_key_check`, dan daftar migrasi | `app/Console/Commands/VerifyBackup.php` |
| `scripts/restore-drill.php <backup> <temp>` | Simulasi restore ke direktori temp; tidak menyentuh DB produksi; mencetak `RESTORE_DRILL_OK` | `scripts/restore-drill.php:7,76-99` |
| `SQLiteBackupTest` | Unit test snapshot SQLite di direktori temp | `tests/Unit/SQLiteBackupTest.php:5-36` |
| `DEPLOYMENT_CHECKLIST.md` | Prosedur backup/restore/rollback produksi | `:51-56,109-119` |
| `ADMIN_GUIDE.md` | Panduan operator | `:33-58,98-100` |

Contoh perintah yang tersedia (dokumentasi, bukan eksekusi E7):

```bash
php artisan app:backup --path=<direktori-backup>
php artisan app:verify-backup <direktori-backup>
php scripts/restore-drill.php <direktori-backup> <direktori-temp>
```

`manifest.json` memuat checksum SHA-256, daftar migrasi, dan hasil inspeksi FK.

## 2. Artefak backup yang terverifikasi

| Artefak | Ukuran | SHA-256 | Status | Bukti |
|---|---:|---|---|---|
| Backup pra-perbaikan E4 `C:\Users\bptph_3f2bly8\AppData\Local\Temp\opencode\sim_bpt_9e4_pre_fix_backup.sqlite` | 1.163.264 byte | `e1852cc869f2174e763999aeb60460207d6f7a8f3ab7cfe79d9b0b6050246f96` | Hash cocok saat diverifikasi ulang pada E7 | E4 report `:29-31`; `sim_bpt_9e4_backup.php:5-29` |
| Isi backup E4 | — | — | `integrity=ok`, 0 FK violation, 86 tabel, 49 migrasi | E4 report `:31` |
| Snapshot audit 9.8A `C:\Users\bptph_3f2bly8\AppData\Local\Temp\sim-bpt-98-audit.sqlite` | 15.183.872 byte | `136f662b09f8c7a119aed6e1729a2e9a0d59cd17b33280be198e13d578abebff` | Hash cocok; sama dengan snapshot 9.6 | `DATA_QUALITY_AUDIT.md:15` |
| Backup 9.8E.3 `C:\Users\bptph_3f2bly8\AppData\Local\Temp\opencode\sim_bpt_9e3_backup.sqlite` | 15.183.872 byte | `a6bca17300c884e2d7b7823445deb104a84ad68fda061b27f75dd68fcda3367d` | Hash terverifikasi | `Get-FileHash` read-only |
| File restore-test 9.8E.3 `...sim_bpt_9e3_restore_test.sqlite` | 15.183.872 byte | Sama dengan backup 9.8E.3 | Artefak identik | `Get-FileHash` read-only |

Tidak ada backup baru yang dibuat pada 9.8E.7. `storage/backups/` kosong saat dicek.

## 3. Restore drill umum

`TAHAP9_TEST_REPORT.md:17-19,61,81-82` dan `TAHAP9_FINAL_REPORT.md:53,58,81` mencatat `RESTORE_DRILL_OK` pada salinan temp. Ini membuktikan mekanisme drill berjalan, **bukan** restore produksi.

`scripts/restore-drill.php` secara eksplisit menyatakan tidak pernah menyentuh DB produksi (`:7`) dan memverifikasi checksum, integritas SQLite, FK violation, dan daftar migrasi setelah restore simulasi (`:76-99`).

## 4. Kebijakan rollback per tahap

| Tahap | Kebijakan rollback | Status bukti |
|---|---|---|
| E4 | Restore `sim_bpt_9e4_pre_fix_backup.sqlite`; migrasi bersifat additif dengan `down()` yang tidak menghapus master/data historis | Terdokumentasi di E4 report `:32,88-90`; restore drill khusus backup ini **belum terverifikasi** |
| E5 | Kembali ke backup E4; perbaikan controller/test tidak mengubah skema | E5 report `:144` |
| E6 | Tidak ada perubahan aplikasi/DB; rollback tidak diperlukan | E6 report `:180` |
| E7 | Tidak ada perubahan kode/DB; rollback tidak diperlukan | Dokumen ini |

Tidak ada tabel, kolom, atau data historis yang dihapus. PK transaksi tidak diubah.

## 5. Ketergantungan kode–skema yang perlu dijaga saat restore

Jika restore dilakukan ke versi skema lebih lama, komponen berikut harus ikut sesuai:

- `measurement_unit_id` pada 11 tabel dan trait `SyncsMeasurementUnitLink` yang dipakai 11 model.
- Master `measurement_units` dan `work_units` dari migrasi `2026_11_25_000000...` sampai `...000004...`.
- Unique index `commodities_code_unique` dan `opt_targets_code_unique` dari `2026_11_24_000000...`.
- Perbaikan validasi E5 di `ProcurementController`, `IsoTestParameterController`, `OptAreaRecordingController`, `OptAreaImporter`, dan `tests/Feature/CrossModuleMasterConsistencyTest.php`.

Restore hanya database tanpa kode yang cocok dapat menciptakan ketidaksesuaian antara validasi aplikasi dan skema. Verifikasi harus mencakup `app:verify-backup` dan gate test yang sesuai.

## 6. Yang belum terverifikasi

1. Restore produksi sebenarnya — belum pernah diuji (`DEPLOYMENT_CHECKLIST.md:119`).
2. Restore drill khusus backup E4 — tidak ada artefak log.
3. Backup terjadwal — tidak ada (`ADMIN_GUIDE.md:98`; `DEPLOYMENT_CHECKLIST.md:92`; `storage/backups/` kosong).
4. Status backup produksi terkini — tidak tersedia untuk audit ini.
5. Hash current DB sebagai precondition restore — berubah karena sesi/cache DB lokal; verifikasi ulang diperlukan sebelum pakai sebagai baseline.

## 7. Catatan hash current database

Hash akhir E6: `6b9ecdf74e67af81ef6a3403a39597ea2bc41df0e8094f847748e567b40f0369`.
Selama E7: `e1b4d1a6...` (13:29) lalu `b4205293...` (13:31). Environment `local` memakai `SESSION_DRIVER=database` dan `CACHE_STORE=database`, sehingga tabel `sessions`/`cache` ditulis aplikasi. Audit E7 tidak menjalankan migrasi/DML. Verifikasi ulang tetap `integrity ok`, FK 0, 82 tabel historis 0 mismatch.

## 8. Kesimpulan

Mekanisme backup dan verifikasi **tersedia dan terverifikasi pada lingkungan uji**. Namun, karena restore produksi belum pernah diuji dan tidak ada backup terjadwal, bagian ini diberi status **COMPLETED WITH WARNINGS** dan menjadi prioritas rekomendasi tindak lanjut.

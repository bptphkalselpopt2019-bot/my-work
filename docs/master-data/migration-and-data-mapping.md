# Migration & Data Mapping — Master Data

Dokumen ini merangkum apa yang benar-benar terjadi pada migrasi dan pemetaan data Master Data dari Tahap 9.8A sampai 9.8E.6. Klasifikasi bukti:

- **[R] runtime-proven** — ada log/artefak atau skrip read-only yang dijalankan ulang.
- **[S] static-code-only** — dibuktikan dari kode/skema/dokumen, bukan eksekusi baris per baris.
- **[U] belum terverifikasi** — bukti tidak cukup; jangan ditulis sebagai fakta terverifikasi.

Tidak ada migrasi baru yang dijalankan pada 9.8E.7.

## 1. Ringkasan per tahap

| Tahap | Fakta | Klasifikasi | Bukti |
|---|---|---|---|
| 9.8A | Rancangan kebutuhan, bukan implementasi. Tidak ada perubahan kode/skema/migrasi/data produksi/konfigurasi. | [S] | `MASTER_DATA_REQUIREMENT.md:3,31-40`; `MASTER_DATA_IMPLEMENTATION_PLAN.md:3,24,140-148,159` |
| 9.8A | Audit kualitas data read-only: 84 tabel termasuk `migrations`, 46/46 migrasi `Ran`, 45/83 tabel non-migrasi kosong, baseline 208 test/206 lolos/2 skipped/2149 assertions. | [R] + [S] | `DATA_QUALITY_AUDIT.md:15-20,41` |
| 9.8A | 49 temuan kualitas data; status awal "Belum ada yang diperbaiki". | [S] | `DATA_ISSUE_REGISTER.md:4-6,109-114` |
| 9.8C | UI Master Data di atas API 9.8B; tanpa tabel/migrasi baru, endpoint duplikat, RBAC baru, atau perubahan data produksi. Unit Kerja dan Satuan Pengukuran saat itu masih "Belum tersedia". | [S] + [R] | `MASTER_DATA_9.8C_REPORT.md:3,21,38-43,64-72,14,17,80-89` |
| 9.8E.3/E.4 | Master `measurement_units` / `work_units` dibuat; `measurement_unit_id` ditambahkan additif ke 11 tabel; teks mentah tidak ditimpa. | [S] + [R] | `2026_11_25_000000...php:13-33,44-84`; `...000001...php:9-23,67-72,167-196`; `...000003...php:9-28,56-100` |
| 9.8E.4 | 86 tabel, 52 migrasi, FK awal 190/190 → akhir 197/197, 0 orphan/invalid/type mismatch, 82 tabel historis 0 mismatch, 0 duplikat master. | [R] | `REFERENTIAL_INTEGRITY_9_8_E4_FINAL_REPORT.md:10-20`; `sim_bpt_9e4_audit.json:2-11` |
| 9.8E.5 | 5 FAIL terkonfirmasi; F-1/F-2/F-3/F-8 diperbaiki dan terverifikasi; F-4/F-5 diterima sebagai kebijakan histori. | [R] | `CROSS_MODULE_VALIDATION_9_8_E5_REPORT.md:5,119-124,132-144,165` |
| 9.8E.5 | PHP baseline 272/270/2/2870 → post-fix 278/276/2/2920; JS 44/44; harness 9/9. | [R] | `sim_bpt_9e5_evidence\php_full_baseline.log:1`; `php_full_postfix.log:1`; `js_tests_postfix.log:9-10` |
| 9.8E.6 | 20 skenario × 2 dataset, 500 request, 4490 query, 0 error, 0 slow query ≥20 ms; 11/11 consistency check PASS. | [R] | `PERFORMANCE_REGRESSION_9_8_E6_REPORT.md:13-15,67,73,112-122`; `sim_bpt_9e6_evidence\performance_summary.csv:2-39` |
| 9.8E.7 | Audit dokumentasi read-only; tidak ada migrasi, DML, atau perubahan kode aplikasi. | [R] + [S] | Dokumen ini dan `docs/master-data/` |

## 2. Sumber data lama dan pemetaan

### 2.1 Satuan pengukuran

| Item | Fakta | Klasifikasi | Bukti |
|---|---|---|---|
| Sumber legacy | Master satuan di-seed dari nilai unik `pesticides.unit` dan `iso_test_parameters.unit`. | [S] | `2026_11_25_000000_create_work_and_measurement_unit_masters.php:44-57` |
| Sumber yang sengaja tidak dipakai | `brigade_asset_units.unit_code` adalah serial inventaris, bukan satuan ukur. | [S] | migrasi yang sama `:58-60`; E4 report `:39-40` |
| Idempotensi | Nama dinormalisasi lowercase untuk deduplikasi; kode generated dengan suffix bila tabrakan. | [S] | migrasi yang sama `:62-84,87-103` |
| Mapping legacy awal | `liter/l → L`, `kg/kilogram → KG`, `ha/hektar → HA`, `cfu/g → CFU_G`. | [S] | `2026_11_25_000001_canonicalize_and_link_measurement_units.php:55-64` |
| Kanonicalisasi | Baris `LITER` direkonsiliasi ke `L`; atribut `KG` dan `CFU_G` dinormalisasi. | [S] | migrasi yang sama `:28-53,80-82,107-138` |
| Alias resolver | `Liter/L`, `Kg`, `m²/m2/m^2/Meter persegi`, `CFU/g` resolve ke master kanonik. | [S] | `app/Models/MeasurementUnit.php:53-77,93-116` |
| `M2` | Master area kedua `M2 / Meter persegi / m²` ditambahkan; bentrok dikonversi in-place, duplikat dinonaktifkan. | [S] | `2026_11_25_000002_add_m2_measurement_unit.php:8-14,24-30,32-67` |
| Katalog seeder | 10 baris kanonik: `L, ML, KG, G, M, HA, M2, PCS, BTL, SAK`. | [S] | `database/seeders/MeasurementUnitSeeder.php:12-30` |
| Jumlah aktual | `measurement_units` = 11 baris; `CFU_G` bertahan dari data historis. | [R] | `sim_bpt_9e5_evidence\table_counts.json:60` |
| Raw text dipertahankan | Teks mentah tetap bukti historis; tautan bersifat additif. | [S] | `2026_11_25_000000...php:44-47`; `...000001...php:23`; `...000003...php:13-15` |

Keputusan produk yang dipertahankan: `M2` adalah master kanonik untuk `m²`; `HA` dan `M2` keduanya satuan luas resmi dan tidak digabung.

### 2.2 Tabel yang mendapat `measurement_unit_id`

| Kelompok | Tabel dan kolom raw | Klasifikasi | Bukti |
|---|---|---|---|
| 9.8E.3 — 4 tabel | `pesticides.unit`, `iso_test_parameters.unit`, `opt_attack_reports.area_unit`, `dpi_reports.area_unit` | [S] | `...000001...php:66-72,151-165` |
| 9.8E.4 — 7 tabel | `pesticide_batches`, `procurement_details`, `stock_transaction_details`, `pesticide_request_details`, `distribution_details` (`unit`); `opt_area_records`, `iso_test_record_results` (`area_unit`/`unit`) | [S] | `...000003...php:19-28,56-71` |
| Total | 11 tabel memiliki tautan `measurement_unit_id`. | [S/R] | E4 report `:33-35` dan verifikasi runtime |
| Unknown text | Nilai yang tidak dikenal dibiarkan dengan tautan `NULL`; master baru tidak dibuat. | [S] | `...000001...php:180-195`; `...000003...php:89-98`; `MeasurementUnit.php:53-58` |

### 2.3 Data historis yang dipertahankan / tidak di-merge

| Fakta | Klasifikasi | Bukti |
|---|---|---|
| 2 log polimorfik lama `audit_logs.id=109` dan `id=110` sengaja dipertahankan. | [R] | E4 report `:20,55`; `sim_bpt_9e4_logical.json:2-21` |
| `work_units` tetap 0 baris; tidak diisi data perkiraan. | [R] | E4 report `:38` |
| Phantom master dari serial aset dinonaktifkan, tidak dihapus. | [S] + [R] | `...000004...php:7-13,38-58`; E4 report `:39-40,53` |
| `pestisida_opt` menjadi sumber eligibilitas kanonik; 4 legacy-only + 5 new-only tidak di-merge otomatis. | [R] | E4 report `:56` |
| Import OPT membuat komoditas/OPT baru dengan kode deterministik; legacy tidak di-merge. | [S] | `app/Support/OptAreaImporter.php:907-954`; E4 report `:57` |
| F-4/F-5 dipertahankan: master nonaktif boleh muncul di lookup/filter historis. | [R] | E5 report `:122-123,165` |
| Tidak ada penghapusan tabel/kolom lama atau pengisian referensi hilang dengan data perkiraan. | [S] + [R] | E4 report `:65-72`; E5 report `:134`; E6 report `:153` |
| ID historis `B1/C4/C5/F2/G4/G5/D2` tidak direkonstruksi. | [S] | Keputusan produk; tidak ada pemetaan resmi di kode/DB |

## 3. Counts, FK, orphan, duplikat

Skrip read-only yang dijalankan ulang: `sim_bpt_9e3_full_compare.php`, `sim_bpt_9e3_compare_historical.php`, `sim_bpt_9e3_compare.php`, `sim_bpt_9e4_verify_final.php`.

| Output | Nilai | Klasifikasi |
|---|---|---|
| `TABLES_CHECKED=82`, `MISMATCHES=0` | 82 tabel historis dibandingkan, 0 mismatch | [R] |
| `HISTORICAL_MATCH=YES` | Hash historis sebelum/sesudah sama | [R] |
| `COUNT_DIFF={"migrations":{"before":46,"after":49}}` | Hanya jumlah baris migrasi yang berubah | [R] |
| `MATCH=YES`, `integrity=ok fk_violations=0 tables=19` | Snapshot awal vs backup cocok | [R] |
| `integrity_check=ok`, `foreign_key_check_rows=0`, `tables=86`, `migrations=52` | DB saat verifikasi | [R] |
| `foreign_keys.checked=197`, `invalid=[]`, `total_orphans=0` | FK valid semua | [R] |
| `historical_compare.tables_checked=82`, `mismatches=[]` | Historis tidak berubah | [R] |
| `master_duplicates=[]` | Tidak ada duplikat master | [R] |

Ringkasan lintas tahap:

| Tahap | Nilai | Klasifikasi | Bukti |
|---|---|---|---|
| Awal E4 | 190 FK, valid 190, invalid 0, `type_mismatches=[]`, `orphan_detail=[]` | [R] | `sim_bpt_9e4_audit.json:5-11` |
| Final E4 | 190/190 awal; 197/197 pasca-perbaikan; 0 orphan; 0 mismatch | [R] | E4 report `:12-19` |
| E5 baseline | `ok`, 197 FK, 0 orphan | [R] | E5 report `:16`; `db_integrity_baseline.json` |
| E5 post-fix | `ok`, 197 FK, 0 orphan, 82 tabel historis 0 mismatch, `master_duplicates=[]` | [R] | E5 report `:18`; `db_integrity_postfix.json` |
| E6 development DB | `ok`, 86 tabel, 52 migrasi, 197 FK, `invalid=[]`, `total_orphans=0`, `master_duplicates=[]`, `measurement_unit_link_mismatches=0` | [R] | `sim_bpt_9e6_evidence\db_integrity_e6.json:3-15,84-85` |
| E6 consistency | C-9 0 orphan pada 4 relasi uji; C-10 `duplicates=[]` | [R] | `sim_bpt_9e6_evidence\consistency_metrics.json:56-62,191-207` |

### 3.1 Aggregat tautan satuan

| Tabel | Rows | Linked | Unlinked | Mismatch/invalid | Klasifikasi |
|---|---:|---:|---:|---:|---|
| `pesticides` | 9 | 9 | 0 | 0 | [R] |
| `iso_test_parameters` | 1 | 1 | 0 | 0 | [R] |
| `opt_attack_reports` | 2 | 2 | 0 | 0 | [R] |
| `dpi_reports` | 1 | 1 | 0 | 0 | [R] |
| `iso_test_record_results` | 1 | 0 | 1 | 0 | [R] |
| 7 tabel lainnya | 0 | 0 | 0 | 0 | [R] |

Satu baris `iso_test_record_results` memiliki `unit = NULL`, sehingga `measurement_unit_id = NULL` adalah **NOT APPLICABLE**, bukan orphan. Bukti: E4 report `:36-37`.

## 4. Dual-write dan validasi waktu tulis

Kolom teks lama sengaja dipertahankan; yang diperbaiki E5 adalah konsistensi jalur tulis, bukan penghapusan kolom.

| Topik | Fakta | Klasifikasi | Bukti |
|---|---|---|---|
| Form/API menyimpan dua field | `unit` dan `measurement_unit_id` keduanya diterima; `unit` diisi kode kanonik, `measurement_unit_id` diisi ID master. | [S] | `MasterResource.php:312-313,578-588`; `PesticideController.php:362-363` |
| Trait sinkronisasi | Event `creating/created/updating` menyinkronkan tautan; explicit ID menang; unknown text tidak membuat master. | [S] | `app/Support/Concerns/SyncsMeasurementUnitLink.php:9-15,23-38,45-89` |
| Model yang memakai trait | 11 model termasuk `Pesticide`, `ProcurementDetail`, `OptAreaRecord`, `IsoTestParameter`, `IsoTestRecordResult`. | [S] | grep `use SyncsMeasurementUnitLink` pada `app/Models/*.php` |
| Dual-write runtime E6 | `Ha→id 3`, `L→id 2`, `CFU/g→id 4`; `consistent=true`. | [R] | `consistency_metrics.json:36-54,144-167`; E6 report `:117` |
| Tidak ada master phantom baru | Jumlah `measurement_units` sebelum/sesudah transaksi 4 → 4. | [R] | `consistency_metrics.json:169-176`; E6 report `:118` |
| Active-only create | Pengadaan menolak pestisida nonaktif. | [S] + [R] | `ProcurementController.php:381-384`; E5 report `:74,103,119` |
| Active-or-current edit | Analis ISO lama tetap diterima bila sedang dipakai parameter yang diedit. | [S] + [R] | `IsoTestParameterController.php:202-220`; E5 report `:78,104,120` |
| Active-or-current OPT area | Wilayah/komoditas/OPT yang sedang dipakai transaksi lama tetap diterima saat PUT. | [S] + [R] | `OptAreaRecordingController.php:587-651`; E5 report `:65,102,121` |
| Import tidak mengaktifkan ulang master | Baris impor yang merujuk master nonaktif ditolak. | [S] + [R] | `OptAreaImporter.php:437-479`; E5 report `:66,106,124` |
| Region input | `RegionHierarchy::resolve()` aktif-only; `normalizeNames()` mencocokkan teks masuk ke master aktif tanpa menimpa histori. | [S] | `app/Support/RegionHierarchy.php:14-49,52-55,60-105` |
| Blocker hapus master satuan | Mencari FK `measurement_unit_id` atau teks raw yang setara. | [S] | `MasterResource.php:755-797` |

## 5. Denormalisasi yang masih ada

| Temuan | Klasifikasi | Bukti |
|---|---|---|
| `storage_location`, `asset_type`, `supplier` masih teks bebas. | [S] | `MASTER_DATA_REQUIREMENT.md:66`; `DATA_QUALITY_AUDIT.md:143` |
| `users.kabupaten/kecamatan/desa` dan `pesticide_requests.kabupaten/kecamatan/desa` masih teks, bukan FK `regions`. | [S] | `MASTER_DATA_REQUIREMENT.md:144`; `DATA_QUALITY_AUDIT.md:145` |
| `test_method`, `test_parameters`, `parameter_name`, `iso_test_parameters.method` masih teks. | [S] | `MASTER_DATA_REQUIREMENT.md:145` |
| `unit` masih teks bebas; dual-write sengaja dipertahankan. | [S] | E5 report `:182-183` |
| Snapshot E4: `unmatched=[]` untuk teks wilayah `users`/`pesticide_requests`/`distributions`, dengan `distinct_values=0`. Ini bukan bukti tidak ada masalah di produksi. | [R] terbatas | `sim_bpt_9e4_logical.json:27-56` |
| Snapshot E4/E5: teks satuan terpakai `pesticides.unit` 2 distinct, `iso_test_parameters.unit` 1, `opt_attack_reports.area_unit` 1, `dpi_reports.area_unit` 1; semua `unmatched=[]`. | [R] | `sim_bpt_9e4_logical.json:57-77`; `db_integrity_postfix.json:149-205` |
| Dampak produksi dari denormalisasi tersebut. | [U] | E5/E6 memakai SQLite `:memory:`/data sintetik; audit memakai snapshot read-only |

## 6. Yang tetap belum terverifikasi

1. **Mapping row-level** legacy → canonical, termasuk ID baris pasti untuk setiap backfill: [U]. Yang terbukti adalah aturan kode dan aggregate counts.
2. **Daftar lengkap baris unmigrated beserta alasan per baris**: [U]. Pengecualian jelas hanya `iso_test_record_results` 1 baris `unit=NULL` → N/A.
3. **Restore drill khusus backup E4**: [U]. Yang ada adalah kebijakan rollback = restore backup terverifikasi.
4. **Restore produksi sebenarnya**: [U]. `TAHAP9_TEST_REPORT.md:82` eksplisit menyatakan belum teruji.
5. **Dampak produksi denormalisasi wilayah/unit**: [U].
6. **Laporan implementasi terpisah 9.8B, 9.8D, dan 9.8E.3**: tidak ditemukan; klaim detail di luar 9.8C/E4/E5/E6 ditandai [U].
7. **Status Git**: workspace bukan repository; perubahan uncommitted, tanpa commit/push/PR — `REFERENTIAL_INTEGRITY_9_8_E4_FINAL_REPORT.md:97`.

## 7. Catatan hash database saat E7

Laporan E6 mencatat SHA-256 pasca-pengujian `6b9ecdf74e67af81ef6a3403a39597ea2bc41df0e8094f847748e567b40f0369`. Selama audit E7, hash `database/database.sqlite` berubah dua kali (`e1b4d1a6...` pada 13:29 dan `b4205293...` pada 13:31). Penyebabnya adalah environment `local` dengan `SESSION_DRIVER=database` dan `CACHE_STORE=database`: tabel `sessions` (9 baris) dan `cache` (12 baris) volatil, sehingga file DB ditulis oleh aktivitas sesi/cache lokal.

Verifikasi ulang dengan `sim_bpt_9e4_verify_final.php` tetap menghasilkan `integrity_check ok`, `foreign_key_check_rows 0`, `tables_checked 82`, `mismatches []`, `master_duplicates []`. Ini dicatat sebagai risiko reproducible hash, bukan FAIL integritas. Hash E6 tidak boleh dipakai sebagai hash "current DB" tanpa verifikasi ulang. Detail di `backup-and-rollback-procedure.md` dan `known-issues-and-risks.md`.

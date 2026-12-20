# Laporan Performance & Regression Testing — Tahap 9.8E.6

**Tanggal:** 2026-11-25  
**Scope:** Seluruh implementasi Master Data setelah 9.8E.5 selesai.  
**Status akhir:** 9.8E.6 selesai. **9.8E.7 belum dimulai dan menunggu persetujuan.**

---

## 1. Ringkasan eksekutif

| No. | Komponen | Jenis Pengujian | Hasil | Bukti/Keterangan |
|---|---|---|---|---|
| 1 | 9.8E.6 Performance | 20 skenario × 2 ukuran dataset, 500 request total | PASS | 0 error, 0 slow query (ambang 20 ms), query per request identik antara dataset kecil dan besar. Detail: `performance_metrics.json`, `performance_summary.csv`, `e6_harness_all.log`. |
| 2 | 9.8E.6 Regression | PHP full suite + 8 grup regression + JS + TypeScript | PASS | PHP 278 test / 276 lolos / 2 skipped / 2920 assertions; JS 44/44; TypeScript lolos. Tidak ada FAIL baru. |
| 3 | 9.8E.6 Data Consistency | 11 pemeriksaan konsistensi lintas modul | PASS | ID transaksi stabil, histori tampil, master nonaktif tidak menghilangkan transaksi, dual-write konsisten, 0 orphan, 0 duplikat. |
| 4 | Perbaikan kode E6 | Penilaian perlu/tidak perlu perbaikan | NOT APPLICABLE | Tidak ada FAIL kritikal terbukti. Sesuai instruksi, tidak dilakukan optimasi atau perubahan kode hanya karena ada potensi. |
| 5 | Kelayakan 9.8E.7 | Rekomendasi | PASS | Layak dilanjutkan dengan 3 WARNING non-blocking. Eksekusi 9.8E.7 masih menunggu persetujuan tertulis. |

**Catatan penting:** Tidak ada migrasi baru, tidak ada perubahan struktur database, tidak ada penghapusan komponen legacy, dan tidak ada data produksi yang dibaca atau diubah pada tahap ini.

---

## 2. Lingkungan dan metodologi

| No. | Komponen | Jenis Pengujian | Hasil | Bukti/Keterangan |
|---|---|---|---|---|
| 1 | Runtime | Identifikasi lingkungan | PASS | `APP_ENV=testing`, Laravel 13.39.0, PHP 8.4.27, SQLite `:memory:`, in-process Laravel HTTP kernel via PHPUnit, Vite dimatikan. |
| 2 | Sumber data | Isolasi data | PASS | Seluruh record sintetik berprefix `E6`/`E6C`. Database development `database/database.sqlite` hanya dibaca read-only untuk inspeksi indeks/query plan/integritas. |
| 3 | Pengukuran | Response time & query | PASS | `hrtime(true)` untuk request latency; `DB::listen` untuk jumlah dan durasi query; p50/p95 dihitung dari sampel per skenario. |
| 4 | Ambang internal | Penilaian | PASS | Slow query ≥ 20 ms; WARNING p95 read ≥ 500 ms; WARNING p95 write ≥ 1000 ms. Ini ambang pengujian, bukan SLA produksi. |
| 5 | Dataset kecil | Ukuran representatif | PASS | 12 per master utama, 27 region, 13 user, 200 `audit_logs`, 12 baris pada masing-masing 4 pivot. |
| 6 | Dataset besar | Uji pertumbuhan | PASS | 512 per master utama, 570 region, 513 user, 2700 `audit_logs`, 112 baris pada masing-masing 4 pivot. |
| 7 | Harness | Eksekusi bukti | PASS | `phpunit.e6.xml` + 2 class eksternal: `PerformanceEvidenceTest.php`, `ConsistencyEvidenceTest.php`; 2 test / 132 assertions lolos. |

Direktori bukti:  
`C:\Users\bptph_3f2bly8\AppData\Local\Temp\opencode\sim_bpt_9e6_evidence`

---

## 3. Laporan Performance

### 3.1 Detail metrik per skenario

Nilai ditampilkan sebagai `p50 / p95` dalam milidetik. `Q` adalah rata-rata query per request. Setiap skenario dijalankan 10 atau 20 iterasi per dataset dengan 0 error.

| No. | Komponen | Jenis Pengujian | Hasil | Bukti/Keterangan |
|---|---|---|---|---|
| 1 | Master Data | Daftar resource (halaman) | PASS | small 10.493 / 13.595 ms, Q=4; large 9.828 / 15.694 ms, Q=4. |
| 2 | Master Data API | Index/list `commodities` | PASS | small 16.429 / 20.670 ms, Q=6; large 16.356 / 20.846 ms, Q=6. |
| 3 | Master Data API | Search `commodities` | PASS | small 14.563 / 15.183 ms, Q=6; large 13.617 / 15.556 ms, Q=6. |
| 4 | Master Data API | Filter status + group | PASS | small 12.317 / 14.616 ms, Q=6; large 17.102 / 26.076 ms, Q=6. |
| 5 | Master Data API | Pagination server-side | PASS | small 13.230 / 15.735 ms, Q=6; large 17.051 / 20.934 ms, Q=6. Assert `per_page=15`, `current_page=2`, 15 baris. |
| 6 | Master Data API | Detail `pesticide-categories` | PASS | small 6.856 / 11.658 ms, Q=7; large 7.684 / 10.307 ms, Q=7. |
| 7 | Master Data API | Riwayat/audit trail | PASS | small 15.622 / 16.802 ms, Q=8; large 20.555 / 31.756 ms, Q=8. Audit log 200 → 2700 baris. |
| 8 | Dashboard | Halaman Master Database | PASS | small 24.381 / 113.918 ms, Q=43; large 28.890 / 37.891 ms, Q=43. p95 small dipengaruhi 1 outlier; tidak ada slow query ≥ 20 ms pada level query. |
| 9 | Form transaksi | Form pengadaan + relasi aktif | PASS | small 122.583 / 158.134 ms, Q=6; large 121.337 / 148.166 ms, Q=6. |
| 10 | Form transaksi | Form pendataan OPT + relasi wilayah | PASS | small 223.211 / 386.024 ms, Q=9; large 239.756 / 393.324 ms, Q=9. |
| 11 | Form transaksi | Form parameter uji ISO | PASS | small 11.519 / 20.723 ms, Q=5; large 11.364 / 15.426 ms, Q=5. |
| 12 | Referensi | Halaman referensi dengan filter komoditas | PASS | small 61.138 / 78.903 ms, Q=8; large 79.984 / 92.304 ms, Q=8. |
| 13 | CRUD API | Store kategori | PASS | small 7.379 / 15.084 ms, Q=7; large 11.209 / 17.291 ms, Q=7; 10 record baru per dataset. |
| 14 | CRUD API | Update kategori | PASS | small 8.677 / 9.634 ms, Q=8; large 11.540 / 14.782 ms, Q=8. |
| 15 | CRUD API | Status aktif/nonaktif | PASS | small 7.209 / 8.810 ms, Q=6.5; large 9.354 / 10.952 ms, Q=6.5. |
| 16 | CRUD API | Delete kategori | PASS | small 7.635 / 11.129 ms, Q=9; large 10.364 / 18.397 ms, Q=9; 10 record dihapus per dataset. |
| 17 | Transaksi | Simpan pendataan OPT | PASS | small 23.018 / 29.476 ms, Q=21; large 35.916 / 51.084 ms, Q=21; 10 record tersimpan per dataset. |
| 18 | Transaksi | Simpan pengadaan + item | PASS | small 16.482 / 19.951 ms, Q=11; large 14.932 / 16.220 ms, Q=11; 10 record tersimpan per dataset. |
| 19 | Transaksi | Simpan parameter uji ISO | PASS | small 13.815 / 25.140 ms, Q=9; large 11.056 / 14.916 ms, Q=9; 10 record tersimpan per dataset. |
| 20 | Beban total | Jumlah request & error rate | PASS | small 250 request / 2245 query / 0 error; large 250 request / 2245 query / 0 error. Total 500 request, 4490 query, error rate 0%. |

### 3.2 Analisis query, indeks, dan pertumbuhan

| No. | Komponen | Jenis Pengujian | Hasil | Bukti/Keterangan |
|---|---|---|---|---|
| 1 | Query lambat | Deteksi query ≥ 20 ms | PASS | 0 slow query pada kedua dataset. Batas 20 ms digunakan sebagai sinyal awal, bukan ambang produksi. |
| 2 | Query berulang | Analisis `DB::listen` | WARNING | Dashboard mengulang 5 query count 2× per request; simpan OPT mengulang 2 query validasi region 4× per request. Jumlahnya konstan dan tidak bertambah saat dataset 12 → 512, sehingga bukan N+1 yang bergantung ukuran data. Tidak dioptimasi karena tidak ada FAIL/penurunan performa terbukti. |
| 3 | Potensi N+1 | Perbandingan query count growth | PASS | `avg_query_ratio = 1.000` untuk ke-20 skenario. Contoh: API list 6→6, history 8→8, simpan OPT 21→21, dashboard 43→43. Tidak ditemukan query yang bertambah sebanding jumlah master. |
| 4 | Pagination | Pembuktian server-side | PASS | API mengembalikan `pagination.per_page=15`, `current_page=2`, dan tepat 15 data pada halaman 2. Tidak ada seluruh baris yang dikirim ke client. |
| 5 | Indeks master | Inspeksi `PRAGMA index_list` | PASS | Unique index aktif pada `code`/`name` untuk 9 master utama; index tambahan pada `is_active`, `group_name`, `level`, `registration_*`, dll. |
| 6 | Indeks riwayat | Inspeksi `PRAGMA index_list` + `EXPLAIN QUERY PLAN` | WARNING | `audit_logs` tidak memiliki indeks. Query history melakukan `SCAN audit_logs` + `USE TEMP B-TREE FOR ORDER BY`. Absolute p95 masih 31.756 ms pada 2700 log, jadi tidak diubah pada E6. |
| 7 | Query plan search | `EXPLAIN QUERY PLAN` | PASS | Search `commodities` memakai `SCAN commodities USING INDEX commodities_code_unique`; filter status memakai `commodities_is_active_index` + temp B-tree untuk ORDER BY. Cocok dengan ukuran uji saat ini. |
| 8 | Pertumbuhan data | Rasio p95 large/small | PASS | Rasio 0.593–1.890 untuk seluruh skenario; kenaikan terbesar pada history (1.890) dan filter (1.784), masih jauh di bawah ambang WARNING 500 ms. Query count tidak berubah. |
| 9 | Respons payload | Rata-rata byte respons | PASS | Halaman form berkisar 4.9–134.7 KB; API list/detail 0.26–5.5 KB. Tidak ada pembengkakan respons yang mengikuti ukuran dataset secara signifikan. |

---

## 4. Laporan Regression

| No. | Komponen | Jenis Pengujian | Hasil | Bukti/Keterangan |
|---|---|---|---|---|
| 1 | Login & autentikasi | PHP test | PASS | `reg_auth_access.log`: 36 test, 34 lolos, 2 skipped, 152 assertions. Skipped adalah baseline yang sudah ada. |
| 2 | Hak akses & role | PHP test | PASS | Sama dengan baris 1; mencakup `RoleBoundaryTest.php` dan `UserModuleAccessTest.php`. |
| 3 | Dashboard & administrasi | PHP test | PASS | `reg_dashboard_admin.log`: 70/70, 559 assertions. Termasuk dashboard, Master Data API/history/resource page, settings, region, pesticide, commodity. |
| 4 | Master Data CRUD/search/filter | PHP test + harness | PASS | Termasuk baris 3 dan 20 skenario performance; tidak ada error status maupun session error. |
| 5 | Pelaporan OPT | PHP test | PASS | `reg_opt.log`: 40/40, 469 assertions. Termasuk OPT attack, area recording, DPI, period reporting, integrasi master. |
| 6 | Brigade | PHP test | PASS | `reg_brigade.log`: 30/30, 468 assertions. Termasuk aset, bantuan, pengadaan, stok, ledger, integrasi master. |
| 7 | Laboratorium & ISO/IEC 17025 | PHP test | PASS | `reg_lab_iso.log`: 79/79, 1051 assertions. Termasuk integrasi master, parameter, request, sampel, QC, audit, dokumen, equipment assessment. |
| 8 | Dokumentasi / Gallery | PHP test | PASS | `reg_documentation.log`: 5/5, 91 assertions. Termasuk activity documentation dan integrasi master gallery. |
| 9 | Relasi lintas modul & integritas | PHP test | PASS | `reg_consistency_integrity.log`: 13/13, 113 assertions (`CrossModuleMasterConsistencyTest.php`, `ReferentialIntegrityValidationTest.php`). |
| 10 | Export/import & upload/berkas | PHP test | PASS | `reg_export_import_upload.log`: 29/29, 271 assertions. Termasuk CSV export, template import, SQLite backup, OPT area, pesticide. |
| 11 | Full PHP suite | `php artisan test --compact` | PASS | `php_full_baseline.log` dan `php_full_final.log`: 278 test, 276 lolos, 2 skipped, 2920 assertions. Baseline dan final identik. |
| 12 | JavaScript | `npm test` | PASS | `js_tests.log`: 8 file, 44/44 test lolos. |
| 13 | TypeScript | `npm run types:check` | PASS | `tsc.log`: `tsc --noEmit` tanpa error. |
| 14 | Pint | Baseline statis | NOT APPLICABLE | Baseline merah sudah ada sebelum E6 dan bukan gate yang disepakati; tidak diubah agar tidak keluar dari scope. |

---

## 5. Laporan Data Consistency

Sumber bukti: `consistency_metrics.json`, `e6_harness_all.log`.

| No. | Komponen | Jenis Pengujian | Hasil | Bukti/Keterangan |
|---|---|---|---|---|
| 1 | Relasi master | ID referensi transaksi tetap benar | PASS | C-1: `area.commodity_id`, `area.opt_target_id`, `detail.pesticide_id`, `parameter.default_analyst_personnel_id` identik sebelum/sesudah perubahan status master. |
| 2 | Riwayat master | Histori tetap tampil | PASS | C-2: history API commodities `total=2`, aksi terakhir `master_data.commodity.status_updated`. |
| 3 | Master nonaktif | Transaksi lama tidak hilang | PASS | C-3: commodity, OPT target, pesticide, dan analis dinonaktifkan; show/edit OPT area, show pengadaan, dan edit ISO tetap menampilkan ID master yang sama. |
| 4 | Edit historis | Active-or-current | PASS | C-4: PUT pendataan OPT lama diterima dengan master nonaktif yang sedang dipakai; `lss_light` berubah menjadi `7.50`, ID master tidak berubah. |
| 5 | Transaksi baru | Master nonaktif ditolak | PASS | C-5: POST OPT, pengadaan, dan parameter ISO dengan master nonaktif menghasilkan validation error; jumlah transaksi tetap 1/1/1. |
| 6 | Dual-write | `unit` vs `measurement_unit_id` | PASS | C-6: OPT `Ha → id 3`, pengadaan `L → id 2`, ISO `CFU/g → id 4`; `resolved_id` identik, `consistent=true`. |
| 7 | Master satuan | Tidak ada master phantom | PASS | C-7: jumlah `measurement_units` sebelum/sesudah transaksi 4 → 4. Performance harness juga mencatat `master_unit_rows_created=0` untuk kedua dataset. |
| 8 | Primary key | Identitas transaksi stabil | PASS | C-8: ID area, procurement, detail, dan parameter tetap `1` setelah update status master dan edit transaksi. |
| 9 | Foreign key | Tidak ada orphan pada relasi uji | PASS | C-9: 0 orphan untuk `opt_area→commodity`, `opt_area→target`, `detail→pesticide`, `parameter→analyst`. |
| 10 | Master | Tidak ada duplikasi aktif | PASS | C-10: tidak ada duplikasi kode/nama pada 8 tabel master yang diperiksa. |
| 11 | Audit trail | Perubahan master tercatat | PASS | C-11: `master_data.commodity.updated` dan `master_data.commodity.status_updated` tercatat untuk commodity yang sama. |

Verifikasi read-only terhadap file development:

| No. | Komponen | Jenis Pengujian | Hasil | Bukti/Keterangan |
|---|---|---|---|---|
| 1 | `database.sqlite` | `PRAGMA integrity_check` | PASS | `ok`, 86 tabel, 52 migrasi. |
| 2 | Foreign key development | `PRAGMA foreign_key_check` | PASS | 197 FK dicek, 0 orphan. |
| 3 | Master development | Deteksi duplikat | PASS | `master_duplicates=[]`. |
| 4 | Dual-write development | Link satuan | PASS | `measurement_unit_link_mismatches=0`. |
| 5 | Hash file | Confirmation read-only | PASS | SHA-256 pasca pengujian: `6B9ECDF74E67AF81EF6A3403A39597EA2BC41DF0E8094F847748E567B40F0369`. Tidak ada penulisan oleh harness E6. |

---

## 6. Daftar masalah

| No. | Komponen | Jenis Pengujian | Hasil | Bukti/Keterangan |
|---|---|---|---|---|
| 1 | Riwayat / `audit_logs` | Indeks & query plan | WARNING | Tidak ada indeks pada `model_type`, `model_id`, `action`, `created_at`. Query plan: `SCAN audit_logs` + temp B-tree. Masih 31.756 ms p95 pada 2700 log; tidak dioptimasi tanpa bukti masalah produksi. |
| 2 | Dashboard & simpan OPT | Query berulang tetap | WARNING | 5 query count 2× per request pada dashboard; 2 query validasi region 4× per request saat simpan OPT. Konstan terhadap ukuran dataset, bukan N+1. |
| 3 | Interpretasi growth | Kenaikan p95 relatif | WARNING | Rasio p95 history 1.890 dan filter 1.784 saat dataset naik ~42×. Nilai absolut masih kecil dan query count tetap; perlu dipantau bila volume log produksi jauh lebih besar. |
| 4 | FAIL kritikal | Penilaian menyeluruh | PASS | Tidak ada FAIL kritikal pada performance, regression, maupun consistency. Tidak ada perbaikan darurat yang diperlukan. |

---

## 7. Daftar perbaikan

| No. | Komponen | Jenis Pengujian | Hasil | Bukti/Keterangan |
|---|---|---|---|---|
| 1 | Kode aplikasi E6 | Penilaian perubahan | NOT APPLICABLE | Tidak ada perubahan kode aplikasi, migrasi, atau struktur DB pada 9.8E.6. Hanya harness dan log bukti di direktori eksternal. |
| 2 | Perbaikan E5 F-1/F-2/F-3/F-8 | Retest regresi | PASS | Tetap lolos melalui `reg_consistency_integrity.log`, `php_full_final.log`, dan `ConsistencyEvidenceTest.php`. Tidak ada regresi dari perbaikan sebelumnya. |
| 3 | Keputusan E5 F-4/F-5 | Retest kebijakan histori | PASS | Dipertahankan sesuai keputusan user. Tidak ada rekonstruksi ID historis dan tidak ada pengisian referensi hilang dengan data perkiraan. |
| 4 | Optimasi performa | Keputusan scope | NOT APPLICABLE | Tidak dilakukan karena tidak ada slow query, tidak ada N+1 yang scale dengan data, dan semua p95 berada di bawah ambang internal. |

---

## 8. Bukti sebelum/sesudah perbaikan

| No. | Komponen | Jenis Pengujian | Hasil | Bukti/Keterangan |
|---|---|---|---|---|
| 1 | Perbaikan kode E6 | Before/after E6 | NOT APPLICABLE | Tidak ada perbaikan kode E6, sehingga tidak ada pasangan before/after baru. Bukti E6 adalah baseline akhir. |
| 2 | F-1 pengadaan | Before/after E5 + retest E6 | PASS | `cross_module_harness_final.log` merekod FAIL lama; `cross_module_harness_postfix.log` merekod perbaikan; E6 `reg_consistency_integrity.log` mengonfirmasi tetap lolos. |
| 3 | F-2 parameter ISO | Before/after E5 + retest E6 | PASS | Sumber bukti sama dengan baris 2; analis nonaktif ditolak untuk create, diterima hanya untuk entitas historis yang sedang diedit. |
| 4 | F-3 edit OPT | Before/after E5 + retest E6 | PASS | Sumber bukti sama dengan baris 2; `ConsistencyEvidenceTest.php` C-4/C-5 membuktikan active-or-current tetap berfungsi. |
| 5 | F-8 impor OPT | Before/after E5 + retest E6 | PASS | Sumber bukti sama dengan baris 2; impor tidak mengaktifkan ulang master nonaktif. |
| 6 | Baseline PHP | Before/after E6 | PASS | `php_full_baseline.log` = `php_full_final.log`: 278 / 276 lolos / 2 skipped / 2920 assertions. Tidak ada perubahan hasil gate. |

---

## 9. Risiko tersisa

| No. | Komponen | Jenis Pengujian | Hasil | Bukti/Keterangan |
|---|---|---|---|---|
| 1 | `audit_logs` | Skalabilitas riwayat | WARNING | Jika produksi memiliki jutaan baris log, `SCAN audit_logs` dapat menjadi bottleneck. Perlu pengukuran terpisah di staging dengan volume produksi sebelum menambah indeks. |
| 2 | Validasi region | Query 4× per simpan OPT | WARNING | Biaya tetap kecil (p95 large 51.084 ms), tetapi dapat diringkas jika suatu hari jumlah request naik tajam. Tidak dilakukan sekarang karena tidak ada bukti masalah. |
| 3 | Lingkungan uji | Generalisasi hasil | WARNING | Pengukuran memakai in-process SQLite `:memory:`, bukan HTTP network, browser, atau engine DB produksi. Angka p50/p95 bersifat relatif untuk perbandingan kecil-vs-besar. |
| 4 | Dataset uji | Batas atas | WARNING | Dataset besar hingga 512 master dan 2700 log. Di luar rentang ini belum diukur; terutama history dan filter perlu diuji ulang pada staging dengan data representatif produksi. |
| 5 | Pint | Baseline statis | NOT APPLICABLE | Merah sebelum E6 dan tidak termasuk gate yang diperbaiki. Tidak menandakan regresi E6. |
| 6 | Migrasi/DB | Perubahan struktur | PASS | Tidak ada migrasi baru, tidak ada manipulasi data produksi/development, rollback E4 tetap tersedia seperti terdokumentasi. |

---

## 10. Rekomendasi kelayakan 9.8E.7

| No. | Komponen | Jenis Pengujian | Hasil | Bukti/Keterangan |
|---|---|---|---|---|
| 1 | Tahap 9.8E.7 | Kelayakan finalisasi & dokumentasi | PASS | **Layak dilanjutkan** dengan catatan 3 WARNING non-blocking: indeks `audit_logs`, query berulang tetap, dan batas skala lingkungan uji. Semua fungsi kritikal PASS; tidak ada FAIL; tidak ada perubahan kode E6 yang memerlukan retest lanjutan. |

**Keputusan yang diminta:** mohon konfirmasi persetujuan untuk memulai **9.8E.7 — Finalization & Documentation**. Tahap tersebut belum dijalankan.

---

## 11. Lampiran bukti

Semua file berikut berada di `C:\Users\bptph_3f2bly8\AppData\Local\Temp\opencode\sim_bpt_9e6_evidence`:

- `phpunit.e6.xml`
- `harness/PerformanceEvidenceTest.php`
- `harness/ConsistencyEvidenceTest.php`
- `e6_harness_all.log`
- `performance_harness.log`
- `performance_metrics.json`
- `performance_summary.csv`
- `consistency_metrics.json`
- `db_integrity_e6.php`, `db_integrity_e6.json`
- `index_evidence_e6.php`, `index_evidence_e6.json`
- `query_plan_e6.php`, `query_plan_e6.json`
- `inspect_schema.php`, `inspect_indexes.php`, `inspect_tables.php`, `inspect_pivots.php`
- `php_full_baseline.log`, `php_full_final.log`
- `run_regression_groups.ps1`
- `reg_auth_access.log`, `reg_dashboard_admin.log`, `reg_opt.log`, `reg_brigade.log`, `reg_lab_iso.log`, `reg_documentation.log`, `reg_consistency_integrity.log`, `reg_export_import_upload.log`
- `js_tests.log`, `tsc.log`

Bukti historis E5 yang dirujuk: `C:\Users\bptph_3f2bly8\AppData\Local\Temp\opencode\sim_bpt_9e5_evidence\cross_module_harness_final.log` dan `cross_module_harness_postfix.log`.

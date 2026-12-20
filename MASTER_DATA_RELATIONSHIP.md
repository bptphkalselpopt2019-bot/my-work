# Relasi Master Data — SIM-BPT (Tahap 9.8A)

Dokumen ini memetakan hubungan antar data referensi dan antara master dengan transaksi berdasarkan **FK, pivot, dan pemakaian aktual** di `database/migrations`, model, dan controller. Ini adalah rancangan; tidak ada perubahan skema, FK, atau data yang dilakukan.

Bukti umum: snapshot 9.8 mencatat **185 FK** dengan rincian `SET NULL` 91, `RESTRICT` 47, `CASCADE` 47; `PRAGMA foreign_key_check` = 0. Tidak ada tabel dengan `deleted_at` (DQ-015).

## 1. Prinsip relasi

1. FK sudah ada pada sebagian besar hubungan; rancangan **tidak menambah FK baru** tanpa kebutuhan yang terbukti.
2. `RESTRICT` dipakai untuk master yang direferensikan transaksi; `CASCADE` hanya untuk pivot murni; `SET NULL` hanya bila kehilangan referensi memang diterima (misalnya `verified_by`).
3. Koeksistensi lama/baru tidak dihapus; ditetapkan sumber kebenaran dan aturan arbitrasi.
4. Relasi yang saat ini hanya berupa teks (misalnya `opt_targets.commodities`, `pesticides.active_ingredient`) tidak boleh dijadikan kunci tanpa keputusan.
5. Kardinalitas dinyatakan dalam bentuk `1:N` atau `M:N` sesuai pemakaian aktual.

## 2. Peta relasi kelompok Wilayah–Pertanian–OPT

| Hubungan | Kardinalitas | Mekanisme existing | on_delete | Bukti | Status |
|---|---|---|---|---|---|
| `regions` hierarki | 1:N (self) | `regions.parent_id → regions.id` | RESTRICT | `database/migrations/2026_11_10_000000_create_regions_table.php:11-22` | Ada |
| `regions` → `opt_attack_reports` | 1:N | `kabupaten_id`, `kecamatan_id`, `desa_id` | RESTRICT | `database/migrations/2026_11_13_000000_create_opt_attack_reports_table.php:11-65` | Ada |
| `regions` → `dpi_reports` | 1:N | `kabupaten_id`, `kecamatan_id`, `desa_id` | RESTRICT | `database/migrations/2026_11_14_000000_create_dpi_reports_table.php:11-42` | Ada |
| `regions` → `opt_area_records` | 1:N | empat kolom region | RESTRICT | `database/migrations/2026_11_23_000000_create_opt_area_records_table.php:11-65` | Ada |
| `commodities` ↔ `opt_targets` | M:N | pivot `komoditas_opt` (aktif) + teks `opt_targets.commodities` (ringkasan) | CASCADE pada pivot | `...integrate_opt_pesticide_master_data.php:69-77,231-252`; `OptReportController.php:323-327,539-541` | Ada + koeksistensi |
| `commodities` → laporan OPT/DPI/OptArea | 1:N | `commodity_id` | RESTRICT | migrasi laporan di atas | Ada |
| `opt_targets` → laporan OPT/OptArea | 1:N | `opt_target_id` | RESTRICT | migrasi laporan di atas | Ada |
| `commodities` ← impor Opt Area | 1:N | impor membuat/mengaktifkan master | — | `app/Support/OptAreaImporter.php:785-946` | Perlu tata kelola (DQ-036) |

Catatan: pivot `komoditas_opt` adalah dasar validasi bahwa OPT harus terhubung ke komoditas. Kolom teks `opt_targets.commodities` disinkronkan saat CRUD, tetapi bukan sumber relasi utama.

## 3. Peta relasi Pengendalian

| Hubungan | Kardinalitas | Mekanisme existing | on_delete | Bukti | Status |
|---|---|---|---|---|---|
| `pesticide_categories` → `pesticides` | 1:N | `pesticides.category_id` | RESTRICT | `...create_sim_bpt_tables.php:19-26,41` | Ada |
| `pesticides` ↔ `opt_targets` | M:N | pivot `opt_target_pesticide` (umum) | CASCADE | `...create_sim_bpt_tables.php:67-71` | Ada + koeksistensi |
| `pesticides` ↔ `commodities` | M:N | pivot `commodity_pesticide` | CASCADE | `...add_active_ingredients_and_commodity_targets.php:24-29` | Ada |
| `pesticides` × `commodities` × `opt_targets` | M:N:N (triplet) | `pestisida_opt` dengan dosis, metode, sumber, verifikasi | pesticide CASCADE, opt/commodity RESTRICT, `verified_by` SET NULL | `...integrate_opt_pesticide_master_data.php:79-98`; `app/Models/PestisidaOpt.php:9-47` | Ada |
| `active_ingredients` ↔ `pesticides` | M:N | pivot `pestisida_bahan_aktif` (`concentration`, `concentration_unit`) | pesticide CASCADE, ingredient RESTRICT | `...integrate_opt_pesticide_master_data.php:57-67` | Ada |
| `pesticides` → bahan aktif lama | 1:N | `pesticide_active_ingredients` | CASCADE | `...add_active_ingredients_and_commodity_targets.php:12-22` | Ada + koeksistensi |
| `pesticides.active_ingredient` | 1:1 teks | kolom string legacy | — | `...create_sim_bpt_tables.php:39-40` | Manual + koeksistensi |

### 3.1 Strategi arbitrasi (rancangan, belum implementasi)

| Pasangan | Fungsi masing-masing | Sumber kebenaran usulan | Tindakan yang **tidak** boleh dilakukan sekarang |
|---|---|---|---|
| `komoditas_opt` ↔ `opt_targets.commodities` | Pivot = relasi aktif & validasi; teks = ringkasan/legacy | Pivot `komoditas_opt` | Menghapus kolom teks tanpa migrasi backfill |
| `pestisida_opt` ↔ `opt_target_pesticide` | Rekomendasi lengkap vs pasangan umum | `pestisida_opt` untuk rekomendasi; `opt_target_pesticide` untuk relasi umum | Menyatukan keduanya tanpa memindahkan atribut dosis/verifikasi |
| `active_ingredients`+`pestisida_bahan_aktif` ↔ `pesticide_active_ingredients` ↔ `pesticides.active_ingredient` | Master baru + pivot, detail lama, teks legacy | `active_ingredients` + `pestisida_bahan_aktif` setelah sumber resmi disetujui | Menghapus tabel lama atau menimpa teks historis |

Arbitrasi harus menghasilkan: daftar master kanonik, aturan sinkronisasi dua arah yang diaudit, dan prosedur koreksi data. Sampai itu disetujui, semua jalur tetap dipertahankan (DQ-008, DQ-045, DQ-046).

## 4. Peta relasi Brigade, Laboratorium & ISO

| Hubungan | Kardinalitas | Mekanisme existing | on_delete | Bukti | Status |
|---|---|---|---|---|---|
| `pesticides` → `pesticide_batches` | 1:N | FK + unique `(pesticide_id, batch_number)` | bervariasi | `...create_sim_bpt_tables.php:73-85` | Ada |
| `procurements` → `procurement_details` → `pesticides`/batch | 1:N | FK; `number` unique pada dokumen | RESTRICT/CASCADE bervariasi | `...create_sim_bpt_tables.php:87-116` | Ada; `storage_location` teks |
| `procurements` → `procurement_receipts` → details | 1:N | FK + `number` unique | bervariasi | `...create_procurement_plans_and_receipts.php:21-45` | Ada |
| `pesticide_requests` → `distributions` → `bast_documents` | 1:1..1 | FK request; `distribution_id` unique pada BAST | bervariasi | `...create_sim_bpt_tables.php:143-243` | Ada; status string |
| `stock_transactions` → details → `pesticides`/batch | 1:N | FK + `reference_type/id` polimorfik (bukan FK DB) | bervariasi | `...create_sim_bpt_tables.php:118-141` | Ada + K (polimorfik) |
| `brigade_assets` → `brigade_asset_loans`/`brigade_asset_events`/`brigade_asset_units` | 1:N | FK + `inventory_code`/`unit_code` unique | bervariasi | `...create_brigade_asset_tables.php:11-73`; `...add_asset_schedule_and_unit_tracking.php:11-38` | Ada; `asset_type`/`location` teks |
| `regions` ↔ `users`/`pesticide_requests`/`activity_documentations` | 1:N (sebagian) | FK pada `activity_documentations`; teks pada user & permohonan | — | `...create_activity_documentations_table.php:11-35`; seeder user | Berulang + K |
| `iso_samples` → `iso_test_requests`, `commodities`, `regions` | N:1 | FK + `sample_code` unique | bervariasi | `...create_iso_samples_table.php:14-28` | Ada |
| `iso_test_records` → sampel/metode/personel; reagen & alat | N:1, M:N | FK + unique `(sample, method)`; pivot record–reagen/alat | bervariasi | `...create_iso_test_record_tables.php:31-100` | Ada; `parameter_name` teks |
| `iso_quality_control_plans` → records → rekam/analis | 1:N | FK; `parameter_name` teks, bukan FK ke parameter | bervariasi | `...create_iso_quality_control_tables.php:11-65` | Ada + Berulang + K |
| `iso_internal_audit_programs` → audits → checklist/findings → NCR | 1:N | FK lengkap; `number`/`audit_code`/`report_number` unique | bervariasi | `...create_iso_internal_audits_and_nonconformities.php:11-114` | Ada |
| `iso_audit_assignment_letters` → audits/personel | N:1 | FK + `letter_number` unique; item mengulang `employee_number/position` | bervariasi | `...expand_iso_internal_audit_workflow.php:48-73` | Ada + Berulang |
| `iso_personnel` → `users` | 0..1:1 | `user_id` nullable | SET NULL | `...create_iso_personnel_tables.php:11-25` | Ada + K (NIP duplikat) |
| `iso_personnel` → pelatihan/kompetensi | 1:N | child cascade | CASCADE | migrasi yang sama | Ada |
| `iso_personnel` → `iso_equipment` | 1:N | `responsible_personnel_id` | SET NULL | `...create_iso_equipment_tables.php:11-43` | Ada |
| `iso_equipment` → `iso_equipment_histories` | 1:N | FK equipment | CASCADE | migrasi yang sama | Ada |
| `iso_test_parameters` → `iso_personnel` | N:0..1 | `default_analyst_personnel_id` | SET NULL | `...create_iso_test_parameters_table.php:11-36` | Ada |
| `iso_test_parameters` ↔ permohonan uji | M:N through pivot | `iso_test_request_parameter` dengan `iso_sample_id` | lihat DQ-048 | `...add_sample_to_iso_test_request_parameter.php:11-23` | Ada + K (NULL unik) |
| `iso_test_methods`, `iso_reagents` → parameter/rekaman | 1:N | kolom/kode metode & reagen | bervariasi | `...create_iso_test_record_tables.php:11-29` | Ada + K (sumber metode) |
| `iso_documents`, `iso_external_documents` → user | N:0..1 | `uploaded_by` | SET NULL | `...create_iso_documents_table.php:11-35`; `...create_iso_external_documents_table.php:11-40` | Ada |
| `iso_record_archives` → permohonan/rekaman | N:1 | index request/record + `record_type` | — | `...create_iso_record_archives_table.php:12-45` | Ada |
| `iso_lhu_amendments` → LHU | 1:N | `previous_lhu_number`, `lhu_number` | — | `...extend_iso_test_request_workflow.php:35-44` | Ada |

Risiko khusus: unique `(request, sample, parameter)` mencakup `iso_sample_id` yang nullable. Jika RDBMS mengizinkan banyak NULL, duplikat parameter tanpa sampel tidak dicegah (DQ-048). Perlu diuji dengan data uji aman, bukan di produksi.

## 5. Peta relasi Administrasi & Sistem

| Hubungan | Kardinalitas | Mekanisme existing | on_delete | Bukti | Status |
|---|---|---|---|---|---|
| `users` → laporan OPT/DPI/OptArea | 1:N | `reported_by`, `created_by`, `updated_by` | SET NULL | migrasi laporan | Ada |
| `users` → `audit_logs` | 1:N | `user_id` | — | `...create_sim_bpt_tables.php:274-285` | Ada (actor belum andal) |
| `users` → `iso_personnel` | 1:0..1 | `user_id` | SET NULL | `...create_iso_personnel_tables.php:11-25` | Ada |
| `roles` → `users` | Tidak ada FK aktif | kolom `users.role` string | — | `...create_sim_bpt_tables.php:11-17`; `EnsureRole.php:15-23` | K |
| `audit_logs` → objek | Polimorfik longgar | `model_type`, `model_id` | — | `AuditLogger.php:12-26` | Ada |
| Histori/event domain | 1:N | `bast_histories`, `*_events`, `iso_equipment_histories`, `brigade_asset_events` | CASCADE/SET NULL bervariasi | inventaris audit 9.8A | Ada |

## 6. Kardinalitas ringkas (ringkasan)

```
regions (1) ──< opt_attack_reports / dpi_reports / opt_area_records
regions (1) ──< regions (self)
commodities (M) ──< komoditas_opt >── (1) opt_targets
commodities (1) ──< opt_area_records / laporan
opt_targets (1) ──< laporan OPT / OptArea
pesticide_categories (1) ──< pesticides (1)
pesticides (M) ──< opt_target_pesticide >── (1) opt_targets
pesticides (1) ──< commodity_pesticide >── (1) commodities
pesticides,commodities,opt_targets ──< pestisida_opt (triplet + atribut)
active_ingredients (M) ──< pestisida_bahan_aktif >── (1) pesticides
iso_personnel (1) ──< iso_equipment ──< iso_equipment_histories
iso_personnel (0..1) ── users
iso_test_parameters (1) ──< iso_test_request_parameter >── permohonan/sampel
users (1) ──< audit_logs, laporan, iso_personnel
pesticides (1) ──< pesticide_batches ──< procurement/receipt/stock details
pesticide_requests (1) ──< distributions (1) ──< bast_documents (1)
brigade_assets (1) ──< loans / events; brigade_asset_units ──< loans / events
iso_test_requests (1) ──< iso_samples (1) ──< iso_test_records
iso_test_methods (1) ──< iso_test_parameters / iso_test_records / QC plans
iso_internal_audit_programs (1) ──< audits ──< checklist / findings ──< NCR
iso_audit_assignment_letters (N) ──< audits, iso_personnel
```

## 7. Aturan integritas yang harus dipertahankan

- Master yang direferensikan transaksi tidak boleh dihapus; gunakan status nonaktif.
- `SET NULL` pada `verified_by` harus tetap dipahami sebagai kehilangan actor; jangan diisi otomatis (DQ-001).
- `CASCADE` pada pivot boleh tetap, tetapi penghapusan master harus dicegah bila pivot dipakai transaksi.
- Unique index yang ada (`code`, `request_number`, `sample_code`, `lhu_number`, triplet `pestisida_opt`, composite `opt_area_records`) harus dipertahankan.
- Unsupported NULL unique pada parameter uji perlu keputusan (DQ-048).
- Tidak ada `deleted_at`; strategi histori memakai `AuditLogger` dan tabel event/histori yang sudah ada.

## 8. Risiko teknis relasi

| ID | Risiko | Dampak | Status |
|---|---|---|---|
| DR-01 | Tiga pasang master lama/baru tanpa arbitrasi | Rekomendasi/daftar berbeda antarhalaman | Terbukti (DQ-008) |
| DR-02 | `komoditas_opt` hanya insert, tidak menghapus relasi lama | Relasi stale setelah master diubah | Terbukti (DQ-046) |
| DR-03 | Impor Opt Area memutasi master tanpa audit khusus | Master berubah di luar tata kelola | Terbukti (DQ-036) |
| DR-04 | `kode_kabupaten` dan `event_code` bukan FK/teks tervalidasi | Referensi wilayah/kejadian tidak konsisten | Perlu konfirmasi |
| DR-05 | Unique dengan kolom nullable pada parameter uji | Duplikat parameter tanpa sampel | Perlu konfirmasi (DQ-048) |
| DR-06 | Generator nomor tanpa lock/retry | Transaksi konkuren gagal | Potensial (DQ-023) |
| DR-07 | `SET NULL` pada actor verifikasi | Jejak audit hilang saat user dihapus | Terbukti (DQ-001/DQ-007) |
| DR-08 | `test_method`/`test_parameters`/`parameter_name` bukan FK ke master | Master metode/parameter tidak menjadi sumber kebenaran | Terbukti |
| DR-09 | Wilayah pada user & permohonan masih teks | Rekap wilayah bisa berbeda dari `regions` | Terbukti |
| DR-10 | `storage_location` teks di tiga tabel | Lokasi barang tidak konsisten | Terbukti |
| DR-11 | `reference_type/id` transaksi stok polimorfik | Integritas referensi tidak dijamin DB | Terbukti |
| DR-12 | Surat tugas audit mengulang `employee_number/position/team` | Data personel stale bila master berubah | Terbukti |
| DR-13 | Format penomoran tidak seragam dan `$dateColumn` tidak dipakai | Nomor tidak mengikuti tanggal dokumen; konkurensi gagal | Perlu konfirmasi (DQ-023) |

## 9. Persetujuan yang diperlukan

Sebelum perubahan skema apa pun, pemilik aplikasi harus menyetujui:

1. Master kanonik untuk komoditas–OPT, pestisida–OPT, dan bahan aktif.
2. Aturan sinkronisasi dua arah dan prosedur koreksi beraudit.
3. Kebijakan impor: apakah boleh membuat/mengaktifkan master.
4. Perlakuan `kode_kabupaten`/`event_code` sebagai referensi atau atribut transaksi.
5. Strategi unique untuk parameter uji tanpa sampel.
6. Strategi penomoran yang aman konkurensi.
7. Kebijakan retensi/histori karena tidak ada `soft delete`.

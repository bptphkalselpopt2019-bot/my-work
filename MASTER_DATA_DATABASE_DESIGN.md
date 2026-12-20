# Desain Database Master Data — SIM-BPT (Tahap 9.8A)

Dokumen ini merancang struktur tabel, PK/FK, kode unik, status aktif/nonaktif, tanggal berlaku, audit trail, dan strategi histori untuk Master Data. **Semua perubahan di sini adalah usulan**. Tidak ada migrasi yang dijalankan, tidak ada kolom/tabel existing yang dihapus, dan tidak ada data transaksi yang diubah.

## 1. Prinsip desain

1. **Gunakan tabel existing.** Tidak ada tabel master baru yang diusulkan pada tahap ini; tabel lama yang masih dipakai tetap dipertahankan.
2. **PK tetap `id` (bigint)** mengikuti pola seluruh migrasi; kode bisnis adalah kandidat unique index, bukan pengganti PK.
3. **Kode unik hanya dijadikan constraint setelah data dibersihkan dan disetujui.** Saat ini `commodities.code` dan `opt_targets.code` nullable tanpa unique (DQ-045).
4. **Status aktif/nonaktif memakai `is_active` yang sudah ada**; tidak memperkenalkan `deleted_at` karena tidak ada soft delete saat ini (DQ-015).
5. **Tanggal berlaku hanya diusulkan untuk master yang nilainya berubah mengikuti waktu** dan belum memilikinya; contoh `iso_documents.effective_date` sudah ada sehingga tidak ditambah.
6. **Audit trail memakai `audit_logs`/`AuditLogger` yang ada**, ditambah pola tabel event/histori domain yang sudah ada. Tidak membuat tabel histori generik baru.
7. **Data historis tidak ditimpa.** Koreksi dan backfill harus beraudit.

## 2. Struktur tabel existing yang menjadi fondasi

Legenda: **E** = sudah ada; **U** = usulan penambahan/penyesuaian (belum diimplementasikan); **K** = perlu konfirmasi.

### 2.1 Wilayah

| Tabel | PK | Kode unik | Status aktif | Tanggal berlaku | FK keluar | Audit/histori | Catatan |
|---|---|---|---|---|---|---|---|
| `regions` | E: `id` | E: `code` unique; E: `(parent_id, level, name)` unique | E: `is_active` | — | E: self `parent_id` RESTRICT | `audit_logs` (U: wajib untuk perubahan `code`/`level`/`is_active`) | `code` nullable; format K. Bukti: `database/migrations/2026_11_10_000000_create_regions_table.php:11-22` |

### 2.2 Pertanian & OPT

| Tabel | PK | Kode unik | Status aktif | Tanggal berlaku | FK keluar | Audit/histori | Catatan |
|---|---|---|---|---|---|---|---|
| `commodities` | E: `id` | E: `name` unique; U: `code` unique setelah cleanup | E: `is_active` | U: `effective_from`, `effective_to` (K, hanya bila periode berlaku diperlukan) | — | `audit_logs` (U: wajib untuk `code`, `group_name`, `is_active`) | `code` nullable; backfill 3 huruf + suffix K. Bukti: `...create_sim_bpt_tables.php:28-33`; `...integrate_opt_pesticide_master_data.php:13-21,159-173` |
| `opt_targets` | E: `id` | E: `name` unique via validasi; U: `code` unique setelah cleanup | E: `is_active` | U: `effective_from`, `effective_to` (K) | — | `audit_logs` (U: wajib untuk `code`, `type`, `is_active`) | Generator `OPT-###` K. Bukti: `...create_sim_bpt_tables.php:54-65`; `...integrate_opt_pesticide_master_data.php:23-29,176-194` |
| `komoditas_opt` | E: `id` | E: `(commodity_id, opt_target_id)` unique | — | — | E: CASCADE ke dua master | `audit_logs` (U: insert & hapus relasi) | Relasi aktif; sinkronisasi dua arah belum ada (DQ-046). Bukti: `...integrate_opt_pesticide_master_data.php:69-77` |
| `opt_targets.commodities` | — | — | — | — | — | Mengikuti audit `opt_targets` | Kolom teks ringkasan; **tidak dihapus** pada rancangan ini |

### 2.3 Pengendalian

| Tabel | PK | Kode unik | Status aktif | Tanggal berlaku | FK keluar | Audit/histori | Catatan |
|---|---|---|---|---|---|---|---|
| `pesticide_categories` | E: `id` | E: `code` unique | E: `is_active` | — | — | `audit_logs` | Bukti: `...create_sim_bpt_tables.php:19-26` |
| `pesticides` | E: `id` | E: `code` unique | E: `is_active` | E: `registration_date`, `registration_expiry_date` | E: `category_id` RESTRICT | `audit_logs` (U: wajib untuk `code`, `unit`, `inventory_type`, `registration_*`, `is_active`) | Banyak field teks bebas; `unit` belum divalidasi ke daftar (DQ-032). Bukti: `...create_sim_bpt_tables.php:35-52`; `...add_inventory_types...:11-14` |
| `active_ingredients` | E: `id` | E: `name` unique | E: `is_active` | — | — | `audit_logs` | Sumber kimia K. Bukti: `...integrate_opt_pesticide_master_data.php:43-55` |
| `pestisida_bahan_aktif` | E: `id` | E: `(pesticide_id, active_ingredient_id)` unique | — | — | E: pesticide CASCADE, ingredient RESTRICT | `audit_logs` | `concentration`/`concentration_unit` teks K. Bukti: `...integrate_opt_pesticide_master_data.php:57-67` |
| `pesticide_active_ingredients` | E: `id` | — | — | — | E: pesticide CASCADE | — | Master lama; **tidak dihapus**. Bukti: `...add_active_ingredients...:12-22` |
| `pestisida_opt` | E: `id` | E: `(pesticide_id, commodity_id, opt_target_id)` unique | — | E: `verified_at` (bukan tanggal berlaku) | E: pesticide CASCADE, opt/commodity RESTRICT, `verified_by` SET NULL | `audit_logs` (U: perubahan dosis/status verifikasi) | Verifikasi rekomendasi berbeda domain dari verifikasi laporan. Bukti: `...integrate_opt_pesticide_master_data.php:79-98` |
| `opt_target_pesticide` | E: PK gabungan | — | — | — | E: CASCADE | — | Relasi umum; **tidak dihapus**. Bukti: `...create_sim_bpt_tables.php:67-71` |
| `pesticide_batches` | E: `id` | E: `(pesticide_id, batch_number)` unique | — | E: `expiry_date` | E: FK pesticide | `audit_logs` | `storage_location` teks K. Bukti: `...create_sim_bpt_tables.php:73-85` |
| `procurements`/`procurement_receipts` | E: `id` | E: `number` unique | E: `status` string | — | E: FK terkait | `audit_logs` | `supplier`, `source`, `document_number` teks K |
| `stock_transactions` | E: `id` | E: `number` unique | E: `type` string | — | E: FK detail; `reference_type/id` polimorfik | `audit_logs` | Reference bukan FK DB (DR-11) |
| `pesticide_requests`/`distributions`/`bast_documents` | E: `id` | E: `number` unique; BAST `distribution_id` unique | E: `status` string | — | E: FK user/commodity/OPT/request | E: `bast_histories` + `audit_logs` | Wilayah pada permohonan masih teks (DR-09) |
| `stock_requests` | E: `id` | E: `number` unique | E: `status`, `priority` | — | E: FK terkait | `audit_logs` | Status/prioritas statik K |
| `brigade_assets`/`brigade_asset_units` | E: `id` | E: `inventory_code`, `unit_code` unique | E: `condition`, `usage`, `status` | E: `due_on` pada loan | E: FK region/unit | E: `brigade_asset_events` + `audit_logs` | `asset_type`, `location` teks K. Bukti: `...create_brigade_asset_tables.php:11-73` |
| `activity_documentations` | E: `id` | — | E: `category`, `activity_type` | — | E: FK user/region/distribution/report | `audit_logs` | Hanya create + monitoring (DQ-012) |

### 2.4 Laboratorium & ISO

| Tabel | PK | Kode unik | Status aktif | Tanggal berlaku | FK keluar | Audit/histori | Catatan |
|---|---|---|---|---|---|---|---|
| `iso_test_methods` | E: `id` | E: `code` unique | E: `is_active` | U: `effective_from`, `effective_to` (K) | Dipakai parameter/rekaman | `audit_logs` | Sumber metode K. Bukti: `...create_iso_test_record_tables.php:11-29` |
| `iso_reagents` | E: `id` | E: `code` unique | E: `is_active` | — | Dipakai parameter/rekaman | `audit_logs` | Bukti: migrasi yang sama |
| `iso_test_parameters` | E: `id` | E: `code` unique | E: `is_active` | U: `effective_from`, `effective_to` (K, bila metode berubah versi) | E: `default_analyst_personnel_id` SET NULL | `audit_logs` | `unit`, `method`, `instruction_number` K. Bukti: `...create_iso_test_parameters_table.php:11-36` |
| `iso_documents` | E: `id` | K: `code` belum ditegaskan unik di migrasi | E: `status` (draft, dll.) | E: `effective_date` | E: `uploaded_by` SET NULL | `audit_logs` + versi `revision` | Jangan menambah `effective_date` baru. Bukti: `...create_iso_documents_table.php:11-35` |
| `iso_external_documents` | E: `id` | K: `document_number` | E: `status` | — | E: `uploaded_by` SET NULL | `audit_logs` | Klasifikasi K. Bukti: `...create_iso_external_documents_table.php:11-40` |
| `iso_personnel` | E: `id` | E: `employee_number` unique nullable | E: `is_active` | — | E: `user_id` SET NULL | `audit_logs` + child training/competency | NIP bukan kunci; gunakan `employee_number`. Bukti: `...create_iso_personnel_tables.php:11-25` |
| `iso_equipment` | E: `id` | E: `code` unique | E: `status` | E: `next_calibration_on` | E: `responsible_personnel_id` SET NULL | E: `iso_equipment_histories` + `audit_logs` | Kriteria “layak” K. Bukti: `...create_iso_equipment_tables.php:11-43` |
| `iso_equipment_assessments` | E: `id` | — | E: evaluation `layak/tidak_layak` | E: `next_due_on` | E: FK alat/user | `audit_logs` | `acceptance_criteria` teks K. Bukti: `...create_iso_equipment_assessments_table.php:18-38` |
| `iso_samples` | E: `id` | E: `sample_code` unique | — | — | E: FK request/commodity/region | `audit_logs` | `sample_type`/`condition` teks K. Bukti: `...create_iso_samples_table.php:14-28` |
| `iso_test_requests` | E: `id` | E: `request_number`, `lhu_number` unique | E: `status` (17 nilai) | — | E: FK personel/user; `test_method`/`test_parameters` teks | E: `iso_test_request_events`, `iso_lhu_amendments` | Metode/parameter bukan FK (DR-08). Bukti: `...create_iso_test_requests_tables.php:11-69` |
| `iso_test_records` | E: `id` | E: unique `(sample, method)` | E: `status` (5 nilai) | — | E: FK sample/metode/personel; pivot reagen/alat | E: `iso_test_record_events` | Bukti: `...create_iso_test_record_tables.php:31-100` |
| `iso_test_record_results` | E: `id` | — | — | — | E: FK rekam uji; `parameter_name` teks | `audit_logs` | Perlu konfirmasi FK ke parameter (DR-08) |
| `iso_quality_control_plans`/`records` | E: `id` | — | E: `control_type`, `conformity` | — | E: FK metode/rekam/analis | E: `iso_quality_control_events` | `parameter_name`, z-score K. Bukti: `...create_iso_quality_control_tables.php:11-65` |
| `iso_internal_audit_programs` | E: `id` | E: `(name, year)` unique; E: `number` unique | E: `audit_type`/status | — | FK ke audit | `audit_logs` | Tipe audit K. Bukti: `...expand_iso_internal_audit_workflow.php:11-22` |
| `iso_internal_audits` | E: `id` | E: `audit_code`, `report_number` unique | E: `status` (4 nilai) | — | E: FK program/personel | `audit_logs` | Checklist & findings |
| `iso_nonconformities` | E: `id` | E: `number` unique | E: `status` | — | E: FK finding | E: `iso_nonconformity_events` | Kategori K (DQ-klasifikasi) |
| `iso_audit_assignment_letters` | E: `id` | E: `letter_number` unique; unique audit | — | — | E: FK audit/personel | `audit_logs` | Item mengulang data personel (DR-12) |

### 2.5 Administrasi & Sistem

| Tabel | PK | Kode unik | Status aktif | Tanggal berlaku | FK keluar | Audit/histori | Catatan |
|---|---|---|---|---|---|---|---|
| `users` | E: `id` | E: `email` unique; **tidak ada** unique `nip` | E: `is_active` | — | — | `audit_logs` actor | `nip` duplikat DQ-003; jangan jadikan kunci. Bukti: `...add_sim_bpt_fields_to_users_table.php:11-21` |
| `roles` | E: `id` | E: `slug` unique | — | — | Tidak ada FK aktif | — | Penggunaan runtime K; jangan dipakai sebagai dasar. Bukti: `...create_sim_bpt_tables.php:11-17` |
| `audit_logs` | E: `id` | — | — | E: `created_at` | Polimorfik `model_type/model_id` | Ini sendiri adalah histori | U: pastikan actor nyata dan alasan; K: proteksi terhadap perubahan. Bukti: `...create_sim_bpt_tables.php:274-285`; `AuditLogger.php:12-26` |

## 3. Usulan perubahan skema (tidak dijalankan)

| ID | Usulan | Tujuan | Prasyarat | Risiko teknis | Status |
|---|---|---|---|---|---|
| DB-01 | Unique index pada `commodities.code` setelah `NULL`/duplikat dibersihkan | Kunci bisnis komoditas | Keputusan format kode & audit data | Import lama bisa gagal bila kode kosong | K |
| DB-02 | Unique index pada `opt_targets.code` setelah cleanup | Kunci bisnis OPT | Keputusan format `OPT-###` | Sinkronisasi import bisa gagal | K |
| DB-03 | `effective_from`, `effective_to` pada master yang berubah versi (komoditas, OPT, metode, parameter) | Histori berlaku | Keputusan SOP masa berlaku | Perlu query as-of pada transaksi; kompleksitas naik | K |
| DB-04 | Wajib audit perubahan master pada `audit_logs` dengan actor auth | Akuntabilitas | Daftar aksi master disetujui | 134 call site sudah ada; konsistensi format perlu diuji | P |
| DB-05 | Alasan perubahan tercatat di `description`/`new_values` | Jejak keputusan | Keputusan format alasan | Jika field baru diperlukan, itu adalah perubahan skema tambahan | K |
| DB-06 | Strategi unique untuk `iso_test_request_parameter` tanpa sampel | Cegah duplikat parameter | Uji perilaku NULL aman | Sentinel/PARTIAL INDEX berbeda di RDBMS | K (DQ-048) |
| DB-07 | Strategi sequence/lock/retry untuk seluruh generator (`PU`/`SMP`/`LHU` dan Brigade/ISO lokal) | Penomoran aman konkuren & seragam | Keputusan format resmi | Perubahan generator menyentuh transaksi | K (DQ-023) |
| DB-08 | Referensi `storage_location` dan `asset_type` sebagai master, bukan teks bebas | Konsistensi lokasi & jenis aset | Sumber resmi/daftar disetujui | Data lama perlu pemetaan beraudit | K |
| DB-09 | Referensi wilayah pada `users` dan `pesticide_requests` ke `regions` | Rekap wilayah konsisten | Kode wilayah resmi | Data teks lama tidak boleh ditimpa | K (DR-09) |
| DB-10 | FK dari `iso_test_requests.test_method`, `iso_test_parameters.method`, `iso_test_record_results.parameter_name`, `iso_quality_control_*.parameter_name` ke master | Sumber kebenaran metode/parameter | Sumber metode disetujui | Backfill teks ke kode bisa gagal bila tidak cocok | K (DR-08) |
| DB-11 | Satu definisi kriteria “layak” alat dan evaluasi QC/z-score | Penilaian dapat diaudit | SOP/standar resmi | Jangan mengarang ambang batas | K |
| DB-12 | Klasifikasi temuan/NCR yang konsisten | Pelaporan audit mutu tidak ambigu | Keputusan pemilik | Dua klasifikasi existing harus dipetakan | K |

**Tidak diusulkan:** penghapusan `opt_targets.commodities`, `pesticide_active_ingredients`, `pesticides.active_ingredient`, `pestisida_opt`, `opt_target_pesticide`, kolom teks `test_method`/`test_parameters`/`parameter_name`, `storage_location`, atau `asset_type`; penambahan `deleted_at`; `CHECK` constraint sebelum daftar status final; tabel master baru untuk enum statis.

## 4. Strategi status aktif/nonaktif

- Gunakan `is_active` yang ada (`regions`, `commodities`, `opt_targets`, `pesticide_categories`, `pesticides`, `active_ingredients`, `iso_personnel`, `iso_test_methods`, `iso_reagents`, `iso_test_parameters`).
- Untuk master dengan `status` (misalnya `iso_equipment`, `iso_documents`), status mengikuti enum existing dan tidak diganti `is_active` tanpa keputusan.
- Nonaktifkan master, jangan hapus, bila masih direferensikan transaksi.
- Master nonaktif tetap tampil di riwayat/arsip, tetapi tidak boleh dipilih pada form baru.
- Import Opt Area yang mengaktifkan kembali master memerlukan audit dan kebijakan (DQ-036).

## 5. Strategi tanggal berlaku dan histori

| Kebutuhan | Pendekatan usulan | Dasar existing |
|---|---|---|
| Mengetahui kapan master berlaku | `effective_from`/`effective_to` hanya untuk master yang berubah versi (DB-03) | `iso_documents.effective_date` sudah ada; `pesticides.registration_date/expiry` sudah ada |
| Mengetahui siapa mengubah apa | `audit_logs.old_values/new_values/user_id` | `AuditLogger.php:12-26` |
| Riwayat transisi status | Tabel event/histori domain yang sudah ada | `bast_histories`, `iso_test_request_events`, `iso_test_record_events`, `iso_quality_control_events`, `iso_nonconformity_events`, `iso_equipment_histories`, `brigade_asset_events` |
| Arsip berkas | `iso_record_archives` dengan `sha256`, `version` | `...create_iso_record_archives_table.php:12-45` |
| Koreksi data | Baris/prosedur beraudit; tidak overwrite massal | Prinsip 9.8 |

Histori master tidak memakai tabel baru karena `audit_logs` sudah mampu menyimpan `old_values`/`new_values`. Bila ternyata diperlukan histori atribut berlaku, keputusan DB-03 harus diambil terlebih dahulu.

## 6. Kode unik: kondisi saat ini dan syarat penggunaan

| Master | Kode | Kondisi saat ini | Syarat sebelum dijadikan kunci |
|---|---|---|---|
| `regions` | `code` | unique, nullable | Format resmi dikonfirmasi; `NULL` tidak dipakai sebagai kunci |
| `commodities` | `code` | nullable, tanpa unique | Format & cleanup disetujui (DB-01) |
| `opt_targets` | `code` | nullable, tanpa unique di DB | Format & cleanup disetujui (DB-02) |
| `pesticide_categories` | `code` | unique | Sudah dapat dipakai |
| `pesticides` | `code` | unique | Sudah dapat dipakai |
| `active_ingredients` | `name` | unique | Sumber taksonomi/kimia dikonfirmasi |
| `iso_equipment` | `code` | unique | Sudah dapat dipakai |
| `iso_personnel` | `employee_number` | unique, nullable | Pakai ini, bukan NIP; NIP duplikat DQ-003 |
| `iso_test_methods`/`iso_reagents`/`iso_test_parameters` | `code` | unique | Sumber metode/parameter dikonfirmasi |
| `users` | `email` | unique | Sudah dipakai; `nip` tidak unik |
| `request_number`/`sample_code`/`lhu_number` | unik di tabel transaksi | unique index ada | Generator konkurensi harus diselesaikan (DQ-023) |

## 7. Gate sebelum implementasi database

1. Pemilik proses menyetujui master kanonik untuk tiga pasang koeksistensi.
2. Format kode dan sumber resmi untuk `regions`, `commodities`, `opt_targets`, `kode_kabupaten`, `event_code` diputuskan.
3. Daftar enum/status final disetujui sebelum `CHECK` atau tabel referensi statis dipertimbangkan.
4. Strategi actor audit dan alasan perubahan diputuskan (DQ-001, DQ-007).
5. Uji aman untuk DQ-023 (penomoran) dan DQ-048 (NULL unique) dilakukan di lingkungan uji, bukan produksi.
6. Rencana backfill/koreksi disusun sebagai prosedur beraudit, bukan overwrite massal.
7. Persetujuan tertulis untuk menjalankan migrasi; sampai saat itu struktur tetap apa adanya.

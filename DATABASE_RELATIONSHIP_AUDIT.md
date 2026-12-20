# Audit Relasi Database Tahap 9.8

Tanggal: 24 November 2026  
Status: **Audit read-only. Tidak ada DDL/DML yang dijalankan terhadap database produksi maupun snapshot.**  
Sumber: snapshot SQLite read-only `sim-bpt-98-audit.sqlite` (salinan `sim-bpt-96-db-snapshot.sqlite`), `database\migrations`, model Eloquent, dan controller.

---

## 1. Ringkasan skema

| Item | Hasil |
| --- | --- |
| Tabel | 84 termasuk `migrations`; 83 tabel non-migrasi. |
| Migrasi | 46/46 `Ran`. |
| Primary key | Mayoritas `id INTEGER PRIMARY KEY`; tabel pivot memakai PK komposit (mis. `opt_target_pesticide(pesticide_id, opt_target_id)`). |
| Foreign key | 185 relasi terdeteksi. `PRAGMA foreign_key_check` → **0 pelanggaran**. |
| Unique index | Ada pada kode bisnis utama; detail di §3. |
| Nullable | Banyak kolom `*_by` dan metadata bersifat nullable. |
| Soft delete | **0 tabel** memiliki `deleted_at`. |
| Tabel kosong | 45 dari 83 tabel non-migrasi kosong pada snapshot. |

Catatan: tidak adanya pelanggaran FK membuktikan **konsistensi referensial**, bukan kesesuaian aturan bisnis atau kelengkapan data.

---

## 2. Distribusi aturan `ON DELETE`

| Aturan | Jumlah FK | Catatan |
| --- | ---: | --- |
| `SET NULL` | 91 | Baris anak tetap ada, tautan hilang. Banyak dipakai pada kolom `*_by`, `verified_by`, dan relasi dokumentasi. |
| `CASCADE` | 47 | Baris anak ikut terhapus (sampel, rekaman uji, detail permohonan, BAST, dll.). |
| `RESTRICT` | 47 | Induk tidak bisa dihapus saat anak ada (wilayah, master, metodologi). |
| `NO ACTION` | sisanya | Perilaku default SQLite. |

**Implikasi integritas:** penghapusan induk dapat menghilangkan konteks historis tanpa soft delete. Contoh: `pesticide_requests.user_id → users.id ON DELETE CASCADE` berarti penghapusan akun ikut menghapus permohonan. `audit_logs.user_id → users.id ON DELETE SET NULL` berarti jejak dapat kehilangan actor.

---

## 3. Unique index dan kunci bisnis

| Tabel | Kolom/kombinasi unik | Status |
| --- | --- | --- |
| `users` | `email` | Ada. |
| `users` | `nip` | **Tidak ada**; 6 akun memakai NIP sama. |
| `iso_test_requests` | `request_number`, `lhu_number` | Ada. |
| `iso_samples` | `sample_code` | Ada. |
| `opt_attack_reports` | `opt_reports_period_object_unique` (periode + objek pengamatan) | Ada. |
| `dpi_reports` | `dpi_reports_period_event_unique` (periode + event) | Ada. |
| `opt_target_pesticide` | PK komposit `(pesticide_id, opt_target_id)` | Ada. |
| `iso_record_archives` versi | `max(version)+1` di kode | **Tidak ada unique DB**; potensi konkurensi. |

Snapshot tidak memiliki duplikat `request_number`, `sample_code`, atau `lhu_number`. Namun generator memakai `id` terbesar tanpa lock/retry; unique index mencegah duplikat tersimpan tetapi salah satu transaksi konkuren dapat gagal (`app\Support\DocumentNumber.php:14-32`).

---

## 4. Relasi inti per modul

### 4.1 OPT/DPI

| Anak | Induk | `ON DELETE` | Penilaian |
| --- | --- | --- | --- |
| `opt_attack_reports.kabupaten_id/kecamatan_id/desa_id` | `regions.id` | `RESTRICT` | Baik: wilayah tidak bisa dihapus saat laporan ada. |
| `opt_attack_reports.commodity_id` | `commodities.id` | `RESTRICT` | Baik. |
| `opt_attack_reports.opt_target_id` | `opt_targets.id` | `RESTRICT` | Baik. |
| `opt_attack_reports.reported_by` / `verified_by` | `users.id` | `SET NULL` | **Risiko**: laporan terverifikasi dapat kehilangan pelapor/verifikator. Snapshot memang `verified_by = NULL`. |
| `dpi_reports` | pola sama dengan OPT | `RESTRICT`/`SET NULL` | Sama. |
| `activity_documentations.opt_report_id/dpi_report_id` | laporan | `SET NULL` | Dokumentasi tetap ada tetapi tautan bukti hilang saat laporan dihapus. |

Data snapshot: 2 laporan OPT dan 1 DPI semuanya memiliki pasangan komoditas–OPT yang valid di pivot `komoditas_opt` (contoh: Cabai id 3 ↔ Antraknosa id 8). **Tidak ditemukan pelanggaran relasi pada data aktual.**

### 4.2 Brigade/layanan

| Anak | Induk | `ON DELETE` | Penilaian |
| --- | --- | --- | --- |
| `pesticide_requests.user_id` | `users.id` | `CASCADE` | Penghapusan akun menghapus permohonan. |
| `pesticide_request_details.pesticide_request_id` | `pesticide_requests.id` | `CASCADE` | Detail ikut hilang. |
| `distributions.pesticide_request_id` | `pesticide_requests.id` | `RESTRICT` | Distribusi melindungi permohonan. |
| `distribution_details.distribution_id` | `distributions.id` | `CASCADE` | Detail ikut hilang. |
| `bast_documents.distribution_id` | `distributions.id` | `CASCADE` | BAST ikut hilang saat distribusi dihapus. |
| `bast_histories.bast_document_id` | `bast_documents.id` | `CASCADE` | Histori BAST ikut hilang. |
| `stock_requests.created_by` | `users.id` | `SET NULL` | Permohonan kehilangan pembuat; penghapusannya tidak diaudit. |

Tabel operasional Brigade kosong di snapshot, sehingga dampak runtime tidak dapat dibuktikan dari data; temuan bersifat desain/kode.

### 4.3 Laboratorium / ISO

| Anak | Induk | `ON DELETE` | Penilaian |
| --- | --- | --- | --- |
| `iso_samples.iso_test_request_id` | `iso_test_requests.id` | `CASCADE` | Sampel hilang saat permohonan dihapus. |
| `iso_test_records.iso_sample_id` | `iso_samples.id` | `CASCADE` | Rekaman uji hilang saat sampel dihapus. |
| `iso_test_record_results/equipment/reagents/events.iso_test_record_id` | `iso_test_records.id` | `CASCADE` | Seluruh bukti uji ikut hilang. |
| `iso_test_request_events.iso_test_request_id` | `iso_test_requests.id` | `CASCADE` | Jejak proses ikut hilang. |
| `iso_test_request_parameter.iso_sample_id` | `iso_samples.id` | `SET NULL` | Parameter sampel kehilangan tautan sampel. |
| Semua `*_by_personnel_id` | `iso_personnel.id` | `SET NULL` | Actor laboratorium dapat hilang dari data. |
| `iso_test_records.verified_by_personnel_id` / `approved_by_personnel_id` | `iso_personnel.id` | `SET NULL` | Verifikator/approver dapat hilang. |

Snapshot: 4 permohonan, 4 sampel, 4 rekaman uji. Tidak ada orphan FK. Nomor `PU`, `SMP`, dan `LHU` unik. Yang bermasalah bukan relasi, melainkan **kontrol status**: rekaman #1 memiliki verifikator = approver = personel #4, dan permohonan #2 memiliki reviewer = #4; tidak ada aturan independensi berbasis relasi.

### 4.4 Dokumentasi dan file

| Relasi | `ON DELETE` | Penilaian |
| --- | --- | --- |
| `activity_documentations.created_by`, `commodity_id`, `opt_target_id`, `desa_id`, `distribution_id`, `opt_report_id`, `dpi_report_id` | `SET NULL` | Dokumentasi tetap ada tetapi seluruh konteks dapat hilang. |
| `activity_documentations.kabupaten_id/kecamatan_id` | `RESTRICT` | Wilayah inti dilindungi. |
| `audit_logs.user_id` | `SET NULL` | Jejak kehilangan actor. |
| File pada disk | tidak ada FK | Tidak ada mekanisme DB untuk mendeteksi orphan. |

---

## 5. Master data yang tumpang tindih

| Master lama | Master baru | fakta snapshot | Masalah |
| --- | --- | --- | --- |
| `komoditas_opt` (24) | `opt_targets` (13) + `opt_targets.commodities` teks + pivot `komoditas_opt` | keduanya dipakai | Dua representasi relasi komoditas–OPT. Kode dokumentasi memakai pivot; OPT report menyimpan `opt_target_id` langsung. |
| `pestisida_opt` (42) | `opt_target_pesticide` (26) | keduanya dipakai | `pestisida_opt` memiliki dosis/satuan/metode; pivot baru hanya pasangan ID. Rekomendasi dapat berbeda. |
| `pestisida_bahan_aktif` (13) | `pesticide_active_ingredients` (13) | keduanya dipakai | `pesticides.active_ingredient` juga masih teks bebas. Tidak ada penanda master kanonik. |

**Bukti konsistensi saat ini:** `opt_attack_reports` id 1–2 memiliki `commodity_id=3`, `opt_target_id=8`; pivot `komoditas_opt` memang memuat pasangan tersebut. Jadi tidak ada kontradiksi data pada 2 baris ini, tetapi risiko ambiguitas tetap ada untuk data/ekspor lain.

**Rekomendasi:** tetapkan sumber kebenaran dan kebijakan arbitrase. Jangan menghapus tabel lama atau menggabungkan data sebelum migrasi disetujui.

---

## 6. Relasi vs validasi aplikasi

| Kasus | Schema/DB | Aplikasi | Penilaian |
| --- | --- | --- | --- |
| Wilayah hierarki | FK `RESTRICT` hanya menjamin induk ada, bukan levelnya | `RegionHierarchy::resolve()` memastikan kabupaten→kecamatan→desa; `ActivityDocumentationController.php:456-476` membatasi wilayah akun | Baik. Snapshot tidak punya orphan/orphan parent/duplikat kode region. |
| OPT komoditas–target | FK `RESTRICT` ke masing-masing master | `validateSelectedMasterData()` dan pivot `komoditas_opt` dipakai terpisah | Perlu sumber kebenaran tunggal. |
| Status | varchar + default; tidak ada `CHECK` | konstanta model + `Rule::in` di controller | Impor/direct write dapat keluar dari enum. |
| Nomor dokumen | unique index | generator `DocumentNumber::make()` tanpa lock | Unique aman dari duplikat, tapi konkurensi bisa gagal transaksi. |
| File | path teks, tidak ada FK | validasi mime/ukuran di controller | Orphan tidak terdeteksi otomatis. |

---

## 7. Temuan dan rekomendasi

| ID | Kelas | Lokasi | Temuan | Rekomendasi |
| --- | --- | --- | --- | --- |
| DR-01 | High | `users.nip`, `ReportVerificationController.php:53-65` | NIP tidak unik; `verified_by` nullable dan kosong pada data terverifikasi | Tentukan identitas unik & koreksi melalui audit; jangan hapus akun |
| DR-02 | High | FK `SET NULL` pada `verified_by`, `created_by`, `*_by_personnel_id` | Actor dapat hilang dari data | Evaluasi apakah actor harus dipertahankan sebagai teks/histori terpisah |
| DR-03 | High | FK `CASCADE` pada permohonan, sampel, rekaman uji, BAST; `ProfileController.php:49-58` | Penghapusan induk menghilangkan bukti turunan; hapus profil cascade ke `pesticide_requests` | Tentukan soft delete/retensi per modul dan guard hapus akun |
| DR-04 | High | 3 pasang master lama/baru | Sumber kebenaran ambigu | Tetapkan master kanonik + arbitrasi |
| DR-05 | Medium | `DocumentNumber.php:14-32`, arsip versi | Sequence tanpa lock; versi arsip tanpa unique | Strategi penomoran/versioning yang disetujui |
| DR-06 | Medium | seluruh status | Status tanpa `CHECK` | Validasi DB bila diperlukan setelah keputusan |
| DR-07 | Medium | `audit_logs.user_id`, file paths | Jejak actor dan file tidak sepenuhnya terhubung ke record | Kontrak minimum audit & file metadata |
| DR-08 | Low | 45/83 tabel kosong | Relasi belum terbukti terpakai secara operasional | Konfirmasi dengan data uji aman, bukan data produksi |
| DR-09 | Medium | `migrations/2026_11_04_000001...:28-33,54-65`; `Pesticide.php:227-238` | `commodities.code`/`opt_targets.code` nullable tanpa unique; `komoditas_opt` hanya insert sehingga bisa stale | Tentukan kunci bisnis unik dan sinkronisasi relasi dua arah |
| DR-10 | Medium | `migrations/2026_11_22_000004...:11-23` | Unique `(request, sample, parameter)` memuat `iso_sample_id` nullable | Uji duplikat pada baris tanpa sampel; tentukan partial unique/sentinel |
| DR-11 | Medium | `migrations/2026_11_13_000000...:23-24`; `migrations/2026_11_14_000000...:25-26`; `migrations/2026_11_23_000000...:18-43` | Tipe luasan beda: OPT/DPI `decimal(12,2)` + satuan default, OPT area `decimal(14,2)` + satuan wajib | Samakan tipe/kebijakan satuan; jangan konversi historis otomatis |
| DR-12 | Medium | `migrations/2026_11_14_000010...:36-50,110-126` | Migrasi ledger dapat gagal pada saldo negatif/mutasi tak terpetakan | Verifikasi data dengan cadangan sebelum menjalankan migrasi |
| DR-13 | Medium | `migrations/2026_11_04_000001...:166-174`; `PesticideRequestController.php:341-365` | Satuan/quantity permohonan bertipe string bebas/numeric tanpa batas sesuai skema | Validasi terhadap master dan `decimal(14,2)` |

---

## 8. Yang tidak disimpulkan

- Tidak menyatakan FK rusak; `foreign_key_check` bersih.
- Tidak menyatakan tabel kosong sebagai bug; itu batas bukti snapshot.
- Tidak merekomendasikan penghapusan tabel master lama dalam audit ini.
- Tidak menentukan format nomor amandemen/arsip tanpa keputusan pemilik proses.
- Tidak menjalankan `migrate:fresh`, seeder, atau perubahan DDL.

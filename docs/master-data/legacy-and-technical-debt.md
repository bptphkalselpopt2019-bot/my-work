# Legacy & Technical Debt — Master Data

Dokumen ini mendaftarkan komponen lama dan utang teknis yang **sengaja dipertahankan** atau **belum diselesaikan**. Tidak ada penghapusan kode/tabel/kolom pada Tahap 9.8E.7.

## 1. Temuan E5 dan tindak lanjutnya

| ID | Temuan | Keputusan | Status |
|---|---|---|---|
| F-1 | Pengadaan menolak master pestisida nonaktif saat validasi | Diperbaiki di `ProcurementController.php:381-384`; test ditambahkan | FIXED & VERIFIED |
| F-2 | Analis ISO lama ditolak saat edit parameter | Diperbaiki di `IsoTestParameterController.php:202-220` dengan active-or-current | FIXED & VERIFIED |
| F-3 | Wilayah/komoditas/OPT lama ditolak saat edit pendataan luas | Diperbaiki di `OptAreaRecordingController.php:587-651` | FIXED & VERIFIED |
| F-4 | Master nonaktif muncul di lookup/filter | Dipertahankan sebagai kebijakan histori | ACCEPTED POLICY |
| F-5 | Master nonaktif tetap tampil di opsi lama | Dipertahankan sebagai kebijakan histori | ACCEPTED POLICY |
| F-8 | Import OPT menolak master nonaktif | Diperbaiki di `OptAreaImporter.php:437-479` | FIXED & VERIFIED |
| F-6 | Katalog ISO (metode, reagen, personel, peralatan) di luar 9 Master Data | Tidak direfactor | DEBT |
| F-7 | Arbitrase `komoditas_opt` vs teks `commodities` masih rancangan | Tidak direfactor | DEBT |
| F-9 | Arbitrase `pestisida_opt` vs pivot lama / teks bahan aktif masih rancangan | Tidak direfactor | DEBT |
| F-10 | Tidak ada active-or-current pada edit ISO request dan dokumentasi | Tidak direfactor; warning, bukan FAIL terkonfirmasi | DEBT / WARNING |

Bukti: `CROSS_MODULE_VALIDATION_9_8_E5_REPORT.md:119-128,177-187`.

## 2. Tabel lama dan baru yang coexist

| Pasangan lama / baru | Baris | Keterangan |
|---|---:|---|
| `opt_target_pesticide` / `pestisida_opt` | 26 / 42 | `Pesticide::optTargets()` memakai pivot lama; `optRelations()` memakai tabel baru |
| `pesticide_active_ingredients` / `pestisida_bahan_aktif` | 13 / 13 | Tabel lama berisi teks `name`; tabel baru FK ke `active_ingredients` |
| `pesticides.active_ingredient` / `active_ingredients` | 9 / 13 | Kolom teks tetap NOT NULL dan masih diterima validasi |
| `opt_targets.commodities` / `komoditas_opt` | 13 / 24 | Teks legacy dan pivot baru sama-sama ada |
| `commodity_pesticide` / `pestisida_opt` | 24 / 42 | M:N lama dan relasi 3 arah baru sama-sama dipakai |
| `roles` / `users.role` | 2 / string | `roles` bukan resource Master Data; tidak ada FK dari `users` |

Tidak ada penanda `is_canonical`, trigger, atau constraint lintas tabel yang memilih pemenang. Kode saat ini masih memakai dua jalur. Ini adalah utang arsitektur yang disengaja dipertahankan sesuai batas 9.8E.7.

## 3. Dual-write satuan yang disengaja

| Komponen | Status |
|---|---|
| Kolom teks `unit` / `area_unit` pada 11 tabel | Dipertahankan sebagai bukti historis |
| Kolom `measurement_unit_id` | Additive reference, bukan pengganti |
| `SyncsMeasurementUnitLink` trait | Menyinkronkan tautan saat creating/created/updating |
| Explicit ID vs teks | Explicit ID menang; unknown text tidak membuat master |
| `brigade_asset_units.unit_code` | Serial inventaris, bukan satuan ukur; phantom master dinonaktifkan |

Keputusan: jangan hapus dual-write tanpa migrasi terpisah dan persetujuan produk.

## 4. Komponen prototype, disabled, stale, atau design-only

| Klaim lama | Kondisi aktual | Bukti |
|---|---|---|
| Gallery/Blog terintegrasi dengan dokumentasi | `gallery.index` dinonaktifkan; tanpa rute aktif | `resources/js/config/route-map.ts:105-113` |
| BrigadeServices terhubung ke DPI/Serangan OPT | UI-only prototype | `routes/web.php:62-64` |
| Modul Serangan OPT penuh | Prototype Inertia tanpa endpoint tulis | `routes/web.php:701-704` |
| Distribusi/tanda terima dokumen ISO | Tidak dimodelkan | `CROSS_MODULE_INTEGRATION_REPORT.md:34,62` |
| LHU selalu memaksa approval | `issueLhu()` dapat publish tanpa `approveLhu()` | `CROSS_MODULE_INTEGRATION_REPORT.md:35,61` |
| Registrasi Fortify sebagai jalur buat user | Fitur dinonaktifkan; test skipped | `config/fortify.php:164-171` |
| Menu Unit Kerja/Satuan Pengukuran "belum tersedia" | Stale; keduanya resource resmi. Yang benar: `work_units` 0 baris data operasional | `MasterResource.php:45-47`; E4 report `:38` |
| `work-units` sebagai FK transaksi | Tidak ada kolom `work_unit_id`; hanya props UI/dashboard | grep pada `app/Models` dan `database/migrations` |
| Module owner dapat menulis Master Data | Usulan saja; semua CRUD di bawah admin | `MASTER_DATA_ACCESS_MATRIX.md:3,24-32`; `routes/web.php:473` |

## 4a. Perbedaan jalur legacy dan API generik

Kedua jalur masih aktif dan tidak identik:

| Aspek | Jalur legacy | API generik |
|---|---|---|
| Bentuk response | Inertia redirect + flash | JSON |
| Validasi bahan aktif pestisida | Wajib baris dengan `name` bila `inventory_type = pestisida` (`PesticideController.php:344-350`) | Menerima `active_ingredient_id` **atau** `name` (`MasterResource.php:318-321`) |
| Pemeriksaan hapus | Lebih sempit (`PesticideController.php:226-247`; `OptTargetController.php:149-169`) | Blocker lengkap (`MasterResource.php:709-749`) |
| Nama aksi audit | `category.*`, `opt.*`, `inventory_item.*`, `region.*`, `user.*`, `active-ingredient.*` | `master_data.<singular>.*` |
| Opsi saat edit | Pestisida/OPT legacy mempertahankan opsi nonaktif/current (`PesticideController.php:153-190`) | Mengikuti aturan `MasterResource` + validasi konsumen E5 |
| Kode OPT saat impor | Cocokkan code/name; generate `OPT-XXX` bila kosong (`OptTargetController.php:197-275,306-319`) | Normalisasi code melalui aturan resource |

Dashboard menggabungkan kedua prefiks aksi audit (`DashboardController.php:92-101`). Perbedaan ini bukan FAIL, tetapi harus diketahui saat mengaudit riwayat atau membandingkan hasil hapus.

## 5. Utang dokumentasi dan proses

- `MASTER_DATA_CATALOG.md`, `MASTER_DATA_DATABASE_DESIGN.md`, `MASTER_DATA_RELATIONSHIP.md`, `MASTER_DATA_REQUIREMENT.md`, `MASTER_DATA_ACCESS_MATRIX.md`, dan `MASTER_DATA_IMPLEMENTATION_PLAN.md` masih berlabel rancangan/usulan. Dokumentasi final 9.8E.7 tidak mengubah status historis file-file tersebut.
- `TAHAP9.5_CLASSIFICATION_REPORT.md:3` masih DRAFT; `TAHAP9.5_FINAL_REPORT.md` menyatakan cleanup lanjutan tidak dilakukan karena `UNCERTAIN`/keputusan produk.
- `MASTER_DATA_9.8C_REPORT.md:14,17` menyatakan Unit Kerja dan Satuan Pengukuran belum tersedia; ini sudah usang setelah migrasi `2026_11_25_000000...`.
- `DEPLOYMENT_CHECKLIST.md:70,115` masih menyebut 46/46 migrasi; angka aktual 52/52.
- `ADMIN_GUIDE.md:98` dan `DEPLOYMENT_CHECKLIST.md:92` menyatakan tidak ada scheduled backup.
- Pint baseline merah tidak diperbaiki di E6/E7 dan bukan gate yang disepakati.
- Workspace bukan Git repository; provenance berbasis commit tidak tersedia.

## 6. Risiko yang tidak ditangani pada E7

| Risiko | Dampak | Rekomendasi (di luar E7) |
|---|---|---|
| Arbitrase lama/baru belum diputuskan | Dua jalur tulis bisa divergen | Putuskan canonical per pasangan, lalu migrasi bertahap dengan backup |
| `work_units` kosong | Modul yang mengira punya unit kerja hanya mendapat tautan UI | Isi dari sumber resmi yang disetujui, jangan data perkiraan |
| Denormalisasi wilayah/unit | Perubahan master tidak sinkron ke histori | Rencanakan backfill terkontrol dengan validasi producen |
| Katalog ISO di luar registry | Master laboratorium tidak konsisten dengan Master Data | Perluas registry hanya setelah persetujuan produk |
| Pint baseline merah | Gate kualitas statik tidak hijau | Perbaiki sebagai tahap terpisah |
| Restore produksi belum diuji | Prosedur backup belum terbukti di produksi | Latih restore pada salinan produksi dengan jadwal terjadwal |

## 7. Kesimpulan

Tidak ada komponen legacy yang dihapus pada 9.8E.7. Semua perbaikan yang dilakukan sebelumnya bersifat additif dan terverifikasi. Utang teknis yang tersisa tercatat sebagai **WARNING**, bukan FAIL, dan menjadi dasar rekomendasi tindak lanjut di laporan akhir.

# Database Schema — Master Data

Dokumen ini mendeskripsikan **kondisi aktual** database lokal pengembangan dan migrasi yang sudah terpasang, bukan rancangan awal. Sumber kebenaran: kode migrasi/model dan `database/database.sqlite`.

> Audit bersifat read-only. Tidak ada migrasi baru yang dijalankan pada Tahap 9.8E.7.

## 1. Ringkasan database

| Fakta | Hasil aktual |
|---|---:|
| File database | `E:\WEBApp\sim-bpt\database\database.sqlite` |
| Tabel di `sqlite_master` | 86 termasuk `migrations` (85 tabel non-migrasi) |
| Baris `migrations` | 52 |
| File migrasi | 52 |
| Migrasi pending | 0 |
| Baris migrasi tanpa file | 0 |
| `PRAGMA integrity_check` | `ok` |
| `PRAGMA foreign_key_check` | 0 pelanggaran |
| Foreign key | 197: 47 `CASCADE`, 59 `RESTRICT`, 91 `SET NULL` |
| Tabel non-migrasi kosong | 46 |
| Kolom `deleted_at` pada 9 tabel master | tidak ada |

Catatan: `DEPLOYMENT_CHECKLIST.md:70,115` masih menyebut 46/46 migrasi. Angka tersebut adalah snapshot lama; kondisi database lokal aktual adalah **52/52**. Status database produksi **belum terverifikasi** dan tidak diubah dalam audit ini.

## 2. Registry 9 Master Data

Registry berada di `app/Support\MasterData\MasterResource.php:31-62`, pemetaan model di `:70-84`.

| No | Resource key | Tabel | Baris saat audit | Model |
|---:|---|---|---:|---|
| 1 | `pesticide-categories` | `pesticide_categories` | 11 | `App\Models\PesticideCategory` |
| 2 | `active-ingredients` | `active_ingredients` | 13 | `App\Models\ActiveIngredient` |
| 3 | `regions` | `regions` | 31 | `App\Models\Region` |
| 4 | `users` | `users` | 11 | `App\Models\User` |
| 5 | `commodities` | `commodities` | 7 | `App\Models\Commodity` |
| 6 | `opt-targets` | `opt_targets` | 13 | `App\Models\OptTarget` |
| 7 | `pesticides` | `pesticides` | 9 | `App\Models\Pesticide` |
| 8 | `work-units` | `work_units` | 0 | `App\Models\WorkUnit` |
| 9 | `measurement-units` | `measurement_units` | 11 | `App\Models\MeasurementUnit` |

`work_units` sudah tersedia sebagai resource/API tetapi belum memiliki data operasional dan belum direferensikan FK transaksi.

## 3. Struktur tabel final

Semua `id` pada tabel di bawah adalah `INTEGER PRIMARY KEY AUTOINCREMENT`. `?` berarti nullable, `U` berarti unique.

### 3.1 `pesticide_categories`

- Kolom: `id`; `code` NOT NULL `U`; `name` NOT NULL; `description` TEXT?; `is_active` NOT NULL DEFAULT `1`; `created_at`?; `updated_at`?
- Unique: `pesticide_categories_code_unique (code)`
- FK masuk: `pesticides.category_id → pesticide_categories.id RESTRICT`
- Bukti: `database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:19-26,41`

### 3.2 `active_ingredients`

- Kolom: `id`; `name` NOT NULL `U`; `common_name`?; `chemical_group`?; `mechanism`?; `description` TEXT?; `is_active` NOT NULL DEFAULT `1`; timestamps
- Unique: `active_ingredients_name_unique (name)`
- Index: `active_ingredients_is_active_index`, `active_ingredients_chemical_group_index`
- FK masuk: `pestisida_bahan_aktif.active_ingredient_id RESTRICT`
- Bukti: `database/migrations/2026_11_06_000000_integrate_opt_pesticide_master_data.php:43-67`

### 3.3 `regions`

- Kolom: `id`; `parent_id`?; `level` NOT NULL; `code`? `U`; `name` NOT NULL; `is_active` DEFAULT `1`; timestamps
- Unique: `regions_code_unique (code)`, `regions_parent_id_level_name_unique (parent_id, level, name)`
- Index: `regions_level_index`, `regions_level_name_index`
- FK keluar: `parent_id → regions.id RESTRICT` (hierarki sendiri)
- FK masuk: 19 referensi, antara lain `opt_attack_reports`, `dpi_reports`, `opt_area_records`, `activity_documentations`, `brigade_assets`, `iso_samples`
- Level: lihat `app/Models/Region.php:19-39`
- Bukti: `database/migrations/2026_11_10_000000_create_regions_table.php:11-22`

### 3.4 `users`

- Kolom utama: `id`; `name`; `email` NOT NULL `U`; `password`; `role` NOT NULL DEFAULT `petugas`; `nip`?; `phone`?; `kabupaten`?; `kecamatan`?; `desa`?; `kelompok_tani`?; `is_active` DEFAULT `1`; `must_change_password` DEFAULT `0`; `access_modules` TEXT?; `can_verify_reports` DEFAULT `0`; kolom 2FA; timestamps
- Unique: hanya `users_email_unique (email)`. Tidak ada unique pada `nip`.
- Tidak ada FK DB dari `kabupaten`/`kecamatan`/`desa` ke `regions`; tidak ada CHECK DB pada `role` atau bentuk `access_modules`.
- FK masuk: 56 referensi langsung, misalnya `audit_logs.user_id SET NULL`, `pesticide_requests.user_id CASCADE`, `iso_personnel.user_id SET NULL`, `passkeys.user_id CASCADE`.
- Bukti: `database/migrations/0001_01_01_000000_create_users_table.php:14-22`; `2026_11_04_000000_add_sim_bpt_fields_to_users_table.php:11-21`; `2026_11_12_000005_add_access_modules_to_users_table.php:13-19`

### 3.5 `commodities`

- Kolom: `id`; `code`? `U`; `name` NOT NULL `U`; `scientific_name`?; `group_name`?; `sub_category`?; `population_per_ha`?; `image_path`?; `description` TEXT?; `is_active` DEFAULT `1`; timestamps
- Unique: `commodities_code_unique`, `commodities_name_unique`
- Index: `commodities_group_name_sub_category_index`, `commodities_is_active_index`, `commodities_group_name_index`
- FK masuk: 9, antara lain `komoditas_opt CASCADE`, `commodity_pesticide CASCADE`, `pestisida_opt RESTRICT`, `opt_attack_reports RESTRICT`, `dpi_reports RESTRICT`, `opt_area_records RESTRICT`, `iso_samples RESTRICT`
- Bukti: `database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:28-33`; `2026_11_06_010000_add_commodity_details.php:11-17`; `2026_11_24_000000_add_unique_indexes_to_master_codes.php:16-21`

### 3.6 `opt_targets`

- Kolom: `id`; `code`? `U`; `name` NOT NULL; `scientific_name`?; `type` NOT NULL; `commodities` TEXT?; `plant_parts` TEXT?; `description`?; `symptoms`?; `notes`?; `is_active` DEFAULT `1`; timestamps
- Unique: `opt_targets_code_unique` hanya pada `code`. **`name` tidak unique di DB**; uniqueness dipaksa oleh validasi aplikasi di `MasterResource.php:284`.
- Index: `opt_targets_is_active_index`, `opt_targets_type_index`
- FK masuk: 7, antara lain `komoditas_opt CASCADE`, `opt_target_pesticide CASCADE`, `pestisida_opt RESTRICT`, `opt_area_records RESTRICT`
- Bukti: `database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:54-65`; `2026_11_24_000000_add_unique_indexes_to_master_codes.php:24-29`

### 3.7 `pesticides`

- Kolom utama: `id`; `code` NOT NULL `U`; `trade_name` NOT NULL; `active_ingredient` NOT NULL (teks legacy); `concentration`?; `category_id` NOT NULL; `type`?; `formulation`?; `manufacturer`?; `registration_number`?; `unit` NOT NULL DEFAULT `Liter` (teks legacy); `measurement_unit_id`?; `min_stock` NOT NULL DEFAULT `0`; `inventory_type` NOT NULL DEFAULT `pestisida`; `registration_status` NOT NULL DEFAULT `belum_diverifikasi`; `registration_date`?; `registration_expiry_date`?; `is_active` DEFAULT `1`; timestamps
- Unique: `pesticides_code_unique`
- Index: `pesticides_registration_status_index`, `pesticides_registration_expiry_date_index`, `pesticides_inventory_type_index`
- FK keluar: `category_id → pesticide_categories.id RESTRICT`; `measurement_unit_id → measurement_units.id RESTRICT`
- FK masuk: 12 dari tabel relasi dan transaksi
- Bukti: `database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:35-52`; `2026_11_25_000001_canonicalize_and_link_measurement_units.php:151-164`

### 3.8 `work_units`

- Kolom: `id`; `code` NOT NULL `U`; `name` NOT NULL `U`; `short_name`?; `parent_id`?; `description` TEXT?; `is_active` DEFAULT `1`; timestamps
- Unique: `work_units_code_unique`, `work_units_name_unique`
- FK keluar: `parent_id → work_units.id RESTRICT`
- FK masuk: hanya hierarki sendiri
- Data aktual: 0 baris
- Bukti: `database/migrations/2026_11_25_000000_create_work_and_measurement_unit_masters.php:13-22`

### 3.9 `measurement_units`

- Kolom: `id`; `code` NOT NULL `U`; `name` NOT NULL `U`; `symbol`?; `dimension` NOT NULL DEFAULT `lainnya`; `description` TEXT?; `is_active` DEFAULT `1`; timestamps
- Unique: `measurement_units_code_unique`, `measurement_units_name_unique`
- FK masuk: 11 referensi `RESTRICT`
- 11 baris aktual, semuanya aktif: `L`, `KG`, `CFU_G`, `HA`, `ML`, `G`, `M`, `PCS`, `BTL`, `SAK`, `M2`
- Dimensi: lihat `app/Models/MeasurementUnit.php:15-37`; seeder kanonik: `database/seeders/MeasurementUnitSeeder.php:12-29`
- Bukti: `database/migrations/2026_11_25_000000_create_work_and_measurement_unit_masters.php:24-33`; `2026_11_25_000002_add_m2_measurement_unit.php:24-30`

## 4. Dual-write dan denormalisasi

Kolom teks lama sengaja dipertahankan. Kolom `measurement_unit_id` bersifat **additive reference**, bukan pengganti nilai historis.

| Tabel | Kolom teks lama | Kolom referensi | Baris aktual | Baris dengan teks tetapi link null |
|---|---|---|---:|---:|
| `pesticides` | `unit` | `measurement_unit_id` | 9 | 0 |
| `iso_test_parameters` | `unit` | `measurement_unit_id` | 1 | 0 |
| `opt_attack_reports` | `area_unit` | `measurement_unit_id` | 2 | 0 |
| `dpi_reports` | `area_unit` | `measurement_unit_id` | 1 | 0 |
| `iso_test_record_results` | `unit` | `measurement_unit_id` | 1 | 0 |
| `opt_area_records`, `pesticide_batches`, `procurement_details`, `stock_transaction_details`, `pesticide_request_details`, `distribution_details` | `area_unit`/`unit` | `measurement_unit_id` | 0 | n/a |

Denormalisasi lokasi pada `users.kabupaten`, `users.kecamatan`, `users.desa` tetap ada dan tidak memiliki FK ke `regions`. Itu adalah utang teknis yang terdokumentasi, bukan data yang direkonstruksi.

## 5. Tabel lama dan baru yang masih digunakan

| Pasangan | Baris lama / baru | Keterangan |
|---|---:|---|
| `opt_target_pesticide` / `pestisida_opt` | 26 / 42 | Pivot lama dipakai `Pesticide::optTargets()`; tabel baru memuat dosis, metode, verifikasi. Tidak ada penanda canonical di DB. |
| `pesticide_active_ingredients` / `pestisida_bahan_aktif` | 13 / 13 | Tabel lama menyimpan teks `name`; tabel baru FK ke `active_ingredients` dengan pasangan unik. |
| `pesticides.active_ingredient` / `active_ingredients` | 9 / 13 | Kolom teks tetap NOT NULL dan masih diterima validasi aplikasi. |
| `opt_targets.commodities` / `komoditas_opt` | 13 / 24 | Kolom teks tetap ada; pivot baru memiliki pasangan unik. |
| `commodity_pesticide` / `pestisida_opt` | 24 / 42 | M:N lama dan relasi 3 arah baru sama-sama dipakai. |
| `roles` / `users.role` | 2 / string | `roles` bukan salah satu dari 9 resource dan tidak memiliki FK dari `users`. |

## 6. Migrasi

Perbandingan nama file di `database/migrations/` dengan tabel `migrations`:

- **52 file migrasi**, **52 baris applied**, **0 pending**, **0 baris tanpa file**.
- Batch 1 sampai 31.
- Migrasi Master Data yang relevan:
  - `2026_11_24_000000_add_unique_indexes_to_master_codes.php`
  - `2026_11_25_000000_create_work_and_measurement_unit_masters.php`
  - `2026_11_25_000001_canonicalize_and_link_measurement_units.php`
  - `2026_11_25_000002_add_m2_measurement_unit.php`
  - `2026_11_25_000003_link_secondary_measurement_unit_texts.php`
  - `2026_11_25_000004_deactivate_asset_serial_measurement_units.php`
- Tidak ada migrasi baru yang dijalankan pada 9.8E.7.

## 7. Batas verifikasi

Hal berikut tidak dapat dibuktikan hanya dari skema/DB:

1. Pilihan canonical di antara pasangan tabel lama/baru yang sama-sama terisi.
2. Format kode resmi karena tidak ada CHECK constraint pada `code`.
3. Finalitas enum (`role`, `type`, `inventory_type`, `registration_status`, `level`, `dimension`) karena hanya dijaga aplikasi.
4. Kelengkapan audit trail karena tidak ada trigger DB yang mewajibkan baris `audit_logs`.
5. Adopsi operasional `work_units` (0 baris, tanpa FK transaksi).
6. Kesesuaian teks lokasi `users` dengan master `regions`.
7. Kesetaraan semantik pasangan data lama/baru; `foreign_key_check = 0` hanya membuktikan integritas referensial.

Detail relasi dan kardinalitas ada di `entity-relationship-diagram.md`.

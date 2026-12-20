# Master Data Catalog — Implementasi Aktual

Katalog ini menggantikan `MASTER_DATA_CATALOG.md` (yang masih berlabel "rancangan, bukan implementasi") sebagai daftar authoritative Master Data. Sumber: `app/Support/MasterData/MasterResource.php:31-176`, model terkait, dan `database/database.sqlite` (audit read-only).

## 1. Daftar 9 resource

| Key | Label | Tabel | Model | Baris saat audit | Collection key | Item key |
|---|---|---|---|---:|---|---|
| `pesticide-categories` | Golongan pestisida | `pesticide_categories` | `PesticideCategory` | 11 | `categories` | `category` |
| `active-ingredients` | Bahan aktif | `active_ingredients` | `ActiveIngredient` | 13 | `ingredients` | `ingredient` |
| `regions` | Wilayah | `regions` | `Region` | 31 | `regions` | `region` |
| `users` | Pengguna dan petugas | `users` | `User` | 11 | `users` | `user` |
| `commodities` | Komoditas pertanian | `commodities` | `Commodity` | 7 | `commodities` | `commodity` |
| `opt-targets` | OPT sasaran | `opt_targets` | `OptTarget` | 13 | `targets` | `target` |
| `pesticides` | Produk pestisida | `pesticides` | `Pesticide` | 9 | `pesticides` | `pesticide` |
| `work-units` | Unit kerja | `work_units` | `WorkUnit` | 0 | `workUnits` | `workUnit` |
| `measurement-units` | Satuan pengukuran | `measurement_units` | `MeasurementUnit` | 11 | `measurementUnits` | `measurementUnit` |

`work-units` sudah tersedia sebagai resource/API tetapi masih 0 baris dan belum menjadi FK transaksi; hanya muncul sebagai tautan UI/dashboard.

Semua tabel menggunakan `id` INTEGER PRIMARY KEY AUTOINCREMENT dan kolom `is_active` default `1`. Tidak ada kolom `deleted_at` pada 9 tabel master.

## 2. Field, pencarian, urutan, dan relasi count

| Resource | Field yang dikelola API | Kolom pencarian | Urutan default | Count relations |
|---|---|---|---|---|
| `pesticide-categories` | `code`, `name`, `description`, `is_active` | `code`, `name` | `code` | `pesticides` |
| `active-ingredients` | `name`, `common_name`, `chemical_group`, `mechanism`, `description`, `is_active` | `name`, `common_name`, `chemical_group`, `mechanism` | `name` | `pesticides` |
| `regions` | `code`, `name`, `level`, `parent_id`, `is_active` | `code`, `name` | `code` | `children` |
| `users` | `name`, `email`, `nip`, `phone`, `role`, `access_modules`, `can_verify_reports`, `kabupaten`, `kecamatan`, `desa`, `kelompok_tani`, `password`, `is_active` | `name`, `email`, `nip`, `kabupaten` | `name` | `pesticideRequests`, `isoPersonnel` |
| `commodities` | `code`, `name`, `scientific_name`, `group_name`, `population_per_ha`, `description`, `is_active` | `code`, `name`, `scientific_name` | `name` | `optTargets`, `pesticides` |
| `opt-targets` | `code`, `name`, `scientific_name`, `type`, `plant_parts`, `description`, `symptoms`, `notes`, `commodity_ids`, `is_active` | `code`, `name`, `scientific_name` | `name` | `pesticideRelations`, `commodityLinks` |
| `pesticides` | `code`, `trade_name`, `active_ingredient`, `concentration`, `category_id`, `inventory_type`, `type`, `formulation`, `manufacturer`, `registration_number`, `registration_status`, `unit`, `min_stock`, `description`, `is_active` | `code`, `trade_name`, `active_ingredient`, `registration_number` | `code` | `batches`, `ingredientLinks`, `optTargets`, `commodities` |
| `work-units` | `code`, `name`, `short_name`, `parent_id`, `description`, `is_active` | `code`, `name`, `short_name` | `code` | `children` |
| `measurement-units` | `code`, `name`, `symbol`, `dimension`, `description`, `is_active` | `code`, `name`, `symbol` | `code` | `[]` |

Field tambahan yang diterima validasi tetapi tidak termasuk `fields()` dasar: pada `pesticides` — `registration_holder`, `origin_country`, `registration_date`, `registration_expiry_date`, `reference_source`, `measurement_unit_id`, `active_ingredients`, `commodity_ids`, `opt_target_ids`, `opt_relations`.

## 3. Kunci unik dan validasi penting

| Resource | Unique di aplikasi | Unique di DB | Catatan |
|---|---|---|---|
| `pesticide-categories` | `code` | `pesticide_categories_code_unique` | Sesuai |
| `active-ingredients` | `name` | `active_ingredients_name_unique` | Sesuai |
| `regions` | `code` (nullable) | `regions_code_unique`, `regions_parent_id_level_name_unique` | Sesuai |
| `users` | `email` | `users_email_unique` | `nip` tidak unik |
| `commodities` | `code`, `name` | `commodities_code_unique`, `commodities_name_unique` | Sesuai; unique code ditambah migrasi `2026_11_24_000000` |
| `opt-targets` | `code`, `name` | hanya `opt_targets_code_unique` | **`name` tidak unik di DB**; uniqueness hanya di aplikasi (`MasterResource.php:284`) |
| `pesticides` | `code` | `pesticides_code_unique` | Sesuai |
| `work-units` | `code`, `name` | `work_units_code_unique`, `work_units_name_unique` | Sesuai |
| `measurement-units` | `code`, `name` | `measurement_units_code_unique`, `measurement_units_name_unique` | Sesuai |

Validasi lintas field (`afterValidate`) diterapkan untuk `regions` (hierarki level/parent), `users` (role vs `access_modules`), `pesticides` (relasi dan status verifikasi), dan `work-units` (hierarki). Enum dijaga oleh konstanta model dan `Rule::in`, bukan CHECK constraint DB.

## 4. Status aktif dan audit

- Status dikelola lewat endpoint `PATCH .../status`, bukan soft delete.
- Pengguna tidak dapat menonaktifkan akun sendiri (HTTP 409).
- Penghapusan ditolak (HTTP 409) bila `MasterResource::blockers()` menemukan dependensi; rekomendasi adalah menonaktifkan.
- Setiap create/update/status/delete menulis `audit_logs` dengan aksi `master_data.<singular>.<verb>` dan snapshot `snapshotFields()`.
- Riwayat per record dibaca dari `audit_logs` yang sudah ada sejak 9.8A; tidak ada tabel riwayat baru.

## 5. Konsumen modul

| Resource | Dipakai langsung oleh |
|---|---|
| `regions` | OPT (serangan, luas, DPI), Brigade, ISO, Dokumentasi, filter dashboard |
| `commodities` | OPT, Brigade (permohonan/pengadaan), ISO, Dokumentasi |
| `opt-targets` | OPT, Brigade permohonan, Dokumentasi, rekomendasi `pestisida_opt` |
| `pesticides` | Brigade (permohonan, pengadaan, stok, distribusi), Dokumentasi |
| `users` | Audit, permohonan, ISO personnel, 2FA/passkeys |
| `pesticide-categories`, `active-ingredients` | Produk pestisida dan relasi pivot |
| `work-units` | Hanya props UI/dashboard; belum FK transaksi |
| `measurement-units` | 11 tabel dengan `measurement_unit_id` (additif, teks lama dipertahankan) |

Detail matriks ada di `module-integration-matrix.md`.

## 6. Keterbatasan katalog

1. `MASTER_DATA_9.8C_REPORT.md:14,17` menyebut Unit Kerja dan Satuan Pengukuran belum tersedia; sudah usang setelah migrasi 2026-11-25.
2. Katalog ISO (metode, reagen, personel, peralatan) di luar 9 resource dan bukan Master Data resmi.
3. `roles` (2 baris) bukan resource Master Data; `users.role` adalah string tanpa FK ke `roles`.
4. Tidak ada penanda canonical pada pasangan tabel lama/baru yang sama-sama terisi.
5. Jumlah baris di atas adalah snapshot database lokal saat audit, bukan data produksi.

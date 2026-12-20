# Entity Relationship Diagram — Master Data

Diagram berikut dibuat dari skema dan foreign key aktual pada `database/database.sqlite`, bukan dari rancangan awal. Ini adalah ERD deskriptif berbasis teks/Mermaid agar dapat dibaca tanpa tooling khusus.

## 1. Diagram inti 9 Master Data

```mermaid
erDiagram
    PESTICIDE_CATEGORIES ||--o{ PESTICIDES : "category_id RESTRICT"
    REGIONS ||--o{ REGIONS : "parent_id RESTRICT"
    WORK_UNITS ||--o{ WORK_UNITS : "parent_id RESTRICT"
    MEASUREMENT_UNITS ||--o{ PESTICIDES : "measurement_unit_id RESTRICT"
    MEASUREMENT_UNITS ||--o{ TRANSACTION_UNIT_ROWS : "measurement_unit_id RESTRICT"

    COMMODITIES }o--o{ OPT_TARGETS : "komoditas_opt (M:N)"
    COMMODITIES }o--o{ PESTICIDES : "commodity_pesticide (M:N)"
    PESTICIDES }o--o{ OPT_TARGETS : "opt_target_pesticide (M:N legacy)"
    PESTICIDES }o--o{ ACTIVE_INGREDIENTS : "pestisida_bahan_aktif (M:N)"

    PESTICIDES ||--o{ PESTISIDA_OPT : "pesticide_id CASCADE"
    COMMODITIES ||--o{ PESTISIDA_OPT : "commodity_id RESTRICT"
    OPT_TARGETS ||--o{ PESTISIDA_OPT : "opt_target_id RESTRICT"
    USERS |o--o{ PESTISIDA_OPT : "verified_by SET NULL"

    USERS ||--o{ AUDIT_LOGS : "user_id SET NULL"
    USERS ||--o{ TRANSACTION_ROWS : "user_id (various)"
```

`TRANSACTION_UNIT_ROWS` dan `TRANSACTION_ROWS` adalah ringkasan untuk 11 dan 56 FK masuk yang tercatat di `database-schema.md`; bukan nama tabel fisik.

## 2. Kardinalitas yang terverifikasi

| Induk | Anak / relasi | Kardinalitas | Perilaku FK | Bukti |
|---|---|---|---|---|
| `regions` | `regions.parent_id` | 1 induk → 0..* anak, self hierarchy | `RESTRICT` | `2026_11_10_000000_create_regions_table.php:13` |
| `work_units` | `work_units.parent_id` | 1 induk → 0..* anak, self hierarchy | `RESTRICT` | `2026_11_25_000000_create_work_and_measurement_unit_masters.php:18` |
| `pesticide_categories` | `pesticides` | 1 → 0..* | `RESTRICT` | `2026_11_04_000001_create_sim_bpt_tables.php:41` |
| `active_ingredients` | `pestisida_bahan_aktif` → `pesticides` | M:N dengan `concentration`, `concentration_unit`; unik pasangan | ingredient `RESTRICT`, pesticide `CASCADE` | `2026_11_06_000000_integrate_opt_pesticide_master_data.php:57-67` |
| `commodities` | `komoditas_opt` → `opt_targets` | M:N dengan timestamps; unik pasangan | dua arah `CASCADE` | migration yang sama `:69-77` |
| `commodities` | `commodity_pesticide` → `pesticides` | M:N, composite PK | dua arah `CASCADE` | `2026_11_05_000000_add_active_ingredients_and_commodity_targets.php:24-29` |
| `pesticides` | `opt_target_pesticide` → `opt_targets` | M:N legacy, composite PK | dua arah `CASCADE` | `2026_11_04_000001_create_sim_bpt_tables.php:67-71` |
| `pesticides` + `commodities` + `opt_targets` | `pestisida_opt` | relasi 3 arah; unik triple; memuat dosis/metode/verifikasi | pesticide `CASCADE`, commodity & OPT `RESTRICT` | `2026_11_06_000000_integrate_opt_pesticide_master_data.php:79-98` |
| `users` | `pestisida_opt.verified_by` | 1 verifikator → 0..* rekomendasi | `SET NULL` | migration yang sama `:91` |
| `measurement_units` | kolom unit pada transaksi | 1 satuan → 0..* baris | `RESTRICT` | `2026_11_25_000001...:67-72,151-164`; `2026_11_25_000003...:20-28,56-70` |

## 3. Hubungan model yang sesuai database

| Model | Relasi | Bukti |
|---|---|---|
| `Region` | `parent()`, `children()` | `app/Models/Region.php:52-60` |
| `WorkUnit` | `parent()`, `children()` | `app/Models/WorkUnit.php:25-33` |
| `Commodity` | `pesticides()` via `commodity_pesticide`; `optTargets()` via `komoditas_opt` | `app/Models/Commodity.php:23-32` |
| `OptTarget` | `pesticides()` legacy; `commodityLinks()`; `pesticideRelations()` baru | `app/Models/OptTarget.php:23-36` |
| `Pesticide` | `category()`, `batches()`, `activeIngredients()` legacy, `ingredientLinks()` baru, `optTargets()` legacy, `commodities()`, `optRelations()` baru | `app/Models/Pesticide.php:45-84` |
| `ActiveIngredient` | `pesticides()` via `pestisida_bahan_aktif` | `app/Models/ActiveIngredient.php:21-26` |
| `User` | `pesticideRequests()`, `isoPersonnel()` | `app/Models/User.php:85-102` |

## 4. Catatan interpretasi

- Kolom teks lama (`unit`, `area_unit`, `active_ingredient`, `commodities`) tetap menjadi bukti historis. `measurement_unit_id` dan tabel pivot baru bersifat tambahan.
- Tidak ada penanda `is_canonical` di database untuk pasangan tabel lama/baru. Kode saat ini masih memakai dua jalur; ini tercatat sebagai technical debt.
- `M2` adalah master satuan resmi untuk `m²`; `HA` adalah master resmi untuk `Ha`. Keduanya berbeda dan tidak digabung.
- `brigade_asset_units.unit_code` adalah identitas inventaris, bukan satuan ukur, sehingga tidak termasuk relasi `measurement_units`.

## 5. Status

| Aspek | Status | Keterangan |
|---|---|---|
| FK aktual | 197 FK, 0 violation | `PRAGMA foreign_key_check` |
| Kardinalitas master | Terverifikasi dari DDL | Lihat tabel di atas |
| Canonical lama vs baru | Belum terverifikasi | Tidak ada penanda di DB/kode |
| Diagram visual | Tersedia dalam bentuk Mermaid | Tidak dibuat file gambar biner |

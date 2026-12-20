# Data Quality Report — Master Data

Laporan ini merangkum kondisi kualitas data Master Data berdasarkan bukti aktual Tahap 9.8E.4–E.6 dan audit read-only 9.8E.7. Ini bukan sertifikasi produksi: semua pengujian integritas dijalankan pada database lokal/snapshot atau SQLite `:memory:` dengan data sintetik.

## 1. Ringkasan eksekutif

| Dimensi | Hasil | Status | Sumber |
|---|---|---|---|
| `PRAGMA integrity_check` | `ok` | PASS | E4/E5/E6, verifikasi ulang E7 |
| `PRAGMA foreign_key_check` | 0 pelanggaran | PASS | E4/E5/E6 |
| Foreign key | 197 total: 47 `CASCADE`, 59 `RESTRICT`, 91 `SET NULL` | PASS | Audit skema aktual |
| Orphan FK | 0 | PASS | `db_integrity_e6.json` |
| Duplikat master | 0 (`master_duplicates=[]`) | PASS | E4/E5/E6 |
| 82 tabel historis | 0 mismatch | PASS | `sim_bpt_9e4_verify_final.php` |
| Tautan satuan | Semua baris dengan teks non-null memiliki link; 1 baris `unit=NULL` → N/A | PASS | `db_integrity_e6.json` |
| Dual-write | Konsisten pada harness E6, explicit ID menang | PASS | `consistency_metrics.json` |
| Soft delete | Tidak ada kolom `deleted_at` pada 9 tabel master | INFO | Audit skema |
| Audit trail | 72 baris `audit_logs`, tanpa trigger DB wajib audit | WARNING | Audit skema |
| 49 temuan DQ | Register masih berstatus "Belum ada yang diperbaiki" | WARNING | `DATA_ISSUE_REGISTER.md:4-6` |
| Restore produksi | Belum pernah diuji | NOT APPLICABLE | `DEPLOYMENT_CHECKLIST.md:119` |

## 2. Integritas referensial

Angka aktual (E6, terverifikasi ulang pada E7):

- 86 tabel termasuk `migrations` (85 tabel non-migrasi).
- 52 migrasi applied, 0 pending, 0 baris tanpa file.
- 197 FK, 0 violation, 0 orphan, 0 type mismatch.
- `PRAGMA integrity_check = ok`.
- 46 tabel non-migrasi kosong (bukan indikator kerusakan; sebagian adalah tabel modul yang belum dipakai).

Perbandingan dengan dokumen lama: `DATABASE_RELATIONSHIP_AUDIT.md:13-16` mencatat 84 tabel, 46/46 migrasi, 185 FK. Itu snapshot Tahap 9 yang sudah usang; jangan dicampur dengan angka E4/E5/E6/E7.

## 3. Duplikasi dan master kanonik

- `master_duplicates=[]` pada E4, E5, dan E6. Pemeriksaan duplikat mencakup kode unik dan pasangan relasi yang diuji.
- Tidak ada duplikat pada `measurement_units` pasca kanonicalisasi; duplikat yang ditemukan saat penambahan `M2` dinonaktifkan, bukan dihapus.
- Namun, pasangan tabel lama/baru berikut **sama-sama terisi** dan tidak memiliki penanda `is_canonical`:

| Pasangan | Baris aktual | Status |
|---|---:|---|
| `opt_target_pesticide` / `pestisida_opt` | 26 / 42 | Coexist; kode memakai dua jalur |
| `pesticide_active_ingredients` / `pestisida_bahan_aktif` | 13 / 13 | Coexist |
| `pesticides.active_ingredient` (teks) / `active_ingredients` | 9 / 13 | Coexist |
| `opt_targets.commodities` (teks) / `komoditas_opt` | 13 / 24 | Coexist |
| `commodity_pesticide` / `pestisida_opt` | 24 / 42 | Coexist |

Ini bukan duplikasi data yang rusak, melainkan utang arsitektur yang terdokumentasi. `foreign_key_check = 0` hanya membuktikan integritas referensial, bukan kesetaraan semantik pasangan lama/baru.

Keputusan yang sudah diambil dan dipertahankan:
- `pestisida_opt` adalah sumber eligibilitas kanonik; legacy-only/new-only tidak di-merge otomatis.
- `M2` kanonik untuk `m²`; `HA` dan `M2` keduanya satuan luas resmi.
- `brigade_asset_units.unit_code` adalah identitas inventaris, bukan satuan ukur.
- ID historis `B1/C4/C5/F2/G4/G5/D2` tidak direkonstruksi.

## 4. Dual-write dan konsistensi satuan

Kolom teks lama (`unit`, `area_unit`, `active_ingredient`, `commodities`) tetap menjadi bukti historis. `measurement_unit_id` bersifat additif.

Bukti runtime E6:
- `Ha → id 3`, `L → id 2`, `CFU/g → id 4`; `consistent=true`.
- Jumlah `measurement_units` sebelum/sesudah transaksi tetap 4 → 4 (tidak ada master phantom baru).
- Explicit `measurement_unit_id` menang atas teks raw.
- Nilai teks yang tidak dikenal dibiarkan dengan link `NULL`, tanpa membuat master baru.

Satu baris `iso_test_record_results` memiliki `unit = NULL` sehingga link `NULL` adalah **NOT APPLICABLE**, bukan orphan.

## 5. Denormalisasi yang tersisa

| Kolom | Kondisi | Risiko |
|---|---|---|
| `users.kabupaten/kecamatan/desa`, `pesticide_requests.kabupaten/kecamatan/desa` | Teks, tanpa FK ke `regions` | Master wilayah berganti nama tidak otomatis sinkron |
| `storage_location`, `asset_type`, `supplier` | Teks bebas | Tidak ada master resmi; nilai bisa menyimpang |
| `test_method`, `test_parameters`, `parameter_name`, `iso_test_parameters.method` | Teks | Katalog ISO di luar 9 Master Data |
| `pesticides.active_ingredient`, `opt_targets.commodities` | Teks legacy | Tetap diterima validasi form/API |

Snapshot E4 menunjukkan `unmatched=[]` untuk teks wilayah dan satuan yang terpakai, tetapi `distinct_values=0` untuk sebagian teks wilayah. Artinya snapshot lokal tidak cukup untuk membuktikan kondisi produksi. Dampak produksi dari denormalisasi ini berstatus **belum terverifikasi**.

## 6. Data historis yang dipertahankan

- `audit_logs` 72 baris; 2 log polimorfik invalid `id=109` dan `id=110` dipertahankan sebagai bukti historis.
- Master nonaktif tetap boleh muncul di lookup/filter (F-4/F-5) sesuai keputusan produk.
- Phantom master satuan dari serial aset dinonaktifkan, tidak dihapus.
- `work_units` tetap 0 baris; tidak diisi data perkiraan.
- Tidak ada penghapusan tabel/kolom, perubahan PK transaksi, atau penghapusan data historis pada E4–E7.

## 7. Batas verifikasi

Berikut tidak dapat dinyatakan PASS dari bukti yang ada:

1. Kesesuaian semantik pasangan tabel lama/baru.
2. Row-level mapping legacy → canonical dan daftar lengkap baris unmigrated.
3. Format kode resmi (tidak ada CHECK constraint pada `code`).
4. Kelengkapan audit trail (tidak ada trigger DB).
5. Finalitas enum: `role`, `type`, `inventory_type`, `registration_status`, `level`, `dimension` — dijaga aplikasi, bukan DB CHECK.
6. Adopsi operasional `work_units`.
7. Korespondensi teks lokasi `users` dengan master `regions`.
8. Dampak produksi dari denormalisasi.
9. Status produksi aktual — audit ini hanya membaca database lokal.

## 8. Kesimpulan

Kualitas data pada lingkungan yang diaudit **PASS untuk integritas referensial dan konsistensi dual-write**, dengan **WARNING** untuk duplikasi representasi lama/baru, denormalisasi, dan keterbatasan bukti historis/produksi. Tidak ditemukan FAIL kritis pada 9.8E.7. Status akhir keseluruhan tetap **COMPLETED WITH WARNINGS**, bukan COMPLETED.

# Laporan Akhir 9.8E.4 — Referential Integrity Validation

Tanggal: 2026-11-25  
Status akhir: **SELESAI** (9.8E.5 tidak dimulai)

## 1. Ringkasan eksekusi

| Item | Nilai | Status |
|---|---|---|
| Tabel database | 86 | PASS |
| Migrasi terdaftar | 52 (semua `Ran`) | PASS |
| FK diperiksa (audit awal) | 190/190 valid | PASS |
| FK diperiksa (setelah perbaikan) | 197/197 valid | PASS |
| Orphan / invalid FK / FK type mismatch | 0 | PASS |
| `PRAGMA integrity_check` | `ok` | PASS |
| `PRAGMA foreign_key_check` | 0 baris | PASS |
| Referensi teks mentah belum terpetakan | 0 (satuan & wilayah) | PASS |
| Perbandingan data historis | 82 tabel, 0 mismatch | PASS |
| Master duplikat | 0 | PASS |
| Log polimorfik invalid lama | 2 baris (`id=109`, `110`) sengaja dipertahankan | WARNING (diterima) |
| Gate PHP | 272 test, 270 lolos, 2 skipped, 2870 assertion | PASS |
| Gate JS | 44/44 test | PASS |
| TypeScript | `tsc --noEmit` lolos | PASS |
| Pint | baseline merah tidak berubah | WARNING (pre-existing) |

## 2. Bukti database

- Skrip verifikasi: `C:\Users\bptph_3f2bly8\AppData\Local\Temp\opencode\sim_bpt_9e4_verify_final.php`.
- Backup pra-perbaikan: `C:\Users\bptph_3f2bly8\AppData\Local\Temp\opencode\sim_bpt_9e4_pre_fix_backup.sqlite`.
  - Ukuran 1.163.264 byte, SHA-256 `e1852cc869f2174e763999aeb60460207d6f7a8f3ab7cfe79d9b0b6050246f96`.
  - `integrity=ok`, 0 FK violation, 86 tabel, 49 migrasi.
- Rollback utama: restore backup terverifikasi. `down()` migrasi bersifat additif dan tidak menghapus master/data historis.
- 11 tabel memiliki tautan `measurement_unit_id`: 4 dari 9.8E.3 + 7 dari 9.8E.4
  (`pesticide_batches`, `procurement_details`, `stock_transaction_details`, `pesticide_request_details`,
  `distribution_details`, `opt_area_records`, `iso_test_record_results`).
- `iso_test_record_results` memiliki 1 baris dengan `unit = NULL`, sehingga `measurement_unit_id = NULL`
  adalah kondisi **NOT APPLICABLE**, bukan orphan.
- `work_units` tetap 0 baris dan non-operasional; tidak diisi dengan data perkiraan.
- `brigade_asset_units.unit_code` adalah serial inventaris, bukan satuan ukur; source list migration
  diperbaiki dan master phantom yang tidak direferensikan dinonaktifkan, tidak dihapus.

## 3. Status temuan

| Temuan / klaster | Lokasi terdampak | Keputusan & perbaikan | Bukti | Status |
|---|---|---|---|---|
| D3 — master aktif/nonaktif pada pilihan transaksi | `PesticideRequestController`, `PesticideCategory`, `PesticideController`, form master | New write hanya master aktif; historical edit memakai `active-or-current`; daftar admin tetap menampilkan nonaktif | `MasterDataActiveReferenceTest` 5/5; regression 32/32 | PASS |
| D4 — deaktivasi/reaktivasi menimbulkan duplikat | `MasterData/ApiController` | Toggle status hanya mengubah `is_active`, tidak membuat baris baru | `MasterDataActiveReferenceTest`, `MasterDataParityTest` | PASS |
| D5 — self-deactivate / self-delete | `MasterData/ApiController`, `UserController`, `ProfileController` | Diblokir; delete log memakai `model_type=null`, `model_id=null` | `ReferentialIntegrityValidationTest`, `ProfileUpdateTest` | PASS |
| E2 — resolver satuan tidak konsisten | `MeasurementUnit::resolve()`, `SyncsMeasurementUnitLink` | Alias `Liter/L/Kg/m²/m2/m^2/Meter persegi`Resolved ke master kanonik; explicit ID menang; raw teks tidak ditulis ulang | `ReferentialIntegrityValidationTest` | PASS |
| E3 — jalur tulis satuan belum tersinkron | 11 model + `PesticideController` + `PesticideRequestController` | Trait event model menyinkronkan tautan; controller menulis kode kanonik; unit item permohonan divalidasi terhadap pestisida | `ReferentialIntegrityValidationTest`, `BrigadeAssistanceWorkflowTest` | PASS |
| E4 — `Ha` dan `m²` bukan master kanonik ganda | `MeasurementUnitSeeder`, migrasi `000002` | Master `M2` (`Meter persegi`, `m²`, dimensi luas) ditambahkan secara idempoten; baris lama dikonversi in-place bila bertabrakan | `MeasurementUnitSeeder`, `ReferentialIntegrityValidationTest` | PASS |
| E5 — FK satuan historis belum lengkap | migrasi `000001`, `000003` | 7 kolom `measurement_unit_id` additif + backfill hanya untuk nilai yang dikenal; unknown tetap NULL | verifikasi: 0 mismatch, 0 invalid link | PASS |
| E6 — phantom master dari serial aset | migrasi `000000`, `000004` | Source list dibetulkan; master phantom unreferenced dinonaktifkan, bukan dihapus | verifikasi: `master_duplicates=[]` | PASS |
| G3 — referensi wilayah teks mentah | `RegionHierarchy::normalizeNames()`, `UserController`, `ProfileController`, `PesticideRequestController` | Input baru divalidasi/canonicalize terhadap master aktif; historis tidak diubah | `ReferentialIntegrityValidationTest` | PASS |
| Audit target polimorfik invalid | `AuditLog`, `AuditLogger`, `AuditController`, UI audit, `IsoInternalAuditController` | Guard FQCN; model terhapus tidak dipakai sebagai target; target checklist memakai induk audit; fallback UI; 2 log lama `109/110` tidak diubah | `ReferentialIntegrityValidationTest` | WARNING (historical, diterima) |
| Eligibilitas pestisida OPT | `Pesticide::optRelations()`, `PesticideRequestController`, form Brigade | `pestisida_opt` menjadi sumber kanonik; 4 legacy-only + 5 new-only tidak di-merge otomatis; picker frontend memakai relasi kanonik | `BrigadeAssistanceWorkflowTest` | PASS |
| Import OPT area membuat master tanpa kode unik | `OptAreaImporter` | Komoditas/OPT baru memakai `group_name`/`type` kanonik, `is_active=true`, kode unik deterministik; legacy tidak di-merge | `OptAreaRecordingTest` | PASS |
| FK child pestisida & blocker hapus master | `MasterResource::blockers()`, `MasterData/ApiController` | Semua FK transaksi ke pestisida bertipe `RESTRICT`; CASCADE hanya pivot/turunan yang sudah diblokir di aplikasi | `ReferentialIntegrityValidationTest` | PASS |
| B4 (ID lama TAHAP9) | `CsvExport::sanitizeCell()` | Tidak ada artifact 9.8E.4 dengan ID B4; rujukan tersedia adalah bug CSV injection TAHAP9 yang sudah tertutup | `TAHAP9_FINAL_REPORT.md:55`, `CsvExportTest` | PASS (di luar scope 9.8E.4) |
| Pint | seluruh workspace | Utang formatting lama tetap merah; gate tidak dijadikan syarat 9.8.4 dan tidak diperparah | `vendor/bin/pint --test` | WARNING (baseline) |
| 9.8E.5 | — | Belum dimulai sesuai instruksi; scope tidak diarang-angkap | — | NOT APPLICABLE |

## 4. Dual-write & kompatibilitas

- Dual-write sengaja dipertahankan. Yang diperbaiki adalah **konsistensi jalur tulis**, bukan penghapusan
  kolom teks lama atau tabel lama.
- `Ha` dan `m²` keduanya satuan luas resmi (`MASTER_DATA_REQUIREMENT.md:86`, `DATA_VALIDATION_MATRIX.md:41`),
  sehingga `M2` bukan data perkiraan.
- Halaman legacy `/pestisida`, `/golongan`, `/komoditas`, `/opt-sasaran`, `/bahan-aktif`,
  `/wilayah`, `/pengguna` tetap kompatibel.
- Tidak ada PK transaksi yang diubah, tidak ada penghapusan massal, tidak ada pengisian referensi
  hilang dengan data perkiraan.

## 5. Validasi per modul

| Modul | Bukti |
|---|---|
| Master data & satuan | `MasterDataUnitMastersTest`, `MasterDataApiTest`, `MasterDataActiveReferenceTest`, `MasterDataDashboardTest`, `MasterDataParityTest` |
| Brigade / permohonan | `BrigadeAssistanceWorkflowTest`, `BrigadeOperationalAlertsTest`, `ReferentialIntegrityValidationTest` |
| OPT/DPI & import luas | `OptAttackReportTest`, `OptReportFormTest`, `OptAreaRecordingTest` |
| ISO 17025 | `IsoInternalAuditTest`, `IsoQualityControlTest`, `IsoTestRequestWorkflowTest` |
| Pengguna & profil | `RoleBoundaryTest`, `UserModuleAccessTest`, `Settings/ProfileUpdateTest`, `ReferentialIntegrityValidationTest` |
| Audit & histori | `MasterDataHistoryTest`, `ReferentialIntegrityValidationTest` |
| Frontend | `npm test` 44/44, `npm run types:check` lolos |

## 6. Definisi selesai 9.8

- Keputusan pemilik proses: user menyetujui `ya laksanakan sesuai rekomendasi, hingga selesai`.
- Keputusan teknis terdokumentasi: dual-write dipertahankan; `M2` kanonik; legacy-only tidak di-merge;
  blocker hapus master diperketat; rollback = restore backup terverifikasi.
- Perbaikan memiliki test pendukung dan regression gate tidak menurun (272/270/2 skipped; JS 44/44; types lolos).
- Tidak ada temuan Critical/High terbuka pada 9.8E.4. Dua log polimorfik invalid lama bersifat historical,
  sudah memiliki fallback aman, dan sengaja tidak dimodifikasi.

## 7. Catatan workspace

- Workspace bukan Git repository; seluruh perubahan masih uncommitted (tanpa commit/push/PR).
- 9.8E.5 belum dikerjakan menunggu pernyataan selesai 9.8E.4 ini.

# FASE 10.3 — Database Integrity & UAT Closure Report

**Tanggal:** 2026-11-26  
**Workspace:** `E:\WEBApp\sim-bpt`  
**Database:** `database/database.sqlite`  
**Metode:** PDO SQLite mode `ro` (`sqlite:file:...?mode=ro`), read-only report review  
**Perubahan data:** TIDAK ADA. Tidak ada migrasi, DML, cleanup UAT, atau perubahan akun/role.

---

## 1. Executive Summary

- Integritas database lokal **bersih**: `PRAGMA integrity_check = ok`, `PRAGMA foreign_key_check = 0 violation`.
- Migrasi lokal **sinkron**: 52 file migrasi = 52 baris tabel `migrations`, pending 0.
- 86 tabel non-`sqlite_%`; 45 di antaranya kosong (DI‑10). Inventaris ini terbukti, tetapi keputusan pengisian data master sah masih merupakan keputusan operasional/bisnis.
- Data UAT 9.13A masih persisten dan tidak diubah: komoditas `UAT913A-C1`, OPT `UAT913A-O1/O2`, bahan aktif `UAT-TEST-9.13A-Bahan-Aktif-A1`, golongan `UAT913A-G1`, pivot `komoditas_opt` 37–38, audit 152–158.
- Hash file DB berubah dibanding ORA dan FASE 10.1A karena tabel volatil `sessions`/`cache` (29/20 baris), bukan karena perubahan data bisnis.
- UAT 9.13: 45 case → 42 PASS, 2 PASS WITH OBSERVATION, 1 BLOCKED, 0 FAIL.
- UAT 9.13A: 15 case → 12 PASS, 2 BLOCKED, 1 NOT TESTED, 0 FAIL.
- Yang dapat ditutup pada fase ini: integritas teknis lokal, paritas migrasi, CREATE+validasi+persistensi 4 master data, role ISO terverifikasi, dan 68 route admin.
- Yang tetap BLOCKED/OPEN: UAT Brigade/Reporting (tidak ada akun terverifikasi), environment target, cleanup UAT/artefak `151`, pengisian 45 tabel kosong, atribusi drift audit, backup/restore produksi, dan 10 keputusan Tahap 9.12.

**Verdict FASE 10.3:** `DATABASE INTEGRITY VERIFIED — UAT PARTIALLY CLOSED — TARGET-DEPENDENT ITEMS BLOCKED`.

---

## 2. Metode dan Batasan

- Koneksi: `new PDO('sqlite:file:E:/WEBApp/sim-bpt/database/database.sqlite?mode=ro', ...)`.
- Diperiksa: `PRAGMA integrity_check`, `PRAGMA foreign_key_check`, jumlah tabel, jumlah file migrasi vs baris `migrations`, dan count tabel kunci.
- **`php artisan migrate:status` sengaja tidak dijalankan** karena bootstrap Laravel berpotensi menulis cache/log/session. Paritas migrasi dibuktikan dengan perbandingan read-only nama file vs baris tabel.
- Tidak ada perintah `VACUUM`, `REINDEX`, `UPDATE`, `DELETE`, `INSERT`, atau `ALTER` yang dijalankan.
- Satu artefak sementara `fetchColumn()` yang terbentuk akibat probe PHP yang salah parse pada audit awal sudah dihapus; bukan file project dan tidak mengandung data UAT.

---

## 3. Hasil Pemeriksaan Database

| Pemeriksaan | Hasil |
|---|---|
| SHA-256 `database/database.sqlite` | `CBB5685955EC0C535315FF20936C45F6DFFB3349E8FA3F6C1166A6BBC0795305` |
| Ukuran | 15.183.872 byte |
| `PRAGMA integrity_check` | `ok` |
| `PRAGMA foreign_key_check` | 0 violation |
| Jumlah tabel non-`sqlite_%` | 86 |
| File migrasi | 52 |
| Baris `migrations` | 52 |
| Pending migration | 0 |
| DB-only migration | 0 |

Catatan: `PRAGMA foreign_keys` pada koneksi pembacaan bernilai 0 karena bersifat per-connection; ini tidak menunjukkan absennya FK. ORA mencatat 69 tabel dengan definisi FK, 197 constraint, dan 0 orphan di `OPERATIONAL_READINESS_ASSESSMENT_REPORT.md:163`. `foreign_key_check` saat ini tetap 0.

### Hash drift

| Sumber | SHA-256 |
|---|---|
| ORA final | `C22A09A6BC7453A9371C70974AE3430357245959CCDE1552277B68544A8455E1` |
| FASE 10.1A | `875ECC061473DF11E18BB690E216AD30F272634526B89A5CC679CC65408B220E` |
| Saat ini | `CBB5685955EC0C535315FF20936C45F6DFFB3349E8FA3F6C1166A6BBC0795305` |

Perubahan hash konsisten dengan churn session: ORA mencatat `sessions=26`, audit ini `sessions=29`; `cache=20` stabil. Tabel bisnis tidak berubah.

---

## 4. Count Tabel Kunci

| Tabel | Saat ini | ORA | Penilaian |
|---|---:|---:|---|
| `users` | 11 | 11 | SAME |
| `commodities` | 14 | 14 | SAME (termasuk UAT + drift konkuren) |
| `active_ingredients` | 14 | 14 | SAME |
| `pesticide_categories` | 12 | 12 | SAME |
| `opt_targets` | 15 | 15 | SAME |
| `komoditas_opt` | 26 | 26 | SAME |
| `audit_logs` | 120 | 120 | SAME |
| `migrations` | 52 | 52 | SAME |
| `sessions` | 29 | 26 | Volatil |
| `cache` | 20 | 20 | Volatil |
| `work_units` | 2 | 0 | Kontradiksi lama; kondisi saat ini adalah 2 aktif |
| `passkeys` | 0 | kosong | SAME |

`work_units` berisi:
- ID 1 `BPTPH KALSEL` (created 2026‑11‑25 15:01:43)
- ID 2 `DPKP KALSEL` (created 2026‑11‑25 15:02:36)

Klaim `work_units=0` di ORA `:310` dan `E01_LANDING_PAGE_REMEDIATION_REPORT.md:71` adalah stale/berbeda cakupan. FASE 10.3 memakai data aktual: **2 unit kerja aktif**.

---

## 5. Data UAT yang Masih Persisten

| Entitas | Bukti |
|---|---|
| Komoditas UAT | ID 12 `UAT913A-C1` / `UAT-TEST-9.13A-Komoditas-C1` |
| OPT UAT | ID 15 `UAT913A-O1`, ID 16 `UAT913A-O2` |
| Bahan aktif UAT | ID 14 `UAT-TEST-9.13A-Bahan-Aktif-A1` |
| Golongan UAT | ID 12 `UAT913A-G1` |
| Pivot UAT | `komoditas_opt` ID 37 → komoditas 5, ID 38 → komoditas 12 |
| Audit UAT | 152–156 = create; 157 `Durian`, 158 `Sawi`; tidak ada audit > 158 |
| Drift audit | 150–151 `old_values` identik dengan `new_values`, actor unresolved |

Sesuai batasan yang masih berlaku, **data UAT tidak dibersihkan**. Artefak `151` juga dipertahankan.

---

## 6. DI‑10 — Tabel Kosong

Ditemukan tepat **45/86 tabel kosong**:

<details>
<summary>Daftar 45 tabel kosong</summary>

`activity_documentations`, `activity_monitorings`, `bast_documents`, `bast_histories`, `bast_uploads`, `brigade_asset_events`, `brigade_asset_loans`, `brigade_asset_units`, `brigade_assets`, `cache_locks`, `distribution_details`, `distributions`, `failed_jobs`, `iso_audit_assignment_letter_items`, `iso_audit_assignment_letters`, `iso_audit_plan_items`, `iso_documents`, `iso_equipment_assessments`, `iso_equipment_histories`, `iso_internal_audit_findings`, `iso_lhu_amendments`, `iso_nonconformities`, `iso_nonconformity_events`, `iso_personnel_trainings`, `iso_quality_control_events`, `iso_quality_control_plans`, `iso_quality_control_records`, `iso_reagents`, `iso_record_archives`, `iso_test_record_reagents`, `job_batches`, `jobs`, `opt_area_records`, `passkeys`, `password_reset_tokens`, `pesticide_batches`, `pesticide_request_details`, `pesticide_requests`, `procurement_details`, `procurement_receipt_details`, `procurement_receipts`, `procurements`, `stock_requests`, `stock_transaction_details`, `stock_transactions`

</details>

Catatan nama: DI‑10 di ORA adalah “data pendukung kosong”. DI‑10 di `DATA_INTEGRITY_REPORT.md:203` dan `DATA_VALIDATION_MATRIX.md:102` adalah temuan berbeda (`z_score`/QC), bukan register ini.

Keputusan pengisian data master sah belum diberikan; FASE 10.3 hanya menginventarisasi, tidak mengisi.

---

## 7. Status UAT

### UAT 9.13 — `TAHAP_9_13_USER_ACCEPTANCE_TEST_REPORT.md`

| Metrik | Hasil |
|---|---:|
| Total case | 45 |
| PASS | 42 |
| PASS WITH OBSERVATION | 2 |
| BLOCKED | 1 (`UAT-31` Brigade/Reporting) |
| FAIL | 0 |

Open: F‑01 required native, F‑03 role, F‑04 drift audit, F‑05 `APP_URL` http vs https, F‑06 `/laporan/ekspor` 404.

### UAT 9.13A — `TAHAP_9_13A_UAT_GAP_CLOSURE_REPORT.md`

| Metrik | Hasil |
|---|---:|
| Total case | 15 |
| PASS | 12 |
| BLOCKED | 2 (`9.13A-01` Brigade, `9.13A-02` Reporting) |
| NOT TESTED | 1 (`9.13A-15` referensi invalid) |
| FAIL | 0 |

F01–F07 tetap OPEN.

### Akun pendukung

- ID 5 `demobrigade@admin.com`, modules `["brigade"]`, `email_verified_at = null`.
- ID 6 `demopetugas@admin.com`, modules `["reporting"]`, `email_verified_at = null`.
- Terverifikasi: admin ID 1 dan ISO ID 10–14.
- Tidak ada akun Brigade/Reporting terverifikasi → UAT tersebut tidak dapat ditutup tanpa keputusan/perubahan akun yang belum diberikan.

---

## 8. Yang Dapat Ditutup vs Blocked

### Dapat ditutup dengan bukti lokal

| Item | Dasar |
|---|---|
| Integritas & FK lokal | Query saat ini `ok` / 0; `TAHAP_9_13A...:204-205`; ORA `:164-165,186` |
| Paritas migrasi 52/52 | Query saat ini; ORA `:162`; dokumen lama `46/46` perlu koreksi (dilaksanakan di 10.5) |
| CREATE + validasi + persistensi 4 master data | `TAHAP_9_13A...:149-159,181-188` |
| Role ISO terverifikasi & 403 lintas modul | `TAHAP_9_13...:171`; ORA `:253` |
| Workflow E2E mode baca / admin 68 route | `TAHAP_9_13...:165,173,230,268`; ORA `:267-269` |
| Inventaris 45 tabel kosong | Query saat ini; ORA `:310` |

### Tetap BLOCKED/OPEN

| Item | Alasan |
|---|---|
| UAT Brigade/Reporting | Tidak ada akun terverifikasi; constraint belum diubah |
| Environment target & 10 keputusan 9.12 | Belum tersedia (dikonfirmasi user) |
| Versi/artefak rilis | Workspace bukan Git repository |
| Backup pra-deploy + restore drill produksi | Target/jadwal/RPO/RTO belum diputuskan |
| Atribusi drift audit 150–151, 157–158, hash DB | Butuh owner/audit trail |
| Cleanup UAT, pivot 37, artefak 151 | Butuh persetujuan owner; tidak dilakukan |
| Pengisian tabel kosong | Keputusan operasional/bisnis |
| `required` native, `/laporan/ekspor` | Alias route dikerjakan di 10.4; native `required` masih open |
| E‑01 | Fixed di kode/test; refresh status dilakukan di 10.7 |
| Residual security & gate lanjutan | D5‑01/D4‑02 dikerjakan; target headers/pentest tetap open |
| Konfigurasi produksi | `.env` lokal masih `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://sim-bpt.test` |

---

## 9. Dampak Perubahan FASE 10.2–10.7 terhadap DB

- Tidak ada migrasi baru.
- Tidak ada perubahan skema.
- Tidak ada perubahan data bisnis/UAT.
- Tidak ada perubahan akun/role selain kebijakan `master_data` yang disetujui di FASE 10.4 (kode/validasi/UI, bukan data existing).
- Hash DB dapat terus berubah karena `sessions`/`cache`; integritas logis tetap diverifikasi dengan count tabel bisnis di atas.

---

## 10. Kesimpulan

Database lokal SIM‑BPT **valid dan konsisten secara struktural**. Migrasi sinkron 52/52 dan tidak ada FK violation. UAT teknis lokal sebagian besar PASS, tetapi penutupan penuh tidak mungkin tanpa environment target, akun Brigade/Reporting terverifikasi, dan keputusan owner atas cleanup/pengisian data.

**Verdict:** `DATABASE INTEGRITY VERIFIED — UAT PARTIALLY CLOSED — TARGET-DEPENDENT ITEMS BLOCKED`.

**Handoff:** FASE 10.4 dapat melanjutkan stabilisasi modul/workflow; FASE 10.5 dapat memverifikasi backup tooling; FASE 10.6 akan menjalankan regression penuh dengan storage terisolasi; FASE 10.7 merefleksikan status akhir tanpa mengklaim produksi siap.

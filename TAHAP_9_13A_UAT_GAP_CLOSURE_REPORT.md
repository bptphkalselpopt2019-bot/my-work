# TAHAP 9.13A — UAT GAP CLOSURE & TARGETED WORKFLOW VALIDATION REPORT

## 1. Executive Summary

TAHAP 9.13A dilaksanakan sebagai **targeted functional UAT** untuk menutup gap yang masih terbuka setelah TAHAP 9.13 (`ACCEPTED WITH CONDITIONS`). Fokus tahap ini adalah validasi CREATE yang sebelumnya hanya diinspeksi, pembuktian validasi input dan persistensi, revalidasi test case yang BLOCKED, serta investigasi read-only terhadap drift audit `commodity.updated`.

- Total test case: **15**
- PASS: **12**
- BLOCKED: **2**
- NOT TESTED: **1**
- FAIL: **0**
- P0/P1 baru: **0**
- Akun baru / perubahan verifikasi, role, password: **0**
- Perubahan source, config, `.env`, dependency, migration, workflow: **0**
- Deployment / cleanup / remediasi: **0**
- Artifact workspace baru di luar source/config: **1 file generated** (`151`, 80 byte, keluaran parse error dari probe PHP yang gagal); dipertahankan, tidak dihapus
- Data UAT baru dengan prefix `UAT-TEST-9.13A`: **5 record** (1 komoditas, 2 OPT, 1 bahan aktif, 1 golongan) + 1 baris relasi untuk OPT O1 dan 1 baris relasi untuk OPT O2. Seluruhnya dipertahankan, tidak dihapus.
- Verdict akhir: **ACCEPTED WITH CONDITIONS**

Dua test case role Brigade/Reporting tetap BLOCKED karena tidak ada akun existing yang terverifikasi dengan `access_modules` yang sesuai; constraint melarang verifikasi akun atau pembuatan akun baru. Seluruh workflow CREATE prioritas berhasil disubmit melalui UI, validasi server terbukti menolak input kosong dan input melebihi batas, persistensi terbukti lewat halaman list/detail/refresh dan query database pada copy read-only, serta audit trail tampil di `/log-aktivitas`.

Drift audit `commodity.updated` dapat dijelaskan secara mekanis oleh pemanggilan `AuditLogger::log()` yang tanpa syarat setelah `update()`, sehingga request update dengan nilai identik tetap menghasilkan audit. Atribusi actor lokal untuk dua entri tersebut tetap **UNRESOLVED**. Selama jendela 9.13A juga muncul aktivitas konkuren baru (komoditas `Durian` ID 13 / audit ID 157 dan `Sawi` ID 14 / audit ID 158) yang bukan berasal dari script UAT; tidak direvert atau dibersihkan.

## 2. Scope

Cakupan yang dijalankan:

- Revalidasi test case `UAT-31` dari laporan 9.13 untuk role Brigade dan Reporting.
- Submit CREATE nyata untuk empat master data prioritas: komoditas, OPT sasaran, bahan aktif, golongan pestisida.
- Uji validasi input: wajib kosong dan panjang melebihi batas.
- Verifikasi persistensi: notifikasi, list, detail, refresh, relasi, timestamp, audit trail.
- Investigasi read-only audit `commodity.updated` ID 150–151.
- Quality gate read-only setelah eksekusi.

Cakupan yang **tidak** dijalankan:

- Perubahan source code, config, `.env`, dependency, migration, role, permission, status verifikasi, password, atau workflow bisnis.
- Deployment, perubahan production, cleanup, delete, update record existing, bulk write, destructive operation.
- Email/notifikasi eksternal, approval resmi, penerbitan dokumen resmi, pembayaran, upload file, tanda tangan digital, passkey.
- Pengujian langsung terhadap database production.
- Reproduksi eksperimen update untuk menguji hipotesis drift.

Tahap ini adalah pengujian terbatas, bukan remediasi, bukan security clearance, dan bukan kelanjutan ke 9.14.

## 3. Baseline

Referensi yang dibaca dan dipakai:

| Dokumen | SHA-256 | Peran |
|---|---|---|
| `TAHAP_9_13_USER_ACCEPTANCE_TEST_REPORT.md` | `5EECD8E4A38A48A40FD807CC7DD8C2012D5E34C9AC2897548657215CC7F89464` | Baseline gap, 45 case, verdict `ACCEPTED WITH CONDITIONS` |
| `TAHAP_9_12_DEPLOYMENT_READINESS_ASSESSMENT_REPORT.md` | `840D38E91834C74DF44BA0619F3DBF8F7494E2B0198B5FD3E2B2AE4175E61031` | Verdict `CONDITIONAL` dipertahankan |
| `TAHAP_9_11D_5_FINAL_SECURITY_REVERIFICATION_REPORT.md` | `7D2912D2F4C86DFAAC2B295BB47741E366A65ED3FF0C64D141FB6BE551A5B200` | Residual `D5-01` dan baseline keamanan |

Gap yang diidentifikasi dari 9.13:

- `UAT-31`: role Brigade (`demobrigade@admin.com`) dan Reporting (`demopetugas@admin.com`) BLOCKED karena `email_verified_at=null`.
- Delapan form create hanya diinspeksi; tidak ada submit, sehingga validasi server dan persistensi belum dibuktikan.
- F-01: enam form create tanpa atribut `required` native, belum diverifikasi lewat submit.
- F-04: audit `commodity.updated` ID 150–151 tanpa net field change; sumber belum teratribusi.
- F-05: `APP_URL=http://sim-bpt.test` vs UAT `https://sim-bpt.test`.
- F-06: `/laporan/ekspor` 404.
- F-03: matriks role Brigade/Reporting belum lengkap.

## 4. Safety Verification

| Pemeriksaan | Hasil |
|---|---|
| Database yang dipakai | `database/database.sqlite`, `DB_CONNECTION=sqlite`, `APP_ENV=local` — development/testing lokal, bukan production |
| Akses production | Tidak ada koneksi, host, atau kredensial production yang dipakai |
| SHA-256 DB sebelum uji | `1E1ECFAA0699A43E7F328DAAADBAE0FB46E8ECE40010DF1DBD6AD0193EB35314` |
| Recovery point | `%TEMP%\simbpt-913a-db-recovery.sqlite`, SHA-256 identik dengan DB baseline, ukuran 15.183.872 byte |
| Manifest sebelum uji | `%TEMP%\simbpt-913a-manifest-before.txt`, 1.066 entri, `DELTA=0` terhadap kondisi awal 9.13A |
| SHA-256 manifest baseline | `156EB793E983309BD2E33185DACEA81CA460DA349F29E8A6DC58CDD396CCDE50` |
| Console browser sebelum uji | 0 error, 0 `Runtime.exceptionThrown` pada sesi CDP 9223 |
| Log aplikasi sebelum uji | `laravel.log` dan `browser.log` di-hash sebelum eksekusi |
| Keputusan safety | **Lanjut** — environment dapat dipastikan non-production dan recovery point tersedia |

Recovery point dibuat dengan menyalin file database sebelum controlled write. Tidak ada restore yang dilakukan karena tidak diperlukan.

## 5. Environment Verification

| Item | Nilai |
|---|---|
| URL UAT | `https://sim-bpt.test` |
| Browser | Chrome `157.0.8103.81`, headless, CDP `127.0.0.1:9223` |
| User agent | `Mozilla/5.0 ... HeadlessChrome/157.0.0.0 Safari/537.36` |
| OS | Windows 10 Pro `10.0.19045`, platform `Win32` |
| Viewport aktual 9.13A | `764 × 485` (default headless CDP), DPR 1 |
| PHP | `8.4.27` CLI |
| Laravel | `13.44.1` |
| Composer | `2.11.1` |
| `APP_ENV` / `APP_DEBUG` | `local` / `true` |
| `APP_URL` | `http://sim-bpt.test` (UAT memakai `https://sim-bpt.test`) |
| `DB_CONNECTION` / `SESSION_DRIVER` | `sqlite` / `database` |
| Akun UAT | `admin@admin.com`, role `admin`, Super Admin, `modules=["iso","brigade","reporting","master_data"]` |
| Akun role tersedia | Akun ISO demo terverifikasi (`iso-*@admin.com`), `access_modules=["iso"]` |
| Viewport 9.13 | `1366 × 768`, `768 × 1024`, `390 × 844` — bukti lama tetap berlaku; 9.13A tidak mengklaim matriks responsivitas baru |

## 6. UAT Gap Inventory

| Gap | Sumber | Status awal | Tindakan 9.13A |
|---|---|---|---|
| Role Brigade tidak terverifikasi | UAT-31 / F-03 | BLOCKED | Revalidasi akun existing — tetap BLOCKED |
| Role Reporting tidak terverifikasi | UAT-31 / F-03 | BLOCKED | Revalidasi akun existing — tetap BLOCKED |
| CREATE komoditas tidak disubmit | UAT-10 / F-01 | INSPECTED ONLY | Submit valid + dua submit invalid |
| CREATE OPT tidak disubmit | UAT-10 / F-01 | INSPECTED ONLY | Submit valid dua skenario relasi |
| CREATE bahan aktif tidak disubmit | UAT-10 | INSPECTED ONLY | Submit valid |
| CREATE golongan tidak disubmit | UAT-10 | INSPECTED ONLY | Submit valid |
| Validasi server belum dibuktikan | F-01 | OPEN | Dibuktikan untuk komoditas |
| Persistensi belum dibuktikan | 9.13 §28 | OPEN | Dibuktikan untuk komoditas/OPT/bahan aktif/golongan |
| Audit `commodity.updated` tanpa perubahan field | F-04 | OPEN | Investigasi read-only selesai; actor UNRESOLVED |
| `APP_URL` scheme mismatch | F-05 | OPEN | Tidak diubah (di luar scope) |
| `/laporan/ekspor` 404 | F-06 | OPEN | Tidak diuji ulang (di luar gap prioritas) |

## 7. Blocked Test Revalidation

Query read-only pada copy database menunjukkan:

- `demobrigade@admin.com` (ID 5, `role=petugas`, `access_modules=["brigade"]`): `email_verified_at=null`.
- `demopetugas@admin.com` (ID 6, `role=petugas`, `access_modules=["reporting"]`): `email_verified_at=null`.
- Akun terverifikasi yang tersedia: `admin@admin.com` (role `admin`) dan lima akun ISO demo (ID 10–14, `role=petugas`, `access_modules=["iso"]`).
- Tidak ada akun existing terverifikasi dengan `access_modules` `brigade` atau `reporting`.

Karena constraint melarang verifikasi akun, perubahan role, perubahan password, dan pembuatan akun baru, kedua test case **tetap BLOCKED**. Admin memiliki akses ke modul tersebut tetapi tidak dapat dipakai sebagai bukti authorization role Brigade/Reporting. Bukti: `%TEMP%\simbpt-913a-db-query.txt`, `%TEMP%\simbpt-913-roles.json`, `%TEMP%\simbpt-913-userroles.txt`.

## 8. CREATE Workflow Inventory

Prioritas ditentukan berdasarkan dependency dan risiko operasional:

| Prioritas | Modul | Route create | Route store | Controller | Validation | Model | Dipilih | Alasan |
|---|---|---|---|---|---|---|---|---|
| 1 | Komoditas | `GET /komoditas/tambah` | `POST /komoditas` | `CommodityController@store` | `code` required/unique/max20, `name` required/unique/max150, `group_name` in GROUPS | `Commodity` | Ya | Master data yang direferensi OPT, pestisida, permohonan |
| 2 | OPT sasaran | `GET /opt-sasaran/tambah` | `POST /opt-sasaran` | `OptTargetController@store` | `name` required/unique/max150, `type` in TYPES, `commodity_ids.*` exists | `OptTarget` | Ya | Relasi many-to-many ke komoditas dan produk |
| 3 | Bahan aktif | `GET /bahan-aktif` (form inline) | `POST /bahan-aktif` | `ActiveIngredientController@store` | `name` required/unique/max150 | `ActiveIngredient` | Ya | Dependency master pestisida |
| 4 | Golongan pestisida | `GET /golongan` (form inline) | `POST /golongan` | `PesticideCategoryController@store` | `code` required/unique/max20, `name` required/max100 | `PesticideCategory` | Ya | Klasifikasi produk pestisida |
| 5 | Pengguna | `GET /pengguna/tambah` | `POST /pengguna` | `UserController@store` | — | `User` | Tidak | Berpotensi membuat akun/role baru — dilarang |
| 6 | Permohonan Brigade | `GET /permohonan/buat` | `POST /permohonan` | `PesticideRequestController@store` | — | `PesticideRequest` | Tidak | Workflow operasional/approval — risiko efek samping tidak terkendali |
| 7 | Pendataan OPT / pengadaan / dokumentasi | various | various | various | — | various | Tidak | Berpotensi memengaruhi dokumen/transaksi dan data operasional |

Bukti inventory route: `%TEMP%\simbpt-913a-routes.json` (307 route).

## 9. Test Execution Summary

| Test ID | Original UAT ID | Module | Workflow | Role | Preconditions | Test steps | Expected result | Actual result | Evidence | Status | Data created | Notes |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 9.13A-01 | UAT-31 | Authorization | Role Brigade | `admin` dipakai untuk probe; target role `brigade` | Akun demo Brigade ada, belum verifikasi | Query user/access_modules; coba akun demo; cek akses modul | Dapat menguji role Brigade dengan akun terverifikasi | `demobrigade@admin.com` unverified; tidak ada akun brigade terverifikasi lain; akun tidak diubah | `simbpt-913a-db-query.txt`, `simbpt-913-roles.json` | BLOCKED | N/A | Constraint melarang verifikasi/pembuatan akun |
| 9.13A-02 | UAT-31 | Authorization | Role Reporting | `admin` dipakai untuk probe; target role `reporting` | Akun demo Reporting ada, belum verifikasi | Query user/access_modules; coba akun demo; cek akses modul | Dapat menguji role Reporting dengan akun terverifikasi | `demopetugas@admin.com` unverified; tidak ada akun reporting terverifikasi lain; akun tidak diubah | `simbpt-913a-db-query.txt`, `simbpt-913-userroles.txt` | BLOCKED | N/A | Constraint melarang verifikasi/pembuatan akun |
| 9.13A-03 | UAT-10 | Master Data | CREATE komoditas valid | `admin` | DB lokal; recovery point ada; form create terbuka | Isi kode, nama, nama latin, kategori, populasi, deskripsi; submit | Toast sukses, redirect ke list, record tersimpan | Toast `Data komoditas berhasil ditambahkan`; redirect `/komoditas`; record ID 12 tampil di list | `simbpt-913a-c1-valid.json`, `simbpt-913a-c1-valid-after.png`, `simbpt-913a-db-after-c1.txt` | PASS | Commodity ID 12 | Audit ID 152 `commodity.created` |
| 9.13A-04 | UAT-10 | Master Data | CREATE komoditas invalid kosong | `admin` | Form create terbuka | Kosongkan kode dan nama; submit | Error validasi per field; tidak ada record | `The code field is required.`, `The name field is required.`; tetap di form; count komoditas tidak bertambah | `simbpt-913a-c1-invalid.json`, `simbpt-913a-c1-invalid-after.png`, `simbpt-913a-db-after-c1-invalid.txt` | PASS | N/A | Tidak ada record parsial/audit baru |
| 9.13A-05 | UAT-10 | Master Data | CREATE komoditas invalid panjang | `admin` | Form create terbuka | Isi kode 30 char dan nama 180 char; submit | Error max panjang per field; tidak ada record | `code must not be greater than 20 characters`, `name must not be greater than 150 characters`; tetap di form | `simbpt-913a-c1-invalid-long.json`, `simbpt-913a-c1-invalid-long-after.png` | PASS | N/A | Count komoditas tidak bertambah |
| 9.13A-06 | UAT-10 | Master Data | CREATE OPT dengan relasi existing | `admin` | Komoditas existing tersedia | Isi kode/jenis/nama/ilmiah; pilih komoditas pertama; submit | Toast sukses, record dan relasi tersimpan | Toast sukses; OPT ID 15; relasi pivot ID 37 ke komoditas ID 5 (Bawang Merah) | `simbpt-913a-c2-valid.json`, `simbpt-913a-c2-valid-after.png`, `simbpt-913a-db-after-writes.txt` | PASS | OptTarget ID 15; pivot ID 37 | Lihat 9.13A-F01 — pemilihan komoditas meleset ke entri pertama |
| 9.13A-07 | UAT-10 | Master Data | CREATE OPT dengan relasi UAT | `admin` | Komoditas UAT ID 12 tersedia | Isi form; pilih `UAT-TEST-9.13A-Komoditas-C1`; submit | Relasi ke komoditas UAT tersimpan | Toast sukses; OPT ID 16; pivot ID 38 `commodity_id=12`, `opt_target_id=16` | `simbpt-913a-c2b-valid.json`, `simbpt-913a-c2b-valid-after.png`, `simbpt-913a-db-final2.txt` | PASS | OptTarget ID 16; pivot ID 38 | Audit ID 154 |
| 9.13A-08 | UAT-10 | Master Data | CREATE bahan aktif valid | `admin` | Form inline tersedia | Isi nama berprefix; submit | Toast sukses, record muncul di list | Toast `Data bahan aktif berhasil ditambahkan`; ID 14 muncul di list | `simbpt-913a-c3-valid.json`, `simbpt-913a-c3-valid-after.png`, `simbpt-913a-db-after-writes.txt` | PASS | ActiveIngredient ID 14 | Audit ID 155 |
| 9.13A-09 | UAT-10 | Master Data | CREATE golongan valid | `admin` | Form inline tersedia | Isi kode, nama, keterangan; submit | Toast sukses, record muncul di list | Toast `Golongan pestisida berhasil ditambahkan`; ID 12 muncul di list | `simbpt-913a-c4-valid.json`, `simbpt-913a-c4-valid-after.png`, `simbpt-913a-db-after-writes.txt` | PASS | PesticideCategory ID 12 | Audit ID 156 |
| 9.13A-10 | 9.13 §11 | Master Data | Persistensi komoditas | `admin` | Record ID 12 ada | Buka list, detail, refresh detail | Data tampil konsisten setelah refresh | List dan detail `/komoditas/12` menampilkan kode, nama, kategori, populasi; refresh identik | `simbpt-913a-verify.json`, `simbpt-913a-verify-2-_komoditas_12.png` | PASS | N/A | OPT count berubah menjadi 1 karena relasi 9.13A-07 |
| 9.13A-11 | 9.13 §11 | Master Data | Persistensi OPT dan relasi | `admin` | Record ID 16 ada | Buka detail, refresh, cek komoditas terkait | Detail konsisten; relasi tampil | `/opt-sasaran/16` menampilkan `KOMODITAS 1`, nama UAT, jenis Penyakit; refresh identik | `simbpt-913a-verify.json`, `simbpt-913a-verify-4-_opt_sasaran_16.png` | PASS | N/A | Pivot ID 38 dikonfirmasi |
| 9.13A-12 | 9.13 §11 | Master Data | Persistensi bahan aktif dan golongan | `admin` | Record ID 14/12 ada | Refresh list masing-masing | Record tetap tampil | `/bahan-aktif` dan `/golongan` menampilkan record UAT setelah refresh | `simbpt-913a-verify.json` | PASS | N/A | Tidak ada halaman detail khusus untuk dua modul ini |
| 9.13A-13 | 9.13 §11 | Analytics | Audit trail UI | `admin` | Audit IDs 152–156 ada | Buka `/log-aktivitas` | Entri create tampil dengan actor, aksi, objek, IP | 5 entri create tampil: `Super Admin`, IP `127.0.0.1`, objek dengan ID 12/15/16/14/12 | `simbpt-913a-verify.json`, `simbpt-913a-db-final2.txt` | PASS | N/A | Audit tidak dapat diubah melalui UI |
| 9.13A-14 | F-04 | Analytics | Investigasi drift read-only | `admin` | Audit IDs 150–151 ada | Query audit, baca controller/audit logger, cari observer/scheduler | Kesimpulan berbasis evidence | Mekanisme audit tanpa net change dikonfirmasi; actor UNRESOLVED; tidak ada observer/scheduler yang memicu update | `simbpt-913a-db-query.txt`, `CommodityController.php:136–156`, `AuditLogger.php:12–40` | PASS | N/A | Tidak ada update data untuk menguji hipotesis |
| 9.13A-15 | C2 | Master Data | Invalid referensi master | `admin` | Form OPT menyediakan pilihan valid saja | Evaluasi kemungkinan submit `commodity_ids` tidak valid lewat UI | Error exists tampil jika diuji aman | Tidak dijalankan: UI hanya menawarkan opsi valid; memaksa nilai referensi di luar UI berada di luar cakupan controlled UI test | `simbpt-913a-cdp.mjs`, `OptTargets/Form.tsx:178–223` | NOT TESTED | N/A | Risiko manipulasi state React/request langsung; tidak ada efek samping dijamin |

Catatan status: `PASS` = ekspektasi terpenuhi; `BLOCKED` = constraint mencegah eksekusi; `NOT TESTED` = sengaja tidak diuji karena keterbatasan aman. Tidak ada `FAIL`.

## 10. Validation Testing

| Uji | Input | Hasil | Bukti |
|---|---|---|---|
| Valid, semua wajib terisi | `UAT913A-C1`, `UAT-TEST-9.13A-Komoditas-C1`, kategori `Hortikultura`, populasi `1234` | Submit diterima; toast sukses; redirect ke list | `simbpt-913a-c1-valid.json` |
| Valid, relasi master | OPT memilih komoditas UAT ID 12 | Submit diterima; pivot `komoditas_opt` ID 38 dibuat | `simbpt-913a-c2b-valid.json`, `simbpt-913a-db-final2.txt` |
| Wajib kosong | `code=""`, `name=""` | `The code field is required.`, `The name field is required.`; tetap di form | `simbpt-913a-c1-invalid.json` |
| Panjang melebihi batas | `code` 30 karakter, `name` 180 karakter | Error max 20 dan max 150 tampil berdampingan dengan field terkait | `simbpt-913a-c1-invalid-long.json` |
| Referensi master tidak valid | Tidak diuji | NOT TESTED, alasan di 9.13A-15 | — |

Tidak ada exception, stack trace sensitif, atau error console pada kelima submit valid maupun tiga submit invalid. Validasi ditampilkan dekat field terkait dan data invalid tidak tersimpan (count komoditas tetap 12 setelah dua submit invalid).

Temuan lanjutan dari F-01: atribut `required` native memang tidak ada pada form komoditas/OPT (`required=false` di snapshot), tetapi validasi server dapat menangani input kosong dengan benar. Status F-01 tetap OPEN sebagai observasi UX, bukan kegagalan fungsional.

## 11. Persistence Verification

| Record | Setelah submit | List | Detail | Refresh | DB |
|---|---|---|---|---|---|
| Komoditas ID 12 | Toast `Data komoditas berhasil ditambahkan`, redirect `/komoditas` | Tampil dengan kode `UAT913A-C1`, populasi `1.234` | `/komoditas/12` H1 sesuai nama UAT | Identik | Baris lengkap dengan `created_at`/`updated_at` `2026-11-26 06:41:55` |
| OPT ID 16 | Toast `Data OPT sasaran berhasil ditambahkan`, redirect `/opt-sasaran` | Tampil dengan komoditas UAT | `/opt-sasaran/16` `KOMODITAS 1` | Identik | Baris + pivot ID 38, timestamp `06:44:19` |
| Bahan aktif ID 14 | Toast `Data bahan aktif berhasil ditambahkan` | Tampil, `0 produk`, Aktif | Tidak ada halaman detail khusus | Identik | `created_at`/`updated_at` `06:44:35` |
| Golongan ID 12 | Toast `Golongan pestisida berhasil ditambahkan` | Tampil dengan kode dan keterangan | Tidak ada halaman detail khusus | Identik | `created_at`/`updated_at` `06:44:46` |

Toast sukses tidak dijadikan satu-satunya bukti: setiap record diverifikasi ulang pada halaman list/detail setelah refresh dan pada database copy read-only.

## 12. Database Evidence

| Objek | Sebelum 9.13A | Sesuai verifikasi akhir | Keterangan |
|---|---:|---:|---|
| Hash DB | `1E1ECFAA…35314` | `4A82EE7D…9A75` | Berubah akibat write UAT + aktivitas konkuren, tidak direvert |
| `users` | 11 | 11 | Tidak ada akun baru/perubahan verifikasi |
| `commodities` | 11 | 14 | +1 UAT (ID 12), +2 konkuren (`Durian` ID 13, `Sawi` ID 14) |
| `active_ingredients` | 13 | 14 | +1 UAT (ID 14) |
| `pesticide_categories` | 11 | 12 | +1 UAT (ID 12) |
| `opt_targets` | 13 | 15 | +2 UAT (ID 15, 16) |
| `komoditas_opt` | 24 | 26 | +2 pivot dari UAT (ID 37, 38) |
| `audit_logs` | 113 | 120 | +5 create UAT (152–156), +2 konkuren (157–158) |
| `sessions` | 27 | 25 | Fluktuasi normal login/CDP |
| `cache` | 20 | 20 | Stabil |
| `integrity_check` | ok | ok | Bersih |
| FK violations | 0 | 0 | Bersih |

Semua query database dilakukan pada salinan ke `%TEMP%\simbpt-913a-db-*.sqlite` dengan mode `SQLITE3_OPEN_READONLY`; tidak ada koneksi write langsung dari script ke database aktif.

## 13. Relationship Validation

| Relasi | Bukti UI | Bukti DB | Status |
|---|---|---|---|
| OPT ID 16 → Komoditas ID 12 | `/opt-sasaran/16` menunjukkan `KOMODITAS 1` dan nama `UAT-TEST-9.13A-Komoditas-C1` | `komoditas_opt` ID 38: `commodity_id=12`, `opt_target_id=16`, `created_at=2026-11-26 06:44:19` | PASS |
| OPT ID 15 → Komoditas ID 5 | `/opt-sasaran` list menunjukkan `Bawang Merah` untuk OPT O1 | `komoditas_opt` ID 37: `commodity_id=5`, `opt_target_id=15`, `created_at=2026-11-26 06:42:53` | PASS dengan observasi 9.13A-F01 |
| Komoditas ID 12 → OPT | `/komoditas/12` menunjukkan `OPT 1` | Pivot ID 38 | PASS |

Relasi dibuat hanya melalui pilihan yang tersedia di UI. Tidak ada update/delete pivot existing.

## 14. Audit Trail Verification

| Audit ID | Aksi | Model | Record | Actor | IP | Waktu (UTC) |
|---|---|---|---|---|---|---|
| 152 | `commodity.created` | `Commodity` | 12 | `user_id=1` Super Admin | `127.0.0.1` | 06:41:55 |
| 153 | `opt.created` | `OptTarget` | 15 | `user_id=1` | `127.0.0.1` | 06:42:53 |
| 154 | `opt.created` | `OptTarget` | 16 | `user_id=1` | `127.0.0.1` | 06:44:19 |
| 155 | `active-ingredient.created` | `ActiveIngredient` | 14 | `user_id=1` | `127.0.0.1` | 06:44:35 |
| 156 | `category.created` | `PesticideCategory` | 12 | `user_id=1` | `127.0.0.1` | 06:44:46 |
| 157 | `commodity.created` | `Commodity` | 13 (`Durian`) | `user_id=1` | `127.0.0.1` | 06:48:52 |
| 158 | `commodity.created` | `Commodity` | 14 (`Sawi`) | `user_id=1` | `127.0.0.1` | 06:55:38 |

Lima entri pertama sesuai dengan submit UAT 9.13A dan tampil di `/log-aktivitas`. Entri 157–158 bukan berasal dari script UAT 9.13A (tidak ada navigasi/create `Durian` atau `Sawi` dalam evidence CDP) dan dicatat sebagai aktivitas lokal konkuren. Tidak ada audit yang diubah atau dihapus.

## 15. Database Drift Investigation

Temuan dari laporan 9.13:

| ID | Aksi | Model/ID | old_values | new_values | Waktu | Actor |
|---|---|---|---|---|---|---|
| 150 | `commodity.updated` | `Commodity` 10 (Timun) | identik | identik | 06:20:11 | `user_id=1`, `127.0.0.1` |
| 151 | `commodity.updated` | `Commodity` 8 (Terong) | identik | identik | 06:20:52 | `user_id=1`, `127.0.0.1` |

Investigasi read-only:

1. `CommodityController::update()` (baris 136–156) memanggil `$commodity->update($data)` lalu `AuditLogger::log('commodity.updated', …)` **tanpa** memeriksa apakah nilai berubah.
2. `old_values` diambil sebelum update dan `new_values` setelah update dari field yang sama (`code`, `name`, `group_name`, `is_active`), sehingga request dengan nilai identik menghasilkan pasangan JSON yang sama.
3. Pencarian seluruh `app/` menemukan **`commodity.updated` hanya di satu lokasi** tersebut. Tidak ada Observer pada model `Commodity`; yang ada hanya concern `SyncsMeasurementUnitLink` (event `created` pada model lain) dan `AuditLog::saving` untuk redaction.
4. `app/Console` hanya berisi command backup/notifikasi/verify; tidak ada scheduler yang memanggil update komoditas.
5. Tidak ada job yang memodifikasi `Commodity`; tabel `jobs`/`failed_jobs` kosong.
6. Audit ID 150–151 berada dalam jendela UAT 9.13, dari `user_id=1` dan IP loopback, tetapi tidak ada script UAT 9.13 yang melakukan submit update komoditas.

Klasifikasi:

- **Mekanisme**: *Possible application behavior* — terbukti dari kode bahwa update tanpa perubahan nilai tetap mencatat audit.
- **Atribusi sumber**: **UNRESOLVED** — tidak dapat dibuktikan proses mana yang mengirim dua request update tersebut; tidak ada eksperimen update yang dijalankan untuk menguji hipotesis.
- **Dampak data**: tidak ada field komoditas yang berubah; integritas dan FK bersih.
- **Tindakan**: tidak ada revert/cleanup sesuai constraint.

Selama 9.13A muncul pula drift baru audit ID 157 / komoditas ID 13 (`Durian`, 06:48:52) dan audit ID 158 / komoditas ID 14 (`Sawi`, 06:55:38) dengan karakteristik sama (actor `user_id=1`, IP loopback, di luar script UAT). Keduanya dicatat sebagai aktivitas konkuren, **UNRESOLVED**, tidak diremediasi.

## 16. Regression Testing

| Gate | Hasil | Bukti |
|---|---|---|
| `php -l` pada 314 file PHP | 0 failure | `simbpt-913a-lint.txt` |
| `composer validate --no-check-publish --no-interaction` | `./composer.json is valid` | `simbpt-913a-composer.txt` |
| `php artisan route:list --except-vendor --json` | 307 route | `simbpt-913a-routes-final.txt/json` |
| `php artisan about --only=environment --json` | Laravel `13.44.1`, PHP `8.4.27`, environment `local`, debug `true`, maintenance `false` | `simbpt-913a-about.txt` |
| `npm run types:check` (`tsc --noEmit`) | exit code 0 | `simbpt-913a-tsc.txt` |
| SQLite copy `PRAGMA integrity_check` | `ok` | `simbpt-913a-db-final2.txt` |
| SQLite copy `pragma_foreign_key_check` | 0 violation | `simbpt-913a-db-final2.txt` |
| Test suite: `tests/Unit` + `CommodityDetailTest` + `ReferentialIntegrityValidationTest` + `MasterDataResourcePageTest` | 16 tests, 122 assertions, passed | `simbpt-913a-tests.txt` |
| Feature suite penuh | NOT TESTED | `tests/Feature/SecurityRemediation911DTest.php` menulis file ke storage lokal; berpotensi generated-file drift |
| Perubahan source/config akibat gate | 0 | Manifest final |

`phpunit.xml` menggunakan `APP_ENV=testing`, `DB_DATABASE=:memory:`, `CACHE_STORE=array`, `SESSION_DRIVER=array`, sehingga suite yang dijalankan tidak menulis database workspace. `SQLiteBackupTest` membuat file hanya di `sys_get_temp_dir()` dan membersihkannya sendiri.

## 17. Browser Testing

- Seluruh interaksi menggunakan Chrome `157.0.8103.81` melalui CDP port 9223 pada tab yang sama, sehingga session admin terjaga antar-scenario.
- Submit dilakukan dengan klik tombol submit nyata pada form; bukan request API buatan.
- Screenshot dihasilkan untuk setiap scenario: `simbpt-913a-c1-valid-after.png`, `c1-invalid-after.png`, `c1-invalid-long-after.png`, `c2-valid-after.png`, `c2b-valid-after.png`, `c3-valid-after.png`, `c4-valid-after.png`, `inspect-*.png`, `verify-*.png`.
- DOM/JSON snapshot lengkap di `simbpt-913a-<scenario>.json` berisi URL, H1, teks halaman, field, tombol, error, dan link.
- Tidak ada cross-browser testing; tidak ada klaim kompatibilitas Firefox/Safari.

## 18. Console and Logs

| Sumber | Hasil |
|---|---|
| `Runtime.consoleAPICalled` type `error` | 0 pada seluruh scenario 9.13A |
| `Runtime.exceptionThrown` | 0 |
| `Network.loadingFailed` | 0 pada scenario submit; hanya `200` untuk POST XHR Inertia ke route terkait |
| POST response | `200 https://sim-bpt.test/komoditas`, `/opt-sasaran`, `/bahan-aktif`, `/golongan` (Inertia XHR) |
| `laravel.log` | SHA-256 tidak berubah dari baseline `F3116ABF…D83AB`; entri `local.ERROR` historis tidak bertambah |
| `browser.log` | SHA-256 berubah menjadi nilai final karena Herd Studio logger mencatat DEBUG URL; 22 baris pada jendela 06:40–06:59 UTC, 0 entri `local.ERROR` pada jendela tersebut |
| Stack trace di tail `laravel.log` | Berasal dari entri lama (hash unchanged), bukan dari 9.13A |

Histori `local.ERROR` lama (110 di `laravel.log`, 251 di `browser.log`) tidak termasuk jendela UAT dan tidak dijadikan temuan baru.

## 19. Findings

| ID | Severity | Finding | Dampak | Status |
|---|---|---|---|---|
| 9.13A-F01 | OBSERVATION (Low) | Submit OPT pertama memilih komoditas existing ID 5 (Bawang Merah) karena pemilihan checkbox mengambil entri pertama, bukan komoditas UAT; pivot ID 37 dibuat | Derived count OPT pada Bawang Merah bertambah 1; field record existing tidak diubah | OPEN, dipertahankan, tidak dihapus |
| 9.13A-F02 | Medium | Aktivitas database konkuren: audit ID 157–158 / komoditas ID 13 `Durian` dan ID 14 `Sawi` muncul saat 9.13A, bukan dari script UAT | Drift database tambahan; integritas/FK tetap bersih | OPEN, UNRESOLVED, tidak direvert |
| 9.13A-F03 | Medium | Audit `commodity.updated` ID 150–151 tanpa net field change mekanismenya terklarifikasi, tetapi actor tetap UNRESOLVED | Sinyal audit noise; bukan perubahan data | OPEN |
| 9.13A-F04 | Medium | UAT-31 Brigade/Reporting tetap BLOCKED | Matriks authorization dua modul belum lengkap | OPEN |
| 9.13A-F05 | OBSERVATION (Low) | Field opsional bahan aktif tidak terisi karena placeholder tidak cocok; record dibuat hanya dengan `name` | Tidak ada kegagalan fungsi; data UAT tetap valid untuk uji validasi required | OPEN |
| 9.13A-F06 | OBSERVATION (Low) | Form create tidak memiliki atribut `required` native (F-01 9.13), tetapi validasi server bekerja | UX penanda field belum ada | OPEN (carried forward) |
| 9.13A-F07 | OBSERVATION (Low) | File `151` (80 byte) terbentuk di root workspace dari parse error probe PHP read-only pada 06:42:04 UTC; bukan source/config dan bukan data UAT | Generated-file drift; tidak ada perubahan kode/config | OPEN, dipertahankan, tidak dihapus |

Tidak ada P0 atau P1 baru. Tidak ada FAIL, stack trace baru, 500 error, atau data parsial.

## 20. Severity Classification

| Klasifikasi | Jumlah | Keterangan |
|---|---:|---|
| P0 Critical | 0 | Tidak ada security breach, data loss, atau aplikasi tidak dapat dipakai |
| P1 High | 0 | Tidak ada workflow utama gagal, akses tidak sah, atau integritas terganggu |
| P2 Medium | 3 | 9.13A-F02, F03, F04 — drift/atribusi dan cakupan role |
| P3 Low | 0 | Tidak ada temuan rendah yang terklasifikasi sebagai defect |
| OBSERVATION | 4 | 9.13A-F01, F05, F06, F07 — belum terbukti sebagai defect |
| BLOCKED | 2 | 9.13A-01 dan 9.13A-02 |
| NOT TESTED | 1 | 9.13A-15 |

Skala mengikuti definisi tahap 9.13A bagian 12. Status `PASS WITH OBSERVATION` tidak dipakai agar sesuai daftar status bagian 11; observasi dicatat di kolom Notes/Findings.

## 21. UAT Data Created

| Test ID | Modul | Data dibuat | Record ID | Status |
|---|---|---|---|---|
| 9.13A-03 | Master Data — Komoditas | `UAT-TEST-9.13A-Komoditas-C1` (`UAT913A-C1`) | 12 | Dipertahankan |
| 9.13A-06 | Master Data — OPT Sasaran | `UAT-TEST-9.13A-OPT-Sasaran-O1` (`UAT913A-O1`) | 15 | Dipertahankan |
| 9.13A-07 | Master Data — OPT Sasaran | `UAT-TEST-9.13A-OPT-Sasaran-O2` (`UAT913A-O2`) | 16 | Dipertahankan |
| 9.13A-08 | Master Data — Bahan Aktif | `UAT-TEST-9.13A-Bahan-Aktif-A1` | 14 | Dipertahankan |
| 9.13A-09 | Master Data — Golongan | `UAT-TEST-9.13A-Golongan-G1` (`UAT913A-G1`) | 12 | Dipertahankan |
| 9.13A-06 | Master Data — Relasi | pivot `komoditas_opt` ID 37 (OPT 15 → komoditas 5) | 37 | Dipertahankan |
| 9.13A-07 | Master Data — Relasi | pivot `komoditas_opt` ID 38 (OPT 16 → komoditas 12) | 38 | Dipertahankan |

Prefix yang dipakai: `UAT-TEST-9.13A`. Tidak ada data pribadi, pelanggan asli, atau data operasional sensitif yang dipakai sebagai input. Tidak ada record test yang dihapus atau diubah setelah dibuat. Cleanup terpisah tidak dilakukan pada tahap ini.

## 22. Data Integrity

| Pemeriksaan | Hasil |
|---|---|
| Field record existing yang diubah oleh UAT | 0 (hanya penambahan relasi baru dari OPT UAT ke komoditas existing ID 5 — lihat F01) |
| Data test dengan prefix | 5 record + 2 pivot, seluruhnya teridentifikasi |
| Delete/cleanup | 0 |
| Bulk write | 0 |
| Update existing record | 0 |
| `integrity_check` | `ok` |
| FK violations | 0 |
| Audit create UAT | 5 entri (152–156), cocok dengan 5 record |
| Drift konkuren | 2 entri (157–158) + 2 komoditas (13–14), tidak direvert |

## 23. Source Integrity

| Pemeriksaan | Hasil |
|---|---|
| File source yang diubah | 0 |
| File `app/`, `routes/`, `config/`, `resources/`, `tests/`, `database/` (selain DB) | Tidak berubah sesuai manifest |
| Perubahan dependency / `composer.json` / lock | 0 |
| Migration baru | 0 |
| Workflow bisnis / controller / model | Tidak diubah |
| PHP lint | 314 file, 0 failure |

Script CDP dan helper query berada di `%TEMP%`, bukan di workspace. Dua file workspace baru tercatat pada manifest: laporan ini dan artifact generated `151` (lihat 9.13A-F07). Tidak ada file source/config yang berubah.

## 24. Configuration Integrity

| Item | Hash/status | Keterangan |
|---|---|---|
| `.env` | `FE58C1649B441B78D5B4DB7A16571E0F92CD680989A21B50AD4FA3E026F3C7B6` | Tidak berubah dari baseline 9.13 |
| `APP_ENV` | `local` | Tidak diubah |
| `APP_DEBUG` | `true` | Tidak diubah |
| `APP_URL` | `http://sim-bpt.test` | Tidak diubah; mismatch skema tetap OPEN (F-05 9.13) |
| `SESSION_DRIVER` | `database` | Tidak diubah |
| Role/permission | Tidak ada perubahan | Akun demo tetap belum terverifikasi |
| Konfigurasi production | Tidak disentuh | Tidak ada deployment |

## 25. Manifest Diff

Workspace bukan Git repository; manifest SHA-256 adalah authority diff.

| Item | Nilai |
|---|---|
| Manifest baseline | `%TEMP%\simbpt-913a-manifest-before.txt`, 1.066 entri |
| Manifest final | `%TEMP%\simbpt-913a-manifest-final.txt` |
| Hasil final | `MANIFEST_BEFORE=1066 MANIFEST_TARGET=1068 DELTA=4` (PREV/NEW database, laporan baru, artifact `151`) |
| `database/database.sqlite` | PREV hash baseline → NEW hash final |
| `TAHAP_9_13A_UAT_GAP_CLOSURE_REPORT.md` | NEW |
| `151` | NEW — artifact generated 80 byte (lihat 9.13A-F07), SHA-256 `CD6BA45FFBBE5CBDB441897824B401449C6EDC4F6CBC8D8FBB02A6C983CE47ED` |
| File source/config berubah di luar scope | 0 |

Nilai final manifest, delta, dan SHA-256 manifest/laporan/DB dicatat pada `%TEMP%\simbpt-913a-final-verification.txt` setelah laporan ditulis, untuk menghindari self-reference hash laporan di dalam laporan itu sendiri.

## 26. SHA-256 Verification

| Objek | SHA-256 |
|---|---|
| Manifest baseline | `156EB793E983309BD2E33185DACEA81CA460DA349F29E8A6DC58CDD396CCDE50` |
| Database baseline | `1E1ECFAA0699A43E7F328DAAADBAE0FB46E8ECE40010DF1DBD6AD0193EB35314` |
| Recovery snapshot | `1E1ECFAA0699A43E7F328DAAADBAE0FB46E8ECE40010DF1DBD6AD0193EB35314` |
| Database pada verifikasi akhir | `4A82EE7D63DE0AA0712195F00AFF64F672F9CDFB8B6FB8BF1EEE499DA36F9A75` |
| `.env` | `FE58C1649B441B78D5B4DB7A16571E0F92CD680989A21B50AD4FA3E026F3C7B6` |
| `storage/logs/laravel.log` | `F3116ABF3467CA8A1FB07F89F7BA47D05CAA547716FA819DE2DE3141551D83AB` |
| `storage/logs/browser.log` | `1AACA5EB258E609F8B6F770C6C9E55F4DE01EB83089F4326792BB746B843173A` |
| Laporan 9.13 (referensi) | `5EECD8E4A38A48A40FD807CC7DD8C2012D5E34C9AC2897548657215CC7F89464` |
| Manifest final dan SHA-256 laporan | Dicatat di `%TEMP%\simbpt-913a-final-verification.txt` setelah penulisan |

Hash database/browser dapat bergeser karena aktivitas sesi dan logger konkuren; nilai di atas adalah hasil pada saat verifikasi. Pemeriksaan ulang final dilakukan setelah laporan dibuat dan dicatat pada file verifikasi tersebut.

## 27. Residual Risk

- Verdict 9.12 tetap `CONDITIONAL`; 9.13A tidak memberikan clearance deployment.
- `D5-01` OPEN: 36 nilai `csrf_token` belum di-redact pada 19 snapshot Inertia DevTools.
- `D4-02` DEFERRED, CSP `'unsafe-inline'`, `P2-08` diterima, `P2-09` partial.
- Drift dokumentasi 9.12 (`46/46` dan `84` vs aktual `52`/`86`) tidak diperbaiki.
- Konfigurasi SSR tanpa bundle/process; `public/storage` tidak ada.
- Keputusan user 9.12 masih pending: hosting, domain, database, storage, backup, monitoring, email, budget, ownership, deployment method.
- Role Brigade/Reporting belum teruji (9.13A-F04).
- Audit drift dan atribusi konkuren belum selesai (9.13A-F02/F03).
- Data UAT 9.13A tetap tersimpan dan memerlukan cleanup terpisah dengan persetujuan owner.

## 28. Deployment Readiness Implications

Tahap ini **tidak** mengubah status kesiapan deployment:

- Tidak ada bukti bahwa aplikasi siap diproduksi; semua pengujian dilakukan di `APP_ENV=local` dengan `APP_DEBUG=true` dan database SQLite lokal.
- Perbaikan F-01/F-03/F-04/F-05/F-06 dari 9.13 tidak dilakukan; sebagian masih terbuka.
- Verdict `CONDITIONAL` 9.12 dan residual keamanan 9.11D-5 tetap mengikat.
- Persetujuan deployment memerlukan tahap terpisah setelah keputusan user 9.12 dan remediasi residual.

## 29. Final Verdict

**ACCEPTED WITH CONDITIONS**

SIM-BPT lokal `https://sim-bpt.test` diterima untuk cakupan targeted UAT 9.13A: 12 PASS, 2 BLOCKED, 1 NOT TESTED, 0 FAIL, tanpa P0/P1 baru. Validasi input dan persistensi CREATE telah dibuktikan pada empat master data prioritas dengan data berprefix `UAT-TEST-9.13A`. Penerimaan bersyarat karena role Brigade/Reporting masih tidak dapat diuji, atribusi drift audit tetap UNRESOLVED, aktivitas database konkuren tidak dapat diatribusi, residual 9.12/9.11 tetap terbawa, dan data UAT sengaja dipertahankan untuk cleanup terpisah. Verdict ini bukan deployment approval dan tidak menghapus verdict `CONDITIONAL` 9.12.

## 30. STOP Confirmation

Eksekusi dihentikan setelah:

- Laporan ini disimpan dan dibaca ulang.
- Evidence CDP, snapshot DOM, screenshot, query database, dan log quality gate tersedia di `%TEMP%`.
- Quality gate read-only dijalankan dan diverifikasi.
- Manifest final dan hash final dicatat pada `%TEMP%\simbpt-913a-final-verification.txt`.

Tidak ada Tahap 9.14, deployment, cleanup, remediasi, perubahan akun/role, perubahan source/config/`.env`/dependency/migration, atau penghapusan data UAT. Artifact generated `151` dan seluruh data UAT sengaja dipertahankan. Status menunggu evaluasi dan persetujuan berikutnya.

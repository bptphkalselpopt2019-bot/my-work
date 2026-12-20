# OPERATIONAL READINESS ASSESSMENT REPORT — SIM-BPT

| Item | Nilai |
|---|---|
| Tanggal | 2026-11-26 |
| Workspace | `E:\WEBApp\sim-bpt` (bukan Git repository) |
| Mode | **READ-ONLY ASSESSMENT & PLANNING ONLY** (ORA asli) + **FASE 10.7 STATUS REFRESH** (diotorisasi user terpisah) |
| Ruang lingkup | Penilaian kesiapan operasional pasca Tahap 9.13A: modul, fungsi, database, keamanan, pengguna, workflow, integritas data, risiko, dependensi, dan prasyarat deployment |
| Status eksekusi | **SELESAI** |
| Verdict akhir | **NOT READY** — tidak ada clearance deployment (ditegaskan kembali pada FASE 10.7) |
| Sifat laporan | Penilaian dan perencanaan. Bukan persetujuan deployment, bukan Tahap 9.14. Addendum 10.7 hanya menyegarkan status temuan yang sudah diremediasi |
| Diff authority | Manifest SHA-256 `%TEMP%\simbpt-ora-manifest-before.txt` vs `%TEMP%\simbpt-ora-manifest-after.txt` (ORA asli); manifest FASE 10.2–10.7 di `%TEMP%\simbpt-roadmap-1002-1007-*` |
| STOP | Dipatuhi pada assessment asli. Addendum FASE 10.2–10.7 dijalankan atas otorisasi user terpisah; tidak ada deployment, cleanup UAT, perubahan akun, `.env`, dependency, DB/migrasi, atau go/no-go |
| Verifikasi akhir | Hash laporan, manifest akhir, dan hash pendukung dicatat di `%TEMP%\simbpt-ora-final-verification.txt` setelah laporan ditulis |
| Addendum FASE 10.7 | `FASE_10_7_FINAL_OPERATIONAL_READINESS_REASSESSMENT_REPORT.md` — status di bawah disegarkan; verdict tetap NOT READY |
| Cakupan refresh | E‑01, D4‑02, D5‑01, `master_data`, independensi hasil uji, drift dokumen, alias `/laporan/ekspor`, sidebar ISO, full regression, backup tooling |

## 1. Executive Summary

Assessment ini menyimpulkan bahwa SIM-BPT memiliki **kumpulan modul yang luas dan sebagian besar alur inti sudah terbukti secara lokal**, tetapi **belum memenuhi syarat operasional untuk produksi**. Penerimaan fungsional lokal pada Tahap 9.13 dan 9.13A bersifat `ACCEPTED WITH CONDITIONS`, assessment deployment 9.12 tetap `CONDITIONAL`, dan reverifikasi keamanan 9.11D.5 tetap `PASS WITH WARNINGS` secara lokal serta `CONDITIONAL` untuk produksi. Tidak satupun dari verdict tersebut memberikan izin deploy.

Bukti utama yang mendukung kesiapan parsial:

- **307 route aktif** terdaftar, terdiri dari 159 `GET|HEAD`, 94 `POST`, 22 `PATCH`, 16 `DELETE`, 15 `PUT`, dan 1 route `OPTIONS`-capable.
- **306/307 route** memerlukan `auth`; **303/307** membawa middleware `verified`; hanya 1 endpoint `.well-known/passkey-endpoints` yang publik.
- Matriks penyelesaian 9.6 mencatat **26 entri FUNCTIONAL**, 14 PARTIALLY FUNCTIONAL, 3 NON-FUNCTIONAL, 2 NOT AVAILABLE, 2 NEEDS IMPROVEMENT, dan 7 NEEDS VALIDATION.
- UAT 9.13: **45 case**, 42 PASS, 2 PASS WITH OBSERVATION, 1 BLOCKED, 0 FAIL.
- UAT gap closure 9.13A: **15 case**, 12 PASS, 2 BLOCKED, 1 NOT TESTED, 0 FAIL, tanpa P0/P1 baru.
- Quality gate lokal terkini: PHP lint **314 file / 0 gagal**, Composer valid, `tsc --noEmit` exit 0, targeted test **16 test / 122 assertion** lolos.
- Database lokal: `integrity_check=ok`, **0 foreign key violation**, 11 user, 14 komoditas, 14 bahan aktif, 12 golongan, 15 OPT target, 26 relasi `komoditas_opt`, 120 audit log.

Namun, kesiapan operasional diblokir oleh prasyarat yang masih terbuka:

1. **Tidak ada environment target** hosting, domain, TLS, web server, PHP-FPM, worker, scheduler, atau storage produksi yang dapat diverifikasi.
2. **Keputusan pengguna 9.12 masih pending**: hosting, provider, domain, database engine, storage, backup, monitoring, email, budget, ownership, dan metode deployment.
3. **Workspace bukan Git repository**; tidak ada commit hash, tag rilis, atau artefak rilis yang dapat diaudit dan di-rollback.
4. **Restore produksi belum pernah diuji** dan backup terjadwal belum ada. Tooling `app:backup`/`app:verify-backup` terverifikasi di temp pada FASE 10.5; drift dokumentasi `46/46` dan `84` sudah dikoreksi menjadi `52/52` dan `86`.
5. **Cakupanrole Brigade/Reporting masih BLOCKED** karena tidak ada akun terverifikasi dengan `access_modules` tersebut; constraint melarang verifikasi atau perubahan akun.
6. **Drift database konkuren belum teratribusi**: audit `150`–`151` tanpa perubahan field bersih, komoditas `13`/`14` dan audit `157`–`158`, serta pergeseran hash database selama jendela assessment ini.
7. **Residual keamanan**: `D5-01` redaction dan `D4-02` sudah diremediasi pada FASE 10.4/10.5; yang tersisa adalah 19 snapshot lama belum di-prune, CSP `'unsafe-inline'`, P2-08 diterima, P2-09 partial, dan verifikasi header target.
8. **Konfigurasi lokal bukan profil produksi**: `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://sim-bpt.test` sementara UAT memakai `https://sim-bpt.test`, SSR aktif tanpa bundle/process, dan `public/storage` tidak ada.
9. **Alur operasional mutasi belum terbukti penuh**: submit Brigade, verifikasi/distribusi/BAST, approval dokumen mutu, dan cabang tolak/revisi/batal masih memiliki gap. Bypass LHU ditutup P0.1; independensi verifikasi hasil uji dan **E‑01** sudah diremediasi pada FASE 10.2/10.4 (lihat addendum 10.7).
10. **Data UAT 9.13A dan artifact `151` sengaja dipertahankan** dan memerlukan keputusan owner sebelum cleanup; assessment ini tidak melakukan penghapusan apa pun.

Kesimpulan: **NOT READY**. SIM-BPT layak dilanjutkan sebagai perencanaan operasional, tetapi tidak boleh diperlakukan sebagai aplikasi yang siap untuk produksi sampai seluruh prasyarat kritis di atas ditutup dan go/no-go ditandatangani pada environment target.

## 2. Project Baseline

Rantai bukti yang dipakai sebagai baseline assessment ini:

| Stage | Artefak / bukti | Verdict atau hasil | Catatan |
|---|---|---|---|
| 9.6 | `MODULE_COMPLETION_MATRIX.md`, `FEATURE_GAP_ANALYSIS.md`, `PRIORITY_IMPROVEMENT_LIST.md` | Inventarisasi status fitur | 54 entri status: 26 A, 14 B, 3 C, 2 D, 2 E, 7 F |
| 9.7 | `WORKFLOW_VALIDATION_REPORT.md`, `USER_RESPONSIBILITY_MATRIX.md`, `BUSINESS_PROCESS_MAP.md` | Validasi alur berbasis source/test | Tidak ada SOP organisasi baru yang diciptakan |
| 9.8E.7 | `MASTER_DATA_9_8_E7_FINAL_REPORT.md` | `COMPLETED WITH WARNINGS` | 9 resource kanonik; 86 tabel, 52 migrasi, 197 FK, 0 orphan; 49 temuan kualitas data |
| P0.1 | `P0_1_LHU_APPROVAL_REMEDIATION_REPORT.md` | **PASS** dengan warning minor | Bypass `issueLhu()` dinonaktifkan; rute legacy 0 aktif; workflow LHU 38/38 |
| P0.2 | `P0_2_DPI_SERANGAN_OPT_REMEDIATION_REPORT.md` | **PASS** dengan flag compile-time | Prototipe Pelaporan DPI/Serangan OPT diberi gate `false`; menu dan kartu berlabel “Belum tersedia” |
| P0.3 | `P0_3_FRESH_SMOKE_TEST_REPORT.md` | **PASS sebagai smoke test**; E‑01 bersifat historis | 25 halaman admin dan 8 endpoint API PASS; E‑01 P1 direproduksi saat itu, ditutup pada FASE 10.2/10.7 |
| 9.11D.5 | `TAHAP_9_11D_5_FINAL_SECURITY_REVERIFICATION_REPORT.md` | Lokal `PASS WITH WARNINGS`; produksi `CONDITIONAL` | 303 test PHP, 23/23 test keamanan, 46/46 Vitest, `composer audit` 0 advisory |
| 9.12 | `TAHAP_9_12_DEPLOYMENT_READINESS_ASSESSMENT_REPORT.md` | `CONDITIONAL` | Bukan deployment clearance; 10 keputusan user pending |
| 9.13 | `TAHAP_9_13_USER_ACCEPTANCE_TEST_REPORT.md` | `ACCEPTED WITH CONDITIONS` | 45 case; 1 BLOCKED; tanpa perubahan data/akun |
| 9.13A | `TAHAP_9_13A_UAT_GAP_CLOSURE_REPORT.md` | `ACCEPTED WITH CONDITIONS` | 15 case; 12 PASS, 2 BLOCKED, 1 NOT TESTED |
| ORA | Laporan ini | **NOT READY** | Penilaian operasional; STOP asli dipatuhi, addendum 10.7 diotorisasi terpisah |
| FASE 10.2–10.7 | `FASE_10_2_*` … `FASE_10_7_*` | Lokal PASS dengan warnings | Remediasi & regresi; tidak mengubah verdict NOT READY |

Hash baseline penting:

| Objek | SHA-256 | Sumber |
|---|---|---|
| Laporan 9.13A | `8964B2F324F1EB73FBE508064CA37F2A86E29310E34E5A9CB6BC9F82692F9824` | `%TEMP%\simbpt-913a-final-verification.txt` |
| Laporan 9.13 | `5EECD8E4A38A48A40FD807CC7DD8C2012D5E34C9AC2897548657215CC7F89464` | Referensi 9.13A bagian 26 |
| Laporan 9.12 | `840D38E91834C74DF44BA0619F3DBF8F7494E2B0198B5FD3E2B2AE4175E61031` | Referensi 9.13 bagian 26 |
| Laporan 9.11D.5 | `7D2912D2F4C86DFAAC2B295BB47741E366A65ED3FF0C64D141FB6BE551A5B200` | Referensi 9.13 bagian 26 |
| Database baseline 9.13A | `1E1ECFAA0699A43E7F328DAAADBAE0FB46E8ECE40010DF1DBD6AD0193EB35314` | Recovery snapshot identik |
| Database final 9.13A | `4A82EE7D63DE0AA0712195F00AFF64F672F9CDFB8B6FB8BF1EEE499DA36F9A75` | Verifikasi 06:59:39 UTC |
| `.env` | `FE58C1649B441B78D5B4DB7A16571E0F92CD680989A21B50AD4FA3E026F3C7B6` | Tidak berubah sejak 9.12 |
| `storage/logs/laravel.log` | `F3116ABF3467CA8A1FB07F89F7BA47D05CAA547716FA819DE2DE3141551D83AB` | Tidak berubah |
| `storage/logs/browser.log` | `1AACA5EB258E609F8B6F770C6C9E55F4DE01EB83089F4326792BB746B843173A` | Nilai pada verifikasi akhir 9.13A |
| Artifact `151` | `CD6BA45FFBBE5CBDB441897824B401449C6EDC4F6CBC8D8FBB02A6C983CE47ED` | 80 byte, generated file, dipertahankan |
| Manifest baseline ORA | `664E75DDD33D95679FE61D50252A28AD6C41EECB58B7EDA1BAB28FF9FB28BAD1` | 1.068 entri, dibuat khusus untuk assessment ini |

Kondisi runtime lokal yang menjadi dasar penilaian: Laravel `13.44.1`, PHP `8.4.27`, `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://sim-bpt.test`, `DB_CONNECTION=sqlite`, `SESSION_DRIVER=database`, maintenance OFF, browser uji Chrome/Chromium `157.0.8103.81` melalui CDP. Semua pengujian dilakukan pada build lokal ini; tidak ada environment produksi yang diuji.

## 3. Module Inventory

Inventarisasi modul bersumber dari `routes/web.php` dan inventaris 307 route pada `%TEMP%\simbpt-913a-routes-final.json`, diperkuat oleh `MODULE_COMPLETION_MATRIX.md`, `docs/master-data/module-integration-matrix.md`, dan daftar controller.

Distribusi route berdasarkan prefix URI:

| Prefix | Route | Prefix | Route | Prefix | Route |
|---|---:|---|---:|---|---:|
| `iso-17025` | 126 | `pendataan-opt` | 15 | `pengadaan` | 14 |
| `komoditas` | 11 | `permohonan` | 11 | `pestisida` | 10 |
| `brigade` | 9 | `opt-sasaran` | 9 | `rekapitulasi-dpi` | 9 |
| `master-data` | 8 | `rekapitulasi-opt` | 8 | `verifikasi` | 7 |
| `bast` | 7 | `permohonan-stok` | 7 | `settings` | 6 |
| `pengguna` | 6 | `wilayah` | 6 | `bahan-aktif` | 5 |
| `golongan` | 4 | `rekap-brigade` | 3 | `laporan` | 3 |
| `stok` | 3 | `dokumentasi-kegiatan` | 3 | `ai-assistant` | 3 |
| `dashboard` | 2 | `riwayat-bantuan` | 2 | `pengeluaran` | 2 |
| `notifikasi` | 2 | `.well-known` | 1 | `log-aktivitas` | 1 |
| `master-database` | 1 | `laporan-periode` | 1 | `referensi-pengendalian` | 1 |
| `private-file` | 1 | | | | |

Pengelompokan domain bisnis (agregasi prefix, bukan strata arsitektur resmi):

| Domain | Route | Ringkasan |
|---|---:|---|
| ISO/IEC 17025 & Laboratorium | 126 | Permohonan uji, sampel, rekaman, LHU, dokumen, mutu, personel, peralatan, audit internal, NCR, arsip; 46 route dengan `iso.position:` |
| Brigade & layanan operasional | 68 | Permohonan, verifikasi, stok, permohonan stok, pengadaan, distribusi/pengeluaran, BAST, aset, rekap, riwayat bantuan, dokumentasi kegiatan |
| Pelaporan OPT/DPI & referensi | 37 | Rekap serangan OPT, pendataan luas, rekap DPI, laporan, periode laporan, referensi pengendalian |
| Master Data & administrasi user | 59 | Komoditas, OPT target, pestisida, bahan aktif, golongan, wilayah, API master, dashboard master, manajemen pengguna |
| Dashboard, settings, utilitas | 17 | Dashboard, notifikasi, log aktivitas, settings/profil/security, AI assistant, master database, private file, passkey discovery |

Karakteristik middleware:

| Middleware | Jumlah kemunculan | Catatan |
|---|---:|---|
| `verified` | 303 | Empat route tidak memakai verifikasi email |
| `role:admin` | 129 | Master Data, Settings, pengadaan, pengguna, verifikasi, stok, dan sebagian ISO |
| `module:reporting` | 33 | Pelaporan OPT/DPI |
| `module:brigade,reporting` | 21 | Dokumentasi dan laporan lintas modul |
| `module:brigade` | 13 | Operasional Brigade |
| `iso.position:*` | 46 | Posisi personel ISO |
| `auth` | 306 | Satu endpoint passkey publik |

Status matriks 9.6: 26 FUNCTIONAL, 14 PARTIALLY FUNCTIONAL, 3 NON-FUNCTIONAL, 2 NOT AVAILABLE, 2 NEEDS IMPROVEMENT, 7 NEEDS VALIDATION. Modul yang tidak boleh dianggap implementasi penuh: Gallery/Blog dinonaktifkan, registrasi Fortify dinonaktifkan, dan sebagian katalog ISO berada di luar registry Master Data. Prototipe Pelaporan DPI dan Serangan OPT masih memiliki route aktif, tetapi P0.2 memasang gate compile-time `DPI_PROTOTYPE_ENABLED=false` dan `SERANGAN_OPT_PROTOTYPE_ENABLED=false`; menu/kartu BrigadeServices ditandai “Belum tersedia”. Path komponen `1bridage/brigade-services/index` juga masih menyimpan typo yang tercatat sebagai utang teknis.

Controller dengan cakupan route terbesar: `IsoTestRequestController` (30), `IsoInternalAuditController` (15), `OptAreaRecordingController` (15), `ProcurementController` (14), `IsoNonconformityController` (12), `CommodityController` (11), `IsoAuditWorkflowController` (10), `PesticideController` (10), `OptTargetController` (9), `PesticideRequestController` (9), `BrigadeAssetController` (9).

## 4. Functional Readiness

Penilaian fungsional memakai hasil UAT 9.13, gap closure 9.13A, test otomatis, dan matriks fitur 9.6. Status di bawah adalah **kesiapan cakupan yang diuji**, bukan jaminan bebas bug seluruh aplikasi.

| Modul | Bukti utama | Penilaian | Gap fungsional terbuka |
|---|---|---|---|
| Autentikasi & session | UAT-01–03, UAT-41; session revocation dan active-user check di 9.11D.5 | Functional untuk login/logout lokal | Passkey, 2FA runtime, email reset, dan `must_change_password` tidak diuji UAT |
| Landing petugas ISO | `DashboardController.php:229-254`; `UserModuleAccessTest.php:62-102`; FASE 10.2 | **PASS — CLOSED** | Root cause redirect ke `/permohonan` diperbaiki; ISO + jabatan aktif → `/iso-17025/permohonan-pengujian` 200; tanpa jabatan → 403 eksplisit |
| Dashboard | UAT-04–08; `DashboardTest`, `MasterDataDashboardTest` | Akses dan redirect PASS | Angka agregat belum divalidasi terhadap sumber data |
| Brigade | UAT-09, UAT-11–13, UAT-42; 68 route; role admin | Read-only dan tampilan halaman PASS | Submit permohonan/verifikasi/distribusi/BAST tidak dieksekusi di UAT; role petugas Brigade BLOCKED; permohonan stok tanpa test khusus |
| ISO/IEC 17025 & Laboratorium | UAT-14–20, UAT-40, UAT-43; P0.1 LHU 38/38; FASE 10.4 | Siklus baca dan sebagian workflow PASS; bypass LHU dan independensi verifikasi hasil uji ditutup | Auditor masih dapat mengaudit area sendiri; dokumen mutu tanpa approval/distribusi; D4‑02 upload ditutup tetapi arsip/NCR/QC/reagen dan tabel pendukung kosong; personel/pelatihan tanpa test; LHU historis tanpa approval sengaja dipertahankan |
| Pelaporan OPT/DPI | UAT-21–24, UAT-44; FASE 10.4 alias route | Filter, rekap, ekspor HTTP 200, verifikasi OPT/DPI PASS; alias `/laporan/ekspor` aktif | Isi file unduhan belum dibuka; pembuatan laporan tidak diaudit; cabang tolak/revisi/batal tidak diuji; prototipe DPI/Serangan OPT digate `false`, route masih terdaftar |
| Master Data | UAT-26–28, UAT-45; 9.13A-03–12; 78/78 test master/akses | Paling matang: CREATE, validasi required/max/unique, persistensi, relasi pivot, dan audit UI terbukti | Atribut `required` native tidak ada pada sebagian form; referensi master invalid `NOT TESTED`; arbitrase canonical lama/baru belum diputuskan |
| Laporan, cetak, ekspor | UAT-25, UAT-40; ekspor OPT/komoditas HTTP 200 | Cetak dan tautan unduh PASS | Isi file unduhan tidak dibuka/divalidasi; ekspor laporan umum tidak tersedia pada route yang dicoba |
| Settings & administrasi | UAT-29, UAT-38; `ProfileUpdateTest`, `SecurityTest`, `UserModuleAccessTest` | Profil/password/manajemen user PASS | Email change reset, passkey runtime, dan NIP unik belum terbukti |
| AI assistant | 3 route, `AI_THIRD_PARTY_DATA_POLICY.md`, template `OPENAI_API_KEY` kosong | Tersedia secara struktural | Tidak termasuk UAT; tidak ada test PHP langsung; kebijakan data pihak ketiga perlu disetujui sebelum produksi |
| Notifikasi, document hub, peralatan & personel ISO | `NotificationController`, `IsoDocumentHubController`, `IsoEquipmentController`, `IsoPersonnelController` | Terimplementasi sebagian | Tidak ada test langsung untuk notifikasi, document hub, equipment master, pelatihan personel, dan appearance settings; sebagian tabel pendukung kosong |

Ringkasan status UAT:

- 9.13: 42 PASS, 2 PASS WITH OBSERVATION, 1 BLOCKED, 0 FAIL dari 45 case.
- 9.13A: 12 PASS, 2 BLOCKED, 1 NOT TESTED, 0 FAIL dari 15 case.
- Blocked: UAT-31 / 9.13A-01 dan 9.13A-02 (role Brigade/Reporting).
- Not tested: 9.13A-15 (referensi master invalid lewat UI); submit request langsung berada di luar cakupan controlled UI test.

Penilaian fungsional: **CONDITIONAL FUNCTIONAL ACCEPTANCE untuk lingkungan lokal dan cakupan teruji**. Ini tidak mencakup mutasi operasional end-to-end penuh, tidak mencakup akun petugas Brigade/Reporting, dan tidak dapat dipakai sebagai bukti kesiapan produksi.

## 5. Database Readiness

Kondisi database lokal pada verifikasi assessment ini (salinan read-only):

| Pemeriksaan | Hasil | Penilaian |
|---|---|---|
| Engine | SQLite, ~15,18 MB | READY sebagai lokal; keputusan engine produksi pending |
| Tabel / migrasi | 86 tabel, 52 file migrasi, 52 entri `migrations` | Struktural READY; dokumentasi masih `84`/`46` |
| Index / FK | 159 index; 69 tabel dengan definisi FK; 197 constraint FK; 0 orphan pada validasi 9.8E.7 | READY |
| `PRAGMA integrity_check` | `ok` | READY |
| `PRAGMA foreign_key_check` | 0 violation | READY |
| `users` | 11 | Tidak ada akun baru atau perubahan verifikasi |
| `commodities` | 14 | 1 UAT, 2 drift konkuren |
| `active_ingredients` / `pesticide_categories` | 14 / 12 | Masing-masing 1 UAT |
| `opt_targets` / `komoditas_opt` | 15 / 26 | 2 UAT, pivot 37–38 |
| `audit_logs` | 120 | Tidak ada entri baru di atas ID 158 sejak 9.13A |
| `sessions` / `cache` | 26 / 20 | Berubah dibanding 25/20 pada verifikasi 9.13A; `CACHE_STORE=database` tetapi F-07 masih OPEN dan 0 pemakaian `Cache::`/`cache()` di `app/` |
| `jobs`, `job_batches`, `failed_jobs` | Hadir, kosong | Worker target belum diverifikasi |

Drift yang tercatat dan dipertahankan:

- Data UAT 9.13A: komoditas ID `12`, OPT ID `15`/`16`, bahan aktif ID `14`, golongan ID `12`, pivot `37`/`38`.
- Audit `152`–`156`: create UAT, cocok dengan 5 record baru.
- Audit `157`–`158`: komoditas `Durian` ID `13` dan `Sawi` ID `14`, bukan dari script UAT, actor/atribusi belum selesai.
- Audit `150`–`151`: `commodity.updated` dengan `old_values` identik `new_values`; mekanisme logging tanpa perubahan field bersih terklarifikasi, actor tetap UNRESOLVED.
- Hash database bergeser dari `4A82EE7D...9A75` (9.13A final) menjadi `C22A09A6BC7453A9371C70974AE3430357245959CCDE1552277B68544A8455E1` saat assessment ini. Count bisnis dan audit identik; perubahan yang teramati adalah pada session. Karena assessment ini hanya membaca salinan di `%TEMP%`, drift tersebut **tidak diatribusikan ke laporan ini** dan dicatat sebagai aktivitas lokal konkuren.

Kesiapan operasional database:

| Aspek | Status | Alasan |
|---|---|---|
| Integritas lokal | READY | `integrity_check=ok`, FK 0 |
| Migration compatibility di engine target | NOT READY | Tidak ada target; engine belum diputuskan |
| Restore drill produksi | NOT READY | Belum pernah diuji; prosedur ada di tooling lokal |
| Scheduled backup | GAP | `storage/backups/` tidak ada jadwal; backup manual belum terverifikasi di target |
| Dokumentasi migrasi/tabel | NOT READY | `46/46` dan `84` vs aktual `52`/`86` |
| Session/cache lifecycle | NEEDS MONITORING | Tabel DB dapat tumbuh; garbage collection diamati |
| UAT data isolation | HOLD | Data berprefix sengaja dipertahankan; cleanup butuh persetujuan owner |

Penilaian database: **LOKAL READY, PRODUCTION NOT VERIFIED**. Tidak ada perubahan database, migrasi, atau cleanup yang dilakukan.

## 6. Security Readiness

Postur keamanan mengikuti `TAHAP_9_11D_5_FINAL_SECURITY_REVERIFICATION_REPORT.md`: lokal `PASS WITH WARNINGS`, produksi `CONDITIONAL`. Tidak ada regresi dari 9.11C–9.11D.4 pada kode terkini.

Kontrol yang terverifikasi di kode:

- `composer audit --locked`: 0 advisory.
- Kredensial demo tidak tertanam di `Login.tsx`; seeder memakai `Str::password(32, …)` dan `must_change_password=true`.
- `private.file`: `web → auth → verified → signed`; `PrivateFile::assertPath()` menolak traversal, absolut, drive-qualified, dan prefix di luar allowlist 11 direktori; `public/storage` tidak ada secara lokal.
- Profil produksi tersedia di template: Boost/DevTools false, Inertia devtools false, logging daily, cookie `Secure/HttpOnly/SameSite=lax`.
- Session revocation aktif pada reset password, settings security, dan user management.
- Otorisasi per-objek ISO memakai `IsoAuthorization` dengan default deny dan admin bypass terdokumentasi.
- Password reset memakai respons seragam dan throttling; hanya user `is_active` yang valid.
- Tidak ada `dangerouslySetInnerHTML`; order-by dinamis memakai whitelist; upload memakai nama hash dan `basename()`.
- `npm run check:contrast`: 30/30 token memenuhi rasio 4,5:1.
- 23/23 test keamanan gabungan lolos dengan 127 assertion.

Residual yang menghalangi clearance:

| ID | Status | Dampak |
|---|---|---|
| `D5-01` | OPEN | 36 nilai `csrf_token` pada 19 snapshot Inertia DevTools lokal tidak ter-redact; TTL 2 jam dan devtools produksi false membatasi, tetapi remediasi belum dilakukan |
| `D5-02` | OPEN | Tiga artefak TypeScript generated ditulis ulang oleh `npm test` (Wayfinder); tidak ada perubahan logika PHP/route/config, tetapi dapat menyamarkan diff manual |
| `D4-02` | DEFERRED | Upload worksheet/dokumen arsip ISO belum memanggil `IsoAuthorization`; aktor tidak terkait masih dapat mengunggah pada kondisi yang direproduksi |
| CSP `'unsafe-inline'` | DEFERRED | Perlu nonce/hash lintas Inertia/Vite |
| `P2-08` | ACCEPTED RISK | Desain tabel panjang diterima |
| `P2-09` | PARTIAL | Verifikasi aksesibilitas baru pada level token; axe/Lighthouse/screen reader belum |
| Admin bypass | ACCEPTED RISK | Konsisten dengan model ancaman 9.11D.2.1 |
| Akun demo lokal | ACCEPTED RISK | Sengaja tidak diubah; 6 akun `must_change_password=true`; NIP beberapa akun sama |
| Gate produksi | OPEN | HSTS, TLS end-to-end, `TRUSTED_PROXIES`, `APP_KEY`, header aktual, dan Boost/DevTools belum diverifikasi di target |
| Penetration test / cross-browser | OPEN | Hanya Chrome 157 yang dipakai; tidak ada pengujian eksternal |

Selain itu, konfigurasi lokal saat ini adalah `APP_ENV=local` dengan `APP_DEBUG=true`, `APP_URL=http://sim-bpt.test`, dan `MAIL_MAILER=log`. Ini bukan profil produksi dan tidak boleh dibawa ke deploy tanpa verifikasi template dan environment target.

Penilaian keamanan: **TIDAK ADA SECURITY CLEARANCE PRODUKSI**. Tidak ada rotasi secret, perubahan akun, atau remediasi yang dilakukan pada assessment ini.

## 7. User Readiness

Model pengguna yang benar-benar ada di kode (`USER_RESPONSIBILITY_MATRIX.md`):

| Peran / atribut | Cakupan | Bukti |
|---|---|---|
| `admin` | Seluruh modul, termasuk Master Data, Settings, verifikasi, mutasi Brigade, dan laporan umum | `EnsureRole.php`, grup `role:admin` |
| `petugas` + `access_modules` | `iso`, `brigade`, `reporting`, `master_data`; default petugas baru `['brigade','reporting']` | `EnsureModuleAccess.php`, `UserModuleAccessTest` |
| Verifier laporan | Admin atau petugas `reporting` dengan `can_verify_reports`; tidak boleh memverifikasi laporan sendiri; urutan periode wajib | `ReportVerificationController` |
| Posisi personel ISO | `pelayanan_konsumen`, `koordinator_teknis`, `analis`, `koordinator_administrasi`, `kepala_laboratorium`, `penanggung_jawab_mutu` / `koordinator_mutu` | `EnsureIsoPersonnelPosition.php` |
| Owner record | Permohonan, distribusi, dan BAST pada status tertentu | `PesticideRequestPolicy`, `DistributionPolicy`, `BastDocumentPolicy` |

Otorisasi berlapis: `role:admin` → `module:<nama>` → `iso.position:<jabatan>` → policy owner. `access_modules` **tidak** membuka Master Data; ini disengaja dan teruji.

Dokumentasi pengguna yang tersedia: `ADMIN_GUIDE.md`, `USER_GUIDE.md`, `USER_RESPONSIBILITY_MATRIX.md`, `ROUTING.md`, `docs/master-data/*`, dan `AI_THIRD_PARTY_DATA_POLICY.md`. Tidak ada `README.md` indeks dokumentasi.

Kesiapan pengguna:

| Aspek | Status | Catatan |
|---|---|---|
| Admin lokal | READY | Admin dapat mengakses seluruh modul; 68 route admin UAT tidak menghasilkan 403/500 |
| ISO petugas | PARTIAL | Akun ISO terverifikasi berhasil menguji 403 lintas modul; sebagian workflow masih memakai admin |
| Brigade petugas | BLOCKED | `demobrigade@admin.com` belum verifikasi; tidak ada akun Brigade terverifikasi lain |
| Reporting petugas | BLOCKED | `demopetugas@admin.com` belum verifikasi; tidak ada akun Reporting terverifikasi lain |
| Master Data untuk petugas | NOT APPLICABLE | Secara desain hanya admin |
| Owner teknis/aplikasi | REQUIRES USER DECISION | Belum ditunjuk |
| Sosialisasi & pelatihan | NOT VERIFIED | USER_GUIDE ada, tetapi tidak ada bukti sosialisasi |
| Maintenance window & incident runbook | NOT READY | Belum diputuskan/disusun |
| Identitas pengguna | NEEDS IMPROVEMENT | NIP 6 akun sama; 6 akun masih wajib ganti password |
| Landing petugas ISO | PASS (CLOSED E‑01) | Redirect diperbaiki; ISO + jabatan aktif ke halaman kerja ISO, tanpa jabatan mendapat 403 eksplisit; smoke test target tetap pending |

Penilaian pengguna: **PARTIAL**. Jalur admin siap secara lokal, tetapi cakupan role Brigade/Reporting belum terbukti dan kepemilikan operasional belum ditetapkan.

## 8. Workflow Readiness

Workflow telah dinilai pada 9.7 dan diuji ulang melalui 9.11D.5, 9.13, 9.13A, serta FASE 10.6. Gate terkini: **311 test PHP (309 lolos, 2 skipped, 3.118 assertion, exit 0)** dengan `LARAVEL_STORAGE_PATH` terisolasi; 46/46 Vitest; `tsc --noEmit` exit 0; `vp build` 3.279 module sukses. Gap lama yang disebut 9.13A (full suite tidak diulang karena `SecurityRemediation911DTest.php` menulis ke storage) sudah ditutup pada FASE 10.6. Verdict P0.3 tetap bersejarah; E‑01 ditutup pada FASE 10.2/10.7.

Lima end-to-end workflow UAT 9.13 lolos pada mode baca. Gate tambahan P0.1/P0.2/P0.3 juga tersedia: bypass LHU ditutup dan diuji 38/38, prototipe DPI/Serangan OPT digate `false`, smoke test 25 halaman admin dan 8 endpoint API lolos. E‑01 yang sebelumnya aktif telah ditutup pada FASE 10.2/10.7.

1. Autentikasi dan navigasi: login → dashboard → modul → logout → route terlindungi menolak.
2. Brigade read-only: 12 halaman operasional dapat ditinjau tanpa mutasi.
3. ISO/Laboratory read-only lifecycle: draft → proses → LHU → cetak → arsip dapat ditelusuri.
4. OPT/DPI reporting: filter, ekspor, templat, pendataan, dan cetak dapat diakses.
5. Master Data reference review: referensi lintas modul dan pengguna dapat ditinjau tanpa perubahan.

9.13A menutup gap CREATE untuk empat master data prioritas: komoditas, OPT target beserta relasi pivot, bahan aktif, dan golongan. Validasi required/max dan persistensi setelah refresh terbukti; audit create tampil di UI.

Gap workflow yang masih menghalangi kesiapan operasional penuh:

| Alur | Kondisi | Dampak |
|---|---|---|
| Permohonan → verifikasi → distribusi → BAST | Terimplementasi dan teruji sebagian, tetapi submit mutasi tidak dijalankan pada UAT 9.13 | Efek samping stok/approval belum terbukti pada build teruji terbaru |
| Pengesahan LHU | **Ditutup pada P0.1**: rute legacy dinonaktifkan, `issueLhu()` fail-closed, `approveLhu()` tervalidasi, workflow 38/38 | Tidak ada bypass aktif; residual hanya LHU historis tanpa approval yang sengaja dipertahankan |
| Landing petugas ISO (E‑01) | Redirect ke halaman kerja ISO; tanpa jabatan 403 eksplisit | CLOSED; smoke test target tetap pending |
| Verifikasi hasil uji | Verifikator/approver yang sama ditolak pada FASE 10.4 | Independence rule ditegakkan untuk rekaman uji; audit internal masih open |
| Audit internal | Auditor dapat mengaudit area/work-nya sendiri | Pemeriksa dan yang diperiksa dapat sama |
| Dokumen mutu | Langsung `berlaku` saat unggah; tidak ada approval/distribusi penerima | Tidak ada penanggung persetujuan |
| Dokumentasi kegiatan | Koreksi tidak didukung; `status` tanpa transisi | Salah input memerlukan intervensi DB langsung |
| Laporan OPT/DPI | Pembuatan laporan tidak diaudit; tidak ada cabang ditolak/revisi/batal | Jejak awal dan cabang lanjutan tidak dapat dibuktikan |
| Permohonan stok | Kode ada, tanpa test khusus; penghapusan tidak diaudit | Tidak dapat diverifikasi otomatis |
| Serangan OPT / BrigadeServices | Prototype UI tanpa backend tulis | Tidak ada pemilik data |
| Settings runtime | Perubahan email, passkey, 2FA, dan reset password tidak diuji UAT | Kesiapan akun produksi belum terbukti |

Penilaian workflow: **INTI PEMBACAAN DAN MASTER DATA READY; SIKLUS MUTASI OPERASIONAL BELUM SEPENUHNYA TERBUKTI**.

## 9. Data Integrity Risks

| ID | Risiko | Bukti | Dampak | Mitigasi yang direkomendasikan (belum dilakukan) |
|---|---|---|---|---|
| DI-01 | Drift database konkuren belum teratribusi | Audit `150`–`151` tanpa net change; `157`–`158`; hash DB bergeser saat assessment | Audit noise, sulitnya membedakan aktivitas UAT vs lokal | Isolasi sesi selama pengujian; dokumentasi actor; jangan revert tanpa persetujuan |
| DI-02 | Data UAT bercampur dengan master operasional | 5 record + 2 pivot berprefix `UAT-TEST-9.13A`; pivot `37` mengarah ke komoditas existing ID 5 | Derived count komoditas existing bertambah; cleanup tanpa approval berisiko | Inventaris prefix, keputusan owner, cleanup terpisah dengan backup |
| DI-03 | Artifact generated `151` di root workspace | 80 byte, hash `CD6BA45F...CE47ED`, dari parse error probe PHP | Drift file bukan source/config dapat menyamarkan perubahan manual | Karantina/dokumentasikan; jangan hapus dalam assessment |
| DI-04 | Dual jalur canonical master | `komoditas_opt` vs teks; `pestisida_opt` vs pivot lama | Data dapat divergen | Putuskan canonical sebelum refactoring; validasi konsistensi |
| DI-05 | Master nonaktif historis | Kebijakan `active-or-current` dan `historical accepted` | Transaksi lama tetap valid, tetapi reference baru dapat inkonsisten | Pertahankan kebijakan; uji negative case saat perubahan |
| DI-06 | Audit tidak lengkap | Pembuatan laporan OPT/DPI tidak diaudit; penghapusan permohonan stok tidak diaudit; `audit_logs` tidak memiliki index pada verifikasi 9.8E.7 | Jejak tanggung jawab tidak dapat dibuktikan dan query audit dapat melambat | Tambah audit event dan index pada tahap terpisah |
| DI-07 | Session/cache tumbuh di DB | `sessions=26`, `cache=20`; garbage collection teramati | Performa dan ukuran DB dapat meningkat | Monitoring ukuran tabel dan cleanup terkendali di target |
| DI-08 | Backup/restore belum terbukti | `app:backup`/`app:verify-backup` ada; restore produksi belum diuji | Recovery tidak terjamin saat insiden | Drill pada salinan environment target sebelum deploy |
| DI-09 | Migrasi engine belum diuji | SQLite lokal; 52 migrasi; target belum ada | Risiko kehilangan data saat pindah engine | Uji migrasi di engine target dengan backup terverifikasi |
| DI-10 | Data pendukung kosong | 45–46 tabel non-migrasi kosong; `work_units=0`, Brigade assets/distributions, arsip, NCR, QC, reagen, LHU amendments, passkeys kosong; katalog ISO di luar registry; 49 temuan kualitas data master | Dashboard/ref metadata bisa menyesatkan dan alur laporan operasional tidak punya sampel data | Putuskan apakah data kosong menjadi blocker operasional dan jadwalkan pengisian data master yang sah |
| DI-11 | Identitas pengguna tidak unik | NIP 6 akun sama | Penanggung jawab sulit dibedakan | Validasi unik dan data cleanup dengan keputusan owner |

Tidak ada delete, revert, update existing record, bulk write, atau cleanup yang dilakukan pada assessment ini. Seluruh temuan di atas dipertahankan apa adanya.

## 10. Operational Risks

| Risiko | Likelihood | Impact | Mitigasi / prasyarat |
|---|---|---|---|
| Environment target tidak tersedia | Tinggi | Tinggi | Putuskan hosting, OS, web server, PHP, DB, worker, cron, TLS, storage; verifikasi sebelum go/no-go |
| Keputusan pengguna pending | Tinggi | Tinggi | Stage keputusan 9.12 harus ditutup: hosting, domain, DB, backup, email, monitoring, biaya, ownership, metode deploy |
| Tidak ada Git/artefak rilis | Tinggi | Sedang-Tinggi | Inisialisasi versioning, tag rilis, manifest artefak sebelum deploy |
| Restore produksi belum diuji | Sedang | Tinggi | Latihan restore pada salinan target dengan checklist bertanda tangan |
| Backup harian/offsite belum ada | Sedang | Tinggi | Jadwalkan backup + retensi + enkripsi + alert usia backup setelah drill lolos |
| Drift dokumentasi `46/52` dan `84/86` | Tinggi | Sedang | DITUTUP pada FASE 10.5: checklist 52/52, guide 86 tabel / 52 migrasi, instruksi `storage:link` dihapus |
| Cakupan role Brigade/Reporting BLOCKED | Tinggi | Sedang-Tinggi | Buat/verifikasi akun uji dengan persetujuan owner, lalu ulangi UAT-31 |
| E‑01: petugas ISO landing ke 403 | Tinggi | Rendah | DITUTUP: `petugasLandingRoute()` + 12 test; risiko tersisa hanya smoke test target |
| Drift dan atribusi database konkuren | Sedang | Sedang-Tinggi | Isolasi lingkungan uji, audit actor, dan kebijakan no-revert tanpa persetujuan |
| `D5-01` CSRF token di snapshot lokal | Rendah-Sedang | Rendah | Redact keys diterapkan FASE 10.4; prune 19 snapshot lama dan devtools target masih pending |
| `D4-02` upload ISO lintas objek | Sedang | Rendah | DITUTUP: `canUploadArchive()` + negative test; default deny, admin bypass tetap |
| CSP `'unsafe-inline'` | Sedang | Rendah-Sedang | Nonce/hash lintas Inertia/Vite dengan regresi UI |
| `APP_URL` scheme mismatch | Sedang | Sedang | Samakan dengan URL publik final saat provisioning; jangan diubah di assessment ini |
| SSR aktif tanpa bundle/process | Sedang | Sedang | Putuskan SSR atau nonaktifkan; uji first paint di target |
| `public/storage` tidak ada | Rendah lokal | Tinggi jika salah dibuat | Pastikan web server target tidak mengekspos storage; uji `private.file` 403/404 |
| Email produksi `MAIL_MAILER=log` | Tinggi | Sedang | Putuskan SMTP/provider; smoke test forgot-password |
| Queue worker/scheduler tidak ada | Sedang | Sedang | Supervisor/systemd + cron; monitoring failed jobs |
| Monitoring dan incident runbook absen | Tinggi | Sedang-Tinggi | Tentukan owner, error tracking, uptime, eskalasi, log retention |
| Cakupan browser dan pentest terbatas | Sedang | Sedang | Uji browser target dan jadwalkan penetration test |
| Biaya di luar perkiraan | Sedang | Sedang | Validasi penawaran aktual sebelum pembelian |
| Ownership data UAT/artifact belum diputuskan | Sedang | Rendah-Sedang | Keputusan cleanup terpisah; jangan hapus otomatis |

Ringkasan: risiko dengan dampak tinggi dan likelihood tinggi ter konsentrasi pada **keputusan pengguna, environment target, versioning, backup/restore, dan cakupan role**. Selama hal tersebut terbuka, risiko operasional tidak dapat diterima untuk produksi.

## 11. Module Dependency Matrix

Berdasarkan `docs/master-data/module-integration-matrix.md`, `MasterResource.php:31-47`, controller terkait, dan test integrasi:

| Modul / hubungan | Dependensi | Cara referensi / kebijakan | Status bukti |
|---|---|---|---|
| Pelaporan OPT — rekap serangan | `regions`, `commodities`, `opt-targets`, `measurement-units` | FK `kabupaten_id`, `kecamatan_id`, `desa_id`, `commodity_id`, `opt_target_id`; teks `area_unit` + `measurement_unit_id`; active-only | PASS — `OptReportingMasterIntegrationTest` |
| Pelaporan OPT — pendataan luas | Region 4 level, `commodities`, `opt-targets`, units | FK region + komoditas + OPT; active-or-current saat edit, active-only saat create/impor | PASS — `CrossModuleMasterConsistencyTest` |
| Pelaporan OPT — rekap DPI | `regions`, `commodities`, units | FK region/commodity; active-only; controller tidak memancarkan `masterLinks` | PASS untuk create/filter/impor |
| Brigade — rekap brigade | `regions`, `pesticides`, `commodities`, units | Turunan permohonan/stok/distribusi/aset/dokumentasi; filter region active-only | PASS — `BrigadeMasterIntegrationTest` |
| Brigade — permohonan → verifikasi → distribusi → BAST | `users`, `commodities`, `opt-targets`, `pesticides`, units; `regions` masih teks | FK komoditas/OPT/pestisida/user; pestisida aktif dan eligibel di `pestisida_opt` | PASS — `MasterDataActiveReferenceTest` |
| Brigade — pengadaan | `pesticides`, units, `users` | `procurement_details.pesticide_id`; active-only pesticide | PASS — `CrossModuleMasterConsistencyTest` |
| Brigade — stok/distribusi/permohonan stok | `pesticides`, units, `users` | FK detail + teks unit; stok aktif dipaksa saat issue | PASS untuk stok/ledger/distribusi; WARNING untuk permohonan stok |
| Brigade — inventaris aset | `regions` FK; `work-units`/units hanya UI | `brigade_asset_units.unit_code` adalah serial inventaris | PASS untuk tautan; phantom master satuan dinonaktifkan |
| Laboratorium — permohonan/sampel | `regions`, `commodities`, `users`/`iso_personnel`, units, `iso_test_parameters` | FK request/sample; pivot parameter; active-only | PASS — `LaboratoryMasterIntegrationTest` |
| Laboratorium — parameter & rekaman | `iso_personnel`, `iso_equipment`, `iso_reagents`, units | FK + pivot; active-only analis/peralatan; reagen hanya `exists` | PASS level test; WARNING I-08/I-09 |
| ISO — personel/peralatan/audit internal | `users`, `iso_personnel`, `iso_equipment`, `work-units` UI | `iso_personnel.user_id`, equipment responsible, FK audit | PASS tautan; WARNING F-10 |
| Dokumentasi kegiatan | `regions`, `commodities`, `opt-targets`, `pesticides`, `users` | FK + kaitan laporan/distribusi; tidak ada active-or-current saat edit | PASS create/filter/auth; WARNING F-10 |
| Master Data — 9 resource CRUD/API | Seluruh 9 resource, pivot, dual-write unit | Deaktivasi/reaktivasi, bukan hapus; blocker FK | PASS — 78/78 test |
| Dashboard / administrasi / referensi | Seluruh 9 master secara read-only | Tidak ada storage baru | PASS — `MasterDataDashboardTest` |

Jalur kritis operasional:

**Master Data (admin only) → Brigade / OPT / Laboratorium → verifikasi & mutasi → laporan/dashboard → akun & role → environment target → go/no-go.**

Artinya, kegagalan atau perubahan pada Master Data berdampak ke hampir seluruh modul. Sebaliknya, petugas tidak dapat memperbaiki Master Data; seluruh CRUD berada di bawah `admin`. Ketergantungan ini harus dipertimbangkan dalam penunjukan owner teknis dan desain pelatihan.

Klaim dokumentasi yang tidak sesuai implementasi dan tidak boleh dipakai sebagai bukti: Gallery/Blog terintegrasi, BrigadeServices terhubung ke DPI/Serangan OPT, modul Serangan OPT penuh, distribusi/tanda terima dokumen ISO, LHU selalu approval, registrasi Fortify aktif, `work-units` sebagai FK transaksi, katalog ISO sebagai bagian dari 9 Master Data, serta module owner dapat menulis Master Data.

## 12. Outstanding Issues

Register terpadu masalah yang masih terbuka pada akhir assessment ini:

| ID | Isu | Severity | Status | Keputusan / tindakan berikutnya |
|---|---|---|---|---|
| ORA-01 | Environment target dan 10 keputusan pengguna 9.12 belum ada | CRITICAL | OPEN | Stage keputusan pengguna sebelum provisioning |
| ORA-02 | Workspace bukan Git; tidak ada tag/artefak rilis | CRITICAL | OPEN | Versioning dan strategi rilis di fase terpisah |
| ORA-03 | Restore produksi belum diuji; backup terjadwal belum ada | CRITICAL | OPEN | Drill pada salinan target + retensi/offsite |
| ORA-04 | Drift dokumen `46/46` vs `52`, `84` vs `86` | HIGH | CLOSED | Dikoreksi FASE 10.5: 52/52 dan 86/52; `storage:link` tidak lagi disarankan |
| ORA-05 | UAT-31 Brigade/Reporting BLOCKED | HIGH | BLOCKED | Akun uji terverifikasi dengan persetujuan owner, lalu UAT ulang |
| ORA-06 | Atribusi drift audit `150`–`151`, `157`–`158`, dan hash DB konkuren | HIGH | UNRESOLVED | Isolasi sesi, identifikasi actor, jangan revert |
| ORA-07 | Siklus mutasi Brigade belum di-submit pada UAT terbaru | HIGH | NOT FULLY TESTED | UAT mutasi dengan data `UAT-TEST-` di environment disetujui |
| ORA-08 | Independensi verifikasi hasil uji dan audit internal belum sesuai; approval/distribusi dokumen mutu belum ada | HIGH | OPEN | Keputusan workflow dan perbaikan di fase terpisah; bypass LHU sudah ditutup P0.1 |
| ORA-09 | `D5-01` CSRF token pada 19 snapshot | MEDIUM | PARTIAL CLOSED | `csrf_token` diredaksi FASE 10.4; prune 19 snapshot lama masih pending |
| ORA-10 | `D4-02` upload arsip ISO lintas objek | MEDIUM | CLOSED | Fail-closed `canUploadArchive()` + 2 negative test di FASE 10.4 |
| ORA-11 | CSP `'unsafe-inline'` | MEDIUM | DEFERRED | Nonce/hash dengan regresi UI |
| ORA-12 | `APP_URL=http` vs UAT `https`; proxy/HSTS target belum ada | MEDIUM | OPEN | Samakan saat provisioning, verifikasi header target |
| ORA-13 | SSR aktif tanpa bundle/process | MEDIUM | OPEN | Putuskan SSR atau nonaktifkan |
| ORA-14 | Email produksi belum ada (`MAIL_MAILER=log`) | MEDIUM | OPEN | SMTP/provider + smoke test |
| ORA-15 | Queue worker, scheduler, monitoring, dan incident runbook belum ada | MEDIUM | OPEN | Provisioning dan runbook |
| ORA-16 | Full feature suite tidak dijalankan ulang pada 9.13A | MEDIUM | CLOSED | FASE 10.6: 311 test, 309 passed, 2 skipped, 3.118 assertion, exit 0 |
| ORA-17 | Cross-browser, accessibility lanjutan, penetration test belum | MEDIUM | OPEN | Jadwalkan audit terpisah |
| ORA-18 | Data UAT 9.13A, pivot `37`, dan artifact `151` dipertahankan | MEDIUM | HOLD | Cleanup hanya dengan persetujuan owner |
| ORA-19 | Atribut `required` native missing dan `/laporan/ekspor` 404 | LOW | PARTIAL CLOSED | Alias route aktif FASE 10.4; atribut `required` native masih open |
| ORA-20 | NIP 6 akun sama; 6 akun wajib ganti password | LOW-MEDIUM | OPEN | Validasi identitas dan ownership |
| ORA-21 | E‑01: petugas ISO terverifikasi landing ke 403 setelah login | HIGH (P1) | CLOSED | Redirect diperbaiki; 12 test / 85 assertion; browser lokal terverifikasi; smoke test target pending |
| ORA-22 | `D5-02`: artefak TypeScript generated berubah saat `npm test` | LOW | OPEN | Exclude dari diff audit atau restore dari build terverifikasi |
| ORA-23 | `CACHE_STORE=database` tanpa pemakaian cache (F-07); 45–46 tabel operasional kosong | MEDIUM | OPEN | Putuskan implementasi cache dan pengisian data master yang sah |

Tidak ada P0/P1 baru yang dihasilkan oleh 9.13A. E‑01 berasal dari smoke test P0.3 dan telah **DITUTUP** pada FASE 10.2/10.7. Untuk keputusan **deployment**, ORA‑01 sampai ORA‑03, ORA‑05 sampai ORA‑08 (parsial), ORA‑11–15, ORA‑17–18, ORA‑20, ORA‑22–23 tetap blockers atau residual yang belum diterima.

## 13. Prioritized Recommendations

Rekomendasi berikut adalah **rencana saja**; tidak satu pun diimplementasikan pada assessment ini.

**Prioritas P0 — sebelum deployment dapat dibahas**

1. Tutup seluruh keputusan pengguna 9.12: hosting, provider, OS, web server, PHP runtime, database engine, domain, TLS, storage, backup, monitoring, email, budget, ownership, dan metode deployment.
2. Siapkan environment target dan verifikasi profil produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` final HTTPS, `APP_KEY` sekali bootstrap, `TRUSTED_PROXIES` eksplisit, HSTS, cookie aman, header, Boost/DevTools false.
3. Inisialisasi Git remote/tag dan artefak rilis; jangan deploy dari workspace tanpa versi.
4. Jalankan `app:backup`, `app:verify-backup`, dan restore drill pada salinan environment target; tetapkan RPO/RTO dan offsite.
5. Rekonsiliasi dokumentasi: perbarui angka `46` → `52` dan `84` → `86` serta instruksi `storage:link` yang tidak berlaku.
6. Uji kompatibilitas 52 migrasi pada engine produksi yang dipilih, dengan backup terverifikasi dan tanpa `migrate --force`.
7. Sediakan akun uji Brigade dan Reporting terverifikasi dengan persetujuan owner, lalu ulangi UAT-31; jangan mengubah akun demo existing tanpa izin.
8. ~~Perbaiki E‑01 (P1): arahkan petugas ISO ke halaman yang diizinkan oleh `access_modules` atau sediakan fallback 403 dengan tautan modul tersedia.~~ **CLOSED pada FASE 10.2.**
9. Kendalikan dan atriusi drift database: isolasi sesi/browser selama uji, catat actor audit, dan tetapkan kebijakan no-revert.

**Prioritas P1 — sebelum go/no-go**

10. Remediasi `D5-01`: tambahkan `csrf_token` ke redact keys dan prune snapshot lama; verifikasi 0 token-shaped value.
11. Ambil keputusan produk untuk `D4-02`, lalu terapkan otorisasi per-objek pada upload arsip ISO dan negative test.
12. Putuskan SSR: aktifkan dengan bundle/process terverifikasi atau nonaktifkan pada profil produksi.
13. Konfigurasikan email produksi dan smoke test forgot-password serta notifikasi.
14. Verifikasi storage: permission writable, backup di luar document root, tidak ada `public/storage`, uji akses `private.file` 403/404.
15. Aktifkan queue worker dan scheduler dengan supervisor/systemd + cron serta monitoring `failed_jobs`.
16. Siapkan monitoring, log retention, dan incident runbook dengan owner yang ditunjuk.

**Prioritas P2 — setelah stabil / perbaikan berkelanjutan**

17. Tutup gap workflow: independensi verifikasi hasil dan audit internal, approval/distribusi dokumen mutu, koreksi dokumentasi kegiatan, audit pembuatan laporan, dan cabang tolak/revisi/batal. Bypass LHU telah ditutup P0.1 dan tidak perlu diulang.
18. Putuskan arbitrase canonical `komoditas_opt`/teks dan `pestisida_opt`/pivot lama sebelum refactoring.
19. Tambahkan penanda `required` native/validasi klien bila sesuai desain, lalu UAT ulang.
20. Konfirmasi ekspektasi produk untuk `/laporan/ekspor` (route aktif `/laporan/export`); tambahkan route hanya jika memang diperlukan.
21. Jalankan gate penuh, cross-browser, accessibility lanjutan (axe/Lighthouse/screen reader), dan penetration test pada fase terpisah.
22. Bersihkan data UAT `UAT-TEST-9.13A`, pivot `37`, dan artifact `151` hanya setelah persetujuan owner dan backup.
23. Putuskan F-07/cache application dan pengisian 45–46 tabel operasional yang kosong dengan data master yang sah.
24. Karantina artefak `D5-02` dari diff audit atau pulihkan dari build terverifikasi.
25. Tambah test langsung untuk notifikasi, laporan umum, AI assistant, document hub, peralatan/personel ISO, dan appearance settings.
26. Susun indeks dokumentasi dan program sosialisasi pengguna berdasarkan `USER_GUIDE.md` dan `USER_RESPONSIBILITY_MATRIX.md`.

## 14. Deployment Prerequisites

| # | Prasyarat | Status saat ini | Bukti / catatan |
|---:|---|---|---|
| 1 | Keputusan pengguna 9.12 lengkap | REQUIRES USER DECISION | 10 keputusan masih pending |
| 2 | Environment target tersedia | REQUIRES TARGET ENVIRONMENT | Tidak ada hosting, domain, TLS, web server, PHP-FPM |
| 3 | Versi/artefak rilis tercatat | NOT READY | Workspace bukan Git repository |
| 4 | Profil `.env` produksi dari template | REQUIRES TARGET ENVIRONMENT | Template ada; target belum diverifikasi |
| 5 | `APP_KEY`, secret manager, dan rotasi terkendali | REQUIRES TARGET ENVIRONMENT | Tidak ada generate/rotasi pada assessment |
| 6 | HTTPS, redirect, HSTS, proxy, cookie aman | REQUIRES TARGET ENVIRONMENT | `APP_URL` lokal masih `http` |
| 7 | Header keamanan aktif di respons target | REQUIRES TARGET ENVIRONMENT | Kode/template READY; target belum |
| 8 | Boost/Inertia DevTools false di produksi | REQUIRES TARGET ENVIRONMENT | Template READY; `D5-01` lokal masih OPEN |
| 9 | Kompatibilitas 52 migrasi di engine target | NOT READY | Engine belum diputuskan; drift dokumen `46/52` |
| 10 | Backup pra-deploy + verifikasi + offsite | NOT READY | Tooling ada; target dan jadwal belum |
| 11 | Restore drill berhasil | NOT READY | Belum pernah diuji di produksi/salinan target |
| 12 | Storage permissions dan private disk | REQUIRES TARGET ENVIRONMENT | Lokal benar; target belum diverifikasi |
| 13 | Tidak ada `public/storage` | PARTIAL | Lokal absent; target wajib diverifikasi |
| 14 | Queue worker dan scheduler aktif | REQUIRES TARGET ENVIRONMENT | Command tersedia; proses belum ada |
| 15 | Email/SMTP produksi | REQUIRES USER DECISION | `MAIL_MAILER=log` lokal |
| 16 | Cakupan akun dan role Brigade/Reporting | BLOCKED | UAT-31 tidak dapat dijalankan |
| 17 | E‑01: landing petugas ISO tidak 403 | READY LOKAL (smoke target pending) | Ditutup FASE 10.2/10.7; tetap butuh smoke test pada target final |
| 18 | Owner teknis/aplikasi dan incident runbook | REQUIRES USER DECISION | Belum ditunjuk/disusun |
| 19 | Residual keamanan disetujui atau diremediasi | OPEN / DEFERRED | `D5-01`, `D4-02`, `D5-02`, CSP, P2-09 |
| 20 | Quality gate pada build target | PARTIAL | Gate lokal lolos; full suite tidak diulang 9.13A; target belum |
| 21 | Smoke test target dan checklist ditandatangani | NOT READY | Tidak ada target dan penandatangan |
| 22 | Keputusan cleanup data UAT/artifact `151` | HOLD | Dipertahankan sesuai constraint |
| 23 | Drift database dan atribusi selesai | UNRESOLVED | Audit `150`–`151`, `157`–`158`, hash konkuren |

Tidak ada prasyarat yang dinyatakan **READY untuk produksi**. Beberapa items READY di kode/template, tetapi seluruh item yang bergantung pada environment target masih terbuka, dan tiga kategori kritis—versioning, restore drill, serta cakupan role—secara eksplisit berstatus NOT READY/BLOCKED.

## 15. Final Assessment

**VERDICT AKHIR: NOT READY — TIDAK SIAP UNTUK DEPLOYMENT.**

Assessment ini tidak memberikan otorisasi deployment. SIM-BPT memiliki fondasi yang cukup kuat untuk perencanaan: modul terinventarisasi, sebagian besar alur inti dapat diakses, Master Data CREATE/power user terbukti, database lokal konsisten, bypass LHU sudah ditutup P0.1, dan residual keamanan terdokumentasi. Namun, fondasi tersebut belum dapat dikonversi menjadi kesiapan operasional karena:

- tidak ada environment target dan keputusan pengguna fundamental;
- tidak ada versi rilis dan artefak yang dapat diaudit;
- restore/backup produksi belum terbukti dan dokumentasi migrasi masih drift;
- cakupan role Brigade/Reporting masih BLOCKED; E‑01 sudah ditutup tetapi smoke test target pending;
- drift database konkuren belum teratribusi;
- residual keamanan `D5-01`, `D4-02`, `D5-02`, CSP, dan P2-09 belum ditutup atau disetujui;
- konfigurasi lokal masih `local`/debug/`http` dan bukan profil produksi;
- siklus mutasi operasional dan beberapa aturan independensi workflow belum sepenuhnya terbukti.

Status rantai verdict tetap:

- 9.11D.5: lokal `PASS WITH WARNINGS`, produksi `CONDITIONAL`.
- 9.12: `CONDITIONAL`, bukan clearance.
- 9.13: `ACCEPTED WITH CONDITIONS`, hanya penerimaan fungsional lokal.
- 9.13A: `ACCEPTED WITH CONDITIONS`, hanya gap closure terbatas.
- ORA: **NOT READY**.
- FASE 10.7 reassessment: **NOT READY**; E‑01/D4‑02/ORA‑04/ORA‑16 ditutup, ORA‑08/09/19 partial, blocker target tetap terbuka.

Integritas akhir assessment:

- Manifest baseline ORA: 1.068 entri, SHA-256 `664E75DDD33D95679FE61D50252A28AD6C41EECB58B7EDA1BAB28FF9FB28BAD1`.
- Manifest akhir ORA asli: 1.069 entri, `DELTA=1`, satu-satunya perubahan adalah file laporan ini; hash database tetap `C22A09A6BC7453A9371C70974AE3430357245959CCDE1552277B68544A8455E1` pada saat verifikasi akhir.
- Manifest baseline FASE 10.2–10.7: `%TEMP%\simbpt-roadmap-1002-1007-manifest-before.txt` SHA-256 `8660BCBE4063267C2780DA67EA64CBE3EA1D92A4E27B85B4EB21DEE08CA4E92E` (2.117 entri).
- Manifest akhir FASE 10.2–10.7: `%TEMP%\simbpt-roadmap-1002-1007-manifest-after.txt` SHA-256 `8F0A362844494BA130E945C4DE061DC77693AADBF38ABC1413C362D29AD883B5` (2.119 entri), full `removed=215 added=217 changed=24`, source-only `removed=0 added=2 changed=22`.
- DB akhir FASE 10.7: hash `CBB5685955EC0C535315FF20936C45F6DFFB3349E8FA3F6C1166A6BBC0795305`, `integrity_check=ok`, FK 0, 52/52 migrasi, tabel bisnis kunci tidak berubah; churn berasal dari `sessions`/`cache` volatil.
- Hash laporan, hash manifest akhir, dan hash pendukung dicatat pada `%TEMP%\simbpt-ora-final-verification.txt` setelah laporan dibuat, untuk menghindari self-reference hash laporan di dalam laporan itu sendiri.
- Pergeseran hash `database/database.sqlite` dari `4A82EE7D...9A75` menjadi `C22A09A6...8455E1` diamati selama jendela assessment, berasal dari aktivitas sesi lokal konkuren, tidak direvert, dan bukan write dari laporan ini.
- Seluruh data `UAT-TEST-9.13A`, pivot `37`/`38`, audit drift, session/cache drift, dan artifact `151` sengaja dipertahankan.

**STOP:** Assessment dihentikan di sini. Tidak ada Tahap 9.14, deployment, provisioning, DNS change, pembelian hosting, production configuration, migration, perubahan source/config/`.env`/dependency/database/storage, perubahan akun/role/password, cleanup, remediasi, rotasi secret, atau penghapusan data UAT/artifact. Status menunggu evaluasi dan persetujuan pengguna.

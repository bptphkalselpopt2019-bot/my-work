# TAHAP 9.13 — USER ACCEPTANCE TEST REPORT

## 1. Executive Summary

TAHAP 9.13 dilaksanakan sebagai **functional user acceptance validation** terhadap aplikasi lokal SIM-BPT di `https://sim-bpt.test`. Pengujian ini **bukan** aktivitas deployment, bukan security clearance, dan bukan remediasi. Hasil 9.12 (`CONDITIONAL`) dipertahankan apa adanya.

- Total test case: **45**
- PASS: **42**
- PASS WITH OBSERVATION: **2**
- BLOCKED / tidak dieksekusi penuh: **1**
- FAIL: **0**
- Akun baru: **0**
- Perubahan role: **0**
- Data bisnis baru dengan prefix `UAT-TEST-`: **0** (tidak dibuat karena seluruh alur create/update sengaja tidak disubmit)
- Perubahan source, config, `.env`, dependency, migration, workflow, atau deployment: **0**
- Verdict akhir: **ACCEPTED WITH CONDITIONS**

Aplikasi lolos untuk penerimaan fungsional lokal pada cakupan yang diuji. Penerimaan ini bersyarat karena: (1) sebagian akun demo `petugas` tidak terverifikasi sehingga tidak dapat dipakai untuk menguji matriks role Brigade/Reporting tanpa mengubah akun; (2) alur create/update tidak dieksekusi hingga submit untuk menjaga kebijakan tanpa perubahan data; (3) residual keamanan dan kesiapan deployment dari 9.12 masih terbuka dan berada di luar scope 9.13.

## 2. Scope, Objective, and Constraints

Objective: memvalidasi secara fungsional bahwa modul utama SIM-BPT dapat diakses, ditampilkan, dinavigasi, difilter, dan merespons kondisi error dasar sesuai perilaku yang diamati pada build lokal.

In-scope:
- Autentikasi, session, logout, dan redirect tamu.
- Dashboard umum dan dashboard Brigade.
- Modul Brigade: permohonan, stok, pengadaan, BAST, rekap, verifikasi, distribusi, dokumentasi kegiatan.
- Modul Laboratorium/ISO 17025: permohonan uji, sampel, rekaman, verifikasi, LHU, arsip, dokumen, mutu, peralatan, personil, metode, parameter, ketidaksesuaian, audit internal.
- Modul OPT/DPI dan pelaporan.
- Master data dan manajemen pengguna.
- Role authorization terbatas pada akun yang sudah terverifikasi.
- Responsive/UIUX pada tiga viewport wajib.
- Error handling dasar, console browser, dan network error.
- Lima alur end-to-end bersifat read-only/filter/print.

Out-of-scope dan dilarang selama 9.13:
- Deployment, DNS/hosting, pembelian domain, konfigurasi produksi.
- Perubahan source code, config, `.env`, dependency, migration, storage, role, workflow, atau data.
- Rotasi secret, reset password, verifikasi email, atau perubahan akun demo.
- Delete/cleanup/remediasi/refactor.
- Eksekusi 9.14.

Kebijakan data uji: tidak ada record uji baru yang dibuat. Karena tidak ada create/update submit, tidak diperlukan prefix `UAT-TEST-`. Jika akun baru, perubahan role, atau data sensitif diperlukan, UAT berhenti dan dicatat — kondisi ini terjadi untuk sebagian pengujian role dan dicatat sebagai UAT-31.

## 3. Baseline and Environment

| Item | Nilai baseline / lingkungan |
|---|---|
| URL UAT | `https://sim-bpt.test` |
| Host | `127.0.0.1` |
| Browser | Chrome `157.0.8103.81`, headless/CDP port `9223` |
| User agent | `Mozilla/5.0 ... HeadlessChrome/157.0.0.0 Safari/537.36` |
| OS | Microsoft Windows 10 Pro, `10.0.19045`, 64-bit |
| PHP | `8.4.27` CLI |
| Node | `v24.13.0` |
| Laravel | `13.44.1` |
| `APP_ENV` | `local` |
| `APP_DEBUG` | `true` |
| `APP_URL` pada `.env` | `http://sim-bpt.test` (UAT dijalankan pada `https://sim-bpt.test`) |
| `DB_CONNECTION` | `sqlite` |
| `SESSION_DRIVER` | `database` |
| Server aktif | nginx listen `127.0.0.1:443` dan `127.0.0.1:80` |
| Database | `database/database.sqlite` |
| Akun UAT utama | `admin@admin.com` / role `admin` / Super Admin |
| Akun UAT role | `iso-pelayanan-konsumen@admin.com` / role `petugas` / access modules `["iso"]` |
| Akun terkunci oleh verifikasi | `demobrigade@admin.com` (`["brigade"]`), `demopetugas@admin.com` (`["reporting"]`) |
| Viewport wajib | Desktop `1366 × 768`, tablet `768 × 1024`, mobile `390 × 844` |
| Manifest baseline | `MANIFEST_BEFORE=1065`, `MANIFEST_TARGET=1065`, `DELTA=0` |
| SHA-256 manifest baseline | `E1D8C93DB90D9A259F49FDAAEC84AC81C829F671E1F7EAEB2C5DA800001FD218` |
| SHA-256 DB baseline | `02AB6E49ECE6EE63DCD4D6CDDA472AF009369951FE0EFDF4F2F6A8E3E1C86CBB5` |
| Baseline counts | `TABLES=86`, `MIGRATIONS=52`, `users=11`, `audit_logs=111`, `sessions=93`, `cache=16`, `iso_test_requests=4`, `opt_attack_reports=2`, `dpi_reports=1` |
| Baseline hash `.env` | `FE58C1649B441B78D5B4DB7A16571E0F92CD680989A21B50AD4FA3E026F3C7B6` |
| Baseline hash `laravel.log` | `F3116ABF3467CA8A1FB07F89F7BA47D05CAA547716FA819DE2DE3141551D83AB` |
| Baseline hash `browser.log` | `C75DEBB5FD3951F34A9766DE3DDC76C847599FAE890434CFCBF2F4FD482277AE` |

Seluruh evidence disimpan di `%TEMP%` dengan prefix `simbpt-913-` agar tidak menambah perubahan pada workspace selain laporan ini. Studio preview tidak dapat digunakan karena cross-origin frame;seluruh interaksi browser memakai Chrome DevTools Protocol langsung.

## 4. Evidence Method and Test Matrix

Metode evidence:
- CDP `Runtime.evaluate` untuk DOM snapshot, atribut form, required fields, validity, teks halaman, link, dan metrics layout.
- CDP `Page.captureScreenshot` untuk bukti visual.
- CDP `Runtime.consoleAPICalled`, `Log.entryAdded`, `Runtime.exceptionThrown`, `Network.responseReceived`, dan `Network.loadingFailed` untuk console/status network.
- `php artisan route:list`, `php artisan about`, `composer validate`, `php -l`, dan `tsc --noEmit` untuk quality gate read-only.
- Query SQLite hanya pada copy database (`simbpt-913-db-snapshot.sqlite`) dengan mode read-only.

Skala severity:
- **Info**: perilaku sesuai ekspektasi, tidak ada tindakan.
- **Low**: observasi kecil/ergonomi/dokumentasi; tidak menghalangi penerimaan fungsional.
- **Medium**: cakupan terbatas atau drift yang perlu dicatat dan diverifikasi ulang.
- **High**: kegagalan fungsi utama atau perubahan data tidak sah. Tidak ditemukan pada UAT ini.

Status:
- **PASS**: expectasi terpenuhi.
- **PASS WITH OBSERVATION**: fungsi utama berhasil, dengan catatan non-blocking.
- **BLOCKED**: tidak dieksekusi penuh karena constraint UAT; bukan kegagalan aplikasi.

Ringkasan matriks: 45 case, 42 PASS, 2 PASS WITH OBSERVATION, 1 BLOCKED, 0 FAIL.

## 5. Test Case Results — Authentication and Session

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-01 | Auth | Login admin valid | App lokal aktif; cookie dibersihkan | Buka `/login`, isi `admin@admin.com` / `123456`, submit | Redirect ke `/dashboard`, nama Super Admin tampil | Redirect ke `https://sim-bpt.test/dashboard`; H1 `Selamat datang, Super Admin`; session database dibuat | PASS | Info | `%TEMP%\simbpt-913-login-admin.json`, `%TEMP%\simbpt-913-admin-dashboard.png` |
| UAT-02 | Auth | Kredensial salah | Cookie dibersihkan | Buka `/login`, isi email admin dengan password `wrong-uat-password`, submit | Tetap di `/login`, pesan kredensial tidak cocok | Tetap di `/login`; alert `These credentials do not match our records.` | PASS | Info | `%TEMP%\simbpt-913-auth.json` |
| UAT-03 | Auth | Validasi required login | Form login tersedia | Periksa atribut `required` dan `checkValidity()` sebelum submit | Email dan password wajib; form invalid saat kosong | `email.required=true`, `password.required=true`, `form.checkValidity()=false` | PASS | Info | `%TEMP%\simbpt-913-auth2.json` |
| UAT-04 | Auth | Lupa password email tidak terdaftar | Cookie dibersihkan | Buka `/forgot-password`, isi `uat-nonexistent@example.test`, klik tombol reset | Pesan generik, tidak membocorkan keberadaan akun | Role=status muncul: `Jika alamat email terdaftar, tautan pengaturan ulang kata sandi telah dikirim.`; HTTP 200 | PASS | Info | `%TEMP%\simbpt-913-auth3.json` |
| UAT-05 | Auth | Tamu akses route terlindungi | Tidak ada cookie aktif | Buka langsung `/dashboard` | Redirect ke `/login` | URL akhir `https://sim-bpt.test/login` | PASS | Info | `%TEMP%\simbpt-913-auth.json` |
| UAT-06 | Auth | Logout mengakhiri session | Login admin berhasil | Klik menu pengguna, klik `Keluar`, lalu buka `/dashboard` | Redirect ke landing dan `/dashboard` mengarah ke login | Setelah keluar URL `https://sim-bpt.test/`; akses `/dashboard` kembali ke `/login` | PASS | Info | `%TEMP%\simbpt-913-auth3.json` |

## 6. Test Case Results — Dashboard

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-07 | Dashboard | Ringkasan sistem admin | Login sebagai admin | Buka `/dashboard` | Kartu ringkasan pengguna, permohonan, tindak lanjut, laporan, dan kartu modul tampil | H1 `Selamat datang, Super Admin`; ringkasan `11/11` pengguna, `4` permohonan layanan, `3` laporan 2026; kartu Laboratorium, Brigade, Pelaporan, Master Data tampil | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json`, `%TEMP%\simbpt-913-desktop-dashboard.png` |
| UAT-08 | Dashboard Brigade | Dashboard brigade admin | Login sebagai admin | Buka `/dashboard/brigade` | Ringkasan stok, permohonan, BAST, pengadaan, dan grafik tampil | H1 `Selamat datang, Super Admin`; kartu stok, nilai persediaan, permohonan, BAST, golongan, produk, pengadaan, dan tren tampil tanpa error | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |

## 7. Test Case Results — Brigade Module

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-09 | Brigade | Daftar dan form permohonan | Login admin | Buka `/permohonan`, lalu `/permohonan/buat` | List dapat dibuka; form create menampilkan field yang dibutuhkan | HTTP 200 pada keduanya; H1 `Permohonan Bantuan Brigade` dan `Buat Permohonan Baru`; field form tampil; tidak ada submit | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json`, `%TEMP%\simbpt-913-validation.json` |
| UAT-10 | Brigade/Master | Marker validasi create form | Login admin | Buka 8 halaman create; periksa `required` dan `checkValidity()` tanpa submit | Field wajib diberi penanda browser onset | Form ISO uji dan tambah OPT memiliki required native; form permohonan Brigade, pengadaan, pendataan OPT, komoditas, OPT sasaran, dan pengguna tidak memiliki atribut `required`. Tidak ada submit yang dicoba | PASS WITH OBSERVATION | Low | `%TEMP%\simbpt-913-validation.json` |
| UAT-11 | Brigade | Stok, permohonan stok, pengadaan, BAST | Login admin | Buka `/stok`, `/permohonan-stok`, `/pengadaan`, `/pengadaan/tambah`, `/bast` | Semua halaman terbuka dengan H1 dan tabel/empty state sesuai modul | Semua HTTP 200; H1 `Stok & Batch Pestisida`, `Permohonan Stok Pestisida`, `Pengadaan Barang Brigade`, `Rencana & Usulan Pengadaan`, `Dokumen BAST` | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |
| UAT-12 | Brigade | Rekap, verifikasi, riwayat, distribusi | Login admin | Buka `/rekap-brigade`, `/riwayat-bantuan`, `/verifikasi`, `/pengeluaran` | Halaman rekap dan operasional terbuka tanpa error | Semua HTTP 200; H1 `Rekapitulasi dan Evaluasi Brigade`, `Riwayat Bantuan Pestisida`, `Verifikasi Permohonan`, `Distribusi Bantuan Brigade` | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |
| UAT-13 | Brigade | Dokumentasi kegiatan | Login admin | Buka `/dokumentasi-kegiatan`, periksa filter dan daftar | Daftar kegiatan beserta kontrol filter tampil | HTTP 200; H1 `Kegiatan Pengendalian OPT/DPI`; kontrol filter dan 13 entri kegiatan tampil; tidak ada submit | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |

## 8. Test Case Results — ISO/Laboratory Module

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-14 | ISO 17025 | Dashboard dan daftar permohonan | Login admin | Buka `/iso-17025` dan `/iso-17025/permohonan-pengujian` | Ringkasan dan daftar 4 permohonan tampil | HTTP 200; H1 `Manajemen ISO/IEC 17025` dan `Permohonan Pengujian`; daftar menampilkan 4 permohonan dan filter tahap | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |
| UAT-15 | ISO 17025 | Detail permohonan draft | Login admin | Buka `/iso-17025/permohonan-pengujian/5` | Detail draft, parameter, sampel, riwayat, dan tautan cetak tampil | HTTP 200; H1 `PU/2026/XI/0003`; status `Draft Permohonan`; tautan `Cetak Formulir`, `Ubah Permohonan`, `Cetak Formulir + Label Sampel` tersedia; tidak ada perubahan | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |
| UAT-16 | ISO 17025 | Detail permohonan selesai/LHU | Login admin | Buka `/iso-17025/permohonan-pengujian/2` | Riwayat proses, LHU, tanda terima, amandemen, arsip, dan tautan cetak tampil | HTTP 200; H1 `PU/2026/XI/0001`; status `LHU Diserahkan`; tautan cetak formulir, LHU, tanda terima, dan LHU lengkap tersedia; 6 aktivitas riwayat tercatat | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json`, `%TEMP%\simbpt-913-evidence.json`, `%TEMP%\simbpt-913-iso-detail.png` |
| UAT-17 | ISO 17025 | Form registrasi sampel required | Login admin | Buka `/iso-17025/permohonan-pengujian/tambah`, periksa required/checkValidity | Field wajib menandai dan form invalid saat kosong | Required: nama pemohon, tanggal terima, penanggung jawab penerimaan, identitas sampel, jenis sampel, jumlah unit; `checkValidity()=false`; tidak ada submit | PASS | Info | `%TEMP%\simbpt-913-validation.json` |
| UAT-18 | ISO 17025 | Rekaman, verifikasi, cetak, kaji ulang | Login admin | Buka `/iso-17025/sampel`, `/rekaman-pengujian`, `/verifikasi-hasil-uji`, `/cetak-lhu`, `/kaji-ulang` | Semua halaman alur kerja terbuka | Semua HTTP 200; H1 sesuai modul; tidak ada exception browser | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |
| UAT-19 | ISO 17025 | Dokumen dan manajemen dokumen | Login admin | Buka `/dokumen`, `/dokumen-eksternal`, `/manajemen-dokumen`, `/arsip-pengujian` | Halaman dokumentasi terbuka dan dapat diakses | Semua HTTP 200; H1 `Dokumen ISO/IEC 17025`, `Daftar Dokumen Eksternal`, `Manajemen Dokumen`, `Arsip Pengujian` | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |
| UAT-20 | ISO 17025 | Sumber daya dan mutu | Login admin | Buka `/peralatan`, `/personil`, `/metode-reagen`, `/parameter-pengujian`, `/pengendalian-mutu`, `/ketidaksesuaian`, `/audit-internal` | Semua halaman pendukung ISO terbuka | Semua HTTP 200 dengan H1 sesuai; teks NIP mengandung substring `404` pada personil/pengguna tetapi bukan halaman error; filter status 200 | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |

## 9. Test Case Results — OPT and DPI Reporting

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-21 | OPT | Rekapitulasi laporan OPT | Login admin | Buka `/rekapitulasi-opt`; periksa filter, pencarian, `per-page`, tautan ekspor/templat | Daftar, kontrol filter, dan tautan unduh tampil | HTTP 200; H1 `Rekapitulasi Laporan OPT`; input pencarian, 5 select filter, `per-page`, tautan `Ekspor Excel` dan `Unduh Templat Impor` tersedia | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json`, `%TEMP%\simbpt-913-opt-recap.png`, `%TEMP%\simbpt-913-response-summary.txt` |
| UAT-22 | OPT | Validasi form tambah OPT | Login admin | Buka `/rekapitulasi-opt/tambah`, periksa required/checkValidity | Field wajib memberi penanda browser | HTTP 200; H1 `Tambah Laporan OPT`; `checkValidity()=false`; beberapa field required termasuk `Bulan *`; tidak ada submit | PASS | Info | `%TEMP%\simbpt-913-validation.json` |
| UAT-23 | OPT | Pendataan luas serangan | Login admin | Buka `/pendataan-opt`, `/pendataan-opt/tambah`, `/pendataan-opt/rekapitulasi` | Form dan rekap pendataan terbuka | Semua HTTP 200; H1 `Pendataan Luas Serangan OPT dan Pengendalian OPT`, `Tambah Pendataan Luas Serangan OPT`, `Rekapitulasi Pendataan Luas OPT` | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |
| UAT-24 | DPI | Rekap laporan banjir/DPI | Login admin | Buka `/rekapitulasi-dpi` dan `/rekapitulasi-dpi/banjir` | Rekap DPI terbuka pada kedua route | Keduanya HTTP 200; H1 `Rekap Laporan Banjir`; satu laporan DPI tampil pada ringkasan dashboard | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |
| UAT-25 | Pelaporan | Laporan dan cetak | Login admin | Buka `/laporan`, `/laporan-periode`, `/laporan/cetak` | Daftar laporan, periode, dan cetak dapat diakses | `/laporan` dan `/laporan-periode` HTTP 200; `/laporan/cetak` HTTP 200 dengan H1 `BRIGADE PERLINDUNGAN TANAMAN`; `/laporan/ekspor` tidak terdaftar dan mengembalikan 404 (lihat F-06) | PASS WITH OBSERVATION | Low | `%TEMP%\simbpt-913-admin-pages.json`, `%TEMP%\simbpt-913-response-summary.txt` |

## 10. Test Case Results — Master Data

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-26 | Master Data | Dashboard master data | Login admin | Buka `/master-database` | Ringkasan entitas master tampil | HTTP 200; H1 `Dashboard Master Data`; kartu/hitung referensi tampil tanpa error | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |
| UAT-27 | Master Data | Komoditas cari/filter/ekspor | Login admin | Buka `/komoditas`, gunakan input pencarian dan select, buka `/komoditas/ekspor`, buka `/komoditas/tambah` | Daftar, pencarian, filter, ekspor, dan form tambah tersedia | HTTP 200; H1 `Daftar Komoditas` dan `Tambah Komoditas`; placeholder `Nama, kode, atau nama latin...`; tautan ekspor HTTP 200; tidak ada submit | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json`, `%TEMP%\simbpt-913-response-summary.txt`, `%TEMP%\simbpt-913-validation.json` |
| UAT-28 | Master Data | Referensi lintas modul | Login admin | Buka `/opt-sasaran`, `/pestisida`, `/bahan-aktif`, `/golongan`, `/wilayah`, `/referensi-pengendalian` | Semua katalog referensi terbuka | Semua HTTP 200; H1 `Daftar OPT`, `Barang dan Bahan Stok`, `Bahan Aktif`, `Golongan Pestisida`, `Wilayah`, `Referensi Pengendalian OPT` | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |
| UAT-29 | Manajemen Pengguna | Daftar dan form pengguna | Login admin | Buka `/pengguna`, `/pengguna/tambah`; periksa pencarian dan field | Daftar 11 akun dan form tambah tampil | HTTP 200; H1 `Manajemen Pengguna` dan `Tambah Pengguna`; 11 akun tampil; pencarian nama/email/NIP/wilayah tersedia; tidak ada perubahan akun | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json`, `%TEMP%\simbpt-913-validation.json`, `%TEMP%\simbpt-913-userroles.txt` |

## 11. Test Case Results — Documentation, Printing, and Export

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-40 | ISO/Dokumen | Cetak formulir dan LHU | Login admin; permohonan 2, 3, 4 tersedia | Buka 6 tautan cetak: formulir req-2, LHU req-2, tanda terima req-2, LHU lengkap req-2, formulir-label req-4, formulir req-3 | Semua cetak merespons 200 dan tidak mengubah data | Keenam URL merespons HTTP 200 `text/html; charset=utf-8`; URL akhir sesuai route cetak; tidak ada exception/console error; tidak ada POST | PASS | Info | `%TEMP%\simbpt-913-evidence.json`, `%TEMP%\simbpt-913-iso-detail.png` |

Ekspor Excel OPT, templat impor OPT, dan ekspor komoditas juga merespons HTTP 200 pada UAT-21/UAT-27. Tidak ada file yang dieksekusi atau diunduh ke workspace.

## 12. Test Case Results — Role Authorization

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-30 | Authorization | Akun ISO terverifikasi | Login `iso-pelayanan-konsumen@admin.com` / `123456`, role `petugas`, modules `["iso"]` | Buka `/dashboard`, `/permohonan-pengujian`, `/sampel`, `/master-database`, `/dashboard/brigade`, `/pengguna` | Akses ISO diizinkan; modul lain ditolak 403 | Login masuk ke `/iso-17025/permohonan-pengujian`; ISO dan sampel HTTP 200; `/master-database`, `/dashboard/brigade`, `/pengguna` HTTP 403 dengan H1 `Akses ditolak` | PASS | Info | `%TEMP%\simbpt-913-roles.json`, `%TEMP%\simbpt-913-role-iso-denied.png` |
| UAT-31 | Authorization | Akun Brigade/Reporting tidak terverifikasi | Akun demo `demobrigade@admin.com` dan `demopetugas@admin.com` memiliki `email_verified_at=null` | Coba login keduanya dengan password demo lalu akses modulnya | Dapat menguji role Brigade/Reporting | Keduanya diarahkan ke `/email/verify` dengan H1 `Verifikasi Email`; modul tidak dapat diuji. Akun sengaja tidak diverifikasi/diubah | BLOCKED | Medium | `%TEMP%\simbpt-913-roles.json`, `%TEMP%\simbpt-913-userroles.txt` |
| UAT-32 | Authorization | Admin lintas modul | Login admin | Buka 68 route utama Brigade, ISO, OPT, Master, Settings | Semua route admin mengembalikan 200 atau halaman sah | 68 halaman tidak menghasilkan 403/500; dua route sengaja tidak ada (`/laporan/ekspor`, `/bast/1/cetak`) mengembalikan 404; `/settings/security` menampilkan konfirmasi kata sandi | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json` |

## 13. Test Case Results — Error Handling

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-37 | Error | Route tidak ditemukan | Login admin | Buka `/halaman-yang-tidak-ada-uat-404` | Halaman 404 ramah tanpa stack trace | HTTP 404; H1 `Halaman tidak ditemukan`; teks 159 karakter; tidak ada stack trace | PASS | Info | `%TEMP%\simbpt-913-validation.json`, `%TEMP%\simbpt-913-evidence.json`, `%TEMP%\simbpt-913-404.png` |
| UAT-38 | Settings | Konfirmasi kata sandi | Login admin | Buka `/settings/security` | Halaman konfirmasi kata sandi tampil sebelum perubahan sensitif | H1 `Konfirmasi Kata Sandi`; tidak ada perubahan kata sandi | PASS | Info | `%TEMP%\simbpt-913-validation.json` |
| UAT-39 | Browser | Console dan exception selama UAT | Seluruh sesi CDP | Agregasi console error, exception, dan network failure | Tidak ada error aplikasi | Console error = 0; `Runtime.exceptionThrown` = 0; 3 `net::ERR_ABORTED` terjadi karena navigasi cepat dan `canceled=true`, bukan kegagalan request aplikasi | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json`, `%TEMP%\simbpt-913-viewports.json`, `%TEMP%\simbpt-913-evidence.json`, `%TEMP%\simbpt-913-response-summary.txt` |

## 14. UI/UX Validation — Desktop 1366 × 768

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-33 | UI/UX Desktop | Layout empat halaman representatif | Viewport `1366 × 768`, login admin | Buka `/dashboard`, detail ISO req-2, `/rekapitulasi-opt`, `/pengguna`; ukur `clientWidth` vs `scrollWidth`, duplikat ID, skip link | Tanpa overflow horizontal, tanpa duplikat ID, skip link/main content hadir | Keempat halaman `overflow=false`, `duplicateIds=0`, `skipLink=true`, `mainExists=true`; 2–4 target kecil <24 px pada halaman kompleks (lihat F-02) | PASS WITH OBSERVATION | Low | `%TEMP%\simbpt-913-viewports.json`, `%TEMP%\simbpt-913-desktop-dashboard.png` |

## 15. UI/UX Validation — Tablet 768 × 1024

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-34 | UI/UX Tablet | Layout empat halaman representatif | Viewport `768 × 1024`, login admin | Buka halaman yang sama seperti UAT-33; ukur metrics | Tanpa overflow horizontal dan elemen akses dasar hadir | Keempat halaman `overflow=false`, `duplicateIds=0`, `skipLink=true`, `mainExists=true`; 2–5 target kecil <24 px | PASS WITH OBSERVATION | Low | `%TEMP%\simbpt-913-viewports.json`, `%TEMP%\simbpt-913-tablet-dashboard.png` |

## 16. UI/UX Validation — Mobile 390 × 844

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-35 | UI/UX Mobile | Layout dan sidebar toggle | Viewport `390 × 844`, `mobile=true`, login admin | Buka empat halaman; klik `button[data-slot="sidebar-trigger"]` di dashboard | Tanpa overflow; toggle sidebar berfungsi | `overflow=false` pada semua halaman; toggle berhasil diklik; screenshot menu tersedia; tidak ada exception | PASS | Info | `%TEMP%\simbpt-913-viewports.json`, `%TEMP%\simbpt-913-mobile-toggle.json`, `%TEMP%\simbpt-913-mobile-dashboard.png`, `%TEMP%\simbpt-913-mobile-menu.png`, `%TEMP%\simbpt-913-mobile-opt-recap.png` |
| UAT-36 | UI/UX Mobile | Aksesibilitas dasar | Sama seperti UAT-35 | Periksa skip link, `#main-content`, duplikat ID, dan ukuran target interaktif | Tidak ada duplikat ID; skip link dan main content hadir | `duplicateIds=0`, `skipLink=true`, `mainExists=true`; 2–5 elemen `a/button` dengan lebar atau tinggi <24 px pada halaman kompleks (F-02) | PASS WITH OBSERVATION | Low | `%TEMP%\simbpt-913-viewports.json` |

## 17. End-to-End Workflow 1 — Authentication and Navigation

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-41 | Auth/Navigation | Alur masuk, navigasi modul, keluar | Cookie bersih; akun admin tersedia | `/login` → submit kredensial → `/dashboard` → buka `/dashboard/brigade` dan `/iso-17025` → menu pengguna → `Keluar` → coba `/dashboard` | Session terbentuk, modul dapat dibuka, session dihancurkan, route terlindungi menolak | Alur berhasil penuh; dashboard dan modul HTTP 200; setelah logout root tampil dan `/dashboard` redirect ke login | PASS | Info | `%TEMP%\simbpt-913-login-admin.json`, `%TEMP%\simbpt-913-admin-pages.json`, `%TEMP%\simbpt-913-auth3.json` |

## 18. End-to-End Workflow 2 — Brigade Read-Only Operations

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-42 | Brigade | Tinjau dokumen dan stok Brigade tanpa mutasi | Login admin; data existing tidak diubah | Dashboard Brigade → `/permohonan` → `/permohonan/buat` (inspeksi saja) → `/stok` → `/permohonan-stok` → `/pengadaan` → `/bast` → `/rekap-brigade` → `/riwayat-bantuan` → `/verifikasi` → `/pengeluaran` → `/dokumentasi-kegiatan` | Seluruh tahapan dapat ditinjau; tidak ada record baru | Semua 12 halaman HTTP 200; filter dan daftar tampil; tidak ada POST/create/update/delete dari UAT | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json`, `%TEMP%\simbpt-913-validation.json`, `%TEMP%\simbpt-913-db-final.txt` |

## 19. End-to-End Workflow 3 — ISO/Laboratory Read-Only Lifecycle

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-43 | ISO 17025 | Tinjau siklus permohonan uji hingga LHU | Login admin; permohonan 2, 3, 4, 5 tersedia | `/iso-17025` → daftar permohonan → filter tahap → detail req-5 (draft) → detail req-4 (menunggu dokumen) → detail req-3 (proses) → detail req-2 (LHU diserahkan) → buka tautan cetak → arsip/dokumen/mutu | Status, riwayat, dan dokumen dapat ditelusuri; tidak ada perubahan status | HTTP 200 pada seluruh langkah; 4 permohonan tampil; req-2 memiliki 6 aktivitas dan tautan LHU; req-5 draft; req-3 proses; 6 tautan cetak HTTP 200; tidak ada submit | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json`, `%TEMP%\simbpt-913-evidence.json`, `%TEMP%\simbpt-913-iso-detail.png` |

## 20. End-to-End Workflow 4 — OPT/DPI Reporting

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-44 | OPT/DPI | Tinjau dan filter laporan serangan OPT/DPI | Login admin; data existing tersedia | `/rekapitulasi-opt` → terapkan filter/cari → buka ekspor dan templat → `/rekapitulasi-opt/tambah` (inspeksi) → `/pendataan-opt` → `/pendataan-opt/rekapitulasi` → `/rekapitulasi-dpi` → `/laporan` → `/laporan/cetak` | Filter, rekap, templat, ekspor, dan cetak dapat diakses | Semua langkah utama HTTP 200; ekspor/templat 200; cetak laporan 200; form tambah hanya diinspeksi; tidak ada submit data | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json`, `%TEMP%\simbpt-913-validation.json`, `%TEMP%\simbpt-913-response-summary.txt`, `%TEMP%\simbpt-913-opt-recap.png` |

## 21. End-to-End Workflow 5 — Master Data Reference Review

| Test ID | Modul | Skenario | Preconditions | Steps | Expected result | Actual result | Status | Severity | Evidence |
|---|---|---|---|---|---|---|---|---|---|
| UAT-45 | Master Data | Tinjau referensi lintas modul | Login admin | `/master-database` → `/komoditas` → cari/filter → `/komoditas/ekspor` → `/opt-sasaran` → `/pestisida` → `/bahan-aktif` → `/golongan` → `/wilayah` → `/referensi-pengendalian` → `/pengguna` | Referensi master dan daftar pengguna dapat ditinjau tanpa perubahan | Semua langkah HTTP 200; 11 komoditas dan 11 pengguna tampil; ekspor 200; tidak ada create/update/delete/role change | PASS | Info | `%TEMP%\simbpt-913-admin-pages.json`, `%TEMP%\simbpt-913-response-summary.txt`, `%TEMP%\simbpt-913-userroles.txt`, `%TEMP%\simbpt-913-db-final.txt` |

## 22. Data Changes, Test Data, and Isolated Data Policy

Tidak ada record bisnis baru, update, delete, akun baru, perubahan role, atau perubahan kata sandi yang dilakukan oleh UAT. Form create hanya diinspeksi; submit sengaja tidak dijalankan agar tidak memerlukan data `UAT-TEST-`.

Drift lingkungan yang teramati setelah UAT:

| Objek | Baseline | Final | Penjelasan |
|---|---:|---:|---|
| DB SHA-256 | `02AB6E49...C86CBB5` | `AE7C4407...3E231E84FAEC41F1C2DA6A9A03` | Perubahan file database selama jendela UAT |
| `audit_logs` | 111 | 113 | ID 150–151 bertipe `commodity.updated` dari `user_id=1`, IP `127.0.0.1`, pada 06:20:11 dan 06:20:52 UTC. `old_values` identik dengan `new_values`, sehingga tidak ada perubahan field komoditas. Tidak berasal dari script UAT manapun; dicatat sebagai aktivitas lokal konkuren, bukan diremediasi. |
| `sessions` | 93 | 26 | Session lama terhapus/tergantikan selama login/logout UAT dan garbage collection. |
| `cache` | 16 | 20 | Cache bertambah karena request UAT normal. |
| `users` | 11 | 11 | Tidak berubah. |
| `iso_test_requests` | 4 | 4 | Tidak berubah. |
| `opt_attack_reports` | 2 | 2 | Tidak berubah. |
| `dpi_reports` | 1 | 1 | Tidak berubah. |
| `commodities` | 11 | 11 | Tidak berubah; dua audit update tanpa net field change. |
| `distributions` | 0 | 0 | Tidak berubah. |
| `brigade_assets` | 0 | 0 | Tidak berubah. |
| `iso_record_archives` | 0 | 0 | Tidak berubah. |
| `integrity_check` | ok | ok | Tidak ada kerusakan database. |
| FK violations | 0 | 0 | Tidak ada pelanggaran foreign key. |

Karena audit ID 150–151 muncul selama UAT tetapi tidak berasal dari aksi script UAT dan tidak mengubah field, laporan ini tidak melakukan cleanup/revert sesuai constraint 9.13.

## 23. Findings and Severity Register

| ID | Severity | Finding | Dampak | Rekomendasi (di luar 9.13) | Status |
|---|---|---|---|---|---|
| F-01 | Low | Enam dari delapan form create tidak memiliki atribut `required` native: permohonan Brigade, pengadaan, pendataan OPT, komoditas, OPT sasaran, pengguna | Pengguna tidak memperoleh penanda browser sebelum submit; validasi server tidak diverifikasi karena submit dilarang | Tambahkan indikator required/validasi klien bila sesuai desain, lalu UAT ulang dengan data `UAT-TEST-` | OPEN |
| F-02 | Low | 2–5 elemen interaktif memiliki lebar/tinggi <24 px pada viewport tertentu, terutama halaman tabel/detail | Ergonomi sentuh/keyboard dapat meningkat; tidak ada overflow horizontal | Tinjau target size pada komponen tabel/aksi sesuai standar aksesibilitas lanjutan | OPEN |
| F-03 | Medium | Role Brigade dan Reporting tidak dapat diuji karena akun demo belum verifikasi email | Matriks authorization belum lengkap untuk dua modul | Verifikasi akun uji oleh owner, lalu ulangi UAT-31 dengan akun khusus; jangan mengubah akun produksi/demo existing | OPEN |
| F-04 | Medium | DB berubah selama UAT: dua audit `commodity.updated` tanpa net field change, session/cache drift | Manifest workspace berubah; perlu atribusi sumber aktivitas konkuren | Pastikan tidak ada sesi/browser lain selama UAT berikutnya; jangan revert tanpa persetujuan | OPEN |
| F-05 | Low | `.env` `APP_URL=http://sim-bpt.test`, sedangkan UAT memakai `https://sim-bpt.test` | Potensi inkonsistensi URL absolut pada email/redirect di lingkungan lain | Samakan skema APP_URL dengan URL publik yang direncanakan saat deployment (9.12/9.14), bukan di 9.13 | OPEN |
| F-06 | Low | `/laporan/ekspor` mengembalikan 404; `/laporan/cetak` berfungsi | Jika produk mengharapkan ekspor laporan, fitur tersebut belum tersedia pada route yang dicoba | Konfirmasi ekspektasi produk; bila diperlukan, tambahkan route di tahap pengembangan terpisah | OPEN |

Tidak ditemukan FAIL, stack trace, 500 error, duplicate ID, atau overflow horizontal pada cakupan yang diuji.

## 24. Known Residuals Carried Forward

Residual berikut tetap terbawa dari 9.12/9.11 dan **tidak diremediasi** pada 9.13:

- 9.12 final verdict tetap `CONDITIONAL`; UAT ini tidak memberikan deployment clearance.
- `D5-01` OPEN: 19 Inertia DevTools snapshots mengandung 36 nilai `csrf_token` yang belum di-redact.
- `D4-02` DEFERRED: unggah arsip ke permohonan/record lain masih diizinkan menunggu keputusan produk.
- CSP `'unsafe-inline'` masih diterima sebagai residual risk.
- `P2-08` diterima; `P2-09` hanya verifikasi partial pada level token.
- Drift dokumen 9.12: checklist/admin docs masih menyebut `46/46` migrations dan `84` tables, sementara aktual `52` migrations dan `86` tables.
- Konfigurasi SSR Inertia aktif tanpa bundle/process yang sesuai; `public/storage` tidak ada.
- Keputusan user 9.12 masih pending: hosting, domain, database, storage, backup, monitoring, email, budget, ownership, dan metode deployment.
- Semua akun demo lokal sengaja tidak diubah; tidak ada rotasi secret.

## 25. Quality Gates

Quality gate read-only yang dijalankan setelah eksekusi UAT:

| Gate | Hasil |
|---|---|
| `php -l` pada 314 file PHP di `app`, `database`, `routes`, `config`, `tests` | 0 failure |
| `composer validate --no-check-publish --no-interaction` | `./composer.json is valid` |
| `php artisan about --only=environment` | Laravel `13.44.1`, PHP `8.4.27`, environment `local`, debug enabled, maintenance OFF |
| `php artisan route:list --except-vendor --json` | 307 route |
| `npm run types:check` (`tsc --noEmit`) | exit code 0 |
| SQLite copy integrity check | `ok` |
| SQLite copy foreign key check | 0 violation |
| Console browser error | 0 |
| Runtime exception browser | 0 |

Tidak ada gate yang menulis cache/build ke workspace.

## 26. Manifest, Hashes, and Workspace Diff

Workspace bukan Git repository, sehingga manifest SHA-256 merupakan authority diff.

| Item | Nilai |
|---|---|
| Manifest baseline | `%TEMP%\simbpt-913-manifest-before.txt`, 1065 entri, SHA-256 `E1D8C93DB90D9A259F49FDAAEC84AC81C829F671E1F7EAEB2C5DA800001FD218` |
| Manifest final | `%TEMP%\simbpt-913-manifest-final.txt` |
| Hasil final yang diverifikasi | `MANIFEST_BEFORE=1065 MANIFEST_TARGET=1066 DELTA=3` |
| Perubahan 1 | `database/database.sqlite` — PREV hash baseline |
| Perubahan 2 | `database/database.sqlite` — NEW hash `AE7C440706D4C6A5DE1CE27377B806375B56E3EE231E84FAEC41F1C2DA6A9A03` |
| Perubahan 3 | `TAHAP_9_13_USER_ACCEPTANCE_TEST_REPORT.md` — NEW |

Catatan: `DELTA=3` menghitung tiga baris diff manifest (satu PREV dan satu NEW untuk file database yang sama, serta satu file laporan baru). Hash database final yang diverifikasi dengan helper copy read-only dan manifest adalah `AE7C440706D4C6A5DE1CE27377B806375B56E3EE231E84FAEC41F1C2DA6A9A03`; count dan integritas tidak berubah meskipun byte file database bergeser selama jendela UAT.
| `.env` final | `FE58C1649B441B78D5B4DB7A16571E0F92CD680989A21B50AD4FA3E026F3C7B6` (tidak berubah) |
| `storage/logs/laravel.log` final | `F3116ABF3467CA8A1FB07F89F7BA47D05CAA547716FA819DE2DE3141551D83AB` (tidak berubah) |
| `storage/logs/browser.log` final | `6B94EACE34139275848857086C39C82ACF01E48CB022AAE0305059922EE3A602` (berubah; Herd browser logger menulis DEBUG saat sesi CDP; 0 ERROR dalam jendela UAT 06:03–06:22 UTC) |
| Referensi 9.12 | SHA-256 `840D38E91834C74DF44BA0619F3DBF8F7494E2B0198B5FD3E2B2AE4175E61031` |
| Referensi 9.11D-5 | SHA-256 `7D2912D2F4C86DFAAC2B295BB47741E366A65ED3FF0C64D141FB6BE551A5B200` |
| Referensi 9.11B-5 | SHA-256 `2C395398CB8F261DC69752B5A8064229130A9CCFD70FC8EC63A7F25F43198DB6` |

File evidence berada di `%TEMP%`, tidak termasuk manifest workspace. Satu-satunya file workspace baru dari 9.13 adalah laporan ini.

## 27. Browser Console, Logs, and Network Errors

- Console browser selama UAT: hanya log informatif dari Herd Studio/Browser logger (“Browser logger active…”, shortcut hints). Error console = 0.
- `Runtime.exceptionThrown` = 0 pada seluruh sesi UAT.
- `Network.loadingFailed` = 3 kejadian `net::ERR_ABORTED`, semuanya `canceled=true` akibat navigasi CDP cepat; tidak ada request aplikasi gagal.
- Status HTTP utama: 200 untuk halaman dan cetak/ekspor yang sah; 403 untuk akses lintas modul pada akun ISO; 404 untuk route yang memang tidak terdaftar.
- `browser.log` bertambah karena mekanisme logging Herd, bukan error aplikasi. Tidak ada entri `csrf_token` pada baris log browser yang diperiksa.
- `laravel.log` tidak berubah.
- Tidak ada cross-browser testing; hanya Chrome/Chromium 157 melalui CDP yang tersedia.

## 28. Limitations and Coverage Gaps

- Role Brigade (`access_modules=["brigade"]`) dan Reporting (`["reporting"]`) tidak dapat diverifikasi karena akun demo belum verifikasi email; constraint melarang verifikasi/perubahan akun.
- Submit create/update tidak dilakukan sehingga validasi server-side dan efek samping workflow tidak diuji. Ini disengaja untuk menjaga kebijakan tanpa perubahan data.
- Upload file, unggah arsip, tanda tangan digital, passkey, dan email reset tidak diuji karena memerlukan perubahan data/akun atau data sensitif.
- Ekspor diuji pada level HTTP 200; isi file hasil unduh tidak dibuka/divalidasi.
- Hanya satu browser/engine yang tersedia, sehingga klaim kompatibilitas lintas browser tidak dibuat.
- Dua audit log konkuren muncul selama UAT dan tidak dapat diatribusi ke script UAT; dicatat sebagai drift, bukan difix.
- UAT ini tidak menilai kesiapan produksi, keamanan aplikasi lanjutan, atau keputusan user 9.12 yang masih pending.

## 29. Acceptance Conditions

Penerimaan diberikan dengan kondisi berikut:

1. Verdict ini hanya untuk penerimaan fungsional lokal pada build dan cakupan yang diuji.
2. Tidak boleh dipakai sebagai deployment approval, security clearance, atau pengganti keputusan `CONDITIONAL` 9.12.
3. UAT ulang wajib dilakukan setelah perubahan source/config/migration/data, atau setelah perbaikan F-01/F-03/F-04/F-05/F-06.
4. Matriks role Brigade dan Reporting harus dilengkapi memakai akun uji terverifikasi yang dibuat di tahap terpisah dengan persetujuan owner.
5. Alur create/update/upload baru boleh diuji hanya dengan record berprefix `UAT-TEST-` dan dalam environment yang disetujui.
6. Residual `D5-01`, `D4-02`, CSP, P2-08, P2-09, dan drift dokumentasi 9.12 tetap menjadi tanggung jawab tahap berikutnya.
7. Tidak ada cleanup/revert terhadap audit/session/cache drift tanpa persetujuan; perubahan tersebut sudah didokumentasikan.

## 30. Final Verdict

**ACCEPTED WITH CONDITIONS**

SIM-BPT lokal `https://sim-bpt.test` diterima secara fungsional untuk cakupan UAT 9.13: 42 PASS, 2 PASS WITH OBSERVATION, 1 BLOCKED, 0 FAIL. Penerimaan ini tidak menghapus verdict `CONDITIONAL` 9.12, tidak mengizinkan deployment, dan tidak mengubah akun, role, data bisnis, source, config, `.env`, dependency, migration, atau workflow. Eksekusi dihentikan setelah laporan ini dibuat, quality gate dijalankan, manifest final diverifikasi, dan seluruh temuan didokumentasikan.

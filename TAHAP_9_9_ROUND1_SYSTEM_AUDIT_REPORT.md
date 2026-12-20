# TAHAP 9.9 — COMPREHENSIVE SYSTEM AUDIT & STABILIZATION
## Putaran 1: Audit Kondisi Aktual (Audit-Only)

**Tanggal:** 2026-11-25  
**Workspace:** `E:\WEBApp\sim-bpt`  
**Mode:** Audit saja. Tidak ada perubahan kode, migrasi, DML, penghapusan tabel/kolom/kode legacy, perubahan struktur database, refactoring, atau perubahan data produksi.  
**Status akhir putaran:** **AUDIT SELESAI — MENUNGGU PERSETUJUAN PENGGUNA UNTUK PERBAIKAN.**

---

## 1. Ringkasan Eksekutif

| Kategori | Status | Temuan P0 | Temuan P1 | Temuan P2 | Temuan P3 |
|---|---|---:|---:|---:|---:|
| Frontend | WARNING | 1 | 2 | 1 | 1 |
| Backend/API | WARNING | 0 | 3 | 2 | 0 |
| Database | WARNING | 0 | 2 | 2 | 1 |
| Modul | WARNING | 1 | 2 | 1 | 0 |
| Integrasi | **FAIL** | 2 | 3 | 1 | 0 |
| Keamanan | WARNING | 1 | 2 | 1 | 1 |
| Technical Debt | WARNING | 1 | 3 | 2 | 1 |

**Kesimpulan sistem:** kondisi saat ini **tidak dapat dinyatakan production-ready**. Integritas inti dan sebagian besar alur utama memiliki bukti test/verifikasi yang kuat, tetapi ada dua risiko kritis yang harus diputuskan/diperbaiki lebih dulu:

1. **Alur penerbitan LHU masih bisa dilewati** melalui endpoint legacy `issue-lhu`; mode `canIssueLhu()` masih menerima status `pengujian_selesai` / `menunggu_penerbitan_lhu`, dan tidak ada test regresi untuk endpoint legacy tersebut.
2. **Pelaporan DPI dan Serangan OPT adalah prototipe UI** yang tombol simpan hanya menampilkan notifikasi lokal, tanpa endpoint tulis/penyimpanan. Keduanya tetap reachable dari sidebar dan dari kartu Layanan Brigade, sehingga pengguna dapat mengira data tersimpan padahal tidak.

Status keseluruhan putaran ini adalah **WARNING dengan sub-area Integrasi FAIL**, bukan `COMPLETED` bersih, karena temuan P0 belum diverifikasi ulang secara runtime dan perbaikan tidak dilakukan sesuai batas audit-only.

---

## 2. Metode & Batasan Bukti

Legenda bukti yang dipakai di seluruh laporan:

- **`[RUNTIME-current]`** — dijalankan pada putaran ini: probe HTTP read-only terhadap `https://sim-bpt.test`, pemeriksaan aset, dan konsol preview.
- **`[RUNTIME-prior]`** — bukti runtime dari laporan E4/E5/E6/E7; **tidak dijalankan ulang** pada putaran ini.
- **`[LOG-historis]`** — entri log nyata dari masa lalu; belum dibuktikan masih terjadi pada source saat ini.
- **`[STATIC]`** — pembacaan source, route, model, controller, dan konfigurasi; belum diuji runtime.

Batasan penting:

- Tidak ada kredensial login yang dipakai, sehingga halaman terautentikasi **tidak diuji runtime** pada putaran ini.
- Tidak ada test PHP/JS, migrasi, lint, atau build yang dijalankan ulang; angka test/performa di bawah mengacu pada bukti E5/E6/E7.
- Webview preview mengalami timeout berulang saat `screenshot`, `getContent`, `refresh`, dan `setSize`. Ini adalah **keterbatasan harness**, bukan bukti aplikasi blank/rusak; probe HTTP langsung tetap berhasil.
- Beberapa URL modul yang saya coba (`/brigade`, `/laboratorium`, `/dokumentasi`) returning `404` karena bukan path aktual; inventaris rute aktual digunakan sebagai acuan, bukan 404 tersebut.

### Bukti runtime putaran ini — `[RUNTIME-current]`

| Pemeriksaan | Hasil |
|---|---|
| `GET /` | `200`, component Inertia `welcome`, tanpa user login |
| `GET /login` | `200`, 15.881 byte, `data-page` component `auth/login`, CSRF token hadir |
| `/dashboard`, `/master-database`, `/master-data/regions`, `/pestisida`, `/iso-17025`, `/referensi-pengendalian` | `302` ke `/login` — proteksi auth bekerja |
| 30 aset build (`app.js`, `app.css`, chunk, font) pada halaman login | `30/30` status `200` |
| 27 internal `href` pada halaman welcome | `27/27` status `200` (aset/icons) |
| Konsol preview | Tidak ada output tertangkap; namun webview timeout berulang, jadi tidak dijadikan bukti bersih |
| Endpoint API guessed (`/api/master-data/*`, `/api/notifications`, `/health`) | `404` — sesuai desain: tidak ada REST API publik; API internal ada di bawah `/master-data/api/*` |

### Bukti runtime sebelumnya yang masih relevan — `[RUNTIME-prior]`

- PHP: **278 test / 276 lolos / 2 skipped / 2.920 assertion** (`CROSS_MODULE_VALIDATION_9_8_E5_REPORT.md`).
- JS: **44/44**, TypeScript lolos (`CROSS_MODULE_VALIDATION_9_8_E5_REPORT.md`).
- Performa E6: **500 request / 4.490 query / 0 error / 0 slow query ≥20 ms**, query count stabil saat dataset diperbesar (`PERFORMANCE_REGRESSION_9_8_E6_REPORT.md`).
- Database lokal: **86 tabel**, **52/52 migrasi**, **197 FK valid**, 0 orphan, `integrity_check=ok`, 82 tabel historis 0 mismatch, `master_duplicates=[]` (`MASTER_DATA_9_8_E7_FINAL_REPORT.md`).
- Status produksi **belum terverifikasi**; restore produksi belum pernah diuji; tidak ada scheduled backup; `storage/backups/` kosong saat E7 dicek.

---

## 3. Inventarisasi Sistem (Ringkas)

| Area | Jumlah | Keterangan |
|---|---:|---|
| Deklarasi rute `routes/web.php` | 312 | 305 endpoint aplikasi |
| Deklarasi rute `routes/settings.php` | 10 | 8 endpoint |
| Total endpoint aplikasi | **313** | `route:list --json` penuh = 348; `--except-vendor` = 307 (undercount 6 rute Inertia app-defined) |
| Rute bernama aplikasi | 312 | 206 memiliki referensi eksak di test; **106 tanpa referensi eksak** |
| Item sidebar aktif | **53** | Dashboard 3, Brigade 9, Laboratory 10, ISO Management 8, OPT Reporting 10, Master Data 10, Settings 3 |
| File halaman `.tsx` | 204 | 102 re-export shim aktif + 102 komponen kanonik |
| JSON API internal Master Data | 7 endpoint | `/master-data/api/{index,store,history,show,update,status,destroy}`, session + CSRF + `role:admin` |
| REST API publik | 0 | Tidak ada `routes/api.php`, tidak ada middleware `api:`/`sanctum` |

Tidak ada REST API publik; sistem adalah aplikasi **Inertia + JSON internal berbasis session/CSRF**. Dokumen lama yang menyebut “4 endpoint JSON nyata” dan ±303 deklarasi rute sudah stale.

---

## 4. Temuan per Kategori

### 4.1 Frontend — `WARNING`

| ID | Status | Prioritas | Temuan | Jenis bukti |
|---|---|---|---|---|
| FE-01 | WARNING | **P0** | Tidak ada global React error boundary, `window.onerror`, `unhandledrejection`, atau `router.onError`. Yang ada hanya `<Toaster />` dan halaman error Blade. Log browser historis mencatat **262 error/warning**: 108 missing export (`register`/`home`), 70 kegagalan Vite/HMR/dynamic import, 28 hydration mismatch, 12 invalid hook/`useMemoCache`, 12 map/null, ≥7 `Page not found`. Banyak sudah tidak cocok dengan source saat ini, sehingga perlu repro segar. | `[LOG-historis]` + `[STATIC]` |
| FE-02 | WARNING | P1 | Risiko hooks/state: array default `invalidateKeys=[]`/`reloadOnly=[]` masuk dependency `useCallback`; `useLoading()` menelan error dan mengembalikan `undefined`; cache API `Map` global tanpa eviction/batas. `useApiQuery` sudah relatif aman (`fetcherRef` + abort). | `[STATIC]` |
| FE-03 | WARNING | P1 | 102/204 file halaman adalah shim aktif yang dipakai dynamic import di `app.blade.php:36`; **jangan dihapus massal**. Typo path `1bridage` masih aktif di route dan shim; perbaikan harus simultan route + shim + navigasi + test. | `[STATIC]` + `[LOG-historis]` |
| FE-04 | WARNING | P2 | `route-map.ts` berisi 60 nama konseptual; 50 tidak cocok dengan nama rute Laravel. `master.api.regions` bahkan mengarah ke halaman Inertia `/master-data/regions`, bukan JSON `/master-data/api/regions`. | `[STATIC]` |
| FE-05 | WARNING | P3 | Halaman appearance, passkey well-known, assistance history, notifikasi, dan AI assistant tidak memiliki test fokus. | `[STATIC]` |

Catatan runtime: probe HTTP dan aset build sukses, tetapi tidak ada browser smoke test terautentikasi pada putaran ini. Karena itu FE-01 tetap P0 sebagai **risiko yang perlu dikonfirmasi ulang**, bukan klaim blank page aktif.

---

### 4.2 Backend/API — `WARNING`

| ID | Status | Prioritas | Temuan | Jenis bukti |
|---|---|---|---|---|
| BE-01 | WARNING | P1 | **106 dari 312** rute bernama tidak memiliki referensi eksak di test. Celah nyata: `stock-requests` (0 referensi), `notifications.` (0), `assistant.` (0), `master-data/api/` (0), `master-data.api.show` (0), `serangan-opt`/`pelaporan-dpi` (0), `brigade-services` (0), `well-known` (0). Ini proxy statis, bukan pembuktian absence of coverage, tetapiPrioritas test tertentu perlu ditutup. | `[STATIC]` |
| BE-02 | WARNING | P1 | Validasi kuat pada body tulis, tetapi **filter/query path tidak konsisten**: `ApiController@index` hanya memvalidasi `page`/`per_page`; `search`, `status`, `level`, `group_name`, `type`, `role`, `dimension` lewat tanpa aturan. `ReportController`, `ReferenceController`, dan beberapa export legacy juga tanpa validasi eksplisit. Sebagian adalah kebijakan historis F-4/F-5 yang disetujui, sehingga ini risiko kebijakan/konsistensi, bukan FAIL mutlak. | `[STATIC]` + `[RUNTIME-prior]` |
| BE-03 | WARNING | P1 | Dokumentasi API stale: `API_INTEGRATION.md` menyebut “4 endpoint JSON nyata” dan ±303 deklarasi; aktual ada 7 endpoint JSON internal dan 312 deklarasi `web.php`. Line number di `MODULE_COMPLETION_MATRIX.md` juga banyak bergeser. | `[STATIC]` |
| BE-04 | WARNING | P2 | Authorization umumnya memakai `role:admin`, `module:*`, `iso.position:*`, dengan admin bypass di tiga middleware. Ada check kuat di policy/controller (BAST, request, distribution, notification owner, verifier independen, arsip ISO), tetapi `OptAreaRecordingController::canManage()` mengizinkan petugas reporting membuat data sedangkan edit/update/destroy dibatasi admin/verifier/pembuat. Perlu konfirmasi bisnis, bukan langsung dianggap bug. | `[STATIC]` |
| BE-05 | WARNING | P2 | `php artisan route:list --except-vendor --json` menghasilkan 307, bukan 313, karena menghilangkan 6 rute Inertia buatan aplikasi (`/`, `/iso-17025`, `/layanan-brigade`, `/pelaporan-dpi`, `/serangan-opt`, `/settings/appearance`). Gunakan file route sebagai source of truth. | `[STATIC]` |

---

### 4.3 Database — `WARNING`

| ID | Status | Prioritas | Temuan | Jenis bukti |
|---|---|---|---|---|
| DB-01 | WARNING | P1 | Master Data lama/baru hidup berdampingan tanpa penanda kanonik: `opt_target_pesticide` 26 vs `pestisida_opt` 42; `pesticide_active_ingredients` 13 vs `pesticida_bahan_aktif` 13; `pesticides.active_ingredient` 9 vs `active_ingredients` 13; `commodities` teks vs `komoditas_opt` 24; `roles` 2 vs `users.role` string. Hasil rekomendasi dapat berbeda tergantung jalur lama/API generik. Dual-write `unit`/`measurement_unit_id` saat ini konsisten dan sengaja dipertahankan. | `[STATIC]` + `[RUNTIME-prior]` |
| DB-02 | WARNING | P1 | Status DB produksi belum terverifikasi; seluruh angka integritas berasal dari DB lokal/snapshot/harness `:memory:`. Restore produksi belum diuji dan tidak ada scheduled backup. | `[RUNTIME-prior]` |
| DB-03 | WARNING | P2 | `audit_logs` tidak memiliki index pada `action`, `model_type`, `model_id`, `created_at`. Query plan historis: `SCAN audit_logs` + `USE TEMP B-TREE FOR ORDER BY`; p95 naik ke 31,756 ms pada 2.700 log. `AuditController::index()` juga memanggil `resolveTarget()` per baris. | `[STATIC]` + `[RUNTIME-prior]` |
| DB-04 | WARNING | P2 | Query berulang konstan: dashboard 5 count query 2× per request; OPT save 2 query validasi region 4× per request. Pola full-scan potensial: `LOWER(code/name/symbol)`, `LIKE '%...%'`, `whereYear()/whereDate()`. Jumlahnya tidak tumbuh dengan ukuran data, jadi bukan N+1 data-size. | `[STATIC]` + `[RUNTIME-prior]` |
| DB-05 | WARNING | P3 | `StockRequestController.php:187` masih memakai `exists:pesticides,id` tanpa filter `is_active` (R-10). Dua log polimorfik invalid `audit_logs.id=109,110` dipertahankan sebagai bukti historis sesuai keputusan E7. | `[STATIC]` |

Catatan: tidak ada pelanggaran FK/orphan baru yang ditemukan secara statis. Angka 86/52/197/0 berasal dari verifikasi E4/E7 dan **belum dijalankan ulang** pada putaran ini.

---

### 4.4 Modul — `WARNING`

| ID | Status | Prioritas | Temuan | Jenis bukti |
|---|---|---|---|---|
| MOD-01 | WARNING | **P0** | Dua item sidebar adalah prototipe murni: **Pelaporan DPI** (`Index.tsx:102-106`) dan **Serangan OPT** (`Index.tsx:223-227`, `:276-285`). Tombol simpan hanya `setNotice(true)`; UI sendiri menyatakan data belum disimpan. Tidak ada endpoint tulis dan tidak ada test. Kartu Layanan Brigade mengarah ke halaman-halaman ini. | `[STATIC]` + `[RUNTIME-prior]` |
| MOD-02 | WARNING | P1 | Dokumentasi Kegiatan hanya mendukung create + monitoring; tidak ada rute edit/update/delete/detail/koreksi (`routes/web.php:173-181`). Tautan DPI baru ada di source, tidak dibuktikan test. | `[STATIC]` |
| MOD-03 | WARNING | P1 | Modul ISO sebagian masih governance debt: independensi verifier/analyst/approver belum ditegakkan (BP-05), audit internal mengizinkan quality management mengerjakan audit area sendiri (BP-06), amandemen LHU belum perlu approval ulang (I-13/BP-11), status dokumen bisa langsung `berlaku`, dan distribusi dokumen tidak dimodelkan. Validation reagent masih existence-only dan `iso_reagents` kosong pada snapshot. | `[STATIC]` + `[RUNTIME-prior]` |
| MOD-04 | WARNING | P2 | Banyak halaman berstatus partial coverage: Dasbor (angle tidak di-assert), Asisten AI, Log Aktivitas, Permohonan Stok, Referensi Pengendalian, Rekaman Pengujian index/show, Ketidaksesuaian endpoint, Peralatan master, Personil training, Laporan umum, Riwayat bantuan, notifikasi, appearance. | `[STATIC]` |

Status Modul secara umum **WARNING**, bukan FAIL, karena mayoritas alur utama memiliki test; FAIL diberikan pada kategori Integrasi karena dua temuan P0 bersifat lintas-modul.

---

### 4.5 Integrasi — `FAIL`

| ID | Status | Prioritas | Temuan | Jenis bukti |
|---|---|---|---|---|
| INT-01 | FAIL | **P0** | **LHU approval bypass.** Alur lengkap prepare→submit→approve→arsip memang sudah di-test (`IsoTestRequestWorkflowTest.php:1211-1339`, `:1385-1411`). Namun rute legacy `routes/web.php:404-406` → `IsoTestRequestController.php:1512-1549` masih aktif dan `IsoTestRequest::canIssueLhu()` (`Model:206-209`) mengizinkan penerbitan dari `STATUS_TESTED`/`STATUS_AWAITING_LHU`. Tidak ada test yang menyebut `issue-lhu`/`issueLhu()`. Risiko: LHU terbit tanpa `lhu_approved_by_personnel_id`. | `[STATIC]` |
| INT-02 | FAIL | **P0** | **Layanan Brigade → prototipe tanpa tulis.** Hub `BrigadeServices/Index.tsx:39,49,59,69,79,95,145` mengarahkan kartu ke DPI/Serangan OPT yang hanya notifikasi lokal. Ini menciptakan ilusi operasional dan potensi kehilangan data laporan. | `[STATIC]` |
| INT-03 | WARNING | P1 | Master Data generik vs modul: arbitrasi F-7/F-9/R-03 belum diputuskan; form pestisida generik tidak mengekspos semua field/relasi yang diterima API (R-22); jalur legacy memiliki validasi dan pengecekan hapus lebih sempit daripada API generik (R-23); dokumen lama menyebut 8 rute/4 endpoint/3 resource (R-24), aktual 9 rute untuk 9 resource. | `[STATIC]` + `[RUNTIME-prior]` |
| INT-04 | WARNING | P1 | Akses verifier DPI tidak konsisten: list/export memakai `!isAdmin()`, sedangkan years/create memakai `!isAdmin() && !canVerifyReports()` (`DpiReportController.php:93,108,369,487`). Verifier melihat form/tahun tetapi tidak melihat daftar/ekspor milik pengguna lain. | `[STATIC]` |
| INT-05 | WARNING | P1 | Jejak audit tidak seragam (`audit_logs`, `bast_histories`, `brigade_asset_events`, ledger), pembuatan OPT/DPI tidak diaudit, dan snapshot produksi praktis hanya satu actor dengan duplikat NIP. Mekanisme audit di-test, tetapi jumlah actor operasional tidak. | `[STATIC]` + `[RUNTIME-prior]` |
| INT-06 | WARNING | P2 | Banyak integrasi hanya terbukti di test, belum pada data operasional: QC, NCR, arsip rekaman, amandemen LHU, dokumen ISO, reagen, `work_units`, passkey kosong/near-empty pada snapshot. Test lulus membuktikan code path, bukan adopsi produksi. | `[RUNTIME-prior]` |

Integrasi alur utama yang **terverifikasi baik** `[RUNTIME-prior]`: OPT Recap/Pendataan Luas, Brigade request→verifikasi→distribusi→BAST→ledger, pengadaan→penerimaan→stok, aset→alert, master wilayah/komoditas/OPT/pestisida, dan user↔ISO personnel.

Disposisi F-1…F-10 tetap: **F-1/F-2/F-3/F-8 fixed & verified**; **F-4/F-5 accepted historical policy**; **F-6/F-7/F-9/F-10 masih open**.

---

### 4.6 Keamanan — `WARNING`

| ID | Status | Prioritas | Temuan | Jenis bukti |
|---|---|---|---|---|
| SEC-01 | WARNING | **P0** | Sama dengan INT-01: endpoint legacy memungkinkan penerbitan LHU tanpa persetujuan kepala laboratorium. Ini adalah temuan keamanan/authorization, bukan hanya governance. | `[STATIC]` |
| SEC-02 | WARNING | P1 | Admin bypass eksplisit di `EnsureRole`, `EnsureModuleAccess`, `EnsureIsoPersonnelPosition`. Beberapa keputusan otorisasi bersifat coarse (`module:reporting` untuk create OPT area). Perlu konfirmasi apakah ini memang kebijakan yang disetujui. | `[STATIC]` |
| SEC-03 | WARNING | P1 | Inkonsistensi akses verifier DPI (INT-04) dan kurangnya aturan independensi laboratorium (BP-05/BP-06). | `[STATIC]` |
| SEC-04 | WARNING | P2 | Query/filter tanpa validasi memungkinkan nilai master nonaktif dipaksa masuk hasil/jalur baca; sebagian diterima sebagai histori (F-4/F-5), tetapi perlu dikunci kebijakannya agar tidak ambigu. | `[STATIC]` + `[RUNTIME-prior]` |
| SEC-05 | WARNING | P3 | 2FA/passkey bersifat kondisional sesuai runtime flag; tabel passkey kosong pada snapshot; endpoint well-known tidak memiliki test fokus. | `[STATIC]` + `[RUNTIME-prior]` |

Tidak ada bukti kebocoran data, eskalasi privilege aktif, atau exploit berhasil pada putaran ini. Status WARNING mencerminkan celah desain/authorization yang belum dikonfirmasi dan belum diperbaiki.

---

### 4.7 Technical Debt — `WARNING`

| ID | Status | Prioritas | Temuan | Jenis bukti |
|---|---|---|---|---|
| TD-01 | WARNING | **P0** | Log historis: `laravel.log` 17.345 baris / **159 ERROR** (45 schema drift, 33 parse/fatal, 16 max-execution-time, 12 Vite manifest, 12 file PDF hilang, 11 class/method missing, 11 undefined variable, 5 DB integrity, 7 CLI option, 6 cast/import). Banyak line number sudah tidak cocok dengan source saat ini, jadi **wajib repro segar** sebelum menghapus/menyimpulkan sudah bersih. | `[LOG-historis]` + `[STATIC]` |
| TD-02 | WARNING | P1 | Duplikasi API surface: `masterService` (wrapper lama) dan `masterDataApiService` (JSON 9.8B/D) masih diekspor berdampingan. `masterDataApiService` aktif dipakai; `masterService` hanya definisi/barrel. Perlu canonical + penandaan deprecated. | `[STATIC]` |
| TD-03 | WARNING | P1 | Registrasi tidak konsisten: `Features::registration()` tidak aktif, tetapi `registerView()` masih ada, test skip, manifest route tidak mengekspor `register`, dan log browser lama mencatat missing export `register`. Perlu keputusan produk: aktifkan atau rapikan. | `[STATIC]` + `[LOG-historis]` |
| TD-04 | WARNING | P1 | Tooling ambigu: dua lockfile (`package-lock.json` + `pnpm-lock.yaml`), tidak ada field `packageManager`, script memakai `vp`, setup Composer memakai `npm install`, Vite diganti alias `@voidzero-dev/vite-plus-core`, `.npmrc ignore-scripts=true`. Dependency tanpa referensi first-party: `@radix-ui/react-navigation-menu`, `react-toggle`, `react-toggle-group`, `concurrently`, `@laravel/multiplex`, `laravel/chisel` (di `require`). | `[STATIC]` |
| TD-05 | WARNING | P2 | Kandidat contract-only/unreferenced: `useLocalStorage`, `usePrevious`, `useToggle`, `useSelection`, `useSorting`, `usePermission`, `useAuthApi`, `AREA_FIELD_NAMES`, `routePath`, `documentationService`, `galleryService`, `documentService`, `notificationService`, `dashboardService`, `fileService`, `apiSend`. Jangan dihapus sebelum validasi build + runtime. | `[STATIC]` |
| TD-06 | WARNING | P2 | Baseline lama masih merah: Pint, PHPStan (~1.199 findings pada laporan lama), `npm run check`; build sukses dengan warning fontaine. Artefak root `, $r[c], PHP_EOL; }` berisi teks parse error dari output shell yang tersesat — perlu konfirmasi sebelum dihapus. Shim dan `1bridage` bukan sampah (lihat FE-03). | `[STATIC]` + `[RUNTIME-prior]` |
| TD-07 | WARNING | P3 | Dokumen lama mengandung count/line number stale: 43 item sidebar (aktual 53), 205 halaman/104 shim (aktual 204/102), 46/46 migrasi (aktual 52/52), 84 tabel/185 FK (aktual 86/197), klaim Gallery/BrigadeServices/registrasi terintegrasi, klaim Unit Kerja/Satuan Pengukuran “belum tersedia”. | `[STATIC]` |

---

## 5. Rekomendasi — Diurutkan berdasarkan Dampak & Risiko

Semua rekomendasi di bawah **belum diterapkan** dan memerlukan persetujuan Anda.

### Prioritas P0 — sebelum fitur/optimasi lain

1. **Tutup bypass penerbitan LHU (INT-01/SEC-01).** Putuskan apakah endpoint legacy `issue-lhu` dinonaktifkan/diselaraskan dengan alur persetujuan, lalu seragamkan `canIssueLhu()` agar tidak menerima `STATUS_TESTED`. Tambahkan regression test yang menolak penerbitan tanpa `lhu_approved_by_personnel_id`. Risiko jika ditunda: dokumen laboratorium resmi terbit tanpa otorisasi kepala lab.
2. **Ambil keputusan produk untuk DPI & Serangan OPT (MOD-01/INT-02).** Pilih salah satu: (a) implementasikan endpoint tulis + validasi + audit + test, atau (b) sembunyikan/nonaktifkan item sidebar dan kartu BrigadeServices dengan label prototipe yang jelas. Risiko jika ditunda: pengguna mengira laporan tersimpan padahal hilang; ini risiko data operasional.
3. **Lakukan repro runtime segar untuk log historis (TD-01/FE-01).** Jalankan syntax check PHP, migrasi pada DB kosong `:memory:`, seluruh test PHP/JS, build produksi, dan smoke browser terautentikasi pada endpoint yang pernah error. Jangan hapus source atau lakukan migrasi destruktif hanya karena log lama. Risiko jika ditunda: perbaikan dilakukan pada masalah yang sudah tidak ada, sementara error aktif tetap tersembunyi.

### Prioritas P1 — fungsi utama & konsistensi

4. **Putuskan arbitrasi Master Data kanonik (DB-01/INT-03).** Tetapkan pemenang untuk pasangan lama/baru, selaraskan form generik dengan API (R-22), samakan validasi/penghapusan legacy vs generik (R-23), dan perbarui dokumentasi route/endpoint (R-24). Jangan merge otomatis data historis tanpa keputusan.
5. **Tambahkan penanganan error frontend global (FE-01/FE-02).** Pasang ErrorBoundary, `window.onerror`, `unhandledrejection`, dan handler error Inertia. Stabilkan array dependency hook, hentikan `undefined` silent pada `useLoading`, dan beri batas/eviction pada cache.
6. **Rapikan otorisasi & akses verifier (BE-04/SEC-02/SEC-03/INT-04).** Konfirmasi admin bypass sebagai kebijakan, seragamkan aturan akses DPI, dan tetapkan aturan independensi laboratorium (analyst≠verifier≠approver, head≠preparer, auditor≠objek audit).
7. **Tutup celah test rute kritis (BE-01/FE-05).** Prioritaskan `stock-requests`, notifikasi, assistant, `master-data/api/*`, procurement read/print, dan detail/download ISO. Tambahkan assert nilai dashboard, bukan hanya status akses.
8. **Selaraskan dokumentasi dan manifest route (BE-03/FE-04/TD-07).** Perbarui “4 endpoint JSON” menjadi 7 internal JSON + Inertia, perbaiki nama konseptual `route-map.ts` (terutama `master.api.regions`), line number, jumlah sidebar/halaman/migrasi/tabel/FK, dan status Gallery/registrasi/Unit Kerja/Satuan Pengukuran.
9. **Putuskan registrasi pengguna (TD-03).** Aktifkan registrasi dengan view + test + manifest, atau hapus `registerView()` dan rapikan skip test serta ekspektasi route manifest.

### Prioritas P2 — performa & kenyamanan signifikan

10. **Indeks dan query audit/dashboard (DB-03/DB-04).** Evaluasi index komposit `audit_logs(model_type, model_id, created_at, id)` dan `(action, created_at, id)`, batch/parse `resolveTarget()` per halaman, dan kurangi pengulangan count dashboard/OPT. Lakukan dengan pengukuran sebelum/sesudah, bukan perubahan struktur tanpa dasar.
11. **Rapikan tooling & dependency (TD-04/TD-06).** Pilih satu package manager + field `packageManager`, evaluasi alias Vite, verifikasi dependency tanpa referensi, tangani artefak root, dan tetapkan gate Pint/PHPStan/`npm run check` yang disepakati (baseline merah saat ini bukan gate yang disetujui).
12. **Perkuat kesiapan operasional (DB-02/INT-06).** Verifikasi DB produksi, jalankan restore drill, buat scheduled backup, dan kumpulkan bukti adopsi operasional untuk QC/NCR/reagen/dokumen ISO/passkey sebelum klaim production-ready.

### Prioritas P3 — penyempurnaan minor

13. **Validasi lalu tandai deprecated kode contract-only (TD-05/TD-02).** Jangan hapus langsung; lakukan setelah build + runtime membuktikan tidak dipakai.
14. **Rename `1bridage` secara atomik (FE-03).** Route + shim + navigasi + test bersamaan, bukan hapus shim massal.
15. **Tambah test fokus untuk appearance, passkey, notifikasi, assistance history, dan AI assistant (FE-05/SEC-05).**

---

## 6. Apa yang TIDAK Dilakukan pada Putaran Ini

- Tidak mengubah kode sumber, route, controller, model, view, konfigurasi, atau dependensi.
- Tidak menjalankan migrasi, seeder, DML, `db:wipe`, restore, atau perubahan schema.
- Tidak menghapus tabel, kolom, baris, file legacy, shim, atau kode yang tidak terpakai.
- Tidak mengubah dual-write `unit`/`measurement_unit_id`, kebijakan `M2`/`HA`, canonical `pestisida_opt`, atau keputusan historis E4–E7.
- Tidak mengubah data produksi; seluruh angka produksi tetap **belum terverifikasi**.
- Tidak melakukan perbaikan terhadap temuan P0/P1/P2/P3 di atas.

---

## 7. Penutup

Laporan ini adalah hasil audit-only putaran pertama TAHAP 9.9. Saya berhenti di sini dan **menunggu persetujuan Anda** sebelum melaksanakan perbaikan. Jika disetujui, saya sarankan memulai dari tiga rekomendasi P0 secara berurutan, dengan bukti test/regresi pada setiap langkah, tanpa menyentuh data produksi atau struktur legacy sebelum keputusan kanonik diambil.

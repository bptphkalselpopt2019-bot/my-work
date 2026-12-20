# TAHAP 9.10C — Performance Verification Report

**Tanggal verifikasi:** 2026-11-25, 21:30–22:01 +08:00  
**Lingkup:** Verifikasi akhir kondisi **sesudah** 9.10B.1–9.10B.5, dibandingkan dengan baseline 9.10A (kondisi setelah 9.9).  
**Sifat:** **VERIFICATION ONLY.** Tidak ada kode, migrasi, database bisnis, konfigurasi `.env`, fitur, permission, media original, atau optimasi tambahan yang diubah. Seluruh skrip pengukuran berada di `%TEMP%`. Satu-satunya artefak workspace yang ditulis adalah laporan ini dan regenerasi `public/build/**` oleh `npm run build` sesuai instruksi regression.  
**Status akhir:** **PASS WITH WARNINGS.**  
**STOP:** Laporan ini mengakhiri Tahap 9.10C. **9.11 tidak dimulai.**

---

## 1. Executive Summary

Verifikasi mengonfirmasi bahwa perbaikan struktural 9.10B.1–9.10B.5 **masih melekat dan tidak mengalami regresi fungsional**:

| Area | Bukti terverifikasi | Status |
|---|---|---|
| Query dashboard brigade | **28 query**, **1 duplikat** (baseline 63 / 34) | **PASS** |
| Log aktivitas | **13 query**, **0 duplikat**, 6 lookup `whereIn()` menggantikan 20 `find()` | **PASS** |
| Master data | **15 query**, **0 duplikat**, 9 agregat `SUM(CASE …)` menggantikan 36+1 query lama | **PASS** |
| Dokumentasi kegiatan | **18 query**, **2 duplikat**, 1 agregat stok `whereIn()+GROUP BY` menggantikan 9 `availableStock()` | **PASS** |
| N+1 / bottleneck lama | Tidak ditemukan pola lama pada keempat halaman tersebut; `/komoditas` 5 query / 0 duplikat, `/pestisida` 15 query / 0 duplikat dengan eager-load `whereIn()` | **PASS** |
| Media B.5 | 9 thumbnail JPEG valid; original tidak berubah; transfer gambar `/komoditas` 159.573 B dan `/pestisida` 9.210 B | **PASS** |
| Regresi otomatis | PHP 286 test / 284 lolos / 2 skipped / 2967 assertion; JS 46/46; TypeScript exit 0; build produksi exit 0 | **PASS** |
| Smoke & browser | 25/25 rute HTTP 200; admin/ISO/anon sesuai; Inertia navigation berhasil; halaman 404 tampil; console 0 error | **PASS** |
| Integritas data | `PRAGMA integrity_check=ok`, 0 foreign-key violation, seluruh counts bisnis identik dengan baseline | **PASS** |
| Latensi | Meningkat/menurun tidak konsisten antar-run; query turun tetapi waktu server lokal tidak dapat diklaim membaik secara universal | **WARNING** |
| Initial JS / bucket | Tidak ada penurunan aman; `manualChunks` tetap di-rollback; perubahan artefak CSS/manifest setelah rebuild dicatat | **WARNING** |
| PNG orphan 551.986 B | Masih ada, sengaja tidak dihapus tanpa persetujuan | **WARNING** |

**Kesimpulan ringkas:** optimasi **layak dipertahankan** dan sistem **layak masuk refinement 9.11 dengan warnings**, bukan dinyatakan "bersih tanpa catatan". Tidak ada regresi yang ditemukan, sehingga tidak ada perbaikan darurat yang dilakukan.

---

## 2. Baseline 9.10A dan Metode Verifikasi

### 2.1 Baseline yang dipakai

Baseline adalah angka 9.10A pada kondisi setelah 9.9, bukan angka yang diambil dari ingatan tanpa verifikasi:

| Halaman | 9.10A HTTP median | 9.10A Server median | 9.10A Query | 9.10A Duplikat | 9.10A HTML |
|---|---:|---:|---:|---:|---:|
| `/dashboard/brigade` | 0,3854 dtk | 160,5 ms | 63 | 34 | ~18,9 KB |
| `/log-aktivitas` | 0,4386 dtk | 122,5 ms | 27 | 14 | ~34,8 KB |
| `/master-database` | 0,292 dtk | 73,6 ms | 43 | 10 | ~18,9 KB |
| `/dokumentasi-kegiatan` | 0,475 dtk | 105,2 ms | 26 | 10 | ~23,8 KB |

Baseline tambahan setelah 9.10B.1–B.4 (fresh baseline masing-masing tahap) juga dipakai untuk mengecek apakah angka sesudah masih bertahan:

| Halaman | Fresh baseline B.x | Setelah optimasi B.x | Pooled B.x |
|---|---:|---:|---:|
| `/dashboard/brigade` | 63 query / 87,3 ms | 28 query | 74,2 ms |
| `/log-aktivitas` | 27 query / 130,3 ms | 13 query | 131,4 ms |
| `/master-database` | 43 query / 63,3 ms | 15 query | 65,4 ms |
| `/dokumentasi-kegiatan` | 26 query / 105,2 ms | 18 query | 86,0 ms |

Sumber: `TAHAP_9_10A_PERFORMANCE_AUDIT_REPORT.md`, `TAHAP_9_10B_1_BRIGADE_DASHBOARD_OPTIMIZATION_REPORT.md`, `TAHAP_9_10B_2_AUDIT_LOG_OPTIMIZATION_REPORT.md`, `TAHAP_9_10B_3_MASTER_DATA_OPTIMIZATION_REPORT.md`, `TAHAP_9_10B_4_DOCUMENTATION_ACTIVITY_OPTIMIZATION_REPORT.md`, `TAHAP_9_10B_5_FRONTEND_ASSETS_OPTIMIZATION_REPORT.md`.

### 2.2 Protokol pengukuran 9.10C

Protokol disamakan dengan 9.10A:

1. **HTTP timing:** 1 warm-up + 3 sampel per halaman via `curl.exe -k -s -o NUL -w '%{http_code},%{time_total},%{time_starttransfer},%{size_download}'`, cookie jar admin terpisah, tanpa konkurensi pada run final.
2. **Server time:** bootstrap Laravel CLI, `session.driver=array`, `cache.default=array`, dispatch `Illuminate\Http\Kernel`, 1 warm-up + 3 sampel. Terdapat dua putaran: `simbpt-910c-measure.php` mengaktifkan query log pada setiap dispatch (dipakai untuk jumlah query/duplikat), sedangkan `simbpt-910c-server.php` mematikan query log saat timing (dipakai sebagai angka utama). Keduanya memakai median 3 sampel setelah 1 warm-up.
3. **Query count & duplikat:** `DB::enableQueryLog()`, normalisasi SQL (angka/literal → placeholder), menghitung `queries`, `queries - pattern_unik`, dan pola `whereIn()`/`GROUP BY` yang menggantikan loop lama.
4. **Payload Inertia:** HTML `<script data-page="app">` di-parse; props dibandingkan dengan file `after2` dari laporan B.1–B.4 setelah `csrf_token` dihapus.
5. **Aset:** URL `/build/assets/...` diekstrak dari HTML yang dirender, di-request unik dengan `curl --compressed`, `size_download` dijumlahkan.
6. **Media:** endpoint gambar di-request dengan dan tanpa `?thumb=`; body divalidasi memakai `getimagesize()` dan `hash_file()`.
7. **Database:** `PRAGMA integrity_check`, `foreign_key_check`, `PRAGMA page_count/freelist_count`, `COUNT(*)` tabel bisnis.
8. **Production build:** `npm run build` dijalankan dua kali; kedua build exit 0 dan menghasilkan manifest identik.

### 2.3 Environment

| Item | Nilai |
|---|---|
| Host | `https://sim-bpt.test` (Herd lokal), bukan produksi |
| PHP | 8.4.27 |
| Laravel env | `APP_ENV=local`, `APP_DEBUG=true` |
| DB | SQLite, `database/database.sqlite` = 15.183.872 byte, 86 tabel |
| Tool profiling | Tidak ada Debugbar/Clockwork/Telescope/Pulse |
| Build | Vite/Vite-plus `vp build`, build produksi lokal |
| Akun uji | `admin@admin.com`, `iso-pelayanan-konsumen@admin.com`, kredensial seeder; hanya session yang tersentuh |
| Log sebelum/sesudah | 105 `local.ERROR` + 54 `testing.ERROR` = 159, tidak bertambah |
| Browser | 0 error/warning pada console preview |

### 2.4 Keterbatasan yang dinyatakan

- Tidak ada akses Browser Performance API / React Profiler melalui tool yang tersedia, sehingga **hydrate time, render React, re-render, dan Navigation Timing tidak diukur langsung**.
- `time_starttransfer` ≈ `time_total` pada semua sampel; tidak ada streaming yang terpisah. Karena itu laporan **memisahkan** server time (in-process), transfer payload (byte), dan HTTP total, tetapi **tidak mengklaim browser loading time**.
- Data lokal sangat kecil (tabel terbesar 72 baris; agregat SQLite 92% freelist), sehingga hasil ini bukan benchmark produksi.
- Dua putaran pengukuran server dijalankan: putaran dengan query log aktif (`measure.json`) dan putaran isolasi tanpa query log (`server.json`). Putaran pertama lebih lambat karena overhead logger; angka utama memakai putaran isolasi.

Bukti mentah: `%TEMP%\simbpt-910c-measure.json`, `...-server.json`, `...-http.csv`, `...-assets.csv`, `...-images.csv`, `...-<halaman>-patterns.txt`, `...-<halaman>-props.json`, `...-integrity.php` output, `...-db.txt`, `...-roles.csv`, `...-smoke.csv`, `...-php-tests.log`, `...-js-tests.log`, `...-tsc.log`, `...-build.log`, `...-build2.log`.

---

## 3. Hasil Verifikasi B.1–B.5

### 3.1 B.1 — `/dashboard/brigade`

Pola lama 12× pengadaan + 12× stok + 11× status sudah tidak ada. Yang terukur sekarang:

- 1× `GROUP BY strftime('%m', date)` untuk pengadaan.
- 1× `GROUP BY strftime('%m', date)` untuk transaksi stok.
- 1× `GROUP BY status` untuk permohonan.
- Total **28 query**, **1 duplikat** (duplikat tersisa adalah 2× `COUNT(bast_documents)` dengan filter berbeda yang secara normalisasi terlihat sama; bukan loop N+1).

Props Inertia identik dengan `simbpt-910b1-after2-props.json` setelah `csrf_token` dihapus. Statistik dashboard (`stats`, `alerts`, `charts`) tidak berubah.

### 3.2 B.2 — `/log-aktivitas`

- 20 lookup `find()` per 20 baris sudah hilang.
- Terdapat 6 query `whereIn()` per `model_type`: `users`, `iso_internal_audit_checklist_items`, `iso_internal_audits`, `iso_internal_audit_programs`, `iso_samples`, `iso_test_requests`, `iso_test_parameters` (total 6–7 tergantung pengelompokan; pola terverifikasi: 6 lookup target + 1 lookup user).
- Total **13 query**, **0 duplikat**.
- Props identik dengan `simbpt-910b2-after2-props.json`.

### 3.3 B.3 — `/master-database`

- 9 grup sumber daya masing-masing cukup 1 query agregat `COUNT(*) + SUM(CASE WHEN is_active …) + SUM(CASE WHEN created_at >= …)`.
- Total **15 query**, **0 duplikat**.
- Agregat lama 36+1 kini 9 query; penurunan ≈ **75,7%** dari 37 pola lama.
- Props identik dengan `simbpt-910b3-after2-props.json`; `masterStats.summary.total=106` sesuai jumlah 9 tabel sumber daya.

### 3.4 B.4 — `/dokumentasi-kegiatan`

- 9× `availableStock()` per produk sudah diganti 1 query:
  `SELECT pb.pesticide_id, COALESCE(SUM(...)) ... WHERE pb.pesticide_id IN (?,…,?) GROUP BY pb.pesticide_id`.
- Total **18 query**, **2 duplikat** (2× lookup `regions` dan 2× lookup `commodities` dengan `whereIn`, bukan per-baris N+1).
- Props identik dengan `simbpt-910b4-after2-props.json`.

### 3.5 B.5 — Frontend/assets & thumbnail

- `vite.config.ts` masih SHA-256 `5CF1B7BAAE7F7AAFB481D96F6011D5EA9E086D073CB3B938696789E564A90CC2` (identik dengan kondisi awal/rollback F-05).
- Chunk utama tidak berubah secara material:
  - `app-DyCWX7V3.js` — 277,36 kB raw / 79,47 kB gzip.
  - `hooks-bou62PiR.js` — 312,46 kB raw / 57,01 kB gzip.
  - `createLucideIcon-BlLMfp9t.js` — 360,75 kB raw / 112,43 kB gzip.
- 9 thumbnail JPEG valid, total 198.111 B di disk; original ke-9 file tidak disentuh.
- Transfer gambar: `/komoditas` 159.573 B (7 gambar), `/pestisida` 9.210 B (1 gambar).
- Atribut `loading="lazy"` + `decoding="async"` dari F-09 tetap ada pada gambar non-above-the-fold; gambar detail/form edit sengaja tetap eager.
- PNG orphan `UyC12TTDta8XXiwtu9Xr3C15zGXWJBnzEQfKQtwp.png` 551.986 B masih ada dan tidak direferensikan data.

---

## 4. Tabel Before / After

### 4.1 Query, duplikat, dan pola lama

| Halaman | Metrik | 9.10A | Setelah B.x (historis) | Terverifikasi 9.10C | Status |
|---|---|---:|---:|---:|---|
| `/dashboard/brigade` | Query | 63 | 28 | **28** | PASS |
|  | Duplikat | 34 | 1 | **1** | PASS |
|  | Loop monthly/status | 12+12+11 | 1+1+1 `GROUP BY` | **1+1+1** | PASS |
| `/log-aktivitas` | Query | 27 | 13 | **13** | PASS |
|  | Duplikat | 14 | 0 | **0** | PASS |
|  | Lookup target | 20× `find()` | 6× `whereIn()` | **6× `whereIn()`** | PASS |
| `/master-database` | Query | 43 | 15 | **15** | PASS |
|  | Duplikat | 10 | 0 | **0** | PASS |
|  | Agregat statistik | 36+1 | 9 | **9** | PASS |
| `/dokumentasi-kegiatan` | Query | 26 | 18 | **18** | PASS |
|  | Duplikat | 10 | 2 | **2** | PASS |
|  | Lookup stok | 9× `availableStock()` | 1× `whereIn()` | **1× `whereIn()`** | PASS |
| `/komoditas` | Query | tidak diukur 9.10A | — | **5**, 0 duplikat | PASS (tidak ada N+1) |
| `/pestisida` | Query | tidak diukur 9.10A | — | **15**, 0 duplikat | PASS (eager-load `whereIn`) |

### 4.2 Waktu server — dipisahkan dari transfer

Angka utama adalah **run isolasi** (`simbpt-910c-server.php`, 1 warm-up + 3 sampel, query log dimatikan saat timing). Kolom “Run awal” berasal dari `simbpt-910c-measure.json`, yang mengaktifkan query log pada **setiap** dispatch untuk menghitung query/duplikat sekaligus mengukur waktu; karena itu angkanya lebih lambat dan tidak dipakai sebagai angka utama.

| Halaman | 9.10A server | Run awal 9.10C (dengan query log) | Run isolasi 9.10C | Interpretasi |
|---|---:|---:|---:|---|
| `/dashboard/brigade` | 160,5 ms | 139,0 ms | **98,1 ms** | Membaik vs 9.10A; masih lebih lambat dari pooled B.1 74,2 ms |
| `/log-aktivitas` | 122,5 ms | 275,8 ms | **180,0 ms** | Tidak membaik; noise/overhead lokal dominan |
| `/dokumentasi-kegiatan` | 105,2 ms | 228,0 ms | **137,1 ms** | Tidak membaik; tidak diklaim lebih cepat |
| `/master-database` | 73,6 ms | 129,3 ms | **89,0 ms** | Tidak membaik; tidak diklaim lebih cepat |
| `/komoditas` | — | 109,7 ms | **74,1 ms** | Tanpa baseline 9.10A; 5 query, 0 duplikat |
| `/pestisida` | — | 362,4 ms | **282,5 ms** | Halaman paling berat; 15 query, 0 duplikat |

### 4.3 HTTP total dan payload — dipisahkan

Run isolasi, 1 warm-up + 3 sampel:

| Halaman | HTTP median | 9.10A HTTP | HTML (`size_download`) | Aset gzip unik | Gambar | Total transfer halaman |
|---|---:|---:|---:|---:|---:|---:|
| `/dashboard/brigade` | **0,3178 dtk** | 0,3854 | 18.898 B | 290.492 B | — | 309.390 B |
| `/log-aktivitas` | **0,3431 dtk** | 0,4386 | 34.818 B | 287.634 B | — | 322.452 B |
| `/dokumentasi-kegiatan` | **0,3728 dtk** | 0,475 | 23.757 B | 299.429 B | 0 B | 323.186 B |
| `/master-database` | **0,2804 dtk** | 0,292 | 18.919 B | 292.562 B | 0 B | 311.481 B |
| `/komoditas` | **0,1867 dtk** | — | 19.096 B | 287.416 B | 159.573 B | 466.085 B |
| `/pestisida` | **0,3647 dtk** | — | 34.233 B | 288.662 B | 9.210 B | 332.105 B |

Catatan: `size_download` pada tabel HTTP adalah **HTML respons tanpa `--compressed`**. Kolom “Aset gzip unik” dan “Gambar” memakai `--compressed` dan diukur terpisah. `time_starttransfer` ≈ `time_total`, sehingga tidak ada komponen streaming yang dapat dipisahkan.

**Browser loading time:** tidak tersedia. Tool preview hanya menyediakan konten, console, klik, dan navigasi; tidak ada evaluator JavaScript untuk `performance.getEntriesByType('navigation')`, React Profiler, atau resource timing. Maka perbandingan browser before/after **tidak dibuat**.

### 4.4 Aset, manifest, dan request count

| Halaman | Tag/aset unik sebelum B.5 | Tag/aset unik 9.10C | Transfer aset sebelum B.5 | Transfer aset 9.10C | Delta |
|---|---:|---:|---:|---:|---:|
| `/dashboard/brigade` | 26 | **26** | 290.462 B | 290.492 B | +30 B |
| `/log-aktivitas` | 21 | **21** | 287.605 B | 287.634 B | +29 B |
| `/dokumentasi-kegiatan` | 31 | **31** | 299.402 B | 299.429 B | +27 B |
| `/master-database` | 25 | **25** | 292.535 B | 292.562 B | +27 B |
| `/komoditas` | 25 | **25** | 287.379 B | 287.406 B | +27 B |
| `/pestisida` | 23 | **23** | 288.625 B | 288.652 B | +27 B |

Manifest: 300 entri, 300 file di `public/build/assets`, chunk `createLucideIcon-BlLMfp9t.js` hadir. Jumlah request gambar tidak berubah (7 di `/komoditas`, 1 di `/pestisida`).

---

## 5. Persentase Perubahan

| Metrik | Before → After | Perubahan |
|---|---:|---:|
| Query dashboard brigade | 63 → 28 | **−35 (−55,6%)** |
| Duplikat dashboard brigade | 34 → 1 | **−33 (−97,1%)** |
| Query log aktivitas | 27 → 13 | **−14 (−51,9%)** |
| Duplikat log aktivitas | 14 → 0 | **−100%** |
| Lookup target log | 20 `find()` → 6 `whereIn()` | **−14 eksekusi (−70%)** |
| Query master data | 43 → 15 | **−28 (−65,1%)** |
| Duplikat master data | 10 → 0 | **−100%** |
| Agregat master data | 37 pola lama → 9 | **−28 (−75,7%)** |
| Query dokumentasi | 26 → 18 | **−8 (−30,8%)** |
| Duplikat dokumentasi | 10 → 2 | **−8 (−80%)** |
| Lookup stok dokumentasi | 9 → 1 | **−8 (−88,9%)** |
| Transfer gambar `/komoditas` (B.5) | 465.387 → 159.573 B | **−305.814 B (−65,7%)** |
| Transfer gambar `/pestisida` (B.5) | 88.598 → 9.210 B | **−79.388 B (−89,6%)** |
| Total transfer `/komoditas` (B.5) | 752.766 → 446.979 B | **−305.787 B (−40,6%)** |
| Total transfer `/pestisida` (B.5) | 377.223 → 297.862 B | **−79.361 B (−21,0%)** |
| HTTP median isolasi vs 9.10A | dashboard 0,3854 → 0,3178 dtk | **−17,5%** |
| HTTP median isolasi vs 9.10A | log 0,4386 → 0,3431 dtk | **−21,8%** |
| HTTP median isolasi vs 9.10A | dokumentasi 0,475 → 0,3728 dtk | **−21,5%** |
| HTTP median isolasi vs 9.10A | master 0,292 → 0,2804 dtk | **−4,0%** |
| Server median isolasi vs 9.10A | dashboard 160,5 → 98,1 ms | **−38,9%** |
| Server median isolasi vs 9.10A | log 122,5 → 180,0 ms | **+46,9% (warning)** |
| Server median isolasi vs 9.10A | dokumentasi 105,2 → 137,1 ms | **+30,3% (warning)** |
| Server median isolasi vs 9.10A | master 73,6 → 89,0 ms | **+21,0% (warning)** |

**Interpretasi persentase:** penurunan query dan duplikat adalah efek deterministik dari perubahan kode dan terverifikasi ulang. Persentase waktu adalah observasi lokal yang volatile; hanya persentase HTTP isolasi yang kebetulan membaik, tetapi tidak dipakai sebagai bukti tunggal karena putaran awal menunjukkan angka berbeda. Klaim performa yang aman adalah **penurunan kompleksitas query dan byte transfer**, bukan "semua halaman lebih cepat X%".

---

## 6. Regression Test

| Pemeriksaan | Perintah / metode | Hasil |
|---|---|---|
| PHP test suite | `php artisan test --compact` | **286 test / 284 lolos / 2 skipped / 2967 assertion**, exit 0 |
| JS test suite | `npm test` | **8 file / 46/46 test lolos**, exit 0 |
| TypeScript | `npx tsc --noEmit` | exit 0, tanpa output |
| Production build | `npm run build` (2×) | exit 0; 48,08 dtk lalu 43,24 dtk; warning `fontaine` / `PLUGIN_TIMINGS` bawaan tetap ada |
| Build reproducibility | SHA-256 manifest | Run 2 identik: `86315483971D26C4F242715D3981F8AF4638611A7E82729F2748BF6DD2952D76` |
| Pint (target changed files) | `vendor/bin/pint --test <9 file>` | 8 file clean; `PesticideController.php` gagal, **temuan identik ada di backup pra-B.5** → bukan regresi |
| Pint (seluruh proyek) | `vendor/bin/pint --test` | Gagal pada banyak file lama yang tidak disentuh 9.10B/C; dicatat sebagai pre-existing, tidak diperbaiki |
| Fresh smoke | 25 rute publik/auth/modul/detail | **25/25 HTTP 200** |
| Role/admin | admin pada 7 halaman target | semua 200 |
| Role/anon | `/dashboard/brigade`, `/master-database` tanpa login | 302 → `/login` |
| Role/ISO | login → `/dashboard` 302 → `/iso-17025/permohonan-pengujian` 200 | E-01 tetap teratasi |
| Role/ISO | `/master-database`, `/log-aktivitas`, `/komoditas` | 403 sesuai pembatasan |
| Inertia navigation | klik sidebar `/komoditas` → `/log-aktivitas` di preview | Berhasil, konten berubah, console kosong |
| Error state | `/tidak-ada` | Halaman 404 “Halaman tidak ditemukan” tampil, console kosong |
| Loading state | Aset NProgress + Inertia modulepreload hadir di HTML | Tidak ada error; tidak ada pengukuran hydration |
| Konsol browser | Preview `/komoditas`, `/log-aktivitas`, `/tidak-ada` | 0 error/warning |
| Log backend | `laravel.log` | 105 local.ERROR + 54 testing.ERROR, tidak bertambah |
| `browser.log` | 2026-11-25 | 0 error |

Bukti: `%TEMP%\simbpt-910c-php-tests.log`, `...-js-tests.log`, `...-tsc.log`, `...-pint.log`, `...-pint-targeted.log`, `...-pint-backup-pesticide.log`, `...-build.log`, `...-build2.log`, `...-smoke.csv`, `...-roles.csv`.

---

## 7. Integritas Data dan Database

| Pemeriksaan | Hasil |
|---|---|
| `PRAGMA integrity_check` | **ok** |
| `PRAGMA foreign_key_check` | **0 violation** |
| Ukuran file DB | 15.183.872 B, identik dengan baseline |
| `page_count` / `freelist_count` | 3707 / 3416 (~92% freelist), sama dengan baseline 9.10A |
| `commodities` | 7 |
| `pesticides` | 9 |
| `pesticide_categories` | 11 |
| `active_ingredients` | 13 |
| `regions` | 31 |
| `users` | 11 |
| `work_units` | 0 |
| `measurement_units` | 11 |
| `opt_targets` | 13 |
| `audit_logs` | 72 |
| `activity_documentations` | 0 |
| Rekap master data | `summary.total=106`, `groups=9`, sesuai jumlah 9 tabel sumber daya |
| Props dashboard/master/doc/log | Identik byte-per-byte dengan file `after2` B.1–B.4 setelah `csrf_token` dihapus |
| Query agregat | Tidak ada query baru yang mengubah perhitungan; `SUM(CASE …)` terverifikasi menghasilkan props yang sama |
| Session | `sessions` = 23 pada akhir verifikasi akibat login HTTP selama pengujian; **sesi adalah efek samping normal request**, bukan perubahan data bisnis |
| Cache/jobs/queue | Tidak diubah oleh verifikasi; F-06/F-07/F-08 tetap tidak dilakukan |

Hash sumber yang diverifikasi masih sama dengan kondisi pasca-optimasi:

| File | SHA-256 |
|---|---|
| `vite.config.ts` | `5CF1B7BAAE7F7AAFB481D96F6011D5EA9E086D073CB3B938696789E564A90CC2` |
| `app/Http/Controllers/MasterData/DashboardController.php` | `732E23DE252458A0266CB90CA817BD66FF3227CA8BBE5B82FD23B44AF2C03B64` |
| `app/Http/Controllers/ActivityDocumentationController.php` | `46BEE383918CCC1934659CEEEF58BF4E23B6385CAD4B6169DFE8BE2C60748598` |
| `app/Services/StockLedger.php` | `AA0B2349FEB24FD31379660B972900E342AA60BB2E3F77641D30ED538283F7E1` |
| `tests/Feature/AvailablePesticideBalancesBatchTest.php` | `5AF37EECFD01C2724A032FBADD4E390AE785C446A0FD06812B4D1B45BF8AB619` |
| `app/Support/ImageThumbnail.php` | `2158E183BF5603D05AF32606B9391A35677DCAD5FF8AC584D1B61EDFD073444B` |
| `app/Http/Controllers/CommodityController.php` | `C29F2DB8BB9E12FB5C63E5E6101593CE0402966AC308824FD54A5FE6E630ECA9` |
| `app/Http/Controllers/PesticideController.php` | `7222081A0CFAE7E457F4B24BF3CD341D1FB05DE1475EF57DD0FAE0528C8BB1F7` |

### 7.1 Validitas thumbnail dan integritas original

| Pemeriksaan | Hasil |
|---|---|
| Jumlah file original | 9 (8 JPEG + 1 PNG), semuanya `getimagesize()` valid |
| Jumlah thumbnail | 9, semuanya `image/jpeg` valid |
| Total thumbnail di disk | 198.111 B |
| Dimensi thumbnail | 320×320, 320×213, 320×223, 320×180, 320×241, 180×320, 360×640 |
| Header thumbnail | `200`, `Content-Type: image/jpeg`, `Cache-Control: immutable, max-age=86400, private` |
| Endpoint original tanpa `?thumb` | Masih menyajikan byte identik dengan file disk (diverifikasi SHA-256 untuk pestisida 5 dan komoditas 3) |
| Cache thumbnail | 9 file derivatif sudah ada di `storage/app/public/derived/thumbs`; request berikutnya tidak membuat entri baru |
| PNG orphan | Ada, 551.986 B, 447×447, SHA-256 `4457CCE0ACE3A93DDA8C9B5DC1BC741BDC28B83DF2BEF6EF6F5644E33A82255A` |

Contoh bukti hash endpoint vs disk:

- `pestisida/5/foto` body `5C2B237B…4024D6` = disk `5C2B237B…4024D6`.
- `komoditas/3/gambar` body `9B0E7941…C85EDD` = disk `9B0E7941…C85EDD`.
- Thumbnail `?thumb=320` komoditas 3: 25.176 B, 320×213, `E7423D2E…C37397`.
- Thumbnail `?thumb=320` pestisida 5: 9.210 B, 180×320, `2791032D…F49DC621EF56C29CC3F9D7B`.
- Thumbnail `?thumb=640` pestisida 5: 29.328 B, 360×640, `474BC560…290D5D5`.

---

## 8. Warning yang Tetap Dicatat (Tidak Diperbaiki)

| ID | Warning | Bukti / alasan | Tindakan 9.10C |
|---|---|---|---|
| W-C1 | Latensi server tidak konsisten membaik | Log/doc/master isolasi 180/137,1/89,0 ms lebih lambat dari 9.10A; pooled B.x juga lebih rendah. Query turun tetapi overhead lokal dominan. | Dicatat; tidak klaim "lebih cepat" secara universal |
| W-C2 | Browser loading time tidak terukur | Tidak ada Browser Performance API / React Profiler pada tool; `time_starttransfer ≈ time_total`. | Pemisahan metrik dilakukan; browser time dinyatakan N/A |
| W-C3 | Initial JS tidak turun | `app` 79,47 kB gzip + `hooks` 57,01 kB gzip + `createLucideIcon` 112,43 kB gzip tetap dimuat di semua halaman. Lazy layout butuh perubahan arsitektur Inertia/`Suspense`. | Tidak diubah |
| W-C4 | `manualChunks` tidak diulang | Eksperimen lama menaikkan payload +32–35 kB (vendor penuh), +0,1–2,2 kB (react-only), +2,4–5,3 kB (icons-only). Rollback bersih. | Tidak diulang |
| W-C5 | PNG orphan 551.986 B | `commodities/UyC12…png` tidak direferensikan DB/manapun. Penghapusan butuh persetujuan media original. | Tidak dihapus |
| W-C6 | Artefak build berubah setelah rebuild | Sebelum verifikasi CSS `app-gIFQW-Zl.css`, manifest `E2AD8A5C…`; setelah 2× build CSS `app-C_S7-7xV.css`, manifest `86315483…`. Source hashes tidak berubah; 2 build terakhir identik. Per-page transfer naik **+27–30 B** (≈0,01%). | Dicatat sebagai artefak build drift, bukan regresi fungsi |
| W-C7 | Pint seluruh proyek gagal | Banyak file lama di luar cakupan 9.10B/C memiliki pelanggaran style. `PesticideController.php` juga gagal, namun backup pra-B.5 menunjukkan temuan yang sama persis. | Tidak diformat; verification-only |
| W-C8 | Bottleneck tersisa | `/pestisida` 282,5 ms / 15 query, `/log-aktivitas` 180,0 ms / 13 query, `/dokumentasi-kegiatan` 137,1 ms / 18 query. `audit_logs` dan `app_notifications` tetap tanpa indeks (F-06). | Tidak dioptimasi lanjutan |
| W-C9 | Cache aplikasi belum dipakai | `CACHE_STORE=database` tetapi 0 pemakaian `Cache::` di `app/`; F-07 tetap terbuka. `.env` lokal tidak diubah sesuai F-10. | Tidak diubah |
| W-C10 | VACUUM tidak dilakukan | 3416/3707 halaman SQLite kosong (~92%); F-08 butuh maintenance window dan persetujuan. | Tidak dilakukan |
| W-C11 | F-09 lazy loading manfaat browser belum terukur langsung | Perubahan hanya atribut `loading`/`decoding`; penghematan request aktual bergantung posisi gambar di viewport. Tidak ada browser resource timing. | Dipertahankan, tidak diklaim sebagai percepatan |
| W-C12 | W-01–W-04 P0.3 tetap terbuka | Di luar lingkup 9.10C; E-01 sudah teratasi dan terverifikasi ulang. E7 tetap `COMPLETED WITH WARNINGS`. | Tidak dibuka kembali |

---

## 9. Regresi

**Tidak ada regresi fungsional yang ditemukan pada verifikasi ini.**

Bukti ringkas:

- Semua 25 rute smoke merespons 200.
- Props Inertia keempat halaman yang dioptimasi identik dengan hasil pasca-optimasi B.1–B.4.
- Dashboard statistics, master statistics, dan tabel log menampilkan angka/konten yang sama (72 log, 106 total master resources, 7 komoditas, 9 pestisida).
- Navigasi Inertia antarhalaman berhasil tanpa console error.
- Role admin, ISO, dan anonim sesuai ekspektasi; E-01 tidak kambuh.
- PHP/JS/TypeScript/build lolos.
- Log backend dan browser tidak bertambah.
- Tidak ada query agregat baru yang mengubah perhitungan; perubahan query hanya mengganti bentuk eksekusi, bukan hasil.

Temuan yang **bukan regresi** tetapi tetap dicatat: kegagalan Pint pada file lama, drift hash artefak build, dan variasi latensi lokal. Sesuai instruksi, temuan tersebut **tidak diperbaiki** dalam tahap ini.

---

## 10. Kesimpulan — PASS / WARNING / FAIL

| Dimensi | Keputusan |
|---|---|
| Keberhasilan optimasi 9.10B.1–9.10B.5 | **PASS** |
| Akurasi data & query equivalence | **PASS** |
| Regression functional & otorisasi | **PASS** |
| Integritas DB & media | **PASS** |
| Build, test, TS, smoke, console, log | **PASS** |
| Perbaikan latency universal | **WARNING** |
| Initial JS & arsitektur frontend | **WARNING** |
| Item terbuka P0.3/F-06/F-07/F-08/orphan PNG | **WARNING** |
| Status akhir Tahap 9.10C | **PASS WITH WARNINGS** |
| Regresi yang mengharuskan STOP-perbaikan | **TIDAK ADA** |

Dengan demikian Tahap 9.10C dinyatakan **PASS WITH WARNINGS**, bukan `FAIL`, dan bukan `PASS bersih`. Semua optimasi dipertahankan apa adanya. Verifikasi selesai; saya **berhenti di sini**.

---

## 11. Rekomendasi Kelayakan Tahap 9.11

**Kelayakan: GO WITH WARNINGS.**

1. **Lanjutkan ke 9.11 refinement** karena tidak ada regresi fungsional, data tetap akurat, dan perbaikan query/transfer terverifikasi.
2. **Jangan menjadikan angka latency lokal sebagai KPI tunggal.** Pakai jumlah query, duplikat, `EXPLAIN QUERY PLAN`, dan byte transfer sebagai bukti utama; latency hanya sebagai sinyal pada staging dengan data representatif.
3. **Pertahankan semua perubahan 9.10B.1–B.5.** Jangan mengulang `manualChunks`, jangan menghapus thumbnail helper, jangan mengubah gambar detail menjadi lazy tanpa persetujuan desain.
4. **Bawa warning W-C1–W-C12 ke register 9.11** sebagai backlog terpisah; jangan diselesaikan diam-diam dalam refinement performa lain.
5. **Untuk klaim produksi:** siapkan staging dengan data sebesar produksi, `APP_DEBUG=false`, driver session/cache yang sesuai, lalu ukur ulang dengan protokol 9.10A termasuk session/cache/query. F-06 (indeks), F-07 (cache aplikasi), F-08 (VACUUM), dan F-10 (konfigurasi produksi) baru boleh dievaluasi setelah itu.
6. **Untuk frontend:** jika 9.11 memerlukan instrumentasi browser, tambahkan dulu akses Performance API/Resource Timing di lingkungan uji; jangan menyimpulkan hydration/re-render dari HTTP median.
7. **PNG orphan** memerlukan keputusan eksplisit pemilik media sebelum dihapus; statusnya tetap warning.
8. **Dokumentasi build drift:** simpan manifest/build hash sebagai baseline baru (`86315483971D26C4F242715D3981F8AF4638611A7E82729F2748BF6DD2952D76`) untuk perbandingan 9.11, dan selidiki penyebabnya bila diperlukan—tetapi jangan mengubah source hanya untuk mengejar hash lama.

**STOP 9.10C:** tidak ada pekerjaan 9.11 yang dijalankan pada laporan ini.

# P0.3 — Fresh Smoke Test: Report

**Tanggal:** 2026-11-25  
**Waktu baseline:** 17:48:31 +08:00 (09:48 UTC)  
**Lingkup:** Smoke test baru untuk publik, login/logout, halaman auth, peran, API utama, CRUD modul utama, penerbitan LHU, integrasi modul, serta error frontend/backend.  
**Status akhir P0.3:** **PASS sebagai eksekusi smoke test — TIDAK dinyatakan bersih.** Ditemukan **1 error aktif yang direproduksi** dan **4 warning aktif**.  
**Perubahan kode:** **TIDAK ADA.** P0.3 murni pengujian; temuan belum diremediasi menunggu evaluasi Anda.

---

## 1. Metode dan Baseline Bukti — `PASS`

| Item | Nilai |
|---|---|
| Sesi uji | Session HTTP terpisah via `curl -k` dengan cookie jar; browser terautentikasi tetap memakai sesi admin yang sudah ada. Tidak ada data yang ditulis. |
| Kredensial uji | Diambil dari `database/seeders/DatabaseSeeder.php` dan `IsoDemoSeeder.php`: `admin@admin.com / 123456`, `iso-pelayanan-konsumen@admin.com / 123456`. |
| `storage/logs/laravel.log` sebelum | 3.300.596 byte · 17.345 baris · **159 ERROR** · **0 WARNING** · entri terakhir `2026-11-25 04:03:01` UTC. |
| `storage/logs/laravel.log` sesudah | **Identik persis**: 3.300.596 byte · 17.345 baris · 159 ERROR · 0 WARNING · tidak ada entri baru. |
| `storage/logs/browser.log` sesudah | Entri terakhir `2026-11-25 08:07:30` UTC berupa `DEBUG` Herd Studio. **0 entri ERROR bertanggal 2026-11-25.** 251 entri ERROR lain berasal dari 2023-11-23/24. |
| Console browser | “No console output captured” pada seluruh halaman yang dikunjungi (7 halaman). |
| Log bukti | `$env:TEMP\simbpt-p03-http-auth.log`, `...-http-anon-inertia.log`, `...-http-inertia-final.log`, `...-authflow.log`, `...-petugas.log`, `...-petugas-verified.log`, `...-petugas-allowed.log`, `...-final-php.log`, `...-final-js.log`. |

---

## 2. Cakupan Smoke dan Status — `PASS / WARNING / NOT APPLICABLE`

| Area | Bukti baru | Status |
|---|---|---|
| Halaman publik | `/` → 200; `/login` → 200; `/forgot-password` → 200; `/email/verify` → 302 `/login`; `/register` → 404; `/reset-password` → 405; `/two-factor-challenge` → 302 `/login` (sesuai konfigurasi Fortify) | **PASS** (`404/405` = by design, `NOT APPLICABLE` sebagai error) |
| Login admin | Password salah → 302 `/login`; password benar → 302 `/dashboard`; `/dashboard` → 200 | **PASS** |
| Logout admin | POST `/logout` → 302 `/`; `/dashboard` setelah logout → 302 `/login` | **PASS** |
| Login petugas terverifikasi | `iso-pelayanan-konsumen@admin.com` → 302 `/dashboard`; sesi terbentuk; logout → 302 `/login` | **PASS** |
| Peran / otorisasi | Admin: 25/25 halaman yang benar → 200. Petugas ISO: `/master-database`, `/iso-17025`, `/pengguna`, `/layanan-brigade`, `/rekapitulasi-opt`, `/laporan-periode`, `/pelaporan-dpi`, `/serangan-opt` → **403** dengan halaman “Akses ditolak”. JS test: Master Data tersembunyi untuk petugas. | **PASS untuk pembatasan**, **FAIL untuk landing page** (lihat E-01) |
| API utama (Inertia JSON) | 8 endpoint (`/dashboard`, `/layanan-brigade`, `/rekapitulasi-opt`, `/rekapitulasi-dpi/banjir`, `/iso-17025/permohonan-pengujian`, `/master-database`, `/pelaporan-dpi`, `/serangan-opt`) → **200** dengan header `X-Inertia-Version` yang benar | **PASS** |
| CRUD modul utama | Tidak ada write manual dilakukan untuk menjaga data. Write path dibuktikan oleh suite PHP segar: **281 test / 279 lolos / 2 skipped / 2955 assertion**, termasuk CRUD Brigade, ISO, Master Data, OPT/DPI, dan verifikasi. Halaman index/create/edit dirender 200. | **PASS via automated tests**; write browser `NOT APPLICABLE` |
| Penerbitan LHU | POST legacy `/iso-17025/permohonan-pengujian/1/lhu` → **404**. Browser detail PU/2026/XI/0001 menampilkan kartu **“LHU Historis”** dan **tidak** menampilkan “Terbitkan LHU (Alur Singkat)”. Alur approve diuji 38/38 pada P0.1. | **PASS** |
| Integrasi modul | `/rekapitulasi-opt` menampilkan 2 baris data nyata; `/master-database` menampilkan 106 entri dari 9 kelompok; halaman detail ISO menampilkan sampel, rekaman uji, LHU, dan riwayat 6 aktivitas. | **PASS** |
| Error frontend | 7 halaman browser: console bersih; `browser.log` tidak ada ERROR hari ini. | **PASS** |
| Error backend | `laravel.log` tidak bertambah selama smoke. | **PASS** |
| Inspeksi visual screenshot | Model ini tidak dapat menerima input gambar; bukti DOM/teks dan console digunakan. | **NOT APPLICABLE** |

Catatan probe: 409 pada percobaan X-Inertia tanpa `X-Inertia-Version` dan 404 pada `/iso-17025/personel` (salah ketik; path benar `/iso-17025/personil` → 200) adalah **kesalahan konfigurasi probe**, bukan error aplikasi.

---

## 3. Error Aktif — DIREPRODUKSI

### E-01 — Landing page petugas ISO berujung 403 — `FAIL` (P1)

| Field | Nilai |
|---|---|
| Gejala | Pengguna petugas dengan `access_modules = ["iso"]` dan email terverifikasi berhasil login → `/dashboard` → redirect 302 ke `/permohonan` → **403 “Akses ditolak”**. |
| Bukti baru | `LOGIN_PETUGAS_VERIFIED=302 https://sim-bpt.test/dashboard`; `PETUGAS2 /dashboard 302 https://sim-bpt.test/permohonan`; `PETUGAS2 /permohonan` tidak termasuk dalam daftar 200; probe lanjutan `PETUGAS_OK /permohonan 403`; cuplikan halaman: `Akses ditolak — SIM-BPT`. |
| Akar masalah (kode) | `app/Http\Controllers\DashboardController.php:35-37` melakukan `redirect()->route('requests.index')` untuk **semua** petugas. Rute `requests.index` berada di grup `Route::middleware('module:brigade,reporting')` (`routes/web.php:716,722`). `app/Models/User.php:75-78` membatasi akses pada `access_modules`, sehingga petugas ISO ditolak. |
| Dampak | Petugas ISO mendapat halaman 403 setelah login, bukan halaman kerja. |
| Status | **ERROR AKTIF, DIREPRODUKSI.** Belum diremediasi — P0.3 hanya smoke test dan perbaikan memerlukan keputusan Anda. |

---

## 4. Warning Aktif — DIREPRODUKSI

| ID | Warning | Bukti | Status |
|---|---|---|---|
| W-01 | `php artisan route:list --except-vendor --json` tidak menampilkan 6 rute Inertia buatan aplikasi, termasuk `/pelaporan-dpi` dan `/serangan-opt` (BE-05). Filter kedua path menghasilkan 0 baris; source `routes/web.php:170-172,705-708` dipakai sebagai acuan. | Log `...-http-auth.log` + inspeksi source | **WARNING AKTIF, DIREPRODUKSI (P2)** |
| W-02 | Master Data: Unit Kerja **0 aktif** dan “belum operasional”; halaman sendiri menyatakan data lama memakai teks historis dan transaksi baru bertahap. Ini lanjutan dual-write `unit`/`measurement_unit_id`, `pestisida_opt`, dan log historis invalid dari E7. | DOM `/master-database` + laporan E7/R-01–R-24 | **WARNING AKTIF, DIREPRODUKSI (P2)** |
| W-03 | Rute prototipe `/pelaporan-dpi` dan `/serangan-opt` tetap dapat dibuka langsung (200) meski UI menampilkan “Belum tersedia”; kartu “Pelaporan POPT” di Dasbor masih mengarah ke `/pelaporan-dpi`. | HTTP 200 + DOM | **WARNING AKTIF, DIREPRODUKSI (P2)** |
| W-04 | Akun demo `demopetugas@admin.com` / `demobrigade@admin.com` belum terverifikasi (login sukses, semua halaman → `/email/verify`); akun `petugas@admin.com` dari seeder tidak ada di basis data lokal. Role smoke untuk petugas brigade/reporting tidak dapat dijalankan tanpa mengubah data. | Hasil login probe + query SQLite read-only | **WARNING AKTIF (kondisi data), DIREPRODUKSI (P3)** |

---

## 5. Error Historis — TIDAK DIREPRODUKSI

| Sumber | Contoh | Status |
|---|---|---|
| `laravel.log` — 159 entri ERROR, terakhir `2026-11-25 04:03:01` UTC | `Undefined array key "kode_kabupaten"`, `Maximum execution time of 30 seconds exceeded`, berkas PDF tidak ditemukan, `no such column: unit`, FK `measurement_unit_id` saat `drop column`, `pesticides_count()` undefined, `work_units.code` duplicate, `stream_filter_remove()`, `--compact option does not exist` | **ERROR HISTORIS; tidak direproduksi pada smoke ini.** File log tidak berubah satu byte pun. |
| `browser.log` — 251 entri ERROR, terakhir `2026-11-24 00:24:29` UTC | Hydration mismatch, `Invalid hook call`, `Cannot read properties of null (useState/useMemoCache)`, `[vite] failed to connect to websocket`, `[vite] failed to reload file-upload.tsx` | **ERROR HISTORIS; tidak direproduksi.** Tidak ada ERROR bertanggal 2026-11-25. |
| Temuan audit lama G-01/G-02 (ilusi penyimpanan DPI/Serangan OPT) | Form dan tombol “Simpan” | **Tidak direproduksi** — P0.2 menghilangkannya dari DOM; halaman kini “Belum tersedia”. |
| Temuan audit lama SEC-01 (LHU bypass) | POST legacy `issue-lhu` | **Tidak direproduksi** — POST langsung → 404. |

**Pernyataan eksplisit:** sistem **tidak dinyatakan bersih** hanya karena entri historis tidak muncul. Satu error aktif (E-01) dan empat warning aktif (W-01–W-04) tetap tercatat dan terbuka.

---

## 6. Error Belum Direproduksi / `NOT APPLICABLE`

| Item | Alasan | Status |
|---|---|---|
| Write CRUD dan penerbitan LHU lewat browser | Sengaja tidak dijalankan: akan mengubah data nyata. Write path dicakup oleh 281 test PHP segar dan 38 test LHU P0.1. | **NOT APPLICABLE** |
| Role petugas brigade/reporting di browser | Akun terverifikasi dengan modul tersebut tidak tersedia di data lokal (W-04); pembatasan peran tetap dibuktikan via 403 admin-side dan test JS navigasi. | **NOT APPLICABLE / belum direproduksi** |
| Error SSR/hydration historis | Tidak ada SSR aktif pada rute yang di-smoke; konsol bersih. | **belum direproduksi** |
| Visual screenshot pasca-build | Keterbatasan input gambar model ini. | **NOT APPLICABLE** |

---

## 7. Pengujian Pendukung dan Bukti — `PASS`

| Pengujian | Sebelum | Sesudah | Status |
|---|---|---|---|
| `php artisan test --compact` | 281 test / 279 lolos / 2 skipped / 2955 assertion (P0.2, 16:00) | **281 / 279 / 2 / 2955 assertion** (18:0x, log `simbpt-p03-final-php.log`) | PASS |
| `npx vp test run` | 8 file / 46/46 (P0.2, 16:06) | **8 file / 46/46** (18:05:58, log `simbpt-p03-final-js.log`) | PASS |
| `npx tsc --noEmit` / `npm run build` | Exit 0 / exit 0 (P0.2) | Tidak diulang — tidak ada perubahan kode pada P0.3 | PASS (berlaku) |
| `laravel.log` sebelum/sesudah | 159 ERROR, 3.300.596 byte | **159 ERROR, 3.300.596 byte** | PASS |
| `browser.log` hari ini | 0 ERROR | **0 ERROR** | PASS |

Tidak ada file workspace yang diubah pada P0.3. Satu-satunya file baru adalah laporan ini; skrip pembantu dan cookie jar berada di folder temp.

---

## 8. Risiko dan Tindak Lanjut — `WARNING`

1. **E-01 perlu keputusan perbaikan.** opsi minimal: arahkan petugas ke rute yang diizinkan oleh `access_modules` (mis. ISO untuk petugas ISO, `/permohonan` hanya untuk brigade/reporting), atau beri fallback ke halaman 403 yang ramah dengan tautan modul yang tersedia. Belum dikerjakan tanpa persetujuan.
2. **W-01–W-04 tetap terbuka** dan tidak ditutup oleh smoke test.
3. **Smoke test tidak mencakup write produksi.** Tidak ada deployment, migrasi, DML, atau perubahan konfigurasi produksi.
4. **Status produksi belum diverifikasi** — seluruh bukti berasal dari lingkungan lokal `sim-bpt.test`.

---

## Kesimpulan

**P0.3: PASS sebagai smoke test, dengan temuan terbuka.** Seluruh area yang diminta telah dijalankan dengan bukti baru: publik, auth, login/logout, peran, 8 endpoint API utama, 25 halaman modul, alur LHU (legacy 404 + kartu historis tampil), integrasi modul, dan log frontend/backend. Tidak ada error backend/frontend baru yang tercatat. Namun, ditemukan **1 error aktif yang direproduksi (E-01: petugas ISO landing ke 403)** dan **4 warning aktif**. Sistem **tidak dinyatakan bersih**; temuan historis hanya dinyatakan “tidak direproduksi pada rentang pengujian ini”.

Ketiga temuan P0 dari TAHAP 9.9 kini telah diselesaikan/dievaluasi: **P0.1 PASS**, **P0.2 PASS**, **P0.3 PASS dengan temuan terbuka**. Saya berhenti di sini menunggu evaluasi Anda.

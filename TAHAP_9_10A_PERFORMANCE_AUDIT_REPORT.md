# TAHAP 9.10A — Performance Audit Report

**Tanggal audit:** 2026-11-25, mulai 18:35:33 +08:00  
**Lingkup:** Audit performa aktual kondisi sistem setelah Tahap 9.9 (P0.1, P0.2, P0.3, remediasi E-01).  
**Sifat:** **AUDIT SAJA.** Tidak ada kode, database, migrasi, konfigurasi, file, atau fitur yang diubah. Tidak ada optimasi yang diimplementasikan.  
**Status akhir:** **PASS sebagai audit; 0 temuan P0, 2 P1, 5 P2, 3 P3.**

---

## 1. Executive Summary

Pengukuran aktual menunjukkan sistem **tidak mengalami kegagalan operasional**: seluruh 19 halaman yang diuji merespons HTTP 200, tidak ada error backend/frontend baru, dan `laravel.log`/`browser.log` tidak bertambah selama audit.

Namun, terdapat dua bottleneck **terbukti** pada sisi server:

- **`/dashboard/brigade`**: **63 query** per permintaan, **34 di antaranya pola duplikat**. 35 query berasal dari loop 12 bulan pengadaan, 12 bulan pengeluaran stok, dan 11 status permohonan. Waktu server dalam proses: median **160,5 ms** (tertinggi dari semua halaman yang diukur).
- **`/log-aktivitas`**: **27 query** untuk 20 baris log, dengan **20 query `find()` per baris** (`AuditController.php:88`, N+1 polymorphic target). Waktu server median **122,5 ms**.

Bottleneck penting lainnya: `/master-database` 43 query (9 grup × 4 `COUNT`), `/dokumentasi-kegiatan` 26 query (9× perhitungan stok per produk), dan payload awal frontend yang **konstan 286–299 KB gzip** di semua halaman, didominasi chunk `createLucideIcon` (112 KB gzip) dan `app.js` (79 KB gzip).

Berdasarkan data lokal yang sangat kecil (tabel terbesar hanya **72 baris**), angka absolut masih rendah; temuan P1/P2 terutama merupakan **risiko skalabilitas yang terukur dari jumlah query**, bukan gangguan operasional saat ini. Tidak ada angka estimasi produksi yang dibuat.

---

## 2. Kondisi Environment Pengujian

| Item | Nilai aktual |
|---|---|
| Waktu audit | 2026-11-25 18:35:33 +08:00 sampai ~18:5x +08:00 |
| Host | `https://sim-bpt.test` (Herd, lokal), bukan produksi |
| PHP | 8.4.27 (CLI, NTS, Windows) |
| Laravel env | `APP_ENV=local`, `APP_DEBUG=true` |
| Database | SQLite, `database/database.sqlite` = **15.183.872 byte**, 86 tabel |
| Session / Cache / Queue | `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database` |
| Tool profiling | Tidak ada Debugbar/Clockwork/Telescope/Pulse yang terpasang |
| Akun pengukuran | `admin@admin.com` (admin), sesi HTTP terpisah; tidak ada write data sengaja |
| Log sebelum/sesudah | `laravel.log` 3.300.596 byte / 17.345 baris / **159 ERROR historis**, tidak berubah; `browser.log` **0 ERROR tanggal 2026-11-25** |
| Perubahan workspace | **Nol** (seluruh skrip pengukuran berada di `%TEMP%`) |

---

## 3. Metode Pengukuran

1. **HTTP timing (curl):** 1 warm-up + 3 sampel berurutan per halaman, cookie jar admin terpisah, `-w '%{http_code},%{time_total},%{time_starttransfer},%{size_download}'`, `--max-time 30`, tanpa konkurensi. `time_starttransfer` ≈ `time_total` sehingga tidak ada streaming yang terukur.
2. **Inertia XHR:** header `X-Inertia: true`, `X-Requested-With`, `X-Inertia-Version: da4f2e6331e12e109bca3833d8177d5e`, 1 warm-up + 3 sampel; mengukur biaya perpindahan halaman sisi klien tanpa HTML/asset.
3. **Query count (in-process):** bootstrap Laravel, `DB::enableQueryLog()`, dispatch `Illuminate\Http\Kernel` untuk GET, 1 warm-up + 3 putaran, normalisasi SQL (angka/literal → placeholder) untuk menghitung pola duplikat, `memory_get_usage(true)`/`memory_get_peak_usage(true)`. **Driver session/cache diset `array` di dalam proses** agar audit tetap read-only — karenanya jumlah query di sini **tidak termasuk** baca/tulis tabel `sessions` dan `cache` pada request HTTP nyata.
4. **Database:** `PRAGMA page_count/freelist_count/journal_mode`, `COUNT(*)` per tabel, `PRAGMA index_list/index_info`, dan `EXPLAIN QUERY PLAN` untuk query panas.
5. **Aset:** ekstraksi tag `<script>`/`<link>` dari HTML yang benar-benar dirender, ukuran file dari `public/build/assets`, serta ukuran transfer gzip aktual via `curl --compressed -w '%{size_download}'`.
6. **Media:** `getimagesize()` + ukuran file pada `storage/app/public`.

**Keterbatasan yang dinyatakan:** tidak ada akses Browser Performance API/React Profiler di webview, sehingga **render React, re-render, dan waktu hidrasi tidak diukur langsung**; tidak ada metrik CPU; tidak ada benchmark produksi; data lokal terlalu kecil untuk membuktikan perilaku skala produksi; variasi HTTP tinggi karena dev server Windows (baseline 0,17 dtk saja sudah ~90% dari halaman terberat dalam beberapa sampel).

Bukti mentah: `%TEMP%\simbpt-910a-http.csv`, `...-deep.txt`, `...-queries.txt`, `...-patterns.txt`, `...-db.txt`, `...-inertia.txt`, `...-initial.txt`, `...-assets.txt`, `...-media.log`, `...-manifest.php`.

---

## 4. Baseline Performa

| Halaman ringan | HTTP median | Sample (dtk) | Query (in-process) | Catatan |
|---|---|---|---|---|
| `/` (welcome, anon) | **0,174** | 0,175 / 0,174 / 0,167 | 0 | 21 tag aset, 889 KB raw / 286 KB gzip |
| `/login` (anon) | **0,170** | 0,170 / 0,179 / 0,164 | 0 | 30 tag aset, 971 KB raw |
| `/forgot-password` (anon) | **0,212** | 0,223 / 0,212 / 0,192 | 0 | Halaman auth statis |

| Halaman sedang (baseline terautentikasi) | HTTP median | Query | Waktu server median |
|---|---|---|---|
| `/layanan-brigade` (Inertia statis) | 0,183 | 4 | ~36 ms |
| `/pelaporan-dpi` (prototipe, UI nonaktif) | 0,243 | 4 | ~33 ms |
| `/serangan-opt` (prototipe, UI nonaktif) | 0,361 | 4 | ~36 ms |

**Interpretasi:** lantai biaya HTTP lokal ≈ **0,17–0,25 dtk**, sebagian besar berasal dari dev server dan aset, bukan dari query. Karena itu perbandingan antarhalaman harus memakai **waktu server in-process + jumlah query**, bukan HTTP total saja.

Memori proses PHP: peak **34–45 MB** selama 10 halaman berurutan; tidak ada pola pertumbuhan memori per request yang teramati (delta `memory_get_usage(true)` ≈ 0–2 MB).

---

## 5. Hasil per Modul

Semua angka adalah median 3 sampel setelah warm-up. `HTTP` = total respons HTML; `Server` = dispatch Laravel dalam proses; `Q` = jumlah query; `Dup` = query dengan pola berulang.

| Modul / halaman | HTTP (dtk) | Server (ms) | Q | Dup | Ukuran HTML | Status |
|---|---:|---:|---:|---:|---:|---|
| **Dashboard** `/dashboard` | 0,303 | 76,1 | 27 | 0 | 15,6 KB | 200 |
| **Dashboard Brigade** `/dashboard/brigade` | 0,385 | **160,5** | **63** | **34** | 18,9 KB | 200 |
| **Brigade** `/permohonan` | 0,274 | 49,0 | 9 | 1 | 16,5 KB | 200 |
| Brigade `/stok` | 0,244 | 52,4 | 11 | 1 | 16,5 KB | 200 |
| Brigade `/rekap-brigade` | **0,587** | 71,6 | 13 | 0 | 21,0 KB | 200 |
| Brigade `/layanan-brigade` | 0,183 | ~36 | 4 | 0 | 15,9 KB | 200 |
| **Laboratorium** `/iso-17025/permohonan-pengujian` | 0,522 | 76,5 | 15 | 3 | 22,1 KB | 200 |
| Lab `/iso-17025/kaji-ulang` | 0,253 | ~49 | 9 | 1 | 16,4 KB | 200 |
| **Pelaporan OPT** `/rekapitulasi-opt` | 0,308 | 69,2 | 13 | 2 | 19,3 KB | 200 |
| OPT `/pendataan-opt` | 0,440 | 106,3 | 12 | 1 | 23,6 KB | 200 |
| OPT `/laporan-periode` | 0,532 | ~48 | 6 | 0 | 16,1 KB | 200 |
| **Master Data** `/master-database` | 0,292 | 73,6 | **43** | 10 | 18,9 KB | 200 |
| **Gallery/dokumentasi** `/dokumentasi-kegiatan` | 0,475 | 105,2 | 26 | 10 | 23,8 KB | 200 |
| **Lainnya** `/log-aktivitas` | 0,439 | **122,5** | 27 | **14** | **34,8 KB** | 200 |

**Halaman paling berat menurut pengukuran aktual:**

- **Server/query:** `/dashboard/brigade` (63 query, 160,5 ms), lalu `/log-aktivitas` (27 query, 122,5 ms), lalu `/dokumentasi-kegiatan` (26 query, 105,2 ms).
- **HTTP total:** `/rekap-brigade` (0,587 dtk) dan `/laporan-periode` (0,532 dtk). Namun keduanya hanya 13 dan 6 query dengan waktu server 71,6/48 ms, sehingga posisi teratasnya **diduga kuat variasi dev server**, bukan bottleneck query yang terbukti. Ini tidak dijadikan dasar prioritas P1.

**Perpindahan halaman (Inertia XHR):** payload sangat kecil — `/dashboard` 1,3 KB, `/dashboard/brigade` 3,8 KB, `/master-database` 4,0 KB, `/dokumentasi-kegiatan` 8,2 KB, `/rekapitulasi-opt` 4,2 KB, `/log-aktivitas` 20,3 KB — tetapi median waktunya tetap **0,27–0,42 dtk**, hampir sama dengan muat HTML penuh. Artinya penghematan transfer tidak mengubah biaya utama pada lingkungan ini; server/dev overhead yang dominan.

---

## 6. Bottleneck yang Terbukti

### B-1 — Dashboard Brigade: 63 query, 34 pola duplikat — `P1`

Sumber: `app/Http/Controllers/DashboardController.php:115-146`

- 12× `SUM(total_value) ... strftime('%Y', date), strftime('%m', date)` (loop `range(1,12)` pengadaan)
- 12× `SUM(total_quantity) ... strftime` (loop 12 bulan transaksi stok)
- 11× `COUNT(*) FROM pesticide_requests WHERE status = ?` (loop `PesticideRequest::STATUSES`)
- `EXPLAIN QUERY PLAN` untuk query bulanan: **`SCAN procurements`** — `strftime()` pada kolom menghalangi penggunaan indeks.
- Dampak terukur: 63 query, 160,5 ms server median, HTTP median 0,385 dtk.

### B-2 — Log Aktivitas: N+1 20 lookup untuk 20 baris — `P1`

Sumber: `app/Http/Controllers/AuditController.php:44-61,79-89` (`$type::query()->find($id)` per entri).

Pola terukur: 8× `iso_test_requests`, 4× `iso_internal_audits`, 3× `iso_test_parameters`, 2× `iso_internal_audit_checklist_items`, 2× `iso_samples`, 1× `iso_internal_audit_programs` = **20 query lookup** untuk 20 baris `paginate(20)`. Total 27 query, 122,5 ms server median, HTML terbesar di sampel (34,8 KB). `audit_logs` **tidak memiliki indeks**; `EXPLAIN` menunjukkan `SCAN audit_logs` + `USE TEMP B-TREE FOR ORDER BY`.

### B-3 — Master Data: 9 grup × 4 `COUNT` = 36 query — `P2`

Sumber: `app/Http/Controllers/MasterData/DashboardController.php:31-41,68-87`. Setiap sumber daya menjalankan `count()`, `count(where is_active)`, `count(where is_active=false)`, `count(where created_at>=cutoff)` terpisah. Terukur 43 query, 10 pola duplikat, 73,6 ms server median.

### B-4 — Dokumentasi Kegiatan: 9× perhitungan stok per produk — `P2`

Sumber: `app/Http/Controllers/ActivityDocumentationController.php:222-232` (`availableStock()` dipanggil per item). Terukur 9× query subquery ledger, total 26 query, 105,2 ms server median, 31 tag aset (gzip 299 KB) — kombinasi server + aset terberat di luar dashboard.

### B-5 — Payload awal frontend konstan ~286–299 KB gzip — `P2`

Terukur pada 5 halaman: 21–31 tag aset, **888–932 KB raw / 286–299 KB gzip**. Penyumbang terbesar (transfer gzip aktual):

| Aset | Raw | Gzip |
|---|---:|---:|
| `createLucideIcon-BlLMfp9t.js` | 360.757 B | 112.301 B |
| `app-Bm3aEmZb.js` | 277.363 B | 79.448 B |
| `app-gIFQW-Zl.css` | 141.471 B | 21.794 B |
| 3 font woff2 | 51.500 B | 51.500 B |
| `utils--7BylfQp.js` | 28.889 B | 9.037 B |

Tiga chunk pertama ≈ **75% dari payload raw** dan dimuat di **setiap** halaman, termasuk halaman welcome. Kompresi gzip sudah aktif (`Content-Encoding: gzip`). Seluruh 300 file di `public/build/assets` tercantum di manifest; **0 aset usang** terdeteksi.

### B-6 — Indeks tidak ada pada tabel panas — `P2` (potensi, bukan bottleneck aktual)

| Tabel | Indeks yang ada | Filter/order yang diukur | Query plan |
|---|---|---|---|
| `audit_logs` | **NONE** | `ORDER BY created_at`, `action LIKE`, `created_at` | SCAN + temp B-tree |
| `app_notifications` | **NONE** | `WHERE user_id=? ORDER BY created_at` | SCAN + temp B-tree |
| `pesticide_requests` | hanya `number` unik | `WHERE status=?`, `ORDER BY created_at` | SCAN + temp B-tree |
| `procurements` | hanya `number` unik | `strftime(date)`, `status` | SCAN |
| `stock_transactions` | hanya `number` unik | `strftime(date)`, `type` | — |

Tabel terbesar hanya 72 baris, jadi **dampaknya belum teramati dalam waktu respons**. Ini diklasifikasikan sebagai potensi masalah yang terukur dari struktur, bukan bottleneck operasional saat ini.

---

## 7. Temuan Berdasarkan Prioritas

| ID | Prioritas | Temuan | Bukti aktual |
|---|---|---|---|
| — | **P0** | **Tidak ada.** Tidak ada performa kritis yang mengganggu operasional. | 19/19 halaman HTTP 200; log tidak bertambah; server median ≤160,5 ms |
| F-01 | **P1** | Loop 12+12+11 menghasilkan 63 query dan 34 duplikat di `/dashboard/brigade`; `strftime()` memaksa full scan. | 63 query, 160,5 ms, EXPLAIN `SCAN procurements` |
| F-02 | **P1** | N+1 20 lookup target audit per 20 baris di `/log-aktivitas`. | 27 query, 122,5 ms, 8+4+3+2+2+1 pola `find()` |
| F-03 | **P2** | Master Data 43 query karena 4 `COUNT` per 9 grup sumber daya. | 43 query, 10 duplikat, 73,6 ms |
| F-04 | **P2** | 9× `availableStock()` per produk di `/dokumentasi-kegiatan`. | 26 query, 105,2 ms |
| F-05 | **P2** | Payload awal 286–299 KB gzip konstan; chunk ikon 112 KB gzip. | 21–31 tag aset di 5 halaman |
| F-06 | **P2** | Indeks absen pada `audit_logs`, `app_notifications`, dll. (potensi saat data tumbuh). | `PRAGMA index_list`, EXPLAIN SCAN |
| F-07 | **P2** | `CACHE_STORE=database` tetapi tidak ada pemakaian `Cache::` di `app/`; query agregat berulang tidak pernah di-cache. | 0 pemakaian cache di aplikasi; query identik diukur berulang |
| F-08 | **P3** | File SQLite 15,18 MB dengan `freelist_count=3416` dari `page_count=3707` → **92,1% halaman kosong** (~1,19 MB data aktif). | PRAGMA aktual |
| F-09 | **P3** | Media: 9 gambar 1,06 MB; satu PNG 551.986 B (447×447) = 50% total media; tidak ada thumbnail; hanya 1 atribut `loading="lazy"` dari ~8 pemakaian `<img>`. | `getimagesize`, inspeksi sumber |
| F-10 | **P3** | `APP_DEBUG=true` pada lingkungan uji; session/cache/queue di database menambah query per request nyata yang tidak terhitung dalam pengukuran in-process. | `.env`, keterbatasan metode |

---

## 8. Rekomendasi Optimasi (belum diimplementasikan)

| Temuan | Rekomendasi |
|---|---|
| F-01 | Satukan 12 bulan pengadaan dan 12 bulan pengeluaran menjadi masing-masing **1 query `GROUP BY`** pada rentang tahun; satukan 11 `COUNT` status menjadi 1 query `GROUP BY status` atau `SUM(CASE WHEN ...)`. Hindari `strftime()` pada kolom yang difilter bila memungkinkan pakai rentang tanggal. |
| F-02 | Kumpulkan `model_type`/`model_id` lalu **batch-load** per tipe, atau simpan `target_label` denormalisasi saat audit ditulis dengan fallback bila target hilang. |
| F-03 | Satukan 4 `COUNT` per resources menjadi **1 query agregat** per tabel (`SUM(is_active)`, `SUM(created_at>=cutoff)`, `COUNT(*)`). |
| F-04 | Hitung saldo stok sekali dengan `GROUP BY product_id` lalu gabungkan di memori, bukan `availableStock()` per produk. |
| F-05 | Audit barrel import ikon; impor hanya ikon yang dipakai; evaluasi pemisahan chunk vendor dan penghapusan format font fallback bila dependensi mengizinkan. |
| F-06 | Tambah indeks `(created_at)`, `(user_id, created_at)`, `(status)`, `(type, date)`, `(date)` **hanya setelah** diuji pada data sebesar produksi; verifikasi ulang dengan `EXPLAIN QUERY PLAN`. |
| F-07 | Cache agregat dashboard dengan TTL pendek + invalidasi saat transaksi berubah; jangan cache data yang bersifat transaksional presisi tanpa strategi invalidate. |
| F-08 | `VACUUM` **hanya** bila dikonfirmasi sebagai artefak lokal dan dijadwalkan saat maintenance ( locks DB ). |
| F-09 | Buat thumbnail saat upload, konversi PNG besar ke WebP/JPEG, dan tambahkan `loading="lazy"` konsisten pada daftar/gallery. |
| F-10 | Untuk produksi: `APP_DEBUG=false`, driver session/cache yang sesuai, dan pengukuran ulang dengan data representatif. |

---

## 9. Risiko Perubahan yang Direkomendasikan

- **SQL agregat (F-01/F-03/F-04):** perubahan `GROUP BY`/`CASE` dapat mengubah pembulatan, perlakuan NULL, atau urutan status; wajib ada test regresi nilai sebelum/sesudah.
- **Audit target (F-02):** label denormalisasi bisa basi bila nama target diubah; pertahankan fallback ke lookup.
- **Indeks (F-06):** menambah biaya tulis dan ukuran DB; risiko migrasi pada SQLite/MySQL berbeda; harus diuji di staging, bukan langsung produksi.
- **Cache (F-07):** risiko data dashboard basi; perlu TTL dan invalidasi yang jelas.
- **Bundle (F-05):** penghapusan/penyesuaian impor ikon dapat memutus build; wajib `tsc --noEmit`, `npm run build`, dan test JS.
- **VACUUM/media (F-08/F-09):** VACUUM mengunci database; konversi gambar mengubah URL/format dan harus mempertahankan berkas asli.
- **Konfigurasi (F-10):** mengubah driver session/cache berpotensi mengubah perilaku login; tidak boleh tanpa persetujuan.

---

## 10. Urutan Optimasi

1. **F-01** — dashboard brigade (P1, 63 query, dampak server terbesar).
2. **F-02** — N+1 log aktivitas (P1, 20 lookup per halaman).
3. **F-03** — agregat Master Data (P2, 36 query berulang).
4. **F-04** — stok dokumentasi kegiatan (P2, 9 query per produk).
5. **F-05** — payload awal/langsung terasa di semua halaman (P2).
6. **F-06 + F-07** — indeks dan cache, **hanya setelah** data uji representatif tersedia; ukur ulang dengan metode yang sama.
7. **F-08, F-09, F-10** — perawatan DB, media, dan konfigurasi produksi.

Setiap langkah harus memiliki baseline dan after-measurement memakai protokol Tahap 9.10A ini (warm-up + 3 sampel, query log, `EXPLAIN`), bukan sekadar inspeksi kode.

---

## 11. Kesimpulan Kesiapan Tahap 9.10B

**SIAP untuk Tahap 9.10B dengan catatan.** Audit ini menghasilkan baseline terukur dan dua temuan P1 yang jelas sumber kodenya, sehingga perbaikan dapat dimulai tanpa perlu menebak. Tidak ada P0 yang menghalangi operasional, dan tidak ada alasan untuk perubahan darurat.

Catatan penting untuk 9.10B:

- Lingkungan saat ini memakai data sangat kecil (maksimal 72 baris), sehingga **perbaikan query tidak akan memberikan penurunan waktu yang besar di lokal**; keberhasilan harus diukur dari **jumlah query dan query plan**, lalu divalidasi ulang pada data sebesar produksi.
- HTTP total sangat dipengaruhi dev server; jangan memakai angka 0,17–0,63 dtk sebagai patokan produksi.
- Semua rekomendasi di atas **belum diimplementasikan** sesuai batasan audit. Saya berhenti di sini menunggu arahan Anda untuk Tahap 9.10B.

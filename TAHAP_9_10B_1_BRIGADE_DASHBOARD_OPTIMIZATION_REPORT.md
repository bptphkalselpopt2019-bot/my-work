# TAHAP 9.10B.1 — Brigade Dashboard Optimization Report

**Tanggal eksekusi:** 2026-11-25, 19:08–19:30 +08:00  
**Lingkup:** Hanya `GET /dashboard/brigade`. Modul lain tidak dioptimasi.  
**Sifat:** Optimasi terfokus, **audit-only comparison sebelum/sesudah**, tanpa migrasi/DB/cache/index baru.  
**Status akhir:** **PASS (dengan 3 WARNING yang tercatat).**  
**STOP:** Laporan ini mengakhiri 9.10B.1. Tidak ada pekerjaan 9.10B.2 yang dijalankan.

---

## 1. Executive Summary

Optimasi berhasil dilakukan pada penyusunan data `DashboardController::brigade()` saja:

| Metrik | Baseline 9.10A (historis) | Baseline segar 9.10B.1 | Sesudah 9.10B.1 | Perubahan vs baseline segar |
|---|---:|---:|---:|---:|
| Query per request (in-process) | 63 | **63** | **28** | **−35 (−55,6%)** |
| Query duplikat (pola normalized) | 34 | **34** | **1** | **−33 (−97,1%)** |
| Waktu server median, 1 warm-up + 3 sampel | 160,5 ms | **87,3 ms** | **76,7 ms** (run 1), **66,0 ms** (run 2), **74,2 ms** pooled | **−13,1 ms (−15,0%)** pooled |
| HTTP median, 1 warm-up + 3 sampel | 0,3854 dtk | tidak diukur ulang sebelum perubahan | **0,2686 dtk** | −30,3% vs 9.10A; bukan perbandingan identik |
| Ukuran HTML | 18.898 B | 18.898 B | **18.898 B** | tidak berubah |
| Statistik/chart/alert/recent di props | — | snapshot baseline | **identik persis** (kecuali `csrf_token` acak) | PASS |

Selisih antara 160,5 ms di 9.10A dan 87,3 ms baseline segar bukan karena kode: jumlah query dan duplikat identik (63/34). Perbandingan yang dipakai untuk keputusan adalah **baseline segar 9.10B.1 vs sesudah**, dengan protokol pengukuran yang sama.

Tidak ada perubahan pada hasil angka, urutan status, label chart, halaman Inertia, rute, middleware, permission, skema DB, migrasi, indeks, cache, atau modul lain. Satu-satunya file sumber yang diubah adalah `app/Http/Controllers/DashboardController.php`, hanya di method `brigade()`.

---

## 2. Backup dan Bukti Awal

| Item | Nilai |
|---|---|
| backup sebelum perubahan | `C:\Users\bptph_3f2bly8\AppData\Local\Temp\simbpt-910b1-backup-20261125-190842\DashboardController.php` |
| SHA256 backup | `1D2D13F9191934029E8F0A0EC68C422AEF8E3C77BE2319B79FA4037B74312088` |
| snapshot angka sebelum | `%TEMP%\simbpt-910b1-baseline-props.json` |
| pola 63 query sebelum | `%TEMP%\simbpt-910b1-baseline-patterns.txt` |
| 63 query mentah sebelum | `%TEMP%\simbpt-910b1-baseline-raw.txt` |
| ringkasan timing sebelum | `%TEMP%\simbpt-910b1-baseline-summary.json` |
| bukti sesudah | `%TEMP%\simbpt-910b1-after-*.txt/json`, `%TEMP%\simbpt-910b1-after2-*.txt/json` |
| skrip pengukuran | seluruhnya di `%TEMP%`, tidak ada file pengukuran di workspace |

File DB proyek tetap **15.183.872 byte** sebelum dan sesudah; tidak ada `migrate`, `VACUUM`, `PRAGMA` penulisan, atau `Cache::` baru.

---

## 3. Analisis Lengkap 63 Query Sebelum Optimasi

Normalisasi pola: angka dan literal diganti placeholder; `duplicates = total query − jumlah pola unik`. Total 63 query, 34 duplikat.

| No. raw | Grup query | Jumlah | Duplikat dalam grup | Perlakuan 9.10B.1 | Status |
|---|---|---:|---:|---|---|
| 1–4 | Global/shared: notifikasi user, `sqlite_master` untuk `IsoPersonnel`, posisi ISO, hitung notifikasi belum dibaca | 4 | 0 | Dipertahankan | PASS |
| 5 | `StockLedger::totalBalance()` | 1 | 0 | Dipertahankan | PASS |
| 6–17 | **12×** `SUM(total_value)` pengadaan per bulan, `whereYear` + `whereMonth` → `strftime()` di `WHERE` | 12 | 11 | **Digabung 1 query `GROUP BY strftime('%m', date)` + filter rentang** | PASS |
| 18–29 | **12×** `SUM(total_quantity)` stok keluar per bulan, `strftime()` di `WHERE` | 12 | 11 | **Digabung 1 query `GROUP BY strftime('%m', date)` + filter rentang** | PASS |
| 30 | Stok per kategori (join batch + ledger) | 1 | 0 | Dipertahankan | PASS |
| 31–40 | **10×** `COUNT(*) pesticide_requests WHERE status = ?` sesuai `PesticideRequest::STATUSES` | 10 | 9 | **Digabung 1 query `GROUP BY status`** | PASS |
| 41 | Distribusi per kecamatan | 1 | 0 | Dipertahankan | PASS |
| 42–44 | `COUNT` kategori, `COUNT` pestisida, nilai stok tidak kedaluwarsa | 3 | 0 | Dipertahankan | PASS |
| 45–46 | `procurement_year_count` dan `procurement_year_value` dengan `strftime('%Y', date)` | 2 | 0 | **Filter diubah ke rentang `[year-01-01, (year+1)-01-01)`**; tetap 2 query agar `SUM` tidak dijumlah ulang di PHP | PASS |
| 47–49 | `requests_total`, `requests_pending`, `requests_approved` | 3 | 1 (48/49 pola `status in (?,?)` identik) | **Diturunkan dari grouped status yang sama** | PASS |
| 50 | `requests_rejected` (`status = ?`) | 1 | 1 (bergabung dengan 10 pola No.31–40 ⇒ 11×) | **Diturunkan dari grouped status yang sama** | PASS |
| 51–52 | BAST `pending_upload` dan `pending_verify` | 2 | 1 | Dipertahankan sengaja agar perubahan tetap minimal | PASS |
| 53 | `lowStockProductCount()` | 1 | 0 | Dipertahankan | PASS |
| 54–58 | `operationalAlerts()`: stok menipis, batch kedaluwarsa, permohonan mandek, pinjaman jatuh tempo, pemeliharaan | 5 | 0 | Dipertahankan | PASS |
| 59–63 | `recent`: pengadaan, permohonan, approval, distribusi, BAST upload | 5 | 0 | Dipertahankan | PASS |
| **Total** |  | **63** | **34** | 63 → 28 query, 34 → 1 duplikat | **PASS** |

### Koreksi terhadap teks 9.10A

Laporan 9.10A menyebut “11× `COUNT(*) ... status = ?`”. Dari raw query aktual, **10 berasal dari loop `PesticideRequest::STATUSES`** dan **1 berasal dari `requests_rejected` di `$stats`**. Jadi loop sebenarnya **12 + 12 + 10 = 34 query**, bukan 12 + 12 + 11. Angka 11× tetap benar sebagai **pola SQL**, bukan jumlah iterasi loop.

### Mengapa query yang tampak duplikat memang bisa digabung

- 12 query pengadaan identik pada `status`, tahun, dan satu-satunya perbedaan adalah bulan. `SUM` per bulan adalah partisi dari satu himpunan baris yang sama; `GROUP BY` menghasilkan 12 nilai yang sama.
- 12 query stok keluar identik pada `type = 'out'` dan tahun; hanya bulan yang berbeda.
- 10 status chart + 1 `requests_rejected` semuanya menghitung himpunan baris yang sama dari `pesticide_requests`; perbedaan hanya nilai `status`.
- Status di `$stats` (`total`, `pending`, `approved`, `rejected`) juga berasal dari tabel dan filter status yang sama, sehingga aman diturunkan dari hasil `GROUP BY` yang sudah diambil (count bulat, tanpa pembulatan).
- Dua query BAST sengaja **tidak** digabung: satu-satunya duplikat yang tersisa (1 pola) dan menyentuh tabel di luar fokus grafik/status. Menggabungkannya tidak diperlukan untuk mencapai tujuan optimasi.

---

## 4. Analisis Tanggal, Timezone, dan Kondisi Bisnis

| Aspek | Sebelum | Sesudah | Hasil analisis |
|---|---|---|---|
| Tahun | `now()->year` | `now()->year` (sama) | `config/app.php` timezone = **UTC**; tanggal eksekusi 2026-11-25 ⇒ tahun 2026. Tidak ada perubahan timezone. |
| Filter tahun pengadaan/stok | `strftime('%Y', date) = cast(? as text)` + `strftime('%m', ...)` di `WHERE` | `date >= '2026-01-01' AND date < '2027-01-01'`; `strftime('%m', date)` hanya di `SELECT`/`GROUP BY` | Batas **half-open** mencakup 2026-12-31 23:59:59 dan menolak 2027-01-01. Tidak ada konversi timezone baru. |
| Tipe kolom | `$table->date('date')` di migrasi `2026_11_04_000001_create_sim_bpt_tables.php` | sama | Nilai tersimpan berbentuk `YYYY-MM-DD` (atau ISO datetime), sehingga perbandingan leksikografis setara dengan ekstraksi tahun/bulan. |
| Status pengadaan | `whereIn(['partially_received','received'])` | sama | Tidak ada status baru/dihapus. |
| Tipe transaksi | `StockTransaction::TYPE_OUT` (`out`) | sama | Tidak ada perubahan definisi stok keluar. |
| Status permohonan | 10 konstanta `PesticideRequest::STATUSES`, urutan label dipertahankan | sama, diisi 0 untuk status tanpa baris | Urutan chart tidak berubah. |
| `requests_total` | `NOT IN (draft, dibatalkan)` | `grouped counts` dikecualikan `draft`, `dibatalkan`, `NULL`/empty; status tak dikenal tetap dihitung | Setara dengan SQL `NOT IN`, termasuk perlakuan `NULL`. |
| `requests_pending/approved/rejected` | 3 query `WHERE status ...` | penjumlahan integer dari grouped counts | Count integer eksak, tanpa pembulatan. |
| Expiry/alert | `whereDate(expiry_date, now()->toDateString())`, `strftime` pada `due_on`/`next_due_on` | tidak diubah | Tanggal kedaluwarsa dan jatuh tempo tetap memakai aturan lama. |

### Uji ekuivalensi (read-only, tanpa mengubah DB proyek)

1. **DB aktual:** tabel `procurements` dan `stock_transactions` kosong. Agregat lama dan baru sama-sama menghasilkan 12 nol; `pesticide_requests` juga menghasilkan semua nol.
2. **Dataset sintetis in-memory** (`%TEMP%\simbpt-910b1-synthetic-equivalence.php`): 9 baris pengadaan dan 9 baris stok mencakup 2025-12-31, 2026-01-01, `2026-01-01 00:00:00`, 2026-12-31 23:59:59, 2027-01-01, status diterima/sebagian, serta status `draft`/`in`. Status permohonan mencakup semua konstanta + status tak dikenal + `NULL`.
   - monthly procurement: **identik**
   - monthly outgoing: **identik**
   - `procurement_year_count` 7 vs 7, `procurement_year_value` 36,625 vs 36,625: **identik**
   - 10 count status: **identik**
   - 4 statistik request: **identik**
3. **EXPLAIN QUERY PLAN** pada SQLite in-memory dengan indeks `(date)`:
   - lama: `SCAN procurements` — `strftime()` pada kolom mencegah pemakaian indeks;
   - baru: `SEARCH procurements USING INDEX idx_procurements_date (date>? AND date<?)` + `USE TEMP B-TREE FOR GROUP BY`.
   - **Tidak ada indeks yang ditambahkan ke DB proyek.** Ini hanya membuktikan filter baru bersahabat indeks.

---

## 5. File Diubah, Alasan Teknis, Before/After

| File | Alasan teknis | Before | After | Status |
|---|---|---|---|---|
| `app\Http\Controllers\DashboardController.php`, method `brigade()` | Menghilangkan loop 12+12+10 query dan `strftime()` pada filter tanggal; menyatukan agregat yang secara logis identik | 12 query `SUM(total_value)` per bulan; 12 query `SUM(total_quantity)` per bulan; 10 query `COUNT` status + 4 query statistik request; `whereYear()` pada 2 query statistik pengadaan | 1 query `GROUP BY` pengadaan; 1 query `GROUP BY` stok; 1 query `GROUP BY status`; 4 statistik request diturunkan dari grouped counts; 2 statistik pengadaan memakai rentang tanggal | **PASS** |
| `public/build/**`, `public/build/manifest.json` | Regenerasi oleh `npm run build` sebagai bagian dari regression check, bukan perubahan optimasi | artifact build | artifact ditulis ulang oleh build | **WARNING** — tidak ada source frontend yang diubah; hash sebelum build tidak disimpan |
| Migrasi, skema DB, seeder, config, service, model, route, middleware, frontend source, cache, indeks | Tidak diperlukan untuk optimasi ini | tidak berubah | tidak berubah | **NOT APPLICABLE** |

Ringkasan kode sebelum:

```php
$monthlyProcurement = collect(range(1, 12))->map(function (int $month) use ($year) {
    return (float) Procurement::whereIn('status', ['partially_received', 'received'])
        ->whereYear('date', $year)->whereMonth('date', $month)
        ->sum('total_value');
});

$requestStatus = collect(PesticideRequest::STATUSES)->map(function (string $label, string $status) {
    return ['status' => $label, 'total' => PesticideRequest::where('status', $status)->count()];
})->values();
```

Ringkasan kode sesudah (`DashboardController.php:112–203`):

```php
$yearStart = sprintf('%d-01-01', $year);
$yearEnd = sprintf('%d-01-01', $year + 1);

$procurementMonthlyRows = Procurement::query()
    ->whereIn('status', ['partially_received', 'received'])
    ->where('date', '>=', $yearStart)
    ->where('date', '<', $yearEnd)
    ->selectRaw("strftime('%m', date) as month, SUM(total_value) as total")
    ->groupByRaw("strftime('%m', date)")
    ->get()->keyBy('month');

$requestStatusCounts = PesticideRequest::query()
    ->selectRaw('status, COUNT(*) as total')
    ->groupBy('status')
    ->pluck('total', 'status')
    ->map(fn ($total) => (int) $total);
```

`Inertia::render('bridage/dashboard', ...)`, kunci props, urutan chart, dan `recent` tidak berubah.

---

## 6. Pengukuran Sesudah

### 6.1 Query count dan duplikat

| Putaran | Query | Duplikat | Pola duplikat tersisa |
|---|---:|---:|---|
| Baseline segar | 63 | 34 | 12× procurement bulanan, 12× outgoing bulanan, 11× `status = ?`, 2× `status in (?,?)`, 2× BAST |
| After run 1 | **28** | **1** | 2× `COUNT(*) bast_documents WHERE status = ?` |
| After run 2 | **28** | **1** | sama |

### 6.2 Waktu server dan HTTP

Protokol: 1 warm-up + 3 sampel berurutan, in-process Laravel kernel, session/cache `array`, tanpa konkurensi.

| Sampel | Baseline segar (ms) | After 1 (ms) | After 2 (ms) |
|---|---:|---:|---:|
| 1 | 83,9 | 71,7 | 59,9 |
| 2 | 87,3 | 76,7 | 66,0 |
| 3 | 124,0 | 78,5 | 83,8 |
| **Median** | **87,3** | **76,7** | **66,0** |
| Median pooled after | — | **74,2 ms** (gabungan 6 sampel after) |

Catatan: angka in-process tidak termasuk baca/tulis `sessions`/`cache` pada HTTP nyata dan tidak bisa dipakai sebagai estimasi produksi.

HTTP aktual setelah perubahan (cookie admin terpisah, 1 warm-up + 3 sampel): `200,0.268801,0.268548,18898`, `200,0.268602,0.268366,18898`, `200,0.248124,0.247872,18898` → **median 0,2686 dtk**, HTML tetap **18.898 B**. Baseline HTTP 9.10A adalah 0,3854 dtk; perbandingan ini bersifat indikatif karena baseline HTTP segar tidak direkam sebelum perubahan dan dev server Windows bervariasi.

### 6.3 Query terberat

- Baseline 9.10A tidak menyimpan waktu per query; yang terukur adalah dominasi 35 query loop dan `EXPLAIN` `SCAN procurements`.
- Sesudah optimasi, dengan 1 warm-up, 8 query teratas berada di kisaran **0,33–0,70 ms**: subquery saldo pestisida (0,70 ms), agregat stok per kategori (0,47 ms), `lowStockProductCount` (0,43 ms), notifikasi (0,42 ms), dan alert aset (0,41/0,33 ms). Query `GROUP BY` baru **tidak masuk 8 teratas** dalam sampel hangat.
- Satu sampel dingin tanpa warm-up menunjukkan grouped query pengadaan 48,56 ms; ini tidak dipakai sebagai kesimpulan karena protokol 9.10A mensyaratkan warm-up.

---

## 7. Kesamaan Data Dashboard

Perbandingan props Inertia baseline vs after, kecuali `csrf_token` yang memang dihasilkan ulang per sesi:

| Bagian props | Hasil |
|---|---|
| `stats` (13 field: categories, pesticides, stock, stock_value, procurement_year_count/value, 4 request counts, 2 bast counts, low_stock) | **identik persis** |
| `charts.stockByCategory` (11 kategori) | **identik** |
| `charts.procurementMonthly` (12 bulan) | **identik** |
| `charts.outgoingMonthly` (12 bulan) | **identik** |
| `charts.requestStatus` (10 status, urutan dan label sama) | **identik** |
| `charts.distributionByKecamatan` | **identik** |
| `alerts` (9 alert stok menipis) | **identik** |
| `recent` (5 pengadaan, 5 permohonan, 5 approval, 5 distribusi, 5 BAST) | **identik** |
| Secara keseluruhan | **`identical_excluding_csrf = true`** pada run 1 dan run 2 |

---

## 8. Test dan Regresi

| Pengujian | Perintah | Hasil | Status |
|---|---|---|---|
| Test Brigade + Dashboard | `php artisan test tests/Feature/DashboardTest.php tests/Feature/BrigadeOperationalAlertsTest.php tests/Feature/BrigadeAssetsAndSummaryTest.php tests/Feature/BrigadeMasterIntegrationTest.php tests/Feature/BrigadeAssistanceWorkflowTest.php` | **26 passed / 26**, 355 assertion | **PASS** |
| Suite PHP lengkap | `php artisan test` | **285 test, 283 passed, 2 skipped, 2963 assertion** | **PASS** |
| Test JS | `npm run test` | **46 passed / 46**, 8 file | **PASS** |
| TypeScript | `npm run types:check` | exit 0 | **PASS** |
| Build | `npm run build` | exit 0, 3288 module; warning bawaan `fontaine` opsional dan plugin timing | **PASS (WARNING)** |
| Style PHP | `vendor\bin\pint --test app/Http/Controllers/DashboardController.php` | exit 0 | **PASS** |
| Log aplikasi | inspeksi `storage/logs/laravel.log` | 105 `local.ERROR` + 54 `testing.ERROR` = 159 entri historis; last write 12:03:01 +08, sebelum pekerjaan 19:xx | **PASS** — tidak ada entri baru |
| Log browser | inspeksi `storage/logs/browser.log` | 0 error tanggal 2026-11-25; last write 16:07 +08, sebelum pekerjaan | **PASS** |

---

## 9. Status per Kebutuhan

| Kebutuhan | Status | Bukti / catatan |
|---|---|---|
| Backup file sebelum perubahan | **PASS** | folder backup + SHA256 di Bagian 2 |
| Hanya dashboard Brigade | **PASS** | satu method di satu controller; tidak ada model/service/route/source frontend yang diubah untuk optimasi |
| Tidak mengubah UI, angka, alur, permission | **PASS** | props identik; rute/middleware dan `canAccessModule('brigade')` tidak disentuh |
| Analisis 63 query + duplikat + loop + status/timezone/batas tanggal | **PASS** | Bagian 3–4; koreksi loop 12+12+10 dan 11× pola |
| Pastikan query duplikat benar-benar bisa digabung | **PASS** | uji ekuivalensi aktual + sintetis; Bagian 4 |
| Optimasi minimal tanpa migrasi/DB/cache/index baru | **PASS** | Bagian 5; EXPLAIN indeks hanya di in-memory |
| Query count turun | **PASS** | 63 → 28 |
| Duplicate count turun | **PASS** | 34 → 1 |
| Server response time turun | **PASS** | 87,3 → 74,2 ms pooled; variasi dev server diungkap |
| Query terberat teridentifikasi | **PASS** | Bagian 6.3 |
| Data dashboard sama persis | **PASS** | Bagian 7 |
| Test Brigade lolos | **PASS** | 26/26 |
| Regression test lolos | **PASS** | PHP + JS + tsc + build + Pint |
| Produksi diverifikasi | **NOT APPLICABLE** | lingkup lokal; produksi belum dideploy |
| Dapat dilanjutkan ke 9.10B.2 | **NOT APPLICABLE** | instruksi eksplisit: STOP setelah 9.10B.1 |

---

## 10. WARNING yang Dicatat

1. **Data lokal kosong untuk tabel panas.** `procurements` dan `stock_transactions` berisi 0 baris, jadi kesetaraan pada DB nyata hanya terbukti untuk kasus kosong. Bukti tambahan memakai dataset sintetis in-memory; tetap disarankan verifikasi ulang dengan data representatif sebelum produksi.
2. **`strftime('%m', date)` masih dipakai di `SELECT`/`GROUP BY`.** Ini spesifik SQLite dan konsisten dengan perilaku `whereYear()` lama pada koneksi SQLite yang aktif. Jika produksi menggunakan MySQL/PostgreSQL, perlu penyesuaian terpisah; tidak dilakukan di tahap ini karena konfigurasi aktif adalah SQLite dan perubahan semacam itu bersifat portabilitas, bukan optimasi.
3. **Artifact build ditulis ulang oleh `npm run build`.** Source frontend tidak diubah; warning `fontaine` dan plugin timing sudah bersifat bawaan build dan tidak menyebabkan kegagalan.

---

## 11. Kesimpulan dan STOP

TAHAP 9.10B.1 **PASS**. Optimasi `/dashboard/brigade` menurunkan query dari **63 menjadi 28** dan duplikat dari **34 menjadi 1**, dengan data dashboard yang **identik persis**, semua test Brigade dan regression lolos, serta tanpa migrasi, perubahan DB, cache, indeks, permission, UI, atau modul lain.

**STOP di sini.** 9.10B.2 tidak dimulai, tidak diukur, dan tidak diimplementasikan.

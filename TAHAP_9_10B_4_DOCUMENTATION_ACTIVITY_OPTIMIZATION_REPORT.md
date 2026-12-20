# TAHAP 9.10B.4 — Optimasi Stok Dokumentasi Kegiatan (`/dokumentasi-kegiatan`)

**Status akhir: PASS WITH WARNINGS**  
**Tanggal:** 2026-11-25  
**Lingkup:** hanya halaman `/dokumentasi-kegiatan` dan helper stok yang dipakai halaman itu.  
**Lanjutan dari:** 9.10B.1, 9.10B.2, 9.10B.3.  
**Tidak dimulai:** 9.10B.5 / F-05 (payload awal frontend).

---

## 1. Ringkasan Eksekutif

| Metrik | 9.10A | Baseline segar 9.10B.4 | Sesudah 9.10B.4 | Status |
|---|---:|---:|---:|---|
| Query SQL per request | 26 | **26** | **18** (−8, −30,8%) | **PASS** |
| Query duplikat | 10 | **10** | **2** (−80%) | **PASS** |
| Lookup stok per produk | 9× `availableStock()` | **9×** | **1× `whereIn()` agregat** | **PASS** |
| Waktu server median | 105,2 ms | **105,2 ms** | **84,9 ms** (run 1), **87,0 ms** (run 2), **86,0 ms** pooled | **PASS** — membaik ~18,3%, dengan catatan noise |
| HTTP median | 0,475 dtk | tidak direkam ulang | **0,3250 dtk** | **WARNING** — indikatif |
| HTML | 23,8 KB | tidak direkam ulang | **23.757 B** | **PASS** — tidak berubah secara material |
| Props Inertia | — | baseline JSON | **identik persis** kecuali `csrf_token` | **PASS** |
| Test terkait | — | — | **8/8**, 104 assertion | **PASS** |
| Regresi lengkap | — | — | PHP 284 lolos / 2 skipped, JS 46/46, tsc/build/Pint lolos | **PASS** |

Optimasi mengganti 9 query `availableStock()` per produk dengan **1 query batched `availablePesticideBalances()`** yang memakai `WHERE pesticide_id IN (...)` dan `GROUP BY pesticide_id`. SQL, reservasi per batch, filter expiry, dan `max(0, ...)` dipertahankan persis.

Tidak ada perubahan UI, permission, alur, angka, migrasi, indeks, cache, atau struktur DB.

---

## 2. Backup dan Bukti Awal

| File | Backup | SHA256 sebelum | SHA256 sesudah |
|---|---|---|---|
| `app/Http/Controllers/ActivityDocumentationController.php` | `%TEMP%\simbpt-910b4-backup-20261125-201501\ActivityDocumentationController.php` | `0893AE24F134218C48CC383211471CF8A0E4B37E550BA9B66A02EFD2B1D3CCA1` | `46BEE383918CCC1934659CEEEF58BF4E23B6385CAD4B6169DFE8BE2C60748598` |
| `app/Services/StockLedger.php` | `%TEMP%\simbpt-910b4-backup-20261125-201501\StockLedger.php` | `06FB93C3F2D51DC4D8BD6937A7B520608230D942F20EA86B1891B08646DBABC1` | `AA0B2349FEB24FD31379660B972900E342AA60BB2E3F77641D30ED538283F7E1` |
| `tests/Feature/AvailablePesticideBalancesBatchTest.php` | file baru, tidak ada versi sebelum | — | `5AF37EECFD01C2724A032FBADD4E390AE785C446A0FD06812B4D1B45BF8AB619` |

`tests/Feature/StockLedgerTest.php` sempat dipakai sebagai percobaan penempatan test, lalu dikembalikan ke isi semula; salinan hasil pengembalian disimpan di folder backup dengan SHA256 `73788DEEAE45771D3118FA039BE919F649CD58BAA9E017012DF637CE37B907B7`. Test regresi final ditempatkan di file baru agar tidak ada perbersihan neto pada file test yang sudah ada.

Diff lengkap: `%TEMP%\simbpt-910b4-controller.diff` dan `%TEMP%\simbpt-910b4-stockledger.diff`.

---

## 3. Analisis Sebelum Perubahan

### 3.1 Komposisi 26 query

| No. raw | Grup query | Jumlah | Duplikat | Perlakuan | Status |
|---|---|---:|---:|---|---|
| 1–4 | Global/shared: notifikasi, `iso_personnel`, jumlah notifikasi belum dibaca | 4 | 0 | Dipertahankan | **NOT APPLICABLE** |
| 5–13 | 9× query saldo tersedia per pesticide di `stockItems` | 9 | **9** | **Digabung menjadi 1 query `whereIn()` + `GROUP BY`** | **PASS** |
| 14–26 | Pagination records + eager-load, regions, commodities, opt targets, distributions, opt reports, dpi reports | 13 | 1 | Dipertahankan | **NOT APPLICABLE** |
| **Total** |  | **26** | **10** | 26 → 18 query, 10 → 2 duplikat | **PASS** |

Rincian 10 duplikat baseline:
- 9 query agregat stok identik secara pola, berbeda hanya binding `pesticide_id` ⇒ **9 duplikat**.
- 1 pasangan eager-load `regions` / `commodities` (`2x id in`) ⇒ **1 duplikat**.

Dua duplikat tersisa setelah optimasi adalah eager-load `regions` dan `commodities` yang dipakai konteks berbeda. Menggabungkannya akan mengubah struktur `with()` dan berada di luar F-04, sehingga sengaja dipertahankan.

### 3.2 SQL yang diganti

`Pesticide::availableStock()` memanggil:

```php
max(0, StockLedger::availablePesticideBalance($this->id));
```

`availablePesticideBalance()` melakukan:
- subquery `stock_transaction_details` dikelompokkan per `batch_id`;
- `leftJoinSub` ke `pesticide_batches`;
- filter `pb.pesticide_id = ?` dan `strftime('%Y-%m-%d', pb.expiry_date) >= today`;
- `SUM(CASE WHEN COALESCE(ledger.balance,0) > pb.reserved_quantity THEN ledger.balance - pb.reserved_quantity ELSE 0 END)`.

Karena 9 produk dirender dalam satu halaman, query yang sama dijalankan 9 kali.

### 3.3 Mengapa bisa digabung tanpa mengubah hasil

1. **Filter identik.** Semua 9 produk memakai tabel, kolom, urutan `CASE`, dan filter expiry yang sama; hanya nilai `pesticide_id` yang berbeda.
2. **`reserved_quantity` tetap per batch.** Penggabungan dilakukan dengan `GROUP BY pb.pesticide_id` setelah perhitungan per-batch, bukan dengan menjumlahkan seluruh ledger tanpa clamp. Ini penting: helper lama `pesticideBalances()` **tidak** ekuivalen dan sengaja tidak dipakai.
3. **`max(0, ...)` dipertahankan di controller.** Batch helper mengembalikan saldo agregat per ID; controller masih membungkus dengan `max(0, ...)`.
4. **Produk tanpa batch.** Query batched tidak menghasilkan baris untuk produk tersebut, jadi controller memakai fallback `0.0`; ini sama dengan `COALESCE(..., 0)` pada query lama.
5. **Expiry date.** `now()->toDateString()` kini dievaluasi sekali per request, bukan 9 kali. Ini lebih konsisten dan tidak mengubah hasil kecuali request melintasi tengah malam.
6. **Permission tidak berubah.** Syarat `isAdmin() || canAccessModule('brigade')` tetap persis; untuk pengguna lain koleksi tetap kosong dan helper batch menerima array kosong sehingga tidak ada query tambahan.
7. **Tidak ada `UNION` lintas domain.** Hanya satu tabel `pesticide_batches` yang diagregat, sesuai rekomendasi F-04.

---

## 4. Perubahan Kode

### 4.1 Helper baru di `StockLedger`

```php
/**
 * @param  array<int, int>  $pesticideIds
 * @return Collection<int, float>
 */
public static function availablePesticideBalances(array $pesticideIds): Collection
{
    if ($pesticideIds === []) {
        return collect();
    }

    $balances = DB::table('stock_transaction_details')
        ->selectRaw("batch_id, SUM(CASE WHEN direction = 'in' THEN quantity WHEN direction = 'out' THEN -quantity ELSE 0 END) as balance")
        ->groupBy('batch_id');

    return DB::table('pesticide_batches as pb')
        ->leftJoinSub($balances, 'ledger', 'ledger.batch_id', '=', 'pb.id')
        ->whereIn('pb.pesticide_id', $pesticideIds)
        ->whereDate('pb.expiry_date', '>=', now()->toDateString())
        ->selectRaw('pb.pesticide_id, COALESCE(SUM(CASE WHEN COALESCE(ledger.balance, 0) > pb.reserved_quantity THEN ledger.balance - pb.reserved_quantity ELSE 0 END), 0) as balance')
        ->groupBy('pb.pesticide_id')
        ->pluck('balance', 'pb.pesticide_id')
        ->map(fn ($balance) => (float) $balance);
}
```

Metode lama `availablePesticideBalance(int $pesticideId)` **tidak diubah** sehingga pemanggil lain tetap identik.

### 4.2 Controller

```diff
+use App\Services\StockLedger;
@@
+        $stockItems = $request->user()->isAdmin() || $request->user()->canAccessModule('brigade')
+            ? Pesticide::query()->active()->orderBy('trade_name')->get(['id', 'code', 'trade_name', 'inventory_type', 'unit'])
+            : collect();
+        $availableStock = StockLedger::availablePesticideBalances($stockItems->pluck('id')->all());
@@
-            'stockItems' => $request->user()->isAdmin() || $request->user()->canAccessModule('brigade')
-                ? Pesticide::query()->active()->orderBy('trade_name')->get([...])
-                    ->map(fn (Pesticide $item) => [
-                        ...
-                        'available' => $item->availableStock(),
-                    ])
-                : collect(),
+            'stockItems' => $stockItems->map(fn (Pesticide $item) => [
+                'id' => $item->id,
+                'code' => $item->code,
+                'name' => $item->trade_name,
+                'type' => $item->inventory_type,
+                'typeLabel' => $item->inventoryTypeLabel(),
+                'unit' => $item->unit,
+                'available' => max(0, $availableStock->get($item->id, 0.0)),
+            ]),
```

Urutan field, `typeLabel`, dan `max(0, ...)` tidak berubah.

### 4.3 Test regresi baru

`tests/Feature/AvailablePesticideBalancesBatchTest.php` membandingkan helper batch dengan `availableStock()` per produk untuk:
- produk dengan batch aktif dan `reserved_quantity`;
- produk dengan batch aktif + batch kedaluwarsa;
- produk tanpa batch;
- array ID kosong.

Ini menutup celah karena data lokal pada halaman memiliki `available = 0` untuk semua produk.

---

## 5. Pengukuran Sesudah

### 5.1 Protokol

Sama dengan 9.10A/9.10B: **1 warm-up + 3 sampel berurutan**, in-process Laravel HTTP kernel, session/cache `array`, login user ID 1, `GET /dokumentasi-kegiatan`. Props diambil dari `<script data-page="app">` pada HTML penuh (status 200), bukan permintaan X-Inertia, karena versi aset berubah setelah build 9.10B.3.

Script: `%TEMP%\simbpt-910b4-measure.php`.

### 5.2 Query count dan duplikat

| Putaran | Query | Duplikat | Pola stok |
|---|---:|---:|---|
| Baseline segar | **26** | **10** | 9× query per `pesticide_id` |
| After run 1 | **18** | **2** | 1× `whereIn()` + `GROUP BY` |
| After run 2 | **18** | **2** | sama |

Dua duplikat tersisa: `2x regions WHERE id IN` dan `2x commodities WHERE id IN` dari eager-load. Tidak disentuh karena di luar F-04.

### 5.3 Waktu server

| Sampel | Baseline segar (ms) | After 1 (ms) | After 2 (ms) |
|---|---:|---:|---:|
| 1 | 101,0 | 80,8 | 77,5 |
| 2 | 105,2 | 84,9 | 87,0 |
| 3 | 118,9 | 88,4 | 90,7 |
| **Median** | **105,2** | **84,9** | **87,0** |
| Median pooled after | — | **86,0 ms** (6 sampel) |  |

Selisih pooled: **−19,2 ms (−18,3%)**. Ini adalah perbaikan terukur pertama dalam rangkaian 9.10B, tetapi rentang sampel 77,5–118,9 ms masih lebar, jadi angka harus dibaca sebagai indikatif pada dev server Windows.

### 5.4 HTTP dan HTML

HTTP aktual setelah perubahan (`%TEMP%\simbpt-910b4-http.csv`):

| Sampel | HTTP code | `time_total` | `time_starttransfer` | Ukuran |
|---|---:|---:|---:|---:|
| 1 | 200 | 0,342233 | 0,341846 | 23.757 B |
| 2 | 200 | 0,325008 | 0,322214 | 23.757 B |
| 3 | 200 | 0,318615 | 0,318249 | 23.757 B |
| **Median** | **200** | **0,3250 dtk** | **0,3222 dtk** | **23.757 B** |

Baseline 9.10A adalah 0,475 dtk / 23,8 KB. Baseline HTTP segar tidak direkam sebelum perubahan, jadi perbandingan ini bersifat indikatif.

### 5.5 Query terberat sesudah perubahan

Dengan 2 warm-up, total waktu 18 query adalah **5,20 ms** (`%TEMP%\simbpt-910b4-heavy.log`):

1. `opt_attack_reports ORDER BY year, month, id DESC LIMIT 200` — **0,57 ms**
2. `regions WHERE is_active=? AND level IN (...) ORDER BY CASE ...` — **0,41 ms**
3. **Query stok batched** (`pesticide_batches ... WHERE pesticide_id IN (9 id) GROUP BY pesticide_id`) — **0,41 ms**
4. `app_notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 8` — **0,38 ms**
5. `dpi_reports ORDER BY year, month, id DESC LIMIT 200` — **0,37 ms**

Query stok batched menggantikan 9 query lama dan tetap berada di peringkat teratas, tetapi totalnya hanya ~5,2 ms dari ~86 ms request.

---

## 6. Kesetaraan Data dan Props

Perbandingan `%TEMP%\simbpt-910b4-baseline-props.json`, `...-after-props.json`, dan `...-after2-props.json` (kecuali `csrf_token`):

```
AFTER_PROPS_IDENTICAL=YES
AFTER2_PROPS_IDENTICAL=YES
```

| Field | Baseline | After | After 2 |
|---|---:|---:|---:|
| Ukuran props | 14.219 B | 14.219 B | 14.219 B |
| Jumlah `stockItems` | 9 | 9 | 9 |
| `available` | `[0,0,0,0,0,0,0,0,0]` | sama | sama |
| `records.data` | 0 | 0 | 0 |

Karena semua saldo lokal nol, kesetaraan nilai bukan nol dibuktikan oleh test regresi baru pada Bagian 4.3, bukan oleh props halaman lokal.

---

## 7. Test dan Regresi

| Pengujian | Perintah | Hasil | Status |
|---|---|---|---|
| Test terkait stok + dokumentasi | `php artisan test tests/Feature/AvailablePesticideBalancesBatchTest.php tests/Feature/StockLedgerTest.php tests/Feature/ActivityDocumentationTest.php` | **8 passed / 8**, 104 assertion | **PASS** |
| Suite PHP lengkap | `php artisan test` | **286 test, 284 passed, 2 skipped, 2967 assertion** | **PASS** |
| Test JS | `npm run test` | **46 passed / 46**, 8 file | **PASS** |
| TypeScript | `npm run types:check` | exit 0 | **PASS** |
| Build | `npm run build` | exit 0, 3288 module; warning bawaan `fontaine` dan `PLUGIN_TIMINGS` | **PASS (WARNING)** |
| Style PHP | `vendor\bin\pint --test` pada 3 file yang diubah | exit 0 | **PASS** |
| Log aplikasi | inspeksi `storage/logs/laravel.log` | 105 `local.ERROR` + 54 `testing.ERROR` = 159 historis; last write 12:03:01 +08, sebelum pekerjaan 20:xx | **PASS** — tidak ada entri baru |
| Log browser | inspeksi `storage/logs/browser.log` | 0 error tanggal 2026-11-25 | **PASS** |
| Ukuran DB | inspeksi file SQLite | 15.183.872 byte, tidak berubah | **PASS** |

---

## 8. Status per Kebutuhan

| Kebutuhan | Status | Bukti / catatan |
|---|---|---|
| Backup sebelum perubahan | **PASS** | Bagian 2 |
| Hanya `/dokumentasi-kegiatan` | **PASS** | Controller + helper stok yang dipakai halaman itu; halaman lain tidak diubah |
| Tidak mengubah UI, angka, alur, permission | **PASS** | Props identik; syarat akses dan field props sama |
| Analisis 26 query + 9 lookup + duplikat + expiry/reservation | **PASS** | Bagian 3 |
| Pastikan lookup stok benar-benar bisa digabung | **PASS** | SQL identik, hanya binding ID; helper lama yang tidak ekuivalen tidak dipakai |
| Optimasi minimal tanpa migrasi/DB/cache/index baru | **PASS** | Bagian 3.3 dan 4 |
| Query count turun | **PASS** | 26 → 18 |
| Duplicate count turun | **PASS** | 10 → 2 |
| Waktu server turun | **PASS** | 105,2 → 86,0 ms pooled; dengan catatan rentang noise |
| Query terberat teridentifikasi | **PASS** | Bagian 5.5 |
| Data stok/dokumentasi identik | **PASS** | Bagian 6 + test regresi nilai bukan nol |
| Test terkait lolos | **PASS** | 8/8 |
| Regression test lolos | **PASS** | PHP + JS + tsc + build + Pint |
| Produksi diverifikasi | **NOT APPLICABLE** | Lingkup lokal; produksi belum dideploy |
| Dapat dilanjutkan ke 9.10B.5 | **NOT APPLICABLE** | STOP setelah 9.10B.4 |

---

## 9. WARNING yang Dicatat

1. **Baseline HTTP segar tidak direkam sebelum perubahan.** Angka 0,475 dtk berasal dari 9.10A; 0,3250 dtk setelah perubahan bersifat indikatif.
2. **Data lokal tidak representatif untuk saldo bukan nol.** Semua 9 produk memiliki `available = 0`; test regresi baru menutup kasus saldo, reserved quantity, batch kedaluwarsa, dan produk tanpa batch.
3. **Rentang sampel server masih lebar.** 77,5–118,9 ms; perbaikan ~18,3% terukur tetapi tidak boleh dianggap konstan di semua lingkungan.
4. **Dua duplikat eager-load tersisa.** `regions` dan `commodities` tetap 2× karena di luar F-04 dan penggabungannya akan mengubah struktur `with()`.
5. **Artifact build ditulis ulang oleh `npm run build`.** Source frontend tidak diubah; warning `fontaine`/plugin timing bersifat bawaan.
6. **Pint menormalkan line ending `StockLedger.php` dari CRLF ke LF.** Tidak ada perubahan konten selain method baru; controller dan file test baru sudah LF.

---

## 10. Kesimpulan dan STOP

TAHAP 9.10B.4 **PASS WITH WARNINGS**. `/dokumentasi-kegiatan` turun dari **26 menjadi 18 query** dan duplikat dari **10 menjadi 2**, dengan **props identik persis** kecuali `csrf_token`, test regresi nilai stok bukan nol ditambahkan, dan seluruh test/regression lolos. Tidak ada perubahan migrasi, DB, cache, indeks, permission, UI, atau modul lain. Waktu server pooled membaik dari **105,2 menjadi 86,0 ms**, namun tetap dicatat dengan catatan noise dan baseline HTTP yang tidak segar.

**STOP di sini.** 9.10B.5 / F-05 (payload awal frontend) **belum dimulai**.

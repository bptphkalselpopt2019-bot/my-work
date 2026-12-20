# TAHAP 9.10B.3 — Optimasi Agregat Master Data (`/master-database`)

**Status akhir: PASS WITH WARNINGS**  
**Tanggal:** 2026-11-25  
**Lingkup:** hanya `app/Http/Controllers/MasterData/DashboardController.php` dan halaman `/master-database`.  
**Lanjutan dari:** 9.10B.1 (`/dashboard/brigade`) dan 9.10B.2 (`/log-aktivitas`).  
**Tidak dimulai:** 9.10B.4 / F-04 (`/dokumentasi-kegiatan`).

---

## 1. Ringkasan Eksekutif

| Metrik | 9.10A | Baseline segar 9.10B.3 | Sesudah 9.10B.3 | Status |
|---|---:|---:|---:|---|
| Query SQL per request | 43 | **43** | **15** (−28, −65,1%) | **PASS** |
| Query duplikat (normalisasi SQL penuh) | 10 | **10** | **0** (−100%) | **PASS** |
| Query agregat statistik | 36 + 1 duplikat kategori | **36 + 1** | **9** (−77,8%) | **PASS** |
| Waktu server median | 73,6 ms | **63,3 ms** | **66,3 ms** (run 1), **64,5 ms** (run 2), **65,4 ms** pooled | **WARNING** — tidak terbukti membaik |
| HTTP median | 0,292 dtk | tidak direkam ulang | **0,3240 dtk** | **WARNING** — indikatif |
| HTML | 18,9 KB | tidak direkam ulang | **18.919 B** | **PASS** — tidak berubah secara material |
| Props Inertia | — | baseline JSON | **identik persis** kecuali `csrf_token` | **PASS** |
| Test terkait Master Data | — | — | **40/40**, 379 assertion | **PASS** |
| Regresi lengkap | — | — | PHP 283 lolos / 2 skipped, JS 46/46, tsc/build/Pint lolos | **PASS** |

Optimasi berhasil secara struktural: 4 `COUNT` per 9 tabel disatukan menjadi **1 query agregat per tabel**, dan angka `summary.categories` diturunkan dari statistik `pesticide-categories` yang sudah dihitung. Tidak ada perubahan UI, permission, alur, migrasi, indeks, cache, atau struktur DB.

Warning utama sama seperti 9.10B.2: **waktu server lokal tidak turun secara terukur**. Total waktu 15 query hanya **4,11 ms** dari ~65 ms waktu request, sehingga biaya dominan berada di luar query.

---

## 2. Backup dan Bukti Awal

| Item | Nilai |
|---|---|
| Folder backup | `C:\Users\bptph_3f2bly8\AppData\Local\Temp\simbpt-910b3-backup-20261125-195301` |
| File backup | `DashboardController.php` |
| SHA256 sebelum | `0FFED6D40099400B17ADB7C5D138E2AD53F1B6FEC03CB065F500780F8B06E4A9` |
| SHA256 sesudah | `732E23DE252458A0266CB90CA817BD66FF3227CA8BBE5B82FD23B44AF2C03B64` |
| File sumber diubah | `E:\WEBApp\sim-bpt\app\Http\Controllers\MasterData\DashboardController.php` |
| Diff lengkap | `%TEMP%\simbpt-910b3-code.diff` |

Backup dibuat sebelum penyuntingan baris pertama kode. Tidak ada file lain yang disunting pada tahap ini.

---

## 3. Analisis Sebelum Perubahan

### 3.1 Komposisi 43 query

| No. raw | Grup query | Jumlah | Duplikat | Perlakuan | Status |
|---|---|---:|---:|---|---|
| 1–4 | Global/shared: notifikasi, keberadaan tabel `iso_personnel`, jabatan petugas, jumlah notifikasi belum dibaca | 4 | 0 | Dipertahankan | **NOT APPLICABLE** |
| 5–40 | 4× `COUNT` untuk 9 resource: `total`, `is_active=true`, `is_active=false`, `created_at>=cutoff` | 36 | 9 | **Digabung menjadi 9 query agregat per tabel** | **PASS** |
| 41 | `PesticideCategory::query()->count()` untuk `summary.categories` | 1 | 1 | **Diturunkan dari resource `pesticide-categories`** | **PASS** |
| 42–43 | `audit_logs` recent activity + eager-load `users` | 2 | 0 | Dipertahankan | **NOT APPLICABLE** |
| **Total** |  | **43** | **10** | 43 → 15 query, 10 → 0 duplikat | **PASS** |

Rincian 10 duplikat:
- 9 pasangan `count(*) ... where is_active = ?` pada 9 tabel ⇒ 9 duplikat.
- 1 pasangan `count(*) from pesticide_categories` antara statistik resource ke-4 dan `summary.categories` ⇒ 1 duplikat.

Ini persis sesuai F-03 pada 9.10A: *“43 query, 10 duplikat, 4 COUNT per 9 grup sumber daya.”*

### 3.2 Mengapa query-query ini benar-benar bisa digabung

1. **Tabel dan kolom identik per grup.** Semua 9 model yang dilewatkan ke `resourceStats()` memakai `is_active` dan `created_at`; ini dibuktikan oleh 36 query baseline yang semuanya valid.
2. **Filter identik.** Keempat `COUNT` dalam satu grup memakai model class yang sama dan `$cutoff` yang sama. Tidak ada filter tambahan, `JOIN`, atau scope berbeda di antara keempatnya.
3. **Semantik NULL dan tabel kosong dapat dipertahankan.** `CASE WHEN is_active = ? THEN 1 ELSE 0 END` secara eksplisit memisahkan `true` dan `false`; baris dengan `is_active IS NULL` tidak masuk keduanya, sama seperti `WHERE is_active = true/false`. `SUM` atas tabel kosong menghasilkan `NULL`, lalu `(int) null = 0`, sama seperti `COUNT(*) = 0`.
4. **Scope model tetap dipakai.** Query dibangun dengan `$modelClass::query()`, bukan `DB::table()`, sehingga global scope/soft delete (jika ada) perlakuan sama dengan `clone $query` sebelumnya.
5. **Timezone/tanggal tidak diubah.** Objek Carbon `$cutoff` dilewatkan langsung sebagai binding; Laravel Connection memformatnya dengan grammar yang sama seperti `where('created_at', '>=', $cutoff)` sebelumnya. Log mentah menunjukkan format binding identik, hanya timestamp berbeda karena waktu pengukuran berbeda.
6. **`categories` aman diturunkan.** `PesticideCategory::query()->count()` dan statistik resource `pesticide-categories` berasal dari tabel, scope, dan snapshot request yang sama; tidak ada write di antaranya. resources bersifat statis dan selalu memuat key `pesticide-categories`.

### 3.3 Yang sengaja tidak dilakukan

- Tidak menyatukan 9 tabel berbeda menjadi satu `UNION ALL`: itu refactor SQL lintas tabel dan berisiko mengubah kolom/scope. Rekomendasi 9.10A adalah **1 query agregat per tabel**, dan itu yang diterapkan.
- Tidak menambah cache, TTL, invalidation, atau `Cache::`.
- Tidak menambah indeks atau migrasi.
- Tidak mengubah `recentActivity()`, filter action, eager-load user, `ACTIVITY_LIMIT`, `RECENT_DAYS`, rute, middleware, atau component Inertia.
- Tidak menyentuh halaman lain, termasuk `/log-aktivitas` dan `/master-database` resource pages.

---

## 4. Perubahan Kode

### 4.1 `summary.categories`

```diff
-            'categories' => PesticideCategory::query()->count(),
+            'categories' => (int) ($resources->firstWhere('key', 'pesticide-categories')['total'] ?? 0),
```

`use App\Models\PesticideCategory;` tetap diperlukan karena masih dipakai di daftar resource baris 35.

### 4.2 `resourceStats()`

```diff
-        $query = $modelClass::query();
+        $stats = $modelClass::query()
+            ->selectRaw(
+                'COUNT(*) as total, '
+                .'SUM(CASE WHEN is_active = ? THEN 1 ELSE 0 END) as active, '
+                .'SUM(CASE WHEN is_active = ? THEN 1 ELSE 0 END) as inactive, '
+                .'SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as new',
+                [true, false, $cutoff],
+            )
+            ->first();
 
         return [
             'key' => $key,
             'label' => $label,
             'url' => route($routeName, $routeParams),
-            'total' => (clone $query)->count(),
-            'active' => (clone $query)->where('is_active', true)->count(),
-            'inactive' => (clone $query)->where('is_active', false)->count(),
-            'new' => (clone $query)->where('created_at', '>=', $cutoff)->count(),
+            'total' => (int) $stats->total,
+            'active' => (int) $stats->active,
+            'inactive' => (int) $stats->inactive,
+            'new' => (int) $stats->new,
         ];
```

Binding `true`/`false` dikonversi Laravel menjadi `1`/`0` persis seperti `where('is_active', true/false)` sebelumnya.

---

## 5. Pengukuran Sesudah

### 5.1 Protokol

Sama dengan 9.10A/9.10B: **1 warm-up + 3 sampel berurutan**, in-process Laravel HTTP kernel, session/cache `array`, login sebagai user ID 1, request `GET /master-database`. Query log diambil dari request Inertia (X-Inertia) agar props lengkap.

Script: `%TEMP%\simbpt-910b3-measure.php`.

### 5.2 Query count dan duplikat

| Putaran | Query | Duplikat (SQL penuh) | Struktur agregat |
|---|---:|---:|---|
| Baseline segar | **43** | **10** | 4× `COUNT` per 9 tabel + 1 count kategori |
| After run 1 | **15** | **0** | 1 query agregat per 9 tabel |
| After run 2 | **15** | **0** | sama |

Komposisi 15 query: 4 global/shared + 9 agregat resource + 2 recent activity.

**Catatan duplikat:** file `%TEMP%\simbpt-910b3-after-summary.json` dan `...-patterns.txt` menampilkan `duplicate_patterns = 8`. Itu artefak normalisasi skrip yang memotong SQL pada 160 karakter, sehingga klausa `from "nama_tabel"` tidak masuk pola dan 9 query agregat tampak identik. Normalisasi SQL penuh (`%TEMP%\simbpt-910b3-compare.php` / `...-compare.log`) menunjukkan **15 pola unik, 0 duplikat**. Angka kanonik pada laporan ini memakai normalisasi penuh, sama seperti baseline.

### 5.3 Waktu server

| Sampel | Baseline segar (ms) | After 1 (ms) | After 2 (ms) |
|---|---:|---:|---:|
| 1 | 47,7 | 60,8 | 63,5 |
| 2 | 63,3 | 66,3 | 64,5 |
| 3 | 69,3 | 77,8 | 72,2 |
| **Median** | **63,3** | **66,3** | **64,5** |
| Median pooled after | — | **65,4 ms** (6 sampel) |  |

Selisih pooled: **+2,1 ms (+3,3%)** terhadap baseline segar. Rentang sampel 47,7–77,8 ms menunjukkan noise dev server Windows yang besar. **Tidak ada klaim percepatan lokal.**

### 5.4 HTTP dan HTML

HTTP aktual setelah perubahan (`%TEMP%\simbpt-910b3-http.csv`):

| Sampel | HTTP code | `time_total` | `time_starttransfer` | Ukuran |
|---|---:|---:|---:|---:|
| 1 | 200 | 0,324022 | 0,323854 | 18.919 B |
| 2 | 200 | 0,323220 | 0,322995 | 18.919 B |
| 3 | 200 | 0,332868 | 0,332642 | 18.919 B |
| **Median** | **200** | **0,3240 dtk** | **0,3240 dtk** | **18.919 B** |

Baseline 9.10A adalah 0,292 dtk / 18,9 KB. Baseline HTTP segar sebelum perubahan tidak direkam, sehingga perbandingan ini hanya indikatif dan dipengaruhi kondisi dev server.

### 5.5 Query terberat sesudah perubahan

Dengan 2 warm-up, total waktu 15 query adalah **4,11 ms** (`%TEMP%\simbpt-910b3-heavy.log`):

1. `audit_logs ORDER BY created_at DESC LIMIT 8` — **0,63 ms**
2. `app_notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 8` — **0,40 ms**
3. `commodities` agregat — **0,33 ms**
4. `users WHERE id IN (?)` eager-load — **0,29 ms**
5. `regions` agregat — **0,28 ms**
6. `active_ingredients`, `users`, `work_units` agregat — **0,24 ms** masing-masing

Ini menjelaskan mengapa penghapusan 28 query tidak mengubah median request: query hanya sekitar **6%** dari ~65 ms waktu server. Manfaat utamanya adalah skalabilitas saat jumlah resource dan baris tabel bertambah.

---

## 6. Kesetaraan Data dan Props

Perbandingan file props (`%TEMP%\simbpt-910b3-baseline-props.json` vs `...-after-props.json`), kecuali `csrf_token`:

```
PROPS_IDENTICAL=YES
```

Ringkasan yang tetap sama:

| Field | Nilai |
|---|---:|
| `summary.total` | 106 |
| `summary.active` | 106 |
| `summary.inactive` | 0 |
| `summary.categories` | 11 |
| `summary.new` | 16 |
| `summary.groups` | 9 |

| Resource | total | active | inactive | new |
|---|---:|---:|---:|---:|
| commodities | 7 | 7 | 0 | 0 |
| opt-targets | 13 | 13 | 0 | 0 |
| pesticides | 9 | 9 | 0 | 0 |
| pesticide-categories | 11 | 11 | 0 | 0 |
| active-ingredients | 13 | 13 | 0 | 0 |
| regions | 31 | 31 | 0 | 0 |
| users | 11 | 11 | 0 | 5 |
| work-units | 0 | 0 | 0 | 0 |
| measurement-units | 11 | 11 | 0 | 11 |

`recentActivity`, `recentDays`, `auditHref`, `url`, dan `label` juga ikut identik dalam perbandingan JSON penuh. `csrf_token` berubah secara alami setiap request dan sengaja dikecualikan, konsisten dengan 9.10B.1/9.10B.2.

---

## 7. Test dan Regresi

| Pengujian | Perintah | Hasil | Status |
|---|---|---|---|
| Test terkait Master Data | `php artisan test tests/Feature/MasterData{Dashboard,UnitMasters,ResourcePage,Parity,History,Compatibility,Api,ActiveReference}Test.php` | **40 passed / 40**, 379 assertion | **PASS** |
| Suite PHP lengkap | `php artisan test` | **285 test, 283 passed, 2 skipped, 2963 assertion** | **PASS** |
| Test JS | `npm run test` | **46 passed / 46**, 8 file | **PASS** |
| TypeScript | `npm run types:check` | exit 0 | **PASS** |
| Build | `npm run build` | exit 0, 3288 module; warning bawaan `fontaine` dan `PLUGIN_TIMINGS` | **PASS (WARNING)** |
| Style PHP | `vendor\bin\pint --test app/Http/Controllers/MasterData/DashboardController.php` | exit 0 | **PASS** |
| Log aplikasi | inspeksi `storage/logs/laravel.log` | 105 `local.ERROR` + 54 `testing.ERROR` = 159 historis; last write 12:03:01 +08, sebelum pekerjaan 19:xx | **PASS** — tidak ada entri baru |
| Log browser | inspeksi `storage/logs/browser.log` | 0 error tanggal 2026-11-25 | **PASS** |
| Ukuran DB | inspeksi file SQLite | 15.183.872 byte, tidak berubah | **PASS** |

Test `MasterDataDashboardTest` secara eksplisit memvalidasi kategori aktif + nonaktif, total/active/inactive/categories/new, dan aktivitas audit; semua tetap lolos setelah agregasi.

---

## 8. Status per Kebutuhan

| Kebutuhan | Status | Bukti / catatan |
|---|---|---|
| Backup sebelum perubahan | **PASS** | Bagian 2 |
| Hanya `/master-database` | **PASS** | Satu controller; halaman lain tidak disentuh |
| Tidak mengubah UI, angka, alur, permission | **PASS** | Props identik; route/middleware/view tidak diubah |
| Analisis 43 query + 10 duplikat + scope + timezone/cutoff | **PASS** | Bagian 3 |
| Pastikan 4 `COUNT` benar-benar bisa digabung | **PASS** | Kolom, scope, dan binding identik; Bagian 3.2 |
| Optimasi minimal tanpa migrasi/DB/cache/index baru | **PASS** | Bagian 3.3 dan 4 |
| Query count turun | **PASS** | 43 → 15 |
| Duplicate count turun | **PASS** | 10 → 0 |
| Waktu server turun | **WARNING** | 63,3 → 65,4 ms pooled; tidak terbukti membaik |
| Query terberat teridentifikasi | **PASS** | Bagian 5.5 |
| Data dashboard master identik | **PASS** | Bagian 6 |
| Test Master Data lolos | **PASS** | 40/40 |
| Regression test lolos | **PASS** | PHP + JS + tsc + build + Pint |
| Produksi diverifikasi | **NOT APPLICABLE** | Lingkup lokal; produksi belum dideploy |
| Dapat dilanjutkan ke 9.10B.4 | **NOT APPLICABLE** | STOP setelah 9.10B.3 |

---

## 9. WARNING yang Dicatat

1. **Waktu server tidak membaik secara terukur.** Query hanya 4,11 ms dari ~65 ms; selisih median pooled +2,1 ms masih dalam noise. Optimasi tetap benar secara struktural dan bermanfaat saat data tumbuh, tetapi tidak boleh diklaim sebagai percepatan lokal.
2. **Baseline HTTP segar tidak direkam sebelum perubahan.** Angka 0,292 dtk berasal dari 9.10A; 0,3240 dtk setelah perubahan bersifat indikatif.
3. **Artefak normalisasi duplicate count.** Skrip pengukuran memotong SQL pada 160 karakter sehingga 9 query agregat tampak sebagai 8 duplikat; normalisasi SQL penuh membuktikan 0 duplikat.
4. **Artifact build ditulis ulang oleh `npm run build`.** Source frontend tidak diubah; warning `fontaine`/plugin timing bersifat bawaan.
5. **Data lokal masih sparse.** `work_units` kosong dan tidak ada baris `inactive` di dataset lokal; namun test fixture `MasterDataDashboardTest` mencakup kategori nonaktif dan tetap lolos, sehingga perlakuan `CASE ... = false` terverifikasi.
6. **Cutoff waktu berbeda antar putaran.** Binding `created_at >= ?` berubah secara alami mengikuti waktu request; nilai `new` tetap identik karena dataset tidak berubah selama pengukuran.

---

## 10. Kesimpulan dan STOP

TAHAP 9.10B.3 **PASS WITH WARNINGS**. `/master-database` turun dari **43 menjadi 15 query** dan duplikat dari **10 menjadi 0**, dengan **props identik persis** kecuali `csrf_token`, seluruh test/regression lolos, dan tidak ada perubahan migrasi, DB, cache, indeks, permission, UI, atau modul lain. Waktu server lokal tidak terbukti membaik dan dicatat sebagai warning, bukan FAIL.

**STOP di sini.** 9.10B.4 / F-04 (`/dokumentasi-kegiatan`, 9 query per produk) **belum dimulai**.

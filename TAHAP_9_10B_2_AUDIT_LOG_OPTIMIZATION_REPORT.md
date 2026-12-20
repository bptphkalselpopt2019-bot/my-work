# TAHAP 9.10B.2 — Audit Log Optimization Report

**Tanggal eksekusi:** 2026-11-25, 19:38–19:45 +08:00  
**Lingkup:** Hanya `GET /log-aktivitas` (`AuditController::index`). Modul lain tidak dioptimasi.  
**Interpretasi tahap:** F-02 dari `TAHAP_9_10A_PERFORMANCE_AUDIT_REPORT.md` — N+1 lookup target audit.  
**Status akhir:** **PASS WITH WARNINGS.**  
**STOP:** Laporan ini mengakhiri 9.10B.2. 9.10B.3 (F-03 Master Data) belum dimulai.

> Catatan: halaman `/master-database` yang sedang dibuka tidak disentuh. Itu adalah F-03 / 9.10B.3.

---

## 1. Executive Summary

Optimasi mengganti **20 query `find()` per 20 baris audit** dengan **6 query `whereIn()` yang dikelompokkan per `model_type`**. Hasil yang dikirim ke frontend tetap sama persis.

| Metrik | Baseline 9.10A (historis) | Baseline segar 9.10B.2 | Sesudah 9.10B.2 | Perubahan vs baseline segar |
|---|---:|---:|---:|---:|
| Query per request (in-process) | 27 | **27** | **13** | **−14 (−51,9%)** |
| Query duplikat | 14 | **14** | **0** | **−14 (−100%)** |
| Lookup target | 20× `find()` | **20× `find()`** | **6× `whereIn()`** | 20 → 6 |
| Waktu server median | 122,5 ms | **130,3 ms** | **132,2 ms** (run 1), **105,2 ms** (run 2), **131,4 ms** pooled | **tidak terbukti membaik** (+1,1 ms pooled) |
| HTTP median | 0,4386 dtk | tidak diukur ulang sebelum perubahan | **0,3974 dtk** | −9,4% vs 9.10A; indikatif |
| HTML | 34.818 B | 34.818 B | **34.818 B** | tidak berubah |
| Props `logs` (20 data + total 72) | — | snapshot baseline | **identik persis** (kecuali `csrf_token`) | PASS |

Kesimpulan penting: optimasi ini **berhasil secara struktural** (query dan duplikat turun setengah, duplikat hilang semua) dan **aman secara fungsional**, tetapi **tidak membuktikan peningkatan waktu server lokal**. Total waktu query aktual hanya sekitar **4,14 ms** dari ~130–132 ms waktu request, sehingga biaya dominan berada di luar query (bootstrap, Inertia, notifikasi/ISO global, render/dev overhead). Ini dicatat sebagai **WARNING**, bukan FAIL.

---

## 2. Backup dan Bukti Awal

| Item | Nilai |
|---|---|
| backup sebelum perubahan | `C:\Users\bptph_3f2bly8\AppData\Local\Temp\simbpt-910b2-backup-20261125-193849\AuditController.php` |
| SHA256 backup | `AEEA49B15F29F1CF11DDFDC7C0C6903FAE073F18EF31BEFADD61C51CCD65E772` |
| snapshot props sebelum | `%TEMP%\simbpt-910b2-baseline-props.json` (36.708 B, 20 data, total 72) |
| 27 query mentah sebelum | `%TEMP%\simbpt-910b2-baseline-raw.txt` |
| pola duplikat sebelum | `%TEMP%\simbpt-910b2-baseline-patterns.txt` |
| ringkasan timing sebelum | `%TEMP%\simbpt-910b2-baseline-summary.json` |
| bukti sesudah | `%TEMP%\simbpt-910b2-after-*.txt/json`, `%TEMP%\simbpt-910b2-after2-*.txt/json` |
| skrip pengukuran | seluruhnya di `%TEMP%`, tidak ada file pengukuran di workspace |

DB proyek tetap **15.183.872 byte**; tidak ada migrasi, tulisan DB, indeks, cache, atau perubahan skema.

---

## 3. Analisis Lengkap 27 Query Sebelum Optimasi

| No. raw | Grup query | Jumlah | Duplikat | Perlakuan 9.10B.2 | Status |
|---|---|---:|---:|---|---|
| 1–4 | Global/shared: notifikasi user, `sqlite_master` untuk `IsoPersonnel`, posisi ISO, hitung notifikasi belum dibaca | 4 | 0 | Dipertahankan | PASS |
| 5 | `COUNT(*) audit_logs` untuk pagination | 1 | 0 | Dipertahankan | PASS |
| 6 | `SELECT * audit_logs ORDER BY created_at DESC LIMIT 20 OFFSET 0` | 1 | 0 | Dipertahankan | PASS |
| 7 | Eager-load `users` (`where id in (1)`) | 1 | 0 | Dipertahankan | PASS |
| 8–27 | **20×** target lookup per baris: 8 `iso_test_requests`, 4 `iso_internal_audits`, 3 `iso_test_parameters`, 2 `iso_internal_audit_checklist_items`, 2 `iso_samples`, 1 `iso_internal_audit_programs` | 20 | **14** | **Digabung menjadi 6 query `whereIn()` per `model_type`** | PASS |
| **Total** |  | **27** | **14** | 27 → 13 query, 14 → 0 duplikat | **PASS** |

Rincian duplikat 14: `(8−1) + (4−1) + (3−1) + (2−1) + (2−1) + (1−1) = 7+3+2+1+1+0 = 14`.

ID yang berulang pada halaman baseline antara lain `IsoInternalAuditChecklistItem#12` (2×), `IsoInternalAudit#2` (4×), `IsoTestParameter#1` (3×), dan `IsoTestRequest`#2/#3/#4 (masing-masing 2×). Query lama mengambil baris yang sama berulang kali; batching mengambilnya sekali per tipe.

### Mengapa 20 lookup itu benar-benar bisa digabung

- Semua lookup berasal dari pasangan `model_type` + `model_id` yang sama untuk baris yang berulang. `find($id)` selalu mengembalikan baris yang sama dalam satu request.
- `AuditLog::isAllowedModelType()` tetap dipakai sebagai gerbang; `model_type` null/invalid dan `model_id` null tetap menghasilkan `target = null`, seperti sebelumnya.
- `whereIn('id', $ids)` memakai builder yang sama dengan `find()`, sehingga global scope/soft-delete perilaku tidak berubah.
- Tipe berbeda tidak disatukan menjadi satu query `UNION`; itu akan menjadi refactor SQL lintas tabel dan berisiko. Batch per tipe adalah optimasi minimal yang direkomendasikan 9.10A.
- `targetLabel()` tidak diubah: urutan atribut `name`, `title`, `trade_name`, `number`, `request_number`, `audit_code`, `event_code`, `code`, lalu fallback `#id` tetap sama.

### Filter, timezone, dan kondisi bisnis

| Aspek | Sebelum | Sesudah | Hasil |
|---|---|---|---|
| `search` | `description LIKE`, `action LIKE`, `orWhereHas('user', name LIKE)` | sama | Tidak berubah |
| `from` / `to` | `whereDate(created_at, >= / <=)` | sama | Tidak berubah; tetap memakai tanggal aplikasi (UTC) |
| `model_type`, `model_id`, `action`, `user_id` | filter langsung | sama | Tidak berubah |
| `per_page` | 5–100, default 20 | sama | Tidak berubah |
| Urutan | `latest()` (`created_at` desc) | sama | Tidak berubah |
| Pagination | `paginate()->withQueryString()` | sama, hanya `through()` dipindah setelah batch | Tidak berubah |
| `created_at` props | `toISOString()` | sama | Tidak berubah |
| `old_values`/`new_values` | cast array | sama | Tidak berubah |
| Permission/route | middleware rute `audit.index` | tidak disentuh | PASS |

---

## 4. File Diubah, Alasan Teknis, Before/After

| File | Alasan teknis | Before | After | Status |
|---|---|---|---|---|
| `app\Http\Controllers\AuditController.php` | Menghilangkan N+1 `find()` per baris audit | `$logs = ...->paginate()->withQueryString()->through(fn ($log) => self::resolveTarget($log))`; helper `resolveTarget()` memanggil `$type::query()->find($id)` | `$paginator = ...->paginate()->withQueryString()`; `$targets = self::resolveTargets($paginator->items())`; helper baru mengelompokkan ID per tipe lalu `whereIn()->get()`; `through()` memakai map target | **PASS** |
| `public/build/**` | Regenerasi oleh `npm run build` saat regression, bukan optimasi | artifact build | artifact ditulis ulang | **WARNING** — source frontend tidak diubah |
| Migrasi, DB, indeks, cache, model, route, middleware, frontend source | Tidak diperlukan | tidak berubah | tidak berubah | **NOT APPLICABLE** |

Ringkasan before:

```php
->through(function (AuditLog $log): array {
    $target = self::resolveTarget($log);
    // ...
});

private static function resolveTarget(AuditLog $log): ?Model
{
    // validasi ...
    return $type::query()->find($id);
}
```

Ringkasan after (`AuditController.php:26–110`):

```php
$paginator = AuditLog::query()
    // filter tetap sama
    ->latest()
    ->paginate((int) ($filters['per_page'] ?? 20))
    ->withQueryString();

$targets = self::resolveTargets($paginator->items());

$logs = $paginator->through(function (AuditLog $log) use ($targets): array {
    $target = $targets[self::targetKey($log->model_type, $log->model_id)] ?? null;
    // field props tetap sama
});

private static function resolveTargets(array $logs): array
{
    $idsByType = [];
    foreach ($logs as $log) {
        // guard isAllowedModelType() tetap sama
        $idsByType[$type][$id] = $id;
    }
    $targets = [];
    foreach ($idsByType as $type => $ids) {
        foreach ($type::query()->whereIn('id', $ids)->get() as $target) {
            $targets[self::targetKey($type, $target->getKey())] = $target;
        }
    }
    return $targets;
}
```

---

## 5. Pengukuran Sesudah

### 5.1 Query count dan duplikat

| Putaran | Query | Duplikat | Pola target |
|---|---:|---:|---|
| Baseline segar | 27 | 14 | 20× `find()` pada 6 tipe |
| After run 1 | **13** | **0** | 6× `whereIn()` per tipe |
| After run 2 | **13** | **0** | sama |

Query setelah perubahan (13): 4 global/shared + 2 audit pagination + 1 eager-load user + 6 batch target:
- `iso_internal_audit_checklist_items WHERE id IN (12)`
- `iso_internal_audits WHERE id IN (2,1)`
- `iso_internal_audit_programs WHERE id IN (2)`
- `iso_samples WHERE id IN (4,3)`
- `iso_test_requests WHERE id IN (5,4,3,2)`
- `iso_test_parameters WHERE id IN (1)`

### 5.2 Waktu server dan HTTP

Protokol: 1 warm-up + 3 sampel berurutan, in-process Laravel kernel, session/cache `array`.

| Sampel | Baseline segar (ms) | After 1 (ms) | After 2 (ms) |
|---|---:|---:|---:|
| 1 | 127,3 | 130,6 | 94,0 |
| 2 | 130,3 | 132,2 | 105,2 |
| 3 | 143,5 | 133,6 | 179,7 |
| **Median** | **130,3** | **132,2** | **105,2** |
| Median pooled after | — | **131,4 ms** (6 sampel) |  |

Interpretasi: selisih +1,1 ms terhadap baseline segar berada dalam noise; rentang sampel sangat lebar (94–179,7 ms). **Tidak ada klaim perbaikan waktu server.** Angka 9.10A (122,5 ms) juga tidak dibandingkan langsung karena kondisi dev server berbeda.

HTTP aktual setelah perubahan: `0.397448`, `0.329055`, `0.473373` dtk → **median 0,3974 dtk**, HTML tetap **34.818 B**. Baseline 9.10A adalah 0,4386 dtk; ini hanya indikatif karena HTTP sebelum perubahan tidak direkam ulang.

### 5.3 Query terberat

Dengan 1 warm-up, total waktu 13 query adalah **4,14 ms**; query teratas:
1. `audit_logs ORDER BY created_at DESC LIMIT 20 OFFSET 0` — 0,56 ms
2. `iso_test_requests WHERE id IN (?,?,?,?)` — 0,47 ms
3. `app_notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 8` — 0,42 ms
4. `iso_internal_audits WHERE id IN (?,?)` — 0,36 ms
5. `users WHERE id IN (1)` — 0,33 ms

Ini menjelaskan mengapa penghapusan 14 query tidak mengubah median request secara lokal: query hanya ~3% dari total waktu server. Manfaat utamanya adalah **skalabilitas** saat jumlah baris audit per halaman dan ukuran tabel target bertambah.

---

## 6. Kesamaan Data Audit

Perbandingan props Inertia baseline vs after, kecuali `csrf_token` yang dihasilkan ulang per sesi:

| Bagian props | Hasil |
|---|---|
| `logs.data` — 20 baris semua field (`id`, `user`, `action`, `description`, `model_type`, `model_id`, `old_values`, `new_values`, `ip_address`, `created_at`, `target_exists`, `target_label`) | **identik persis** |
| `logs.total` = 72 | **identik** |
| `logs` metadata pagination (`current_page`, `per_page`, `links`, dll.) | **identik** |
| `filters` | **identik** |
| Ukuran file props JSON | 36.708 B → 36.708 B |
| Run 1 dan run 2 | **`identical_excluding_csrf = true`**, `logs_identical = true` |

Contoh target yang hilang (`target_exists = false`, label fallback `Target tidak tersedia/arsip`) juga tetap sama, termasuk baris dengan `IsoInternalAuditChecklistItem#12`.

---

## 7. Test dan Regresi

| Pengujian | Perintah | Hasil | Status |
|---|---|---|---|
| Test terkait audit + akses | `php artisan test tests/Feature/ReferentialIntegrityValidationTest.php tests/Feature/RoleBoundaryTest.php tests/Feature/MasterDataHistoryTest.php tests/Feature/MasterDataResourcePageTest.php` | **16 passed / 16**, 128 assertion | **PASS** |
| Suite PHP lengkap | `php artisan test` | **285 test, 283 passed, 2 skipped, 2963 assertion** | **PASS** |
| Test JS | `npm run test` | **46 passed / 46**, 8 file | **PASS** |
| TypeScript | `npm run types:check` | exit 0 | **PASS** |
| Build | `npm run build` | exit 0, 3288 module; warning bawaan `fontaine`/plugin timing | **PASS (WARNING)** |
| Style PHP | `vendor\bin\pint --test app/Http/Controllers/AuditController.php` | exit 0 | **PASS** |
| Log aplikasi | inspeksi `storage/logs/laravel.log` | 105 `local.ERROR` + 54 `testing.ERROR` = 159 historis; last write 12:03:01 +08, sebelum pekerjaan 19:xx | **PASS** — tidak ada entri baru |
| Log browser | inspeksi `storage/logs/browser.log` | 0 error tanggal 2026-11-25 | **PASS** |

Test `ReferentialIntegrityValidationTest` secara khusus memvalidasi `target_exists=true` dengan label nama kategori dan `target_exists=false` dengan label fallback; keduanya lolos.

---

## 8. Status per Kebutuhan

| Kebutuhan | Status | Bukti / catatan |
|---|---|---|
| Backup sebelum perubahan | **PASS** | folder backup + SHA256 di Bagian 2 |
| Hanya `/log-aktivitas` | **PASS** | satu controller; `/master-database` tidak disentuh |
| Tidak mengubah UI, angka, alur, permission | **PASS** | props identik; rute/middleware tidak disentuh |
| Analisis 27 query + 20 lookup + duplikat + filter/timezone | **PASS** | Bagian 3 |
| Pastikan lookup duplikat benar-benar bisa digabung | **PASS** | ID berulang, guard dan label dipertahankan; Bagian 3 |
| Optimasi minimal tanpa migrasi/DB/cache/index baru | **PASS** | Bagian 4 |
| Query count turun | **PASS** | 27 → 13 |
| Duplicate count turun | **PASS** | 14 → 0 |
| Waktu server turun | **WARNING** | 130,3 → 131,4 ms pooled; tidak terbukti membaik secara lokal |
| Query terberat teridentifikasi | **PASS** | Bagian 5.3 |
| Data dashboard audit sama persis | **PASS** | Bagian 6 |
| Test audit/akses lolos | **PASS** | 16/16 |
| Regression test lolos | **PASS** | PHP + JS + tsc + build + Pint |
| Produksi diverifikasi | **NOT APPLICABLE** | lingkup lokal; produksi belum dideploy |
| Dapat dilanjutkan ke 9.10B.3 | **NOT APPLICABLE** | STOP setelah 9.10B.2 |

---

## 9. WARNING yang Dicatat

1. **Waktu server tidak membaik secara terukur.** Query hanya 4,14 ms dari ~131 ms; dominan biaya di luar query. Optimasi tetap benar secara struktural dan bermanfaat saat data tumbuh, tetapi tidak boleh diklaim sebagai percepatan lokal.
2. **Baseline HTTP segar tidak direkam sebelum perubahan.** Perbandingan 0,4386 dtk → 0,3974 dtk memakai angka 9.10A, sehingga bersifat indikatif dan dipengaruhi dev server Windows.
3. **Artifact build ditulis ulang oleh `npm run build`.** Source frontend tidak diubah; warning build bersifat bawaan.

---

## 10. Kesimpulan dan STOP

TAHAP 9.10B.2 **PASS WITH WARNINGS**. `/log-aktivitas` turun dari **27 menjadi 13 query** dan duplikat dari **14 menjadi 0**, dengan **props audit identik persis** dan seluruh test/regression lolos. Tidak ada migrasi, perubahan DB, cache, indeks, permission, UI, atau modul lain. Waktu server lokal tidak terbukti membaik dan dicatat sebagai warning.

**STOP di sini.** 9.10B.3 (F-03 agregat Master Data) tidak dimulai, tidak diukur, dan tidak diimplementasikan.

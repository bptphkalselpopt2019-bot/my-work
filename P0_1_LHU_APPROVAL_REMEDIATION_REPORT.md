# P0.1 — LHU Approval Bypass: Remediation Report

**Tanggal:** 2026-11-25  
**Lingkup:** P0.1 dari TAHAP 9.9 — menutup jalur penerbitan LHU tanpa pengesahan Kepala Laboratorium.  
**Status akhir P0.1:** **PASS (dengan risiko minor `WARNING`)**  
**Tidak dikerjakan:** P0.2 dan P0.3 menunggu konfirmasi Anda.

---

## 1. Temuan Awal — `PASS`

Bukti dari `TAHAP_9_9_ROUND1_SYSTEM_AUDIT_REPORT.md` INT-01/SEC-01:

- Rute aktif `routes/web.php:404-406` → `IsoTestRequestController::issueLhu()` (`iso.position:koordinator_administrasi`).
- `IsoTestRequest::canIssueLhu()` menerima status `pengujian_selesai` dan `menunggu_penerbitan_lhu`.
- `issueLhu()` menulis langsung `status = lhu_terbit` tanpa `lhu_approved_by_personnel_id` / `lhu_approved_at`.
- Alur sah `prepare → submit → approve` sudah di-test, tetapi tidak ada test untuk endpoint legacy.
- UI `Show.tsx` menampilkan kartu **“Terbitkan LHU (Alur Singkat)”**, memberi kesan jalur langsung tersedia.

Penelusuran tambahan pada putaran ini:

- Hanya **dua** lokasi yang menulis `STATUS_LHU_ISSUED`: `approveLhu()` (baris ~1424) dan `issueLhu()` (baris ~1549).
- `IsoTestRequestController::update()` hanya menerima field draft dan tidak dapat menulis `status`.
- `IsoTestRecordController::completeRequestWhenAllRecordsApproved()` hanya menulis `STATUS_TESTED`, bukan `lhu_terbit`.
- Tidak ada form/button aktif yang memanggil `issueLhu`; frontend service `laboratoryService.issueLhu()` hanya definisi/barrel, tanpa caller.

---

## 2. Penyebab Masalah — `PASS`

1. **Jalur legacy masih terdaftar** sebagai rute POST yang valid, sehingga request langsung dapat menulis status `lhu_terbit`.
2. **Guard model terlalu longgar**: `canIssueLhu()` tidak mensyaratkan bukti pengesahan.
3. **Kartu UI menyesatkan**: alur singkat ditampilkan sebagai opsi, padahal tata kelola yang disetujui adalah draft + pengesahan.
4. **Validasi pengesahan belum memfilter personel nonaktif**: `Rule::exists(...)->where('position', 'kepala_laboratorium')` tidak memeriksa `is_active`.

---

## 3. Solusi yang Diterapkan — `PASS`

| # | Perubahan | Alasan teknis |
|---|---|---|
| 1 | Rute `iso-17025.test-requests.issue-lhu` **dinonaktifkan** (dikomentari, tidak dihapus) di `routes/web.php`. | Menghilangkan jalur bypass dari HTTP. Baris asli dipertahankan sebagai catatan historis. |
| 2 | `issueLhu()` tetap ada tetapi **fail-closed** dengan `abort(404, ...)` pada baris pertama. | Defense in depth: jika dipanggil internal tidak sengaja, tetap menolak. Tidak ada kode yang dihapus. |
| 3 | `canIssueLhu()` diubah menjadi indikator **record historis yang sah**: hanya `lhu_terbit` dengan `lhu_approved_by_personnel_id` dan `lhu_approved_at` terisi. | Mencegah helper dipakai ulang sebagai izin publish sebelum pengesahan. |
| 4 | `approveLhu()` menambahkan `where('is_active', true)` pada validasi `approved_by_personnel_id`. | Pengesahan hanya sah dari Kepala Laboratorium aktif. |
| 5 | Kartu UI **“Terbitkan LHU (Alur Singkat)”** diganti dengan kartu **“LHU Historis”** yang hanya muncul pada record lama tanpa bukti pengesahan. | Menghilangkan kesan bahwa jalur singkat masih tersedia tanpa menghapus data/riwayat. |
| 6 | 3 test baru + 2 assertion audit trail ditambahkan. | Membuktikan penolakan bypass, penolakan personel nonaktif, penolakan tahap belum sah, dan kelangsungan data historis. |

Alur aktif sekarang: **prepare → submit approval → approve (Kepala Laboratorium) → terbit**. Tidak ada endpoint/field/DB baru.

---

## 4. File yang Berubah — `PASS`

| File | Perubahan |
|---|---|
| `E:\WEBApp\sim-bpt\routes\web.php` | Rute legacy `issue-lhu` dinonaktifkan + komentar alasan. |
| `E:\WEBApp\sim-bpt\app\Models\IsoTestRequest.php` | `canIssueLhu()` diperketat + docblock. |
| `E:\WEBApp\sim-bpt\app\Http\Controllers\IsoTestRequestController.php` | `issueLhu()` fail-closed; validasi `approved_by_personnel_id` aktif. |
| `E:\WEBApp\sim-bpt\resources\js\pages\Laboratory\TestRequests\Show.tsx` | Kartu alur singkat diganti kartu LHU historis. |
| `E:\WEBApp\sim-bpt\tests\Feature\IsoTestRequestWorkflowTest.php` | 3 test baru + assertion audit trail pada test approval. |

**Backup sebelum perubahan:**  
`C:\Users\BPTPH_~1\AppData\Local\Temp\simbpt-p01-backup-20261125-154016\`

Tidak ada migrasi, DML, perubahan schema, penghapusan data, atau perubahan konfigurasi produksi.

---

## 5. Pengujian yang Dilakukan — `PASS`

| Pengujian | Sebelum | Sesudah | Status |
|---|---|---|---|
| `php artisan test tests/Feature/IsoTestRequestWorkflowTest.php` | 35/35 lolos, 510 assertion, 33,2 s | **38/38 lolos, 545 assertion, 7,3 s** | PASS |
| `php artisan test` (seluruh PHP) | Baseline dokumen E5: 278 test / 276 lolos / 2 skipped / 2920 assertion | **281 test / 279 lolos / 2 skipped / 2955 assertion** | PASS |
| `npx tsc --noEmit` | — | Exit 0 | PASS |
| `npx vp test run` — JS | — | 8 file / **44/44 test** lolos | PASS |
| `php -l` 4 file PHP yang diubah | — | 4/4 tanpa syntax error | PASS |
| `php artisan route:list --json`filter `issue-lhu` | 1 rute aktif | **0 rute aktif** | PASS |

Skenario baru yang diuji:

1. `Route::has('iso-17025.test-requests.issue-lhu') === false`.
2. POST langsung ke URL legacy lama sebagai admin → **404**, status tetap `menunggu_penerbitan_lhu`, nomor LHU tidak berubah, `lhu_approved_by_personnel_id`/`lhu_approved_at` tetap null, **0** event `LHU diterbitkan`, **0** audit `iso_test_request.lhu_issued`.
3. Pengesahan dengan Kepala Laboratorium **nonaktif** → gagal validasi (`approved_by_personnel_id`), status tetap menunggu pengesahan.
4. Pengesahan pada permohonan berstatus `pengujian_selesai` → ditolak, tidak ada approval tersimpan.
5. Pengesahan sah → status `lhu_terbit`, **1** event `approve_lhu`, **1** audit log `iso_test_request.lhu_approved`.
6. LHU historis tanpa approval tetap `lhu_terbit`, props Inertia `can_issue_lhu = false`, dan tidak dimodifikasi.

Log bukti:

- `$env:TEMP\simbpt-p01-baseline.log`
- `$env:TEMP\simbpt-p01-after.log`
- `$env:TEMP\simbpt-p01-after2.log`
- `$env:TEMP\simbpt-p01-full-php-final.log`
- `$env:TEMP\simbpt-p01-tsc.log`
- `$env:TEMP\simbpt-p01-js.log`

---

## 6. Hasil Pengujian — `PASS`

| Requirement | Hasil |
|---|---|
| Telusuri seluruh endpoint/controller/service/pemanggil `issue-lhu` | PASS — 2 write site, 0 pemanggil UI aktif |
| Identifikasi seluruh jalur penerbitan LHU | PASS — legacy + alur approve; keduanya ditutup/ diselaraskan |
| Persetujuan divalidasi backend | PASS — `approveLhu()` memeriksa status, posisi, dan `is_active` |
| Pengguna tanpa kewenangan ditolak | PASS — non-admin bukan kepala lab ditolak middleware (test existing); admin tetap tunduk pada validasi ID kepala lab aktif |
| LHU tidak terbit sebelum persetujuan sah | PASS — legacy 404; approve hanya dari `menunggu_pengesahan_lhu` |
| Catatan historis dipertahankan | PASS — tidak ada DML; test record historis lolos |
| Audit trail diperiksa | PASS — event + audit log di-assert; bypass menghasilkan 0 keduanya |
| Endpoint legacy dinonaktifkan | PASS — `route:list` 0 match, POST langsung 404 |

---

## 7. Risiko yang Masih Tersisa — `WARNING`

1. **Generated route/action masih menyebut `issueLhu`** (`resources/js/routes/...`, `resources/js/actions/...`, `laboratory.service.ts`). Tidak ada caller dan rute sudah tidak ada, tetapi definisi generated belum diregenerasi. Disarankan regenerasi Wayfinder pada putaran terpisah setelah persetujuan. (`P3`)
2. **Admin bypass tetap berlaku** sesuai kebijakan sistem yang sudah ada: admin dapat mengirim `approved_by_personnel_id` Kepala Laboratorium aktif. Tidak diubah pada P0.1 agar tidak melanggar batas perbaikan. (`P1`, SEC-02)
3. **LHU historis tanpa approval sengaja dipertahankan** dan kini hanya ditandai di UI. Tidak ada rekonstruksi data historis. (`P3`)
4. **Belum ada smoke browser terautentikasi pasca-build** untuk memastikan kartu “LHU Historis” tampil. `tsc` dan test Inertia lolos; visual final masuk ke P0.3. (`P2`)

---

## Kesimpulan

**P0.1: PASS.** Jalur bypass LHU sudah dinonaktifkan pada level rute dan controller, validasi pengesahan diperketat, audit trail terbukti, dan data historis tidak diubah. Regression PHP dan JS seluruhnya lolos.

Saya berhenti di sini sesuai instruksi **satu per satu**. Silakan beri konfirmasi untuk melanjutkan ke **P0.2 — DPI & Serangan OPT**.

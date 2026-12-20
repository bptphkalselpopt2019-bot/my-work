# FASE 10.4 — Module & Workflow Stabilization Report

**Tanggal:** 2026-11-26  
**Workspace:** `E:\WEBApp\sim-bpt`  
**Otorisasi:** user menyetujui low-risk fixes + kebijakan default fail-closed  
**Perubahan DB/migrasi/akun/deploy:** TIDAK ADA

---

## 1. Executive Summary

FASE 10.4 menutup item stabilisasi yang dapat diselesaikan secara lokal tanpa mengubah data, akun, atau environment target. Lima kelompok perubahan diterapkan:

1. **D4‑02** — upload arsip ISO kini wajib lolos otorisasi per objek (`IsoAuthorization::canUploadArchive()`), bukan hanya gate jabatan.
2. **`master_data` grant** — dihapus dari daftar modul yang bisa diberikan; nilai lama di DB dibaca sebagai harmless dan tetap ditolak oleh route `role:admin`.
3. **Independensi hasil uji** — analis tidak dapat memverifikasi rekamannya sendiri; verifikator tidak dapat menyetujuinya sendiri.
4. **Low-risk fixes** — `csrf_token` ikut diredaksi, alias `/laporan/ekspor`, sidebar ISO tidak lagi mengarah ke 403 pasti, dan drift dokumentasi dikoreksi.
5. **Fixture test** — test yang sebelumnya memakai actor yang sama atau grant `master_data` diperbarui tanpa melemahkan aturan baru.

Verifikasi: targeted test 45/45 + 18/18 + 12/12 lolos, full suite 311 test (309 passed, 2 skipped) lolos di FASE 10.6, `tsc --noEmit` exit 0, Vitest 46/46, build 3.279 module sukses.

**Verdict:** `MODULE & WORKFLOW STABILIZATION COMPLETED WITH WARNINGS`. Warning adalah item kebijakan/workflow yang sengaja tidak diubah karena memerlukan keputusan produk atau environment target.

---

## 2. Perubahan Source

| No | Area | File | Perubahan |
|---:|---|---|---|
| 1 | D4‑02 | `app/Support/IsoAuthorization.php:228-258,314-327` | Helper `canUploadArchive()` + `hasUploadedArchive()`; admin bypass, active user/personnel, relatedness per request/record, prior uploader, default deny. |
| 2 | D4‑02 | `app/Http\Controllers\IsoRecordArchiveController.php:129-160,162-204` | `storeWorksheet()` dan `storeDocument()` memanggil helper sebelum validasi/penyimpanan; `abort(403)` untuk actor tak terkait. |
| 3 | D4‑02 | `tests/Feature/IsoArchiveAuthorizationTest.php` | 2 negative test upload lintas objek + positif owner/admin. |
| 4 | `master_data` | `app/Models/User.php:60-64,77-99` | `ACCESS_MODULES` hanya `iso`, `brigade`, `reporting`; `canAccessModule('master_data')` false; accessor menghapus nilai stale saat dibaca. |
| 5 | `master_data` | `app/Http/Controllers/UserController.php` | `Rule::notIn(['master_data'])` pada `store()` dan `update()`. |
| 6 | `master_data` | `resources/js/components/forms/UserForm.tsx` | Opsi dan initial value menyaring `master_data`. |
| 7 | Independensi | `app/Http/Controllers/IsoTestRecordController.php:468-489,529-546` | `verify()` menolak actor/analis yang sama; `approve()` menolak actor/verifikator yang sama. Tidak ada admin bypass untuk aturan ini. |
| 8 | Independensi | `tests/Feature/IsoTestRequestWorkflowTest.php` | Negative test same-user + fixture actor berbeda untuk alur valid. |
| 9 | D5‑01 | `config/inertia.php:107-115` | `csrf_token` masuk `devtools.redact.keys`. |
| 10 | Route | `routes/web.php:701-703` | Alias `GET laporan/ekspor` → `ReportController@export`; route/name lama tetap. |
| 11 | Sidebar | `resources/js/components/app-sidebar.tsx:192-205` | Non-admin dengan `iso` tanpa `auth.iso_position` diarahkan ke `/dashboard`. |
| 12 | Dokumen | `DEPLOYMENT_CHECKLIST.md:104,152`; `ADMIN_GUIDE.md:53-54,71-77` | `46/46 → 52/52`, `84 → 86`; instruksi `storage:link` yang kontradiktif dihapus. |
| 13 | Fixture | `tests/Feature/MasterDataParityTest.php:88,98` | Payload user parity memakai `['reporting','brigade']` menggantikan `master_data`. |

File generated Wayfinder (`resources/js/actions/**`, `resources/js/routes/**`) ikut berubah sebagai konsekuensi `vp build`, bukan perubahan logika.

---

## 3. Detail Kebijakan Fail-Closed

### 3.1 D4‑02 — upload arsip ISO

- Sebelum: `storeWorksheet()` dan `storeDocument()` hanya bergantung pada middleware `iso.position` (`routes/web.php:313-315,449-452`).
- Sesudah: `IsoAuthorization::canUploadArchive()` mengecek admin bypass, user aktif, personel aktif pada posisi yang diizinkan, hubungan dengan request/record (penerima, reviewer, analis, preparer/approver LHU, penandatangan, uploader sebelumnya), lalu default deny.
- Pengecualian inspeksi antrean verifikasi pada `canAccessArchive()` **tidak** dipakai untuk upload.
- Authorization terjadi sebelum validasi file: actor terlarang mendapat 403 meski file invalid.

### 3.2 `master_data`

- Route Master Data tetap `role:admin` (`routes/web.php:483,545-563,610-637`).
- Stale `access_modules=['master_data']` di DB tidak dihapus; dibaca sebagai `[]`/tanpa `master_data`, tetap 403, dan tidak muncul di menu/props.
- Admin tetap memiliki akses penuh melalui `role:admin`, bukan melalui modul.

### 3.3 Independensi hasil uji

- `verify()`: menolak bila personel analis terhubung ke user yang sama, atau `analyst_personnel_id` sama dengan personel verifikator yang dipilih.
- `approve()`: menolak bila personel verifikator terhubung ke user yang sama, atau `verified_by_personnel_id` sama dengan personel approver.
- Record lama tanpa `analyst_personnel_id` / `verified_by_personnel_id` tidak dapat diaitribusi ulang; aturan tidak dipaksakan retroaktif.

---

## 4. Verifikasi

| Gate | Hasil |
|---|---|
| `pest tests/Feature/IsoArchiveAuthorizationTest.php tests/Feature/IsoTestRequestWorkflowTest.php` | 45 test / 586 assertion, exit 0 |
| `pest tests/Feature/UserModuleAccessTest.php tests/Feature/MasterDataResourcePageTest.php` | 18 test / 127 assertion, exit 0 |
| `pest --filter UserModuleAccessTest` | 12 test / 85 assertion, exit 0 |
| Full suite (lihat FASE 10.6) | 311 test, 309 passed, 2 skipped, 3118 assertion, exit 0 |
| `tsc --noEmit` | exit 0 |
| `vp test run` | 8 file / 46 test, exit 0 |
| `vp build` | 3.279 module, exit 0 |
| `route:list --json` | 349 entri; alias `laporan/ekspor` dan `laporan/export` sama-sama ada |
| DB post-check | hash `CBB568…`, integrity `ok`, FK 0, 52/52 migrasi — tidak berubah |

Storage untuk test penuh diisolasi ke `%TEMP%\opencode\sim-bpt-fase106-storage`; tidak ada penulisan test ke `storage/` workspace pada gate penuh.

---

## 5. Item yang Sengaja Tidak Diubah

| Item | Alasan |
|---|---|
| Auditor dapat mengaudit area sendiri | Perlu kebijakan independensi audit terpisah dari hasil uji |
| Approval/distribusi dokumen mutu | Perlu keputusan produk dan alur persetujuan penerima |
| Submit mutasi Brigade, verifikasi/distribusi/BAST | Membutuhkan akun Brigade terverifikasi dan environment uji disetujui |
| Audit pembuatan laporan OPT/DPI, cabang tolak/revisi/batal | Perlu keputusan workflow + test baru |
| Permohonan stok tanpa test, delete tanpa audit | Perlu test khusus |
| NIP duplikat, akun demo, wajib ganti password | Menyangkut data akun; tidak diubah tanpa persetujuan terpisah |
| Registrasi Fortify, `1bridage`, atribut `required` native | Perlu keputusan UX/produk |
| CSP `'unsafe-inline'`, SSR, header target, DevTools target | Bergantung environment produksi |
| Flag prototipe DPI/Serangan OPT | Sudah `false`; route tetap 200 placeholder sebagai residual W‑03 |
| Data UAT, pivot `37`, artefak `151` | HOLD sesuai constraint owner |

---

## 6. Kesimpulan

Stabilisasi modul/workflow lokal selesai dengan warnings. E‑01, D4‑02, `master_data`, independensi hasil uji, D5‑01, alias ekspor, sidebar ISO, dan drift dokumentasi tidak lagi menjadi blocker teknis lokal. Blocker yang tersisa bersifat kebijakan/target dan dibawa ke FASE 10.7.

**Verdict:** `MODULE & WORKFLOW STABILIZATION COMPLETED WITH WARNINGS`. Tidak ada deployment dan tidak ada go/no-go yang ditandatangani.

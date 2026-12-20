# Tahap 9.11B.3 — Laporan Remediasi Aksesibilitas (WCAG 2.2 AA)

**Tanggal:** 26 November 2026  
**Lingkup:** Remediasi aksesibilitas berbasis `TAHAP_9_11A_UI_UX_AUDIT_REPORT.md`, `TAHAP_9_11B_1_UI_UX_REMEDIATION_REPORT.md`, dan `TAHAP_9_11B_2_UI_UX_REMEDIATION_REPORT.md`, dengan verifikasi ulang pada kode dan situs saat ini. Maksimal **5 grup isu terisolasi**.  
**Lingkungan uji:** `https://sim-bpt.test` (lokal, `APP_ENV=local`, `APP_DEBUG=true`), PHP 8.4.27, SQLite, Chrome headless 157 via CDP port `9223`. Akun admin `admin@admin.com / 123456`; cookie `%TEMP%\simbpt-911a-fresh-cookies.txt` dan `%TEMP%\simbpt-911a-empty-cookies.txt`.  
**Kesimpulan akhir:** **PASS WITH WARNINGS**.

---

## 1. Status tahap

| Item | Status |
|---|---|
| Audit ulang 9.11A + Batch 1 + Batch 2 | **Selesai** — kode dan browser diverifikasi ulang, tidak mengasumsikan temuan lama masih berlaku |
| Isu aksesibilitas baru/bertahan yang ditemukan | 11 pengamatan; 5 dipilih, 6 masuk backlog |
| Grup isu dipilih dan dikerjakan | **5 dari maksimal 5**: tab keyboard, `required` programatik, error auth, disclosure log, kontrol AI Assistant |
| Hasil per grup | Kelimanya **fixed & verified** di browser dan/atau test otomatis |
| P0 / Critical blocker | **0** |
| Regresi P1-06, P1-07, P1-02, P1-03, P1-04, P1-08 | **Tidak teramati** |
| P1 lama tetap OPEN | **P1-01, P1-05, P1-09** — sengaja tidak diubah |
| TypeScript / build / Vitest / PHP test | **Semua PASS** |
| Console browser | 0 error, 0 warning, 0 exception pada seluruh probe |
| Backend log | Tidak ada error aplikasi baru; hanya 3 entri dari perintah diagnostik `route:list --columns` yang salah opsi |
| Keputusan akhir | **PASS WITH WARNINGS** |
| STOP | Berlaku setelah laporan ini; tidak ada 9.11B.4, P2 refinement, cleanup, refactor, atau perubahan scope |

---

## 2. Referensi

| Referensi | Kegunaan |
|---|---|
| `TAHAP_9_11A_UI_UX_AUDIT_REPORT.md` | Sumber temuan awal; status aksesibilitas awal **FAIL** |
| `TAHAP_9_11B_1_UI_UX_REMEDIATION_REPORT.md` | Bukti penutupan P1-06, P1-07, P1-02 |
| `TAHAP_9_11B_2_UI_UX_REMEDIATION_REPORT.md` | Bukti penutupan P1-03, P1-04, P1-08; P1-01/05/09 tetap OPEN |
| Backup sebelum perubahan | `%TEMP%\simbpt-20261126-911b3-backup\` — 10 file sumber |
| Probe DOM/viewport sebelum | `%TEMP%\simbpt-911b3-before-{desktop,tablet,mobile,anon-desktop,anon-mobile}.json` |
| Probe DOM/viewport sesudah | `%TEMP%\simbpt-911b3-after-{desktop,tablet,mobile,anon-desktop,anon-mobile}.json` |
| Probe keyboard | `%TEMP%\simbpt-911b3-keyboard-{before,after2}.json`, `%TEMP%\simbpt-911b3-focus-after3.json`, `%TEMP%\simbpt-911b3-shift-*.json` |
| Probe formulir | `%TEMP%\simbpt-911b3-form-{before,after}.json` |
| Probe interaksi dinamis | `%TEMP%\simbpt-911b3-interaction-after.json` |
| Audit area WCAG 2.2 AA | Keyboard, semantic HTML/landmark/heading, accessible name, form label/required/error, focus visibility, target size, state/relationship ARIA, kompatibilitas screen reader **berdasarkan source/DOM saja** |

Tidak ada tooling aksesibilitas (`axe`, `pa11y`, `jest-axe`) yang terpasang di `package.json`; tidak ada paket baru yang ditambahkan.

---

## 3. Temuan ditemukan

| ID | Prioritas | Temuan | Bukti singkat | Dipilih? |
|---|---|---|---|---|
| A11Y-01 | **P1 — task-blocking** | Tab kustom pada detail komoditas tidak bisa dijangkau dengan keyboard selain tab aktif; tidak ada Arrow/Home/End. | `/komoditas/1`: 4 dari 5 tab `tabIndex=-1`; ArrowRight tidak mengubah fokus/selected/panel. | **Ya** |
| A11Y-02 | **P1** | Marker `*` pada `Field(required)` hanya visual; kontrol tidak mendapat `aria-required`. | `/bahan-aktif`: 1 field; `/pestisida/tambah`: 7 field dengan `*` tetapi tanpa required state. | **Ya** |
| A11Y-03 | **P1 — task-blocking** | Error formulir auth tidak ber-id, tidak `role="alert"`, tidak `aria-describedby`/`aria-invalid`. | `/forgot-password`: error “The email field is required.” muncul sebagai `<p>` tanpa atribut aksesibilitas. | **Ya** |
| A11Y-04 | **P1** | 20 tombol disclosure di `/log-aktivitas` hanya mengandalkan `title`, tanpa nama kontekstual, `aria-expanded`, `aria-controls`, dan berukuran 20×20. | `buttonMissingName=20` sebelum perubahan pada 3 viewport; target 20×20. | **Ya** |
| A11Y-05 | **P1** | Kontrol ikon AI Assistant hanya `title`; tombol hapus `opacity-0` sampai hover sehingga tidak terlihat saat fokus keyboard; tombol kirim tidak punya nama ARIA. | `/ai-assistant`: `buttonMissingName=2`, `linkMissingName=1`; fokus keyboard pada tombol hapus menghasilkan `opacity: 0`. | **Ya** |
| A11Y-06 | P2 | Menu mobile publik tidak punya `aria-controls`/id panel, tidak menutup dengan Escape, dan fokus tidak dikembalikan setelah tautan menutup panel. | Source `public-header.tsx:103-169`. | Tidak — backlog |
| A11Y-07 | P2 | Beberapa kontrol ikon lain masih hanya `title`, mis. “Hapus bahan” di `/dokumentasi-kegiatan`. | `buttonMissingName=1` sebelum dan sesudah pada halaman tersebut. | Tidak — backlog |
| A11Y-08 | P2 | Segmented mode buttons pada beberapa halaman tidak punya `aria-pressed`/peran state. | Source: `Brigade/Verification/Show.tsx`, `StockRequests/Show.tsx`, `Reports/Index.tsx`. | Tidak — backlog |
| A11Y-09 | P2 | Setelah error validasi server, fokus tidak dipindahkan ke field bermasalah. | Probe `/forgot-password`: fokus tetap pada tombol submit setelah error. | Tidak — backlog |
| A11Y-10 | P3 | Dua `<nav>` publik tidak diberi nama landmark; target kecil lain masih ada di beberapa halaman. | Source `public-header.tsx:52,119`; counts `smallTargets` unchanged di halaman lain. | Tidak — backlog |
| A11Y-11 | P3 | P1-01/P1-05/P1-09 tetap OPEN, tetapi bukan isu WCAG murni. | Lihat bagian 6 dan 16. | Tidak |

Tidak ada **Critical blocker** baru: tidak ada halaman yang benar-benar tidak dapat diselesaikan secara keseluruhan; namun A11Y-01, A11Y-03, A11Y-04, dan A11Y-05 bersifat task-blocking untuk alur tertentu.

---

## 4. Temuan yang tidak lagi relevan

| Temuan lama | Status verifikasi saat ini | Keputusan |
|---|---|---|
| P1-06 skip link tidak ada | **Tidak lagi relevan.** Skip link “Lewati ke konten utama” hadir di semua halaman yang diuji pada 1366×768, 768×1024, 390×844; Tab pertama fokus ke skip link, Enter memindahkan fokus ke `MAIN#main-content`. | Tidak diubah |
| P1-07 kontrol tanpa nama (paginasi, textarea AI) | **Tidak lagi relevan.** Nama paginasi seperti “Halaman sebelumnya” dan label textarea “Pertanyaan untuk asisten” masih ada; `linkMissingName=0` pada halaman yang diuji kecuali temuan A11Y-05 yang baru diperbaiki. | Tidak diubah, kecuali perbaikan lanjutan A11Y-05 |
| P1-02, P1-03, P1-04, P1-08 | **Masih tertutup.** `fieldMissingLabel=0` pada `/permohonan/buat` dan `/dokumentasi-kegiatan`; required select “Penanggung Jawab Penerimaan” masih `required=true`; interaksi tambah/hapus baris dinamis masih menghasilkan aria-label item yang benar. | Tidak diubah |
| `/login` 16×16 button tanpa label (false positive 9.11A) | **Masih false positive.** `button#remember role="checkbox"` memiliki `<Label htmlFor="remember">Ingat saya di perangkat ini</Label>`. Inspector menghitung `fieldMissingLabel=1` karena probe tidak membaca label pada button. | Tidak diubah |
| P1-01 menu “Referensi Pengendalian OPT” | Masih OPEN, tetapi terkait kebijakan role/akses, bukan WCAG. | Tidak dipilih |
| P1-05 enam form aset tanpa `processing` guard | Masih OPEN, tetapi terkait race/double-submit dan business logic, bukan aksesibilitas. | Tidak dipilih |
| P1-09 footer publik tidak difilter | Masih OPEN, tetapi terkait keputusan produk/visibilitas modul, bukan nama/state kontrol. | Tidak dipilih |

---

## 5. Isu yang dipilih

| Grup | Isu | Alasan isolasi | Perubahan inti |
|---|---|---|---|
| G1 | A11Y-01 — keyboard tab kustom | Satu komponen bersama (`components/ui/tabs.tsx`), satu call site aktif | Roving tabindex + ArrowLeft/ArrowRight/Home/End + fokus ke tab berikutnya |
| G2 | A11Y-02 — required programatik | Satu helper bersama (`components/sim/form.tsx`) | `Field(required)` menyuntik `aria-required` tanpa mengubah native validation |
| G3 | A11Y-03 — error auth | Satu komponen `InputError` + 5 halaman auth | `role="alert"`, id error, `aria-describedby`, `aria-invalid`, nama untuk OTP/recovery |
| G4 | A11Y-04 — disclosure log | Satu halaman `System/AuditLog/Index.tsx` | aria-label kontekstual, `aria-expanded`, `aria-controls`, target 24×24, panel selalu ada dengan `hidden` |
| G5 | A11Y-05 — kontrol AI Assistant | Satu halaman `System/Assistant/Index.tsx` | aria-label, fokus terlihat, target 24×24, error textarea terhubung |

Lima grup ini saling terpisah: tidak ada grup yang mengubah permission, role, database, migrasi, rute, controller, business logic, workflow, atau fitur baru.

---

## 6. Alasan prioritas

1. **Task-blocking lebih dulu.** Tab yang tidak dapat dijangkau (G1), error yang tidak dapat diidentifikasi programatik (G3), dan kontrol yang tidak Named/berstate (G4, G5) menghalangi penyelesaian tugas pengguna keyboard/AT.
2. **Dampak luas dengan diff kecil.** G2 memperbaiki semua `Field(required)` tanpa menyentuh tiap form; G3 memperbaiki pola auth yang dipakai berulang.
3. **Aman dan memakai pola existing.** Perubahan memakai atribut ARIA standar, `role="alert"`, dan kelas `focus-visible:ring-*` yang sudah dipakai komponen lain. Tidak ada dependency baru.
4. **Tidak memilih P1 lama.** P1-01 memerlukan keputusan sembunyikan-vs-read-only (role/permission), P1-05 memerlukan enam state submit dan berisiko race (business logic), P1-09 memerlukan keputusan produk untuk footer publik. Ketiganya bukan perbaikan aksesibilitas murni dan dilarang oleh batas scope.
5. **Backlog sengaja tidak diambil.** A11Y-06 sampai A11Y-11 nyata tetapi lebih rendah urgensinya, menyentuh banyak halaman, atau memerlukan keputusan desain/fokus yang lebih luas dari 5 grup yang diizinkan.

---

## 7. Root cause

| Grup | Root cause |
|---|---|
| G1 | `TabsTrigger` memakai `role="tab"` dan `tabIndex={active ? 0 : -1}` tetapi tidak mengimplementasikan keyboard interaction pattern WAI-ARIA; komponen ini ditulis manual, bukan Radix Tabs. |
| G2 | `Field` hanya merender `*` visual dan menyuntik `id`, `aria-describedby`, `aria-invalid`; tidak pernah menyuntik `aria-required`. |
| G3 | `InputError` hanya `<p>` tanpa id/role; caller auth tidak menghubungkan error ke input melalui `aria-describedby` dan tidak menandai `aria-invalid`. |
| G4 | Kolom expand pada tabel log memakai tombol ikon dengan `title` saja, state disimpan di React tanpa cerminan ARIA, dan panel detail dirender kondisional sehingga `aria-controls` tidak bisa ditambahkan valid. |
| G5 | Tombol/link ikon mengandalkan `title`; tombol hapus memakai `opacity-0 group-hover:opacity-100` tanpa `focus-visible`, dan error textarea tidak memiliki id/describedby. |

---

## 8. Perubahan

- **G1:** `TabsTrigger` kini menerima `onKeyDown`, menangani ArrowLeft/ArrowRight/Home/End, mencari tab sibling melalui `[role="tab"]:not([disabled])`, memanggil `setValue` untuk nilai tab berikutnya, lalu memindahkan fokus. `data-value` ditambahkan sebagai sumber nilai; `onClick` dan `onKeyDown` caller tetap dipanggil.
- **G2:** `Field` menghitung `ariaRequired` dari prop `required` atau `aria-required` child, lalu menyuntikkannya ke elemen melalui `cloneElement`. Native `required` sengaja tidak ditambahkan agar alur validasi tidak berubah.
- **G3:** `InputError` merender `role="alert"` dan menerima `id`. Login, ForgotPassword, ResetPassword, ConfirmPassword, dan TwoFactorChallenge kini memberi id unik pada error, `aria-invalid`, dan `aria-describedby` pada kontrol terkait. Input OTP dan recovery code juga diberi `aria-label`.
- **G4:** Tombol log diberi `aria-label` yang menyertakan ID log dan state, `aria-expanded`, `aria-controls`, serta kelas focus-visible dan ukuran 24×24. Panel detail selalu dirender dengan `hidden={expanded !== row.id}` agar referensi `aria-controls` valid.
- **G5:** Link “Percakapan baru”, tombol hapus, dan tombol kirim diberi `aria-label`; tombol hapus diberi `focus-visible:opacity-100`, `focus-visible:text-rose-600`, ring 2px, dan ukuran 24×24; error textarea diberi id, `role="alert"`, serta dihubungkan lewat `aria-describedby`/`aria-invalid`.

Tidak ada perubahan pada permission/role, database/migration, route, controller, model, business logic, dependency, atau konfigurasi. `vite.config.ts` tetap pada SHA-256 `5CF1B7BAAE7F7AAFB481D96F6011D5EA9E086D073CB3B938696789E564A90CC2`.

---

## 9. File yang diubah

| File | Grup |
|---|---|
| `resources/js/components/ui/tabs.tsx` | G1 |
| `resources/js/components/sim/form.tsx` | G2 |
| `resources/js/components/input-error.tsx` | G3 |
| `resources/js/pages/UserManagement/Auth/Login.tsx` | G3 |
| `resources/js/pages/UserManagement/Auth/ForgotPassword.tsx` | G3 |
| `resources/js/pages/UserManagement/Auth/ResetPassword.tsx` | G3 |
| `resources/js/pages/UserManagement/Auth/ConfirmPassword.tsx` | G3 |
| `resources/js/pages/UserManagement/Auth/TwoFactorChallenge.tsx` | G3 |
| `resources/js/pages/System/AuditLog/Index.tsx` | G4 |
| `resources/js/pages/System/Assistant/Index.tsx` | G5 |

`public/build/**` dan wayfinder types regenerasi otomatis oleh `npm run build`; bukan edit manual. Backup ke-10 file sumber tersimpan di `%TEMP%\simbpt-20261126-911b3-backup\`. Workspace bukan repository Git, sehingga perubahan tetap uncommitted.

---

## 10. Sebelum / sesudah

| Pengukuran | Sebelum | Sesudah |
|---|---|---|
| `/komoditas/1` tab yang tidak bisa difokus | 4 dari 5 (`tabIndex=-1`) | 0; roving tabindex, ArrowRight fokus+select “Deskripsi”, Home kembali ke “Identitas” |
| `/komoditas/1` panel setelah ArrowRight | `identitas` visible, `deskripsi` hidden | `identitas` hidden, `deskripsi` visible |
| `/bahan-aktif` field `*` tanpa programmatic required | 1 | 0; 1 `aria-required="true"` |
| `/pestisida/tambah` field `*` tanpa programmatic required | 7 | 0; 7 `aria-required="true"` |
| `/forgot-password` error | `<p>` tanpa id/role; input tanpa `aria-invalid`/`describedBy` | `id="email-error"`, `role="alert"`, input `aria-invalid="true"`, `describedBy="email-error"`, `aria-required="true"` |
| `/log-aktivitas` visible button tanpa nama | 20 pada 1366×768, 768×1024, 390×844 | 0 pada ketiganya |
| `/log-aktivitas` tombol expand | 20×20, tanpa aria-expanded/controls | 24×24, `aria-expanded`, `aria-controls="log-detail-<id>"`, nama kontekstual |
| `/log-aktivitas` `smallTargets` | 22 desktop, 23 tablet, 22 mobile | 2 desktop, 3 tablet, 2 mobile |
| `/ai-assistant` button/link tanpa nama | 2 button + 1 link | 0 + 0 |
| `/ai-assistant` tombol hapus saat fokus keyboard | `opacity: 0`, 14×14 | `opacity: 1`, ring 2px, 24×24 |
| `/ai-assistant` `smallTargets` desktop | 3 | 2 |
| Skip link, h1, main, duplicate ids | Stabil | Stabil; `h1=1`, `main#main-content` ada, `duplicateIds=0` |
| `/login` probe false positive | `fieldMissingLabel=1` | `fieldMissingLabel=1` — tidak diubah, sudah dibuktikan labeled |

---

## 11. Hasil keyboard

| Uji | Hasil |
|---|---|
| Tab pertama `/dashboard` (1366×768) | Fokus “Lewati ke konten utama”, `focusVisible=true`, ring `oklch(...)` 2px |
| Enter pada skip link | `document.activeElement` menjadi `MAIN#main-content` |
| Shift+Tab dari “Asisten AI” | Kembali ke “DASHBOARD” → “Dasbor” → logo, urutan terbalik benar dan focus ring tetap terlihat |
| Radix dropdown “Notifikasi” | Enter/klik membuka; Escape menutup dan mengembalikan fokus ke trigger dengan ring terlihat; `aria-expanded=false` setelah Escape |
| Tab kustom `/komoditas/1` | Sebelum: ArrowRight tidak berpindah. Sesudah: ArrowRight → tab “Deskripsi”, `aria-selected=true`, panel berubah; ArrowLeft/Home/End mengikuti pola roving; Enter/Space mengaktifkan tab fokus |
| Disclosure `/log-aktivitas` | Enter dan Space keduanya membuka panel, `aria-expanded=false→true`, label berubah menjadi “Sembunyikan detail perubahan log 113”, fokus tetap di tombol; Space/Enter berikutnya menutup |
| AI Assistant | Tab ke tombol “Hapus percakapan hai” menunjukkan `opacity: 1`, `focusVisible=true`, ring 2px; tidak ada focus trap; tombol tidak diaktifkan saat pengujian fokus |
| Form auth `/login` | autoFocus email; Tab → password → “Ingat saya di perangkat ini” → tombol masuk; Shift+Tab membalik urutan |
| Escape dialog/modal | Tidak ada dialog baru yang diuji pada perubahan ini; dialog existing memakai Radix `Dialog` dengan focus management bawaan (bukti source, bukan pengujian screen reader) |

Tidak ditemukan focus trap pada halaman yang diuji. Arrow key hanya relevan pada tab kustom dan diperbaiki di sana.

---

## 12. Hasil viewport

| Viewport | Halaman | Hasil |
|---|---|---|
| 1366×768 | `/dashboard`, `/log-aktivitas`, `/permohonan/buat`, `/dokumentasi-kegiatan`, `/iso-17025/permohonan-pengujian/tambah`, `/ai-assistant`, `/`, `/settings/profile`, `/login`, `/forgot-password` | `h1=1`, `main#main-content` ada, skip link ada, `duplicateIds=0`; metrik yang berubah sesuai bagian 10 |
| 768×1024 | `/dashboard`, `/log-aktivitas`, `/permohonan/buat`, `/dokumentasi-kegiatan`, `/iso-17025/permohonan-pengujian/tambah`, `/` | Sama; `/log-aktivitas` `buttonMissingName 20→0`, `smallTargets 23→3` |
| 390×844 | `/dashboard`, `/log-aktivitas`, `/permohonan/buat`, `/dokumentasi-kegiatan`, `/iso-17025/permohonan-pengujian/tambah`, `/`, `/login` | Sama; skip link tampil saat fokus, tidak ada perubahan `docScrollWidth` akibat patch |
| Anon 1366×768 / 390×844 | `/`, `/login`, `/forgot-password` | Skip link dan landmark stabil; false positive `/login` tetap |

Overflow dokumen yang sudah ada sebelumnya pada `/log-aktivitas`, `/permohonan/buat`, dan `/dokumentasi-kegiatan` di 768×1024 serta 390×844 tidak berubah dan bukan bagian dari batch ini. Screenshot tidak dapat diinterpretasikan secara visual oleh model; bukti visual yang diklaim di sini berasal dari DOM, computed style, dan geometri CDP.

---

## 13. Hasil formulir

| Form per pattern | Pengujian | Hasil |
|---|---|---|
| `/forgot-password` (auth error) | Submit kosong tanpa mengirim email | Sebelum: error tanpa id/role, input tanpa `aria-invalid`/`describedBy`. Sesudah: error `id=email-error`, `role=alert`, input `aria-invalid=true`, `describedBy=email-error`, `aria-required=true` |
| `/bahan-aktif`, `/pestisida/tambah` (shared `Field`) | Inspeksi field bertanda `*` | 1→0 dan 7→0 field tanpa programmatic required; tidak ada native `required` baru yang ditambahkan |
| `/permohonan/buat` (dynamic rows, regresi P1-03) | Klik “Tambah Baris”, lalu “Hapus item 2” | Label `Pestisida/Jumlah/Satuan/Catatan item 1` tetap ada; setelah tambah muncul item 2 lengkap; setelah hapus kembali ke 4 label; console bersih |
| `/dokumentasi-kegiatan` (regresi P1-04) | Inspeksi field | `fieldMissingLabel=0`; satu tombol “Hapus bahan” title-only tetap menjadi backlog A11Y-07 |
| `/iso-17025/permohonan-pengujian/tambah` (regresi P1-08) | Inspeksi required | “Penanggung Jawab Penerimaan” tetap `required=true`; tidak ada submit data yang dilakukan |
| `/settings/profile` | Inspeksi required | `name` dan `email` tetap `required=true`; tidak terpengaruh `Field` karena bukan helper yang sama |

Fokus otomatis ke field pertama yang error setelah validasi server **belum** diimplementasikan; ini dicatat sebagai A11Y-09/backlog, bukan diklaim selesai.

---

## 14. Test otomatis

| Perintah | Hasil |
|---|---|
| `npm run types:check` | **PASS** — `tsc --noEmit`, tanpa error |
| `npm run build` | **PASS** — `✓ built in 1m 19s`; 3289 modules transformed; peringatan opsional `fontaine` tidak diubah |
| `npm run test` | **PASS** — 8 file, 46 test |
| `php artisan test tests/Feature/PesticideTest.php tests/Feature/ActivityDocumentationTest.php tests/Feature/IsoTestRequestWorkflowTest.php` | **PASS** — 47 test, 653 assertion; `DB_DATABASE=:memory:` sesuai `phpunit.xml`, database lokal tidak dimutasi |
| Accessibility tooling | Tidak dijalankan karena tidak terpasang; tidak ada paket baru |
| `vite.config.ts` SHA-256 | `5CF1B7BAAE7F7AAFB481D96F6011D5EA9E086D073CB3B938696789E564A90CC2` — tidak berubah |

Tidak ada test yang diubah untuk membuat hasil lulus.

---

## 15. Console / backend log

| Sumber | Hasil |
|---|---|
| Browser console pada 8 file probe CDP | Total hanya `log` (browser logger/Herd Studio); **0 warning, 0 error, 0 exception** |
| Interaksi tambah/hapus baris `/permohonan/buat` | 2 event log, 0 error/warning/exception |
| `storage/logs/laravel.log` | Tidak ada error aplikasi baru dari perubahan ini. Tiga entri `local.ERROR: The "--columns" option does not exist.` pada 2026-11-26 00:23:43 UTC berasal dari perintah diagnostik `php artisan route:list --columns` yang salah opsi, bukan dari aplikasi/browser |
| Error lama dalam log | Tetap historis; tidak dihapus atau dimodifikasi |

---

## 16. Temuan OPEN tersisa

| Temuan | Status | Alasan tidak dikerjakan |
|---|---|---|
| P1-01 “Referensi Pengendalian OPT” untuk brigade | **OPEN** | Butuh keputusan sembunyikan vs akses baca; menyentuh role/permission dan akun brigade terverifikasi tidak tersedia |
| P1-05 enam form aset tanpa `processing` guard | **OPEN** | Menyentuh enam state submit/double-submit dan berisiko race; bukan WCAG murni |
| P1-09 footer publik tidak difilter | **OPEN** | Butuh keputusan produk tentang visibilitas tautan modul; bukan nama/state kontrol |
| A11Y-06 menu mobile publik | **OPEN P2** | Perlu `aria-controls`, Escape, dan focus return; menyentuh navigasi publik dan lebih dari kuota 5 grup |
| A11Y-07 kontrol `title`-only lain, mis. “Hapus bahan” | **OPEN P2** | Pola yang sama tersebar; hanya contoh AI yang diambil agar tetap terisolasi |
| A11Y-08 segmented controls tanpa `aria-pressed` | **OPEN P2** | Beberapa halaman; perlu keputusan tab vs toggle group |
| A11Y-09 fokus tidak pindah ke field error | **OPEN P2** | Perlu perilaku fokus lintas form; tidak diubah agar workflow tidak berubah |
| A11Y-10 landmark `<nav>` publik tanpa nama | **OPEN P3** | Dampak rendah, perubahan navigasi publik |
| A11Y-11 target kecil lain | **OPEN P3** | Counts `smallTargets` masih >0 di halaman di luar G4/G5 |
| Sample edit `required` serupa | **OPEN P3** | Disebutkan di Batch 2; tidak termasuk batch ini |

---

## 17. Keterbatasan

- **Screen reader tidak diuji.** Tidak ada narasi NVDA/JAWS/VoiceOver yang direkam; klaim kompatibilitas hanya berdasarkan semantic HTML, ARIA, DOM, dan computed style.
- **Visual inspection tidak tersedia untuk model.** Screenshot tidak dapat diinterpretasikan; bukti berasal dari CDP DOM/computed style/geometry pada viewport yang benar-benar diukur.
- Lingkungan lokal `APP_DEBUG=true`; hasil belum diverifikasi di produksi.
- Hanya halaman dan alur representatif yang diuji, bukan seluruh application surface.
- Tidak ada automated accessibility scanner yang terpasang; tidak ada dependency baru yang ditambahkan.
- Probe `fieldMissingLabel` tidak membaca `<Label htmlFor>` pada `<button role="checkbox">`, sehingga `/login` tetap menunjukkan 1 false positive.
- Fokus keyboard diuji dengan event CDP; perilaku AT nyata dapat berbeda.

---

## 18. Risiko residu

- P1 lama tetap OPEN dan dapat mengganggu operasi/user tanpa akses sesuai kebijakan.
- Pola kontrol ikon `title`-only masih ada di luar AI Assistant; pengguna AT mungkin mendengar nama generik atau tidak konsisten.
- Tanpa focus return/aria-controls pada menu mobile publik, navigasi keyboard non-modal masih kurang optimal.
- `aria-required` diperbaiki tanpa native `required`; browser tidak melakukan validasi native tambahan pada field `Field(required)` yang sebelumnya tidak memilikinya. Ini disengaja untuk menjaga workflow, tetapi berarti semua validasi tetap bergantung pada aplikasi.
- Fokus tidak otomatis pindah ke field error; pengguna harus menavigasi sendiri ke kontrol yang ditandai.
- Target kecil lain dan segmented controls masih dapat menurunkan kemudahan penggunaan motor/AT.

Risiko residu dinilai **sedang**, bukan blocker, karena lima grup task-blocking telah diperbaiki dan terverifikasi tanpa mengubah logic/permission/data.

---

## 19. Kesimpulan

Lima grup isu aksesibilitas terisolasi telah diperbaiki dan diverifikasi ulang pada kode serta browser: keyboard tabs, programmatic required state, error auth, disclosure log, dan kontrol AI Assistant. Regresi Batch 1/Batch 2 tidak teramati; TypeScript, build produksi, Vitest, dan PHP test terkait semua PASS; console dan backend log tidak menunjukkan error aplikasi baru.

Status akhir: **PASS WITH WARNINGS**. Peringatan tetap ada karena P1-01, P1-05, dan P1-09 sengaja OPEN, enam temuan aksesibilitas backlog masih tersisa, pengujian screen reader/visual tidak tersedia, dan bukti berasal dari lingkungan lokal.

**STOP — Tahap 9.11B.3 selesai. Tidak ada 9.11B.4, P2 refinement, cleanup, refactor, atau perubahan scope.**

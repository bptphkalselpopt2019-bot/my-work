# Tahap 9.11B.5 — Final UI/UX Verification Report

**Tanggal:** 26 November 2026  
**Objek:** SIM-BPT (`E:\WEBApp\sim-bpt`)  
**Sifat tahap:** Audit-only verifikasi final pasca-9.11B.1 sampai 9.11B.4  
**Kesimpulan akhir:** **PASS WITH WARNINGS**  
**Kesiapan 9.11C:** **READY WITH WARNINGS**  
**Tindakan lanjutan:** **STOP — 9.11C tidak dijalankan pada tahap ini.**

---

## 1. Tujuan dan Keputusan Akhir

Tahap 9.11B.5 bertujuan memverifikasi secara final kondisi UI/UX dan aksesibilitas SIM-BPT setelah remediasi 9.11B.1–B.4, tanpa mengubah kode, CSS, komponen, logika, peran, database, konfigurasi, dependency, test, maupun melakukan cleanup/refactor/bugfix.

Keputusan akhir:

| Item | Hasil |
| --- | --- |
| Status verifikasi final | **PASS WITH WARNINGS** |
| Regresi dari perbaikan B.1–B.4 | **Tidak teramati** |
| P1 CLOSED | 6 dari 9 tetap terverifikasi |
| P1 OPEN | 3 (`P1-01`, `P1-05`, `P1-09`) |
| P2 CLOSED | 5 (`P2-04`, `P2-05`, `A11Y-06`, `A11Y-07`, `A11Y-08`) |
| P2 OPEN | 8 (`P2-01`, `P2-02`, `P2-03`, `P2-06`, `P2-07`, `P2-08`, `P2-09`, `A11Y-09`) |
| A11Y-01–A11Y-05 | CLOSED dan terverifikasi ulang |
| A11Y-10, A11Y-11 | OPEN P3 |
| Kesiapan masuk 9.11C | **READY WITH WARNINGS**, bukan `READY FOR SECURITY AUDIT` tanpa syarat |
| Eksekusi 9.11C | **Tidak dilakukan** |

---

## 2. Ruang Lingkup dan Batasan Audit-Only

Verifikasi ini hanya membaca dan mengamati. Satu-satunya artefak baru di workspace adalah laporan ini. Tidak ada perubahan yang disengaja pada:

- source TypeScript/TSX, CSS, komponen, layout, atau logika;
- role, permission, navigation policy, atau data master;
- database, migration, seeder, atau konfigurasi aplikasi;
- dependency, `package.json`, `vite.config.ts`, atau test;
- file yang sudah ada di workspace.

Artefak turunan yang muncul bukan ak suntingan sumber:

- `public/build/**` diregenerasi oleh `npm run build` pukul 09:21:45;
- plugin Wayfinder melaporkan generasi types saat build, tetapi tidak ada perubahan hash pada berkas yang termasuk manifest;
- `database\database.sqlite` berubah selama jendela verifikasi; detail di Bagian 6.

Tidak ada cleanup, revert, penghapusan log, penghapusan backup, atau perbaikan temuan yang dilakukan.

---

## 3. Metode Verifikasi

### 3.1 Sumber laporan sebelumnya

Lima laporan dibaca dan dipakai sebagai baseline temuan:

1. `TAHAP_9_11A_UI_UX_AUDIT_REPORT.md` — 381 baris.
2. `TAHAP_9_11B_1_UI_UX_REMEDIATION_REPORT.md` — 194 baris.
3. `TAHAP_9_11B_2_UI_UX_REMEDIATION_REPORT.md` — 266 baris.
4. `TAHAP_9_11B_3_ACCESSIBILITY_REMEDIATION_REPORT.md` — 289 baris.
5. `TAHAP_9_11B_4_P2_UI_UX_REFINEMENT_REPORT.md` — 287 baris.

### 3.2 Pemeriksaan langsung

- Inspeksi source langsung pada komponen, layout, halaman, route config, dan test config.
- Probes DOM/CDP pada Chrome headless 157.0.8103.81 melalui port 9223.
- Cookie jar admin: `%TEMP%\simbpt-911a-fresh-cookies.txt`.
- Sesi anonim dibuat dengan `Network.clearBrowserCookies`; tidak memakai data uji baru.
- Pengukuran dilakukan pada 1366×768, 768×1024, dan 390×844.
- Interaksi keyboard dan pointer diuji melalui CDP (`Input.dispatchKeyEvent`, `Input.insertText`, `Runtime.evaluate`).
- Tidak ada submit data valid yang dilakukan; hanya validasi kosong/invalid dan interaksi navigasi/filter.

### 3.3 Bukti yang dihasilkan

Bukti disimpan hanya di `%TEMP%`, antara lain:

- `simbpt-911b5-final-dom.json` — 36 halaman dari 6 konfigurasi viewport/sesi.
- `simbpt-911b5-keyboard-desktop.json`, `simbpt-911b5-keyboard-mobile.json`.
- `simbpt-911b5-focus-check.json`, `simbpt-911b5-tabs.json`, `simbpt-911b5-shift-tab.json`.
- `simbpt-911b5-menu.json`, `simbpt-911b5-pressed.json`.
- `simbpt-911b5-cardclick.json`, `simbpt-911b5-paginationclick.json`.
- `simbpt-911b5-targeted.json`, `simbpt-911b5-targeted2.json`, `simbpt-911b5-targeted3.json`.
- `simbpt-911b5-login-validation.json`, `simbpt-911b5-login-invalid.json`.
- `simbpt-911b5-recap.json`.
- `simbpt-911b5-types.log`, `simbpt-911b5-test.log`, `simbpt-911b5-php-full.log`, `simbpt-911b5-build.log`.
- `simbpt-911b5-manifest-before.txt`, `simbpt-911b5-manifest-after.txt`, `simbpt-911b5-manifest-final.txt`.

---

## 4. Environment, Viewport, dan Akun

| Item | Nilai |
| --- | --- |
| Aplikasi | `https://sim-bpt.test` |
| Browser | Chrome headless 157.0.8103.81 via CDP 127.0.0.1:9223 |
| Desktop | 1366×768, `mobile=false` |
| Tablet | 768×1024, `mobile=false` |
| Mobile | 390×844, `mobile=true` |
| Sesi admin | Cookie jar existing; halaman uji 9 route per viewport |
| Sesi anonim | Cookie dihapus; `/`, `/login`, `/forgot-password` per viewport |
| Akun demo yang ditampilkan | `admin@admin.com / 123456`, `iso-pelayanan-konsumen@admin.com / 123456` |
| Akun brigade terverifikasi | Tidak tersedia; P1-01 tidak diverifikasi lintas peran secara penuh |

Jumlah halaman pada probe utama: 27 halaman admin + 9 halaman anonim = **36 halaman**.

---

## 5. Keterbatasan Bukti

Keterbatasan berikut tetap berlaku dan tidak dihilangkan oleh tahap ini:

- Tidak ada pengujian screen reader sungguhan (NVDA/JAWS/VoiceOver).
- Tidak ada axe-core, jest-axe, Lighthouse, atau audit kontras formal. `package.json` tidak memuat dependency tersebut.
- Tidak ada interpretasi visual screenshot; bukti berupa DOM, atribut ARIA, computed style, dan geometri.
- Tidak ada pengujian produksi; semua bukti dari lingkungan lokal dengan dataset kecil.
- Tidak ada pengujian cross-browser; hanya Chromium/CDP.
- Tidak ada pengujian bersama pengguna dengan disabilitas.
- Dua halaman detail Brigade — `Verification/Show.tsx` dan `StockRequests/Show.tsx` — tidak dapat diverifikasi di browser karena tabel terkait kosong. Verifikasi `aria-pressed` di sana bersifat source-only; pola yang sama terverifikasi penuh di `/laporan`.
- Karena keterbatasan ini, laporan ini **tidak menyatakan kepatuhan penuh WCAG 2.2 AA**.

---

## 6. Integritas Berkas dan Baseline

| Pemeriksaan | Hasil |
| --- | --- |
| Baseline manifest | `%TEMP%\simbpt-911b5-manifest-before.txt`, 1038 berkas |
| Manifest akhir | `%TEMP%\simbpt-911b5-manifest-final.txt`, 1038 berkas |
| Exclusion | `node_modules`, `vendor`, `public\build`, `storage`, `.git` |
| Selisih hash | 1 berkas: `database\database.sqlite` |
| Hash sebelum | `D4BCE1C02CE02A6F983981019721139643FE4163031C43043438FDAD43716061` |
| Hash akhir | `079247BB6E85F85C1A7DE5B4B318EDA50DB794B6104FEA067D73C3D6032821BE` |
| Ukuran SQLite | 15,183,872 byte |
| Last write SQLite | 26 November 2026 pukul 09:28:21 |
| `vite.config.ts` | SHA256 `5CF1B7BAAE7F7AAFB481D96F6011D5EA9E086D073CB3B938696789E564A90CC2`, tidak berubah |
| `public/build/**` | Diregenerasi build pukul 09:21:45; dikecualikan dari manifest |
| Wayfinder types | Plugin melaporkan generasi; tidak ada perubahan pada berkas yang masuk manifest |
| `storage/logs/laravel.log` | Tidak berubah; terakhir ditulis 08:23:43, 3,311,044 byte |

Catatan SQLite: perubahan terjadi beberapa kali dalam jendela verifikasi dan belum dapat diisolasi secara definitif ke satu perintah. Tidak ada perubahan data yang diperintahkan pengguna dan tidak ada record yang sengaja disunting. Berkas **tidak di-revert** sesuai batasan audit-only.

---

## 7. Rekonsiliasi Temuan P1

| ID | Status B.5 | Bukti saat ini |
| --- | --- | --- |
| P1-01 | **OPEN** | `navigation.ts:161` masih `Referensi Pengendalian OPT` tanpa `adminOnly`; `routes/web.php:477,633` berada di grup `role:admin`. Membutuhkan keputusan sembunyikan vs akses baca. |
| P1-02 | **CLOSED** | `System/Dashboard/Index.tsx:115` = `/rekapitulasi-dpi/banjir`. Klik kartu mengarah ke `Rekap Banjir - SIM-BPT` dengan `<h1>Rekap Laporan Banjir</h1>`. |
| P1-03 | **CLOSED** | `/permohonan/buat`: `fieldMissingLabel=0` di 3 viewport; label `Pestisida item 1`, `Jumlah item 1`, `Satuan item 1`, `Catatan item 1`, dan tombol `Hapus item 1` hadir. |
| P1-04 | **CLOSED** | `/dokumentasi-kegiatan`: `incident_category` ber-`aria-label="Kategori kejadian"`, `participants` ber-`aria-label="Jumlah peserta"`; `fieldMissingLabel=0` di 3 viewport. |
| P1-05 | **OPEN** | `Brigade/Assets/Show.tsx` memiliki 6 `<form>`/submit pada baris 399, 776, 953, 1124, 1368, 1606 dan tidak mengandung `processing` atau `useForm`. |
| P1-06 | **CLOSED** | Skip link “Lewati ke konten utama” hadir pada 36/36 halaman uji; `main#main-content[tabindex=-1]` hadir; Tab pertama dan Enter terverifikasi. |
| P1-07 | **CLOSED** | Paginasi, textarea AI, dan tombol hapus baris ternama. `buttonMissingName=0` di seluruh halaman uji. Lihat catatan false positive di Bagian 15. |
| P1-08 | **CLOSED** | `Laboratory/TestRequests/Create.tsx:379-386`: `Penanggung Jawab Penerimaan` memiliki `required=true` dan `aria-required="true"`. |
| P1-09 | **OPEN** | `public-footer.tsx:4,41` memakai `moduleLinks` langsung, bukan `getVisiblePublicModuleLinks(user, modules)`. Membutuhkan keputusan produk. |

Tidak ada regresi pada enam P1 CLOSED.

---

## 8. Rekonsiliasi Temuan P2

| ID | Status B.5 | Bukti saat ini |
| --- | --- | --- |
| P2-01 | **OPEN** | `/rekapitulasi-opt`: 45 header, scroll internal 3078/1037 (desktop), 3078/439 (tablet), 3078/356 (mobile). `/rekapitulasi-dpi/banjir`: 26 header, 2515/1037, 2515/454, 2515/356. `stickyCells=0`, tidak ada petunjuk geser. |
| P2-02 | **OPEN** | Probe tabel rekap menunjukkan `sortIndicators=[]` pada kedua halaman di 3 viewport. Sorting server-side belum diterapkan. |
| P2-03 | **OPEN** | Migrasi token/design system tidak dikerjakan; tidak ada perubahan sumber pada B.5 dan tidak ada visual diff baru. |
| P2-04 | **CLOSED** | `navigation.ts:380` = `statusLabel: 'Belum operasional'`. Tampak pada sidebar desktop/tablet; kartu `/master-database` tetap “2 aktif · 0 nonaktif 2”. |
| P2-05 | **CLOSED** | `/login` menampilkan `Admin: admin@admin.com` dan `Petugs ISO: iso-pelayanan-konsumen@admin.com`; `petugas@admin.com` tidak muncul. |
| P2-06 | **OPEN** | `php artisan route:list --except-vendor --json` menghasilkan 306 route; 0 kecocokan untuk `pelaporan-dpi`, `serangan-opt`, dan `rekapitulasi-dpi/banjir`, meskipun browser mengembalikan 200. |
| P2-07 | **OPEN** | `IsoManagement/Dashboard/Index.tsx:39` mendefinisikan `clauses` statis; komponen di baris 263 tidak menerima props metrik. |
| P2-08 | **OPEN** | Tinggi dokumen identik dengan B.4: dashboard 1220/2074/2388; log 2291/3103/3449; dokumentasi 2234/3008/4130; permohonan 1592/2134/2618 px. Overflow internal tabel masih ada. |
| P2-09 | **OPEN** | Tidak ada axe/Lighthouse; kontras belum diukur valid. Status tetap terbuka dan tidak diklaim lulus. |

Lima P2/A11Y yang ditutup di B.4 — `P2-04`, `P2-05`, `A11Y-06`, `A11Y-07`, `A11Y-08` — tidak mengalami regresi.

---

## 9. Rekonsiliasi Aksesibilitas A11Y-01–A11Y-11

| ID | Status B.5 | Bukti saat ini |
| --- | --- | --- |
| A11Y-01 | **CLOSED** | `tabs.tsx:61-91` mendukung ArrowLeft/ArrowRight/Home/End. Probe: End → Referensi, ArrowLeft → Pestisida, Home → Identitas, ArrowRight → Deskripsi; panel mengikuti. |
| A11Y-02 | **CLOSED** | `components/sim/form.tsx:41,57` menyuntik `aria-required` dari `Field(required)`. |
| A11Y-03 | **CLOSED** | `InputError` memiliki `role="alert"`. `/forgot-password`: setelah error, `aria-invalid="true"`, `aria-describedby="email-error"`, alert “The email field is required.”. |
| A11Y-04 | **CLOSED** | `/log-aktivitas`: tombol 24×24, nama kontekstual, `aria-expanded`, `aria-controls`. Enter/Space mengubah expanded dan `hidden` panel. |
| A11Y-05 | **CLOSED** | `/ai-assistant`: textarea “Pertanyaan untuk asisten”, kirim “Kirim pertanyaan”, hapus “Hapus percakapan …”. Fokus keyboard pada hapus menghasilkan `opacity: 1` dan focus ring. |
| A11Y-06 | **CLOSED** | Tombol `aria-controls="public-mobile-navigation"`, panel ber-id, Escape menutup panel, fokus kembali ke tombol saat Escape dari tautan. |
| A11Y-07 | **CLOSED** | `/dokumentasi-kegiatan`: `aria-label="Hapus bahan 1"`, ukuran 36×36, `buttonMissingName=0`. |
| A11Y-08 | **CLOSED** | `/laporan`: 10 tombol dengan `aria-pressed`, tepat satu `true`. Enter dan klik mengubah state, judul, serta URL. Dua halaman Brigade hanya source-verified. |
| A11Y-09 | **OPEN** | Error attributes benar, tetapi setelah submit keyboard pada `/forgot-password`, fokus berada di `<body>`, bukan field bermasalah. Terjadi di desktop dan mobile. |
| A11Y-10 | **OPEN P3** | `public-header.tsx:66` dan `:135` masih memiliki dua `<nav>` tanpa `aria-label`. |
| A11Y-11 | **OPEN P3** | Target kecil masih ada di luar perbaikan G4/G5, misalnya checkbox remember 16×16 pada `/login`. |

**Observasi residual B.5 tanpa ID baru:** `/laporan` memiliki `fieldMissingLabel=1` di 3 viewport. Source `Brigade/Reports/Index.tsx:238-248` membungkus input dalam `<div>` di dalam `<Field label="Pencarian">`, sehingga `htmlFor` menempel ke `<div>`, bukan ke `<input>`. Ini bersifat existing sejak B.4, bukan regresi B.5, dan tidak diperbaiki karena audit-only.

---

## 10. Rekonsiliasi P3 dan Backlog

| ID/status lama | Status B.5 | Keterangan |
| --- | --- | --- |
| P3-01 | **OPEN** | Breadcrumb ganda masih tampil, misalnya “Dasbor Master Data Dashboard Master Data” di `/master-database`. |
| P3-02 | **OPEN** | Alias dan jalur legacy masih ada, termasuk `aliases` di `route-map.ts`; tidak dibersihkan. |
| P3-03 | **OPEN** | Entri `/galeri` tetap `enabled=false` dan tidak ada tautan UI aktif. |
| A11Y-10 | **OPEN P3** | Dua landmark `<nav>` publik tanpa nama. |
| A11Y-11 | **OPEN P3** | Target kecil residual. |
| Contoh `required` serupa | **DEFERRED / NOT VERIFIED** | Pola pada `Laboratory/Samples/Edit.tsx` tidak termasuk bukti 9.11A dan tidak dapat diverifikasi dengan cookie tersedia (403). Tidak diubah. |

Seluruh backlog di atas sengaja tidak dikerjakan.

---

## 11. Dashboard dan Navigasi

| Pemeriksaan | Hasil |
| --- | --- |
| `/dashboard` di 3 viewport | Title “Ringkasan Website - SIM-BPT”, `h1=1`, `skip=1`, `main#main-content`, `duplicateIds=0`. |
| Kartu “Pelaporan POPT” | `href="/rekapitulasi-dpi/banjir"`; klik mengarah ke halaman rekap aktif. |
| Sidebar admin | Semua item yang diuji memiliki teks terlihat; tidak ada perubahan role/permission. |
| Unit Kerja di sidebar | Label “Belum operasional” terverifikasi di desktop/tablet. |
| Referensi Pengendalian OPT | Masih tampil di konfigurasi navigasi tanpa `adminOnly`; P1-01 tetap OPEN. |
| Footer publik | Masih memakai daftar modul tanpa filter; P1-09 tetap OPEN. |

Navigasi tidak dimodifikasi pada tahap ini.

---

## 12. Skip Link, Main Landmark, dan Urutan Fokus

- 36/36 halaman uji memiliki skip link “Lewati ke konten utama” dan `main#main-content`.
- Tab pertama dari `/dashboard` berhenti di skip link dengan `:focus-visible=true` dan ring emerald.
- Enter pada skip link memindahkan fokus ke `MAIN#main-content[tabindex=-1]`.
- Tab kedua menuju logo “SIM-BPT …”; Shift+Tab dari logo kembali ke skip link.
- Perilaku sering ditunjukkan di `/dashboard` dan `/komoditas/1`.
- Dropdown “Notifikasi”: Escape menutup menu dan mengembalikan fokus ke tombol pemicu.

Tidak ada perubahan tab order yang disengaja.

---

## 13. Tabel, Paginasi, dan Sorting

Paginasi `/log-aktivitas` terverifikasi:

- “Halaman sebelumnya” 34×32 px, nama programatik benar.
- “Halaman berikutnya” 38×32 px, `href=https://sim-bpt.test/log-aktivitas?page=2`.
- Klik berikutnya mengarah ke halaman 2 dan judul tetap “Log Aktivitas - SIM-BPT”.

Tabel rekap:

| Halaman | Header | Baris | Scroll internal desktop | Sticky | Sort indicator | Petunjuk scroll |
| --- | ---: | ---: | --- | ---: | ---: | ---: |
| `/rekapitulasi-opt` | 45 | 2 | 3078/1037 | 0 | 0 | 0 |
| `/rekapitulasi-dpi/banjir` | 26 | 1 | 2515/1037 | 0 | 0 | 0 |

Ini mengonfirmasi P2-01 dan P2-02 tetap OPEN.

---

## 14. Tab dan Keyboard Roving

Probe `/komoditas/1`:

| Aksi | Tab aktif/selected | Panel terlihat |
| --- | --- | --- |
| Awal | Identitas | `_r_e_-panel-identitas` |
| End | Referensi13 | `_r_e_-panel-referensi` |
| ArrowLeft | Pestisida8 | `_r_e_-panel-pestisida` |
| Home | Identitas | `_r_e_-panel-identitas` |
| ArrowRight | Deskripsi | `_r_e_-panel-deskripsi` |
| Enter | Deskripsi | `_r_e_-panel-deskripsi` |

Roving tabindex berfungsi: satu tab `tabindex=0`, sisanya `-1`, fokus dan `aria-selected` bergerak bersama. A11Y-01 tetap CLOSED.

---

## 15. Form Auth dan Validasi

| Form | Hasil |
| --- | --- |
| `/login` | Email dan kata sandi memiliki label, `required=true`, native validation mencegah submit kosong. |
| `/login` invalid format | Native `type=email` menahan submit; fokus ke field, tidak ada server error baru. |
| `/forgot-password` true-anon | `aria-required="true"`, `aria-invalid="true"` setelah error, `aria-describedby="email-error"`, `role="alert"`. |
| A11Y-09 | Submit keyboard dari tombol menghasilkan fokus ke `<body>`; focus-to-error belum diterapkan. |

Catatan false positive `/login`: metrik `fieldMissingLabel=1` berasal dari `<input type="checkbox" name="remember">` tersembunyi yang dihasilkan Radix. Kontrol interaktif `button#remember[role="checkbox"]` memiliki `<Label htmlFor="remember">Ingat saya di perangkat ini</Label>`. Sesuai keputusan B.4, tidak diperbaiki ulang.

---

## 16. Log Aktivitas Disclosure

- 20 tombol disclosure memiliki nama seperti “Lihat detail perubahan log 125”.
- Ukuran tombol 24×24 px.
- `aria-expanded=false` awalnya; `aria-controls=log-detail-{id}`.
- Enter mengubah menjadi “Sembunyikan detail perubahan log …”, `aria-expanded=true`, panel `hidden=false`.
- Space menutup kembali menjadi `aria-expanded=false`, panel `hidden=true`.
- Fokus tetap pada tombol dengan focus ring terlihat.

A11Y-04 dan P1-07 pada halaman ini tetap CLOSED.

---

## 17. AI Assistant

- Textarea: `aria-label="Pertanyaan untuk asisten"`.
- Kirim: `aria-label="Kirim pertanyaan"`.
- Percakapan baru: `aria-label="Percakapan baru"`.
- Hapus: `aria-label="Hapus percakapan {title}"`, 24×24 px.
- Saat dijangkau dengan Tab, tombol hapus memiliki `opacity: 1`, `:focus-visible=true`, dan ring terlihat.
- `fieldMissingLabel=0`, `buttonMissingName=0`, `linkMissingName=0` di 3 viewport.

Tidak ada regresi A11Y-05/P1-07.

---

## 18. Menu Publik Mobile

Probe 390×844:

| Aksi | Hasil |
| --- | --- |
| Awal | Tombol “Buka menu”, `aria-expanded=false`, `aria-controls=public-mobile-navigation` |
| Klik/fokus tombol | “Tutup menu”, `aria-expanded=true`, panel `id=public-mobile-navigation` tampil |
| Fokus ke tautan “Beranda” | Fokus berpindah ke tautan, panel tetap terbuka |
| Escape dari tautan | Panel hilang, `aria-expanded=false`, fokus kembali ke tombol “Buka menu” |

A11Y-06 tetap CLOSED. Dua `<nav>` tanpa nama landmark masih menjadi A11Y-10.

---

## 19. Unit Kerja dan Kredensial Login

| Item | Hasil |
| --- | --- |
| Sidebar desktop/tablet | “Unit Kerja Belum operasional” |
| Kartu `/master-database` | “Unit Kerja 2 aktif · 0 nonaktif 2” |
| Mobile | Label sidebar tersembunyi karena layout responsif; kartu tetap tampil |
| `/login` | Admin `admin@admin.com / 123456`; Petugas ISO `iso-pelayanan-konsumen@admin.com / 123456` |
| Akun lama | `petugas@admin.com` tidak lagi ditampilkan |

P2-04 dan P2-05 tetap CLOSED. Narasi status mengikuti dashboard, bukan adopsi transaksi `work_unit_id`.

---

## 20. Report Type Selector dan Segmented Controls

`/laporan` memiliki 10 tombol jenis laporan. Hasil probe:

- Awal: “Laporan Stok Pestisida” `aria-pressed=true`, sembilan lainnya `false`.
- Enter pada “Laporan Pengadaan Pestisida”: `aria-pressed=true`, judul dan URL `/laporan?type=procurement`.
- Klik pada “Laporan Barang Masuk”: `aria-pressed=true`, URL `/laporan?type=incoming`.
- Setelah navigasi Inertia penuh, fokus kembali ke `<body>`; perilaku existing dicatat sebagai residual B.4, bukan regresi.
- `Verification/Show.tsx` dan `StockRequests/Show.tsx` hanya source-verified karena tidak ada data lokal.

A11Y-08 tetap CLOSED dengan catatan cakupan ini.

---

## 21. Hapus Bahan dan Field Dinamis

| Halaman | Hasil |
| --- | --- |
| `/dokumentasi-kegiatan` | “Hapus bahan 1” memiliki `aria-label`, 36×36, `buttonMissingName=0`. |
| `/permohonan/buat` | Label dinamis item 1 lengkap; tombol hapus baris bernama. |
| Interaksi baris | B.3/B.4 sebelumnya membuktikan tambah/hapus baris; B.5 tidak mengulang mutasi state, tetapi DOM saat ini tetap menunjukkan label benar. |
| Error field dinamis | Mapping `items.{index}.*` tidak diubah; tidak ada regresi yang teramati. |

A11Y-07, P1-03, dan P1-04 tetap CLOSED.

---

## 22. Responsive Overflow pada Tiga Viewport

| Halaman | 1366×768 h | 768×1024 h | 390×844 h | Overflow internal saat ini |
| --- | ---: | ---: | ---: | --- |
| `/dashboard` | 1220 | 2074 | 2388 | Tidak ada |
| `/log-aktivitas` | 2291 | 3103 | 3449 | Tabel 967/439 dan 967/356 |
| `/komoditas/1` | 960 | 1065 | 1288 | Tabel 680/441 dan 680/358 |
| `/ai-assistant` | 1247 | 1784 | 1832 | Tidak ada |
| `/master-database` | 1608 | 2023 | 2905 | Tidak ada |
| `/laporan` | 1194 | 1517 | 1898 | Tidak ada |
| `/dokumentasi-kegiatan` | 2234 | 3008 | 4130 | Tabel 900/439 dan 900/356 |
| `/permohonan/buat` | 1592 | 2134 | 2618 | 760/685 pada desktop |
| `/iso-17025/permohonan-pengujian/tambah` | 1824 | 2062 | 2501 | Tidak ada |

`docScrollWidth` mengikuti viewport (1351/753/390); tidak ada overflow horizontal seluruh halaman. Overflow terjadi pada kontainer tabel yang memang `overflow-x-auto`. P2-08 tetap OPEN; nilai tinggi dokumen tidak berubah dari B.4.

---

## 23. Pengujian Otomatis, Konsol Browser, dan Log Backend

### 23.1 Automated tests

| Perintah | Hasil |
| --- | --- |
| `npm run types:check` | Exit 0, `tsc --noEmit` bersih |
| `npm run test` | Exit 0; 8 test files, 46 tests passed; 32.92 s; hanya warning performa jsdom |
| `php artisan test` | Exit 0; 286 tests, 284 passed, 2 skipped, 2967 assertions, 106.641 s |
| `npm run build` | Exit 0; 3289 modules; built in 1m 11s; warning opsional `fontaine`; Wayfinder types generated |

### 23.2 Browser console

Agregasi seluruh probe B.5: **119 console events**, semuanya bertipe `log`. Tidak ada `warning`, `error`, atau `exception`. Empat pesan unik: browser logger Herd dan banner studio Herd; tidak ada pesan aplikasi yang mengindikasikan kegagalan.

### 23.3 Backend log

`storage/logs/laravel.log` tidak bertambah selama verifikasi. Entri terakhir tetap pukul 08:23:43 dengan error lama `The "--columns" option does not exist.` dari usage `route:list` sebelumnya. Error lama ini tidak dihapus dan bukan temuan baru.

---

## 24. Kesimpulan, Kesiapan 9.11C, dan STOP

Verifikasi final menunjukkan bahwa seluruh perbaikan yang dinyatakan CLOSED pada 9.11B.1–B.4 masih berlaku pada kode dan situs aktual. Tidak ditemukan regresi pada P1-02, P1-03, P1-04, P1-06, P1-07, P1-08, A11Y-01–A11Y-05, P2-04, P2-05, A11Y-06, A11Y-07, atau A11Y-08. TypeScript, Vitest, PHP test, dan production build semuanya lulus; konsol browser bersih; log backend tidak menunjukkan entri baru.

Peringatan tetap material:

- `P1-01`, `P1-05`, dan `P1-09` masih OPEN dan memerlukan keputusan produk/role/business logic.
- Delapan temuan P2/A11Y masih OPEN, termasuk A11Y-09.
- P3 dan backlog aksesibilitas tidak dikerjakan.
- `/laporan` memiliki field pencarian existing tanpa asosiasi label programatik.
- Tiga P1 dan dua halaman Brigade tidak terverifikasi penuh karena keterbatasan akun/data.
- Tidak ada screen reader, axe/Lighthouse, kontras formal, produksi, atau cross-browser.
- `database.sqlite` berubah selama verifikasi dan perlu dicatat dalam deliverable deploy, meskipun tidak ada perubahan data yang disengaja.
- `public/build/**` diregenerasi oleh build.

Dengan mempertimbangkan bukti dan keterbatasan tersebut, status akhir ditetapkan:

**PASS WITH WARNINGS**

Kesiapan untuk tahap berikutnya:

**READY WITH WARNINGS untuk melanjutkan ke 9.11C**, dengan syarat seluruh temuan OPEN dan keterbatasan pada laporan ini dibawa sebagai warning resmi ke 9.11C. Kesiapan ini **bukan** `READY FOR SECURITY AUDIT` tanpa syarat dan bukan pernyataan kepatuhan WCAG 2.2 AA penuh.

**STOP — Tahap 9.11B.5 selesai. 9.11C tidak dijalankan, tidak ada perbaikan lanjutan, tidak ada cleanup, dan tidak ada perubahan workspace selain laporan ini serta artefak turunan/build/test yang terdokumentasi pada Bagian 6.**

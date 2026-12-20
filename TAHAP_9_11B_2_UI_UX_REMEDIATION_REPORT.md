# Tahap 9.11B.2 — Laporan Remediasi UI/UX (Batch 2)

**Tanggal:** 26 November 2026  
**Lingkup:** Maksimal 3 temuan P1 yang masih OPEN setelah `TAHAP_9_11B_1_UI_UX_REMEDIATION_REPORT.md`. Tidak ada perubahan business logic, permission/role, database, migrasi, rute, pengontrol, fitur baru, atau refactor besar.  
**Lingkungan uji:** `https://sim-bpt.test` (lokal, `APP_ENV=local`, `APP_DEBUG=true`), PHP 8.4.27, SQLite, Chrome headless 157 via CDP port `9223`. Akun uji admin: `admin@admin.com / 123456`; cookie autentik di `%TEMP%\simbpt-911a-fresh-cookies.txt`.  
**Kesimpulan awal:** 3 temuan yang dipilih berhasil diperbaiki dan diverifikasi. 3 P1 lain sengaja tetap OPEN. Status akhir batch: **PASS WITH WARNINGS**.

---

## 1. Status tahap

| Item | Status |
|---|---|
| Temuan dipilih dan dikerjakan | 3 dari 6 P1 tersisa: **P1-03, P1-04, P1-08** |
| Hasil per temuan | Ketiganya **Fixed & verified** pada browser dan test otomatis |
| P1 dari Batch 1 | P1-02, P1-06, P1-07 tetap tertutup; tidak dikerjakan ulang |
| P1 tetap OPEN setelah batch ini | **P1-01, P1-05, P1-09** |
| P0 | 0 |
| Aksesibilitas global | Belum dinyatakan PASS; tiga P1 lain masih terbuka |
| P2/P3 | Tidak dikerjakan |
| Produksi | Tidak diverifikasi; seluruh bukti dari lokal dengan dataset kecil |

---

## 2. Daftar P1 sebelum batch ini

| Temuan | Ringkasan | Status saat masuk 9.11B.2 |
|---|---|---|
| **P1-01** | `Referensi Pengendalian OPT` tampil untuk petugas brigade, tetapi rutenya `role:admin`. | OPEN |
| **P1-02** | Kartu Dashboard “Pelaporan POPT” mengarah ke prototipe `/pelaporan-dpi`. | CLOSED di 9.11B.1 |
| **P1-03** | Empat kontrol dinamis `/permohonan/buat` hanya bergantung pada header tabel visual. | OPEN |
| **P1-04** | `incident_category` (wajib) dan `participants` pada `/dokumentasi-kegiatan` tanpa nama programatik. | OPEN |
| **P1-05** | Enam form submit pada detail aset brigade tanpa guard `processing`. | OPEN |
| **P1-06** | Skip link absen pada halaman aplikasi/publik/auth. | CLOSED di 9.11B.1 |
| **P1-07** | Pagination, textarea AI, dan tombol hapus baris tanpa nama programatik. | CLOSED di 9.11B.1 |
| **P1-08** | `Penanggung Jawab Penerimaan *` pada `/iso-17025/permohonan-pengujian/tambah` tidak memiliki atribut `required`. | OPEN |
| **P1-09** | Footer publik tidak memfilter tautan modul berdasarkan peran/modul. | OPEN |

Sumber: `TAHAP_9_11A_UI_UX_AUDIT_REPORT.md` baris 278–286 dan `TAHAP_9_11B_1_UI_UX_REMEDIATION_REPORT.md`.

---

## 3. Temuan yang dipilih dan alasannya

| Temuan | Alasan dipilih |
|---|---|
| **P1-03 — field dinamis Brigade** | Dampak langsung pada kelengkapan pengajuan: empat kontrol tidak dapat dibedakan oleh pembaca layar. Perbaikannya murni atribut `aria-label` lokal plus pengaitan error yang sudah ada di kode; tidak mengubah `items[]`, state baris, atau validasi. Pola ini melengkapi tombol hapus yang sudah berlabel di Batch 1. |
| **P1-04 — field Dokumentasi Kegiatan** | Salah satu field bersifat wajib tetapi tidak memiliki nama programatik, sehingga kegagalan submit sulit dipahami. Hanya dua kontrol yang perlu diberi nama; tidak perlu menyusun ulang grid 34 field. Risiko regresi rendah dan dapat diuji pada ketiga viewport yang diminta. |
| **P1-08 — required Laboratorium** | Penanda visual `*` sudah ada dan backend juga mensyaratkan `received_by_personnel_id`, sehingga menambahkan atribut `required` hanya menyelaraskan UI dengan aturan yang sudah berlaku. Diff satu atribut dan risiko alur submit rendah; validasi native dapat diuji tanpa menulis data. |

Prioritas didasarkan pada: hambatan penyelesaian tugas, risiko input/validasi, aksesibilitas, dan besarnya diff. Ketiga temuan ini dapat diverifikasi secara struktural dan interaktif dengan akun admin yang tersedia.

---

## 4. Temuan yang tidak dipilih dan alasannya

| Temuan | Alasan tidak dipilih |
|---|---|
| **P1-01** | Memerlukan keputusan kebijakan: sembunyikan `Referensi Pengendalian OPT` untuk brigade atau buka akses baca. Keduanya menyentuh peran/izin, yang dilarang dalam batch ini. Akun brigade terverifikasi juga tidak tersedia untuk uji browser. |
| **P1-05** | Enam form akset lokal bersifat independen. Menambahkan guard `processing` yang benar berarti mengelola enam state submit dan potensi race/state mismatch; ini bukan perubahan minimal dan terisolasi. |
| **P1-09** | Filter footer perlu keputusan produk apakah tautan publik tetap ditampilkan untuk pengguna tanpa akses. Mengubahnya berdampak pada navigasi publik dan tidak bisa diputuskan hanya dari kriteria aksesibilitas. Header sudah memakai filter di Batch 1, tetapi footer sengaja tidak disentuh. |

Jumlah temuan yang dipilih tidak dipaksa menjadi lebih dari 3; batas maksimal dipatuhi.

---

## 5. Root cause per temuan

1. **P1-03:** Baris tabel dinamis dirender langsung dengan `NativeSelect`/`<input>` tanpa `Field`, `htmlFor`, `aria-label`, atau `aria-labelledby` ke `<th>`. Nama hanya ada di header visual. Pesan error `items.{index}.pesticide_id` juga berupa `<p>` tanpa `id`, sehingga tidak bisa dirujuk oleh `aria-describedby`. Batch 1 hanya menamai tombol hapus, bukan keempat kontrol.
2. **P1-04:** Dua kontrol dibuat inline dengan atribut `name`, bukan melalui pembungkus `Field` yang digunakan kontrol lain di halaman yang sama. Akibatnya tidak ada label terasosiasi, sementara `required` tetap aktif pada `incident_category`.
3. **P1-08:** Komponen `Field` menampilkan tanda `*` secara visual, tetapi `NativeSelect` tidak menerima prop `required`. Aturan backend sudah `required` dengan `Rule::exists(... position, 'pelayanan_konsumen')`, sehingga ketidaksesuaian terjadi di lapisan HTML/klien saja.

---

## 6. Deskripsi perubahan

1. **P1-03 — `resources/js/pages/Brigade/Requests/Form.tsx`**
   - `aria-label={`Pestisida item ${index + 1}`}` pada `NativeSelect` pestisida.
   - `aria-invalid` dan `aria-describedby={`item-${index}-pesticide-error`}` hanya saat `fieldErrors['items.{index}.pesticide_id']` ada.
   - `<p id={`item-${index}-pesticide-error`}>` pada pesan error yang sudah ada.
   - `aria-label={`Jumlah item ${index + 1}`}`, `Satuan item ${index + 1}`, dan `Catatan item ${index + 1}` pada tiga input.
   - Tidak ada perubahan pada `addItem`, `removeItem`, `submit`, mapping `items.*`, atau tombol hapus dari Batch 1.

2. **P1-04 — `resources/js/pages/OptReporting/ActivityDocumentation/Index.tsx`**
   - `aria-label="Kategori kejadian"` pada `<NativeSelect name="incident_category" required>`.
   - `aria-label="Jumlah peserta"` pada `<input type="number" name="participants">`.
   - `defaultValue`, `required`, `min`, `placeholder`, dan grid tidak diubah.

3. **P1-08 — `resources/js/pages/Laboratory/TestRequests/Create.tsx`**
   - Menambahkan `required` pada `NativeSelect` yang menampilkan `Penanggung Jawab Penerimaan`.
   - `value`, `onChange`, `errors.received_by_personnel_id`, dan daftar personel tidak diubah.

Tidak ada komponen shared yang diubah pada batch ini.

---

## 7. File yang diubah

### File sumber

- `resources/js/pages/Brigade/Requests/Form.tsx`
- `resources/js/pages/OptReporting/ActivityDocumentation/Index.tsx`
- `resources/js/pages/Laboratory/TestRequests/Create.tsx`

### Artefak turunan dan bukti

- `public/build/**` dan wayfinder types dibangun ulang oleh `npm run build`; bukan perubahan sumber yang direncanakan.
- Backup sebelum perubahan: `C:\Users\bptph_3f2bly8\AppData\Local\Temp\simbpt-911b2-backup`.
- Diff terhadap backup: `%TEMP%\simbpt-911b2-source-diff.txt` (hanya 3 file di atas).
- Ringkasan CDP: `%TEMP%\simbpt-911b2-before-summary.txt`, `%TEMP%\simbpt-911b2-after-summary.txt`, serta file JSON mentah `before/after-{desktop,tablet,mobile,anon}.json`.
- Interaksi: `%TEMP%\simbpt-911b2-interaction.json`; validasi required: `%TEMP%\simbpt-911b2-required-check.json`.
- Log: `%TEMP%\simbpt-911b2-types-final.log`, `%TEMP%\simbpt-911b2-build.log`, `%TEMP%\simbpt-911b2-test.log`, `%TEMP%\simbpt-911b2-php-combined.log`.

Tidak ada perubahan pada database, migrasi, struktur data, rute, pengontrol, model, policy/peran, pengujian, atau modul lain.

---

## 8. Bukti sebelum/sesudah per temuan

### 8.1 P1-03 — field dinamis Brigade

| Bukti | Sebelum | Sesudah |
|---|---|---|
| `fieldMissingLabel` visible-field collector, `/permohonan/buat` | 4 | **0** pada 1366×768, 768×1024, dan 390×844 |
| `buttonMissingName` | 0 (tombol hapus sudah bernama di Batch 1) | 0 |
| Nama kontrol pada baris 1 | Tidak ada | `Pestisida item 1`, `Jumlah item 1`, `Satuan item 1`, `Catatan item 1`, `Hapus item 1` |
| Error `items.0.pesticide_id` | Tidak terhubung ke kontrol | `aria-invalid="true"`, `aria-describedby="item-0-pesticide-error"`, target `<p>` ditemukan |

Interaksi CDP pada 1366×768 (`simbpt-911b2-interaction.json`):

- Klik **Tambah Baris**: jumlah baris 1 → 2; label baru `... item 2` muncul.
- Mengetik `catatan-uji` pada `Catatan item 1`: nilai terbaca `catatan-uji`.
- Klik **Tambah Baris** lagi: jumlah baris 3, nilai baris 1 tetap `catatan-uji`.
- Klik **Hapus item 2**: jumlah baris 2, label tersisa `item 1` dan `item 2`, nilai baris 1 tetap `catatan-uji`.
- Klik **Ajukan Permohonan** dengan data kosong: error tampil, `ariaInvalid="true"`, `ariaDescribedBy="item-0-pesticide-error"`, `describedTargetMatches=true`, teks error `The items.0.pesticide_id field is required.`, `duplicateIds=[]`.

Ini membuktikan perbaikan tidak merusak state dinamis dan tidak mengubah mapping error `items.{index}.*`.

### 8.2 P1-04 — Dokumentasi Kegiatan

| Bukti | Sebelum | Sesudah |
|---|---|---|
| `fieldMissingLabel` collector, `/dokumentasi-kegiatan` | 2 | **0** pada ketiga viewport |
| Inspektor terfokus `requiredNoLabel` (1366×768) | 1 | **0** |
| `incident_category` | tanpa label, `required=true` | `aria-label="Kategori kejadian"`, `required=true` |
| `participants` | tanpa label, `type=number` | `aria-label="Jumlah peserta"`, `type=number` |

Interaksi: nilai `incident_category` diubah menjadi `dpi` dan `participants` menjadi `5`; kedua nilai terbaca dan `checkValidity()` kategori bernilai `true`. Tidak ada submit yang dilakukan.

### 8.3 P1-08 — required Laboratorium

| Bukti | Sebelum | Sesudah |
|---|---|---|
| Inspektor terfokus pada `Penanggung Jawab Penerimaan` | `required=false` | `required=true` |
| `fieldMissingLabel` halaman | 0 | 0 (tidak berubah) |
| Validasi native saat nilai dikosongkan | Tidak diuji sebelum (atribut tidak ada) | `emptyValue=""`, `emptyValid=false`, pesan `Please select an item in the list.` |
| Validasi native saat nilai dipulihkan | — | `restoredValue="2"`, `restoredValid=true` |

Nilai awal `2` berasal dari default personel terautentikasi; pengujian mengosongkan nilai hanya di DOM/browser, lalu memulihkannya. Tidak ada request submit atau perubahan data.

### 8.4 Regresi Batch 1

- `skipLinks=["Lewati ke konten utama"]` tetap ada pada semua halaman auth dan anon yang dikumpulkan, sebelum dan sesudah, di ketiga viewport yang diuji.
- `buttonMissingName=0` dan `linkMissingName=0` tetap berlaku pada halaman aplikasi; aria `Halaman sebelumnya` dan `Halaman berikutnya` tetap muncul di `/log-aktivitas` pada ketiga viewport.
- Sumber tetap memuat `aria-label="Pertanyaan untuk asisten"` (`System/Assistant/Index.tsx:323`), `aria-label={`Hapus item ${index + 1}`}` (`Brigade/Requests/Form.tsx:780`), dan `href="/rekapitulasi-dpi/banjir"` (`System/Dashboard/Index.tsx:115`).
- `/login` tetap menunjukkan `buttonMissingName=1` sebelum dan sesudah. Ini false positive yang sudah didokumentasikan di Batch 1: tombol `role="checkbox" id="remember"` memiliki `<Label htmlFor="remember">Ingat saya di perangkat ini</Label>` yang valid.
- Tidak ada komponen shared Batch 1 yang disentuh; tidak ada perubahan `dupIds`, `smallTargets`, `overflow`, atau `docHeight` yang diakibatkan batch ini (nilai sebelum/sesudah identik pada halaman yang sama).

---

## 9. Verifikasi per viewport

Collector yang sama dipakai sebelum dan sesudah dengan viewport eksplisit. Hanya tiga ukuran ini yang diklaim.

| Viewport | Halaman | `fieldMissingLabel` sebelum → sesudah | `buttonMissingName` | `linkMissingName` | `skip` | Catatan |
|---|---|---:|---:|---:|---|---|
| **1366×768** | `/dashboard` | 0 → 0 | 0 | 0 | 1 | Regresi Batch 1 OK |
|  | `/log-aktivitas` | 0 → 0 | 0 | 0 | 1 | Pagination bernama tetap ada |
|  | `/ai-assistant` | 0 → 0 | 0 | 0 | 1 | Field AI tetap bernama |
|  | `/permohonan/buat` | **4 → 0** | 0 | 0 | 1 | P1-03 tertutup |
|  | `/dokumentasi-kegiatan` | **2 → 0** | 0 | 0 | 1 | P1-04 tertutup |
|  | `/iso-17025/permohonan-pengujian/tambah` | 0 → 0 | 0 | 0 | 1 | P1-08 dibuktikan dengan inspektor required |
|  | `/login`, `/` (anonim) | 0 → 0 | 1 → 1 pada `/login` | 0 | 1 | False positive `remember` tidak berubah |
| **768×1024** | `/dashboard` | 0 → 0 | 0 | 0 | 1 | Regresi Batch 1 OK |
|  | `/log-aktivitas` | 0 → 0 | 0 | 0 | 1 | `overflow=12` sebelum = sesudah |
|  | `/ai-assistant` | 0 → 0 | 0 | 0 | 1 | — |
|  | `/permohonan/buat` | **4 → 0** | 0 | 0 | 1 | `overflow=12` sebelum = sesudah |
|  | `/dokumentasi-kegiatan` | **2 → 0** | 0 | 0 | 1 | `overflow=10` sebelum = sesudah |
|  | `/iso-17025/permohonan-pengujian/tambah` | 0 → 0 | 0 | 0 | 1 | — |
| **390×844** | `/dashboard` | 0 → 0 | 0 | 0 | 1 | Regresi Batch 1 OK |
|  | `/log-aktivitas` | 0 → 0 | 0 | 0 | 1 | `overflow=12` sebelum = sesudah |
|  | `/ai-assistant` | 0 → 0 | 0 | 0 | 1 | — |
|  | `/permohonan/buat` | **4 → 0** | 0 | 0 | 1 | `overflow=12` sebelum = sesudah |
|  | `/dokumentasi-kegiatan` | **2 → 0** | 0 | 0 | 1 | `overflow=11` sebelum = sesudah |
|  | `/iso-17025/permohonan-pengujian/tambah` | 0 → 0 | 0 | 0 | 1 | — |

`docHeight`, jumlah target kecil, duplikat id, dan daftar overflow identik sebelum/sesudah pada halaman yang sama. Tidak ada klaim untuk viewport lain.

---

## 10. Test otomatis

| Pemeriksaan | Hasil | Log |
|---|---|---|
| `npm run types:check` | **PASS** — `tsc --noEmit`, tanpa error | `%TEMP%\simbpt-911b2-types-final.log` |
| `npm run build` | **PASS** — `✓ built in 58.45s`; hanya peringatan timing plugin opsional | `%TEMP%\simbpt-911b2-build.log` |
| `npm run test` | **PASS** — 8 file, 46 test | `%TEMP%\simbpt-911b2-test.log` |
| `php artisan test tests/Feature/PesticideTest.php tests/Feature/ActivityDocumentationTest.php tests/Feature/IsoTestRequestWorkflowTest.php` | **PASS** — 47 test, 653 assertion | `%TEMP%\simbpt-911b2-php-combined.log` |

Tidak ada test yang diubah untuk membuat hasil lulus. PHP test menggunakan `DB_DATABASE=:memory:` sesuai `phpunit.xml`, sehingga database lokal tidak dimutasi.

---

## 11. Console browser dan log backend

- Sesi interaksi CDP menghasilkan **6 event console, 0 error/warning/exception** (`simbpt-911b2-interaction.json`). Isinya hanya log info Browser logger/Herd Studio.
- Probe tidak mencatat respons jaringan dengan status ≥400 yang tidak terduga. Error validasi `items.0.pesticide_id` muncul sebagai prop Inertia, bukan JavaScript exception.
- `storage/logs/laravel.log` sebelum dan sesudah interaksi/test tetap `LastWriteTime = 11/26/2026 6:03:55 AM`, `Length = 3.308.432`. Entri error terakhir adalah `[2026-11-25 22:03:55] local.ERROR: The "--columns" option does not exist.` dari perintah CLI lama, bukan halaman uji maupun test batch ini.
- Tidak ada error baru pada build, TypeScript, Vitest, maupun PHP test.

---

## 12. Status P1 setelah batch ini

| Temuan | Status setelah 9.11B.2 | Keterangan |
|---|---|---|
| P1-01 | **OPEN** | Tidak dipilih; butuh keputusan peran/akses |
| P1-02 | **CLOSED** | Tetap dari 9.11B.1 |
| P1-03 | **CLOSED** | Visible `fieldMissingLabel` 4 → 0; error terhubung; interaksi baris lulus |
| P1-04 | **CLOSED** | Visible `fieldMissingLabel` 2 → 0; required/no-label 1 → 0 |
| P1-05 | **OPEN** | Tidak dipilih; enam guard submit belum diubah |
| P1-06 | **CLOSED** | Tetap dari 9.11B.1 |
| P1-07 | **CLOSED** | Tetap dari 9.11B.1 |
| P1-08 | **CLOSED untuk halaman yang diaudit** | `required=false → true`; validasi native kosong gagal, nilai valid lolos |
| P1-09 | **OPEN** | Tidak dipilih; butuh keputusan produk |

Ringkasan: P0 **0**, P1 **6 closed / 3 open**, P2 dan P3 tidak diubah.

---

## 13. Risiko regresi dan residual

- **Risiko regresi rendah untuk perubahan yang dibuat.** Diff hanya menambahkan atribut aksesibilitas; tidak ada perubahan state, validasi server, rute, atau hak akses. Interaksi menambah/menghapus baris dan error binding berhasil; test terkait lulus.
- **P1-08 residual:** pola serupa juga terlihat pada `resources/js/pages/Laboratory/Samples/Edit.tsx`, tetapi tidak termasuk bukti audit 9.11A dan tidak diubah pada batch ini. Halaman edit sampel juga tidak dapat diverifikasi dengan cookie yang tersedia (403), sehingga tidak ada klaim perbaikan untuk halaman tersebut.
- **Temuan OPEN disengaja:** P1-01, P1-05, dan P1-09 masih menjadi risiko operasional/aksesibilitas tersendiri.
- **Overflow existing:** `overflow` pada 768×1024 dan 390×844 untuk `/log-aktivitas`, `/permohonan/buat`, dan `/dokumentasi-kegiatan` sudah ada sebelum perubahan dan jumlahnya identik sesudahnya; bukan regresi batch ini dan tidak dikerjakan karena termasuk P2.
- **Hidden inputs:** inspektor tanpa filter visibility masih melaporkan dua `<input type="file" class="hidden">` tanpa label pada `/permohonan/buat`. Keduanya berukuran 0×0 dan tidak masuk metrik visible-field CDP; bukan field dinamis P1-03.
- **Keterbatasan bukti:** screenshot tidak diinterpretasikan secara visual; verifikasi memakai DOM, atribut, computed style, dan geometri CDP. Produksi tidak diuji. Dataset lokal kecil dan uji peran hanya memakai admin; tidak ada uji petugas brigade.

---

## 14. P2/P3 tidak dikerjakan

Sesuai batas tahap, tidak ada temuan P2 atau P3 yang dikerjakan, termasuk perbaikan tata letak tabel lebar, kontras, status prototipe, ukuran target kecil, dan overflow yang disebutkan dalam audit 9.11A. Tidak ada temuan baru yang ditambahkan ke scope batch ini.

---

## 15. Kesimpulan

**PASS WITH WARNINGS.**

Ketiga temuan yang dipilih — P1-03, P1-04, dan P1-08 — telah diperbaiki dengan diff minimal, diverifikasi sebelum/sesudah pada **1366×768, 768×1024, dan 390×844**, diuji secara interaktif, dan didukung oleh TypeScript, build produksi, Vitest, serta PHP test terkait. Regresi Batch 1 tidak teramati.

Status masih **WARNING** karena tiga P1 (P1-01, P1-05, P1-09) sengaja tetap OPEN, aksesibilitas global belum dinyatakan PASS, bukti berasal dari lingkungan lokal, dan satu pola `required` serupa di halaman edit sampel tidak menjadi bagian dari batch ini.

**STOP — Tahap 9.11B.3 tidak dimulai.**

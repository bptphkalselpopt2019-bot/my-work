# Daftar Masalah dan Rekomendasi Proses Bisnis Tahap 9.7

Tanggal: 24 November 2026  
Status: **Rekomendasi perbaikan proses, bukan perubahan business logic. Belum ada yang diimplementasikan.**

Sumber: `BUSINESS_PROCESS_MAP.md`, `WORKFLOW_VALIDATION_REPORT.md`, `USER_RESPONSIBILITY_MATRIX.md`, `CROSS_MODULE_INTEGRATION_REPORT.md`, serta tiga audit alur kerja (OPT/Brigade, Laboratorium/ISO, Role/Integrasi) yang sudah diverifikasi silang terhadap source.

---

## 1. Prinsip

- Perbaikan diurutkan berdasarkan **dampak pada pekerjaan operasional BPTPH/LPHP**, bukan kemudahan teknis.
- “Sesuai” dalam audit ini berarti sesuai dengan alur yang terlihat di implementasi dan test, **bukan** klaim kesesuaian dengan SOP organisasi yang belum tersedia.
- Tidak ada relasi, status, peran, atau SOP baru yang diusulkan tanpa keputusan bisnis terlebih dahulu.
- Tidak ada perubahan data produksi, konfigurasi, atau business logic dalam tahap ini.
- Prioritas **Critical** menandakan artifact yang salah/tidak tersimpan; **High** menandakan tahap penting yang tidak dapat dibuktikan atau dapat dilewati; **Medium/Low** menandakan konsistensi dan utang teknis.

---

## 2. Masalah dan rekomendasi

### Prioritas Critical

| No | Proses / modul | Masalah | Dampak operasional | Rekomendasi | Status bukti |
| --- | --- | --- | --- | --- | --- |
| BP-01 | Pelaporan DPI & Serangan OPT | Tombol simpan hanya `setNotice(true)`; data tidak masuk backend, tetapi halaman aktif di menu dan kartu layanan BrigadeServices. | Laporan bencana/serangan bisa dianggap terkirim padahal hilang. | Putuskan status: hubungkan ke alur rekap yang sudah ada, atau tandakan sebagai demo dan keluarkan dari menu operasional. | Source + UI + nol test |
| BP-02 | Laboratorium — LHU | `issueLhu()` (`IsoTestRequestController.php:1499`, route `web.php:400`) mengubah status langsung menjadi `lhu_terbit` dari `pengujian_selesai`/`menunggu_penerbitan_lhu`, melewati `submitLhuForApproval()` dan `approveLhu()` kepala laboratorium. | LHU berhasil terbit tanpa pengesahan yang tercatat. | Putuskan jalur penerbitan yang sah dan pastikan `lhu_approved_by_personnel_id` tidak boleh kosong pada LHU terbit sebelum status diubah. | Source diverifikasi langsung |
| BP-03 | OPT — verifikasi | 2 laporan terverifikasi memiliki `plant_age`, koordinat, dan foto kosong serta selisih hitungan. | Keputusan pengendalian berbasis angka yang tidak konsisten. | Audit manual record, koreksi melalui alur terkontrol, dan tambahkan pemeriksaan kelengkapan saat verifikasi. | DB snapshot + test verifikasi |
| BP-04 | User Management | 6 akun memakai NIP yang sama; validasi `nip` hanya `nullable\|string\|max:50` dan migrasi hanya meng-unique-kan `email`. | Penanggung jawab dan penandatangan tidak dapat dibedakan. | Tegakkan keunikan/kejelasan NIP dan bersihkan akun demo melalui prosedur data. | DB snapshot + source |
| BP-05 | Laboratorium — independensi | Tidak ada pemeriksaan reviewer ≠ penerima sampel, verifikator ≠ analis, approver ≠ verifikator, atau approver LHU ≠ preparer LHU; `verify()`/`approve()` dapat dilakukan koordinator teknis yang sama. | Risiko konflik kepentingan pada pemeriksaan hasil uji. | Tetapkan aturan independensi yang disetujui, lalu terapkan di transisi terkait. | Source + test |
| BP-06 | ISO — audit internal | `canWorkOnAudit()` juga menerima manajer mutu, sehingga auditor dapat mengaudit area/work-nya sendiri. Aturan verifier NCR ≠ PIC sudah ada dan teruji. | Pemeriksa dan yang diperiksa dapat sama pada sebagian alur audit. | Perluas aturan independensi audit sesuai keputusan pemilik proses. | Source + `IsoInternalAuditTest` |

### Prioritas High

| No | Proses / modul | Masalah | Dampak operasional | Rekomendasi | Status bukti |
| --- | --- | --- | --- | --- | --- |
| BP-07 | OPT/DPI — siklus laporan | Hanya create + verify. Tidak ada field/route/`*_events` untuk ditolak, revisi, batal, arsip, edit, atau hapus; pembuatan laporan tidak diaudit (`report.verified` saja). | Tidak ada jejak siapa yang membuat/membatalkan laporan dan mengapa. | Tentukan status lanjutan yang benar-benar diperlukan beserta pemiliknya, baru implementasikan bila disetujui. | Source + test |
| BP-08 | DPI — akses verifier | Daftar/ekspor memakai `!isAdmin()` (`DpiReportController.php:366,467,484`), sementara `years`/`create()` memakai `!isAdmin() && !canVerifyReports()` (`:92,107`). | Verifier melihat tahun/form tetapi tidak melihat daftar/ekspor laporan petugas lain. | Samakan kriteria akses daftar, ekspor, tahun, dan form. | Source diverifikasi langsung |
| BP-09 | Dokumentasi kegiatan | Hanya create + monitoring; `status` default `tercatat` ditampilkan tanpa transisi; tidak ada edit/update/delete/detail. | Salah input tidak bisa dikoreksi petugas; butuh intervensi teknis. | Tambahkan koreksi dengan audit trail dan batas status yang jelas. | Test hanya create + monitoring |
| BP-10 | ISO — dokumen mutu | Status `berlaku` dipilih langsung saat unggah tanpa approval; pusat dokumen hanya daftar + tautan unduh, tanpa penerima/tanggal/bukti distribusi. | Tidak ada penanggung persetujuan dan penerima dokumen mutu. | Tentukan tahap approval dan bukti distribusi yang diperlukan; jangan menambah tabel sebelum keputusan disetujui. | Source + test |
| BP-11 | Laboratorium — uji & amandemen | `completeTest()` ditolak bila masih ada `testRecords`, tetapi `IsoTestRecordController::approve()` otomatis menyelesaikan permohonan; test alur penuh memakai permohonan tanpa sampel. `amendLhu()` membuat versi `-A1` tanpa re-approval. | Jalur penyelesaian ganda dan amandemen tanpa pengesahan ulang. | Pilih satu jalur penyelesaian dan tentukan apakah amandemen perlu pengesahan ulang. | Source + test |
| BP-12 | Reporting | Laporan umum 10 jenis tidak memiliki test fungsi/filter/ekspor/cetak. | Output untuk koordinasi bisa salah tanpa terdeteksi. | Uji tiap jenis laporan, filter tanggal, CSV, dan cetak dengan data uji aman. | Hanya `RoleBoundaryTest` |
| BP-13 | Brigade — cabang alur | Tolak/revisi permohonan, revisi BAST, batal distribusi/pengadaan, edit pasca-setujui, dan batal permohonan ada di source/UI tetapi **TIDAK ADA TEST**. | Penanggung jawab cabang tersebut belum terbukti berjalan. | Tambahkan feature test untuk status dan policy yang sudah ada, tanpa mengubah aturan saat ini. | Source + UI |
| BP-14 | Brigade — permohonan stok | Tidak ada test create/status/delete/cetak; status dapat diubah ke nilai mana pun dari enum; penghapusan draft tidak diaudit. | Proses pendukung bisa gagal atau berubah tanpa jejak. | Tambahkan feature test dan tentukan apakah transisi perlu dibatasi lebih lanjut. | Source only |
| BP-15 | Lintas modul — audit trail | Data aktual hanya mencatat `user_id = 1`; 45 dari 83 tabel non-migrasi kosong; jejak OPT/Brigade tidak seragam (`audit_logs`, `bast_histories`, `brigade_asset_events`, ledger). | Tanggung jawab multipengguna dan kesiapan modul tidak terbukti. | Verifikasi `AuditLogger` dengan dua akun; konfirmasi operasional tabel kosong; tentukan format jejak minimum jika diperlukan. | DB snapshot + test |
| BP-16 | Master Data | Tabel master lama dan baru koeksistensi (`komoditas_opt`/`opt_targets`, `pestisida_opt`/`pesticides`, `pestisida_bahan_aktif`/`active_ingredients`). | Rekomendasi pestisida/OPT dapat berbeda antarhalaman. | Tetapkan satu sumber kebenaran dan rencana arbitrasi; jangan hapus tabel sebelum migrasi disetujui. | DB snapshot + test |
| BP-17 | Registrasi | Nonaktif, 2 test skipped, `FortifyServiceProvider` merender view `auth/register` yang tidak ada. | URL registrasi bisa error; celah pengujian tertutup. | Selaraskan konfigurasi, view, menu, dan status test. | Source + test skipped |

### Prioritas Medium

| No | Proses / modul | Masalah | Dampak operasional | Rekomendasi | Status bukti |
| --- | --- | --- | --- | --- | --- |
| BP-18 | BrigadeServices | Path typo `1bridage` dan kartu mengarah ke prototipe. | Petugas masuk ke halaman yang tidak menyimpan data. | Rapikan route/shim dan target kartu setelah BP-01 diputuskan. | Source |
| BP-19 | ISO — otorisasi | Tidak ada `Iso*Policy` terpusat; aturan tersebar di `iso.position`, `role:admin`, dan `abort_unless` manual. Endpoint dokumen/peralatan/personel hanya `role:admin`. | Inkonsistensi wewenang antarendpoint sulit diaudit. | Konsolidasikan aturan setelah pemilik proses menyetujui matriks wewenang. | Source |
| BP-20 | ISO & Master Data — test | Personel/pelatihan, pusat dokumen, OPT target, kategori, bahan aktif, referensi, dan master peralatan tanpa test khusus. | Perubahan kecil bisa merusak relasi tanpa terdeteksi. | Tambahkan test bertahap pada endpoint yang dipakai operasional. | Inventarisasi test |
| BP-21 | ISO & QC — data aktual | Tabel NCR, arsip rekaman, LHU amendment, dokumen, dan QC kosong pada snapshot. | Alur teruji di test tetapi belum ada bukti pemakaian operasional. | Lakukan konfirmasi operasional dengan data uji aman; jangan mengisi data produksi sebagai pengujian. | DB snapshot |
| BP-22 | Navigasi | Metadata `route-map` menyebut `module:master_data`, runtime `role:admin`; `routePath` tidak dipakai. | Salah paham aturan akses saat konfigurasi. | Selaraskan metadata dengan gate runtime. | Test navigasi |
| BP-23 | Lintas modul — UX/a11y | Loading/error state tidak konsisten; 6 `window.confirm`; 7 tombol ikon tanpa `aria-label`. | Aksi bisa diklik berulang; aksesibilitas rendah. | Standarisasi state, `useConfirm()`, dan label aksesibel. | Audit 9.6 |
| BP-24 | Frontend | Tidak ada test render halaman/E2E; tooling preview memiliki error `innerText`/`ownerDocument` sejak baseline. | Bug interaksi tidak tertangkap CI dan verifikasi visual terhambat. | Tambahkan smoke test halaman kritis sebagai pelengkap test backend; investigasi tooling terpisah. | 40 test JS hanya hook/API |
| BP-25 | Settings | 2FA/passkey bergantung flag runtime; passkey 0 baris. | Status keamanan akun bisa salah diasumsikan. | Verifikasi konfigurasi produksi dan jalankan test dengan flag aktif. | Test kondisional |

### Prioritas Low

| No | Proses / modul | Masalah | Dampak operasional | Rekomendasi |
| --- | --- | --- | --- | --- |
| BP-26 | Dokumentasi/Gallery | Entri sengaja nonaktif tetapi dapat menimbulkan ekspektasi. | Kecil. | Tandakan sebagai tidak tersedia di panduan pengguna. |
| BP-27 | Kualitas kode | Gate `npm run check`, Pint, PHPStan masih merah (baseline). | Menyembunyikan error baru. | Tangani sebagai program terpisah, jangan campur dengan perbaikan proses. |
| BP-28 | Konsentrasi peran | Mutasi administratif Brigade berada di `role:admin`; petugas terutama mengajukan, mengunggah BAST, mendokumentasikan, dan melihat data sendiri. | Beban dan ketergantungan pada admin tinggi, meski sesuai batas kode. | Evaluasi beban kerja sebelum memutuskan perubahan peran; jangan menambah peran baru dalam tahap ini. |

---

## 3. Urutan rekomendasi berdasarkan dampak

```text
1.  BP-01       hentikan input yang hilang
2.  BP-02       putuskan/tegakkan pengesahan LHU sebelum terbit
3.  BP-03/04    perbaiki angka terverifikasi dan identitas penanggung jawab
4.  BP-05/06    independensi laboratorium dan audit internal
5.  BP-07/08    jejak siklus OPT/DPI dan akses verifier DPI
6.  BP-09/10    koreksi dokumentasi kegiatan dan approval/distribusi dokumen mutu
7.  BP-11       satu jalur penyelesaian uji + amandemen
8.  BP-12/13/14 buktikan laporan umum dan cabang/alur pendukung Brigade dengan test
9.  BP-15/16    audit trail dan sumber data master
10. BP-17       selaraskan status registrasi
11. BP-18..25   konsistensi route, wewenang, test, UX, dan keamanan akun
12. BP-26..28   utang teknis dan evaluasi beban peran terpisah
```

## 4. Yang tidak boleh dilakukan

- Menambah fitur baru sebelum status prototipe, koreksi data, dan pengesahan LHU diputuskan.
- Mengubah business logic atau status transisi tanpa persetujuan hasil evaluasi.
- Menghapus data produksi, upload, `.env`, konfigurasi aktif, atau migrasi destruktif.
- Menganggap test lolos sebagai bukti kesesuaian SOP organisasi; SOP harus diverifikasi oleh pemilik proses.
- Menyatakan proses “sesuai” hanya karena UI tersedia.
- Menyatakan aplikasi production-ready sebelum Critical/High selesai dan gate regresi stabil.

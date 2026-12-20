# Matriks Validasi Data Tahap 9.8

Tanggal: 24 November 2026  
Status: **Dokumentasi validasi yang terlihat di kode dan hasil pengamatan snapshot. Bukan spesifikasi baru.**  
Sumber: controller/Request/Model/migrasi aktual + snapshot read-only `sim-bpt-98-audit.sqlite`.

Legenda status:

- **Sesuai** — aturan aplikasi, tipe DB, dan data snapshot selaras.
- **Tidak sesuai** — ada kontradiksi terbukti antara aturan/data/status.
- **Belum terbukti** — aturan ada tetapi tabel kosong/tidak ada data aktual.
- **Perlu konfirmasi** — dasar teknis/SOP belum tersedia; tidak dinyatakan salah.

---

## 1. Identitas dan akses

| Modul | Field / aturan | Validasi aplikasi | DB / tipe | Null / wajib | Bukti snapshot | Status | Catatan |
| --- | --- | --- | --- | --- | --- | --- | --- |
| User | `email` | `required|email|unique:users,email` (pendaftaran/user controller) | `varchar`, unique index | wajib | 11 email unik | Sesuai | — |
| User | `nip` | `nullable|string|max:50` | `varchar`, **tanpa unique** | opsional | 6 akun NIP `199206042019031009` | **Tidak sesuai** | DQ-003; identitas penandatangan tidak unik. |
| User | `role` | konstanta `admin`/`petugas` | `varchar` default `petugas` | wajib | 1 admin, 10 petugas | Sesuai | Tidak ada `CHECK` DB. |
| User | `can_verify_reports` | boolean, gate verifikasi | `tinyint(1)` default 0 | wajib | 0 dari 11 bernilai 1 | **Tidak sesuai** | 3 laporan terverifikasi tanpa verifier yang memenuhi syarat. |
| User | `is_active` | boolean | `tinyint(1)` default 1 | wajib | 11/11 aktif | Sesuai | Akun demo aktif semua. |
| Audit | `audit_logs.user_id` | diisi `Auth::id()` oleh `AuditLogger` | FK `users.id` `SET NULL` | nullable | 72/72 = 1 | **Tidak sesuai** | DQ-007/DI-07; tidak ada bukti multipengguna. |
| Audit | `from`/`to` filter | `$request->only()` tanpa validasi tanggal | — | opsional | — | **Perlu perbaikan** | `AuditController.php:14-26`. |

---

## 2. Pelaporan OPT

| Field / aturan | Validasi aplikasi | DB / tipe | Rentang / satuan | Null / wajib | Bukti snapshot | Status | Catatan |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `year` | `integer|between:2000,2100` | INTEGER | 2000–2100 | wajib | 2026, 2026 | Sesuai | `OptReportController.php:498-500`. |
| `month` | `integer|between:1,12` | INTEGER | 1–12 | wajib | 11, 11 | Sesuai | — |
| `period` | `in:I,II` | varchar | I / II | wajib | I, II | Perlu konfirmasi | Bulan 11 memakai I/II; definisi periode belum tersedia (DQ-019). |
| `kabupaten_id`, `kecamatan_id`, `desa_id` | `integer|exists:regions,id` + `RegionHierarchy::resolve()` | FK `RESTRICT` | hierarki wilayah | wajib | 14/8/15 | Sesuai | Snapshot tidak punya orphan parent/duplikat kode region. |
| `commodity_id`, `opt_target_id` | `integer|exists` + pivot komoditas–OPT | FK `RESTRICT` | master aktif | wajib | 3 / 8 | Sesuai di data | Pasangan ada di `komoditas_opt`; sumber master tetap ambigu (DQ-008). |
| `plant_age` | `nullable|integer|min:0|max:65535` | INTEGER nullable | 0–65535 hari | opsional | NULL, NULL | Sesuai aturan, tapi tidak lengkap | DQ-005; bukan pelanggaran validasi, tetapi kelengkapan untuk verifikasi perlu diputuskan. |
| `planting_area` | `numeric|decimal:0,2|gt:0|max:9999999999.99` | numeric | > 0, maks 9.999.999.999,99 | wajib | 1, 1 | Sesuai | — |
| `area_unit` | `in:Ha,m²` | varchar | Ha atau m² | wajib | Ha, Ha | Sesuai | Harus sama dengan periode sebelumnya (`:559-562`). |
| `prior/current/remaining/added_*_area` | `numeric|decimal:0,2|min:0|max` | numeric cast `decimal:2` | ≥ 0 | wajib | 0–1 | Sesuai | `current = remaining + added`; `prior = previous.current`. |
| `controlled_area`, `harvested_area` | `numeric|decimal:0,2|min:0` | numeric | ≥ 0 | wajib | 0 / 1 | Sesuai | Rekonsiliasi `prior = sisa+puso+terkendali+panen` lolos. |
| `control_*_area` | `numeric|decimal:0,2|min:0` | numeric | ≥ 0 | wajib (impor default 0) | semua 0 | Sesuai | Empat metode pengendalian tidak boleh negatif. |
| `coordinates` | `nullable|string|max:100` | varchar nullable | teks ≤100 | opsional | NULL, NULL | Sesuai aturan, tidak lengkap | DQ-005. |
| `photos` / `photo_paths` | `nullable|array|max:10`; tiap `image|max:10240` | TEXT/JSON nullable | ≤10 file, ≤10 MB | opsional | `[]`, `[]` | **Tidak lengkap** | Tidak ada path foto walaupun sudah terverifikasi. |
| `verification_status` | `belum_diverifikasi` → `terverifikasi` | varchar | dua status aplikasi | wajib | 2/2 terverifikasi | **Tidak sesuai** | Lihat `verified_by` berikut. |
| `verified_by`, `validated_at` | ditulis `ReportVerificationController.php:53-65` | FK `SET NULL`; datetime | actor verifikasi | nullable | NULL + tanggal terisi | **Tidak sesuai** | DQ-001/DI-06; status tidak dapat dibuktikan. |

---

## 3. Pelaporan DPI

| Field / aturan | Validasi aplikasi | DB / tipe | Bukti snapshot | Status | Catatan |
| --- | --- | --- | --- | --- | --- |
| `hazard_type`, `event_code` | enum aplikasi / kode event | varchar | `banjir`, UUID | Sesuai | `event_code` UUID bukan kode domain; **perlu konfirmasi** jika ada format resmi. |
| `year`, `month`, `period` | sama dengan OPT | INTEGER/varchar | 2026, 11, I | Perlu konfirmasi | Sama dengan DQ-019. |
| `previous_state`, `remaining_state`, `added_state`, `current_state` | JSON array per kunci (`terkena`, `puso`, `surut` untuk banjir) | TEXT cast array | `terkena=0`, `puso=0`, `surut=0` | Sesuai secara penjumlahan | Rumus `current = remaining + added`; dasar kunci **perlu konfirmasi**. |
| `planting_area`, `area_unit` | sama dengan OPT | numeric/varchar | 10 / Ha | Sesuai | — |
| `plant_age`, `coordinates`, `photo_paths` | opsional | nullable | NULL / NULL / `[]` | Tidak lengkap | DQ-005. |
| `verified_by` | ditulis saat verifikasi | FK `SET NULL` | NULL | **Tidak sesuai** | DQ-001. |
| Akses daftar/ekspor | `!isAdmin()` | controller `:366,467,484` | — | **Tidak sesuai** | Form/tahun memakai `!isAdmin() && !canVerifyReports()` (`:92,107`). |

---

## 4. Brigade dan layanan

| Field / aturan | Validasi aplikasi | DB / tipe | Bukti snapshot | Status | Catatan |
| --- | --- | --- | --- | --- | --- |
| Permohonan `PesticideRequest` | status konstanta; cabang tolak/revisi ada di controller | varchar; FK user `CASCADE` | tabel kosong | Belum terbukti | Tidak ada test untuk cabang tersebut (DQ-014). |
| `StockRequests` | status/enum aplikasi; create/update/status/delete | FK `created_by SET NULL`, `pesticide_id RESTRICT` | tabel kosong | Belum terbukti | Tidak ada test; delete tidak diaudit. |
| BAST | status konstanta; unggah & verifikasi | FK `distribution CASCADE`, histori `CASCADE` | tabel kosong | Belum terbukti | Histori mengikutsertakan cascade. |
| Distribusi | status & jumlah | FK `request RESTRICT`, detail `CASCADE` | tabel kosong | Belum terbukti | — |
| Stok/ledger | saldo `Σ in - out`; FEFO/reservasi di `StockService` | numeric | tabel kosong | Belum terbukti | Dasar valuasi **perlu konfirmasi** (DQ-010). |
| `activity_documentations.affected_area` | `nullable|numeric|decimal:0,2|min:0|max:9999999999.99` | numeric | tabel kosong | Belum terbukti | — |
| `activity_documentations.handled_area` | `lte:affected_area` | numeric | tabel kosong | Belum terbukti | Validasi lintas field sudah benar. |
| `activity_date` | `required|date|before_or_equal:today` | date | tabel kosong | Belum terbukti | — |
| `status` dokumentasi | tidak ada input; default DB `tercatat` | varchar default `tercatat` | tabel kosong | **Tidak sesuai desain** | Tidak ada transisi/edit; DQ-012. |
| Bukti monitoring | `monitoring_date >= activity_date`, attachment wajib 1–10 | date/JSON | tabel kosong | Belum terbukti | `ActivityDocumentationController.php:390-403`. |

---

## 5. Laboratorium / ISO IEC 17025:2017

| Field / aturan | Validasi aplikasi | DB / tipe | Bukti snapshot | Status | Catatan |
| --- | --- | --- | --- | --- | --- |
| `request_number` | generator `PU/YYYY/ROM/####` | varchar, unique | 4 unik | Sesuai | Generator tanpa lock/retry; DI-01. |
| `customer_name`, `received_on`, minimal 1 sampel | `required` | varchar/date | 4/4 terisi | Sesuai | `IsoTestRequestController.php:274-314`. |
| `target_completion_on` | default `received_on + 15 hari`; edit sampel boleh manual | date | id 2 = 17 hari; id 5 = 15 hari | Perlu konfirmasi | Aturan 15 hari tidak mutlak (DI-04/DQ-019). |
| `status` | konstanta + helper `can*` | varchar default `menunggu_kaji_ulang` | 4 status berbeda | Sesuai, kecuali LHU | Jalur `issueLhu()` melewati approval (DI-03). |
| Kode `SMP` | generator `SMP/YYYY/ROM/####` | varchar, unique | 3 pola + 1 demo label | Sesuai | Format manual demo **perlu konfirmasi** jika dipakai produksi. |
| `sample_condition` | opsional | varchar nullable | 4/4 NULL | Perlu konfirmasi | Kelengkapan minimum belum ditetapkan. |
| `sample_count` | wajib > 0 di permohonan | integer | 1, 3, 1, 1 | Sesuai | — |
| `tested_on` | `>= test_started_on` | date | 2026-11-21 pada rekaman #1 | Sesuai | — |
| Hasil uji | array 1–30 per rekaman | pivot/TEXT | 1 hasil (`8`, tanpa satuan) | Sesuai | `unit` NULL; satuan hasil **perlu konfirmasi**. |
| Alat uji | aktif, bukan `tidak_layak`, kalibrasi null atau ≥ `tested_on` | FK `RESTRICT` | 4 alat aktif | Sesuai sebagian | `last_calibrated_on` NULL; kebijakan **perlu konfirmasi** (F-10). |
| Verifikator/approver rekaman | tidak ada aturan independensi | FK `SET NULL` | verifier = approver = personel #4 | **Tidak sesuai kontrol** | DQ-006. |
| `lhu_number` | generator `LHU/...`; manual unique | varchar, unique | 1 unik | Sesuai | Amandemen `-A1-A2` tidak stabil (DI-02). |
| `lhu_approved_by_personnel_id` | wajib hanya di jalur `approveLhu()` | FK `SET NULL` | NULL pada LHU terbit | **Tidak sesuai** | DI-03/DQ-002. |
| `lhu_file_path`, `handover_receipt_path` | opsional di `issueLhu()` | varchar nullable | keduanya NULL | **Tidak sesuai kelengkapan** | PDF final tidak diwajibkan. |
| `sha256` arsip | `hash_file()` saat arsip | varchar nullable | arsip kosong di snapshot | Belum terbukti | Arsip backfill dapat NULL/0 (DI-02). |
| QC `z_score`, `conformity_status` | input user, rentang ±99.999.999 | numeric/varchar | tabel QC kosong | Perlu konfirmasi | Tidak dihitung ulang dari hasil (DI-10). |
| Dokumen mutu | status dipilih saat unggah; bisa langsung `berlaku` | varchar default `draft` | tabel kosong | **Tidak sesuai desain** | DQ-013; tidak ada bukti distribusi. |
| NCR / arsip / amandemen / QC | aturan ada di controller | tabel khusus | kosong | Belum terbukti | Tidak boleh diisi data produksi sebagai uji. |

---

## 6. Dashboard, laporan, dan ekspor

| Field / agregat | Perlakuan kode | Status | Catatan |
| --- | --- | --- | --- |
| `from`, `to` laporan | `$request->only()` → `whereDate`, tanpa validasi | **Perlu perbaikan** | `ReportController.php:39,61,86`. |
| Makna `from/to` stok | dipakai pada `expiry_date` | Perlu konfirmasi | `:120-121`; jenis laporan lain memakai kolom berbeda. |
| Ringkasan laporan | `count()`/`SUM()` sesuai status per jenis | Belum terbukti | Tabel Brigade kosong; 10 jenis laporan tanpa test fungsional. |
| `reports_year` dashboard | `whereYear('created_at', year)` pada OPT + DPI | **Tidak sesuai metrik periode** | Tidak memakai `year` laporan (DQ-010). |
| `stock_value` | `Σ ledger signed qty × pb.price` | Perlu konfirmasi | Dasar valuasi tidak terdokumentasi. |
| `monthlyOutgoing` vs `stockByCategory` | `StockTransaction.total_quantity` vs `stock_transaction_details.quantity` | Potensial beda | Perlu rekonsiliasi dengan data uji aman. |
| Ekspor CSV | BOM + `CsvExport::sanitizeCell()` | Sesuai | `ReportController.php:63-79`. |
| Cetak | view `print.report` dengan ringkasan | Belum terbukti | Tidak ada test render/print. |

---

## 7. Master, satuan, dan format

| Master | Validasi aplikasi | Data snapshot | Status | Catatan |
| --- | --- | --- | --- | --- |
| Komoditas | CRUD + import; kode opsional | 7 baris, semua punya `image_path` | Sesuai | 1 file public orphan tidak direferensikan. |
| OPT target | `name`, `type`, `commodityLinks()` | 13 baris, kode OPT-001… | Sesuai | Master lama `komoditas_opt` tetap ada. |
| Pestisida | `code`, `trade_name`, `active_ingredient`, `category_id`, `unit`, `min_stock` | 9 baris | Sesuai sebagian | `active_ingredient` teks masih dipakai di samping tabel normalisasi. |
| Dosis `pestisida_opt.dose` | `varchar` + `dose_unit` | contoh `1 ml/l`; banyak NULL | Perlu konfirmasi | Satuan tidak terstandardisasi di DB; jangan diganti otomatis. |
| Bahan aktif | tabel lama + baru | 13 + 13 baris | Sesuai data, ambigu desain | DQ-008. |
| Wilayah | kode unik, hierarki 4 level | 31 baris; 0 orphan; 0 duplikat kode | Sesuai | — |
| Kode iso | unique index | 0 duplikat | Sesuai | Generator tanpa lock (DI-01). |

### 7.1 Temuan validasi tambahan hasil audit lanjutan

| Field / aturan | Bukti kode | Status | Catatan |
| --- | --- | --- | --- |
| `items.*.unit` permohonan Brigade | `required\|string\|max:30`, tidak dicocokkan dengan `pesticides.unit` (`PesticideRequestController.php:341-365`) | **Tidak sesuai** | DQ-032; satuan salah masuk distribusi/BAST/transaksi. |
| `items.*.quantity` permohonan Brigade | `numeric\|min:0.01`, tanpa `decimal`/`max` (`PesticideRequestController.php:343`); kolom `decimal(14,2)` | **Tidak sesuai** | DQ-032. |
| OPT import luas | Tanpa `max:9999999999.99` (`OptReportController.php:290-318`); form memakai batas tersebut (`:508-524`) | **Tidak sesuai** | DQ-033; DB `decimal(12,2)`. |
| OPT area field kosong | UI menyatakan `0`, backend `null` (`OptAreaRecordingController.php:626-629`); `totals()` baca null sebagai 0 | **Tidak sesuai kontrak** | DQ-034. |
| OPT area rekonsiliasi | Tidak ada perbandingan LSS→LTS→LP→LKS (`OptAreaRecordingController.php:545-563`) | Perlu konfirmasi | DQ-035; jangan tambah rumus tanpa SOP. |
| `reserved_quantity` | Dibaca di `StockLedger.php:45-56`, tidak ditulis saat `preparing` (`VerificationController.php:220-236`) | **Tidak sesuai alur** | DQ-031. |
| `commodities.code`, `opt_targets.code` | Nullable tanpa unique (`migrations/2026_11_04_000001...:28-33,54-65`) | **Tidak sesuai jika dipakai sebagai kunci** | DQ-045. |
| `iso_sample_id` pada unique parameter | Kolom nullable dalam unique `(request, sample, parameter)` (`migrations/2026_11_22_000004...:11-23`) | Perlu konfirmasi | DQ-048; uji duplikat NULL. |
| Tipe luasan OPT/DPI vs OPT area | `decimal(12,2)` + satuan default vs `decimal(14,2)` + satuan wajib | **Tidak seragam** | DQ-049. |
| `low_stock` dashboard vs alert | Kartu: saldo `>0` tanpa `is_active`; alert: `is_active=true`, termasuk saldo 0 (`DashboardController.php:175,198-222`) | **Tidak sesuai** | DQ-037. |
| Download bukti ISO | Hanya cek keberadaan file, grup `iso.position` generik (`routes\web.php:204-224,256-265`) | **Tidak sesuai** | DQ-043; perlu otorisasi per-record. |
| Checksum upload | Hanya `IsoDocumentController.php:94` yang menyimpan `sha256` | **Tidak merata** | DQ-044. |
| Prototipe DPI/Serangan OPT | Label “belum disimpan” eksplisit; rekap nyata di `OptReportRecap`/`DpiReportRecap` | Sesuai dengan penandaan | DQ-004; risiko kebingungan, bukan hilang data. |

---

## 8. Ringkasan status matriks

| Status | Makna | Contoh temuan |
| --- | --- | --- |
| **Tidak sesuai** | Kontradiksi terbukti | `verified_by` NULL pada laporan terverifikasi; LHU tanpa approval; NIP duplikat; kriteria akses DPI tidak konsisten; satuan Brigade bebas; import OPT tanpa batas; `low_stock` dua definisi. |
| **Belum terbukti** | Aturan ada, data kosong | Brigade, dokumentasi, dokumen mutu, NCR/QC/arsip; dampak konkurensi reservasi dan migrasi ledger. |
| **Perlu konfirmasi** | Dasar belum tersedia | Definisi period I/II, target 15 hari, satuan hasil uji, valuasi stok, z-score QC, rekonsiliasi OPT area, makna `unmet` dan `usageByOpt`. |
| **Sesuai** | Selaras | Rentang tahun/bulan/luas OPT, hierarki wilayah, unique kode ISO, validasi attachment dokumentasi. |

Matriks ini tidak menambah aturan baru. Setiap perubahan validasi harus menunggu keputusan pemilik proses dan tidak boleh mengubah data historis hanya untuk memenuhi format baru.

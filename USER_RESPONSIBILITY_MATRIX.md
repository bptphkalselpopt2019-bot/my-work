# Matriks Tanggung Jawab Pengguna Tahap 9.7

Tanggal: 24 November 2026  
Status: **Disusun dari peran yang benar-benar ada di kode (`admin`, `petugas`, `access_modules`, posisi personel ISO) dan test yang dijalankan. Tidak ada jabatan organisasi baru yang diciptakan.**

Dokumen terkait: `BUSINESS_PROCESS_MAP.md`, `WORKFLOW_VALIDATION_REPORT.md`, `CROSS_MODULE_INTEGRATION_REPORT.md`.

---

## 1. Definisi peran dalam implementasi

| Peran di kode | Sumber bukti | Cakupan |
| --- | --- | --- |
| `admin` | `User::ROLE_ADMIN`, `EnsureRole.php:11-24`, grup `role:admin` di `routes/web.php` | Seluruh modul termasuk Master Data, Settings admin, laporan umum, verifikasi dan mutasi Brigade. Admin lolos `module:` dan `iso.position:`, tetapi `role:admin` tetap memblokir `petugas`. |
| `petugas` + `access_modules` | `User::ACCESS_MODULES`, `EnsureModuleAccess.php:11-23`, `UserModuleAccessTest` | Modul yang diberikan: `iso`, `brigade`, `reporting`, `master_data`; default petugas baru `['brigade','reporting']`. Meski diberi `master_data`, tetap tidak boleh membuka Master Data. |
| Verifier laporan | `User::canVerifyReports()`, `ReportVerificationController`, `OptAttackReportTest`, `DpiReportTest` | Admin atau petugas ber-`reporting` dengan `can_verify_reports`; tidak boleh verifikasi laporan sendiri; urutan periode wajib |
| Posisi personel ISO | `iso_personnel.user_id → users.id`, `EnsureIsoPersonnelPosition.php:12-35`, `IsoTestRequestWorkflowTest` | `pelayanan_konsumen`, `koordinator_teknis`, `analis`, `koordinator_administrasi`, `kepala_laboratorium`, `penanggung_jawab_mutu` / `koordinator_mutu` |
| Owner record | `canManageRecord`, `PesticideRequestPolicy.php:15-35`, `DistributionPolicy.php:10-14`, `BastDocumentPolicy.php:15-32` | Hanya record miliknya pada status tertentu (draft/perlu perbaikan/menunggu upload) |

**Tiga lapis otorisasi** (alias di `bootstrap/app.php:33-37`): `role:admin` → `module:<nama>` → `iso.position:<jabatan>`, ditambah policy owner di controller. Tidak ada bypass khusus di `EnsureRole`; `RoleBoundaryTest.php:15-35` membuktikan petugas dengan modul lengkap tetap ditolak dari rute `role:admin`.

Catatan: `access_modules` **tidak** dapat membuka Master Data. Ini disengaja dan teruji (`navigation.test.ts`, `UserModuleAccessTest`, `RoleBoundaryTest`).

---

## 2. Matriks aktivitas vs penanggung jawab

| Aktivitas | Modul | Pemulai / penanggung jawab | Hak akses (bukti) | Perlu verifikasi? | Perlu persetujuan? | Riwayat | Status validasi |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Input laporan serangan OPT | Pelaporan OPT | Petugas modul `reporting` | `module:reporting` | Ya, verifier independen | Ya, status `terverifikasi` | `verified_by`, `validated_at`; `report.verified` saat verifikasi | Sesuai untuk create + verify |
| Verifikasi laporan OPT/DPI | Pelaporan OPT | Admin atau petugas `reporting` + `can_verify_reports` | `ReportVerificationController.php:33-93` | Dilarang verifikasi laporan sendiri; urutan periode wajib | Ya | Hanya `report.verified`; **pembuatan laporan tidak diaudit** | Sesuai untuk verifikasi; tidak ada cabang ditolak/revisi/batal |
| Input pendataan luas OPT | Pelaporan OPT | Petugas `reporting`; admin/verifier | `canManageRecord` | Tidak ada verifier khusus | Tidak | `created_by`, `updated_by`, audit | Sesuai |
| Input rekap DPI | Pelaporan OPT | Petugas `reporting` | `module:reporting` | Ya, verifier independen | Ya | status + `report.verified` | **Belum sesuai** untuk daftar/ekspor verifier (`filteredReportsQuery()` memakai `!isAdmin()`) |
| Input dokumentasi kegiatan | Pelaporan OPT | Petugas `brigade`/`reporting` | `module:brigade,reporting` | Cek wilayah/luasan | Tidak | `activity_documentation.created`, `activity.stock_issued`, `activity.monitoring_recorded` | Sesuai untuk create; **koreksi tidak didukung**, `status` tanpa transisi |
| Input prototipe DPI/Serangan | Pelaporan OPT | Pengguna yang melihat menu | route aktif | Tidak ada | Tidak | Tidak ada | **Belum sesuai** |
| Input permohonan pestisida | Brigade | Petugas owner | `PesticideRequestPolicy` | Ya, admin verifikasi | Ya, admin | audit | Sesuai |
| Pemeriksaan stok saat verifikasi | Brigade | Admin | `role:admin`, `lockForUpdate` | `StockService` | Ya | ledger + audit | Sesuai |
| Persetujuan permohonan | Brigade | Admin | `VerificationController` | Ya | Ya | status + audit | Sesuai |
| Catat distribusi | Brigade | Admin | `DistributionPolicy`, transaksi | Ya, stok & BAST | Ya | mutasi stok + audit | Sesuai |
| Unggah BAST | Brigade | Owner dokumen | `BastDocumentPolicy` | Admin verifikasi | Ya | audit | Sesuai |
| Verifikasi BAST | Brigade | Admin | `BastDocumentPolicy` | — | Ya | audit | Sesuai |
| Kelola aset & pemeliharaan | Brigade | Admin (create/update), petugas (pinjam/rusak) | role/module + transaksi | Ya, tergantung aksi | Ya untuk mutasi utama | event aset + audit | Sesuai |
| Usul & terima pengadaan | Brigade | Admin | `role:admin` | Ya, verifikasi penerimaan | Ya | dokumen + audit | Sesuai |
| Permohonan stok | Brigade | Admin | `role:admin` | Source ada; status bebas dalam enum | Source ada | nomor + audit; **penghapusan tidak diaudit** | **Belum dapat diverifikasi** (tanpa test) |
| Lihat riwayat bantuan | Brigade | Petugas owner / admin | `AssistanceController` scope | Tidak | Tidak | BAST/distribusi | Sesuai |
| Registrasi sampel | Laboratorium | `pelayanan_konsumen` (atau admin) | `iso.position:pelayanan_konsumen`, `IsoSampleManagementTest` (6) | Ya, sebelum kaji ulang | Tidak | event sampel + audit | Sesuai |
| Kaji ulang & penugasan analis | Laboratorium | `koordinator_teknis` (atau admin) | `IsoTestRequestWorkflowTest` | Ya, `review_notes` wajib untuk tolak/kembalikan | Ya | `review_decision`, event | Sesuai sebagian |
| Pengujian & verifikasi hasil | Laboratorium | `analis` → `koordinator_teknis` | `IsoTestRecordController.php:468-549` | Ya, tetapi verifikator dapat sama dengan approver | Ya | `iso_test_record_events`, `verified_by`, `approved_by` | **Belum sesuai** (independence) |
| Draft LHU | Laboratorium | `koordinator_administrasi` | `IsoTestRequestWorkflowTest` | Ya | Tidak | `lhu_prepared_by_personnel_id`, audit | Sesuai |
| Pengesahan LHU | Laboratorium | `kepala_laboratorium` | `submitLhuForApproval()` / `approveLhu()` | Ya | Ya | `lhu_approved_by_personnel_id`, event | **Belum sesuai** — `issueLhu()` (`IsoTestRequestController.php:1499`, route `web.php:400`) menerbitkan langsung tanpa pengesahan |
| Amandemen LHU | Laboratorium | `koordinator_administrasi` | `IsoTestRequestWorkflowTest` | Tidak ada re-approval | Tidak ada re-approval | `iso_lhu_amendments`, `lhu_revision` | **Belum sesuai**; data kosong |
| Serah terima & arsip | Laboratorium | `pelayanan_konsumen` menyerahkan; `koordinator_administrasi` mengarsipkan | workflow test | Tidak | Ya | kolom handover, `iso_record_archives` | Sesuai di source; arsip kosong |
| Susun program/surat tugas/plan audit | ISO | `penanggung_jawab_mutu` / `koordinator_mutu` / `kepala_laboratorium` atau admin | `IsoInternalAuditTest` (8), `IsoAuditWorkflowTest` (4) | Ya | Ya | audit log | Sesuai |
| Isi checklist audit | ISO | Auditor yang ditugaskan | `EnsureIsoPersonnelPosition`, `canWorkOnAudit()` | Ya | Tidak | checklist items + audit | **Belum sesuai** — auditor dapat mengaudit area/work-nya sendiri |
| Buat & tindaklanjuti NCR | ISO | PIC/responsible personel; verifikator berbeda | NCR workflow, test `a quality manager assigned as the PIC cannot verify their own action` | Ya, verifikasi + efektivitas | Ya | `iso_nonconformity_events` + bukti | Sesuai di source; data kosong |
| Kelola dokumen mutu | ISO | **Admin saja** (petugas ditolak) | `IsoDocumentManagementTest` (4) | Ya, `code + revision` unik | **Tidak ada approval**; status `berlaku` dipilih saat unggah | arsip otomatis + audit | **Belum sesuai** untuk approval/distribusi |
| Kelola peralatan & kalibrasi | ISO | **Admin saja** | `IsoEquipmentAssessmentTest` (4) | Ya, evaluasi wajib | Tidak | `iso_equipment_assessments`, `iso_equipment_histories`, sertifikat | Sesuai sebagian (tanpa test non-admin) |
| Kelola personel & pelatihan | ISO | Admin | `IsoPersonnelController` | Ya, `user_id` unik & NIP unik | Tidak | `iso_personnel`, `iso_personnel_trainings`, audit | **Belum dapat diverifikasi** (tanpa test) |
| Buat/update user & grant modul | User Management | Admin | `UserModuleAccessTest`, `RoleBoundaryTest` | Ya, validasi module | Ya | audit | Sesuai |
| Tetapkan verifier laporan | User Management | Admin | harus punya modul `reporting` | Ya | Ya | `can_verify_reports` | Sesuai |
| Kelola master wilayah/komoditas/OPT/pestisida | Master Data | Admin | `role:admin` | Ya, validasi relasi | Tidak | audit | Sesuai sebagian |
| Lihat dashboard | Dashboard | Admin / petugas sesuai modul | `DashboardTest` | Tidak | Tidak | tidak ada | Akses teruji, angka belum |
| Terbitkan laporan umum | Reporting | Admin | `role:admin` | — | — | tidak ada | **Belum dapat diverifikasi** |
| Perbarui profil/password | Settings | Pemilik akun | `ProfileUpdateTest`, `SecurityTest` | Ya, password saat ini | Email change reset verifikasi | Fortify/audit | Sesuai |
| Kelola 2FA/passkey | Settings | Pemilik akun | Fortify flags | Ya | Ya | Fortify | **Belum dapat diverifikasi** runtime |
| Arsipkan hasil/record | Laboratorium/ISO | Personel berwenang | workflow test | Tidak | Ya | arsip table + audit | Sesuai di source; sebagian data kosong |

---

## 3. Temuan tanggung jawab

| Temuan | Dampak | Status |
| --- | --- | --- |
| Tidak ada pemilik untuk input prototipe DPI/Serangan OPT | Tidak ada yang bertanggung jawab atas data karena data tidak tersimpan | Belum sesuai |
| `ActivityDocumentation` tidak memiliki penanggung koreksi | Admin harus mengubah DB langsung jika ada salah input | Belum sesuai |
| Pembuatan laporan OPT/DPI tidak diaudit, dan tidak ada jejak `ditolak/revisi/batal/arsip` | Penanggung tahap awal dan cabang lanjutan tidak dapat dibuktikan dari histori | **Belum sesuai** |
| Mutasi administratif Brigade terkonsentrasi pada `admin` | Petugas hanya mengajukan, mengunggah BAST, mendokumentasikan, dan melihat data sendiri; sesuai batas kode tetapi perlu disadari saat evaluasi beban kerja | Sesuai di kode |
| Cabang tolak/revisi permohonan, revisi BAST, dan batal pengadaan memiliki route/UI tanpa test | Penanggung jawab cabang tersebut belum terbukti otomatis | Belum dapat diverifikasi |
| `issueLhu()` melewati `kepala_laboratorium` | LHU bisa terbit tanpa pengesahan, tetapi tetap memiliki nomor dan artifact | **Belum sesuai** |
| Verifikator hasil uji dapat sama dengan approver; independence rule tidak eksplisit | Tanggung jawab teknis tidak terpisah; risiko konflik kepentingan | **Belum sesuai** |
| Auditor dapat mengaudit area/work-nya sendiri (`canWorkOnAudit()` menerima manajer mutu) | Pemeriksa dan yang diperiksa dapat sama | **Belum sesuai** |
| Dokumen mutu langsung `berlaku` saat unggah tanpa approval; distribusi hanya tautan unduh | Tidak ada penanggung persetujuan dan penerima dokumen | **Belum sesuai** |
| Personel & pelatihan ISO tidak punya test | Penanggung jawab kompetensi belum terbukti otomatis | Belum dapat diverifikasi |
| Pengubahan permohonan brigade oleh owner memiliki policy tetapi tanpa test langsung | Hak koreksi ada di kode, belum dibuktikan | Belum dapat diverifikasi |
| Laporan umum tidak memiliki penanggung verifikasi konten | Output bisa salah tanpa yang menandatangani | Belum dapat diverifikasi |
| `audit_logs` hanya mencatat `user_id = 1` pada data aktual | Tanggung jawab multipengguna tidak terbukti di data | Belum dapat diverifikasi |
| NIP 6 akun sama | Identitas penanggung jawab tidak unik | Belum sesuai |
| Verifier OPT/DPI sudah independence dan berurutan | Risiko konflik kepentingan tertangani | Sesuai |

---

## 4. Ringkasan

- Hak akses konsisten di tiga lapis: `role:admin`, `module:<nama>`, `iso.position:<jabatan>`, dengan policy owner untuk permohonan/distribusi/BAST. Admin lolos module dan posisi ISO, tetapi petugas tidak pernah lolos `role:admin` meski modulnya lengkap.
- Kesenjangan tanggung jawab terkonsentrasi pada **fitur prototipe**, **koreksi dokumentasi**, **pengesahan LHU**, **independensi personel ISO**, **approval/distribusi dokumen mutu**, **laporan umum**, dan **kualitas identitas pengguna**.
- Matriks ini tidak menambah peran baru; perbaikan yang disarankan tetap berada pada peran yang sudah ada.

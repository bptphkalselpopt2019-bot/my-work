# Panduan Pengguna — SIM-BPT

Panduan singkat untuk pengguna sehari-hari (petugas dan admin aplikasi).

## 1. Masuk dan keluar

1. Buka alamat aplikasi yang diberikan instansi.
2. Masukkan username dan password.
3. Jika akun Anda baru atau baru di-reset, Anda akan diminta **mengganti password** sebelum melanjutkan.
4. Gunakan menu profil di pojok kanan atas untuk **Pengaturan Akun** atau **Keluar**.

Jika halaman menampilkan pesan "Anda tidak memiliki hak akses untuk halaman ini.", hubungi administrator untuk memeriksa peran dan akses modul Anda.

## 2. Navigasi

- Sidebar utama menampilkan grup: Dashboard, Brigade, Laboratory, ISO Management, OPT Reporting, Master Data, User Management, dan Settings.
- Pada layar sempit (ponsel/tablet), gunakan tombol **Toggle sidebar** untuk membuka/menutup menu.
- Gunakan breadcrumb untuk kembali ke halaman induk.

## 3. Bekerja dengan tabel

- Gunakan kolom **pencarian** dan **filter** untuk mempersempit data.
- Klik header kolom yang bisa diurutkan untuk mengubah arah sorting.
- Gunakan kontrol **pagination** di bawah tabel untuk berpindah halaman.
- Pertahankan filter saat membuka detail; beberapa halaman mengembalikan Anda ke daftar dengan filter sebelumnya.

## 4. Membuat dan mengubah data

1. Buka modul yang relevan, lalu pilih **Tambah** atau tombol aksi pada baris data.
2. Isi form sesuai validasi yang ditampilkan.
3. Simpan. Notifikasi di pojok layar akan mengonfirmasi keberhasilan atau kesalahan.
4. Sebelum menghapus data, aplikasi akan meminta konfirmasi.

Sebagian data tidak bisa dihapus jika masih dipakai transaksi lain (misalnya wilayah yang masih memiliki turunan). Pesan validasi akan menjelaskan alasannya.

## 5. Import dan export

- Template impor dapat diunduh dari halaman terkait (misalnya Komoditas, Rekap OPT).
- Isi template sesuai contoh; jangan mengubah nama kolom.
- Untuk export CSV, file sudah diamankan agar sel diawali `=` tidak otomatis menjadi rumus di spreadsheet.
- Angka tetap diekspor sebagai angka sehingga bisa dihitung.

## 6. Upload lampiran

- Gunakan format dan ukuran yang tertera pada form (misalnya PDF maksimal 10 MB atau gambar sesuai validasi).
- Setelah upload, cek bahwa nama berkas tampil pada detail data.
- Jika unduhan tidak berfungsi, laporkan ke administrator agar memeriksa `storage:link`.

## 7. Alur persetujuan

- Permohonan Brigade: disusul → diverifikasi → disetujui → penyiapan barang → diproses → selesai.
- Pengadaan: stok baru berubah setelah penerimaan terverifikasi.
- OPT/DPI: laporan diverifikasi oleh pengguna yang berbeda dari pembuat.
- Laboratorium ISO: permohonan uji → review → pemeriksaan → LHU → penyerahan/selesai. Beberapa tahap hanya tersedia untuk posisi tertentu.

## 8. Arsip

- Arsip dokumen ISO menandai dokumen sebagai `arsip`; ini **bukan** penghapusan dan **bukan** pemulihan otomatis.
- Jika Anda menghapus data permanently, administrator dapat memulihkannya hanya dari backup.

## 9. Hak akses petugas

- Petugas hanya melihat modul yang diberikan administrator.
- Menu Master Data hanya tersedia untuk admin.
- Petugas dapat melihat riwayat pengeluaran/permohonannya sendiri.
- Petugas **tidak dapat** mencatat pengeluaran baru atau membuka halaman administrasi.

## 10. Bantuan

Jika menemui masalah, sertakan:

- nama modul dan halaman,
- teks pesan error,
- langkah yang sudah dicoba,
- waktu kejadian.

Jangan membagikan password, token, atau file backup Anda.

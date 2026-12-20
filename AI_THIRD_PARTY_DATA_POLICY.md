# AI Third-Party Data Policy — SIM-BPT

Kebijakan ini berlaku untuk setiap penggunaan penyedia AI eksternal (chat, API, plugin IDE/agent, layanan analitik AI) oleh tim SIM-BPT. **Tidak ada kunci API AI produksi yang saat ini diizinkan di workspace ini.** `OPENAI_API_KEY` pada `.env.production.example` wajib tetap kosong.

## 1. Data yang boleh dikirim

- Teks generik, dokumentasi publik, dan pertanyaan tanpa data identifikatif.
- Contoh/kode sintetis, placeholder, atau data buatan yang tidak berasal dari produksi.
- Ringkasan atau metrik agregat yang tidak memungkinkan identifikasi orang atau organisasi.
- Cuplikan error/log **setelah** diredaksi dan dipastikan bebas rahasia serta PII.

Gunakan data paling sedikit yang diperlukan. Utamakan pemrosesan lokal/offline bila memungkinkan.

## 2. Data yang dilarang dikirim

Tanpa otorisasi tertulis dari pemilik data/admin teknis, dilarang mengirim:

- **Kredensial dan rahasia:** `APP_KEY`, `.env`, kunci API/token, kata sandi, cookie sesi, kunci privat, kredensial database, webhook secret.
- **PII:** nama, NIK, alamat, email, nomor telepon, data kepegawaian, data personel ISO, atau kombinasi data yang dapat mengidentifikasi seseorang.
- **Data sensitif ISO/LHU:** dokumen dan temuan audit ISO, laporan/metadata LHU, hasil pengukuran, lokasi, lampiran, serta data operasional internal terkait.
- **Data produksi:** dump database, berkas dari `storage/app/private`, log produksi mentah, backup, dan hasil ekspor laporan.
- Informasi rahasia pihak ketiga atau data yang diatur oleh perjanjian kerahasiaan.

Melanggar batas ini dianggap sebagai insiden keamanan, bukan sekadar kesalahan penggunaan.

## 3. Redaksi dan minimalisasi

- Sebelum membagikan prompt/error, hapus identifier, nama file sensitif, URL bertanda tangan, dan seluruh nilai rahasia; ganti dengan placeholders seperti `<nama>`, `<token>`, `<id>`.
- Jangan tempel isi `.env`, stack trace produksi, screenshot dashboard, atau percakapan internal yang memuat data di atas.
- Batasi riwayat percakapan dan hapus konteks sensitif setelah selesai. Periksa juga output/saran AI sebelum disalin ke kode atau dokumen.
- DevTools/log lokal harus tetap memakai redaksi bawaan (password/token/cookie/header authorization) dan retensi singkat.

## 4. Kunci API dan otorisasi

- Kunci AI produksi hanya boleh dibuat setelah ada **persetujuan tertulis** dari admin teknis/pemilik data, dengan ruang lingkup, pemilik, dan tanggal kedaluwarsa yang jelas.
- Simpan kunci hanya di secret manager lingkungan produksi; jangan pernah commit ke repository, memakai nilai lokal, atau membagikannya dalam prompt/ticket.
- Rotasi kunci wajib dilakukan bila dicurigai bocor, bila pemilik berubah, atau sesuai jadwal tinjauan.
- Setiap permintaan kunci baru mencatat tujuan, penyedia, jenis data yang akan diproses, dan status persetujuan.

## 5. Retensi dan logging

- Anggap prompt, response, dan embedding yang dikirim ke penyedia eksternal **dapat disimpan** oleh penyedia. Jangan kirim data yang tidak boleh berada di luar kendali aplikasi.
- Aktifkan opsi no-training / data-retention terbatas bila tersedia, dan verifikasi pengaturan tersebut secara berkala.
- Log internal aplikasi memakai stack harian dengan retensi terbatas (`LOG_DAILY_DAYS`, default 14 hari) dan tidak boleh menyimpan kredensial atau PII.
- Simpan catatan penggunaan AI yang disetujui (tujuan, penyedia, tanggal, peninjau) sesuai kebijakan retensi dokumentasi internal.

## 6. Uji tuntas penyedia

Sebelum memakai penyedia baru, tinjau dan catat:

- Kebijakan privasi, syarat layanan, dan DPA/klausul pemrosesan data.
- Lokasi penyimpanan data, sub-prosesor, enkripsi in-transit/at-rest, dan kontrol akses.
- Pengaturan opt-out pelatihan model serta kemampuan penghapusan data.
- Proses notifikasi insiden, SLA, dan status kepatuhan yang relevan.

## 7. Pelaporan insiden

- Segera laporkan ke admin teknis/keamanan bila data terlarang dikirim, kunci terekspos, atau penyedia menunjukkan penyimpanan/akses tidak sesuai kebijakan.
- Sertakan waktu, penyedia, jenis data, dan lingkup terdampak; jangan menyalin data sensitif ke laporan.
- Tindakan awal: cabut/rotasi kunci, hentikan integrasi, amankan bukti, dan dokumentasikan remediasi serta pelajaran yang diambil.

## 8. Tinjauan

Kebijakan ini ditinjau saat perubahan penyedia AI, perubahan persetujuan kunci, atau saat audit keamanan. Status saat ini: **belum ada kunci API AI produksi yang diizinkan**.

# Changelog

Perubahan penting pada website RS St. Elisabeth Semarang. Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/).

## [Unreleased]

### Ditambahkan

- Tema musiman yang dikendalikan dari CMS: Natal, Tahun Baru, Imlek, Ramadan, Paskah, dan Kemerdekaan.
- Formulir Dinamis dari CMS melalui tautan privat `/forms/{token}`, termasuk unggah berkas.
- Perpustakaan Online untuk dokumen PDF.
- Halaman detail promo dan filter kategori promo.
- Filter poliklinik, booking dari slot jadwal, dan profil dokter dari CMS.
- Istilah populer dan saran pencarian di Kamus Medis.
- Pratinjau draf konten CMS.
- Formulir permintaan informasi dengan persetujuan penggunaan data, nonaktif secara bawaan.
- Paginasi pada daftar berita dan artikel.
- Metadata SEO per halaman, `robots.txt` dinamis, dan sitemap dua bahasa.
- Navigasi keyboard, tautan lewati ke konten utama, dan label untuk pembaca layar.
- Halaman error khusus rumah sakit yang mengikuti tema Natal saat aktif.
- Pemeriksaan format kode, analisis statis, tes JavaScript, dan audit dependensi di GitHub Actions.
- Dukungan MySQL dan MariaDB untuk hosting cPanel, selain PostgreSQL.
- `CMS_API_AUTH_TRANSPORT` untuk mengirim kredensial CMS lewat header `Authorization`, dipakai bila gateway membuang header `X-*`.
- `APP_NOINDEX` untuk menyembunyikan situs pra-peluncuran dari mesin pencari.
- Perintah `cache:prune-expired`, terjadwal setiap hari, agar tabel cache di database tidak terus membesar.
- Tes browser yang memastikan Content-Security-Policy tidak memblokir apa pun di semua halaman publik.

### Diubah

- Konten dan jadwal dokter tetap tampil dari salinan terakhir saat CMS atau SIMRS terganggu.
- Kuesioner memakai satu skema dari CMS untuk tampilan, validasi, dan pengiriman.
- Halaman detail menjawab 503 saat CMS terganggu, bukan 404.
- Bootstrap, Font Awesome, dan font disajikan dari server sendiri; gambar utama memakai WebP.
- Kuota permintaan dihitung terpisah untuk setiap fitur.
- Session memakai server Redis tersendiri pada Docker Compose.
- Versi image Docker dikunci dan healthcheck Nginx memakai `/up`.
- `/dokter/jadwal` dialihkan ke `/dokter`.
- Referensi poliklinik RegOnline diambil dari CMS; website tidak lagi terhubung ke SQL Server.
- Semua tautan pendaftaran mengikuti `REGONLINE_BASE_URL`, tidak lagi ditulis langsung di halaman.
- README memuat panduan pemasangan dan pembaruan versi di cPanel.
- `CMS_API_BASE_URL` yang langsung menuju CMS kini diakhiri `/api/v1`, bukan `/cms/api/v1`. Alamat lewat API Gateway tetap diakhiri `/cms/api/v1`.
- Tugas terjadwal berjalan di satu proses tanpa `proc_open`, sehingga hosting cukup memakai satu cron `schedule:run`. Tugas yang terhenti di tengah jalan bisa berjalan lagi setelah 30 menit, bukan 24 jam.
- Catatan penggunaan data pribadi pindah dari footer semua halaman ke bagian bawah halaman kritik dan saran serta kuesioner.
- Setiap halaman publik memiliki tepat satu judul utama (`h1`).
- Video dan peta dari CMS baru dimuat saat akan terlihat.

### Diperbaiki

- Tanggal booking mengikuti WIB, bukan zona waktu perangkat pengunjung.
- Gangguan server di halaman dokter tidak lagi tampil sebagai "Dokter Tidak Ditemukan".
- Sinkronisasi referensi poli melaporkan gagal saat CMS terganggu, dan menolak data yang tidak utuh.
- Impor darurat referensi poli tidak lagi tertimpa data lama selama CMS terganggu.
- Data referensi poli dari CMS yang tidak memuat satu pun poli aktif ditolak, sehingga tombol pendaftaran tidak hilang serentak.
- Halaman daftar berita dan artikel tetap menampilkan salinan terakhir bila alamat CMS API atau gateway salah (404).
- `SESSION_CONNECTION` di `.env.example` dikosongkan karena nilai `default` membuat semua halaman error 500 dengan session `database`.
- Tombol Buat Janji tidak lagi terpotong pada layar 1200 sampai 1699 piksel.
- Pasien yang mencapai batas pengiriman formulir diminta menunggu 60 detik bila CMS tidak menyebutkan jedanya, bukan 1 detik.
- Nomor telepon rumah, nomor luar negeri, dan keluhan dengan tanda baca umum diterima oleh formulir.
- Halaman fasilitas hanya memuat video dari fasilitas yang sedang dibuka, bukan dari semua fasilitas sekaligus.

### Dihapus

- Katalog formulir di `/formulir`. Formulir kini dibuka lewat tautan privat `/forms/{token}`.

### Keamanan

- HTML dari editor CMS disaring sebelum ditampilkan.
- Header Content-Security-Policy dan Strict-Transport-Security.
- Header keamanan Nginx juga berlaku untuk berkas CSS dan JavaScript di luar `/build/`.
- `DB_PROHIBIT_DESTRUCTIVE=true` mengunci perintah yang mengosongkan database, seperti `migrate:fresh`.
- Data booking divalidasi terhadap jadwal dokter dan dikirim ke RegOnline dalam bentuk terenkripsi.
- Webhook CMS wajib bertanda tangan dan tidak bisa diputar ulang.
- Pembaruan `egulias/email-validator`, `league/commonmark`, dan `nette/utils` untuk menutup celah keamanan yang diketahui.

## [1.0.0] - 2026-09-26

- Rilis pertama website baru dengan arsitektur headless CMS (tag `v1.0.0-monolith-web-project`).

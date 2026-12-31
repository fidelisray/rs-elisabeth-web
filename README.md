# Website RS St. Elisabeth Semarang

Portal web publik RS St. Elisabeth Semarang dalam Bahasa Indonesia dan Inggris. Pengunjung dapat mencari dokter dan membuat janji, membaca berita, artikel, dan promo, melihat ruang perawatan dan fasilitas, membuka kamus medis dan perpustakaan online, serta mengisi kuesioner dan formulir.

Aplikasi ini hanya menampilkan konten. Konten dikelola di CMS yang berada di repository terpisah.

## Teknologi

- PHP 8.4, Laravel 12, Blade
- Vite, Bootstrap 5, GSAP, Font Awesome (semuanya disajikan dari server sendiri)
- PostgreSQL, atau MySQL/MariaDB pada hosting cPanel
- Redis untuk cache dan session pada Docker

## Sumber data

| Sumber | Dipakai untuk | Bila terganggu |
|---|---|---|
| CMS API | Berita, artikel, promo, fasilitas, ruang perawatan, dokumen, profil dokter, tema, kuesioner, formulir | Salinan terakhir yang berhasil tetap ditampilkan; halaman tanpa salinan menjawab 503 |
| SIMRS | Daftar dan jadwal dokter | Jadwal terakhir per spesialisasi tetap ditampilkan |
| RegOnline | Pendaftaran pasien | Tidak dipanggil langsung; pasien diarahkan dengan tautan terenkripsi |
| CMS API: referensi poliklinik RegOnline | Menentukan jadwal yang bisa didaftarkan | Data terakhir dari cache atau snapshot lokal dipakai |
| `storage/app/json/glossarium` | Kamus medis | Selalu tersedia |

CMS mengirim webhook bertanda tangan ke `POST /api/internal/webhook/cache-invalidate` setiap kali konten berubah, sehingga cache yang terkait langsung dihapus.

## Menjalankan di komputer lokal

Kebutuhan: PHP 8.4, Composer 2, Node.js 22, dan PostgreSQL.

```bash
composer run setup
```

Perintah itu memasang dependensi, membuat `.env` dari `.env.example`, menjalankan migrasi, dan membangun aset. Bila database belum siap, isi dulu `DB_*` di `.env`, lalu ulangi.

Dengan Laravel Herd, situs langsung tersedia di `http://rs-elisabeth-web.test`. Jalankan `npm run dev` saat mengubah CSS atau JavaScript.

### Konfigurasi `.env`

Setiap kunci dijelaskan di `.env.example`. Kelompok yang perlu diperhatikan:

| Kunci | Kegunaan |
|---|---|
| `CMS_API_*` | Alamat dan kredensial untuk membaca CMS |
| `CMS_WEBHOOK_*` | Kredensial webhook dari CMS; harus berbeda dari `CMS_API_*` |
| `RS_API_*`, `RS_MEDIN_*` | Koneksi SIMRS; `RS_API_ENABLED=false` mematikannya |
| `REGONLINE_*` | Tautan pendaftaran dan cache referensi poliklinik |
| `TRUSTED_PROXIES`, `APP_FORCE_HTTPS` | Wajib diisi bila situs berada di belakang reverse proxy |
| `CSP_MODE`, `HSTS_MAX_AGE` | Header keamanan; mulai dari `report-only` |
| `APP_NOINDEX` | `true` di staging agar tidak terindeks mesin pencari |
| `CRM_LEADS_ENABLED` | Menyalakan formulir permintaan informasi |

Jangan pernah menyimpan kredensial di repository. Gunakan nilai yang berbeda untuk setiap lingkungan.

## Perintah yang sering dipakai

| Perintah | Kegunaan |
|---|---|
| `php artisan dokter:fetch-all --force` | Mengambil ulang seluruh jadwal dokter dari SIMRS |
| `php artisan dokter:sync-poli-ref` | Memperbarui referensi poliklinik dari CMS; `--status` menampilkan umur datanya |
| `php artisan glossary:refresh` | Memeriksa berkas kamus medis |
| `php artisan glossary:stats` | Melihat istilah kamus medis yang populer |
| `php artisan cache:prune-expired` | Menghapus baris cache kedaluwarsa; hanya berlaku untuk `CACHE_STORE=database` |
| `php artisan theme:status` | Melihat tema musiman yang aktif dan jadwalnya |
| `php artisan cms:generate-secret --show` | Membuat secret baru untuk CMS API |

Jadwal otomatisnya ada di `routes/console.php`. Semuanya berjalan di satu proses, sehingga tidak membutuhkan `proc_open`.

## Pengujian

```bash
php artisan test --compact     # tes PHP, memakai SQLite di memori
npm run test:js                # tes JavaScript
vendor/bin/pint --dirty        # merapikan format berkas PHP yang diubah
vendor/bin/phpstan analyse     # analisis statis (Larastan level 3)
npm run test:e2e               # tes browser Playwright
```

Tes PHP tidak bisa menghubungi server luar. Setiap panggilan ke CMS atau SIMRS harus dipalsukan dengan `Http::fake()`.

Tes Playwright membuka situs yang sedang berjalan. Atur alamatnya dengan `PLAYWRIGHT_BASE_URL` dan jangan arahkan ke produksi. Video, peta, dan RegOnline diganti halaman kosong, jadi tes tidak membuka situs lain. Jalankan `npm run build` dan hentikan Vite lebih dulu, karena tes keamanan konten memeriksa header CSP yang tidak dikirim selama Vite menyala. Isi `PLAYWRIGHT_FORM_PATH` dengan `/forms/<token>` bila halaman formulir juga ingin diperiksa.

GitHub Actions menjalankan tes PHP, tes JavaScript, pemeriksaan format, analisis statis, dan audit dependensi pada setiap pull request dan push ke `main`.

## Deployment dengan Docker

`docker-compose.yml` menjalankan aplikasi (PHP-FPM dan scheduler), Nginx, PostgreSQL, Redis untuk cache, dan Redis untuk session. Situs tersedia di port 2301.

```bash
docker compose build web_app
docker compose run --rm web_app php artisan migrate --force
docker compose up -d
```

- Isi `REDIS_PASSWORD` dan `DB_*` di `.env` sebelum memulai.
- Migrasi tidak berjalan otomatis saat container dimulai.
- Versi image dikunci. Saat memperbarui, ubah tag di `Dockerfile` dan `docker-compose.yml`, lalu uji sebelum rilis. PostgreSQL 15 tidak boleh dinaikkan ke versi utama baru tanpa memindahkan data.
- Nginx dinyatakan sehat bila `/up` menjawab 200.
- Log aplikasi disimpan harian di volume `web_logs`.

## Deployment di cPanel

Dipakai bila situs berada di hosting cPanel, terpisah dari jaringan rumah sakit.

### Yang harus tersedia

- PHP 8.4 dengan ekstensi `ctype`, `curl`, `dom`, `fileinfo`, `iconv`, `mbstring`, `openssl`, `pdo_mysql`, `simplexml`, `tokenizer`, dan `opcache`. Fungsi `proc_open` dan `exec` boleh dimatikan.
- Batas unggah PHP minimal 12 MB per berkas (`upload_max_filesize`) dan 14 MB per kiriman (`post_max_size`), karena formulir menerima berkas sampai 10 MB.
- MySQL 8 atau MariaDB 10.6 ke atas (sudah diuji dengan MySQL 8.4 dan MariaDB 10.11), Cron Jobs, dan Terminal atau SSH.
- Document root yang bisa diarahkan ke folder `public/`.
- Server cPanel bisa menjangkau alamat HTTPS untuk CMS API dan SIMRS. CMS API cukup dibuka pada path `/cms/api/v1` (API Gateway memotong `/cms`, sehingga CMS menerimanya sebagai `/api/v1`) dan hanya untuk IP server cPanel; panel `/admin` tidak perlu dibuka.

### 1. Buat paket di komputer lokal

Gunakan salinan repository yang baru agar berkas lokal dan paket pengembangan tidak ikut terbawa.

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Kompres semua isinya kecuali `.git`, `node_modules`, dan `tests`. Folder `vendor` dan `public/build` harus ikut.

### 2. Pasang di server

1. Ekstrak paket di luar `public_html`, misalnya `~/rs-elisabeth-web`.
2. Di menu Domains, arahkan document root ke `rs-elisabeth-web/public`. Bila document root domain utama terkunci, minta penyedia hosting mengubahnya. Jangan menyalin isi project ke `public_html`.
3. Pilih PHP 8.4 untuk domain tersebut di MultiPHP Manager, pasang sertifikat lewat AutoSSL, lalu nyalakan Force HTTPS Redirect di menu Domains. Aplikasi tidak mengalihkan `http://` sendiri.
4. Salin `.env.example` menjadi `.env`, jalankan `php artisan key:generate`, lalu isi nilai berikut.

| Kunci | Nilai di cPanel |
|---|---|
| `APP_ENV`, `APP_DEBUG`, `APP_URL` | `production`, `false`, dan alamat HTTPS situs |
| `APP_FORCE_HTTPS` | `true` |
| `TRUSTED_PROXIES` | Kosong, kecuali situs berada di belakang Cloudflare atau proxy lain |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT` | `mysql`, `localhost`, `3306`; juga dipakai untuk MariaDB |
| `DB_PROHIBIT_DESTRUCTIVE` | `true` |
| `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` | `database`, `database`, `sync` |
| `SESSION_CONNECTION` | Dikosongkan. Nama koneksi Redis seperti `default` membuat semua halaman error 500 bila session disimpan di `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `FILESYSTEM_DISK`, `MINIO_*` | `local`, dan semua `MINIO_*` dikosongkan; dokumen dibuka lewat URL publiknya |
| `LOG_STACK`, `LOG_LEVEL` | `daily`, `warning` |
| `CSP_MODE` | `enforce`. Kembalikan ke `report-only` bila ada konten yang tidak tampil |
| `L5_SWAGGER_ENABLED` | `false` |
| `CMS_API_BASE_URL` | Alamat HTTPS gateway, diakhiri `/cms/api/v1` (contoh: `https://gateway.example.com/cms/api/v1`) |
| `CMS_API_AUTH_TRANSPORT` | Opsional (`both` \| `headers` \| `authorization`, default `both`) untuk mengirim `X-Cons-ID`/`X-Timestamp`/`X-Signature` dan/atau `Authorization: CmsHmac` |
| `CMS_WEBHOOK_*` | Kredensial webhook; di CMS, alamat webhook diganti ke domain HTTPS situs |

5. Jalankan migrasi dan isi data awal. Cache konfigurasi harus dibuat di server karena menyimpan lokasi folder.

```bash
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan dokter:sync-poli-ref
php artisan dokter:fetch-all --force
```

6. Tambahkan satu cron yang berjalan setiap menit. Sesuaikan nama akun dan lokasi PHP 8.4, yang berbeda antar penyedia hosting.

```text
* * * * * cd /home/AKUN/rs-elisabeth-web && /opt/cpanel/ea-php84/root/usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

### 3. Periksa sebelum domain dialihkan

- `/up` menjawab 200, dan alamat `http://` dialihkan ke `https://`.
- `/.env` menjawab 403.
- `/dokter` menampilkan jadwal, dan `php artisan dokter:sync-poli-ref --status` menunjukkan waktu pemeriksaan terakhir.
- Mengubah satu konten di CMS langsung terlihat di situs, tanda webhook sampai.

Setiap kali `.env` atau kode berubah, ulangi tiga perintah cache pada langkah 5.

### 4. Memperbarui versi

Pasang setiap versi di foldernya sendiri, lalu alihkan situs ke folder itu. Situs tetap berjalan selama persiapan, dan versi lama bisa dikembalikan kapan saja.

1. Buat paket baru seperti pada bagian 1, cadangkan database, lalu ekstrak paket ke folder baru yang memuat versinya, misalnya `~/rs-elisabeth-web-1.1.0`.
2. Bila paket dibuat di Windows, rapikan izinnya di folder baru: 755 untuk folder dan 644 untuk berkas.
3. Salin dari folder lama: `.env`, isi `storage/logs`, dan `storage/app/json/regonline`. Pindahkan juga baris yang ditambahkan cPanel di `public/.htaccess`, yaitu pemilihan versi PHP dan batas unggah. Terakhir, salin berkas `public/build/assets` yang belum ada di versi baru, karena halaman versi lama yang masih terbuka tetap memakainya.
4. Tambahkan kunci `.env` baru yang disebut di [CHANGELOG.md](CHANGELOG.md). Setelah itu, di folder baru, jalankan `php artisan migrate --force` dan tiga perintah cache dari bagian 2.
5. Arahkan document root ke folder `public/` yang baru, dan sesuaikan lokasi folder di cron.
6. Periksa ulang seperti pada bagian 3. Pastikan juga yang tampil memang versi baru, karena PHP dan server web bisa mengingat lokasi lama selama beberapa menit. Bila ada masalah, arahkan kembali document root dan cron ke folder lama.

Jangan mengganti nama folder yang sedang berjalan. Permintaan yang masih berlangsung bisa membuat ulang folder itu di tengah pergantian, sehingga situs mati.

Jangan menjalankan `cache:clear` saat memperbarui. Perintah itu menghapus salinan konten dan jadwal yang dipakai ketika CMS atau SIMRS terganggu.

## Struktur kode

| Lokasi | Isi |
|---|---|
| `app/Services` | Klien CMS dan SIMRS, cache, serta penanganan gangguan |
| `app/DTOs/Cms` | Bentuk data CMS yang dipakai view; HTML dari editor disaring di sini |
| `app/Support` | Sanitasi HTML, validasi formulir publik, alamat per bahasa, paginasi |
| `resources/js`, `resources/css` | Aset per halaman, didaftarkan di `vite.config.js` |
| `resources/css/themes`, `config/thematic_ui.php` | Tema musiman |
| `lang/id.json`, `lang/en.json` | Teks antarmuka; kedua berkas harus memiliki kunci yang sama |

## Konvensi

- Teks baru selalu dibungkus `__()` dan ditambahkan ke kedua berkas bahasa.
- URL tanpa parameter berbahasa Indonesia; `?lang=en` menampilkan Bahasa Inggris.
- Perubahan penting dicatat di [CHANGELOG.md](CHANGELOG.md).

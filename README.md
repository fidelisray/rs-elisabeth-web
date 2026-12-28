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
| `php artisan theme:status` | Melihat tema musiman yang aktif dan jadwalnya |
| `php artisan cms:generate-secret --show` | Membuat secret baru untuk CMS API |

Jadwal otomatisnya ada di `routes/console.php`.

## Pengujian

```bash
php artisan test --compact     # tes PHP, memakai SQLite di memori
npm run test:js                # tes JavaScript
vendor/bin/pint --dirty        # merapikan format berkas PHP yang diubah
vendor/bin/phpstan analyse     # analisis statis (Larastan level 3)
npm run test:e2e               # tes browser Playwright
```

Tes PHP tidak bisa menghubungi server luar. Setiap panggilan ke CMS atau SIMRS harus dipalsukan dengan `Http::fake()`.

Tes Playwright membuka situs yang sedang berjalan. Atur alamatnya dengan `PLAYWRIGHT_BASE_URL` dan jangan arahkan ke produksi.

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

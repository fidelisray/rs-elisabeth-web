<?php

use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Konfigurasi Cron Job / Task Scheduling
 * --------------------------------------
 * Command ini bertugas melakukan "Cache Warm-Up" (mengambil data dari API
 * dan menyimpannya ke cache di background) sehingga user tidak pernah merasakan loading lama.
 *
 * Tambahkan jadwal baru lewat $schedule, bukan Schedule::command(). Schedule::command() membuka proses
 * baru dengan proc_open, dan fungsi itu dimatikan di hosting cPanel. $schedule menjalankan perintahnya di
 * proses schedule:run itu sendiri.
 *
 * Kunci anti-tumpang-tindih habis dalam 30 menit. Bawaan Laravel 24 jam, sehingga tugas yang dimatikan
 * hosting di tengah jalan akan berhenti seharian.
 */
$schedule = fn (string $command, array $parameters = []): CallbackEvent => Schedule::call(function () use ($command, $parameters): void {
    if (Artisan::call($command, $parameters) !== 0) {
        throw new RuntimeException("Tugas terjadwal {$command} gagal: ".trim(Artisan::output()));
    }
})->name($command)->withoutOverlapping(30);

// 1. Fetch Data Dokter (Jadwal, Unit, Spesialisasi)
// Karena jadwal dokter bisa berubah sewaktu-waktu, kita set tiap jam.
// --force diperlukan agar cache per spesialisasi (TTL 1 jam) tidak membuat jadwal basi sampai 2 jam.
$schedule('dokter:fetch-all', ['--force' => true])
    ->when(fn () => config('rsapi.enabled', true))
    ->hourly();

// 1b. Sinkronisasi referensi poliklinik RegOnline dari CMS API ke cache dan snapshot lokal tiap jam.
$schedule('dokter:sync-poli-ref')
    ->when(fn (): bool => trim((string) config('cms_api.base_url', '')) !== '')
    ->hourly();

// 2. Fetch Kamus Medis (Glossary)
// Data kamus medis sangat jarang berubah, cukup sehari sekali.
$schedule('glossary:refresh')
    ->dailyAt('02:00'); // Jalan jam 2 pagi saat server sepi

// 3. Prune Statistik Harian Popular Terms Kamus Medis (Retensi 90 hari)
$schedule('glossary:prune-stats')
    ->dailyAt('02:30');

// 4. Hapus cache kedaluwarsa; hanya berpengaruh bila CACHE_STORE=database.
$schedule('cache:prune-expired')
    ->dailyAt('02:45');

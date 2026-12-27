<?php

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
 */

// 1. Fetch Data Dokter (Jadwal, Unit, Spesialisasi)
// Karena jadwal dokter bisa berubah sewaktu-waktu, kita set tiap jam.
// --force diperlukan agar cache per spesialisasi (TTL 1 jam) tidak membuat jadwal basi sampai 2 jam.
Schedule::command('dokter:fetch-all --force')
    ->when(fn () => config('rsapi.enabled', true))
    ->hourly()
    ->withoutOverlapping();

// 1b. Sinkronisasi referensi poliklinik RegOnline ke cache dan snapshot lokal tiap jam.
Schedule::command('dokter:sync-poli-ref')
    ->when(function (): bool {
        $connection = (string) config('services.regonline.poli_db_connection', 'sqlsrv');

        return trim((string) config("database.connections.{$connection}.host", '')) !== ''
            && trim((string) config("database.connections.{$connection}.database", '')) !== '';
    })
    ->hourly()
    ->withoutOverlapping();

// 2. Fetch Kamus Medis (Glossary)
// Data kamus medis sangat jarang berubah, cukup sehari sekali.
Schedule::command('glossary:refresh')
    ->dailyAt('02:00') // Jalan jam 2 pagi saat server sepi
    ->withoutOverlapping();

// 3. Prune Statistik Harian Popular Terms Kamus Medis (Retensi 90 hari)
Schedule::command('glossary:prune-stats')
    ->dailyAt('02:30')
    ->withoutOverlapping();

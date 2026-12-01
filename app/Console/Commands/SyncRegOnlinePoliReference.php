<?php

namespace App\Console\Commands;

use App\Services\RegOnlinePoliReferenceService;
use Illuminate\Console\Command;

class SyncRegOnlinePoliReference extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dokter:sync-poli-ref
        {--status : Tampilkan status driver pdo_sqlsrv, cache, dan snapshot lokal}
        {--import= : Impor berkas JSON snapshot referensi poli asli untuk lingkungan offline}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi referensi poliklinik aktif dari dbo.ref_poli_online ke cache dan snapshot lokal';

    public function handle(RegOnlinePoliReferenceService $poliReferenceService): int
    {
        if ($this->option('status')) {
            return $this->renderStatus($poliReferenceService);
        }

        $importPath = $this->option('import');
        if (is_string($importPath) && trim($importPath) !== '') {
            return $this->handleImport($poliReferenceService, trim($importPath));
        }

        $this->info('Menyinkronkan referensi poliklinik dari dbo.ref_poli_online...');
        $references = $poliReferenceService->getPoliReferences(forceRefresh: true);
        $diagnostics = $poliReferenceService->getDiagnostics();

        if ($poliReferenceService->lastFetchFailed() || ! is_array($references)) {
            if (! $diagnostics['host_configured'] || ! $diagnostics['database_configured']) {
                $this->error('Sinkronisasi gagal: konfigurasi DB_SQLSRV_HOST atau DB_SQLSRV_DATABASE belum diisi.');
            } elseif ($diagnostics['driver'] === 'sqlsrv' && ! $diagnostics['pdo_sqlsrv_loaded']) {
                $this->error('Sinkronisasi gagal: ekstensi PHP pdo_sqlsrv belum aktif.');
            } else {
                $this->error('Sinkronisasi gagal: SQL Server dbo.ref_poli_online tidak dapat dijangkau.');
            }

            if ($diagnostics['snapshot_exists'] && $diagnostics['snapshot_count'] !== null) {
                $this->warn("Fallback snapshot lokal tersedia ({$diagnostics['snapshot_count']} poli, {$diagnostics['snapshot_active_count']} aktif) di {$diagnostics['snapshot_path']}.");
            } else {
                $this->warn('Belum ada snapshot lokal. Halaman /dokter akan berjalan dalam mode fail-closed (chip jadwal statis).');
            }

            return self::FAILURE;
        }

        $total = count($references);
        $active = count(array_filter($references, static fn (array $item): bool => ! empty($item['is_active'])));
        $inactive = $total - $active;

        $this->info("Sinkronisasi selesai: {$total} poli ({$active} aktif, {$inactive} non-aktif).");
        $this->line("Snapshot tersimpan di: {$diagnostics['snapshot_path']}");

        return self::SUCCESS;
    }

    protected function renderStatus(RegOnlinePoliReferenceService $poliReferenceService): int
    {
        $diagnostics = $poliReferenceService->getDiagnostics();

        $this->table(
            ['Parameter', 'Nilai'],
            [
                ['Koneksi', "{$diagnostics['connection']} ({$diagnostics['driver']})"],
                ['Konfigurasi Host & DB', ($diagnostics['host_configured'] && $diagnostics['database_configured']) ? 'Terisi' : 'Belum lengkap'],
                ['Ekstensi pdo_sqlsrv', $diagnostics['pdo_sqlsrv_loaded'] ? 'Aktif' : 'Tidak aktif'],
                ['Cache Fresh (poli list)', $diagnostics['cache_fresh_count'] !== null ? "{$diagnostics['cache_fresh_count']} poli" : 'Kosong'],
                ['Cache Fallback Permanen', $diagnostics['cache_fallback_count'] !== null ? "{$diagnostics['cache_fallback_count']} poli" : 'Kosong'],
                ['Cache Kode Poli Aktif', $diagnostics['active_codes_cache_count'] !== null ? "{$diagnostics['active_codes_cache_count']} kode aktif" : 'Kosong'],
                ['Snapshot Lokal', $diagnostics['snapshot_exists'] ? 'Tersedia' : 'Belum ada'],
                ['Lokasi Snapshot', $diagnostics['snapshot_path']],
                ['Isi Snapshot', $diagnostics['snapshot_count'] !== null ? "{$diagnostics['snapshot_count']} poli ({$diagnostics['snapshot_active_count']} aktif)" : '-'],
                ['Pembaruan Terakhir Snapshot', $diagnostics['snapshot_updated_at'] ?? '-'],
            ]
        );

        return self::SUCCESS;
    }

    protected function handleImport(RegOnlinePoliReferenceService $poliReferenceService, string $path): int
    {
        if (! is_file($path) || ! is_readable($path)) {
            $this->error("Berkas snapshot tidak ditemukan atau tidak dapat dibaca: {$path}");

            return self::FAILURE;
        }

        try {
            $raw = file_get_contents($path);
            if (! is_string($raw) || trim($raw) === '') {
                $this->error('Berkas snapshot kosong.');

                return self::FAILURE;
            }

            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($decoded)) {
                $this->error('Format JSON snapshot harus berupa array atau objek dengan kunci "items".');

                return self::FAILURE;
            }

            $rawItems = isset($decoded['items']) && is_array($decoded['items'])
                ? $decoded['items']
                : (array_is_list($decoded) ? $decoded : null);

            if (! is_array($rawItems)) {
                $this->error('Format JSON snapshot tidak memuat daftar poli yang valid.');

                return self::FAILURE;
            }

            $result = $poliReferenceService->importSnapshot($rawItems, 'manual_import');
            $this->info("Impor selesai: {$result['total']} poli ({$result['active']} aktif, {$result['inactive']} non-aktif).");
            $this->line("Snapshot tersimpan di: {$result['snapshot_path']}");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Gagal mengimpor snapshot referensi poli: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}

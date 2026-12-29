<?php

namespace App\Console\Commands;

use App\Services\RegOnlinePoliReferenceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncRegOnlinePoliReference extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dokter:sync-poli-ref
        {--status : Tampilkan status sumber CMS API, cache, dan snapshot lokal}
        {--import= : Impor berkas JSON snapshot referensi poli asli untuk pemulihan darurat offline}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi referensi poliklinik aktif dari CMS API ke cache dan snapshot lokal';

    public function handle(RegOnlinePoliReferenceService $poliReferenceService): int
    {
        if ($this->option('status')) {
            return $this->renderStatus($poliReferenceService);
        }

        $importPath = $this->option('import');
        if (is_string($importPath) && trim($importPath) !== '') {
            return $this->handleImport($poliReferenceService, trim($importPath));
        }

        $this->info('Menyinkronkan referensi poliklinik dari CMS API...');
        $references = $poliReferenceService->getPoliReferences(forceRefresh: true);
        $diagnostics = $poliReferenceService->getDiagnostics();

        if ($poliReferenceService->lastFetchFailed() || ! is_array($references)) {
            if (! $diagnostics['cms_base_url_configured']) {
                $this->error('Sinkronisasi gagal: konfigurasi CMS_API_BASE_URL belum diisi.');
            } else {
                $this->error('Sinkronisasi gagal: endpoint CMS /cms/api/v1/poli-references tidak dapat dijangkau atau datanya tidak utuh. Lihat log aplikasi untuk penyebabnya.');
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

        if ($diagnostics['source_is_stale']) {
            $this->warn('Data poli di CMS sudah lebih dari '.RegOnlinePoliReferenceService::SOURCE_STALE_AFTER_HOURS." jam tidak disinkronkan (terakhir {$diagnostics['source_synced_at']}). Periksa poli:sync di CMS.");
            Log::warning('Data referensi poli di CMS sudah lama tidak disinkronkan dari RegOnline.', [
                'source_synced_at' => $diagnostics['source_synced_at'],
            ]);
        }

        return self::SUCCESS;
    }

    protected function renderStatus(RegOnlinePoliReferenceService $poliReferenceService): int
    {
        $diagnostics = $poliReferenceService->getDiagnostics();
        $activeSourceLabel = match ($diagnostics['active_source']) {
            'cms_api' => 'CMS API',
            'manual_import' => $diagnostics['imported_at'] !== null
                ? "Impor Manual ({$diagnostics['imported_at']})"
                : 'Impor Manual',
            null => 'Tidak diketahui',
            default => $diagnostics['active_source'],
        };

        $this->table(
            ['Parameter', 'Nilai'],
            [
                ['Mode Sumber', 'CMS API (/cms/api/v1/poli-references)'],
                ['Konfigurasi CMS_API_BASE_URL', $diagnostics['cms_base_url_configured'] ? 'Terisi' : 'Belum diisi'],
                ['Sumber Data Aktif', $activeSourceLabel],
                ['Asal Data di CMS', $diagnostics['cms_source'] ?? 'Tidak diketahui'],
                ['Terakhir Berhasil Dicek ke CMS', $diagnostics['last_checked_at'] ?? 'Belum pernah'],
                ['Sinkronisasi Terakhir di CMS', ($diagnostics['source_synced_at'] ?? 'Tidak diketahui').($diagnostics['source_is_stale'] ? ' (sudah lama)' : '')],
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

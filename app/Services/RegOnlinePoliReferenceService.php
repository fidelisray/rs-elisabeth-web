<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RegOnlinePoliReferenceService
{
    public const CACHE_KEY = 'regonline_active_poli_codes';

    public const FALLBACK_CACHE_KEY = 'regonline_active_poli_codes_fallback';

    public const LIST_CACHE_KEY = 'regonline_poli_references';

    public const LIST_FALLBACK_CACHE_KEY = 'regonline_poli_references_fallback';

    /**
     * Mencegah percobaan koneksi SQL Server berulang dalam satu request
     * ketika koneksi gagal dan cache fallback kosong.
     */
    protected bool $failedFetchInRequest = false;

    protected bool $loggedUnavailableInRequest = false;

    /**
     * Membaca daftar lengkap referensi poliklinik secara read-only
     * dari tabel dbo.ref_poli_online pada koneksi SQL Server sekunder.
     *
     * @return array<int, array{code: string, name: string, is_active: bool}>|null
     */
    public function getPoliReferences(bool $forceRefresh = false): ?array
    {
        $ttl = max((int) config('services.regonline.poli_cache_ttl', 300), 30);

        if ($forceRefresh) {
            $this->failedFetchInRequest = false;
            $this->loggedUnavailableInRequest = false;
        } else {
            $cached = Cache::get(self::LIST_CACHE_KEY);
            if (is_array($cached)) {
                return $cached;
            }

            if ($this->failedFetchInRequest) {
                return $this->getFallbackPoliReferences();
            }
        }

        $connection = (string) config('services.regonline.poli_db_connection', 'sqlsrv');
        $driver = (string) config("database.connections.{$connection}.driver", 'sqlsrv');
        $host = trim((string) config("database.connections.{$connection}.host", ''));
        $database = trim((string) config("database.connections.{$connection}.database", ''));

        if ($host === '' || $database === '') {
            $this->failedFetchInRequest = true;
            $this->logUnavailableOnce(
                'Konfigurasi koneksi SQL Server untuk dbo.ref_poli_online belum lengkap; menggunakan fallback referensi poli.',
                ['connection' => $connection, 'reason' => 'unconfigured']
            );

            return $this->resolveAndCacheFallbackPoliReferences($ttl);
        }

        if ($driver === 'sqlsrv' && ! extension_loaded('pdo_sqlsrv')) {
            $this->failedFetchInRequest = true;
            $this->logUnavailableOnce(
                'Ekstensi PHP pdo_sqlsrv belum aktif untuk membaca dbo.ref_poli_online; menggunakan fallback referensi poli.',
                ['connection' => $connection, 'reason' => 'missing_driver']
            );

            return $this->resolveAndCacheFallbackPoliReferences($ttl);
        }

        try {
            // Query SELECT murni (read-only) agar tidak pernah memodifikasi database RSSES.
            $rawRows = DB::connection($connection)
                ->table('dbo.ref_poli_online')
                ->select(['kode_poli', 'nama_poli', 'isActive'])
                ->orderBy('nama_poli')
                ->orderBy('kode_poli')
                ->get()
                ->map(fn ($row) => [
                    'code' => trim((string) ($row->kode_poli ?? '')),
                    'name' => trim((string) ($row->nama_poli ?? '')),
                    'is_active' => strtolower(trim((string) ($row->isActive ?? ''))) === 'y',
                ])
                ->filter(fn (array $item) => $item['code'] !== '')
                ->unique('code')
                ->values();

            $activeCodes = $this->extractActiveCodes($rawRows->all());
            $items = $rawRows
                ->filter(fn (array $item) => $item['name'] !== '')
                ->values()
                ->all();

            Cache::put(self::LIST_CACHE_KEY, $items, $ttl);
            Cache::forever(self::LIST_FALLBACK_CACHE_KEY, $items);
            Cache::put(self::CACHE_KEY, $activeCodes, $ttl);
            Cache::forever(self::FALLBACK_CACHE_KEY, $activeCodes);

            if ($items !== []) {
                $this->writeSnapshotFile($items, 'dbo.ref_poli_online');
            }

            return $items;
        } catch (\Throwable $e) {
            $this->failedFetchInRequest = true;
            $this->logUnavailableOnce(
                'Gagal membaca referensi dbo.ref_poli_online dari SQL Server; menggunakan fallback referensi poli.',
                ['exception_type' => get_class($e)]
            );

            return $this->resolveAndCacheFallbackPoliReferences($ttl);
        }
    }

    /**
     * Membaca daftar kode_poli yang aktif (isActive = 'y') secara read-only
     * dari tabel dbo.ref_poli_online pada koneksi SQL Server sekunder.
     *
     * @return array<int, string>|null Daftar kode poli aktif, atau null jika sumber belum tersedia.
     */
    public function getActivePoliCodes(bool $forceRefresh = false): ?array
    {
        $ttl = max((int) config('services.regonline.poli_cache_ttl', 300), 30);

        if (! $forceRefresh) {
            $cached = Cache::get(self::CACHE_KEY);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $references = $this->getPoliReferences($forceRefresh);
        if (is_array($references)) {
            if (! $forceRefresh && ! $this->failedFetchInRequest) {
                $cachedAfterFetch = Cache::get(self::CACHE_KEY);
                if (is_array($cachedAfterFetch)) {
                    return $cachedAfterFetch;
                }
            }

            $activeCodes = $this->extractActiveCodes($references);
            Cache::put(self::CACHE_KEY, $activeCodes, $this->failedFetchInRequest ? min($ttl, 60) : $ttl);

            return $activeCodes;
        }

        $fallback = $this->getFallbackCodes();
        if ($fallback !== null) {
            Cache::put(self::CACHE_KEY, $fallback, min($ttl, 60));
        }

        return $fallback;
    }

    public function getSnapshotPath(): string
    {
        $configured = trim((string) config('services.regonline.poli_snapshot_path', ''));

        if ($configured !== '') {
            return $configured;
        }

        return storage_path('app/json/regonline/poli_references.json');
    }

    public function lastFetchFailed(): bool
    {
        return $this->failedFetchInRequest;
    }

    /**
     * Mengimpor daftar referensi poli nyata ke snapshot lokal dan menyegarkan cache.
     *
     * @param  array<int, mixed>  $rawItems
     * @return array{total: int, active: int, inactive: int, snapshot_path: string}
     */
    public function importSnapshot(array $rawItems, string $source = 'manual_import'): array
    {
        $items = $this->normalizeSnapshotItems($rawItems);
        if ($items === []) {
            throw new \InvalidArgumentException('Data snapshot referensi poli kosong atau tidak valid.');
        }

        $written = $this->writeSnapshotFile($items, $source);
        if (! $written) {
            throw new \RuntimeException('Gagal menulis berkas snapshot referensi poli ke disk.');
        }

        $ttl = max((int) config('services.regonline.poli_cache_ttl', 300), 30);
        $activeCodes = $this->extractActiveCodes($items);

        Cache::put(self::LIST_CACHE_KEY, $items, $ttl);
        Cache::forever(self::LIST_FALLBACK_CACHE_KEY, $items);
        Cache::put(self::CACHE_KEY, $activeCodes, $ttl);
        Cache::forever(self::FALLBACK_CACHE_KEY, $activeCodes);

        return [
            'total' => count($items),
            'active' => count($activeCodes),
            'inactive' => count($items) - count($activeCodes),
            'snapshot_path' => $this->getSnapshotPath(),
        ];
    }

    /**
     * Mengembalikan ringkasan diagnostik driver, cache, dan snapshot lokal tanpa kredensial sensitif.
     *
     * @return array{
     *     connection: string,
     *     driver: string,
     *     host_configured: bool,
     *     database_configured: bool,
     *     pdo_sqlsrv_loaded: bool,
     *     cache_fresh_count: int|null,
     *     cache_fallback_count: int|null,
     *     active_codes_cache_count: int|null,
     *     snapshot_path: string,
     *     snapshot_exists: bool,
     *     snapshot_updated_at: string|null,
     *     snapshot_count: int|null,
     *     snapshot_active_count: int|null
     * }
     */
    public function getDiagnostics(): array
    {
        $connection = (string) config('services.regonline.poli_db_connection', 'sqlsrv');
        $driver = (string) config("database.connections.{$connection}.driver", 'sqlsrv');
        $host = trim((string) config("database.connections.{$connection}.host", ''));
        $database = trim((string) config("database.connections.{$connection}.database", ''));

        $freshCache = Cache::get(self::LIST_CACHE_KEY);
        $fallbackCache = Cache::get(self::LIST_FALLBACK_CACHE_KEY);
        $activeCache = Cache::get(self::CACHE_KEY);

        $snapshotPath = $this->getSnapshotPath();
        $snapshotPayload = $this->readSnapshotPayload($snapshotPath);
        $snapshotItems = $snapshotPayload['items'] ?? null;

        return [
            'connection' => $connection,
            'driver' => $driver,
            'host_configured' => $host !== '',
            'database_configured' => $database !== '',
            'pdo_sqlsrv_loaded' => extension_loaded('pdo_sqlsrv'),
            'cache_fresh_count' => is_array($freshCache) ? count($freshCache) : null,
            'cache_fallback_count' => is_array($fallbackCache) ? count($fallbackCache) : null,
            'active_codes_cache_count' => is_array($activeCache) ? count($activeCache) : null,
            'snapshot_path' => $snapshotPath,
            'snapshot_exists' => is_file($snapshotPath),
            'snapshot_updated_at' => $snapshotPayload['updated_at'] ?? null,
            'snapshot_count' => is_array($snapshotItems) ? count($snapshotItems) : null,
            'snapshot_active_count' => is_array($snapshotItems) ? count($this->extractActiveCodes($snapshotItems)) : null,
        ];
    }

    /**
     * @param  array<int, array{code: string, name: string, is_active: bool}>  $references
     * @return array<int, string>
     */
    protected function extractActiveCodes(array $references): array
    {
        $codes = [];
        foreach ($references as $item) {
            $code = trim((string) ($item['code'] ?? ''));
            if ($code !== '' && ! empty($item['is_active'])) {
                $codes[$code] = $code;
            }
        }

        return array_values($codes);
    }

    /**
     * @return array<int, array{code: string, name: string, is_active: bool}>|null
     */
    protected function resolveAndCacheFallbackPoliReferences(int $ttl): ?array
    {
        $fallback = $this->getFallbackPoliReferences();
        if ($fallback !== null) {
            Cache::put(self::LIST_CACHE_KEY, $fallback, min($ttl, 60));
        }

        return $fallback;
    }

    /**
     * @return array<int, array{code: string, name: string, is_active: bool}>|null
     */
    protected function getFallbackPoliReferences(): ?array
    {
        $fallback = Cache::get(self::LIST_FALLBACK_CACHE_KEY);
        if (is_array($fallback)) {
            return $fallback;
        }

        return $this->readSnapshotFile();
    }

    /**
     * @return array<int, string>|null
     */
    protected function getFallbackCodes(): ?array
    {
        $fallback = Cache::get(self::FALLBACK_CACHE_KEY);

        return is_array($fallback) ? $fallback : null;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function logUnavailableOnce(string $message, array $context = []): void
    {
        if ($this->loggedUnavailableInRequest) {
            return;
        }

        $this->loggedUnavailableInRequest = true;
        Log::warning($message, $context);
    }

    /**
     * @param  array<int, array{code: string, name: string, is_active: bool}>  $items
     */
    protected function writeSnapshotFile(array $items, string $source): bool
    {
        $path = $this->getSnapshotPath();
        $directory = dirname($path);

        try {
            if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
                Log::warning('Gagal membuat direktori snapshot referensi poli.', ['directory' => $directory]);

                return false;
            }

            $encoded = json_encode([
                'updated_at' => now()->toIso8601String(),
                'source' => $source,
                'items' => array_values($items),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

            // Tulis ke berkas sementara di direktori yang sama lalu rename secara atomik.
            $tempPath = $path.'.'.uniqid('tmp_', true);
            if (@file_put_contents($tempPath, $encoded, LOCK_EX) === false) {
                @unlink($tempPath);
                Log::warning('Gagal menulis berkas sementara snapshot referensi poli.');

                return false;
            }

            if (! @rename($tempPath, $path)) {
                @unlink($tempPath);
                Log::warning('Gagal memindahkan snapshot referensi poli ke lokasi tujuan.');

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('Gagal menyimpan snapshot referensi poli ke disk.', [
                'exception_type' => get_class($e),
            ]);

            return false;
        }
    }

    /**
     * @return array<int, array{code: string, name: string, is_active: bool}>|null
     */
    protected function readSnapshotFile(): ?array
    {
        $payload = $this->readSnapshotPayload($this->getSnapshotPath());

        return $payload['items'] ?? null;
    }

    /**
     * @return array{updated_at: string|null, items: array<int, array{code: string, name: string, is_active: bool}>}|null
     */
    protected function readSnapshotPayload(string $path): ?array
    {
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        try {
            $raw = @file_get_contents($path);
            if (! is_string($raw) || trim($raw) === '') {
                return null;
            }

            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($decoded)) {
                return null;
            }

            $rawItems = isset($decoded['items']) && is_array($decoded['items'])
                ? $decoded['items']
                : (array_is_list($decoded) ? $decoded : null);

            if (! is_array($rawItems)) {
                return null;
            }

            $items = $this->normalizeSnapshotItems($rawItems);
            if ($items === []) {
                return null;
            }

            $updatedAt = isset($decoded['updated_at']) && is_string($decoded['updated_at'])
                ? trim($decoded['updated_at'])
                : null;

            return [
                'updated_at' => $updatedAt !== '' ? $updatedAt : null,
                'items' => $items,
            ];
        } catch (\Throwable $e) {
            Log::warning('Berkas snapshot referensi poli tidak valid; mengabaikan snapshot.', [
                'exception_type' => get_class($e),
            ]);

            return null;
        }
    }

    /**
     * @param  array<int, mixed>  $rawItems
     * @return array<int, array{code: string, name: string, is_active: bool}>
     */
    protected function normalizeSnapshotItems(array $rawItems): array
    {
        $normalized = [];
        $seen = [];

        foreach ($rawItems as $entry) {
            if (is_object($entry)) {
                $entry = (array) $entry;
            }

            if (! is_array($entry)) {
                continue;
            }

            $code = trim((string) ($entry['code'] ?? $entry['kode_poli'] ?? ''));
            $name = trim((string) ($entry['name'] ?? $entry['nama_poli'] ?? ''));
            if ($code === '' || $name === '' || isset($seen[$code])) {
                continue;
            }

            $seen[$code] = true;
            $rawActive = $entry['is_active'] ?? $entry['isActive'] ?? false;
            $isActive = is_bool($rawActive)
                ? $rawActive
                : in_array(strtolower(trim((string) $rawActive)), ['y', '1', 'true'], true);

            $normalized[] = [
                'code' => $code,
                'name' => $name,
                'is_active' => $isActive,
            ];
        }

        usort($normalized, static function (array $a, array $b): int {
            $byName = strcmp($a['name'], $b['name']);

            return $byName !== 0 ? $byName : strcmp($a['code'], $b['code']);
        });

        return $normalized;
    }
}

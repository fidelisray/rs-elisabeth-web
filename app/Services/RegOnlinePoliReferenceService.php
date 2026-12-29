<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class RegOnlinePoliReferenceService
{
    public const CACHE_KEY = 'regonline_active_poli_codes';

    public const FALLBACK_CACHE_KEY = 'regonline_active_poli_codes_fallback';

    public const LIST_CACHE_KEY = 'regonline_poli_references';

    public const LIST_FALLBACK_CACHE_KEY = 'regonline_poli_references_fallback';

    /** Waktu pemeriksaan terakhir yang berhasil dan umur data di CMS. */
    public const LAST_CHECK_CACHE_KEY = 'regonline_poli_last_check';

    /** CMS menyinkronkan tiap jam dan memperbarui `synced_at` setiap kali berhasil, jadi umur di atas batas ini berarti sinkronisasinya bermasalah. */
    public const SOURCE_STALE_AFTER_HOURS = 24;

    /**
     * Mencegah percobaan panggilan CMS API berulang dalam satu request
     * ketika CMS tidak tersedia dan cache fallback kosong.
     */
    protected bool $failedFetchInRequest = false;

    protected bool $loggedUnavailableInRequest = false;

    public function __construct(
        protected ?CmsApiService $cmsApiService = null
    ) {}

    /**
     * Membaca daftar lengkap referensi poliklinik dari CMS API (/cms/api/v1/poli-references)
     * dengan fallback bertingkat ke cache permanen dan snapshot lokal poli_references.json.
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

        $baseUrl = trim((string) config('cms_api.base_url', ''));
        if ($baseUrl === '') {
            $this->failedFetchInRequest = true;
            $this->logUnavailableOnce(
                'Konfigurasi CMS_API_BASE_URL belum diisi untuk referensi poli RegOnline; menggunakan fallback lokal.',
                ['reason' => 'unconfigured']
            );

            return $this->resolveAndCacheFallbackPoliReferences($ttl);
        }

        try {
            $cms = $this->cmsApiService ?? app(CmsApiService::class);
            $payload = $cms->getPoliReferences();
            $items = $this->normalizeSnapshotItems($payload['items']);
            $activeCodes = $this->extractActiveCodes($items);

            Cache::put(self::LIST_CACHE_KEY, $items, $ttl);
            Cache::forever(self::LIST_FALLBACK_CACHE_KEY, $items);
            Cache::put(self::CACHE_KEY, $activeCodes, $ttl);
            Cache::forever(self::FALLBACK_CACHE_KEY, $activeCodes);
            Cache::forever(self::LAST_CHECK_CACHE_KEY, [
                'active_source' => 'cms_api',
                'checked_at' => now()->toIso8601String(),
                'source_synced_at' => $payload['synced_at'],
                'cms_source' => $payload['source'] ?? null,
                'imported_at' => null,
            ]);

            // Perbarui snapshot lokal otomatis hanya jika daftar item berubah dari berkas di disk.
            $currentSnapshot = $this->readSnapshotFile();
            if ($currentSnapshot !== $items) {
                $this->writeSnapshotFile($items, 'cms_api');
            }

            return $items;
        } catch (\Throwable $e) {
            $this->failedFetchInRequest = true;
            $this->logUnavailableOnce(
                'Gagal membaca referensi poli RegOnline dari CMS API; menggunakan fallback lokal.',
                ['exception_type' => get_class($e)]
            );

            return $this->resolveAndCacheFallbackPoliReferences($ttl);
        }
    }

    /**
     * Membaca daftar kode_poli yang aktif (is_active = true) dari referensi poli RegOnline.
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
        Cache::forever(self::LAST_CHECK_CACHE_KEY, [
            'active_source' => $source,
            'checked_at' => null,
            'source_synced_at' => null,
            'cms_source' => null,
            'imported_at' => now()->toIso8601String(),
        ]);

        return [
            'total' => count($items),
            'active' => count($activeCodes),
            'inactive' => count($items) - count($activeCodes),
            'snapshot_path' => $this->getSnapshotPath(),
        ];
    }

    /**
     * Mengembalikan ringkasan diagnostik sumber CMS API, cache, dan snapshot lokal tanpa kredensial sensitif.
     *
     * @return array{
     *     source_mode: string,
     *     cms_base_url_configured: bool,
     *     active_source: string|null,
     *     cms_source: string|null,
     *     imported_at: string|null,
     *     last_checked_at: string|null,
     *     source_synced_at: string|null,
     *     source_is_stale: bool,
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
        $freshCache = Cache::get(self::LIST_CACHE_KEY);
        $fallbackCache = Cache::get(self::LIST_FALLBACK_CACHE_KEY);
        $activeCache = Cache::get(self::CACHE_KEY);

        $snapshotPath = $this->getSnapshotPath();
        $snapshotPayload = $this->readSnapshotPayload($snapshotPath);
        $snapshotItems = $snapshotPayload['items'] ?? null;

        $lastCheck = Cache::get(self::LAST_CHECK_CACHE_KEY);
        $lastCheck = is_array($lastCheck) ? $lastCheck : [];
        $sourceSyncedAt = is_string($lastCheck['source_synced_at'] ?? null) ? $lastCheck['source_synced_at'] : null;
        $activeSource = is_string($lastCheck['active_source'] ?? null)
            ? $lastCheck['active_source']
            : ($snapshotPayload['source'] ?? null);
        $cmsSource = is_string($lastCheck['cms_source'] ?? null) ? $lastCheck['cms_source'] : null;
        $importedAt = is_string($lastCheck['imported_at'] ?? null) ? $lastCheck['imported_at'] : null;

        return [
            'source_mode' => 'cms_api',
            'cms_base_url_configured' => trim((string) config('cms_api.base_url', '')) !== '',
            'active_source' => $activeSource,
            'cms_source' => $cmsSource,
            'imported_at' => $importedAt,
            'last_checked_at' => is_string($lastCheck['checked_at'] ?? null) ? $lastCheck['checked_at'] : null,
            'source_synced_at' => $sourceSyncedAt,
            'source_is_stale' => $this->isSourceStale($sourceSyncedAt),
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

    protected function isSourceStale(?string $sourceSyncedAt): bool
    {
        if ($sourceSyncedAt === null || strtotime($sourceSyncedAt) === false) {
            return false;
        }

        return Carbon::parse($sourceSyncedAt)->lt(now()->subHours(self::SOURCE_STALE_AFTER_HOURS));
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
     * @return array{updated_at: string|null, source: string|null, items: array<int, array{code: string, name: string, is_active: bool}>}|null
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
            $source = isset($decoded['source']) && is_string($decoded['source'])
                ? trim($decoded['source'])
                : null;

            return [
                'updated_at' => $updatedAt !== '' ? $updatedAt : null,
                'source' => ($source !== null && $source !== '') ? $source : null,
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

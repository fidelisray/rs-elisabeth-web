<?php

namespace App\Services;

use App\Exceptions\CmsApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CmsApiService
{
    protected const LAST_GOOD_SUFFIX = ':last_good';

    /** Salinan terakhir yang berhasil disimpan 7 hari untuk dipakai selama CMS terganggu. */
    protected const LAST_GOOD_TTL_SECONDS = 604800;

    /** Status dari proxy/gateway yang berarti CMS tidak terjangkau. */
    protected const UNREACHABLE_STATUSES = [502, 503, 504];

    /** Modul yang bisa dibaca per halaman beserta path endpoint-nya di CMS. */
    protected const PAGINATED_MODULE_PATHS = [
        'news' => 'news',
        'articles' => 'articles',
        'promotions' => 'promotions',
        'room_facilities' => 'room-facilities',
        'online_libraries' => 'online-libraries',
    ];

    /** Batas halaman saat seluruh isi modul dikumpulkan (sitemap dan perpustakaan online). */
    protected const MAX_PAGES_PER_MODULE = 40;

    /** Jeda sebelum tema ditanyakan lagi setelah CMS gagal menjawab. */
    protected const SITE_THEME_RETRY_SECONDS = 60;

    protected string $baseUrl;

    protected string $consId;

    protected string $secretKey;

    protected int $timeout;

    protected string $authTransport;

    protected ?string $gatewayHeaderName = null;

    protected ?string $gatewayHeaderValue = null;

    /**
     * Penanda kegagalan sementara dalam siklus satu request HTTP agar getter tidak
     * mengulangi timeout sekuensial setelah Http::pool() gagal menghubungi CMS.
     *
     * @var array<string, bool>
     */
    protected array $warmedPoolFailures = [];

    public function __construct()
    {
        // Membaca dari config/cms_api.php yang telah kita rombak di Tahap 4
        // Menambahkan type casting untuk menghindari warning Intelephense/PHPStan
        $this->baseUrl = rtrim(trim((string) config('cms_api.base_url', '')), '/');
        $this->consId = (string) config('cms_api.cons_id', '');
        $this->secretKey = (string) config('cms_api.secret_key', '');
        $this->timeout = (int) config('cms_api.timeout', 10);

        $authTransport = strtolower(trim((string) config('cms_api.auth_transport', 'both')));
        $this->authTransport = in_array($authTransport, ['both', 'headers', 'authorization'], true)
            ? $authTransport
            : 'both';

        $headerName = config('cms_api.gateway_header_name');
        $headerValue = config('cms_api.gateway_header_value');
        $this->gatewayHeaderName = is_string($headerName) && trim($headerName) !== '' ? trim($headerName) : null;
        $this->gatewayHeaderValue = is_string($headerValue) && trim($headerValue) !== '' ? trim($headerValue) : null;
    }

    /**
     * @return array<string, string>
     */
    protected function gatewayHeaders(): array
    {
        if ($this->gatewayHeaderName === null || $this->gatewayHeaderValue === null) {
            return [];
        }

        return [$this->gatewayHeaderName => $this->gatewayHeaderValue];
    }

    /**
     * Merakit header autentikasi HMAC sesuai konfigurasi `cms_api.auth_transport`.
     *
     * @return array<string, string>
     */
    protected function buildHmacHeaders(string $timestamp, string $signature, ?string $contentSha256 = null): array
    {
        $headers = [];

        if ($this->authTransport === 'headers' || $this->authTransport === 'both') {
            $headers['X-Cons-ID'] = $this->consId;
            $headers['X-Timestamp'] = $timestamp;
            $headers['X-Signature'] = $signature;

            if ($contentSha256 !== null) {
                $headers['X-Content-SHA256'] = $contentSha256;
            }
        }

        if ($this->authTransport === 'authorization' || $this->authTransport === 'both') {
            $parts = [
                "cons_id={$this->consId}",
                "timestamp={$timestamp}",
                "signature={$signature}",
            ];

            if ($contentSha256 !== null) {
                $parts[] = "sha256={$contentSha256}";
            }

            $headers['Authorization'] = 'CmsHmac '.implode(', ', $parts);
        }

        return $headers;
    }

    protected function normalizedLocale(?string $locale = null): string
    {
        $candidate = $locale ?? app()->getLocale();

        return in_array($candidate, ['id', 'en'], true) ? $candidate : 'id';
    }

    /**
     * Membuat instance HTTP Request bawaan Laravel (PendingRequest)
     * yang sudah di-inject dengan header HMAC secara otomatis.
     */
    protected function apiRequest(string $rawBody = ''): PendingRequest
    {
        $consid = $this->consId;
        $secretKey = $this->secretKey;

        // Signature menyertakan body mentah untuk POST. Body yang ditandatangani harus
        // identik byte per byte dengan body yang dikirim, sehingga $rawBody dikirim
        // apa adanya oleh pemanggil (lihat postSigned). GET memakai $rawBody kosong.
        $tStamp = strval(time());
        $signature = hash_hmac('sha256', $tStamp.$consid.$rawBody, $secretKey, true);
        $encodedSignature = base64_encode($signature);

        return Http::withHeaders(array_merge(
            $this->gatewayHeaders(),
            $this->buildHmacHeaders($tStamp, $encodedSignature),
            [
                'Accept' => 'application/json',
                'Accept-Language' => app()->getLocale(),
            ]
        ))
            ->connectTimeout(3)
            ->timeout($this->timeout);
    }

    /**
     * Kirim POST bertanda tangan HMAC yang mencakup body.
     * Body di-encode sekali, lalu string itu yang ditandatangani dan dikirim.
     */
    protected function postSigned(string $url, array $payload): Response
    {
        $rawBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return $this->apiRequest($rawBody)
            ->withBody($rawBody, 'application/json')
            ->post($url);
    }

    /**
     * Kirim multipart upload bertanda tangan HMAC dengan SHA-256 isi berkas
     * dan mempertahankan nama berkas asli untuk validasi ekstensi di CMS.
     */
    protected function postMultipartSigned(string $url, UploadedFile $file, array $fields = []): Response
    {
        $realPath = $file->getRealPath() ?: $file->getPathname();
        if (! is_string($realPath) || $realPath === '' || ! is_readable($realPath)) {
            throw new \RuntimeException('Uploaded file cannot be read for SHA-256 hashing.');
        }

        $sha256 = hash_file('sha256', $realPath);
        if (! is_string($sha256) || $sha256 === '') {
            throw new \RuntimeException('Failed to compute SHA-256 hash of uploaded file.');
        }

        $tStamp = strval(time());
        $signature = base64_encode(hash_hmac('sha256', $tStamp.$this->consId.$sha256, $this->secretKey, true));
        $uploadTimeout = max(5, (int) config('cms_api.upload_timeout', 30));

        $stream = fopen($realPath, 'rb');
        if ($stream === false) {
            throw new \RuntimeException('Failed to open uploaded file stream.');
        }

        $originalName = str_replace('\\', '/', (string) $file->getClientOriginalName());
        $safeName = basename($originalName);
        if ($safeName === '') {
            $safeName = 'upload.bin';
        }

        try {
            return Http::withHeaders(array_merge(
                $this->gatewayHeaders(),
                $this->buildHmacHeaders($tStamp, $signature, $sha256),
                [
                    'Accept' => 'application/json',
                    'Accept-Language' => app()->getLocale(),
                ]
            ))
                ->timeout($uploadTimeout)
                ->attach('file', $stream, $safeName)
                ->post($url, $fields);
        } catch (\Throwable $e) {
            if (is_resource($stream)) {
                fclose($stream);
            }
            throw $e;
        }
    }

    /**
     * Ambil nilai TTL cache untuk sebuah modul dari config/cms_api.php.
     * Fallback ke 600 detik bila kunci belum terdaftar agar perilaku tetap aman.
     */
    protected function cacheTtl(string $module): int
    {
        return (int) config("cms_api.cache_ttl.{$module}", 600);
    }

    /**
     * Hash identitas endpoint & credential CMS (16 karakter hex)
     * untuk isolasi multi-tenant/environment tanpa membuat cache key terlalu panjang.
     */
    protected function scopeKey(): string
    {
        return substr(hash('sha256', $this->baseUrl.'|'.$this->consId), 0, 16);
    }

    /**
     * Menyimpan respon ke cache dengan dukungan Cache Tags (Redis).
     * Jika store cache tidak mendukung tags (misal di local development),
     * method ini secara aman fallback ke Cache::remember() standar.
     */
    protected function rememberTagged(string $module, string $key, int $ttl, \Closure $callback)
    {
        if (Cache::supportsTags()) {
            $scopedKey = $this->scopeKey().':'.$key;

            return Cache::tags(['cms', "cms_{$module}"])->remember($scopedKey, $ttl, $callback);
        }

        return Cache::remember($this->fallbackVersionedKey($module, $key), $ttl, $callback);
    }

    protected function fallbackVersionedKey(string $module, string $key): string
    {
        $version = $this->moduleVersion($module);
        $fallbackKey = "cms_gen:{$this->scopeKey()}:{$module}:{$version}:{$key}";

        // Pengaman: hash bagian key spesifik agar total panjang tetap di bawah batas 255 VARCHAR database.
        if (strlen($fallbackKey) > 150) {
            $fallbackKey = "cms_gen:{$this->scopeKey()}:{$module}:{$version}:".md5($key);
        }

        return $fallbackKey;
    }

    protected function getTaggedCache(string $module, string $key): mixed
    {
        if (Cache::supportsTags()) {
            return Cache::tags(['cms', "cms_{$module}"])->get($this->scopeKey().':'.$key);
        }

        return Cache::get($this->fallbackVersionedKey($module, $key));
    }

    protected function putTaggedCache(string $module, string $key, mixed $value, int $ttl): void
    {
        if (Cache::supportsTags()) {
            Cache::tags(['cms', "cms_{$module}"])->put($this->scopeKey().':'.$key, $value, $ttl);

            return;
        }

        Cache::put($this->fallbackVersionedKey($module, $key), $value, $ttl);
    }

    protected function forgetTaggedCache(string $module, string $key): void
    {
        if (Cache::supportsTags()) {
            Cache::tags(['cms', "cms_{$module}"])->forget($this->scopeKey().':'.$key);

            return;
        }

        Cache::forget($this->fallbackVersionedKey($module, $key));
    }

    /**
     * Ambil daftar sebuah modul dari cache atau CMS.
     *
     * Kegagalan tidak pernah disimpan ke cache agar konten kembali segera setelah CMS pulih.
     * Selama CMS terganggu, pengunjung menerima salinan terakhir yang berhasil. Salinan itu
     * memakai tag/generasi yang sama, sehingga webhook ikut membuang konten yang ditarik admin.
     *
     * @param  array<string, mixed>  $query
     * @param  ?\Closure(array<mixed>): array<mixed>  $normalize
     */
    protected function fetchList(string $module, string $cacheKey, string $path, array $query, ?\Closure $normalize = null): array
    {
        $cached = $this->getTaggedCache($module, $cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $rows = $this->isWarmedPoolFailure($module, $cacheKey) ? null : $this->fetchCmsData($path, $query);
        if ($rows === null) {
            $lastGood = $this->getTaggedCache($module, $cacheKey.self::LAST_GOOD_SUFFIX);

            return is_array($lastGood) ? $lastGood : [];
        }

        $rows = $normalize !== null ? $normalize($rows) : $rows;
        $this->storeWithLastGood($module, $cacheKey, $rows);

        return $rows;
    }

    /**
     * Ambil satu halaman daftar modul yang berpaginasi di CMS (12 item per halaman, promosi hingga 50).
     * NULL berarti halaman itu tidak ada.
     *
     * @param  key-of<self::PAGINATED_MODULE_PATHS>  $module
     * @return ?array{items: array<int, mixed>, current_page: int, last_page: int, per_page: int, total: int}
     *
     * @throws CmsApiException bila CMS terganggu dan belum ada salinan terakhir
     */
    public function getPage(string $module, int $page = 1, ?string $locale = null): ?array
    {
        if ($page < 1) {
            return null;
        }

        $locale = $this->normalizedLocale($locale);

        // Nomor halaman berasal dari URL pengunjung. Batas dari halaman pertama mencegah nomor
        // sembarang memanggil CMS dan memenuhi cache.
        if ($page > 1 && $page > ($this->getPage($module, 1, $locale)['last_page'] ?? 1)) {
            return null;
        }

        $query = ['lang' => $locale, 'page' => $page] + ($module === 'promotions' ? ['per_page' => 50] : []);

        return $this->rememberOrLastGood($module, "cms_{$module}_page_{$locale}_{$page}", function () use ($module, $query): array {
            $payload = $this->requestCmsList(self::PAGINATED_MODULE_PATHS[$module], $query);
            $items = array_values($payload['data']);
            $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];

            return [
                'items' => $items,
                'current_page' => $query['page'],
                'last_page' => max(1, (int) ($meta['last_page'] ?? 1)),
                'per_page' => max(1, (int) ($meta['per_page'] ?? count($items))),
                'total' => max(count($items), (int) ($meta['total'] ?? 0)),
            ];
        });
    }

    /**
     * Gabungkan seluruh halaman sebuah modul. `complete` bernilai false bila ada halaman yang gagal
     * diambil, sehingga pemanggil tidak menyimpan daftar yang terpotong.
     *
     * @param  key-of<self::PAGINATED_MODULE_PATHS>  $module
     * @return array{items: array<int, mixed>, complete: bool}
     */
    public function getAllPages(string $module, ?string $locale = null): array
    {
        $items = [];
        $page = 1;

        try {
            do {
                $result = $this->getPage($module, $page, $locale);
                $items = [...$items, ...($result['items'] ?? [])];
                $lastPage = min($result['last_page'] ?? 1, self::MAX_PAGES_PER_MODULE);
            } while (++$page <= $lastPage);
        } catch (CmsApiException) {
            return ['items' => $items, 'complete' => false];
        }

        if (($result['last_page'] ?? 1) > self::MAX_PAGES_PER_MODULE) {
            Log::warning('CMS API - Jumlah halaman melebihi batas; sebagian konten lama tidak ikut dimuat.', [
                'module' => $module,
                'last_page' => $result['last_page'],
            ]);
        }

        return ['items' => $items, 'complete' => true];
    }

    /**
     * Ambil satu konten berdasarkan slug atau ID dari URL pengunjung.
     *
     * Identifier di-encode agar tetap menjadi satu segmen path. Segmen titik ditolak lebih dulu
     * karena titik tidak ikut ter-encode dan `..` akan mengarah ke endpoint CMS lain.
     *
     * @return ?array<mixed> NULL berarti konten memang tidak ada
     *
     * @throws CmsApiException bila CMS terganggu dan belum ada salinan terakhir
     */
    protected function fetchDetail(string $module, string $cacheKey, string $path, string $identifier, string $locale): ?array
    {
        if (in_array($identifier, ['', '.', '..'], true)) {
            return null;
        }

        return $this->rememberOrLastGood($module, $cacheKey,
            fn (): ?array => $this->requestCms("{$path}/".rawurlencode($identifier), ['lang' => $locale])['data'] ?? null);
    }

    /**
     * Baca dari cache, lalu CMS, lalu salinan terakhir yang berhasil selama CMS terganggu.
     *
     * Konten yang dijawab 404 dihapus salinannya agar tidak muncul lagi saat CMS terganggu.
     *
     * @param  \Closure(): ?array<mixed>  $fetch
     * @return ?array<mixed>
     *
     * @throws CmsApiException
     */
    protected function rememberOrLastGood(string $module, string $cacheKey, \Closure $fetch): ?array
    {
        $cached = $this->getTaggedCache($module, $cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $value = $fetch();
        } catch (CmsApiException $e) {
            $lastGood = $this->getTaggedCache($module, $cacheKey.self::LAST_GOOD_SUFFIX);

            return is_array($lastGood) ? $lastGood : throw $e;
        }

        if ($value === null) {
            $this->forgetTaggedCache($module, $cacheKey.self::LAST_GOOD_SUFFIX);

            return null;
        }

        $this->storeWithLastGood($module, $cacheKey, $value);

        return $value;
    }

    /**
     * @param  array<mixed>  $rows
     */
    protected function storeWithLastGood(string $module, string $cacheKey, array $rows): void
    {
        $this->putTaggedCache($module, $cacheKey, $rows, $this->cacheTtl($module));
        $this->putTaggedCache($module, $cacheKey.self::LAST_GOOD_SUFFIX, $rows, self::LAST_GOOD_TTL_SECONDS);
    }

    /**
     * GET konten dari CMS. NULL berarti data tidak diperoleh (404, error, atau CMS tidak terjangkau).
     *
     * @param  array<string, mixed>  $query
     * @return ?array<mixed>
     */
    protected function fetchCmsData(string $path, array $query, ?int $timeout = null): ?array
    {
        try {
            return $this->requestCms($path, $query, $timeout)['data'] ?? null;
        } catch (CmsApiException) {
            return null;
        }
    }

    /**
     * GET ke CMS yang membedakan konten yang tidak ada dari CMS yang terganggu.
     *
     * @param  array<string, mixed>  $query
     * @return ?array{data: array<mixed>, meta?: mixed} NULL berarti CMS menjawab 404
     *
     * @throws CmsApiException bila CMS terganggu atau jawabannya tidak bisa dibaca
     */
    protected function requestCms(string $path, array $query, ?int $timeout = null): ?array
    {
        if ($this->isCircuitOpen()) {
            throw new CmsApiException;
        }

        try {
            $response = $this->apiRequest()
                ->replaceHeaders(['Accept-Language' => $query['lang'] ?? app()->getLocale()])
                ->timeout($timeout ?? $this->timeout)
                ->get("{$this->baseUrl}/{$path}", $query);
        } catch (\Exception $e) {
            $this->recordCmsOutcome($path, $e);
            Log::error('CMS API - Gagal terhubung saat mengambil data', ['path' => $path, 'error' => $e->getMessage()]);

            throw new CmsApiException;
        }

        $this->recordCmsOutcome($path, $response);

        if ($response->status() === 404) {
            return null;
        }

        $payload = $response->json();
        if ($response->successful() && is_array($payload) && is_array($payload['data'] ?? null)) {
            return $payload;
        }

        Log::warning('CMS API - Data tidak diperoleh', ['path' => $path, 'status' => $response->status()]);

        throw new CmsApiException($response->status());
    }

    /**
     * GET daftar dari CMS. Endpoint daftar selalu ada, jadi 404 di sini berarti alamat API atau gateway
     * salah, bukan konten yang ditarik, sehingga salinan terakhir tidak boleh dihapus.
     *
     * @param  array<string, mixed>  $query
     * @return array{data: array<mixed>, meta?: mixed}
     *
     * @throws CmsApiException
     */
    protected function requestCmsList(string $path, array $query, ?int $timeout = null): array
    {
        $payload = $this->requestCms($path, $query, $timeout);
        if ($payload === null) {
            Log::warning('CMS API - Data tidak diperoleh', ['path' => $path, 'status' => 404]);

            throw new CmsApiException(404);
        }

        return $payload;
    }

    protected function circuitKey(string $name): string
    {
        return "cms_circuit:{$this->scopeKey()}:{$name}";
    }

    public function isCircuitOpen(): bool
    {
        return (int) Cache::get($this->circuitKey('open_until'), 0) > Carbon::now()->getTimestamp();
    }

    /**
     * Catat hasil panggilan baca untuk circuit breaker.
     *
     * Hanya CMS yang tidak terjangkau (koneksi gagal, timeout, 502/503/504) yang dihitung, karena
     * itulah yang menahan worker PHP-FPM. Error lain dijawab cepat dan tidak boleh memblokir modul
     * yang masih sehat. Pengiriman formulir pasien tidak pernah melewati circuit breaker ini.
     */
    protected function recordCmsOutcome(string $context, Response|\Throwable $outcome): void
    {
        $isUnreachable = $outcome instanceof Response
            ? in_array($outcome->status(), self::UNREACHABLE_STATUSES, true)
            : $outcome instanceof ConnectionException;

        if ($isUnreachable) {
            $this->recordCmsUnreachable($context);
        } elseif ($outcome instanceof Response) {
            $this->closeCircuit();
        }
    }

    protected function closeCircuit(): void
    {
        Cache::forget($this->circuitKey('failures'));
        Cache::forget($this->circuitKey('open_until'));
    }

    protected function recordCmsUnreachable(string $context): void
    {
        $threshold = max(1, (int) config('cms_api.circuit_breaker.failure_threshold', 3));
        $cooldown = max(5, (int) config('cms_api.circuit_breaker.cooldown_seconds', 30));

        $failures = (int) Cache::get($this->circuitKey('failures'), 0) + 1;
        Cache::put($this->circuitKey('failures'), $failures, max($cooldown * 2, 120));

        if ($failures < $threshold) {
            return;
        }

        Cache::put($this->circuitKey('open_until'), Carbon::now()->getTimestamp() + $cooldown, $cooldown + 10);
        Log::error('CMS API circuit breaker terbuka sementara.', [
            'context' => $context,
            'failures' => $failures,
            'cooldown_seconds' => $cooldown,
        ]);
    }

    protected function versionKey(string $module): string
    {
        return "cms_gen:{$this->scopeKey()}:{$module}";
    }

    protected function moduleVersion(string $module): string
    {
        return Cache::rememberForever($this->versionKey($module), fn () => (string) Str::uuid());
    }

    /**
     * Melakukan invalidasi cache untuk modul tertentu atau seluruh modul CMS.
     * Mengembalikan status dan daftar tag yang dibersihkan.
     */
    public function invalidateCache(string $module = 'all'): array
    {
        $this->warmedPoolFailures = [];

        $cachedModules = [
            'news',
            'articles',
            'promotions',
            'facilities',
            'room_facilities',
            'banner_promotions',
            'doctors',
            'online_libraries',
            'dynamic_forms',
            'site_themes',
            'lead_topics',
            'questionnaires',
        ];
        $supportedModules = [...$cachedModules, 'poli_references'];

        if ($module !== 'all' && ! in_array($module, $supportedModules, true)) {
            return ['flushed' => null, 'tags' => [], 'status' => 'unknown_module'];
        }

        // Permintaan invalidasi berasal dari CMS, jadi CMS sedang hidup dan boleh langsung dihubungi.
        $this->closeCircuit();

        if ($module === 'all' || $module === 'site_themes') {
            Cache::forget($this->siteThemeFallbackCacheKey());
        }

        if ($module === 'all' || $module === 'poli_references') {
            Cache::forget(RegOnlinePoliReferenceService::LIST_CACHE_KEY);
            Cache::forget(RegOnlinePoliReferenceService::CACHE_KEY);

            if ($module === 'poli_references') {
                Log::info('CMS API Cache - Cleared poli_references service cache keys.');

                return [
                    'flushed' => 'poli_references',
                    'tags' => [],
                    'status' => 'success',
                ];
            }
        }

        if (Cache::supportsTags()) {
            if ($module === 'all') {
                Cache::tags(['cms'])->flush();
                Log::info("CMS API Cache - Flushed all 'cms' tags.");

                return [
                    'flushed' => 'all',
                    'tags' => ['cms'],
                    'status' => 'success',
                ];
            }

            if (in_array($module, $cachedModules, true)) {
                $tag = "cms_{$module}";
                Cache::tags([$tag])->flush();
                Log::info("CMS API Cache - Flushed tag: {$tag}.");

                return [
                    'flushed' => $module,
                    'tags' => [$tag],
                    'status' => 'success',
                ];
            }

            return [
                'flushed' => null,
                'status' => 'unknown_module',
            ];
        }

        // Store database/file: ganti generasi seluruh varian bahasa/filter/detail.
        foreach ($module === 'all' ? $cachedModules : [$module] as $target) {
            Cache::forever($this->versionKey($target), (string) Str::uuid());
        }

        return [
            'flushed' => $module,
            'tags' => [],
            'status' => 'success',
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function getDoctors(array $filters = []): array
    {
        $locale = $this->normalizedLocale();
        $filters = array_intersect_key($filters, ['specialty' => true]);
        $filters['lang'] = $locale;
        $key = 'cms_doctors_'.$locale.'_'.hash('sha256', json_encode($filters, JSON_THROW_ON_ERROR));

        return $this->rememberOrLastGood('doctors', $key, function () use ($filters): array {
            $rows = $this->requestCmsList('doctors', $filters)['data'];
            foreach ($rows as $row) {
                if (! is_array($row) || ! is_string($row['paramedic_code'] ?? null) || ! is_string($row['name'] ?? null)) {
                    $this->rejectCmsPayload('doctors', 'baris dokter tidak lengkap');
                }
            }

            return array_values($rows);
        }) ?? [];
    }

    /** NULL berarti 404, bukan kegagalan koneksi. Kegagalan jatuh ke last_good 7 hari bila tersedia. */
    public function getDoctorByCode(string $code): ?array
    {
        $locale = $this->normalizedLocale();
        $key = 'cms_doctor_'.$locale.'_'.hash('sha256', $code);

        return $this->rememberOrLastGood('doctors', $key, function () use ($code, $locale): ?array {
            $row = $this->requestCms('doctors/'.rawurlencode($code), ['lang' => $locale])['data'] ?? null;
            if ($row !== null && (($row['paramedic_code'] ?? null) !== $code || ! is_string($row['name'] ?? null))) {
                $this->rejectCmsPayload('doctors/detail', 'profil dokter tidak sesuai permintaan');
            }

            return $row;
        });
    }

    /**
     * Mengambil referensi poliklinik RegOnline dari mirror CMS (GET /api/v1/poli-references).
     *
     * Sengaja tanpa cache dan last_good: keduanya hanya dimiliki RegOnlinePoliReferenceService, sehingga
     * gangguan CMS selalu terlihat sebagai kegagalan. Respons yang tidak utuh ditolak seluruhnya.
     *
     * @return array{items: list<array{code: string, name: string, is_active: bool}>, synced_at: ?string, source: ?string}
     *
     * @throws CmsApiException bila CMS terganggu atau datanya tidak utuh
     */
    public function getPoliReferences(): array
    {
        $payload = $this->requestCmsList('poli-references', [], min($this->timeout, 5));
        $rows = array_values($payload['data']);
        $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];

        if ($rows === []) {
            $this->rejectCmsPayload('poli-references', 'daftar poli kosong');
        }
        if (isset($meta['total']) && (int) $meta['total'] !== count($rows)) {
            $this->rejectCmsPayload('poli-references', 'jumlah poli berbeda dari meta.total');
        }

        $items = [];
        $seenCodes = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                $this->rejectCmsPayload('poli-references', 'baris poli tidak valid');
            }

            $code = is_string($row['code'] ?? null) ? trim($row['code']) : '';
            $name = is_string($row['name'] ?? null) ? trim($row['name']) : '';
            $isActive = $row['is_active'] ?? null;
            if ($code === '' || $name === '' || ! is_bool($isActive)) {
                $this->rejectCmsPayload('poli-references', 'baris poli tidak lengkap');
            }

            if (isset($seenCodes[$code])) {
                $this->rejectCmsPayload('poli-references', 'kode poli duplikat');
            }
            $seenCodes[$code] = true;

            $items[] = ['code' => $code, 'name' => $name, 'is_active' => $isActive];
        }

        if (! in_array(true, array_column($items, 'is_active'), true)) {
            $this->rejectCmsPayload('poli-references', 'tidak ada poli aktif');
        }

        $rawSyncedAt = is_string($meta['synced_at'] ?? null) ? trim($meta['synced_at']) : '';
        $syncedAt = ($rawSyncedAt !== '' && strtotime($rawSyncedAt) !== false) ? $rawSyncedAt : null;

        $rawSource = is_string($meta['source'] ?? null) ? trim($meta['source']) : '';
        $source = $rawSource !== '' ? $rawSource : null;

        return [
            'items' => $items,
            'synced_at' => $syncedAt,
            'source' => $source,
        ];
    }

    /** @throws CmsApiException */
    protected function rejectCmsPayload(string $path, string $reason): never
    {
        Log::warning('CMS API - Data ditolak karena tidak utuh', ['path' => $path, 'reason' => $reason]);

        throw new CmsApiException(502);
    }

    /**
     * =========================================================================
     * ENDPOINT METHODS
     * Berikut adalah contoh method untuk menarik data dari Headless CMS.
     * =========================================================================
     */

    /**
     * Menghangatkan cache 5 modul Beranda secara paralel melalui Http::pool()
     * agar cold-start tidak berjalan sekuensial maupun menembus batas eksekusi 30 detik.
     */
    public function warmHomeCache(): int
    {
        if (trim($this->baseUrl) === '' || $this->isCircuitOpen()) {
            return 0;
        }

        $locale = app()->getLocale();
        $emptyFilterHash = md5(serialize([]));

        $targets = [
            'articles' => [
                'module' => 'articles',
                'cache_key' => "cms_articles_{$locale}_{$emptyFilterHash}",
                'url' => "{$this->baseUrl}/articles",
            ],
            'news' => [
                'module' => 'news',
                'cache_key' => "cms_news_{$locale}_{$emptyFilterHash}",
                'url' => "{$this->baseUrl}/news",
            ],
            'promotions' => [
                'module' => 'promotions',
                'cache_key' => "cms_promotions_{$locale}_{$emptyFilterHash}",
                'url' => "{$this->baseUrl}/promotions",
            ],
            'banner_promotions' => [
                'module' => 'banner_promotions',
                'cache_key' => "cms_banner_promotions_{$locale}",
                'url' => "{$this->baseUrl}/banner-promotions",
            ],
            'facilities' => [
                'module' => 'facilities',
                'cache_key' => "cms_facilities_{$locale}_{$emptyFilterHash}",
                'url' => "{$this->baseUrl}/facilities",
            ],
        ];

        $missing = [];
        foreach ($targets as $alias => $target) {
            if ($this->getTaggedCache($target['module'], $target['cache_key']) === null) {
                $missing[$alias] = $target;
            }
        }

        if (count($missing) < 2) {
            return 0;
        }

        $tStamp = strval(time());
        $signature = base64_encode(hash_hmac('sha256', $tStamp.$this->consId, $this->secretKey, true));
        $requestLocale = $this->normalizedLocale($locale);
        $headers = array_merge(
            $this->gatewayHeaders(),
            $this->buildHmacHeaders($tStamp, $signature),
            [
                'Accept' => 'application/json',
                'Accept-Language' => $requestLocale,
            ]
        );
        $poolTimeout = min($this->timeout, 5);

        try {
            $responses = Http::pool(function (Pool $pool) use ($missing, $headers, $poolTimeout, $requestLocale): void {
                foreach ($missing as $alias => $target) {
                    $pool->as($alias)
                        ->withHeaders($headers)
                        ->connectTimeout(3)
                        ->timeout($poolTimeout)
                        ->get($target['url'], ['lang' => $requestLocale]);
                }
            });
        } catch (\Throwable $e) {
            foreach ($missing as $target) {
                $this->warmedPoolFailures["{$target['module']}:{$target['cache_key']}"] = true;
            }

            $this->recordCmsOutcome('warmHomeCache', $e);
            Log::warning('CMS API - Parallel warmHomeCache gagal; memakai salinan terakhir untuk request ini.', [
                'exception_type' => get_class($e),
            ]);

            return 0;
        }

        // Satu pool dihitung sebagai satu hasil: cukup satu modul terjangkau untuk membuktikan CMS hidup.
        $reachable = collect($responses)->first(
            fn (mixed $response): bool => $response instanceof Response && ! in_array($response->status(), self::UNREACHABLE_STATUSES, true)
        );
        $outcome = $reachable ?? collect($responses)->first();
        if ($outcome instanceof Response || $outcome instanceof \Throwable) {
            $this->recordCmsOutcome('warmHomeCache', $outcome);
        }

        $warmed = 0;
        foreach ($missing as $alias => $target) {
            $response = $responses[$alias] ?? null;
            $data = $response instanceof Response && $response->successful() ? $response->json('data') : null;
            if (! is_array($data)) {
                $this->warmedPoolFailures["{$target['module']}:{$target['cache_key']}"] = true;
                Log::warning('CMS API - Modul Beranda gagal dihangatkan pada pool paralel.', [
                    'module' => $target['module'],
                    'status' => $response instanceof Response ? $response->status() : null,
                    'exception_type' => $response instanceof \Throwable ? get_class($response) : null,
                ]);

                continue;
            }

            $this->storeWithLastGood($target['module'], $target['cache_key'], $data);
            $warmed++;
        }

        return $warmed;
    }

    protected function isWarmedPoolFailure(string $module, string $cacheKey): bool
    {
        return ($this->warmedPoolFailures["{$module}:{$cacheKey}"] ?? false) === true;
    }

    /**
     * Mengambil daftar berita (News).
     * Menerapkan Cache agar web frontend tidak membanjiri API CMS.
     */
    public function getNews(array $filters = []): array
    {
        $locale = app()->getLocale();
        $cacheKey = "cms_news_{$locale}_".md5(serialize($filters));

        return $this->fetchList('news', $cacheKey, 'news', array_merge(['lang' => $this->normalizedLocale($locale)], $filters));
    }

    /**
     * Mengambil single berita berdasarkan slug.
     */
    public function getNewsBySlug(string $slug, ?string $localeOverride = null): ?array
    {
        $locale = $localeOverride ?? app()->getLocale();
        $cacheKey = "cms_news_slug_{$locale}_{$slug}";

        return $this->fetchDetail('news', $cacheKey, 'news', $slug, $locale);
    }

    /**
     * Mengambil daftar artikel (Articles).
     */
    public function getArticles(array $filters = []): array
    {
        $locale = app()->getLocale();
        $cacheKey = "cms_articles_{$locale}_".md5(serialize($filters));

        return $this->fetchList('articles', $cacheKey, 'articles', array_merge(['lang' => $this->normalizedLocale($locale)], $filters));
    }

    /**
     * Mengambil single artikel berdasarkan ID.
     */
    public function getArticleById(string $id): ?array
    {
        $locale = app()->getLocale();
        $cacheKey = "cms_article_{$locale}_{$id}";

        return $this->fetchDetail('articles', $cacheKey, 'articles', $id, $this->normalizedLocale($locale));
    }

    /**
     * Mengambil single artikel berdasarkan slug.
     * PERBAIKAN: Digunakan oleh ArticleController::show() agar tidak perlu
     * fetch semua artikel hanya untuk menemukan satu artikel.
     */
    public function getArticleBySlug(string $slug, ?string $localeOverride = null): ?array
    {
        $locale = $localeOverride ?? app()->getLocale();
        $cacheKey = "cms_article_slug_{$locale}_{$slug}";

        return $this->fetchDetail('articles', $cacheKey, 'articles', $slug, $locale);
    }

    /**
     * Mengambil daftar promosi (Promotions).
     */
    public function getPromotions(array $filters = []): array
    {
        $locale = app()->getLocale();
        $cacheKey = "cms_promotions_{$locale}_".md5(serialize($filters));

        return $this->fetchList('promotions', $cacheKey, 'promotions', array_merge(['lang' => $this->normalizedLocale($locale)], $filters));
    }

    /**
     * Mengambil single promosi berdasarkan ID.
     */
    public function getPromotionById(string $id): ?array
    {
        $locale = app()->getLocale();
        $cacheKey = "cms_promotion_{$locale}_{$id}";

        return $this->fetchDetail('promotions', $cacheKey, 'promotions', $id, $this->normalizedLocale($locale));
    }

    /**
     * Mengambil daftar fasilitas rumah sakit (Facility Services).
     */
    public function getFacilities(array $filters = []): array
    {
        $locale = app()->getLocale();
        $cacheKey = "cms_facilities_{$locale}_".md5(serialize($filters));

        return $this->fetchList('facilities', $cacheKey, 'facilities', array_merge(['lang' => $this->normalizedLocale($locale)], $filters));
    }

    /**
     * Mengambil single fasilitas rumah sakit berdasarkan slug.
     */
    public function getFacilityBySlug(string $slug): ?array
    {
        $locale = app()->getLocale();
        $cacheKey = "cms_facility_{$locale}_{$slug}";

        return $this->fetchDetail('facilities', $cacheKey, 'facilities', $slug, $this->normalizedLocale($locale));
    }

    /**
     * Mengambil daftar fasilitas ruangan (Room Facilities).
     */
    public function getRoomFacilities(array $filters = []): array
    {
        $locale = app()->getLocale();
        $cacheKey = "cms_room_facilities_{$locale}_".md5(serialize($filters));

        return $this->fetchList('room_facilities', $cacheKey, 'room-facilities', array_merge(['lang' => $this->normalizedLocale($locale)], $filters));
    }

    /**
     * Mengambil single fasilitas ruangan berdasarkan slug.
     */
    public function getRoomFacilityBySlug(string $slug, ?string $localeOverride = null): ?array
    {
        $locale = $localeOverride ?? app()->getLocale();
        $cacheKey = "cms_room_facility_{$locale}_{$slug}";

        return $this->fetchDetail('room_facilities', $cacheKey, 'room-facilities', $slug, $locale);
    }

    /**
     * Mengambil daftar Banner Promotions (Carousel Utama).
     */
    public function getBannerPromotions(): array
    {
        $locale = app()->getLocale();

        return $this->fetchList('banner_promotions', "cms_banner_promotions_{$locale}", 'banner-promotions', ['lang' => $this->normalizedLocale($locale)]);
    }

    /**
     * Mengambil daftar dokumen Perpustakaan Online (Online Libraries).
     */
    public function getOnlineLibraries(array $filters = []): array
    {
        $locale = app()->getLocale();
        $cacheKey = "cms_online_libraries_{$locale}_".md5(serialize($filters));

        return $this->fetchList('online_libraries', $cacheKey, 'online-libraries', array_merge(['lang' => $this->normalizedLocale($locale)], $filters));
    }

    /**
     * Mengambil detail dokumen Perpustakaan Online berdasarkan slug.
     */
    public function getOnlineLibraryBySlug(string $slug, ?string $localeOverride = null): ?array
    {
        $locale = $localeOverride ?? app()->getLocale();
        $cacheKey = "cms_online_library_slug_{$locale}_{$slug}";

        return $this->fetchDetail('online_libraries', $cacheKey, 'online-libraries', $slug, $locale);
    }

    /**
     * Mengirimkan data kritik, saran, atau keluhan pelanggan ke CMS API.
     * Menggunakan HTTP POST dengan HMAC signature otomatis.
     */
    public function submitFeedback(array $payload): array
    {
        return $this->submitPatientForm('feedbacks', $payload, true);
    }

    /**
     * Mengirimkan data kuesioner kepuasan pasien ke CMS API.
     * Menggunakan HTTP POST dengan HMAC signature otomatis.
     */
    public function submitQuestionnaire(string $type, array $payload): array
    {
        if (! in_array($type, ['igd', 'rawat-jalan', 'rawat-inap'], true)) {
            return ['status' => 'error', 'http_code' => 422, 'message' => __('Jenis kuesioner tidak dikenal.')];
        }

        return $this->submitPatientForm('questionnaires/'.$type, $payload);
    }

    /**
     * Kiriman pasien yang hilang karena gangguan CMS dicatat sebagai error agar terlihat di produksi.
     * Penolakan isian atau kuota (404/422/429) sudah dijelaskan ke pasien, jadi cukup warning.
     *
     * @param  array{http_code: int, endpoint?: string, token_hash?: string}  $context
     */
    private function logUnconfirmedSubmission(string $message, array $context): void
    {
        if (in_array($context['http_code'], [404, 422, 429], true)) {
            Log::warning($message, $context);

            return;
        }

        Log::error($message, $context);
    }

    /** Jeda sebelum mengirim ulang saat CMS menjawab 429; 60 detik bila CMS tidak menyebutkannya. */
    private function retryAfterSeconds(Response $response): int
    {
        $seconds = (int) $response->header('Retry-After');

        return $seconds > 0 ? min(3600, $seconds) : 60;
    }

    /** Jangan retry POST otomatis: belum ada kontrak idempotency lintas aplikasi. */
    private function submitPatientForm(string $path, array $payload, bool $requiresTicket = false): array
    {
        try {
            $response = $this->postSigned("{$this->baseUrl}/{$path}", $payload);
            $ticket = $response->json('ticket_number') ?? $response->json('data.ticket_number');
            if ($response->successful() && $response->json('success') === true && (! $requiresTicket || (is_string($ticket) && trim($ticket) !== ''))) {
                return [
                    'status' => 'success',
                    'http_code' => $response->status(),
                    'ticket_number' => $ticket,
                    'message' => __('Data berhasil dikirimkan.'),
                ];
            }
            $this->logUnconfirmedSubmission('CMS patient submission was not confirmed', ['endpoint' => $path, 'http_code' => $response->status()]);
            $status = in_array($response->status(), [422, 429], true) ? $response->status() : 503;

            return [
                'status' => 'error',
                'http_code' => $status,
                'errors' => $status === 422 && is_array($response->json('errors')) ? $response->json('errors') : [],
                'retry_after' => $status === 429 ? $this->retryAfterSeconds($response) : null,
                'message' => $status === 429 ? __('Terlalu banyak pengiriman. Silakan coba lagi nanti.')
                    : ($status === 422 ? __('Data belum dapat diterima. Periksa isian formulir Anda.') : __('Layanan formulir belum tersedia. Silakan coba lagi nanti.')),
            ];
        } catch (\Exception $e) {
            // Pesan exception/body HTTP bisa berisi data pasien. Catat jenis kegagalan saja.
            Log::error('CMS patient submission unavailable', ['endpoint' => $path, 'exception_type' => get_class($e)]);

            return [
                'status' => 'exception',
                'http_code' => 503,
                'errors' => [],
                'message' => __('Layanan formulir belum tersedia. Silakan coba lagi nanti.'),
            ];
        }
    }

    /**
     * Mengambil daftar formulir dinamis publik yang aktif dan terpublikasi.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getDynamicForms(?string $mode = null, ?string $lang = null): array
    {
        $validMode = in_array($mode, ['questionnaire', 'feedback'], true) ? $mode : null;
        $validLang = in_array($lang, ['id', 'en'], true) ? $lang : null;
        $query = array_filter([
            'mode' => $validMode,
            'lang' => $validLang,
        ], fn (?string $value): bool => $value !== null);

        $cacheKey = 'cms_dynamic_forms_'.($validLang ?? 'all').'_'.($validMode ?? 'all');
        $ttl = $this->cacheTtl('dynamic_forms');

        $rows = $this->rememberTagged('dynamic_forms', $cacheKey, $ttl, function () use ($query) {
            try {
                $response = $this->apiRequest()->get("{$this->baseUrl}/forms", $query);
                $data = $response->json('data');

                if (! $response->successful() || ! is_array($data)) {
                    throw new CmsApiException($response->status());
                }

                return array_values(array_filter($data, fn ($item): bool => is_array($item) && is_string($item['slug'] ?? null)));
            } catch (CmsApiException $e) {
                throw $e;
            } catch (\Exception $e) {
                Log::warning('CMS dynamic forms list unavailable', ['exception_type' => get_class($e)]);
                throw new CmsApiException;
            }
        });

        $now = now();

        return array_values(array_filter($rows, function (array $form) use ($now): bool {
            if (! ($form['is_public_listed'] ?? false)) {
                return false;
            }
            if (! empty($form['starts_at']) && $now->lt(Carbon::parse($form['starts_at']))) {
                return false;
            }
            if (! empty($form['ends_at']) && $now->gt(Carbon::parse($form['ends_at']))) {
                return false;
            }

            return true;
        }));
    }

    /**
     * Mengambil skema lengkap formulir dinamis berdasarkan token publik unik.
     * NULL berarti 404; kegagalan upstream melempar CmsApiException dan tidak di-cache.
     */
    public function getDynamicFormByToken(string $token): ?array
    {
        $cacheKey = 'cms_dynamic_form_'.hash('sha256', $token);
        $cached = $this->getTaggedCache('dynamic_forms', $cacheKey);

        if (is_array($cached)) {
            return $this->applyLocalScheduleAvailability($cached);
        }

        try {
            $response = $this->apiRequest()->get("{$this->baseUrl}/forms/".rawurlencode($token));

            if ($response->status() === 404) {
                return null;
            }

            $row = $response->json('data');
            $hasIdentifier = is_array($row) && (is_string($row['public_token'] ?? null) || is_string($row['slug'] ?? null));
            if (! $response->successful() || ! $hasIdentifier) {
                throw new CmsApiException($response->status());
            }

            $ttl = ($row['max_responses'] ?? null) !== null
                ? (int) config('cms_api.cache_ttl.dynamic_forms_quota_ttl', 60)
                : $this->cacheTtl('dynamic_forms');

            $this->putTaggedCache('dynamic_forms', $cacheKey, $row, $ttl);

            return $this->applyLocalScheduleAvailability($row);
        } catch (CmsApiException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::warning('CMS dynamic form detail unavailable', [
                'token_hash' => substr(hash('sha256', $token), 0, 12),
                'exception_type' => get_class($e),
            ]);
            throw new CmsApiException;
        }
    }

    /**
     * Alias kompatibilitas yang meneruskan pencarian ke token publik formulir dinamis.
     */
    public function getDynamicFormBySlug(string $token): ?array
    {
        return $this->getDynamicFormByToken($token);
    }

    /**
     * Evaluasi ulang jadwal starts_at/ends_at secara lokal terhadap snapshot skema yang di-cache.
     *
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    protected function applyLocalScheduleAvailability(array $form): array
    {
        $status = (string) ($form['status'] ?? 'published');
        $hasPublishedVersion = ! empty($form['published_version']['version_id']);
        $remainingQuota = $form['remaining_quota'] ?? null;
        $maxResponses = $form['max_responses'] ?? null;
        $locale = ($form['locale'] ?? 'id') === 'en' ? 'en' : 'id';

        if ($status !== 'published' || ! $hasPublishedVersion) {
            $form['is_accepting_responses'] = false;
            $form['closed_reason'] ??= ($status === 'closed' ? 'closed' : 'not_published');

            return $form;
        }

        if ($maxResponses !== null && $remainingQuota !== null && (int) $remainingQuota <= 0) {
            $form['is_accepting_responses'] = false;
            $form['closed_reason'] = 'quota_full';
            $form['closed_message'] ??= $locale === 'en'
                ? 'The maximum response quota for this form has been reached.'
                : 'Kuota pengisian formulir ini sudah penuh.';

            return $form;
        }

        $now = now();
        $startsAt = ! empty($form['starts_at']) ? Carbon::parse($form['starts_at']) : null;
        $endsAt = ! empty($form['ends_at']) ? Carbon::parse($form['ends_at']) : null;
        $defaultNotStarted = $locale === 'en'
            ? 'This form is not open for responses yet.'
            : 'Formulir ini belum dibuka untuk pengisian.';
        $defaultEnded = $locale === 'en'
            ? 'The submission period for this form has ended.'
            : 'Periode pengisian formulir ini telah berakhir.';

        if ($startsAt && $now->lt($startsAt)) {
            $form['is_accepting_responses'] = false;
            $form['closed_reason'] = 'not_started';
            $form['closed_message'] ??= $defaultNotStarted;

            return $form;
        }

        if ($endsAt && $now->gt($endsAt)) {
            $wasNotStarted = ($form['closed_reason'] ?? null) === 'not_started';
            $form['is_accepting_responses'] = false;
            $form['closed_reason'] = 'ended';
            if ($wasNotStarted && ($form['closed_message'] ?? null) === $defaultNotStarted) {
                $form['closed_message'] = $defaultEnded;
            } else {
                $form['closed_message'] ??= $defaultEnded;
            }

            return $form;
        }

        if (in_array($form['closed_reason'] ?? null, ['not_started', 'ended', null], true)) {
            $form['is_accepting_responses'] = true;
            $form['closed_reason'] = null;
            $form['closed_message'] = null;
        }

        return $form;
    }

    /**
     * Unggah berkas lampiran tahap-1 ke CMS untuk mendapatkan upload_token sementara.
     */
    public function uploadDynamicFormFile(string $token, string $fieldKey, UploadedFile $file): array
    {
        try {
            $response = $this->postMultipartSigned(
                "{$this->baseUrl}/forms/".rawurlencode($token).'/uploads',
                $file,
                ['field_key' => $fieldKey]
            );

            $data = $response->json('data');
            if ($response->successful() && $response->json('success') === true && is_array($data) && is_string($data['upload_token'] ?? null) && $data['upload_token'] !== '') {
                return [
                    'status' => 'success',
                    'http_code' => $response->status(),
                    'data' => [
                        'upload_token' => (string) $data['upload_token'],
                        'original_name' => (string) ($data['original_name'] ?? $file->getClientOriginalName()),
                        'size_bytes' => (int) ($data['size_bytes'] ?? $file->getSize() ?? 0),
                        'mime_type' => (string) ($data['mime_type'] ?? ''),
                        'expires_at' => $data['expires_at'] ?? null,
                    ],
                    'message' => (string) ($response->json('message') ?? __('Berkas berhasil diunggah.')),
                ];
            }

            $this->logUnconfirmedSubmission('CMS dynamic form upload was not confirmed', [
                'token_hash' => substr(hash('sha256', $token), 0, 12),
                'http_code' => $response->status(),
            ]);

            $status = in_array($response->status(), [404, 422, 429], true) ? $response->status() : 503;

            return [
                'status' => 'error',
                'http_code' => $status,
                'errors' => $status === 422 && is_array($response->json('errors')) ? $response->json('errors') : [],
                'retry_after' => $status === 429 ? $this->retryAfterSeconds($response) : null,
                'message' => match ($status) {
                    404 => __('Formulir tidak ditemukan.'),
                    429 => __('Terlalu banyak unggahan. Silakan coba lagi nanti.'),
                    422 => (string) ($response->json('message') ?: __('Berkas lampiran tidak memenuhi ketentuan formulir.')),
                    default => __('Layanan unggah berkas belum tersedia. Silakan coba lagi nanti.'),
                },
            ];
        } catch (\Exception $e) {
            Log::error('CMS dynamic form upload unavailable', [
                'token_hash' => substr(hash('sha256', $token), 0, 12),
                'exception_type' => get_class($e),
            ]);

            return [
                'status' => 'exception',
                'http_code' => 503,
                'errors' => [],
                'message' => __('Layanan unggah berkas belum tersedia. Silakan coba lagi nanti.'),
            ];
        }
    }

    /**
     * Kirim jawaban final formulir dinamis ke CMS (tanpa mencatat data pribadi ke log).
     */
    public function submitDynamicForm(string $token, array $payload): array
    {
        if (array_key_exists('answers', $payload) && $payload['answers'] === []) {
            $payload['answers'] = (object) [];
        }

        try {
            $response = $this->postSigned("{$this->baseUrl}/forms/".rawurlencode($token).'/submissions', $payload);
            $data = $response->json('data');

            if ($response->successful() && $response->json('success') === true && is_array($data)) {
                $confirmation = (string) ($data['confirmation_message'] ?? $response->json('message') ?? __('Jawaban Anda berhasil dikirim.'));

                return [
                    'status' => 'success',
                    'http_code' => $response->status(),
                    'data' => [
                        'submission_id' => $data['submission_id'] ?? null,
                        'ticket_number' => $data['ticket_number'] ?? null,
                        'confirmation_message' => $confirmation,
                        'submitted_at' => $data['submitted_at'] ?? null,
                    ],
                    'message' => $confirmation,
                ];
            }

            $this->logUnconfirmedSubmission('CMS dynamic form submission was not confirmed', [
                'token_hash' => substr(hash('sha256', $token), 0, 12),
                'http_code' => $response->status(),
            ]);

            $status = in_array($response->status(), [404, 422, 429], true) ? $response->status() : 503;

            return [
                'status' => 'error',
                'http_code' => $status,
                'errors' => $status === 422 && is_array($response->json('errors')) ? $response->json('errors') : [],
                'retry_after' => $status === 429 ? $this->retryAfterSeconds($response) : null,
                'message' => match ($status) {
                    404 => __('Formulir tidak ditemukan.'),
                    429 => __('Terlalu banyak pengiriman. Silakan coba lagi nanti.'),
                    422 => (string) ($response->json('message') ?: __('Data belum dapat diterima. Periksa isian formulir Anda.')),
                    default => __('Layanan formulir belum tersedia. Silakan coba lagi nanti.'),
                },
            ];
        } catch (\Exception $e) {
            Log::error('CMS dynamic form submission unavailable', [
                'token_hash' => substr(hash('sha256', $token), 0, 12),
                'exception_type' => get_class($e),
            ]);

            return [
                'status' => 'exception',
                'http_code' => 503,
                'errors' => [],
                'message' => __('Layanan formulir belum tersedia. Silakan coba lagi nanti.'),
            ];
        }
    }

    /**
     * Mengambil payload pratinjau draf/terjadwal dari CMS secara langsung (tanpa cache).
     * Token pratinjau tidak pernah dicatat ke log aplikasi.
     *
     * @return array{ok: bool, status: int, data: ?array<string, mixed>, meta: array<string, mixed>, message: ?string}
     */
    public function getContentPreview(string $module, int $id, string $token, string $locale = 'id'): array
    {
        $normalizedLocale = in_array($locale, ['id', 'en'], true) ? $locale : 'id';

        try {
            $response = $this->apiRequest()
                ->withHeaders(['Accept-Language' => $normalizedLocale])
                ->get("{$this->baseUrl}/preview/{$module}/{$id}", [
                    'token' => $token,
                    'lang' => $normalizedLocale,
                ]);

            $data = $response->json('data');
            $meta = $response->json('meta');

            if ($response->successful() && is_array($data)) {
                return [
                    'ok' => true,
                    'status' => $response->status(),
                    'data' => $data,
                    'meta' => is_array($meta) ? $meta : [],
                    'message' => null,
                ];
            }

            $status = in_array($response->status(), [403, 404], true) ? $response->status() : 503;

            Log::warning('CMS content preview request rejected', [
                'module' => $module,
                'id' => $id,
                'http_code' => $response->status(),
            ]);

            return [
                'ok' => false,
                'status' => $status,
                'data' => null,
                'meta' => [],
                'message' => match ($status) {
                    403 => __('Tautan pratinjau tidak valid atau sudah kedaluwarsa.'),
                    404 => __('Konten pratinjau tidak ditemukan.'),
                    default => __('Layanan pratinjau belum tersedia saat ini. Silakan coba beberapa saat lagi.'),
                },
            ];
        } catch (\Exception $e) {
            Log::warning('CMS content preview unavailable', [
                'module' => $module,
                'id' => $id,
                'exception_type' => get_class($e),
            ]);

            return [
                'ok' => false,
                'status' => 503,
                'data' => null,
                'meta' => [],
                'message' => __('Layanan pratinjau belum tersedia saat ini. Silakan coba beberapa saat lagi.'),
            ];
        }
    }

    /**
     * Mengambil daftar topik aktif untuk jalur permintaan informasi umum (GET /api/v1/lead-topics).
     * Fail-safe mengembalikan array kosong saat CMS gangguan atau belum memiliki topik aktif.
     *
     * @return list<array{id: int, slug: string, name: string, sort_order: int}>
     */
    public function getLeadTopics(?string $localeOverride = null): array
    {
        $locale = in_array($localeOverride, ['id', 'en'], true) ? $localeOverride : app()->getLocale();

        return $this->fetchList('lead_topics', "cms_lead_topics_{$locale}", 'lead-topics', ['lang' => $locale], function (array $items): array {
            $normalized = [];
            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $id = isset($item['id']) ? (int) $item['id'] : 0;
                $name = isset($item['name']) ? trim((string) $item['name']) : '';
                if ($id < 1 || $name === '') {
                    continue;
                }

                $normalized[] = [
                    'id' => $id,
                    'slug' => isset($item['slug']) ? (string) $item['slug'] : '',
                    'name' => $name,
                    'sort_order' => isset($item['sort_order']) ? (int) $item['sort_order'] : 0,
                ];
            }

            return $normalized;
        });
    }

    /**
     * Mengirim permintaan informasi / prospek pasien ke CMS (POST /api/v1/leads).
     * Jangan retry POST otomatis dan jangan pernah menulis PII ke log.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function submitLead(array $payload): array
    {
        try {
            $response = $this->postSigned("{$this->baseUrl}/leads", $payload);
            $leadCode = $response->json('data.lead_code');

            if ($response->successful() && $response->json('success') === true && is_string($leadCode) && trim($leadCode) !== '') {
                return [
                    'status' => 'success',
                    'http_code' => $response->status(),
                    'lead_code' => $leadCode,
                    'submitted_at' => $response->json('data.submitted_at'),
                    'message' => __('Permintaan informasi Anda berhasil dikirim. Tim kami akan segera menghubungi Anda.'),
                ];
            }

            $this->logUnconfirmedSubmission('CMS CRM lead submission was not confirmed', [
                'endpoint' => 'leads',
                'http_code' => $response->status(),
            ]);

            $status = in_array($response->status(), [422, 429], true) ? $response->status() : 503;

            return [
                'status' => 'error',
                'http_code' => $status,
                'errors' => $status === 422 && is_array($response->json('errors')) ? $response->json('errors') : [],
                'retry_after' => $status === 429 ? $this->retryAfterSeconds($response) : null,
                'message' => match ($status) {
                    429 => __('Terlalu banyak pengiriman. Silakan coba lagi nanti.'),
                    422 => __('Data belum dapat diterima. Periksa kembali isian formulir Anda.'),
                    default => __('Layanan permintaan informasi belum tersedia. Silakan coba lagi nanti.'),
                },
            ];
        } catch (\Exception $e) {
            Log::error('CMS CRM lead submission unavailable', [
                'endpoint' => 'leads',
                'exception_type' => get_class($e),
            ]);

            return [
                'status' => 'exception',
                'http_code' => 503,
                'errors' => [],
                'message' => __('Layanan permintaan informasi belum tersedia. Silakan coba lagi nanti.'),
            ];
        }
    }

    /**
     * Mengambil konfigurasi tema UI aktif dari Headless CMS (GET /api/v1/site-theme).
     * Memakai cache bertag dengan TTL adaptif berdasarkan jadwal transisi (meta.next_transition_at
     * atau data.ends_at), invalidasi webhook instan, serta fallback cache terakhir saat CMS gangguan.
     *
     * @return ?array<string, mixed>
     */
    public function getSiteTheme(): ?array
    {
        if (trim($this->baseUrl) === '') {
            return null;
        }

        $ttl = $this->cacheTtl('site_themes');
        $cacheKey = 'cms_site_theme_active';

        $cached = $this->getTaggedCache('site_themes', $cacheKey);
        if (is_array($cached)) {
            return ($cached['__empty'] ?? false) === true ? null : $cached;
        }

        $fallbackKey = $this->siteThemeFallbackCacheKey();

        if ($this->isCircuitOpen()) {
            return $this->rememberSiteThemeFallback($cacheKey, $fallbackKey, $ttl);
        }

        try {
            $response = $this->apiRequest()
                ->timeout(min($this->timeout, 5))
                ->get("{$this->baseUrl}/site-theme");
            $this->recordCmsOutcome('site-theme', $response);

            if ($response->successful()) {
                $data = $response->json('data');
                $meta = $response->json('meta');
                $normalizedMeta = is_array($meta) ? $meta : [];

                if (is_array($data) && $data !== []) {
                    $effectiveTtl = $this->resolveSiteThemeCacheTtl($ttl, $data, $normalizedMeta);
                    $this->putTaggedCache('site_themes', $cacheKey, $data, $effectiveTtl);
                    Cache::put($fallbackKey, $data, now()->addDays(7));

                    return $data;
                }

                // CMS secara eksplisit mengembalikan data kosong/null: nonaktifkan tema
                // dan batasi TTL hingga meta.next_transition_at agar jadwal berikutnya tepat waktu.
                $effectiveTtl = $this->resolveSiteThemeCacheTtl($ttl, null, $normalizedMeta);
                $this->putTaggedCache('site_themes', $cacheKey, ['__empty' => true], $effectiveTtl);
                Cache::forget($fallbackKey);

                return null;
            }

            if ($response->status() === 404) {
                $this->putTaggedCache('site_themes', $cacheKey, ['__empty' => true], min($ttl, 120));

                return null;
            }

            Log::warning('CMS API - Gagal mengambil konfigurasi Site Theme', [
                'http_code' => $response->status(),
            ]);
        } catch (\Exception $e) {
            $this->recordCmsOutcome('site-theme', $e);
            Log::warning('CMS API - Site Theme sementara tidak tersedia', [
                'exception_type' => get_class($e),
            ]);
        }

        return $this->rememberSiteThemeFallback($cacheKey, $fallbackKey, $ttl);
    }

    /**
     * Pakai tema terakhir yang berhasil dan ingat sebentar, karena tema dibaca di setiap halaman.
     *
     * @return ?array<string, mixed>
     */
    protected function rememberSiteThemeFallback(string $cacheKey, string $fallbackKey, int $ttl): ?array
    {
        $lastGood = Cache::get($fallbackKey);
        $theme = is_array($lastGood) && $lastGood !== [] ? $lastGood : null;
        $this->putTaggedCache('site_themes', $cacheKey, $theme ?? ['__empty' => true], min($ttl, self::SITE_THEME_RETRY_SECONDS));

        return $theme;
    }

    /**
     * Menghitung TTL cache efektif agar tidak melampaui waktu transisi jadwal berikutnya.
     *
     * @param  ?array<string, mixed>  $data
     * @param  array<string, mixed>  $meta
     */
    protected function resolveSiteThemeCacheTtl(int $defaultTtl, ?array $data, array $meta): int
    {
        $baseTtl = max(5, $defaultTtl);
        $timezone = (string) config('thematic_ui.timezone', 'Asia/Jakarta');
        $now = Carbon::now($timezone);

        $rawCandidates = [];
        if (is_string($meta['next_transition_at'] ?? null) && trim($meta['next_transition_at']) !== '') {
            $rawCandidates[] = $meta['next_transition_at'];
        }
        if (is_array($data) && is_string($data['ends_at'] ?? null) && trim($data['ends_at']) !== '') {
            $rawCandidates[] = $data['ends_at'];
        }

        $earliestSeconds = null;
        foreach ($rawCandidates as $rawTimestamp) {
            try {
                $candidate = Carbon::parse($rawTimestamp, $timezone)->setTimezone($timezone);
                $diffSeconds = (int) $now->diffInSeconds($candidate, false);
                if ($diffSeconds > 0 && ($earliestSeconds === null || $diffSeconds < $earliestSeconds)) {
                    $earliestSeconds = $diffSeconds;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        if ($earliestSeconds === null) {
            return $baseTtl;
        }

        // Tambah grace 2 detik agar request tepat sesudah batas jadwal langsung menarik status baru.
        return max(5, min($baseTtl, $earliestSeconds + 2));
    }

    /**
     * Ringkasan diagnostik read-only untuk command CLI theme:status (tanpa kredensial/token).
     *
     * @return array{
     *     base_url_configured: bool,
     *     cache_driver: string,
     *     cache_ttl_default: int,
     *     cache_fresh_status: string,
     *     cache_fallback_exists: bool
     * }
     */
    public function getSiteThemeDiagnostics(): array
    {
        $cached = $this->getTaggedCache('site_themes', 'cms_site_theme_active');
        $freshStatus = 'miss';
        if (is_array($cached)) {
            $freshStatus = ($cached['__empty'] ?? false) === true ? 'hit_empty' : 'hit_theme';
        }

        $fallback = Cache::get($this->siteThemeFallbackCacheKey());

        return [
            'base_url_configured' => trim($this->baseUrl) !== '',
            'cache_driver' => (string) config('cache.default', 'database'),
            'cache_ttl_default' => $this->cacheTtl('site_themes'),
            'cache_fresh_status' => $freshStatus,
            'cache_fallback_exists' => is_array($fallback) && $fallback !== [],
        ];
    }

    protected function siteThemeFallbackCacheKey(): string
    {
        return "cms_site_theme_last_good:{$this->scopeKey()}";
    }

    /**
     * Ambil skema definisi kuesioner kepuasan pasien (Single Source of Truth dari CMS).
     * Mengembalikan null secara fail-safe apabila CMS tidak dapat dijangkau agar Web dapat fallback lokal.
     *
     * @return ?array<string, mixed>
     */
    public function getQuestionnaireSchema(): ?array
    {
        if (trim($this->baseUrl) === '') {
            return null;
        }

        $cacheKey = 'cms_questionnaire_schema_v1';
        $cached = $this->getTaggedCache('questionnaires', $cacheKey);
        if (is_array($cached) && ! empty($cached['units'])) {
            return $cached;
        }

        $schema = $this->fetchCmsData('questionnaires/schema', [], min($this->timeout, 5));
        if (! empty($schema['units'])) {
            $this->storeWithLastGood('questionnaires', $cacheKey, $schema);

            return $schema;
        }

        $lastGood = $this->getTaggedCache('questionnaires', $cacheKey.self::LAST_GOOD_SUFFIX);

        return is_array($lastGood) ? $lastGood : null;
    }
}

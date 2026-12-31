<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\CmsApiService;
use App\Services\GlossaryPopularityService;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductionHardeningAndSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'cms_api.base_url' => 'http://cms.local.test/api/v1',
            'cms_api.cons_id' => 'WEB-TEST',
            'cms_api.secret_key' => 'SECRET-TEST-KEY',
            'cms_api.webhook.enabled' => true,
            'cms_api.webhook.cons_id' => 'CMS-HOOK',
            'cms_api.webhook.secret_key' => 'WEBHOOK-SECRET-KEY',
            'cms_api.webhook.tolerance_seconds' => 300,
        ]);

        Cache::flush();
    }

    public function test_unused_sanctum_api_user_route_returns_404(): void
    {
        $this->getJson('/api/user')->assertNotFound();
    }

    public function test_swagger_documentation_endpoints_return_404_when_disabled(): void
    {
        config(['l5-swagger.enabled' => false]);

        $this->get('/api/documentation')->assertNotFound();
        $this->get('/docs/api-docs.json')->assertNotFound();
    }

    public function test_webhook_signature_middleware_rejects_negative_decimal_and_scientific_timestamps(): void
    {
        $payload = json_encode(['module' => 'news'], JSON_THROW_ON_ERROR);
        $invalidTimestamps = [
            '-'.time(),
            time().'.5',
            '1e9',
            'not-a-number',
        ];

        foreach ($invalidTimestamps as $badTimestamp) {
            $signature = base64_encode(hash_hmac(
                'sha256',
                $badTimestamp.'CMS-HOOK'.$payload,
                'WEBHOOK-SECRET-KEY',
                true
            ));

            $this->withHeaders([
                'X-Cons-ID' => 'CMS-HOOK',
                'X-Timestamp' => $badTimestamp,
                'X-Signature' => $signature,
                'Content-Type' => 'application/json',
            ])->postJson('/api/internal/webhook/cache-invalidate', ['module' => 'news'])
                ->assertStatus(401);
        }
    }

    public function test_trust_proxies_and_forwarded_https_protect_domain_while_ignoring_untrusted_spoofing(): void
    {
        Route::middleware('web')->get('/_test/proxy-https-probe', static function (Request $request) {
            return response()->json([
                'ip' => $request->ip(),
                'is_secure' => $request->isSecure(),
                'scheme' => $request->getScheme(),
                'generated_url' => url('/dokter'),
            ]);
        });

        // 1. Default (TRUSTED_PROXIES null): header spoofed diabaikan.
        config([
            'trustedproxy.proxies' => null,
            'trustedproxy.force_https' => false,
        ]);

        $this->flushHeaders()
            ->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
            ->get('http://wipsite.rs-elisabeth.com/_test/proxy-https-probe', [
                'Host' => 'wipsite.rs-elisabeth.com',
                'X-Forwarded-For' => '203.0.113.99',
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Scheme' => 'https',
            ])
            ->assertOk()
            ->assertExactJson([
                'ip' => '10.20.30.40',
                'is_secure' => false,
                'scheme' => 'http',
                'generated_url' => 'http://wipsite.rs-elisabeth.com/dokter',
            ]);

        // 2. Proxy CIDR terpercaya + X-Forwarded-Scheme: https -> IP klien & HTTPS dihormati.
        config([
            'trustedproxy.proxies' => '10.20.30.0/24',
            'trustedproxy.force_https' => false,
        ]);

        $this->flushHeaders()
            ->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
            ->get('http://wipsite.rs-elisabeth.com/_test/proxy-https-probe', [
                'Host' => 'wipsite.rs-elisabeth.com',
                'X-Forwarded-For' => '203.0.113.99',
                'X-Forwarded-Proto' => 'http',
                'X-Forwarded-Scheme' => 'https',
            ])
            ->assertOk()
            ->assertExactJson([
                'ip' => '203.0.113.99',
                'is_secure' => true,
                'scheme' => 'https',
                'generated_url' => 'https://wipsite.rs-elisabeth.com/dokter',
            ]);

        // 3. APP_FORCE_HTTPS=true menegakkan HTTPS pada domain publik sambil membiarkan localhost tetap HTTP.
        config([
            'app.url' => 'https://wipsite.rs-elisabeth.com',
            'trustedproxy.force_https' => true,
        ]);

        $this->flushHeaders()
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
            ->get('http://wipsite.rs-elisabeth.com/_test/proxy-https-probe', [
                'Host' => 'wipsite.rs-elisabeth.com',
            ])
            ->assertOk()
            ->assertExactJson([
                'ip' => '198.51.100.7',
                'is_secure' => true,
                'scheme' => 'https',
                'generated_url' => 'https://wipsite.rs-elisabeth.com/dokter',
            ]);

        $this->flushHeaders()
            ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('http://localhost/_test/proxy-https-probe')
            ->assertOk()
            ->assertExactJson([
                'ip' => '127.0.0.1',
                'is_secure' => false,
                'scheme' => 'http',
                'generated_url' => 'http://localhost/dokter',
            ]);
    }

    public function test_staging_noindex_mode_controls_robots_txt_headers_and_meta_tag(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/site-themes/active*' => Http::response(['data' => null], 200),
        ]);

        // Mode WIP / staging: APP_NOINDEX=true memblokir seluruh crawler & menyematkan X-Robots-Tag + meta robots.
        config(['app.noindex' => true]);

        $robotsStaging = $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertSame("User-agent: *\nDisallow: /\n", $robotsStaging->getContent());

        $this->get('/tentang-kami')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        // Mode Go-Live final: APP_NOINDEX=false membuka halaman publik sambil tetap memblokir route privat.
        config(['app.noindex' => false]);

        $robotsProd = $this->get('/robots.txt')
            ->assertOk()
            ->assertHeaderMissing('X-Robots-Tag');

        $content = (string) $robotsProd->getContent();
        $this->assertStringContainsString('User-agent: *', $content);
        $this->assertStringContainsString('Disallow: /forms/', $content);
        $this->assertStringContainsString('Disallow: /preview', $content);
        $this->assertStringContainsString('Disallow: /kuesioner/', $content);
        $this->assertStringContainsString('Disallow: /kuisioner/', $content);
        $this->assertStringContainsString('Disallow: /api/', $content);
        $this->assertStringContainsString('Disallow: /lang/', $content);
        $this->assertStringContainsString('Sitemap: ', $content);

        $this->get('/tentang-kami')
            ->assertOk()
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertDontSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_dynamic_sitemap_returns_valid_xml_with_cms_slugs_and_excludes_private_routes(): void
    {
        config(['app.noindex' => false]);

        Http::fake([
            'http://cms.local.test/api/v1/room-facilities*' => Http::response([
                'data' => [
                    ['slug' => 'vip-anggrek', 'updated_at' => '2026-12-20T08:00:00+07:00'],
                ],
            ], 200),
            'http://cms.local.test/api/v1/promotions*' => Http::response([
                'data' => [
                    ['slug' => 'paket-mcu-jantung', 'updated_at' => '2026-12-21T08:00:00+07:00'],
                ],
            ], 200),
            'http://cms.local.test/api/v1/articles*' => Http::response([
                'data' => [
                    ['slug' => 'tips-kesehatan-jantung', 'published_at' => '2026-12-22T08:00:00+07:00'],
                ],
            ], 200),
            'http://cms.local.test/api/v1/news*' => Http::response([
                'data' => [
                    ['slug' => 'peresmian-layanan-baru', 'published_at' => '2026-12-22T09:00:00+07:00'],
                ],
            ], 200),
            'http://cms.local.test/api/v1/online-libraries*' => Http::response([
                'data' => [
                    ['slug' => 'panduan-pasien-rawat-inap', 'updated_at' => '2026-12-22T10:00:00+07:00'],
                ],
            ], 200),
        ]);

        $response = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xmlString = (string) $response->getContent();
        $xml = simplexml_load_string($xmlString);
        $this->assertNotFalse($xml, 'Sitemap must be well-formed XML.');

        $locs = [];
        foreach ($xml->url as $urlNode) {
            $locs[] = (string) $urlNode->loc;
        }

        $joined = implode("\n", $locs);
        $this->assertStringContainsString('/tentang-kami', $joined);
        $this->assertStringContainsString('/dokter', $joined);
        $this->assertStringContainsString('/ruang-perawatan/vip-anggrek', $joined);
        $this->assertStringContainsString('/promotions/paket-mcu-jantung', $joined);
        $this->assertStringContainsString('/articles/tips-kesehatan-jantung', $joined);
        $this->assertStringContainsString('/news/peresmian-layanan-baru', $joined);
        $this->assertStringContainsString('/perpustakaan-online/panduan-pasien-rawat-inap', $joined);

        $this->assertStringNotContainsString('/forms/', $joined);
        $this->assertStringNotContainsString('/preview', $joined);
        $this->assertStringNotContainsString('/kuesioner', $joined);
        $this->assertStringNotContainsString('/kuisioner', $joined);
        $this->assertStringNotContainsString('/api/', $joined);
    }

    public function test_glossary_popularity_service_uses_mysql_and_postgres_compatible_upsert_syntax(): void
    {
        $service = app(GlossaryPopularityService::class);

        // 1. Uji eksekusi nyata pada koneksi SQLite (ON CONFLICT) menaikkan counter secara atomik.
        $service->incrementDailyStat('diabetes-mellitus', 'search_clicks', '2026-12-24');
        $service->incrementDailyStat('diabetes-mellitus', 'search_clicks', '2026-12-24');

        $this->assertDatabaseHas('glossary_term_daily_stats', [
            'slug' => 'diabetes-mellitus',
            'stat_date' => '2026-12-24',
            'search_clicks' => 2,
        ]);

        // 2. Uji pemilihan dialek SQL untuk MySQL, MariaDB, dan PostgreSQL tanpa mengganggu transaksi SQLite.
        $cases = [
            'mysql' => 'ON DUPLICATE KEY UPDATE',
            'mariadb' => 'ON DUPLICATE KEY UPDATE',
            'pgsql' => 'ON CONFLICT (slug, stat_date) DO UPDATE SET',
        ];

        $originalConnection = DB::getDefaultConnection();

        foreach ($cases as $driverName => $expectedClause) {
            $capturedSql = '';
            $connName = 'test_driver_'.$driverName;

            $stubConnection = new class($driverName, $capturedSql) extends Connection
            {
                public function __construct(
                    private readonly string $fakeDriver,
                    private string &$sqlSink,
                ) {
                    parent::__construct(static fn (): null => null);
                }

                public function getDriverName(): string
                {
                    return $this->fakeDriver;
                }

                public function statement($query, $bindings = []): bool
                {
                    $this->sqlSink = (string) $query;

                    return true;
                }
            };

            config(["database.connections.{$connName}" => ['driver' => $connName]]);
            DB::extend($connName, static fn (): Connection => $stubConnection);
            DB::setDefaultConnection($connName);

            try {
                $service->incrementDailyStat('hipertensi', 'directory_views', '2026-12-24');
            } finally {
                DB::setDefaultConnection($originalConnection);
                DB::purge($connName);
            }

            $this->assertStringContainsString(
                $expectedClause,
                $capturedSql,
                "Driver {$driverName} must execute SQL containing {$expectedClause}."
            );
        }
    }

    public function test_destructive_database_commands_can_be_prohibited(): void
    {
        $this->assertFalse((bool) config('database.prohibit_destructive'));

        DB::prohibitDestructiveCommands(true);

        try {
            $exitCode = Artisan::call('db:wipe', ['--force' => true]);
            $output = Artisan::output();

            $this->assertSame(1, $exitCode);
            $this->assertStringContainsString('prohibited', strtolower($output));
        } finally {
            DB::prohibitDestructiveCommands(false);
        }
    }

    public function test_public_pages_serve_self_hosted_assets_without_external_cdn_links(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/site-themes/active*' => Http::response(['data' => null], 200),
        ]);

        foreach (['/tentang-kami', '/kritik-dan-saran', '/kuesioner'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertDontSee('cdn.jsdelivr.net', false)
                ->assertDontSee('cdnjs.cloudflare.com', false)
                ->assertDontSee('kit.fontawesome.com', false);
        }
    }

    #[DataProvider('pagesLinkingToRegOnline')]
    public function test_registration_links_follow_the_configured_regonline_address(string $uri): void
    {
        config(['services.regonline.base_url' => 'https://regonline.example.test']);
        Http::fake(['http://cms.local.test/*' => Http::response(['data' => []], 200)]);

        $this->get($uri)
            ->assertOk()
            ->assertSee('href="https://regonline.example.test"', false)
            ->assertDontSee('regonline.rs-elisabeth.com', false);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function pagesLinkingToRegOnline(): array
    {
        return [
            'beranda' => ['/'],
            'promo' => ['/promotions'],
            'fasilitas' => ['/fasilitas'],
            'ruang perawatan' => ['/ruang-perawatan'],
        ];
    }

    public function test_trusted_proxy_ignores_x_forwarded_port_for_urls_and_paginator(): void
    {
        Route::middleware('web')->get('/_test/port-probe', static function () {
            return response()->json([
                'generated_url' => url('/dokter'),
                'paginator_path' => Paginator::resolveCurrentPath(),
            ]);
        });

        config([
            'trustedproxy.proxies' => '10.20.30.0/24',
            'trustedproxy.force_https' => false,
        ]);

        $this->flushHeaders()
            ->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
            ->get('http://wipsite.rs-elisabeth.com/_test/port-probe', [
                'Host' => 'wipsite.rs-elisabeth.com',
                'X-Forwarded-Host' => 'wipsite.rs-elisabeth.com',
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Port' => '2301',
            ])
            ->assertOk()
            ->assertExactJson([
                'generated_url' => 'https://wipsite.rs-elisabeth.com/dokter',
                'paginator_path' => 'https://wipsite.rs-elisabeth.com/_test/port-probe',
            ]);
    }

    public function test_cms_api_service_sends_lang_query_and_optional_gateway_header_when_configured(): void
    {
        app()->setLocale('en');

        Http::fake([
            'http://cms.local.test/api/v1/articles*' => Http::response(['data' => []], 200),
            'http://cms.local.test/api/v1/news*' => Http::response(['data' => []], 200),
            'http://cms.local.test/api/v1/promotions*' => Http::response(['data' => []], 200),
            'http://cms.local.test/api/v1/banner-promotions*' => Http::response(['data' => []], 200),
            'http://cms.local.test/api/v1/facilities*' => Http::response(['data' => []], 200),
            'http://cms.local.test/api/v1/lead-topics*' => Http::response(['data' => []], 200),
            'http://cms.local.test/api/v1/feedbacks' => Http::response([
                'success' => true,
                'ticket_number' => 'FB-2026-0001',
            ], 201),
            'http://cms.local.test/api/v1/forms/tok-123/uploads' => Http::response([
                'success' => true,
                'data' => [
                    'upload_token' => 'upl-123',
                    'original_name' => 'doc.pdf',
                    'size_bytes' => 1024,
                    'mime_type' => 'application/pdf',
                ],
            ], 201),
        ]);

        config([
            'cms_api.gateway_header_name' => 'X-Gateway-Key',
            'cms_api.gateway_header_value' => 'gw-secret-123',
        ]);

        $service = new CmsApiService;
        $service->warmHomeCache();
        Cache::flush();
        $service->getNews();
        $service->getLeadTopics('en');
        $service->submitFeedback(['message' => 'Test feedback']);
        $service->uploadDynamicFormFile('tok-123', 'lampiran', UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'));

        $expectedGetPaths = [
            '/api/v1/articles',
            '/api/v1/news',
            '/api/v1/promotions',
            '/api/v1/banner-promotions',
            '/api/v1/facilities',
            '/api/v1/lead-topics',
        ];

        foreach ($expectedGetPaths as $path) {
            Http::assertSent(static function (ClientRequest $request) use ($path): bool {
                $urlPath = (string) parse_url($request->url(), PHP_URL_PATH);
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

                return $urlPath === $path
                    && ($query['lang'] ?? null) === 'en'
                    && $request->hasHeader('X-Gateway-Key', 'gw-secret-123')
                    && $request->hasHeader('X-Cons-ID')
                    && $request->hasHeader('X-Signature');
            });
        }

        Http::assertSent(static function (ClientRequest $request): bool {
            return $request->method() === 'POST'
                && (string) parse_url($request->url(), PHP_URL_PATH) === '/api/v1/feedbacks'
                && $request->hasHeader('X-Gateway-Key', 'gw-secret-123')
                && $request->hasHeader('X-Signature');
        });

        Http::assertSent(static function (ClientRequest $request): bool {
            return $request->method() === 'POST'
                && (string) parse_url($request->url(), PHP_URL_PATH) === '/api/v1/forms/tok-123/uploads'
                && $request->hasHeader('X-Gateway-Key', 'gw-secret-123')
                && $request->hasHeader('X-Content-SHA256')
                && $request->hasHeader('X-Signature');
        });

        // Saat header gateway kosong, header tidak dikirim.
        Http::fake([
            'http://cms.local.test/api/v1/news*' => Http::response(['data' => []], 200),
        ]);
        Cache::flush();
        config([
            'cms_api.gateway_header_name' => '',
            'cms_api.gateway_header_value' => '',
        ]);

        $plainService = new CmsApiService;
        $plainService->getNews();

        $recorded = Http::recorded()->last();
        $this->assertNotNull($recorded);
        $this->assertFalse($recorded[0]->hasHeader('X-Gateway-Key'));
    }

    public function test_cms_api_service_strips_trailing_slash_from_gateway_base_url(): void
    {
        config(['cms_api.base_url' => 'https://geni.rs-elisabeth.com/cms/api/v1/']);
        Cache::flush();

        Http::fake([
            'https://geni.rs-elisabeth.com/cms/api/v1/news*' => Http::response(['data' => []], 200),
        ]);

        $service = new CmsApiService;
        $service->getNews();

        Http::assertSent(static function (ClientRequest $request): bool {
            return (string) parse_url($request->url(), PHP_URL_HOST) === 'geni.rs-elisabeth.com'
                && (string) parse_url($request->url(), PHP_URL_PATH) === '/cms/api/v1/news'
                && $request->hasHeader('X-Cons-ID')
                && $request->hasHeader('X-Timestamp')
                && $request->hasHeader('X-Signature');
        });
    }

    public function test_cms_api_service_supports_both_headers_and_authorization_auth_transports(): void
    {
        config([
            'cms_api.base_url' => 'https://geni.rs-elisabeth.com/cms/api/v1',
            'cms_api.cons_id' => 'WEB-TEST',
            'cms_api.secret_key' => 'secret-test',
        ]);

        Http::fake([
            'https://geni.rs-elisabeth.com/cms/api/v1/news*' => Http::response(['data' => []], 200),
            'https://geni.rs-elisabeth.com/cms/api/v1/forms/tok-123/uploads' => Http::response([
                'success' => true,
                'data' => [
                    'upload_token' => 'upl-auth-123',
                    'original_name' => 'doc.pdf',
                    'size_bytes' => 1024,
                    'mime_type' => 'application/pdf',
                ],
            ], 201),
        ]);

        // 1. Default mode: both (X-* dan Authorization: CmsHmac).
        config(['cms_api.auth_transport' => 'both']);
        Cache::flush();
        (new CmsApiService)->getNews();
        $bothGet = Http::recorded()->last()[0];
        $this->assertTrue($bothGet->hasHeader('X-Cons-ID', 'WEB-TEST'));
        $this->assertTrue($bothGet->hasHeader('X-Timestamp'));
        $this->assertTrue($bothGet->hasHeader('X-Signature'));
        $this->assertStringStartsWith('CmsHmac cons_id=WEB-TEST, timestamp=', (string) $bothGet->header('Authorization')[0]);

        (new CmsApiService)->uploadDynamicFormFile('tok-123', 'lampiran', UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'));
        $bothUpload = Http::recorded()->last()[0];
        $this->assertTrue($bothUpload->hasHeader('X-Content-SHA256'));
        $this->assertStringContainsString(', sha256='.$bothUpload->header('X-Content-SHA256')[0], (string) $bothUpload->header('Authorization')[0]);

        // 2. Mode headers: hanya X-*, tanpa Authorization.
        config(['cms_api.auth_transport' => 'headers']);
        Cache::flush();
        (new CmsApiService)->getNews();
        $headersOnly = Http::recorded()->last()[0];
        $this->assertTrue($headersOnly->hasHeader('X-Cons-ID', 'WEB-TEST'));
        $this->assertTrue($headersOnly->hasHeader('X-Signature'));
        $this->assertFalse($headersOnly->hasHeader('Authorization'));

        // 3. Mode authorization: hanya Authorization: CmsHmac (tanpa header X-*).
        config(['cms_api.auth_transport' => 'authorization']);
        Cache::flush();
        (new CmsApiService)->getNews();
        $authOnlyGet = Http::recorded()->last()[0];
        $this->assertFalse($authOnlyGet->hasHeader('X-Cons-ID'));
        $this->assertFalse($authOnlyGet->hasHeader('X-Timestamp'));
        $this->assertFalse($authOnlyGet->hasHeader('X-Signature'));
        $this->assertStringStartsWith('CmsHmac cons_id=WEB-TEST, timestamp=', (string) $authOnlyGet->header('Authorization')[0]);

        (new CmsApiService)->uploadDynamicFormFile('tok-123', 'lampiran', UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'));
        $authOnlyUpload = Http::recorded()->last()[0];
        $this->assertFalse($authOnlyUpload->hasHeader('X-Cons-ID'));
        $this->assertFalse($authOnlyUpload->hasHeader('X-Timestamp'));
        $this->assertFalse($authOnlyUpload->hasHeader('X-Signature'));
        $this->assertFalse($authOnlyUpload->hasHeader('X-Content-SHA256'));
        $this->assertMatchesRegularExpression('/^CmsHmac cons_id=WEB-TEST, timestamp=\d+, signature=.+, sha256=[a-f0-9]{64}$/', (string) $authOnlyUpload->header('Authorization')[0]);
    }
}

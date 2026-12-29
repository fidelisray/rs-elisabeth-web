<?php

namespace Tests\Unit;

use App\Services\CmsApiService;
use App\Services\RegOnlinePoliReferenceService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegOnlinePoliReferenceServiceTest extends TestCase
{
    protected string $snapshotPath = '';

    protected string $importSourcePath = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->snapshotPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'regonline_poli_snapshot_'.uniqid('', true).'.json';
        $this->importSourcePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'regonline_poli_import_'.uniqid('', true).'.json';

        config([
            'cache.default' => 'array',
            'cms_api.base_url' => '',
            'cms_api.cons_id' => 'TEST-READER',
            'cms_api.secret_key' => 'test-secret',
            'services.regonline.poli_cache_ttl' => 300,
            'services.regonline.poli_snapshot_path' => $this->snapshotPath,
        ]);

        Cache::flush();
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        foreach ([$this->snapshotPath, $this->importSourcePath] as $path) {
            if ($path !== '' && is_file($path)) {
                @unlink($path);
            }
        }

        parent::tearDown();
    }

    public function test_get_poli_references_returns_cached_list_and_active_codes_derive_only_active(): void
    {
        $cachedReferences = [
            ['code' => 'PL-02', 'name' => 'KLINIK BEDAH', 'is_active' => true],
            ['code' => 'PL-27', 'name' => 'KLINIK UMUM', 'is_active' => false],
            ['code' => 'PL-31', 'name' => 'KLINIK ELISABETH BEDAH', 'is_active' => true],
        ];

        Cache::put(RegOnlinePoliReferenceService::LIST_CACHE_KEY, $cachedReferences, 300);

        $service = new RegOnlinePoliReferenceService;

        $this->assertSame($cachedReferences, $service->getPoliReferences());
        $this->assertSame(['PL-02', 'PL-31'], $service->getActivePoliCodes());
    }

    public function test_get_poli_references_fetches_from_cms_api_and_writes_local_snapshot_atomically(): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);

        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::response([
                'data' => [
                    ['code' => 'PL-31', 'name' => 'KLINIK ELISABETH BEDAH', 'is_active' => true],
                    ['code' => 'PL-27', 'name' => 'KLINIK UMUM', 'is_active' => false],
                    ['code' => 'PL-02', 'name' => 'KLINIK BEDAH', 'is_active' => true],
                ],
            ], 200),
        ]);

        $service = new RegOnlinePoliReferenceService(app(CmsApiService::class));
        $references = $service->getPoliReferences(true);

        $expected = [
            ['code' => 'PL-02', 'name' => 'KLINIK BEDAH', 'is_active' => true],
            ['code' => 'PL-31', 'name' => 'KLINIK ELISABETH BEDAH', 'is_active' => true],
            ['code' => 'PL-27', 'name' => 'KLINIK UMUM', 'is_active' => false],
        ];

        $this->assertSame($expected, $references);
        $this->assertSame(['PL-02', 'PL-31'], $service->getActivePoliCodes());
        $this->assertFalse($service->lastFetchFailed());
        $this->assertFileExists($this->snapshotPath);

        $snapshot = json_decode((string) file_get_contents($this->snapshotPath), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('cms_api', $snapshot['source']);
        $this->assertSame($expected, $snapshot['items']);
    }

    public function test_get_poli_references_falls_back_to_permanent_cache_when_cms_unconfigured(): void
    {
        $fallbackReferences = [
            ['code' => 'PL-22', 'name' => 'KLINIK TELEKONSULTASI', 'is_active' => true],
            ['code' => 'PM-03', 'name' => 'INSTALASI RADIOLOGI', 'is_active' => false],
        ];

        Cache::forever(RegOnlinePoliReferenceService::LIST_FALLBACK_CACHE_KEY, $fallbackReferences);

        $service = new RegOnlinePoliReferenceService;

        $this->assertSame($fallbackReferences, $service->getPoliReferences());
        $this->assertSame(['PL-22'], $service->getActivePoliCodes());
    }

    public function test_get_active_poli_codes_falls_back_to_legacy_code_cache_when_list_cache_missing(): void
    {
        Cache::forever(RegOnlinePoliReferenceService::FALLBACK_CACHE_KEY, ['PL-01', 'PL-31']);

        $service = new RegOnlinePoliReferenceService;

        $this->assertNull($service->getPoliReferences());
        $this->assertSame(['PL-01', 'PL-31'], $service->getActivePoliCodes());
    }

    public function test_get_poli_references_returns_null_and_logs_warning_once_when_unconfigured_and_no_fallback(): void
    {
        Log::spy();

        $service = new RegOnlinePoliReferenceService;

        $this->assertNull($service->getPoliReferences());
        $this->assertNull($service->getActivePoliCodes());
        $this->assertTrue($service->lastFetchFailed());

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_get_poli_references_recovers_from_local_snapshot_after_cache_flush(): void
    {
        $service = new RegOnlinePoliReferenceService;
        $summary = $service->importSnapshot([
            ['kode_poli' => 'PL-31', 'nama_poli' => 'KLINIK ELISABETH BEDAH', 'isActive' => 'y'],
            ['kode_poli' => 'PL-27', 'nama_poli' => 'KLINIK UMUM', 'isActive' => 'n'],
            ['kode_poli' => 'PL-02', 'nama_poli' => 'KLINIK BEDAH', 'isActive' => 'y'],
        ]);

        $this->assertSame(3, $summary['total']);
        $this->assertSame(2, $summary['active']);
        $this->assertSame(1, $summary['inactive']);
        $this->assertFileExists($this->snapshotPath);

        Cache::flush();

        $freshService = new RegOnlinePoliReferenceService;
        $references = $freshService->getPoliReferences();
        $activeCodes = $freshService->getActivePoliCodes();

        $this->assertSame([
            ['code' => 'PL-02', 'name' => 'KLINIK BEDAH', 'is_active' => true],
            ['code' => 'PL-31', 'name' => 'KLINIK ELISABETH BEDAH', 'is_active' => true],
            ['code' => 'PL-27', 'name' => 'KLINIK UMUM', 'is_active' => false],
        ], $references);
        $this->assertSame(['PL-02', 'PL-31'], $activeCodes);
        $this->assertTrue(Cache::has(RegOnlinePoliReferenceService::LIST_CACHE_KEY));
        $this->assertTrue(Cache::has(RegOnlinePoliReferenceService::CACHE_KEY));
    }

    public function test_get_poli_references_recovers_from_fallback_when_cms_api_returns_error(): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);

        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::response([], 503),
        ]);

        $fallbackReferences = [
            ['code' => 'PL-31', 'name' => 'KLINIK ELISABETH BEDAH', 'is_active' => true],
            ['code' => 'PL-27', 'name' => 'KLINIK UMUM', 'is_active' => false],
        ];
        Cache::forever(RegOnlinePoliReferenceService::LIST_FALLBACK_CACHE_KEY, $fallbackReferences);

        $service = new RegOnlinePoliReferenceService(app(CmsApiService::class));

        $this->assertSame($fallbackReferences, $service->getPoliReferences(true));
        $this->assertSame(['PL-31'], $service->getActivePoliCodes());
    }

    public function test_get_active_poli_codes_does_not_retry_failing_cms_twice_in_same_request(): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);

        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::response([], 500),
        ]);

        Log::spy();

        $service = new RegOnlinePoliReferenceService(app(CmsApiService::class));

        $this->assertNull($service->getPoliReferences());
        $this->assertNull($service->getActivePoliCodes());

        Http::assertSentCount(1);
    }

    public function test_force_refresh_active_poli_codes_derives_from_fallback_instead_of_stale_active_cache(): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);

        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::response([], 503),
        ]);

        Cache::put(RegOnlinePoliReferenceService::CACHE_KEY, ['OLD-99'], 300);
        Cache::forever(RegOnlinePoliReferenceService::LIST_FALLBACK_CACHE_KEY, [
            ['code' => 'PL-31', 'name' => 'KLINIK ELISABETH BEDAH', 'is_active' => true],
            ['code' => 'PL-27', 'name' => 'KLINIK UMUM', 'is_active' => false],
        ]);

        $service = new RegOnlinePoliReferenceService(app(CmsApiService::class));

        $this->assertSame(['PL-31'], $service->getActivePoliCodes(true));
    }

    public function test_sync_poli_ref_command_fetches_from_cms_api(): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);

        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::response([
                'data' => [
                    ['code' => 'PL-02', 'name' => 'KLINIK BEDAH', 'is_active' => true],
                    ['code' => 'PL-11', 'name' => 'KLINIK NYERI', 'is_active' => false],
                ],
            ], 200),
        ]);

        $this->artisan('dokter:sync-poli-ref')
            ->expectsOutputToContain('Sinkronisasi selesai: 2 poli (1 aktif, 1 non-aktif).')
            ->assertExitCode(0);

        $this->assertFileExists($this->snapshotPath);
        $this->assertSame(['PL-02'], Cache::get(RegOnlinePoliReferenceService::CACHE_KEY));
    }

    public function test_sync_poli_ref_command_imports_snapshot_and_reports_status(): void
    {
        file_put_contents($this->importSourcePath, json_encode([
            'items' => [
                ['code' => 'PL-02', 'name' => 'KLINIK BEDAH', 'is_active' => true],
                ['code' => 'PL-11', 'name' => 'KLINIK NYERI', 'is_active' => false],
            ],
        ], JSON_THROW_ON_ERROR));

        $this->artisan('dokter:sync-poli-ref', ['--import' => $this->importSourcePath])
            ->expectsOutputToContain('Impor selesai: 2 poli (1 aktif, 1 non-aktif).')
            ->assertExitCode(0);

        $this->assertFileExists($this->snapshotPath);
        $this->assertSame(['PL-02'], Cache::get(RegOnlinePoliReferenceService::CACHE_KEY));

        $this->artisan('dokter:sync-poli-ref', ['--status' => true])
            ->expectsOutputToContain('CMS API (/cms/api/v1/poli-references)')
            ->expectsOutputToContain('2 poli (1 aktif)')
            ->assertExitCode(0);
    }

    public function test_sync_poli_ref_command_fails_cleanly_for_missing_import_file(): void
    {
        $missingPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'missing_poli_snapshot_'.uniqid('', true).'.json';

        $this->artisan('dokter:sync-poli-ref', ['--import' => $missingPath])
            ->expectsOutputToContain('Berkas snapshot tidak ditemukan')
            ->assertExitCode(1);
    }

    /**
     * @return array<string, array{0: int}>
     */
    public static function cmsFailureStatuses(): array
    {
        return [
            'gateway tidak menjawab' => [503],
            'kredensial ditolak' => [401],
            'endpoint belum tersedia' => [404],
        ];
    }

    #[DataProvider('cmsFailureStatuses')]
    public function test_sync_command_fails_during_a_cms_outage_even_after_an_earlier_success(int $status): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);
        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::sequence()
                ->push($this->cmsPayload(), 200)
                ->whenEmpty(Http::response([], $status)),
        ]);
        $this->artisan('dokter:sync-poli-ref')->assertExitCode(0);

        $this->artisan('dokter:sync-poli-ref')
            ->expectsOutputToContain('Sinkronisasi gagal')
            ->assertExitCode(1);

        $this->assertSame($this->cmsPayload()['data'], app(RegOnlinePoliReferenceService::class)->getPoliReferences());
    }

    public function test_open_circuit_serves_the_last_references_but_still_reports_a_failed_fetch(): void
    {
        config([
            'cms_api.base_url' => 'https://cms.invalid/cms/api/v1',
            'cms_api.circuit_breaker.failure_threshold' => 3,
        ]);
        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::sequence()
                ->push($this->cmsPayload(), 200)
                ->whenEmpty(Http::response([], 503)),
        ]);
        foreach (range(1, 4) as $ignored) {
            app(RegOnlinePoliReferenceService::class)->getPoliReferences(true);
        }
        $service = app(RegOnlinePoliReferenceService::class);

        $references = $service->getPoliReferences(true);

        $this->assertTrue(app(CmsApiService::class)->isCircuitOpen());
        $this->assertSame($this->cmsPayload()['data'], $references);
        $this->assertTrue($service->lastFetchFailed());
        Http::assertSentCount(4);
    }

    public function test_emergency_import_is_not_overwritten_while_the_cms_is_down(): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);
        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::sequence()
                ->push($this->cmsPayload(), 200)
                ->whenEmpty(Http::response([], 503)),
        ]);
        $imported = [['code' => 'PL-02', 'name' => 'KLINIK BEDAH', 'is_active' => false]];
        app(RegOnlinePoliReferenceService::class)->getPoliReferences(true);
        app(RegOnlinePoliReferenceService::class)->importSnapshot($imported);

        $this->travel(11)->minutes();
        $references = app(RegOnlinePoliReferenceService::class)->getPoliReferences();

        $this->assertSame($imported, $references);
        $this->assertSame($imported, $this->snapshotItems());
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function incompleteCmsPayloads(): array
    {
        $complete = ['code' => 'PL-02', 'name' => 'KLINIK BEDAH', 'is_active' => true];

        return [
            'baris bukan array' => [['data' => [$complete, 'rusak'], 'meta' => ['total' => 2]]],
            'baris tanpa nama' => [['data' => [$complete, ['code' => 'PL-11', 'name' => '', 'is_active' => true]], 'meta' => ['total' => 2]]],
            'kode poli duplikat' => [['data' => [$complete, $complete], 'meta' => ['total' => 2]]],
            'status aktif bukan boolean' => [['data' => [$complete, ['code' => 'PL-11', 'name' => 'KLINIK NYERI', 'is_active' => 'n']], 'meta' => ['total' => 2]]],
            'baris kurang dari total' => [['data' => [$complete], 'meta' => ['total' => 2]]],
            'daftar kosong' => [['data' => [], 'meta' => ['total' => 0]]],
            'tidak ada poli aktif' => [['data' => [['is_active' => false] + $complete], 'meta' => ['total' => 1]]],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('incompleteCmsPayloads')]
    public function test_incomplete_cms_response_never_replaces_the_stored_references(array $payload): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);
        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::sequence()
                ->push($this->cmsPayload(), 200)
                ->push($payload, 200),
        ]);
        app(RegOnlinePoliReferenceService::class)->getPoliReferences(true);
        $service = app(RegOnlinePoliReferenceService::class);

        $references = $service->getPoliReferences(true);

        $this->assertTrue($service->lastFetchFailed());
        $this->assertSame($this->cmsPayload()['data'], $references);
        $this->assertSame($this->cmsPayload()['data'], $this->snapshotItems());
    }

    public function test_status_shows_the_last_successful_check_and_the_age_of_the_cms_mirror(): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);
        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::response($this->cmsPayload('2026-12-28T09:00:00+07:00'), 200),
        ]);
        $this->travelTo('2026-12-28 10:00:00');
        $this->artisan('dokter:sync-poli-ref')->assertExitCode(0);
        $this->travelTo('2026-12-28 11:00:00');
        $this->artisan('dokter:sync-poli-ref')->assertExitCode(0);

        $this->artisan('dokter:sync-poli-ref', ['--status' => true])
            ->expectsOutputToContain('2026-12-28T11:00:00')
            ->expectsOutputToContain('2026-12-28T09:00:00+07:00')
            ->assertExitCode(0);
    }

    public function test_sync_command_warns_when_the_cms_mirror_is_older_than_a_day(): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);
        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::response($this->cmsPayload('2026-12-27T08:59:00+07:00'), 200),
        ]);
        $this->travelTo(Carbon::parse('2026-12-28T09:00:00+07:00'));
        Log::spy();

        $this->artisan('dokter:sync-poli-ref')
            ->expectsOutputToContain('lebih dari 24 jam')
            ->assertExitCode(0);

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_sync_command_does_not_warn_when_the_cms_mirror_is_recent(): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);
        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::response($this->cmsPayload('2026-12-27T09:01:00+07:00'), 200),
        ]);
        $this->travelTo(Carbon::parse('2026-12-28T09:00:00+07:00'));
        Log::spy();

        $this->artisan('dokter:sync-poli-ref')
            ->doesntExpectOutputToContain('lebih dari 24 jam')
            ->assertExitCode(0);

        Log::shouldNotHaveReceived('warning');
    }

    public function test_poli_references_404_logs_warning_with_http_status(): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);
        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::response(['message' => 'Not Found'], 404),
        ]);
        Log::spy();

        $service = app(RegOnlinePoliReferenceService::class);
        $this->assertNull($service->getPoliReferences(true));
        $this->assertTrue($service->lastFetchFailed());

        Log::shouldHaveReceived('warning')
            ->with('CMS API - Data tidak diperoleh', ['path' => 'poli-references', 'status' => 404])
            ->once();
    }

    public function test_empty_or_invalid_synced_at_is_normalized_to_null_in_status_without_stale_warning(): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);
        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::sequence()
                ->push([
                    'data' => $this->cmsPayload()['data'],
                    'meta' => ['total' => 2, 'synced_at' => '   '],
                ], 200)
                ->push([
                    'data' => $this->cmsPayload()['data'],
                    'meta' => ['total' => 2, 'synced_at' => 'bukan-tanggal-valid'],
                ], 200),
        ]);
        Log::spy();

        foreach ([1, 2] as $ignored) {
            $this->artisan('dokter:sync-poli-ref')
                ->doesntExpectOutputToContain('lebih dari 24 jam')
                ->assertExitCode(0);

            $diagnostics = app(RegOnlinePoliReferenceService::class)->getDiagnostics();
            $this->assertNull($diagnostics['source_synced_at']);
            $this->assertFalse($diagnostics['source_is_stale']);

            $this->artisan('dokter:sync-poli-ref', ['--status' => true])
                ->expectsOutputToContain('Tidak diketahui')
                ->assertExitCode(0);
        }

        Log::shouldNotHaveReceived('warning');
    }

    public function test_status_shows_cms_source_when_provided_and_tolerates_missing_source(): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);
        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::sequence()
                ->push($this->cmsPayload('2026-12-28T09:00:00+07:00', 'manual_json_import'), 200)
                ->push($this->cmsPayload('2026-12-28T10:00:00+07:00'), 200),
        ]);

        $this->artisan('dokter:sync-poli-ref')->assertExitCode(0);
        $this->artisan('dokter:sync-poli-ref', ['--status' => true])
            ->expectsOutputToContain('CMS API')
            ->expectsOutputToContain('manual_json_import')
            ->assertExitCode(0);

        $this->artisan('dokter:sync-poli-ref')->assertExitCode(0);
        $this->assertNull(app(RegOnlinePoliReferenceService::class)->getDiagnostics()['cms_source']);
        $this->artisan('dokter:sync-poli-ref', ['--status' => true])
            ->expectsOutputToContain('Tidak diketahui')
            ->assertExitCode(0);
    }

    public function test_emergency_import_marks_active_source_and_clears_previous_cms_check_metadata_until_recovery(): void
    {
        config(['cms_api.base_url' => 'https://cms.invalid/cms/api/v1']);
        Http::fake([
            'https://cms.invalid/cms/api/v1/poli-references*' => Http::sequence()
                ->push($this->cmsPayload('2026-12-28T09:00:00+07:00', 'dbo.ref_poli_online'), 200)
                ->push($this->cmsPayload('2026-12-28T12:00:00+07:00', 'dbo.ref_poli_online'), 200),
        ]);

        $this->travelTo(Carbon::parse('2026-12-28T10:00:00+07:00'));
        $this->artisan('dokter:sync-poli-ref')->assertExitCode(0);

        file_put_contents($this->importSourcePath, json_encode([
            'items' => [
                ['code' => 'PL-02', 'name' => 'KLINIK BEDAH', 'is_active' => false],
            ],
        ], JSON_THROW_ON_ERROR));

        $this->travelTo(Carbon::parse('2026-12-28T10:15:00+07:00'));
        $this->artisan('dokter:sync-poli-ref', ['--import' => $this->importSourcePath])->assertExitCode(0);

        $this->artisan('dokter:sync-poli-ref', ['--status' => true])
            ->expectsOutputToContain('Impor Manual (2026-12-28T10:15:00')
            ->expectsOutputToContain('Belum pernah')
            ->doesntExpectOutputToContain('2026-12-28T09:00:00+07:00')
            ->doesntExpectOutputToContain('dbo.ref_poli_online')
            ->assertExitCode(0);

        $this->travelTo(Carbon::parse('2026-12-28T12:05:00+07:00'));
        $this->artisan('dokter:sync-poli-ref')->assertExitCode(0);

        $this->artisan('dokter:sync-poli-ref', ['--status' => true])
            ->expectsOutputToContain('dbo.ref_poli_online')
            ->expectsOutputToContain('2026-12-28T12:05:00')
            ->expectsOutputToContain('2026-12-28T12:00:00+07:00')
            ->doesntExpectOutputToContain('Impor Manual')
            ->assertExitCode(0);
    }

    /**
     * @return array{data: list<array{code: string, name: string, is_active: bool}>, meta: array{total: int, synced_at: string, source?: string}}
     */
    private function cmsPayload(string $syncedAt = '2026-12-28T09:00:00+07:00', ?string $source = null): array
    {
        $meta = ['total' => 2, 'synced_at' => $syncedAt];
        if ($source !== null) {
            $meta['source'] = $source;
        }

        return [
            'data' => [
                ['code' => 'PL-02', 'name' => 'KLINIK BEDAH', 'is_active' => true],
                ['code' => 'PL-11', 'name' => 'KLINIK NYERI', 'is_active' => false],
            ],
            'meta' => $meta,
        ];
    }

    /**
     * @return array<int, array{code: string, name: string, is_active: bool}>
     */
    private function snapshotItems(): array
    {
        return json_decode((string) file_get_contents($this->snapshotPath), true, 512, JSON_THROW_ON_ERROR)['items'];
    }
}

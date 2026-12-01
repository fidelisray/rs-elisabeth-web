<?php

namespace Tests\Unit;

use App\Services\RegOnlinePoliReferenceService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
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
            'services.regonline.poli_db_connection' => 'sqlsrv',
            'services.regonline.poli_cache_ttl' => 300,
            'services.regonline.poli_snapshot_path' => $this->snapshotPath,
            'database.connections.sqlsrv.host' => '',
            'database.connections.sqlsrv.database' => '',
        ]);

        Cache::flush();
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

    public function test_get_poli_references_falls_back_to_permanent_cache_when_sql_server_unconfigured(): void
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

        // Simulasi cache:clear dan migrate:fresh --force pada database lokal.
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

    public function test_get_poli_references_recovers_from_fallback_when_db_query_throws(): void
    {
        config([
            'services.regonline.poli_db_connection' => 'nonexistent_readonly_conn',
            'database.connections.nonexistent_readonly_conn' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'host' => '127.0.0.1',
            ],
        ]);

        $fallbackReferences = [
            ['code' => 'PL-31', 'name' => 'KLINIK ELISABETH BEDAH', 'is_active' => true],
            ['code' => 'PL-27', 'name' => 'KLINIK UMUM', 'is_active' => false],
        ];
        Cache::forever(RegOnlinePoliReferenceService::LIST_FALLBACK_CACHE_KEY, $fallbackReferences);

        $service = new RegOnlinePoliReferenceService;

        $this->assertSame($fallbackReferences, $service->getPoliReferences(true));
        $this->assertSame(['PL-31'], $service->getActivePoliCodes());
    }

    public function test_get_active_poli_codes_does_not_retry_failing_db_twice_in_same_request(): void
    {
        config([
            'services.regonline.poli_db_connection' => 'failing_readonly_conn',
            'database.connections.failing_readonly_conn' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'host' => '127.0.0.1',
            ],
        ]);

        Log::spy();

        $service = new RegOnlinePoliReferenceService;

        $this->assertNull($service->getPoliReferences());
        $this->assertNull($service->getActivePoliCodes());

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_force_refresh_active_poli_codes_derives_from_fallback_instead_of_stale_active_cache(): void
    {
        config([
            'services.regonline.poli_db_connection' => 'failing_readonly_conn',
            'database.connections.failing_readonly_conn' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'host' => '127.0.0.1',
            ],
        ]);

        Cache::put(RegOnlinePoliReferenceService::CACHE_KEY, ['OLD-99'], 300);
        Cache::forever(RegOnlinePoliReferenceService::LIST_FALLBACK_CACHE_KEY, [
            ['code' => 'PL-31', 'name' => 'KLINIK ELISABETH BEDAH', 'is_active' => true],
            ['code' => 'PL-27', 'name' => 'KLINIK UMUM', 'is_active' => false],
        ]);

        $service = new RegOnlinePoliReferenceService;

        $this->assertSame(['PL-31'], $service->getActivePoliCodes(true));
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
}

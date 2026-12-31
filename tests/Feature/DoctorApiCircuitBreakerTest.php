<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\DoctorApiService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DoctorApiCircuitBreakerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-12-19 10:00:00', 'Asia/Jakarta'));

        config([
            'cache.default' => 'array',
            'rsapi.enabled' => true,
            'rsapi.base_url' => 'http://simrs.test',
            'rsapi.medin_endpoint' => '/medin',
            'rsapi.medin_consid' => 'TEST-CONSID',
            'rsapi.medin_secretkey' => 'TEST-SECRET',
            'rsapi.timeout' => 2,
            'rsapi.circuit_breaker.failure_threshold' => 2,
            'rsapi.circuit_breaker.cooldown_seconds' => 60,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_circuit_opens_after_threshold_failures_and_short_circuits_subsequent_calls(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://simrs.test/*' => Http::response(['message' => 'Down'], 503),
        ]);

        $service = $this->app->make(DoctorApiService::class);

        // Kegagalan 1 dan 2 (masing-masing melakukan 2 HTTP attempt karena retry(2) -> 4 total).
        $this->assertSame([], $service->getDaftarSpesialisasi());
        $this->assertFalse($service->isCircuitOpen());

        $this->assertSame([], $service->getDaftarSpesialisasi());
        $this->assertTrue($service->isCircuitOpen());

        // Panggilan ke-3 dan ke-4 lintas endpoint langsung short-circuit tanpa 1 pun HTTP tambahan!
        $this->assertSame([], $service->getDaftarSpesialisasi());
        $this->assertSame([], $service->getDaftarUnits());
        $dokterRes = $service->getDokterBySpesialisasi('KSM-01');
        $this->assertFalse($dokterRes['Success'] ?? true);

        Http::assertSentCount(4);
    }

    public function test_open_circuit_serves_stale_fallback_without_http_call(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://simrs.test/*' => Http::response(['message' => 'Down'], 503),
        ]);

        Cache::forever('specialty_list_fallback', [
            ['Code' => 'KSM-01', 'Name' => 'Penyakit Dalam'],
        ]);

        $service = $this->app->make(DoctorApiService::class);

        // Buka circuit lewat endpoint lain (units) agar cache specialty_list_ tetap kosong.
        $service->getDaftarUnits();
        $service->getDaftarUnits();
        $this->assertTrue($service->isCircuitOpen());

        $fallbackResult = $service->getDaftarSpesialisasi();
        $this->assertCount(1, $fallbackResult);
        $this->assertSame('KSM-01', $fallbackResult[0]['Code']);

        // Hanya 2 panggilan gagal dari getDaftarUnits() (4 HTTP attempt karena retry(2)); 0 panggilan dari getDaftarSpesialisasi().
        Http::assertSentCount(4);
    }

    public function test_circuit_half_open_recovers_automatically_after_cooldown(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://simrs.test/medin/api/reference/master/lst_hsu' => Http::response(['message' => 'Down'], 503),
            'http://simrs.test/medin/api/reference/master/lst_spc' => Http::response([
                'Data' => json_encode([['Code' => 'KSM-02', 'Name' => 'Jantung']]),
            ], 200),
        ]);

        $service = $this->app->make(DoctorApiService::class);

        $service->getDaftarUnits();
        $service->getDaftarUnits();
        $this->assertTrue($service->isCircuitOpen());

        // Selama masa cooldown (30 detik), circuit tetap terbuka.
        Carbon::setTestNow(Carbon::now('Asia/Jakarta')->addSeconds(30));
        $this->assertTrue($service->isCircuitOpen());
        $this->assertSame([], $service->getDaftarSpesialisasi());

        // Setelah cooldown berakhir (61 detik total), probe otomatis berjalan & memulihkan circuit.
        Carbon::setTestNow(Carbon::now('Asia/Jakarta')->addSeconds(35));
        $this->assertFalse($service->isCircuitOpen());

        $recovered = $service->getDaftarSpesialisasi();
        $this->assertCount(1, $recovered);
        $this->assertFalse($service->isCircuitOpen());
    }

    public function test_force_refresh_bypasses_open_circuit_for_manual_cli_sync(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://simrs.test/medin/api/reference/master/lst_hsu' => Http::response(['message' => 'Down'], 503),
            'http://simrs.test/medin/api/reference/master/lst_spc' => Http::response([
                'Data' => json_encode([['Code' => 'KSM-03', 'Name' => 'Anak']]),
            ], 200),
        ]);

        $service = $this->app->make(DoctorApiService::class);

        $service->getDaftarUnits();
        $service->getDaftarUnits();
        $this->assertTrue($service->isCircuitOpen());

        // forceRefresh=true tetap menembus circuit terbuka untuk keperluan CLI manual.
        $fresh = $service->getDaftarSpesialisasi(forceRefresh: true);
        $this->assertCount(1, $fresh);
        $this->assertFalse($service->isCircuitOpen());
    }
}

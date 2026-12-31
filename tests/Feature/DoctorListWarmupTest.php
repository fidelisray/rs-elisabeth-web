<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\DoctorApiService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DoctorListWarmupTest extends TestCase
{
    private const SPECIALTIES = ['KSM-01', 'KSM-02', 'KSM-03', 'KSM-04'];

    /** @var list<string> */
    private array $failingSpecialties = [];

    private int $revision = 1;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Jakarta'));

        config([
            'cache.default' => 'array',
            'rsapi.enabled' => true,
            'rsapi.base_url' => 'http://simrs.test',
            'rsapi.medin_endpoint' => '/medin',
            'rsapi.fetch_delay_microseconds' => 0,
            'rsapi.blacklist_specialties' => [],
            'rsapi.cache_ttl.doctors_fresh' => 3600,
            'rsapi.cache_ttl.doctors_stale' => 86400,
            'rsapi.circuit_breaker.failure_threshold' => 2,
            'cms_api.base_url' => 'http://cms.local.test/api/v1',
            'thematic_ui.cms_enabled' => false,
        ]);

        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'cms.local.test')) {
                return Http::response(['data' => []], 200);
            }
            if (str_ends_with($request->url(), '/lst_spc')) {
                return Http::response(['Data' => json_encode(array_map(fn (string $code): array => ['Code' => $code, 'Name' => $code], self::SPECIALTIES))], 200);
            }

            $code = basename($request->url());
            if (in_array($code, $this->failingSpecialties, true)) {
                return Http::response(['message' => 'Down'], 503);
            }

            return Http::response(['Status' => 'OK', 'Data' => json_encode([
                'LeaveSchedule' => [],
                'ScheduleByDate' => [],
                'ScheduleRoutine' => [['ParamedicCode' => "DOC-{$code}", 'ParamedicName' => "dr. {$code} rev {$this->revision}", 'DayNumber' => 1]],
            ])], 200);
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_partially_failed_refresh_keeps_doctors_from_the_failed_specialties(): void
    {
        $this->warmUp();
        $this->revision = 2;
        $this->failingSpecialties = ['KSM-02', 'KSM-03', 'KSM-04'];

        $this->artisan('dokter:fetch-all', ['--force' => true])->assertSuccessful();

        $this->assertSame(
            ['dr. KSM-01 rev 2', 'dr. KSM-02 rev 1', 'dr. KSM-03 rev 1', 'dr. KSM-04 rev 1'],
            array_column($this->requestDoctors()->assertOk()->json(), 'ParamedicName')
        );
    }

    public function test_doctors_of_a_failed_specialty_are_dropped_once_their_schedule_is_a_day_old(): void
    {
        $this->warmUp();
        $this->failingSpecialties = ['KSM-04'];
        Carbon::setTestNow(Carbon::now()->addHours(25));

        $this->artisan('dokter:fetch-all', ['--force' => true])->assertSuccessful();

        $this->assertCount(3, $this->requestDoctors()->json());
    }

    public function test_totally_failed_refresh_reports_failure_and_keeps_the_previous_list(): void
    {
        $this->warmUp();
        $this->failingSpecialties = self::SPECIALTIES;

        $this->artisan('dokter:fetch-all', ['--force' => true])->assertFailed();

        $this->requestDoctors()->assertOk()->assertJsonCount(4);
    }

    public function test_forced_refresh_stops_calling_simrs_once_it_is_down(): void
    {
        $this->warmUp();
        $this->failingSpecialties = self::SPECIALTIES;

        $this->artisan('dokter:fetch-all', ['--force' => true])->assertFailed();

        $scheduleRequests = Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/list/specialty/'))->count() - 4;
        $this->assertSame(4, $scheduleRequests, 'Dua spesialisasi x dua percobaan, lalu berhenti.');
    }

    public function test_first_visitor_after_the_scheduled_warm_up_does_not_wait_for_simrs(): void
    {
        config(['rsapi.cache_ttl.dokter_by_speciality' => 60]);
        $this->warmUp();
        $sentByWarmUp = $this->simrsRequestCount();
        Carbon::setTestNow(Carbon::now()->addMinutes(5));

        $this->requestDoctors()->assertOk()->assertJsonCount(4);

        $this->assertSame($sentByWarmUp, $this->simrsRequestCount());
    }

    public function test_stale_list_is_served_immediately_and_refreshed_after_the_response(): void
    {
        $this->warmUp();
        $this->revision = 2;
        Carbon::setTestNow(Carbon::now()->addSeconds(3601));

        $this->assertSame('dr. KSM-01 rev 1', $this->requestDoctors()->json('0.ParamedicName'));
        $this->assertSame('dr. KSM-01 rev 2', $this->requestDoctors()->json('0.ParamedicName'));
    }

    public function test_empty_cache_is_filled_by_the_first_request(): void
    {
        $this->requestDoctors()->assertOk()->assertJsonCount(4);
    }

    public function test_visitor_gets_503_when_no_schedule_has_ever_been_fetched(): void
    {
        $this->failingSpecialties = self::SPECIALTIES;

        $this->requestDoctors()->assertServiceUnavailable()->assertJson(['success' => false]);
    }

    public function test_scheduled_warm_up_bypasses_intermediate_caches(): void
    {
        config(['cms_api.base_url' => '']); // Hanya jadwal dokter yang diuji; sinkronisasi poli dilewati.
        $this->warmUp();
        $this->revision = 2;

        $this->artisan('schedule:run')->assertSuccessful();

        $this->assertSame(
            ['dr. KSM-01 rev 2', 'dr. KSM-02 rev 2', 'dr. KSM-03 rev 2', 'dr. KSM-04 rev 2'],
            array_column($this->requestDoctors()->assertOk()->json(), 'ParamedicName')
        );
    }

    private function warmUp(): void
    {
        $this->assertSame(4, $this->app->make(DoctorApiService::class)->fetchAndCacheAllDokter());
    }

    private function requestDoctors(): TestResponse
    {
        return $this->getJson('/dokter/all-dokter', ['X-Requested-With' => 'XMLHttpRequest']);
    }

    private function simrsRequestCount(): int
    {
        return Http::recorded(fn (Request $request): bool => str_contains($request->url(), 'simrs.test'))->count();
    }
}

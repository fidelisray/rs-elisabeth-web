<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithConsoleEvents;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ScheduledTasksTest extends TestCase
{
    use RefreshDatabase;
    use WithConsoleEvents;

    /** @var list<string> Perintah yang berjalan di dalam proses tes; perintah di proses lain tidak tercatat. */
    private array $commandsRun = [];

    private bool $cmsIsDown = false;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'cms_api.base_url' => 'http://cms.local.test/api/v1',
            'rsapi.enabled' => true,
            'rsapi.base_url' => 'http://simrs.test',
            'rsapi.medin_endpoint' => '/medin',
            'rsapi.fetch_delay_microseconds' => 0,
            'services.regonline.poli_snapshot_path' => storage_path('framework/testing/poli-uji-jadwal.json'),
        ]);

        Cache::flush();
        Http::fake(function (Request $request) {
            return match (true) {
                str_contains($request->url(), 'cms.local.test') && $this->cmsIsDown => Http::response('', 503),
                str_ends_with($request->url(), '/poli-references') => Http::response(['data' => [['code' => 'PL-01', 'name' => 'KLINIK ANAK', 'is_active' => true]], 'meta' => ['total' => 1]]),
                str_ends_with($request->url(), '/lst_spc') => Http::response(['Data' => json_encode([['Code' => 'KSM-19', 'Name' => 'KESEHATAN ANAK']])]),
                default => Http::response(['Status' => 'OK', 'Data' => json_encode(['ScheduleRoutine' => [['ParamedicCode' => 'D1', 'ParamedicName' => 'dr. Uji', 'DayNumber' => 1]]])]),
            };
        });
        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            if ($event->command !== 'schedule:run') {
                $this->commandsRun[] = (string) $event->command;
            }
        });
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('framework/testing/poli-uji-jadwal.json'));

        parent::tearDown();
    }

    public function test_no_task_opens_a_new_process(): void
    {
        $events = $this->app->make(Schedule::class)->events();

        $this->assertNotEmpty($events);
        $this->assertContainsOnlyInstancesOf(CallbackEvent::class, $events);
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function dueTasks(): array
    {
        $hourly = ['dokter:fetch-all', 'dokter:sync-poli-ref'];

        return [
            'setiap awal jam' => ['10:00', $hourly],
            'di antara jam' => ['10:07', []],
            'pukul 02.00' => ['02:00', [...$hourly, 'glossary:refresh']],
            'pukul 02.30' => ['02:30', ['glossary:prune-stats']],
            'pukul 02.45' => ['02:45', ['cache:prune-expired']],
        ];
    }

    /**
     * @param  list<string>  $expectedCommands
     */
    #[DataProvider('dueTasks')]
    public function test_due_tasks_run_inside_the_scheduler_process(string $time, array $expectedCommands): void
    {
        $this->runSchedulerAt($time);

        $this->assertSame($expectedCommands, $this->commandsRun);
    }

    public function test_failed_task_is_reported_by_name_without_stopping_the_others(): void
    {
        Exceptions::fake();
        $this->cmsIsDown = true;

        $this->runSchedulerAt('02:00');

        $this->assertSame(['dokter:fetch-all', 'dokter:sync-poli-ref', 'glossary:refresh'], $this->commandsRun);
        Exceptions::assertReportedCount(1);
        Exceptions::assertReported(fn (RuntimeException $exception): bool => str_contains($exception->getMessage(), 'dokter:sync-poli-ref')
            && str_contains($exception->getMessage(), 'tidak dapat dijangkau'));
    }

    public function test_task_killed_halfway_by_the_hosting_runs_again_the_next_hour(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 10:00', 'Asia/Jakarta'));
        foreach ($this->app->make(Schedule::class)->events() as $event) {
            $event->mutex->create($event);
        }

        $this->runSchedulerAt('10:00');
        $this->assertSame([], $this->commandsRun);

        $this->runSchedulerAt('11:00');
        $this->assertSame(['dokter:fetch-all', 'dokter:sync-poli-ref'], $this->commandsRun);
    }

    private function runSchedulerAt(string $time): void
    {
        $this->travelTo(Carbon::parse("2026-12-31 {$time}", 'Asia/Jakarta'));

        // Keluaran konsol tidak dipalsukan agar pesan gagal tiap perintah ikut terbaca, seperti di server.
        $this->assertSame(0, $this->withoutMockingConsoleOutput()->artisan('schedule:run'));
    }
}

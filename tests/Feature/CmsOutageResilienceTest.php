<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\CmsApiException;
use App\Services\CmsApiService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CmsOutageResilienceTest extends TestCase
{
    private const CMS = 'http://cms.local.test/api/v1/cms';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Jakarta'));
        Http::preventStrayRequests();

        config([
            'cache.default' => 'array',
            'cms_api.base_url' => self::CMS,
            'cms_api.cons_id' => 'WEB-TEST',
            'cms_api.secret_key' => 'SECRET-TEST-KEY',
            'cms_api.circuit_breaker.failure_threshold' => 3,
            'cms_api.circuit_breaker.cooldown_seconds' => 30,
            'rsapi.enabled' => false,
            'thematic_ui.cms_enabled' => true,
            'thematic_ui.force_theme' => null,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function listGetters(): array
    {
        return [
            'berita' => ['getNews', 'news'],
            'artikel' => ['getArticles', 'articles'],
            'promosi' => ['getPromotions', 'promotions'],
            'fasilitas' => ['getFacilities', 'facilities'],
            'ruang perawatan' => ['getRoomFacilities', 'room-facilities'],
            'banner' => ['getBannerPromotions', 'banner-promotions'],
            'perpustakaan' => ['getOnlineLibraries', 'online-libraries'],
            'topik prospek' => ['getLeadTopics', 'lead-topics'],
        ];
    }

    #[DataProvider('listGetters')]
    public function test_list_returns_as_soon_as_the_cms_recovers(string $getter, string $path): void
    {
        Http::fake([self::CMS."/{$path}*" => Http::sequence()
            ->push(['message' => 'Server Error'], 500)
            ->push(['data' => [['id' => 1, 'name' => 'Pulih', 'title' => 'Pulih']]], 200)]);

        $this->assertSame([], $this->service()->{$getter}());
        $this->assertCount(1, $this->service()->{$getter}());
    }

    #[DataProvider('listGetters')]
    public function test_list_serves_last_successful_copy_while_the_cms_is_down(string $getter, string $path): void
    {
        Http::fake([self::CMS."/{$path}*" => Http::sequence()
            ->push(['data' => [['id' => 1, 'name' => 'Lama', 'title' => 'Lama']]], 200)
            ->push(['message' => 'Unavailable'], 503)]);

        $fresh = $this->service()->{$getter}();
        $this->travelPastCacheTtl();

        $this->assertCount(1, $fresh);
        $this->assertSame($fresh, $this->service()->{$getter}());
        Http::assertSentCount(2);
    }

    public function test_successful_response_without_a_data_list_is_not_cached_as_empty_content(): void
    {
        Http::fake([self::CMS.'/news*' => Http::sequence()
            ->push('<html>Pemeliharaan gateway</html>', 200)
            ->push(['data' => [['title' => 'Berita']]], 200)]);

        $this->assertSame([], $this->service()->getNews());
        $this->assertCount(1, $this->service()->getNews());
    }

    public function test_content_emptied_in_the_cms_is_cached_and_does_not_resurface_later(): void
    {
        Http::fake([self::CMS.'/promotions*' => Http::sequence()
            ->push(['data' => [['title' => 'Promo lama']]], 200)
            ->push(['data' => []], 200)
            ->push(['message' => 'Unavailable'], 503)]);

        $this->assertCount(1, $this->service()->getPromotions());
        $this->travelPastCacheTtl();
        $this->assertSame([], $this->service()->getPromotions());
        $this->assertSame([], $this->service()->getPromotions());
        Http::assertSentCount(2);

        $this->travelPastCacheTtl();
        $this->assertSame([], $this->service()->getPromotions());
    }

    public function test_webhook_invalidation_also_discards_the_last_successful_copy(): void
    {
        Http::fake([self::CMS.'/promotions*' => Http::sequence()
            ->push(['data' => [['title' => 'Promo ditarik admin']]], 200)
            ->push(['message' => 'Unavailable'], 503)]);

        $this->assertCount(1, $this->service()->getPromotions());
        $this->service()->invalidateCache('promotions');

        $this->assertSame([], $this->service()->getPromotions());
    }

    public function test_repeated_outage_stops_calling_the_cms_and_recovers_after_cooldown(): void
    {
        Http::fake([self::CMS.'/*' => Http::sequence()
            ->pushFailedConnection()
            ->pushFailedConnection()
            ->pushFailedConnection()
            ->push(['data' => [['title' => 'Berita pulih']]], 200)]);

        foreach (range(1, 6) as $ignored) {
            $this->assertSame([], $this->service()->getNews());
        }
        $this->assertTrue($this->service()->isCircuitOpen());
        $this->assertNull($this->service()->getArticleBySlug('artikel-sehat'));
        Http::assertSentCount(3);

        Carbon::setTestNow(Carbon::now()->addSeconds(31));

        $this->assertSame('Berita pulih', $this->service()->getNews()[0]['title']);
        $this->assertFalse($this->service()->isCircuitOpen());
    }

    public function test_error_on_a_single_endpoint_does_not_block_other_content(): void
    {
        Http::fake([
            self::CMS.'/news*' => Http::response(['message' => 'Server Error'], 500),
            self::CMS.'/articles/artikel-sehat*' => Http::response(['data' => ['title' => 'Artikel Sehat']], 200),
        ]);

        foreach (range(1, 5) as $ignored) {
            $this->service()->getNews();
        }

        $this->assertFalse($this->service()->isCircuitOpen());
        $this->assertSame('Artikel Sehat', $this->service()->getArticleBySlug('artikel-sehat')['title']);
    }

    public function test_open_circuit_reports_doctor_profile_as_unavailable_instead_of_missing(): void
    {
        Http::fake([self::CMS.'/*' => Http::failedConnection()]);
        foreach (range(1, 3) as $ignored) {
            $this->service()->getNews();
        }

        try {
            $this->service()->getDoctorByCode('DOC-1');
            $this->fail('Gangguan CMS harus dibedakan dari dokter yang tidak ada.');
        } catch (CmsApiException) {
            Http::assertSentCount(3);
        }
    }

    public function test_patient_form_is_still_sent_while_the_circuit_is_open(): void
    {
        Http::fake([
            self::CMS.'/news*' => Http::failedConnection(),
            self::CMS.'/feedbacks' => Http::response(['success' => true, 'ticket_number' => 'FB-1'], 201),
        ]);
        foreach (range(1, 3) as $ignored) {
            $this->service()->getNews();
        }

        $this->assertTrue($this->service()->isCircuitOpen());
        $this->assertSame('FB-1', $this->service()->submitFeedback([])['ticket_number']);
    }

    public function test_webhook_from_the_cms_closes_the_circuit(): void
    {
        Http::fake([self::CMS.'/news*' => Http::sequence()
            ->pushFailedConnection()
            ->pushFailedConnection()
            ->pushFailedConnection()
            ->push(['data' => [['title' => 'Berita baru']]], 200)]);
        foreach (range(1, 3) as $ignored) {
            $this->service()->getNews();
        }

        $this->service()->invalidateCache('news');

        $this->assertSame('Berita baru', $this->service()->getNews()[0]['title']);
    }

    public function test_static_page_asks_for_the_theme_once_while_the_cms_fails(): void
    {
        Http::fake([self::CMS.'/*' => Http::response(['message' => 'Server Error'], 500)]);

        foreach (range(1, 3) as $ignored) {
            $this->get('/tentang-kami')->assertOk()->assertSee('data-theme="default"', false);
        }

        Http::assertSentCount(1);
    }

    public function test_home_page_stops_calling_an_unreachable_cms(): void
    {
        Http::fake([self::CMS.'/*' => Http::failedConnection()]);

        foreach (range(1, 2) as $ignored) {
            $this->get('/')->assertOk();
        }
        $sentBeforeCircuitOpened = Http::recorded()->count();

        foreach (range(1, 3) as $ignored) {
            $this->get('/')->assertOk();
        }

        $this->assertTrue($this->service()->isCircuitOpen());
        $this->assertCount($sentBeforeCircuitOpened, Http::recorded());
    }

    private function service(): CmsApiService
    {
        return $this->app->make(CmsApiService::class);
    }

    private function travelPastCacheTtl(): void
    {
        Carbon::setTestNow(Carbon::now()->addSeconds(601));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use App\Http\Middleware\ResolveSiteTheme;
use App\Services\CmsApiService;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HomeResilienceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'cache.default' => 'array',
            'cms_api.base_url' => 'http://cms.local.test/api/v1/cms',
            'cms_api.cons_id' => 'WEB-TEST',
            'cms_api.secret_key' => 'SECRET-TEST-KEY',
            'thematic_ui.cms_enabled' => false,
            'thematic_ui.force_theme' => null,
        ]);
    }

    public function test_resolve_site_theme_middleware_is_registered_once_in_web_group(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $webGroup = $router->getMiddlewareGroups()['web'] ?? [];

        $occurrences = count(array_filter(
            $webGroup,
            static fn (mixed $middleware): bool => $middleware === ResolveSiteTheme::class
        ));

        $this->assertSame(1, $occurrences);
    }

    public function test_warm_home_cache_populates_all_home_modules_and_skips_when_already_warm(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://cms.local.test/api/v1/cms/articles*' => Http::response([
                'data' => [['id' => 1, 'title' => 'Artikel Sehat']],
            ], 200),
            'http://cms.local.test/api/v1/cms/news*' => Http::response([
                'data' => [['id' => 2, 'title' => 'Berita RS']],
            ], 200),
            'http://cms.local.test/api/v1/cms/promotions*' => Http::response([
                'data' => [['id' => 3, 'title' => 'Promo MCU']],
            ], 200),
            'http://cms.local.test/api/v1/cms/banner-promotions*' => Http::response([
                'data' => [['id' => 4, 'title' => 'Banner Natal']],
            ], 200),
            'http://cms.local.test/api/v1/cms/facilities*' => Http::response([
                'data' => [['id' => 5, 'name' => 'IGD 24 Jam']],
            ], 200),
        ]);

        $service = $this->app->make(CmsApiService::class);
        $warmedCount = $service->warmHomeCache();

        $this->assertSame(5, $warmedCount);
        $this->assertSame('Artikel Sehat', $service->getArticles()[0]['title'] ?? null);
        $this->assertSame('Berita RS', $service->getNews()[0]['title'] ?? null);
        $this->assertSame('Promo MCU', $service->getPromotions()[0]['title'] ?? null);
        $this->assertSame('Banner Natal', $service->getBannerPromotions()[0]['title'] ?? null);
        $this->assertSame('IGD 24 Jam', $service->getFacilities()[0]['name'] ?? null);
        $this->assertSame(0, $service->warmHomeCache());
        Http::assertSentCount(5);
    }

    public function test_warm_home_cache_short_circuits_failed_modules_within_same_request_without_caching_errors(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://cms.local.test/api/v1/cms/articles*' => Http::sequence()
                ->push(['message' => 'Unavailable'], 503)
                ->push(['data' => [['id' => 10, 'title' => 'Artikel Pulih']]], 200),
            'http://cms.local.test/api/v1/cms/news*' => Http::response(['message' => 'Unavailable'], 503),
            'http://cms.local.test/api/v1/cms/promotions*' => Http::response(['message' => 'Unavailable'], 503),
            'http://cms.local.test/api/v1/cms/banner-promotions*' => Http::response(['message' => 'Unavailable'], 503),
            'http://cms.local.test/api/v1/cms/facilities*' => Http::response(['message' => 'Unavailable'], 503),
        ]);

        $firstRequestService = $this->app->make(CmsApiService::class);
        $warmedCount = $firstRequestService->warmHomeCache();

        $this->assertSame(0, $warmedCount);
        $this->assertSame([], $firstRequestService->getArticles());
        $this->assertSame([], $firstRequestService->getNews());
        $this->assertSame([], $firstRequestService->getPromotions());
        $this->assertSame([], $firstRequestService->getBannerPromotions());
        $this->assertSame([], $firstRequestService->getFacilities());
        Http::assertSentCount(5);

        $nextRequestService = $this->app->make(CmsApiService::class);

        $this->assertSame('Artikel Pulih', $nextRequestService->getArticles()[0]['title'] ?? null);
        Http::assertSentCount(6);
    }

    public function test_questionnaire_pages_render_self_hosted_vendor_assets_without_external_cdn(): void
    {
        $response = $this->get('/kuesioner');

        $response->assertOk()
            ->assertSee('/build/assets/vendor-', false)
            ->assertDontSee('cdn.jsdelivr.net', false)
            ->assertDontSee('cdnjs.cloudflare.com', false)
            ->assertDontSee('+Fk5b5Fk5b5', false);
    }

    public function test_home_controller_caps_banner_slides_at_home_banners_limit(): void
    {
        config(['rsapi.enabled' => false]);

        $bannersPayload = [];
        for ($i = 1; $i <= 15; $i++) {
            $bannersPayload[] = [
                'id' => $i,
                'title' => "Banner Promo {$i}",
                'slug' => "banner-promo-{$i}",
                'image_url' => "https://cdn.example.test/banners/b{$i}.webp",
                'sort_order' => $i,
            ];
        }

        Http::preventStrayRequests();
        Http::fake([
            'http://cms.local.test/api/v1/cms/articles*' => Http::response(['data' => []], 200),
            'http://cms.local.test/api/v1/cms/news*' => Http::response(['data' => []], 200),
            'http://cms.local.test/api/v1/cms/promotions*' => Http::response(['data' => []], 200),
            'http://cms.local.test/api/v1/cms/banner-promotions*' => Http::response(['data' => $bannersPayload], 200),
            'http://cms.local.test/api/v1/cms/facilities*' => Http::response(['data' => []], 200),
        ]);

        $data = $this->app->make(HomeController::class)->buildHomeViewData();

        $this->assertCount(HomeController::HOME_BANNERS_LIMIT, $data['banners']);
        $this->assertSame('Banner Promo 1', $data['banners'][0]->title);
        $this->assertSame('Banner Promo 8', $data['banners'][7]->title);
    }
}

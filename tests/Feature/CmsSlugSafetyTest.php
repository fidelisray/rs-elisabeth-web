<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\CmsApiService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CmsSlugSafetyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'cms_api.base_url' => 'http://cms.local.test/cms/api/v1',
            'cms_api.cons_id' => 'WEB-TEST',
            'cms_api.secret_key' => 'SECRET-TEST-KEY',
        ]);

        Cache::flush();
        Http::preventStrayRequests();
        Http::fake(['http://cms.local.test/*' => Http::response(['data' => []], 200)]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function detailPages(): array
    {
        return [
            'berita' => ['/news/'],
            'artikel' => ['/articles/'],
            'promosi' => ['/promotions/'],
            'ruang perawatan' => ['/ruang-perawatan/'],
            'perpustakaan online' => ['/perpustakaan-online/'],
        ];
    }

    #[DataProvider('detailPages')]
    public function test_detail_page_rejects_a_slug_that_points_outside_its_cms_module(string $prefix): void
    {
        foreach (['%2e%2e', '..', '%2e', 'a%3Flang=en', 'a%23b', 'a%5Cb'] as $slug) {
            $this->get($prefix.$slug)->assertNotFound();
        }

        $this->assertSame([], $this->requestedContentPaths());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function detailGetters(): array
    {
        return [
            'berita' => ['getNewsBySlug', 'news'],
            'artikel lewat id' => ['getArticleById', 'articles'],
            'artikel lewat slug' => ['getArticleBySlug', 'articles'],
            'promosi' => ['getPromotionById', 'promotions'],
            'fasilitas' => ['getFacilityBySlug', 'facilities'],
            'ruang perawatan' => ['getRoomFacilityBySlug', 'room-facilities'],
            'perpustakaan online' => ['getOnlineLibraryBySlug', 'online-libraries'],
        ];
    }

    #[DataProvider('detailGetters')]
    public function test_detail_getter_keeps_the_identifier_inside_one_path_segment(string $getter, string $path): void
    {
        $service = $this->app->make(CmsApiService::class);

        $service->{$getter}('../feedbacks?x=1');
        $service->{$getter}('paket-mcu_2026.v2');

        $this->assertSame([
            "/cms/api/v1/{$path}/..%2Ffeedbacks%3Fx%3D1",
            "/cms/api/v1/{$path}/paket-mcu_2026.v2",
        ], $this->requestedContentPaths());
    }

    #[DataProvider('detailGetters')]
    public function test_detail_getter_never_requests_a_dot_segment(string $getter): void
    {
        $service = $this->app->make(CmsApiService::class);

        foreach (['', '.', '..'] as $identifier) {
            $this->assertNull($service->{$getter}($identifier));
        }

        $this->assertSame([], $this->requestedContentPaths());
    }

    /**
     * Path konten yang diminta ke CMS, tanpa permintaan tema yang selalu ada di setiap halaman.
     *
     * @return list<string>
     */
    private function requestedContentPaths(): array
    {
        return Http::recorded()
            ->map(fn (array $pair): string => (string) parse_url($pair[0]->url(), PHP_URL_PATH))
            ->reject(fn (string $path): bool => str_contains($path, 'site-theme') || str_ends_with($path, '/promotions'))
            ->values()
            ->all();
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Cms\ArticleDto;
use App\DTOs\Cms\NewsDto;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ContentPreviewAndPublishDateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'cms_api.base_url' => 'http://cms.local.test/api/v1/cms',
            'cms_api.cons_id' => 'WEB-TEST',
            'cms_api.secret_key' => 'SECRET-TEST-KEY',
        ]);

        Cache::flush();
    }

    public function test_news_and_article_dtos_prefer_published_at_with_created_at_fallback(): void
    {
        $scheduledNews = NewsDto::fromArray([
            'id' => 10,
            'title' => 'Berita Terjadwal',
            'slug' => 'berita-terjadwal',
            'is_published' => true,
            'created_at' => '2026-12-01 08:00:00',
            'published_at' => '2026-12-25 09:30:00',
        ]);

        $legacyNews = NewsDto::fromArray([
            'id' => 11,
            'title' => 'Berita Lama',
            'slug' => 'berita-lama',
            'is_published' => true,
            'created_at' => '2026-11-15 08:00:00',
            'published_at' => null,
        ]);

        $scheduledArticle = ArticleDto::fromArray([
            'id' => 20,
            'title' => 'Artikel Terjadwal',
            'slug' => 'artikel-terjadwal',
            'created_at' => '2026-12-01 08:00:00',
            'published_at' => '2026-12-20 10:00:00',
        ]);

        $this->assertSame('2026-12-25', $scheduledNews->effectivePublishedAt()?->toDateString());
        $this->assertSame('2026-11-15', $legacyNews->effectivePublishedAt()?->toDateString());
        $this->assertSame('2026-12-20', $scheduledArticle->effectivePublishedAt()?->toDateString());
    }

    public function test_public_news_and_article_pages_display_published_at_and_honor_lang_query(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/news/live-news*' => Http::response([
                'data' => [
                    'id' => 1,
                    'title' => 'Scheduled Live English News',
                    'slug' => 'live-news',
                    'alternate_slugs' => ['id' => 'berita-live', 'en' => 'live-news'],
                    'category' => 'Hospital',
                    'excerpt' => 'Summary',
                    'content' => '<p>Body content</p>',
                    'is_published' => true,
                    'created_at' => '2026-12-01 08:00:00',
                    'published_at' => '2026-12-25 09:00:00',
                ],
            ], 200),
        ]);

        $response = $this->get('/news/live-news?lang=en');

        $response->assertOk()
            ->assertSee('Scheduled Live English News')
            ->assertSee('25 December 2026')
            ->assertDontSee('01 December 2026')
            ->assertSessionHas('locale', 'en');
    }

    public function test_draft_preview_renders_all_five_modules_with_banner_noindex_no_store_and_preserves_session_locale(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/preview/news/101*' => Http::response([
                'data' => [
                    'id' => 101,
                    'title' => 'Draf Berita Internal',
                    'slug' => 'draf-berita-internal',
                    'category' => 'Pengumuman',
                    'content' => '<p>Konten draf berita.</p>',
                    'is_published' => false,
                    'created_at' => '2026-12-01 08:00:00',
                    'published_at' => '2026-12-30 10:00:00',
                ],
                'meta' => ['is_preview' => true, 'module' => 'news', 'publication_state' => 'scheduled'],
            ], 200),
            'http://cms.local.test/api/v1/cms/preview/articles/102*' => Http::response([
                'data' => [
                    'id' => 102,
                    'title' => 'Draft Medical Article',
                    'slug' => 'draft-medical-article',
                    'content' => '<p>Draft article body.</p>',
                    'created_at' => '2026-12-01 08:00:00',
                    'published_at' => '2026-12-28 08:00:00',
                ],
                'meta' => ['is_preview' => true, 'module' => 'articles', 'publication_state' => 'draft'],
            ], 200),
            'http://cms.local.test/api/v1/cms/preview/room_facilities/103*' => Http::response([
                'data' => [
                    'id' => 103,
                    'name' => 'Suite Draf Anggrek',
                    'slug' => 'suite-draf-anggrek',
                    'tagline' => 'Kenyamanan Premium',
                    'description' => '<p>Deskripsi kamar draf.</p>',
                ],
                'meta' => ['is_preview' => true, 'module' => 'room_facilities', 'publication_state' => 'draft'],
            ], 200),
            'http://cms.local.test/api/v1/cms/preview/promotions/104*' => Http::response([
                'data' => [
                    'id' => 104,
                    'title' => 'Promo Draf MCU 2026',
                    'slug' => 'promo-draf-mcu-2026',
                    'excerpt' => 'Ringkasan promo.',
                    'description' => '<p>Detail paket MCU.</p>',
                    'start_date' => '2026-12-01',
                    'end_date' => '2026-12-31',
                    'is_active' => false,
                ],
                'meta' => ['is_preview' => true, 'module' => 'promotions', 'publication_state' => 'draft'],
            ], 200),
            'http://cms.local.test/api/v1/cms/preview/facility_services/105*' => Http::response([
                'data' => [
                    'id' => 105,
                    'name' => 'Klinik Draf Jantung',
                    'slug' => 'klinik-draf-jantung',
                    'category' => 'Layanan Unggulan',
                    'short_description' => 'Layanan jantung terpadu.',
                    'description' => '<p>Detail fasilitas jantung.</p>',
                    'highlights' => [['name' => 'EKG 24 Jam']],
                    'has_appointment_cta' => true,
                ],
                'meta' => ['is_preview' => true, 'module' => 'facility_services', 'publication_state' => 'draft'],
            ], 200),
        ]);

        $cases = [
            ['module' => 'news', 'id' => 101, 'lang' => 'id', 'expect' => 'Draf Berita Internal', 'state' => 'Terjadwal'],
            ['module' => 'articles', 'id' => 102, 'lang' => 'en', 'expect' => 'Draft Medical Article', 'state' => 'Draft'],
            ['module' => 'room_facilities', 'id' => 103, 'lang' => 'id', 'expect' => 'Suite Draf Anggrek', 'state' => 'Draf'],
            ['module' => 'promotions', 'id' => 104, 'lang' => 'id', 'expect' => 'Promo Draf MCU 2026', 'state' => 'Draf'],
            ['module' => 'facility_services', 'id' => 105, 'lang' => 'id', 'expect' => 'Klinik Draf Jantung', 'state' => 'Draf'],
        ];

        foreach ($cases as $case) {
            $resp = $this->withSession(['locale' => 'id'])->get('/preview?'.http_build_query([
                'module' => $case['module'],
                'id' => $case['id'],
                'lang' => $case['lang'],
                'token' => 'valid-signed-token',
            ]));

            $resp->assertOk()
                ->assertSee($case['expect'])
                ->assertSee($case['state'])
                ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                ->assertSessionHas('locale', 'id');

            $cacheControl = (string) $resp->headers->get('Cache-Control');
            $this->assertStringContainsString('no-store', $cacheControl);
            $this->assertStringContainsString('private', $cacheControl);
        }

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/api/v1/cms/preview/articles/102')
            && $request->hasHeader('X-Signature')
            && $request->header('Accept-Language')[0] === 'en'
        );
    }

    public function test_draft_preview_handles_invalid_module_missing_token_expired_token_without_logging_token(): void
    {
        Log::spy();

        Http::fake([
            'http://cms.local.test/api/v1/cms/preview/news/77*' => Http::response([
                'success' => false,
                'message' => 'Token expired.',
            ], 403),
        ]);

        // Modul tidak valid -> 404 non-cacheable
        $this->get('/preview?module=unknown&id=1&token=secret-token-xyz')
            ->assertNotFound()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        // Token kosong -> 403 non-cacheable
        $this->get('/preview?module=news&id=77&token=')
            ->assertForbidden()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        // Upstream 403 -> 403 ramah tanpa mencatat token ke log
        $expiredResp = $this->get('/preview?module=news&id=77&token=SENSITIVE_PREVIEW_TOKEN_999');
        $expiredResp->assertForbidden()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context): bool {
            return str_contains($message, 'CMS content preview')
                && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'SENSITIVE_PREVIEW_TOKEN_999');
        });
    }
}

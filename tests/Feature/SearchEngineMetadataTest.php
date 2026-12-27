<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SearchEngineMetadataTest extends TestCase
{
    private const CMS = 'http://cms.local.test/api/v1/cms';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Http::preventStrayRequests();

        config([
            'cms_api.base_url' => self::CMS,
            'cms_api.cons_id' => 'WEB-TEST',
            'cms_api.secret_key' => 'SECRET-TEST-KEY',
            'app.noindex' => false,
            'rsapi.enabled' => false,
        ]);
    }

    public function test_sitemap_lists_every_page_of_content_in_both_languages_regardless_of_the_visitor(): void
    {
        $this->fakeCms([
            'news' => fn (Request $request): array => [
                'data' => [[
                    'slug' => "berita-{$request['page']}",
                    'alternate_slugs' => ['id' => "berita-{$request['page']}", 'en' => "news-{$request['page']}"],
                    'published_at' => '2026-12-22T09:00:00+07:00',
                ]],
                'meta' => ['last_page' => 3, 'per_page' => 1, 'total' => 3],
            ],
            'articles' => fn (): array => ['data' => [['slug' => 'hanya-indonesia', 'alternate_slugs' => ['id' => 'hanya-indonesia']]]],
        ]);

        $response = $this->withSession(['locale' => 'en'])->get('/sitemap.xml?lang=en')->assertOk();

        $xml = simplexml_load_string((string) $response->getContent());
        $this->assertNotFalse($xml);
        $locations = [];
        foreach ($xml->url as $node) {
            $locations[] = (string) $node->loc;
        }

        foreach ([1, 2, 3] as $page) {
            $this->assertContains(url("/news/berita-{$page}"), $locations);
            $this->assertContains(url("/news/news-{$page}").'?lang=en', $locations);
        }
        $this->assertContains(url('/articles/hanya-indonesia'), $locations);
        $this->assertNotContains(url('/articles/hanya-indonesia').'?lang=en', $locations);
        $response->assertSee('hreflang="en" href="'.url('/news/news-3').'?lang=en"', false);

        Http::assertNotSent(fn (Request $request): bool => $request['lang'] !== 'id');
    }

    public function test_publicly_cached_responses_carry_no_session_cookie(): void
    {
        $this->fakeCms();

        foreach (['/sitemap.xml', '/robots.txt'] as $url) {
            $response = $this->get($url)->assertOk();

            $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
            $this->assertSame([], $response->headers->getCookies(), $url);
        }
    }

    public function test_incomplete_sitemap_is_rebuilt_soon_after_the_cms_recovers(): void
    {
        $this->fakeCms(['news' => fn () => Http::response(['message' => 'Server Error'], 500)]);
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Cache-Control', 'max-age=60, public');

        Http::swap(new Factory);
        $this->fakeCms(['news' => fn (): array => ['data' => [['slug' => 'berita-pulih']]]]);
        $this->travel(61)->seconds();

        $this->get('/sitemap.xml')->assertSee('/news/berita-pulih')->assertHeader('Cache-Control', 'max-age=3600, public');
    }

    public function test_detail_page_describes_its_own_content(): void
    {
        $this->fakeCms(['news/peresmian-gedung' => fn (): array => ['data' => [
            'title' => 'Peresmian Gedung Baru',
            'slug' => 'peresmian-gedung',
            'alternate_slugs' => ['id' => 'peresmian-gedung', 'en' => 'new-building'],
            'excerpt' => '<p>Gedung baru &amp; layanan baru.</p>',
            'image_url' => 'https://cdn.example.test/gedung.jpg',
            'published_at' => '2026-12-22T09:00:00+07:00',
        ]]]);

        $url = route('news.show', ['slug' => 'peresmian-gedung']);

        $this->get($url)
            ->assertOk()
            ->assertSee('<meta name="description" content="Gedung baru &amp; layanan baru.">', false)
            ->assertSee('<link rel="canonical" href="'.$url.'">', false)
            ->assertSee('<link rel="alternate" hreflang="en" href="'.route('news.show', ['slug' => 'new-building']).'?lang=en">', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="'.$url.'">', false)
            ->assertSee('<meta property="og:title" content="Peresmian Gedung Baru - RS St. Elisabeth Semarang">', false)
            ->assertSee('<meta property="og:image" content="https://cdn.example.test/gedung.jpg">', false)
            ->assertSee('<meta property="og:type" content="article">', false);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function canonicalUrls(): array
    {
        return [
            'parameter pelacakan dibuang' => ['/tentang-kami?utm_source=iklan', '/tentang-kami', 'id'],
            'bahasa Inggris' => ['/tentang-kami?lang=en', '/tentang-kami?lang=en', 'en'],
            'halaman kedua daftar' => ['/news?page=2', '/news?page=2', 'id'],
            'halaman kedua berbahasa Inggris' => ['/news?page=2&lang=en', '/news?page=2&lang=en', 'en'],
            'huruf glosarium' => ['/glosarium?letter=A', '/glosarium?letter=A', 'id'],
            'pencarian glosarium' => ['/glosarium?q=asma', '/glosarium', 'id'],
        ];
    }

    #[DataProvider('canonicalUrls')]
    public function test_canonical_url_keeps_only_what_changes_the_content(string $visited, string $canonical, string $locale): void
    {
        $this->fakeCms(['news' => fn (): array => [
            'data' => [['title' => 'Berita', 'slug' => 'berita']],
            'meta' => ['last_page' => 2, 'per_page' => 1, 'total' => 2],
        ]]);

        $this->get($visited)
            ->assertOk()
            ->assertSee('<html lang="'.$locale.'"', false)
            ->assertSee('<link rel="canonical" href="'.e(url($canonical)).'">', false);
    }

    public function test_page_hidden_from_search_engines_does_not_publish_its_address(): void
    {
        $this->fakeCms();

        $html = (string) $this->get('/preview')->getContent();

        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $html);
        $this->assertStringNotContainsString('rel="canonical"', $html);
        $this->assertStringNotContainsString('og:url', $html);
    }

    public function test_language_switch_is_not_undone_by_the_language_in_the_previous_url(): void
    {
        $this->from(url('/news?page=2&lang=en'))
            ->get(route('lang.switch', 'id'))
            ->assertRedirect(url('/news?page=2'))
            ->assertSessionHas('locale', 'id');
    }

    public function test_translated_slug_redirect_keeps_the_language_for_visitors_without_cookies(): void
    {
        $this->fakeCms([
            'news/berita-kesehatan' => fn (Request $request) => $request['lang'] === 'id'
                ? ['data' => ['title' => 'Berita', 'slug' => 'berita-kesehatan', 'alternate_slugs' => ['id' => 'berita-kesehatan', 'en' => 'health-news']]]
                : Http::response(['message' => 'Not Found'], 404),
        ]);

        $this->get('/news/berita-kesehatan?lang=en')
            ->assertRedirect(route('news.show', ['slug' => 'health-news', 'lang' => 'en']));
    }

    public function test_sample_doctor_schedule_page_sends_visitors_to_the_real_schedules(): void
    {
        $this->get('/dokter/jadwal')->assertMovedPermanently()->assertRedirect('/dokter');
    }

    /**
     * Endpoint yang tidak disebut menjawab daftar kosong.
     *
     * @param  array<string, callable(Request): mixed>  $endpoints
     */
    private function fakeCms(array $endpoints = []): void
    {
        Http::fake(function (Request $request) use ($endpoints) {
            $path = str_replace(self::CMS.'/', '', strtok($request->url(), '?'));
            $payload = isset($endpoints[$path]) ? $endpoints[$path]($request) : ['data' => []];

            return is_array($payload) ? Http::response($payload) : $payload;
        });
    }
}

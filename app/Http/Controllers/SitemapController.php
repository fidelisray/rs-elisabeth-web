<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\CmsApiService;
use App\Support\LocalizedUrl;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * @phpstan-type SitemapEntry array{urls: array<string, string>, lastmod: ?string, changefreq: string, priority: string}
 */
class SitemapController extends Controller
{
    private const CACHE_SECONDS = 3600;

    /** Sitemap yang belum lengkap karena CMS terganggu hanya disimpan sebentar. */
    private const INCOMPLETE_CACHE_SECONDS = 60;

    /**
     * Halaman tetap: path => [changefreq, priority].
     */
    private const STATIC_PAGES = [
        '/' => ['daily', '1.0'],
        '/tentang-kami' => ['monthly', '0.8'],
        '/dokter' => ['daily', '0.9'],
        '/fasilitas' => ['weekly', '0.8'],
        '/ruang-perawatan' => ['weekly', '0.8'],
        '/promotions' => ['daily', '0.8'],
        '/informasi-pelanggan' => ['monthly', '0.7'],
        '/kritik-dan-saran' => ['monthly', '0.6'],
        '/glosarium' => ['weekly', '0.7'],
        '/articles' => ['daily', '0.8'],
        '/news' => ['daily', '0.8'],
        '/perpustakaan-online' => ['weekly', '0.7'],
    ];

    /**
     * Modul CMS yang punya halaman detail: modul => [nama route, changefreq, priority].
     */
    private const CONTENT_MODULES = [
        'room_facilities' => ['ruang-perawatan.show', 'weekly', '0.7'],
        'promotions' => ['promotions.show', 'weekly', '0.7'],
        'articles' => ['articles.show', 'weekly', '0.7'],
        'news' => ['news.show', 'weekly', '0.7'],
        'online_libraries' => ['online-library.show', 'monthly', '0.6'],
    ];

    public function __construct(
        protected CmsApiService $cmsApiService
    ) {}

    public function robots(): Response
    {
        if ((bool) config('app.noindex', false)) {
            $body = "User-agent: *\nDisallow: /\n";
        } else {
            $sitemapUrl = rtrim((string) url('/sitemap.xml'), '/');
            $lines = [
                'User-agent: *',
                'Disallow: /forms/',
                'Disallow: /preview',
                'Disallow: /kuesioner/',
                'Disallow: /kuisioner/',
                'Disallow: /api/',
                'Disallow: /lang/',
                '',
                'Sitemap: '.$sitemapUrl,
            ];
            $body = implode("\n", $lines)."\n";
        }

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function sitemap(): Response
    {
        $cacheKey = 'web_sitemap_xml_v2_'.substr(hash('sha256', (string) url('/')), 0, 12);

        $xml = Cache::get($cacheKey);
        $maxAge = self::CACHE_SECONDS;

        if (! is_string($xml)) {
            ['entries' => $contentEntries, 'complete' => $complete] = $this->contentEntries();
            $xml = $this->renderXml([...$this->staticEntries(), ...$contentEntries]);
            $maxAge = $complete ? self::CACHE_SECONDS : self::INCOMPLETE_CACHE_SECONDS;

            Cache::put($cacheKey, $xml, $maxAge);
        }

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age='.$maxAge,
        ]);
    }

    /**
     * @return list<SitemapEntry>
     */
    protected function staticEntries(): array
    {
        $baseUrl = rtrim((string) url('/'), '/');

        $entries = [];
        foreach (self::STATIC_PAGES as $path => [$changefreq, $priority]) {
            $entries[] = [
                'urls' => LocalizedUrl::forPage($baseUrl.$path),
                'lastmod' => null,
                'changefreq' => $changefreq,
                'priority' => $priority,
            ];
        }

        return $entries;
    }

    /**
     * Seluruh konten CMS yang terbit. Selalu dibaca dalam bahasa bawaan; alamat bahasa lain diambil
     * dari `alternate_slugs`, sehingga isinya tidak bergantung pada siapa yang pertama membuka sitemap.
     *
     * @return array{entries: list<SitemapEntry>, complete: bool}
     */
    protected function contentEntries(): array
    {
        $entries = [];
        $complete = true;

        foreach (self::CONTENT_MODULES as $module => [$routeName, $changefreq, $priority]) {
            $result = $this->cmsApiService->getAllPages($module, LocalizedUrl::DEFAULT_LOCALE);
            $complete = $complete && $result['complete'];

            foreach ($result['items'] as $item) {
                $slug = is_array($item) ? trim((string) ($item['slug'] ?? '')) : '';
                if ($slug === '' || str_contains($slug, '/')) {
                    continue;
                }

                $alternateSlugs = is_array($item['alternate_slugs'] ?? null) ? $item['alternate_slugs'] : null;
                $entries[] = [
                    'urls' => LocalizedUrl::forContent($routeName, $slug, $alternateSlugs),
                    'lastmod' => $this->lastModified($item),
                    'changefreq' => $changefreq,
                    'priority' => $priority,
                ];
            }
        }

        return ['entries' => $entries, 'complete' => $complete];
    }

    /**
     * @param  array<mixed>  $item
     */
    protected function lastModified(array $item): ?string
    {
        $rawDate = $item['updated_at'] ?? $item['published_at'] ?? $item['created_at'] ?? null;
        if (! is_string($rawDate) || trim($rawDate) === '') {
            return null;
        }

        try {
            return Carbon::parse($rawDate)->toAtomString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Tiap bahasa mendapat <url> sendiri yang saling menunjuk lewat hreflang.
     *
     * @param  list<SitemapEntry>  $entries
     */
    protected function renderXml(array $entries): string
    {
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">',
        ];

        $seen = [];
        foreach ($entries as $entry) {
            foreach ($entry['urls'] as $url) {
                if (isset($seen[$url])) {
                    continue;
                }
                $seen[$url] = true;

                $lines[] = '  <url>';
                $lines[] = '    <loc>'.e($url).'</loc>';
                if (count($entry['urls']) > 1) {
                    foreach ([...$entry['urls'], 'x-default' => reset($entry['urls'])] as $hreflang => $alternateUrl) {
                        $lines[] = '    <xhtml:link rel="alternate" hreflang="'.$hreflang.'" href="'.e($alternateUrl).'"/>';
                    }
                }
                if ($entry['lastmod'] !== null) {
                    $lines[] = '    <lastmod>'.e($entry['lastmod']).'</lastmod>';
                }
                $lines[] = '    <changefreq>'.e($entry['changefreq']).'</changefreq>';
                $lines[] = '    <priority>'.e($entry['priority']).'</priority>';
                $lines[] = '  </url>';
            }
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }
}

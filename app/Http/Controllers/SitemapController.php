<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\CmsApiService;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SitemapController extends Controller
{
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
        $baseUrl = rtrim((string) url('/'), '/');
        $cacheKey = 'web_sitemap_xml_v1_'.substr(hash('sha256', $baseUrl), 0, 12);

        $xml = Cache::remember($cacheKey, 3600, function () use ($baseUrl): string {
            $urls = $this->collectPublicUrls($baseUrl);

            return $this->renderXml($urls);
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    protected function collectPublicUrls(string $baseUrl): array
    {
        $entries = [
            ['loc' => $baseUrl.'/', 'lastmod' => null, 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => $baseUrl.'/tentang-kami', 'lastmod' => null, 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['loc' => $baseUrl.'/dokter', 'lastmod' => null, 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => $baseUrl.'/fasilitas', 'lastmod' => null, 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => $baseUrl.'/ruang-perawatan', 'lastmod' => null, 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => $baseUrl.'/promotions', 'lastmod' => null, 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => $baseUrl.'/informasi-pelanggan', 'lastmod' => null, 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => $baseUrl.'/kritik-dan-saran', 'lastmod' => null, 'changefreq' => 'monthly', 'priority' => '0.6'],
            ['loc' => $baseUrl.'/glosarium', 'lastmod' => null, 'changefreq' => 'weekly', 'priority' => '0.7'],
            ['loc' => $baseUrl.'/articles', 'lastmod' => null, 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => $baseUrl.'/news', 'lastmod' => null, 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => $baseUrl.'/perpustakaan-online', 'lastmod' => null, 'changefreq' => 'weekly', 'priority' => '0.7'],
        ];

        $this->appendDynamicSlugUrls($entries, $baseUrl, '/ruang-perawatan/', fn (): array => $this->cmsApiService->getRoomFacilities(), 'weekly', '0.7');
        $this->appendDynamicSlugUrls($entries, $baseUrl, '/promotions/', fn (): array => $this->cmsApiService->getPromotions(['per_page' => 50]), 'weekly', '0.7');
        $this->appendDynamicSlugUrls($entries, $baseUrl, '/articles/', fn (): array => $this->cmsApiService->getArticles(['per_page' => 50]), 'weekly', '0.7');
        $this->appendDynamicSlugUrls($entries, $baseUrl, '/news/', fn (): array => $this->cmsApiService->getNews(['per_page' => 50]), 'weekly', '0.7');
        $this->appendDynamicSlugUrls($entries, $baseUrl, '/perpustakaan-online/', fn (): array => $this->cmsApiService->getOnlineLibraries(['per_page' => 50]), 'monthly', '0.6');

        $seen = [];
        $unique = [];
        foreach ($entries as $entry) {
            if (isset($seen[$entry['loc']])) {
                continue;
            }
            $seen[$entry['loc']] = true;
            $unique[] = $entry;
        }

        return $unique;
    }

    /**
     * @param  list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>  $entries
     * @param  callable(): array<int, mixed>  $fetcher
     */
    protected function appendDynamicSlugUrls(
        array &$entries,
        string $baseUrl,
        string $prefix,
        callable $fetcher,
        string $changefreq,
        string $priority
    ): void {
        try {
            $items = $fetcher();
        } catch (Throwable) {
            return;
        }

        if (isset($items['data']) && is_array($items['data'])) {
            $items = $items['data'];
        }

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $slug = trim((string) ($item['slug'] ?? ''));
            if ($slug === '' || str_contains($slug, '/')) {
                continue;
            }

            $rawDate = $item['updated_at'] ?? $item['published_at'] ?? null;
            $lastmod = null;
            if (is_string($rawDate) && trim($rawDate) !== '') {
                try {
                    $lastmod = Carbon::parse($rawDate)->toAtomString();
                } catch (Throwable) {
                    $lastmod = null;
                }
            }

            $entries[] = [
                'loc' => $baseUrl.$prefix.rawurlencode($slug),
                'lastmod' => $lastmod,
                'changefreq' => $changefreq,
                'priority' => $priority,
            ];
        }
    }

    /**
     * @param  list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>  $urls
     */
    protected function renderXml(array $urls): string
    {
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $item) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.e($item['loc']).'</loc>';
            if ($item['lastmod'] !== null) {
                $lines[] = '    <lastmod>'.e($item['lastmod']).'</lastmod>';
            }
            $lines[] = '    <changefreq>'.e($item['changefreq']).'</changefreq>';
            $lines[] = '    <priority>'.e($item['priority']).'</priority>';
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }
}

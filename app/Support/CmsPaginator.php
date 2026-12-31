<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Mengubah hasil CmsApiService::getPage() menjadi paginator Laravel untuk halaman daftar.
 */
final class CmsPaginator
{
    /**
     * @param  ?array{items: array<int, mixed>, current_page: int, last_page: int, per_page: int, total: int}  $page
     * @param  callable(array<mixed>): mixed  $toItem
     * @return LengthAwarePaginator<int, mixed>
     */
    public static function make(?array $page, callable $toItem, Request $request): LengthAwarePaginator
    {
        abort_if($page === null, 404);

        $paginator = new LengthAwarePaginator(
            array_map($toItem, array_values(array_filter($page['items'], 'is_array'))),
            $page['total'],
            $page['per_page'],
            $page['current_page'],
            ['path' => $request->url()],
        );

        // Bahasa di URL ikut dibawa karena pengunjung tanpa cookie (crawler) hanya mengenalinya dari sana.
        $locale = $request->query('lang');

        return in_array($locale, LocalizedUrl::LOCALES, true) ? $paginator->appends('lang', $locale) : $paginator;
    }
}

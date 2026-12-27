<?php

namespace App\Http\Controllers;

use App\DTOs\Cms\NewsDto;
use App\Services\CmsApiService;
use App\Support\CmsPaginator;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;

class NewsController extends Controller
{
    public function __construct(
        protected CmsApiService $cmsApiService
    ) {}

    public function index(Request $request)
    {
        $newsList = CmsPaginator::make(
            $this->cmsApiService->getPage('news', Paginator::resolveCurrentPage()),
            NewsDto::fromArray(...),
            $request,
        );

        return view('news.index', compact('newsList'));
    }

    public function show(Request $request, $slug)
    {
        $activeLocale = app()->getLocale();
        $rawNews = $this->cmsApiService->getNewsBySlug($slug, $activeLocale);

        if (! $rawNews) {
            $fallbackLocale = $activeLocale === 'id' ? 'en' : 'id';
            $fallbackNews = $this->cmsApiService->getNewsBySlug($slug, $fallbackLocale);

            if ($fallbackNews) {
                $translatedSlug = $fallbackNews['alternate_slugs'][$activeLocale] ?? null;

                if (is_string($translatedSlug) && $translatedSlug !== '' && $translatedSlug !== $slug) {
                    return redirect()->route('news.show', ['slug' => $translatedSlug] + $request->only('lang'));
                }

                $rawNews = $fallbackNews;
            }
        }

        if (! $rawNews) {
            abort(404, __('Berita tidak ditemukan.'));
        }

        $news = NewsDto::fromArray($rawNews);

        return view('news.show', compact('news'));
    }
}

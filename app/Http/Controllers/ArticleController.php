<?php

namespace App\Http\Controllers;

use App\DTOs\Cms\ArticleDto;
use App\Services\CmsApiService;
use App\Support\CmsPaginator;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;

class ArticleController extends Controller
{
    public function __construct(
        protected CmsApiService $cmsApiService
    ) {}

    public function index(Request $request)
    {
        $articlesList = CmsPaginator::make(
            $this->cmsApiService->getPage('articles', Paginator::resolveCurrentPage()),
            ArticleDto::fromArray(...),
            $request,
        );

        return view('articles.index', compact('articlesList'));
    }

    public function show(Request $request, $slug)
    {
        $activeLocale = app()->getLocale();
        $rawArticle = $this->cmsApiService->getArticleBySlug($slug, $activeLocale);

        if (! $rawArticle) {
            $fallbackLocale = $activeLocale === 'id' ? 'en' : 'id';
            $fallbackArticle = $this->cmsApiService->getArticleBySlug($slug, $fallbackLocale);

            if ($fallbackArticle) {
                $translatedSlug = $fallbackArticle['alternate_slugs'][$activeLocale] ?? null;

                if (is_string($translatedSlug) && $translatedSlug !== '' && $translatedSlug !== $slug) {
                    return redirect()->route('articles.show', ['slug' => $translatedSlug] + $request->only('lang'));
                }

                $rawArticle = $fallbackArticle;
            }
        }

        if (! $rawArticle) {
            abort(404, __('Artikel tidak ditemukan.'));
        }

        $article = ArticleDto::fromArray($rawArticle);

        return view('articles.show', compact('article'));
    }
}

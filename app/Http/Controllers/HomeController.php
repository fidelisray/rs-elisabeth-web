<?php

namespace App\Http\Controllers;

use App\DTOs\Cms\ArticleDto;
use App\DTOs\Cms\BannerPromotionDto;
use App\DTOs\Cms\FacilityServiceDto;
use App\DTOs\Cms\NewsDto;
use App\DTOs\Cms\PromotionDto;
use App\Services\CmsApiService;
use App\Services\DoctorApiService;

class HomeController extends Controller
{
    public function __construct(
        protected DoctorApiService $doctorApiService,
        protected CmsApiService $cmsApiService
    ) {}

    public const HOME_NEWS_LIMIT = 3;

    public const HOME_ARTICLES_LIMIT = 3;

    public const HOME_PROMOTIONS_LIMIT = 3;

    public const HOME_BANNERS_LIMIT = 8;

    public function index()
    {
        return view('home.index', $this->buildHomeViewData());
    }

    /**
     * @return array<string, mixed>
     */
    public function buildHomeViewData(): array
    {
        // Hangatkan cache 5 modul CMS Beranda secara paralel agar cold-start tetap cepat.
        $this->cmsApiService->warmHomeCache();

        // 1. Ambil data spesialisasi dokter (dari Medinfras API)
        $spesialisasi = $this->doctorApiService->getDaftarSpesialisasi();

        // 2. Ambil data Artikel Kesehatan (dari Headless CMS)
        $rawArticles = $this->cmsApiService->getArticles();
        $latestArticles = collect($rawArticles)
            ->map(fn ($item) => ArticleDto::fromArray($item))
            ->take(self::HOME_ARTICLES_LIMIT)
            ->values()
            ->all();

        // 3. Ambil data Berita / ElisaNews (dari Headless CMS)
        $rawNews = $this->cmsApiService->getNews();
        $latestNews = collect($rawNews)
            ->map(fn ($item) => NewsDto::fromArray($item))
            ->take(self::HOME_NEWS_LIMIT)
            ->values()
            ->all();

        // 4. Ambil data Promo (dari Headless CMS)
        $rawPromotions = $this->cmsApiService->getPromotions();
        $promotions = collect($rawPromotions)
            ->map(fn ($item) => PromotionDto::fromArray($item))
            // Promo yang sudah berakhir tidak punya halaman detail (404), jadi tidak ditampilkan.
            ->filter(fn (PromotionDto $promotion): bool => $promotion->isCurrentlyActive())
            ->take(self::HOME_PROMOTIONS_LIMIT)
            ->values()
            ->all();

        // 5. Ambil data Banner Promotions (dari Headless CMS)
        $rawBanners = $this->cmsApiService->getBannerPromotions();
        $banners = collect($rawBanners)
            ->map(fn ($item) => BannerPromotionDto::fromArray($item))
            ->take(self::HOME_BANNERS_LIMIT)
            ->values()
            ->toArray();

        // 6. Ambil data Facility Services (dari Headless CMS)
        $rawFacilities = $this->cmsApiService->getFacilities();
        $facilities = collect($rawFacilities)
            ->map(fn ($item) => FacilityServiceDto::fromArray($item))
            ->take(6)
            ->toArray();

        return compact(
            'spesialisasi',
            'latestArticles',
            'latestNews',
            'promotions',
            'banners',
            'facilities'
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Cms\PromotionDto;
use App\Exceptions\CmsApiException;
use App\Services\CmsApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PromotionsController extends Controller
{
    public function __construct(
        protected CmsApiService $cmsApiService
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $promotions = $this->fetchActivePromotions();

        // Kompatibilitas tautan lama ?promo={slug} dari Beranda / Pratinjau CMS
        $legacySlug = trim((string) $request->query('promo', ''));
        if ($legacySlug !== '') {
            $matched = $promotions->first(
                static fn (PromotionDto $promo): bool => in_array($legacySlug, $promo->matchableSlugs(), true)
            );
            if ($matched !== null) {
                return redirect()->to($matched->detailUrl());
            }
        }

        $featuredPromotion = $promotions->first(static fn (PromotionDto $promo): bool => $promo->is_featured)
            ?? $promotions->first();

        $otherPromotions = $featuredPromotion !== null
            ? $promotions->reject(static fn (PromotionDto $promo): bool => (string) $promo->id === (string) $featuredPromotion->id)->values()
            : collect();

        $categories = $this->extractCategories($promotions);
        $initialCategory = trim((string) $request->query('kategori', ''));

        $generalWaNumber = preg_replace('/[^0-9]/', '', (string) config('services.whatsapp.number', '')) ?: '';
        $generalWaMessage = __('Halo RS St. Elisabeth, saya ingin konsultasi mengenai paket layanan dan promo yang tersedia.');
        $generalWaUrl = 'https://wa.me/'.$generalWaNumber.'?text='.rawurlencode($generalWaMessage);

        return view('promotions.index', [
            'promotions' => $promotions,
            'featuredPromotion' => $featuredPromotion,
            'otherPromotions' => $otherPromotions,
            'categories' => $categories,
            'initialCategory' => $initialCategory,
            'generalWaUrl' => $generalWaUrl,
        ]);
    }

    public function show(Request $request, string $slug): View|RedirectResponse
    {
        $cleanSlug = trim($slug);
        if ($cleanSlug === '') {
            abort(404);
        }

        $outage = null;
        try {
            $raw = $this->cmsApiService->getPromotionById($cleanSlug);
        } catch (CmsApiException $e) {
            // Promo mungkin masih ada di daftar yang tersimpan.
            $raw = null;
            $outage = $e;
        }
        $promotion = is_array($raw) ? PromotionDto::fromArray($raw) : null;

        $activePromotions = $this->fetchActivePromotions();

        // Fallback lintas bahasa jika slug berasal dari alternate_slugs
        if ($promotion === null) {
            $matched = $activePromotions->first(
                static fn (PromotionDto $item): bool => in_array($cleanSlug, $item->matchableSlugs(), true)
            );

            if ($matched !== null && $matched->slug !== null && $matched->slug !== $cleanSlug) {
                return redirect()->route('promotions.show', ['slug' => $matched->slug] + $request->only('lang'));
            }

            $promotion = $matched;
        }

        if ($promotion === null && $outage !== null) {
            throw $outage;
        }

        if ($promotion === null || ! $promotion->isCurrentlyActive()) {
            abort(404);
        }

        $relatedPromotions = $activePromotions
            ->reject(static fn (PromotionDto $item): bool => (string) $item->id === (string) $promotion->id)
            ->sortByDesc(static fn (PromotionDto $item): int => ($promotion->category_slug !== null && $item->category_slug === $promotion->category_slug) ? 1 : 0)
            ->take(3)
            ->values();

        return view('promotions.show', [
            'promotion' => $promotion,
            'relatedPromotions' => $relatedPromotions,
        ]);
    }

    /**
     * @return Collection<int, PromotionDto>
     */
    private function fetchActivePromotions(): Collection
    {
        $rawPromotions = $this->cmsApiService->getPromotions(['per_page' => 50]);

        return collect($rawPromotions)
            ->filter(static fn (mixed $item): bool => is_array($item))
            ->map(static fn (array $item): PromotionDto => PromotionDto::fromArray($item))
            ->filter(static fn (PromotionDto $promo): bool => $promo->isCurrentlyActive())
            ->values();
    }

    /**
     * @param  Collection<int, PromotionDto>  $promotions
     * @return list<array{slug: string, name: string, count: int}>
     */
    private function extractCategories(Collection $promotions): array
    {
        $grouped = [];

        foreach ($promotions as $promo) {
            if ($promo->category_slug === null || $promo->category_name === null) {
                continue;
            }

            if (! isset($grouped[$promo->category_slug])) {
                $grouped[$promo->category_slug] = [
                    'slug' => $promo->category_slug,
                    'name' => $promo->category_name,
                    'count' => 0,
                ];
            }

            $grouped[$promo->category_slug]['count']++;
        }

        return array_values($grouped);
    }
}

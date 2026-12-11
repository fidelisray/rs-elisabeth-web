<?php

declare(strict_types=1);

namespace App\DTOs\Cms;

use Illuminate\Support\Carbon;

class PromotionDto
{
    /**
     * @param  array<string, string>  $alternate_slugs
     * @param  list<array{label: string, price: string}>  $price_items
     */
    public function __construct(
        public readonly int|string $id,
        public readonly string $title,
        public readonly ?string $slug,
        public readonly ?string $excerpt,
        public readonly ?string $description,
        public readonly ?string $image_path,
        public readonly ?string $image_url,
        public readonly ?string $start_date,
        public readonly ?string $end_date,
        public readonly bool $is_active,
        public readonly array $alternate_slugs = [],
        public readonly bool $is_featured = false,
        public readonly ?int $category_id = null,
        public readonly ?string $category_slug = null,
        public readonly ?string $category_name = null,
        public readonly array $price_items = [],
    ) {}

    public static function fromArray(array $data): self
    {
        $alternateSlugs = [];
        if (is_array($data['alternate_slugs'] ?? null)) {
            foreach ($data['alternate_slugs'] as $locale => $value) {
                if (is_string($locale) && is_string($value) && trim($value) !== '') {
                    $alternateSlugs[$locale] = trim($value);
                }
            }
        }

        $categoryId = null;
        $categorySlug = null;
        $categoryName = null;
        if (is_array($data['category'] ?? null)) {
            $rawId = $data['category']['id'] ?? null;
            $rawSlug = trim((string) ($data['category']['slug'] ?? ''));
            $rawName = trim((string) ($data['category']['name'] ?? ''));
            if ($rawSlug !== '' && $rawName !== '') {
                $categoryId = is_numeric($rawId) ? (int) $rawId : null;
                $categorySlug = $rawSlug;
                $categoryName = $rawName;
            }
        }

        $priceItems = [];
        if (is_array($data['price_items'] ?? null)) {
            foreach ($data['price_items'] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $label = trim((string) ($item['label'] ?? $item['label_id'] ?? ''));
                $price = trim((string) ($item['price'] ?? ''));
                if ($label !== '' && $price !== '') {
                    $priceItems[] = [
                        'label' => $label,
                        'price' => $price,
                    ];
                }
            }
        }

        return new self(
            id: $data['id'] ?? 0,
            title: (string) ($data['title'] ?? ''),
            slug: isset($data['slug']) && trim((string) $data['slug']) !== '' ? trim((string) $data['slug']) : null,
            excerpt: $data['excerpt'] ?? null,
            description: $data['description'] ?? null,
            image_path: $data['image_path'] ?? null,
            image_url: $data['image_url'] ?? null,
            start_date: $data['start_date'] ?? null,
            end_date: $data['end_date'] ?? null,
            is_active: (bool) ($data['is_active'] ?? true),
            alternate_slugs: $alternateSlugs,
            is_featured: (bool) ($data['is_featured'] ?? false),
            category_id: $categoryId,
            category_slug: $categorySlug,
            category_name: $categoryName,
            price_items: $priceItems,
        );
    }

    /**
     * Daftar seluruh slug valid (bahasa aktif + alternate_slugs) untuk pencocokan deep-link lintas bahasa.
     *
     * @return list<string>
     */
    public function matchableSlugs(): array
    {
        $slugs = [];

        if (is_string($this->slug) && trim($this->slug) !== '') {
            $slugs[] = trim($this->slug);
        }

        foreach ($this->alternate_slugs as $altSlug) {
            $trimmed = trim($altSlug);
            if ($trimmed !== '') {
                $slugs[] = $trimmed;
            }
        }

        return array_values(array_unique($slugs));
    }

    /**
     * Memastikan promo masih aktif dan belum melewati tanggal berakhir (end_date >= hari ini).
     */
    public function isCurrentlyActive(?string $today = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        $referenceDay = $today !== null
            ? Carbon::parse($today, $timezone)->startOfDay()
            : Carbon::now($timezone)->startOfDay();

        if (is_string($this->start_date) && trim($this->start_date) !== '') {
            try {
                if (Carbon::parse($this->start_date, $timezone)->startOfDay()->gt($referenceDay)) {
                    return false;
                }
            } catch (\Throwable) {
                // Abaikan tanggal cacat agar tidak menjatuhkan render halaman
            }
        }

        if (is_string($this->end_date) && trim($this->end_date) !== '') {
            try {
                if (Carbon::parse($this->end_date, $timezone)->startOfDay()->lt($referenceDay)) {
                    return false;
                }
            } catch (\Throwable) {
                // Abaikan tanggal cacat agar tidak menjatuhkan render halaman
            }
        }

        return true;
    }

    public function posterUrl(): string
    {
        return ! empty($this->image_url) ? $this->image_url : asset('images/placeholder.jpg');
    }

    public function shortSummary(): string
    {
        $excerpt = trim(strip_tags((string) ($this->excerpt ?? '')));
        if ($excerpt !== '') {
            return $excerpt;
        }

        $plainDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($this->description ?? ''))) ?? '');

        return $plainDesc !== '' ? $plainDesc : __('Info spesial dari RS St. Elisabeth Semarang.');
    }

    public function detailUrl(): string
    {
        $identifier = $this->slug ?: (string) $this->id;

        return route('promotions.show', ['slug' => $identifier]);
    }

    public function whatsappUrl(): string
    {
        $number = preg_replace('/[^0-9]/', '', (string) config('services.whatsapp.number', '')) ?: '';
        $message = __('Halo RS St. Elisabeth, saya tertarik dengan :title.', ['title' => $this->title]);

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    /**
     * @return list<array{label: string, price: string}>
     */
    public function featuredPriceItems(int $limit = 3): array
    {
        return array_slice($this->price_items, 0, max(0, $limit));
    }
}

<?php

namespace App\DTOs\Cms;

class PromotionDto
{
    /**
     * @param  array<string, string>  $alternate_slugs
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

        return new self(
            id: $data['id'] ?? 0,
            title: $data['title'] ?? '',
            slug: $data['slug'] ?? null,
            excerpt: $data['excerpt'] ?? null,
            description: $data['description'] ?? null,
            image_path: $data['image_path'] ?? null,
            image_url: $data['image_url'] ?? null,
            start_date: $data['start_date'] ?? null,
            end_date: $data['end_date'] ?? null,
            is_active: (bool) ($data['is_active'] ?? true),
            alternate_slugs: $alternateSlugs,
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
}

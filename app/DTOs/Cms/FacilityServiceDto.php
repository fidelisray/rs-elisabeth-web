<?php

namespace App\DTOs\Cms;

use App\Support\RichTextSanitizer;

class FacilityServiceDto
{
    /**
     * @param  array<string, string>  $alternate_slugs
     */
    public function __construct(
        public readonly int|string $id,
        public readonly string $name,
        public readonly ?string $slug,
        public readonly ?string $category,
        public readonly ?string $description,
        public readonly ?string $short_description,
        public readonly ?string $image_path,
        public readonly ?string $image_url,
        public readonly ?array $highlights,
        public readonly ?string $wa_link_text,
        public readonly ?string $wa_number,
        public readonly ?string $wa_prefilled_message,
        public readonly ?string $wa_action_url,
        public readonly bool $has_appointment_cta,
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
            name: $data['name'] ?? '',
            slug: $data['slug'] ?? null,
            category: $data['category'] ?? null,
            description: RichTextSanitizer::sanitizeContent($data['description'] ?? null),
            short_description: $data['short_description'] ?? null,
            image_path: $data['image_path'] ?? null,
            image_url: $data['image_url'] ?? null,
            highlights: isset($data['highlights']) && is_string($data['highlights']) ? json_decode($data['highlights'], true) : ($data['highlights'] ?? null),
            wa_link_text: $data['wa_link_text'] ?? null,
            wa_number: $data['wa_number'] ?? null,
            wa_prefilled_message: $data['wa_prefilled_message'] ?? null,
            wa_action_url: $data['wa_action_url'] ?? null,
            has_appointment_cta: (bool) ($data['has_appointment_cta'] ?? false),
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

    public function hasWhatsappCta(): bool
    {
        return trim((string) $this->wa_link_text) !== ''
            || trim((string) $this->wa_prefilled_message) !== '';
    }

    public function officialWhatsappUrl(): ?string
    {
        if (! $this->hasWhatsappCta()) {
            return null;
        }

        $number = trim((string) config('services.whatsapp.number', ''));
        if ($number === '') {
            return null;
        }

        $message = trim((string) $this->wa_prefilled_message);
        if ($message === '') {
            $message = __('Halo, saya ingin informasi fasilitas :name', ['name' => $this->name]);
        }

        return 'https://wa.me/'.$number.'?text='.urlencode($message);
    }
}

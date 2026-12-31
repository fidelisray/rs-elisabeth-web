<?php

namespace App\DTOs\Cms;

use App\Support\RichTextSanitizer;
use Illuminate\Support\Carbon;

class ArticleDto
{
    /**
     * @param  array<string, string|null>  $alternate_slugs
     */
    public function __construct(
        public readonly int|string $id,
        public readonly string $title,
        public readonly string $slug,
        public readonly ?string $image_path,
        public readonly ?string $image_url,
        public readonly ?string $excerpt,
        public readonly ?string $content,
        public readonly ?string $tags,
        public readonly ?string $author,
        public readonly int $views,
        public readonly ?Carbon $created_at,
        public readonly ?Carbon $published_at = null,
        public readonly array $alternate_slugs = []
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? 0,
            title: $data['title'] ?? '',
            slug: $data['slug'] ?? '',
            image_path: $data['image_path'] ?? null,
            image_url: $data['image_url'] ?? null,
            excerpt: $data['excerpt'] ?? null,
            content: RichTextSanitizer::sanitizeContent($data['content'] ?? null),
            tags: $data['tags'] ?? null,
            author: $data['author'] ?? null,
            views: (int) ($data['views'] ?? 0),
            created_at: isset($data['created_at']) ? Carbon::parse($data['created_at']) : null,
            published_at: isset($data['published_at']) && is_string($data['published_at']) && trim($data['published_at']) !== ''
                ? Carbon::parse($data['published_at'])
                : null,
            alternate_slugs: is_array($data['alternate_slugs'] ?? null) ? $data['alternate_slugs'] : [],
        );
    }

    public function effectivePublishedAt(): ?Carbon
    {
        return $this->published_at ?? $this->created_at;
    }
}

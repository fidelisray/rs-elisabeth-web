@props([
    'promotion',
])

@php
    /** @var \App\DTOs\Cms\PromotionDto $promotion */
    $categorySlug = $promotion->category_slug ?? '';
    $categoryName = $promotion->category_name;
@endphp

<article
    class="promo-card"
    data-promo-grid-item
    data-category="{{ $categorySlug }}"
    aria-labelledby="promo-card-title-{{ $promotion->id }}"
>
    <div class="promo-card-media promo-skeleton" data-promo-skeleton>
        @if ($categoryName !== null && $categoryName !== '')
            <span class="promo-card-category">{{ $categoryName }}</span>
        @endif

        <img
            src="{{ $promotion->posterUrl() }}"
            alt="{{ $promotion->title }}"
            width="480"
            height="480"
            loading="lazy"
            decoding="async"
            class="promo-poster-img"
            data-promo-img
        >
    </div>

    <div class="promo-card-body">
        <h3 class="promo-card-title" id="promo-card-title-{{ $promotion->id }}">
            {{ $promotion->title }}
        </h3>

        <p class="promo-card-desc">
            {{ $promotion->shortSummary() }}
        </p>

        <div class="promo-card-actions">
            <a
                href="{{ $promotion->detailUrl() }}"
                class="promo-btn promo-btn-outline promo-btn-card-detail"
            >
                {{ __('Detail') }}
            </a>

            <a
                href="{{ $promotion->whatsappUrl() }}"
                target="_blank"
                rel="noopener"
                class="promo-btn promo-btn-wa promo-btn-card-wa"
            >
                <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                <span>{{ __('Pesan Sekarang') }}</span>
            </a>
        </div>
    </div>
</article>

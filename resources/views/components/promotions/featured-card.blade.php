@props([
    'promotion',
])

@php
    /** @var \App\DTOs\Cms\PromotionDto $promotion */
    $priceItems = $promotion->featuredPriceItems(3);
    $categorySlug = $promotion->category_slug ?? '';
    $categoryName = $promotion->category_name ?? '';
    $modalDesc = !empty($promotion->description) ? $promotion->description : '<p>' . e($promotion->shortSummary()) . '</p>';
@endphp

<article
    class="promo-featured-card"
    data-promo-featured
    data-promo-card
    data-promo-id="{{ $promotion->id }}"
    data-category="{{ $categorySlug }}"
    data-category-name="{{ $categoryName }}"
    data-title="{{ $promotion->title }}"
    data-desc="{{ $modalDesc }}"
    data-img="{{ $promotion->posterUrl() }}"
    data-wa-url="{{ $promotion->whatsappUrl() }}"
    data-detail-url="{{ $promotion->detailUrl() }}"
    aria-labelledby="promo-featured-title-{{ $promotion->id }}"
>
    <div class="promo-featured-media promo-skeleton" data-promo-skeleton>
        <img
            src="{{ $promotion->posterUrl() }}"
            alt="{{ $promotion->title }}"
            width="600"
            height="450"
            fetchpriority="high"
            decoding="async"
            class="promo-poster-img"
            data-promo-img
        >
    </div>

    <div class="promo-featured-body">
        <span class="promo-featured-tag">{{ __('PROMO UNGGULAN') }}</span>

        <h2 class="promo-featured-title" id="promo-featured-title-{{ $promotion->id }}">
            {{ $promotion->title }}
        </h2>

        <p class="promo-featured-desc">
            {{ $promotion->shortSummary() }}
        </p>

        @if (count($priceItems) > 0)
            <div class="promo-featured-prices">
                @foreach ($priceItems as $item)
                    <div class="promo-price-item">
                        <span class="promo-price-label">{{ $item['label'] }}</span>
                        <span class="promo-price-value">{{ $item['price'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="promo-featured-actions">
            <a
                href="{{ $promotion->whatsappUrl() }}"
                target="_blank"
                rel="noopener"
                class="promo-btn promo-btn-wa"
            >
                <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                <span>{{ __('Pesan Sekarang via WhatsApp') }}</span>
            </a>

            <a
                href="{{ $promotion->detailUrl() }}"
                class="promo-btn promo-btn-outline"
            >
                {{ __('Lihat Detail') }}
            </a>
        </div>
    </div>
</article>

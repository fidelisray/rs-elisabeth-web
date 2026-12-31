@props([
    'promotion',
])

@php
    /** @var \App\DTOs\Cms\PromotionDto $promotion */
    $categorySlug = $promotion->category_slug ?? '';
    $categoryName = $promotion->category_name ?? '';
    $modalDesc = !empty($promotion->description) ? $promotion->description : '<p>' . e($promotion->shortSummary()) . '</p>';
@endphp

<article
    class="promo-card"
    data-promo-grid-item
    data-promo-card
    data-promo-id="{{ $promotion->id }}"
    data-category="{{ $categorySlug }}"
    data-category-name="{{ $categoryName }}"
    data-title="{{ $promotion->title }}"
    data-desc="{{ $modalDesc }}"
    data-img="{{ $promotion->posterUrl() }}"
    data-wa-url="{{ $promotion->whatsappUrl() }}"
    data-detail-url="{{ $promotion->detailUrl() }}"
    aria-labelledby="promo-card-title-{{ $promotion->id }}"
>
    <div class="promo-card-media promo-skeleton" data-promo-skeleton>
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

        <div class="promo-card-cta">
            <a
                href="{{ $promotion->detailUrl() }}"
                class="btn-promo-detail"
            >
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                <span>{{ __('Lihat Detail') }}</span>
            </a>

            <a
                href="{{ $promotion->whatsappUrl() }}"
                target="_blank"
                rel="noopener"
                class="btn-promo-wa-icon"
                title="{{ __('Pesan via WhatsApp') }}"
                aria-label="{{ __('Pesan :title via WhatsApp', ['title' => $promotion->title]) }}"
            >
                <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</article>

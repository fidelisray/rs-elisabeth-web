@props([
    'categories' => [],
    'totalCount' => 0,
    'activeCategory' => '',
])

@php
    $normalizedActive = trim((string) $activeCategory);
@endphp

<div class="promo-filter-wrap">
    <div class="container">
        <div class="promo-filter-card">
            <div class="promo-filter-shell">
                <div
                    class="promo-filter-bar"
                    role="tablist"
                    aria-label="{{ __('Filter kategori promo') }}"
                    data-promo-filter-bar
                >
                    <button
                        type="button"
                        role="tab"
                        class="promo-chip {{ $normalizedActive === '' ? 'is-active' : '' }}"
                        data-promo-filter-chip
                        data-category=""
                        aria-selected="{{ $normalizedActive === '' ? 'true' : 'false' }}"
                        aria-pressed="{{ $normalizedActive === '' ? 'true' : 'false' }}"
                    >
                        {{ __('Semua') }} ({{ (int) $totalCount }})
                    </button>

                    @foreach ($categories as $category)
                        @php
                            $slug = (string) ($category['slug'] ?? '');
                            $name = (string) ($category['name'] ?? '');
                            $isActive = $slug !== '' && $normalizedActive === $slug;
                        @endphp
                        @if ($slug !== '' && $name !== '')
                            <button
                                type="button"
                                role="tab"
                                class="promo-chip {{ $isActive ? 'is-active' : '' }}"
                                data-promo-filter-chip
                                data-category="{{ $slug }}"
                                aria-selected="{{ $isActive ? 'true' : 'false' }}"
                                aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                            >
                                {{ $name }}
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="promo-counter-pill" aria-live="polite">
                <i class="fa-solid fa-tags" aria-hidden="true"></i>
                <span
                    data-promo-total-count
                    data-count-template="{{ __(':count paket tersedia') }}"
                >
                    {{ __(':count paket tersedia', ['count' => (int) $totalCount]) }}
                </span>
            </div>
        </div>
    </div>
</div>

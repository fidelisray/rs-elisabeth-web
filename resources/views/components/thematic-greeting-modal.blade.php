@php
    $theme = $activeSiteTheme ?? null;
    $isHomeContext = request()->routeIs('home.index') || ($theme?->isPreview ?? false);
    $shouldRender = $isHomeContext
        && ($theme?->isThematic() ?? false)
        && ($theme?->greetingModalEnabled ?? false);
@endphp

@if ($shouldRender)
    @php
        $modal = $theme->localizedModal();
        $hasCta = $modal['cta_label'] !== '' && $modal['cta_url'] !== null;
    @endphp
    <div
        class="modal fade thematic-greeting-modal"
        id="thematicGreetingModal"
        tabindex="-1"
        aria-labelledby="thematicGreetingModalLabel"
        aria-hidden="true"
        data-theme-key="{{ $theme->themeKey }}"
        data-campaign-version="{{ $theme->campaignVersion }}"
        data-frequency-hours="{{ $modal['frequency_hours'] }}"
        data-preview-mode="{{ $theme->isPreview ? 'true' : 'false' }}"
    >
        <div class="modal-dialog modal-dialog-centered thematic-greeting-dialog">
            <div class="modal-content thematic-greeting-content border-0 overflow-hidden">
                <button
                    type="button"
                    class="thematic-modal-close"
                    data-bs-dismiss="modal"
                    aria-label="{{ __('Tutup ucapan Natal') }}"
                >
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>

                <div class="thematic-modal-artwork">
                    @if ($modal['artwork_url'] !== null)
                        <img
                            src="{{ $modal['artwork_url'] }}"
                            alt="{{ $modal['artwork_alt'] !== '' ? $modal['artwork_alt'] : $modal['title'] }}"
                            width="640"
                            height="240"
                            class="thematic-modal-artwork-img"
                        >
                    @else
                        <x-thematic-ornaments zone="modal-artwork" />
                    @endif
                </div>

                <div class="modal-body thematic-modal-body text-center">
                    @if ($modal['badge'] !== '')
                        <div class="thematic-modal-badge">
                            <i class="fa-solid fa-star" aria-hidden="true"></i>
                            <span>{{ $modal['badge'] }}</span>
                        </div>
                    @endif

                    <h2 id="thematicGreetingModalLabel" class="thematic-modal-title">
                        {{ $modal['title'] }}
                    </h2>

                    @if ($modal['message'] !== '')
                        <p class="thematic-modal-message">
                            {{ $modal['message'] }}
                        </p>
                    @endif

                    <div class="thematic-modal-actions">
                        @if ($hasCta)
                            <a href="{{ $modal['cta_url'] }}" class="thematic-modal-cta">
                                <span>{{ $modal['cta_label'] }}</span>
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        @endif
                        <button
                            type="button"
                            class="thematic-modal-dismiss"
                            data-bs-dismiss="modal"
                        >
                            {{ __('Lanjutkan ke Beranda') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

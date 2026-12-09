@props(['placement' => 'hero'])

@php
    $theme = $activeSiteTheme ?? null;
    $enabled = ($theme?->isThematic() ?? false) && ($theme?->snowEnabled ?? false);
@endphp

@if ($enabled)
    @php
        $effect = $theme->ambientEffect();
    @endphp
    <canvas
        class="thematic-snow-canvas thematic-snow-canvas--{{ $placement }}"
        data-thematic-snow-canvas
        data-particle-style="{{ $theme->themeKey }}"
        aria-hidden="true"
    ></canvas>
    <button
        type="button"
        class="thematic-snow-toggle thematic-snow-toggle--{{ $placement }}"
        data-thematic-snow-toggle
        aria-pressed="false"
        data-label-pause="{{ $effect['label_pause'] }}"
        data-label-play="{{ $effect['label_play'] }}"
        data-text-pause="{{ $effect['text_pause'] }}"
        data-text-play="{{ $effect['text_play'] }}"
        aria-label="{{ $effect['label_pause'] }}"
        title="{{ $effect['label_pause'] }}"
    >
        <i class="{{ $effect['icon'] }} thematic-snow-toggle-icon" aria-hidden="true"></i>
        <span class="thematic-snow-toggle-text">{{ $effect['text_pause'] }}</span>
    </button>
@endif

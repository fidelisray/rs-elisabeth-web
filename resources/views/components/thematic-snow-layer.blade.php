@props(['placement' => 'hero'])

@php
    $theme = $activeSiteTheme ?? null;
    $enabled = ($theme?->isThematic() ?? false) && ($theme?->snowEnabled ?? false);
@endphp

@if ($enabled)
    <canvas class="thematic-snow-canvas thematic-snow-canvas--{{ $placement }}" data-thematic-snow-canvas aria-hidden="true"></canvas>
    <button
        type="button"
        class="thematic-snow-toggle thematic-snow-toggle--{{ $placement }}"
        data-thematic-snow-toggle
        aria-pressed="false"
        data-label-pause="{{ __('Jeda efek salju') }}"
        data-label-play="{{ __('Aktifkan efek salju') }}"
        data-text-pause="{{ __('Efek Salju') }}"
        data-text-play="{{ __('Salju Dijeda') }}"
        aria-label="{{ __('Jeda efek salju') }}"
        title="{{ __('Jeda efek salju') }}"
    >
        <i class="fa-regular fa-snowflake thematic-snow-toggle-icon" aria-hidden="true"></i>
        <span class="thematic-snow-toggle-text">{{ __('Efek Salju') }}</span>
    </button>
@endif

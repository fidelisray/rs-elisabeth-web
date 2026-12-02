@props([
    'icon' => 'fa-solid fa-circle-info',
    'title',
    'description' => null,
    'headingTag' => 'h3',
])

@php
    $allowedHeadingTags = ['h2', 'h3', 'h4', 'h5', 'h6'];
    $resolvedHeadingTag = in_array($headingTag, $allowedHeadingTags, true) ? $headingTag : 'h3';
    $hasActions = trim((string) $slot) !== '';
@endphp

<div {{ $attributes->merge(['class' => 'empty-state-card']) }}>
    <div class="empty-state-icon" aria-hidden="true">
        <i class="{{ $icon }}"></i>
    </div>
    <{{ $resolvedHeadingTag }} class="empty-state-title">{{ $title }}</{{ $resolvedHeadingTag }}>
    @if(!empty($description))
        <p class="empty-state-desc{{ $hasActions ? ' has-actions' : '' }}">{{ $description }}</p>
    @endif
    @if($hasActions)
        <div class="empty-state-actions">
            {{ $slot }}
        </div>
    @endif
</div>

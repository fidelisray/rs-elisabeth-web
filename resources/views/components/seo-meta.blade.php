{{--
    Metadata mesin pencari dan media sosial. Selain `title` dan `noindex`, halaman dapat mengirim:
    seoDescription (teks atau HTML), seoImage (URL absolut), seoType, seoPublishedAt (Carbon),
    dan seoUrls (URL per bahasa dari App\Support\LocalizedUrl; bawaannya URL halaman ini).
--}}
@php
    // Sumber kebenaran pemetaan locale aplikasi → locale Open Graph (xx_YY).
    // Menambah bahasa baru cukup menambah entri di sini tanpa mengubah markup.
    $ogLocales = ['id' => 'id_ID', 'en' => 'en_US'];

    $activeLocale = app()->getLocale();
    $ogLocale = $ogLocales[$activeLocale] ?? ($ogLocales['id'] ?? 'id_ID');
    $alternateLocales = array_values(array_diff($ogLocales, [$ogLocale]));

    $metaTitle = $title ?? 'RS St. Elisabeth Semarang';
    $metaDescription = \App\Support\RichTextSanitizer::toPlainText($seoDescription ?? null, 160)
        ?? __('Rumah Sakit St. Elisabeth Semarang mengedepankan keselamatan, mutu, dan terpercaya serta menjadi sarana kehadiran cinta dan kuasa Allah, terakreditasi Paripurna oleh Komite Akreditasi Rumah Sakit KARS, dengan layanan IGD 24 Jam, Stroke Terpadu, dan Klinik Neurologi.');
    $metaImage = !empty($seoImage) ? $seoImage : Vite::asset('resources/images/og-image.jpg');

    $localizedUrls = $seoUrls ?? \App\Support\LocalizedUrl::forPage(url()->current());
    $canonicalUrl = $localizedUrls[$activeLocale] ?? reset($localizedUrls);
@endphp
<meta name="description" content="{{ $metaDescription }}">
@if(!empty($noindex) || config('app.noindex'))
<meta name="robots" content="noindex, nofollow">
@endif
@if(empty($noindex))
<link rel="canonical" href="{{ $canonicalUrl }}">
@if(count($localizedUrls) > 1)
@foreach ([...$localizedUrls, 'x-default' => reset($localizedUrls)] as $hreflang => $localizedUrl)
<link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $localizedUrl }}">
@endforeach
@endif
<meta property="og:url" content="{{ $canonicalUrl }}">
@endif
<meta property="og:site_name" content="RS St. Elisabeth Semarang">
<meta property="og:type" content="{{ $seoType ?? 'website' }}">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:image" content="{{ $metaImage }}">
@isset($seoPublishedAt)
<meta property="article:published_time" content="{{ $seoPublishedAt->toAtomString() }}">
@endisset
<meta property="og:locale" content="{{ $ogLocale }}">
@foreach ($alternateLocales as $alternateLocale)
<meta property="og:locale:alternate" content="{{ $alternateLocale }}">
@endforeach
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" type="image/png" href="{{ Vite::asset('resources/images/favicon.png') }}">
<title>{{ $metaTitle }}</title>
@if (($activeSiteTheme ?? null)?->isThematic())
@php
    $themeStylesheet = $activeSiteTheme->stylesheetEntry();
    $thematicAssets = array_values(array_filter([
        $themeStylesheet,
        'resources/js/components/thematic-ui.js',
    ]));
@endphp
<meta name="site-theme" content="{{ $activeSiteTheme->themeKey }}">
@vite($thematicAssets)
@endif

@props(['zone' => 'hero-corners'])

@php
    $theme = $activeSiteTheme ?? null;
    $themeKey = $theme?->themeKey ?? 'default';
    $enabled = ($theme?->isThematic() ?? false) && ($theme?->ornamentsEnabled ?? false);
@endphp

@if ($enabled && $themeKey === 'christmas')
    @if ($zone === 'topbar-ribbon')
        <div class="thematic-topbar-ribbon" aria-hidden="true"></div>
    @elseif ($zone === 'hero-corners')
        <div class="thematic-hero-ornaments" aria-hidden="true">
            {{-- Ornamen sudut kiri atas: ranting pinus editorial & bintang Betlehem geometris --}}
            <svg class="thematic-ornament-svg thematic-ornament-svg--left" viewBox="0 0 240 160" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                <path d="M-8 14C34 26 74 28 122 14C150 6 176 4 202 8" stroke="#f7d983" stroke-opacity="0.45" stroke-width="1.5" stroke-linecap="round"/>
                <path d="M18 22C34 40 54 52 80 56" stroke="#f7d983" stroke-opacity="0.32" stroke-width="1.2" stroke-linecap="round"/>
                <path d="M54 24C66 42 84 52 104 54" stroke="#b7e4c7" stroke-opacity="0.28" stroke-width="1.2" stroke-linecap="round"/>
                <path d="M90 20C102 34 118 42 138 42" stroke="#b7e4c7" stroke-opacity="0.24" stroke-width="1.1" stroke-linecap="round"/>
                <path d="M36 22L28 36M48 23L42 38M68 22L64 38M84 20L82 35M106 18L108 32M126 14L130 27" stroke="#b7e4c7" stroke-opacity="0.3" stroke-width="1.15" stroke-linecap="round"/>
                <g transform="translate(48 76)">
                    <path d="M0 -18L3.4 -4.5L16 0L3.4 4.5L0 18L-3.4 4.5L-16 0L-3.4 -4.5Z" fill="#f7d983" fill-opacity="0.42"/>
                    <path d="M0 -11L2 -2.6L10 0L2 2.6L0 11L-2 2.6L-10 0L-2 -2.6Z" fill="#ffffff" fill-opacity="0.5"/>
                </g>
                <circle cx="102" cy="64" r="3" fill="#f7d983" fill-opacity="0.45"/>
                <circle cx="148" cy="36" r="2.2" fill="#f7d983" fill-opacity="0.38"/>
            </svg>

            {{-- Ornamen sudut kanan atas: untaian bola Natal minimalis & bintang geometris --}}
            <svg class="thematic-ornament-svg thematic-ornament-svg--right" viewBox="0 0 240 180" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                <path d="M248 16C202 28 158 28 110 14C84 6 58 4 32 8" stroke="#f7d983" stroke-opacity="0.45" stroke-width="1.5" stroke-linecap="round"/>
                <line x1="186" y1="20" x2="186" y2="76" stroke="#f7d983" stroke-opacity="0.42" stroke-width="1.2"/>
                <rect x="181" y="75" width="10" height="5" rx="1.5" fill="#f7d983" fill-opacity="0.55"/>
                <circle cx="186" cy="98" r="19" stroke="#f7d983" stroke-opacity="0.52" stroke-width="1.4" fill="#f7d983" fill-opacity="0.08"/>
                <path d="M169 98H203M186 81V115" stroke="#f7d983" stroke-opacity="0.32" stroke-width="1"/>
                <circle cx="186" cy="98" r="5" fill="#f7d983" fill-opacity="0.35"/>

                <line x1="138" y1="18" x2="138" y2="54" stroke="#f7d983" stroke-opacity="0.36" stroke-width="1.1"/>
                <circle cx="138" cy="66" r="11" stroke="#f7d983" stroke-opacity="0.45" stroke-width="1.2" fill="#ffffff" fill-opacity="0.07"/>
                <path d="M138 59L140 64L145 66L140 68L138 73L136 68L131 66L136 64Z" fill="#f7d983" fill-opacity="0.5"/>

                <line x1="94" y1="11" x2="94" y2="38" stroke="#f7d983" stroke-opacity="0.3" stroke-width="1"/>
                <g transform="translate(94 48)">
                    <path d="M0 -10L2 -2.4L9.5 0L2 2.4L0 10L-2 2.4L-9.5 0L-2 -2.4Z" fill="#f7d983" fill-opacity="0.48"/>
                </g>
            </svg>
        </div>
    @elseif ($zone === 'footer-accent')
        <div class="thematic-footer-accent" aria-hidden="true">
            <span class="thematic-footer-line"></span>
            <svg class="thematic-footer-star" viewBox="0 0 64 24" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                <circle cx="10" cy="12" r="2.2" fill="#f7d983" fill-opacity="0.65"/>
                <path d="M32 2L34.4 9.2L41.5 12L34.4 14.8L32 22L29.6 14.8L22.5 12L29.6 9.2Z" fill="#f7d983"/>
                <circle cx="54" cy="12" r="2.2" fill="#f7d983" fill-opacity="0.65"/>
            </svg>
            <span class="thematic-footer-line"></span>
        </div>
    @elseif ($zone === 'modal-artwork')
        <div class="thematic-modal-svg-stage" aria-hidden="true">
            <svg class="thematic-modal-svg" viewBox="0 0 640 240" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                <defs>
                    <linearGradient id="rsesXmasBg" x1="0" y1="0" x2="640" y2="240" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#5c0b24"/>
                        <stop offset="55%" stop-color="#7c1132"/>
                        <stop offset="100%" stop-color="#4c091e"/>
                    </linearGradient>
                    <radialGradient id="rsesXmasStarHalo" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(320 112) rotate(90) scale(92 140)">
                        <stop offset="0%" stop-color="#f7d983" stop-opacity="0.32"/>
                        <stop offset="100%" stop-color="#f7d983" stop-opacity="0"/>
                    </radialGradient>
                </defs>
                <rect width="640" height="240" fill="url(#rsesXmasBg)"/>
                <ellipse cx="320" cy="112" rx="150" ry="94" fill="url(#rsesXmasStarHalo)"/>
                <rect x="16" y="16" width="608" height="208" rx="14" stroke="#f7d983" stroke-opacity="0.34" stroke-width="1.2"/>

                {{-- Ranting pinus kiri & kanan bawah --}}
                <path d="M16 196C72 178 124 182 176 206" stroke="#86efac" stroke-opacity="0.34" stroke-width="1.6" stroke-linecap="round"/>
                <path d="M44 190L36 172M68 186L66 168M94 186L98 168M122 190L130 174M148 197L158 184" stroke="#86efac" stroke-opacity="0.38" stroke-width="1.4" stroke-linecap="round"/>
                <path d="M624 196C568 178 516 182 464 206" stroke="#86efac" stroke-opacity="0.34" stroke-width="1.6" stroke-linecap="round"/>
                <path d="M596 190L604 172M572 186L574 168M546 186L542 168M518 190L510 174M492 197L482 184" stroke="#86efac" stroke-opacity="0.38" stroke-width="1.4" stroke-linecap="round"/>

                {{-- Untaian ornamen emas gantung --}}
                <line x1="120" y1="16" x2="120" y2="72" stroke="#f7d983" stroke-opacity="0.5" stroke-width="1.2"/>
                <circle cx="120" cy="92" r="19" stroke="#f7d983" stroke-opacity="0.65" stroke-width="1.5" fill="#f7d983" fill-opacity="0.1"/>
                <path d="M120 79L123 89L133 92L123 95L120 105L117 95L107 92L117 89Z" fill="#f7d983" fill-opacity="0.65"/>

                <line x1="520" y1="16" x2="520" y2="72" stroke="#f7d983" stroke-opacity="0.5" stroke-width="1.2"/>
                <circle cx="520" cy="92" r="19" stroke="#f7d983" stroke-opacity="0.65" stroke-width="1.5" fill="#f7d983" fill-opacity="0.1"/>
                <path d="M520 79L523 89L533 92L523 95L520 105L517 95L507 92L517 89Z" fill="#f7d983" fill-opacity="0.65"/>

                {{-- Lengkung emas & Bintang Betlehem Utama --}}
                <path d="M236 184C236 112 272 60 320 60C368 60 404 112 404 184" stroke="#f7d983" stroke-opacity="0.35" stroke-width="1.2" stroke-dasharray="4 5"/>
                <g transform="translate(320 112)">
                    <path d="M0 -48L7.5 -11.5L42 0L7.5 11.5L0 48L-7.5 11.5L-42 0L-7.5 -11.5Z" fill="#f7d983"/>
                    <path d="M0 -30L4.8 -7.2L26 0L4.8 7.2L0 30L-4.8 7.2L-26 0L-4.8 -7.2Z" fill="#fffbeb"/>
                    <path d="M-21 -21L-4 -4M21 -21L4 -4M-21 21L-4 4M21 21L4 4" stroke="#f7d983" stroke-opacity="0.72" stroke-width="1.5" stroke-linecap="round"/>
                </g>

                {{-- Aksen bintang kecil lembut --}}
                <circle cx="206" cy="64" r="2.5" fill="#fffbeb" fill-opacity="0.65"/>
                <circle cx="434" cy="64" r="2.5" fill="#fffbeb" fill-opacity="0.65"/>
                <circle cx="172" cy="144" r="2" fill="#f7d983" fill-opacity="0.6"/>
                <circle cx="468" cy="144" r="2" fill="#f7d983" fill-opacity="0.6"/>
                <circle cx="258" cy="48" r="1.8" fill="#f7d983" fill-opacity="0.5"/>
                <circle cx="382" cy="48" r="1.8" fill="#f7d983" fill-opacity="0.5"/>
            </svg>
        </div>
    @endif
@endif

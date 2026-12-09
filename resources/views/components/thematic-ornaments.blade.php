@props(['zone' => 'hero-corners'])

@php
    $theme = $activeSiteTheme ?? null;
    $themeKey = $theme?->themeKey ?? 'default';
    $enabled = ($theme?->isThematic() ?? false) && ($theme?->ornamentsEnabled ?? false);
@endphp

@if ($enabled)
    @if ($zone === 'topbar-ribbon')
        <div class="thematic-topbar-ribbon" aria-hidden="true"></div>
    @elseif ($zone === 'hero-corners')
        <div class="thematic-hero-ornaments" aria-hidden="true">
            @if ($themeKey === 'christmas')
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
            @elseif ($themeKey === 'new_year')
                <svg class="thematic-ornament-svg thematic-ornament-svg--left" viewBox="0 0 240 160" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <path d="M-12 118C40 94 78 52 104 -6" stroke="#f6d98e" stroke-opacity="0.34" stroke-width="1.3" stroke-dasharray="4 5"/>
                    <path d="M-8 82C32 64 58 34 74 -8" stroke="#f6d98e" stroke-opacity="0.22" stroke-width="1.1"/>
                    <g transform="translate(66 56)">
                        <path d="M0 -24L2.6 -6L22 0L2.6 6L0 24L-2.6 6L-22 0L-2.6 -6Z" fill="#f6d98e" fill-opacity="0.46"/>
                        <path d="M-12 -12L12 12M12 -12L-12 12" stroke="#f6d98e" stroke-opacity="0.36" stroke-width="1.1" stroke-linecap="round"/>
                        <circle cx="0" cy="0" r="3" fill="#ffffff" fill-opacity="0.65"/>
                    </g>
                    <g transform="translate(128 34)">
                        <path d="M0 -11L1.8 -2.8L10 0L1.8 2.8L0 11L-1.8 2.8L-10 0L-1.8 -2.8Z" fill="#f6d98e" fill-opacity="0.4"/>
                    </g>
                    <circle cx="104" cy="84" r="2.6" fill="#f6d98e" fill-opacity="0.46"/>
                    <circle cx="164" cy="50" r="2" fill="#ffffff" fill-opacity="0.45"/>
                </svg>
                <svg class="thematic-ornament-svg thematic-ornament-svg--right" viewBox="0 0 240 180" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <path d="M252 132C196 106 154 62 128 -6" stroke="#f6d98e" stroke-opacity="0.36" stroke-width="1.3" stroke-dasharray="4 5"/>
                    <g transform="translate(174 68)">
                        <circle cx="0" cy="0" r="30" stroke="#f6d98e" stroke-opacity="0.28" stroke-width="1.2" stroke-dasharray="2 6"/>
                        <path d="M0 -28L3 -7L26 0L3 7L0 28L-3 7L-26 0L-3 -7Z" fill="#f6d98e" fill-opacity="0.48"/>
                        <path d="M-15 -15L15 15M15 -15L-15 15" stroke="#ffffff" stroke-opacity="0.4" stroke-width="1.1" stroke-linecap="round"/>
                        <circle cx="0" cy="0" r="4" fill="#ffffff" fill-opacity="0.72"/>
                    </g>
                    <g transform="translate(116 40)">
                        <path d="M0 -13L2 -3.2L12 0L2 3.2L0 13L-2 3.2L-12 0L-2 -3.2Z" fill="#f6d98e" fill-opacity="0.45"/>
                    </g>
                    <circle cx="146" cy="112" r="2.8" fill="#f6d98e" fill-opacity="0.5"/>
                    <circle cx="88" cy="64" r="2" fill="#ffffff" fill-opacity="0.45"/>
                </svg>
            @elseif ($themeKey === 'lunar_new_year')
                <svg class="thematic-ornament-svg thematic-ornament-svg--left" viewBox="0 0 240 160" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <path d="M12 18H112M12 18V82M24 28H92M24 28V68" stroke="#f7d06b" stroke-opacity="0.34" stroke-width="1.2" stroke-linecap="round"/>
                    <path d="M40 88C52 88 58 78 68 78C78 78 82 86 94 86C106 86 112 76 124 76C134 76 140 82 146 82" stroke="#f7d06b" stroke-opacity="0.44" stroke-width="1.4" stroke-linecap="round"/>
                    <path d="M62 98C74 98 80 90 92 90C104 90 110 96 120 96" stroke="#f7d06b" stroke-opacity="0.3" stroke-width="1.1" stroke-linecap="round"/>
                    <circle cx="152" cy="44" r="3" fill="#f7d06b" fill-opacity="0.46"/>
                    <circle cx="122" cy="54" r="2" fill="#f7d06b" fill-opacity="0.38"/>
                </svg>
                <svg class="thematic-ornament-svg thematic-ornament-svg--right" viewBox="0 0 240 180" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <path d="M228 18H126M228 18V76" stroke="#f7d06b" stroke-opacity="0.32" stroke-width="1.2" stroke-linecap="round"/>
                    <line x1="178" y1="18" x2="178" y2="52" stroke="#f7d06b" stroke-opacity="0.52" stroke-width="1.3"/>
                    <rect x="166" y="52" width="24" height="6" rx="2" fill="#f7d06b" fill-opacity="0.58"/>
                    <ellipse cx="178" cy="84" rx="24" ry="27" stroke="#f7d06b" stroke-opacity="0.58" stroke-width="1.5" fill="#f7d06b" fill-opacity="0.1"/>
                    <ellipse cx="178" cy="84" rx="12" ry="27" stroke="#f7d06b" stroke-opacity="0.36" stroke-width="1.1"/>
                    <line x1="178" y1="57" x2="178" y2="111" stroke="#f7d06b" stroke-opacity="0.32" stroke-width="1"/>
                    <rect x="168" y="110" width="20" height="5" rx="2" fill="#f7d06b" fill-opacity="0.56"/>
                    <line x1="178" y1="115" x2="178" y2="140" stroke="#f7d06b" stroke-opacity="0.5" stroke-width="1.3"/>
                    <circle cx="178" cy="123" r="3" fill="#f7d06b" fill-opacity="0.6"/>
                    <line x1="126" y1="18" x2="126" y2="42" stroke="#f7d06b" stroke-opacity="0.4" stroke-width="1.1"/>
                    <ellipse cx="126" cy="58" rx="13" ry="15" stroke="#f7d06b" stroke-opacity="0.46" stroke-width="1.2" fill="#f7d06b" fill-opacity="0.08"/>
                    <line x1="126" y1="73" x2="126" y2="90" stroke="#f7d06b" stroke-opacity="0.38" stroke-width="1.1"/>
                </svg>
            @elseif ($themeKey === 'ramadan')
                <svg class="thematic-ornament-svg thematic-ornament-svg--left" viewBox="0 0 240 160" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <path d="M58 26C42 32 32 48 34 66C36 86 54 100 74 96C84 94 92 88 96 80C86 84 74 82 65 73C56 64 54 50 60 38C62 33 65 29 69 26C65 25 61 25 58 26Z" stroke="#f4d58d" stroke-opacity="0.54" stroke-width="1.4" fill="#f4d58d" fill-opacity="0.14"/>
                    <g transform="translate(106 46)">
                        <path d="M0 -13L3.5 -3.5L13 0L3.5 3.5L0 13L-3.5 3.5L-13 0L-3.5 -3.5Z" fill="#f4d58d" fill-opacity="0.52"/>
                        <rect x="-6.5" y="-6.5" width="13" height="13" stroke="#f4d58d" stroke-opacity="0.35" stroke-width="1" transform="rotate(45)"/>
                    </g>
                    <path d="M16 124C52 108 88 104 134 114" stroke="#f4d58d" stroke-opacity="0.28" stroke-width="1.1" stroke-dasharray="3 5"/>
                    <circle cx="144" cy="70" r="2.5" fill="#f4d58d" fill-opacity="0.45"/>
                </svg>
                <svg class="thematic-ornament-svg thematic-ornament-svg--right" viewBox="0 0 240 180" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <line x1="176" y1="0" x2="176" y2="48" stroke="#f4d58d" stroke-opacity="0.48" stroke-width="1.2"/>
                    <path d="M164 56L176 46L188 56L194 74L188 106L176 118L164 106L158 74Z" stroke="#f4d58d" stroke-opacity="0.56" stroke-width="1.4" fill="#f4d58d" fill-opacity="0.1"/>
                    <path d="M168 62H184M165 100H187M176 58V108" stroke="#f4d58d" stroke-opacity="0.34" stroke-width="1"/>
                    <circle cx="176" cy="82" r="5" fill="#f4d58d" fill-opacity="0.44"/>
                    <line x1="122" y1="0" x2="122" y2="34" stroke="#f4d58d" stroke-opacity="0.38" stroke-width="1.1"/>
                    <path d="M114 40L122 33L130 40L134 52L130 70L122 78L114 70L110 52Z" stroke="#f4d58d" stroke-opacity="0.44" stroke-width="1.2" fill="#f4d58d" fill-opacity="0.08"/>
                    <circle cx="122" cy="56" r="3" fill="#f4d58d" fill-opacity="0.42"/>
                    <circle cx="88" cy="44" r="2.2" fill="#f4d58d" fill-opacity="0.45"/>
                </svg>
            @elseif ($themeKey === 'easter')
                <svg class="thematic-ornament-svg thematic-ornament-svg--left" viewBox="0 0 240 160" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <path d="M-6 126C38 104 72 72 96 28" stroke="#f5d78e" stroke-opacity="0.38" stroke-width="1.3" stroke-linecap="round"/>
                    <path d="M56 76C42 54 46 34 62 24C74 36 74 56 56 76Z" stroke="#f5d78e" stroke-opacity="0.5" stroke-width="1.3" fill="#ffffff" fill-opacity="0.08"/>
                    <path d="M56 76C76 62 96 66 108 82C94 94 74 92 56 76Z" stroke="#f5d78e" stroke-opacity="0.48" stroke-width="1.3" fill="#f5d78e" fill-opacity="0.1"/>
                    <path d="M56 76C34 74 20 84 14 100C30 104 46 94 56 76Z" stroke="#f5d78e" stroke-opacity="0.42" stroke-width="1.2" fill="#ffffff" fill-opacity="0.06"/>
                    <circle cx="58" cy="74" r="3.5" fill="#f5d78e" fill-opacity="0.62"/>
                    <circle cx="126" cy="48" r="2.4" fill="#f5d78e" fill-opacity="0.46"/>
                </svg>
                <svg class="thematic-ornament-svg thematic-ornament-svg--right" viewBox="0 0 240 180" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <path d="M246 130C202 108 168 74 144 28" stroke="#f5d78e" stroke-opacity="0.38" stroke-width="1.3" stroke-linecap="round"/>
                    <g transform="translate(182 72)">
                        <path d="M0 -34V34M-34 0H34M-22 -22L22 22M22 -22L-22 22" stroke="#f5d78e" stroke-opacity="0.28" stroke-width="1.1" stroke-linecap="round"/>
                        <path d="M0 -24C10 -12 10 12 0 24C-10 12 -10 -12 0 -24Z" stroke="#f5d78e" stroke-opacity="0.52" stroke-width="1.3" fill="#ffffff" fill-opacity="0.09"/>
                        <path d="M-24 0C-12 -10 12 -10 24 0C12 10 -12 10 -24 0Z" stroke="#f5d78e" stroke-opacity="0.52" stroke-width="1.3" fill="#f5d78e" fill-opacity="0.1"/>
                        <circle cx="0" cy="0" r="4" fill="#f5d78e" fill-opacity="0.65"/>
                    </g>
                    <circle cx="118" cy="52" r="2.4" fill="#f5d78e" fill-opacity="0.48"/>
                </svg>
            @elseif ($themeKey === 'independence')
                <svg class="thematic-ornament-svg thematic-ornament-svg--left" viewBox="0 0 240 160" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <path d="M-10 22C42 40 96 42 154 20C180 10 202 8 224 12" stroke="#ffffff" stroke-opacity="0.48" stroke-width="4" stroke-linecap="round"/>
                    <path d="M-10 34C42 52 96 54 154 32C180 22 202 20 224 24" stroke="#f5d07a" stroke-opacity="0.52" stroke-width="1.4" stroke-linecap="round"/>
                    <g transform="translate(56 80)">
                        <path d="M0 -18L4.5 -5.5L18 -5.5L7 2.5L11 16L0 8L-11 16L-7 2.5L-18 -5.5L-4.5 -5.5Z" fill="#f5d07a" fill-opacity="0.48"/>
                    </g>
                    <circle cx="114" cy="68" r="2.6" fill="#ffffff" fill-opacity="0.5"/>
                </svg>
                <svg class="thematic-ornament-svg thematic-ornament-svg--right" viewBox="0 0 240 180" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <path d="M250 22C198 40 144 42 86 20C60 10 38 8 16 12" stroke="#ffffff" stroke-opacity="0.48" stroke-width="4" stroke-linecap="round"/>
                    <path d="M250 34C198 52 144 54 86 32C60 22 38 20 16 24" stroke="#f5d07a" stroke-opacity="0.52" stroke-width="1.4" stroke-linecap="round"/>
                    <g transform="translate(178 88)">
                        <circle cx="0" cy="0" r="24" stroke="#f5d07a" stroke-opacity="0.4" stroke-width="1.2" stroke-dasharray="3 4"/>
                        <path d="M0 -17L4.2 -5.2L17 -5.2L6.6 2.4L10.4 15L0 7.6L-10.4 15L-6.6 2.4L-17 -5.2L-4.2 -5.2Z" fill="#f5d07a" fill-opacity="0.54"/>
                    </g>
                    <circle cx="120" cy="66" r="2.6" fill="#ffffff" fill-opacity="0.48"/>
                </svg>
            @endif
        </div>
    @elseif ($zone === 'footer-accent')
        <div class="thematic-footer-accent" aria-hidden="true">
            <span class="thematic-footer-line"></span>
            @if ($themeKey === 'ramadan')
                <svg class="thematic-footer-star" viewBox="0 0 64 24" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <circle cx="10" cy="12" r="2" fill="#f4d58d" fill-opacity="0.65"/>
                    <path d="M35 4C29.5 4.8 26 8.2 26 12C26 15.8 29.5 19.2 35 20C31.5 18.2 30.2 15.2 30.2 12C30.2 8.8 31.5 5.8 35 4Z" fill="#f4d58d"/>
                    <path d="M38 7.5L39.4 10.6L42.5 12L39.4 13.4L38 16.5L36.6 13.4L33.5 12L36.6 10.6Z" fill="#f4d58d"/>
                    <circle cx="54" cy="12" r="2" fill="#f4d58d" fill-opacity="0.65"/>
                </svg>
            @elseif ($themeKey === 'lunar_new_year')
                <svg class="thematic-footer-star" viewBox="0 0 64 24" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <circle cx="10" cy="12" r="2" fill="#f7d06b" fill-opacity="0.65"/>
                    <rect x="24" y="4" width="16" height="16" rx="2" stroke="#f7d06b" stroke-width="1.4" transform="rotate(45 32 12)"/>
                    <circle cx="32" cy="12" r="3" fill="#f7d06b"/>
                    <circle cx="54" cy="12" r="2" fill="#f7d06b" fill-opacity="0.65"/>
                </svg>
            @elseif ($themeKey === 'easter')
                <svg class="thematic-footer-star" viewBox="0 0 64 24" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <circle cx="10" cy="12" r="2" fill="#f5d78e" fill-opacity="0.65"/>
                    <path d="M32 3C35.5 7 35.5 17 32 21C28.5 17 28.5 7 32 3Z" fill="#f5d78e" fill-opacity="0.9"/>
                    <path d="M23 12C27 8.5 37 8.5 41 12C37 15.5 27 15.5 23 12Z" fill="#f5d78e" fill-opacity="0.72"/>
                    <circle cx="54" cy="12" r="2" fill="#f5d78e" fill-opacity="0.65"/>
                </svg>
            @elseif ($themeKey === 'independence')
                <svg class="thematic-footer-star" viewBox="0 0 64 24" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <circle cx="10" cy="12" r="2" fill="#ffffff" fill-opacity="0.7"/>
                    <path d="M32 2.5L34.5 9.2L41.5 9.2L35.8 13.3L38 20L32 15.8L26 20L28.2 13.3L22.5 9.2L29.5 9.2Z" fill="#f5d07a"/>
                    <circle cx="54" cy="12" r="2" fill="#ffffff" fill-opacity="0.7"/>
                </svg>
            @else
                <svg class="thematic-footer-star" viewBox="0 0 64 24" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <circle cx="10" cy="12" r="2.2" fill="#f7d983" fill-opacity="0.65"/>
                    <path d="M32 2L34.4 9.2L41.5 12L34.4 14.8L32 22L29.6 14.8L22.5 12L29.6 9.2Z" fill="#f7d983"/>
                    <circle cx="54" cy="12" r="2.2" fill="#f7d983" fill-opacity="0.65"/>
                </svg>
            @endif
            <span class="thematic-footer-line"></span>
        </div>
    @elseif ($zone === 'modal-artwork')
        <div class="thematic-modal-svg-stage" aria-hidden="true">
            @if ($themeKey === 'christmas')
                <svg class="thematic-modal-svg" viewBox="0 0 640 240" preserveAspectRatio="xMidYMid slice" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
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
                    <path d="M16 196C72 178 124 182 176 206" stroke="#86efac" stroke-opacity="0.34" stroke-width="1.6" stroke-linecap="round"/>
                    <path d="M44 190L36 172M68 186L66 168M94 186L98 168M122 190L130 174M148 197L158 184" stroke="#86efac" stroke-opacity="0.38" stroke-width="1.4" stroke-linecap="round"/>
                    <path d="M624 196C568 178 516 182 464 206" stroke="#86efac" stroke-opacity="0.34" stroke-width="1.6" stroke-linecap="round"/>
                    <path d="M596 190L604 172M572 186L574 168M546 186L542 168M518 190L510 174M492 197L482 184" stroke="#86efac" stroke-opacity="0.38" stroke-width="1.4" stroke-linecap="round"/>
                    <line x1="120" y1="16" x2="120" y2="72" stroke="#f7d983" stroke-opacity="0.5" stroke-width="1.2"/>
                    <circle cx="120" cy="92" r="19" stroke="#f7d983" stroke-opacity="0.65" stroke-width="1.5" fill="#f7d983" fill-opacity="0.1"/>
                    <path d="M120 79L123 89L133 92L123 95L120 105L117 95L107 92L117 89Z" fill="#f7d983" fill-opacity="0.65"/>
                    <line x1="520" y1="16" x2="520" y2="72" stroke="#f7d983" stroke-opacity="0.5" stroke-width="1.2"/>
                    <circle cx="520" cy="92" r="19" stroke="#f7d983" stroke-opacity="0.65" stroke-width="1.5" fill="#f7d983" fill-opacity="0.1"/>
                    <path d="M520 79L523 89L533 92L523 95L520 105L517 95L507 92L517 89Z" fill="#f7d983" fill-opacity="0.65"/>
                    <path d="M236 184C236 112 272 60 320 60C368 60 404 112 404 184" stroke="#f7d983" stroke-opacity="0.35" stroke-width="1.2" stroke-dasharray="4 5"/>
                    <g transform="translate(320 112)">
                        <path d="M0 -48L7.5 -11.5L42 0L7.5 11.5L0 48L-7.5 11.5L-42 0L-7.5 -11.5Z" fill="#f7d983"/>
                        <path d="M0 -30L4.8 -7.2L26 0L4.8 7.2L0 30L-4.8 7.2L-26 0L-4.8 -7.2Z" fill="#fffbeb"/>
                        <path d="M-21 -21L-4 -4M21 -21L4 -4M-21 21L-4 4M21 21L4 4" stroke="#f7d983" stroke-opacity="0.72" stroke-width="1.5" stroke-linecap="round"/>
                    </g>
                    <circle cx="206" cy="64" r="2.5" fill="#fffbeb" fill-opacity="0.65"/>
                    <circle cx="434" cy="64" r="2.5" fill="#fffbeb" fill-opacity="0.65"/>
                </svg>
            @elseif ($themeKey === 'new_year')
                <svg class="thematic-modal-svg" viewBox="0 0 640 240" preserveAspectRatio="xMidYMid slice" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <defs>
                        <linearGradient id="rsesNyBg" x1="0" y1="0" x2="640" y2="240" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#0b1c38"/>
                            <stop offset="52%" stop-color="#1b365d"/>
                            <stop offset="100%" stop-color="#0b1c38"/>
                        </linearGradient>
                        <radialGradient id="rsesNyHalo" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(320 120) rotate(90) scale(96 155)">
                            <stop offset="0%" stop-color="#f6d98e" stop-opacity="0.34"/>
                            <stop offset="100%" stop-color="#f6d98e" stop-opacity="0"/>
                        </radialGradient>
                    </defs>
                    <rect width="640" height="240" fill="url(#rsesNyBg)"/>
                    <ellipse cx="320" cy="120" rx="160" ry="96" fill="url(#rsesNyHalo)"/>
                    <rect x="16" y="16" width="608" height="208" rx="14" stroke="#f6d98e" stroke-opacity="0.35" stroke-width="1.2"/>
                    <circle cx="320" cy="120" r="76" stroke="#f6d98e" stroke-opacity="0.32" stroke-width="1.2" stroke-dasharray="3 6"/>
                    <circle cx="320" cy="120" r="56" stroke="#f6d98e" stroke-opacity="0.45" stroke-width="1.2"/>
                    <g transform="translate(320 120)">
                        <path d="M0 -50L7 -12L46 0L7 12L0 50L-7 12L-46 0L-7 -12Z" fill="#f6d98e"/>
                        <path d="M-26 -26L26 26M26 -26L-26 26" stroke="#fffbeb" stroke-opacity="0.62" stroke-width="1.6" stroke-linecap="round"/>
                        <circle cx="0" cy="0" r="8" fill="#fffbeb"/>
                    </g>
                    <g transform="translate(132 104)">
                        <path d="M0 -24L3.5 -6L22 0L3.5 6L0 24L-3.5 6L-22 0L-3.5 -6Z" fill="#f6d98e" fill-opacity="0.62"/>
                    </g>
                    <g transform="translate(508 104)">
                        <path d="M0 -24L3.5 -6L22 0L3.5 6L0 24L-3.5 6L-22 0L-3.5 -6Z" fill="#f6d98e" fill-opacity="0.62"/>
                    </g>
                    <circle cx="198" cy="64" r="2.6" fill="#fffbeb" fill-opacity="0.7"/>
                    <circle cx="442" cy="64" r="2.6" fill="#fffbeb" fill-opacity="0.7"/>
                    <circle cx="212" cy="178" r="2.2" fill="#f6d98e" fill-opacity="0.62"/>
                    <circle cx="428" cy="178" r="2.2" fill="#f6d98e" fill-opacity="0.62"/>
                </svg>
            @elseif ($themeKey === 'lunar_new_year')
                <svg class="thematic-modal-svg" viewBox="0 0 640 240" preserveAspectRatio="xMidYMid slice" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <defs>
                        <linearGradient id="rsesLnyBg" x1="0" y1="0" x2="640" y2="240" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#5e0910"/>
                            <stop offset="50%" stop-color="#8f1119"/>
                            <stop offset="100%" stop-color="#5e0910"/>
                        </linearGradient>
                        <radialGradient id="rsesLnyHalo" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(320 118) rotate(90) scale(92 150)">
                            <stop offset="0%" stop-color="#f7d06b" stop-opacity="0.34"/>
                            <stop offset="100%" stop-color="#f7d06b" stop-opacity="0"/>
                        </radialGradient>
                    </defs>
                    <rect width="640" height="240" fill="url(#rsesLnyBg)"/>
                    <ellipse cx="320" cy="118" rx="154" ry="92" fill="url(#rsesLnyHalo)"/>
                    <rect x="16" y="16" width="608" height="208" rx="14" stroke="#f7d06b" stroke-opacity="0.4" stroke-width="1.3"/>
                    <rect x="26" y="26" width="588" height="188" rx="10" stroke="#f7d06b" stroke-opacity="0.22" stroke-width="1"/>
                    <line x1="320" y1="16" x2="320" y2="56" stroke="#f7d06b" stroke-opacity="0.65" stroke-width="1.6"/>
                    <rect x="302" y="56" width="36" height="8" rx="2.5" fill="#f7d06b"/>
                    <ellipse cx="320" cy="114" rx="46" ry="50" stroke="#f7d06b" stroke-width="2" fill="#f7d06b" fill-opacity="0.14"/>
                    <ellipse cx="320" cy="114" rx="24" ry="50" stroke="#f7d06b" stroke-opacity="0.52" stroke-width="1.3"/>
                    <line x1="320" y1="64" x2="320" y2="164" stroke="#f7d06b" stroke-opacity="0.42" stroke-width="1.2"/>
                    <rect x="305" y="163" width="30" height="7" rx="2" fill="#f7d06b"/>
                    <line x1="320" y1="170" x2="320" y2="204" stroke="#f7d06b" stroke-opacity="0.72" stroke-width="1.8"/>
                    <circle cx="320" cy="180" r="4" fill="#f7d06b"/>
                    <line x1="136" y1="16" x2="136" y2="62" stroke="#f7d06b" stroke-opacity="0.52" stroke-width="1.2"/>
                    <ellipse cx="136" cy="92" rx="22" ry="26" stroke="#f7d06b" stroke-opacity="0.62" stroke-width="1.4" fill="#f7d06b" fill-opacity="0.1"/>
                    <line x1="136" y1="118" x2="136" y2="146" stroke="#f7d06b" stroke-opacity="0.5" stroke-width="1.2"/>
                    <line x1="504" y1="16" x2="504" y2="62" stroke="#f7d06b" stroke-opacity="0.52" stroke-width="1.2"/>
                    <ellipse cx="504" cy="92" rx="22" ry="26" stroke="#f7d06b" stroke-opacity="0.62" stroke-width="1.4" fill="#f7d06b" fill-opacity="0.1"/>
                    <line x1="504" y1="118" x2="504" y2="146" stroke="#f7d06b" stroke-opacity="0.5" stroke-width="1.2"/>
                    <path d="M56 184C72 184 78 172 92 172C106 172 112 182 126 182C138 182 144 174 156 174" stroke="#f7d06b" stroke-opacity="0.46" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M584 184C568 184 562 172 548 172C534 172 528 182 514 182C502 182 496 174 484 174" stroke="#f7d06b" stroke-opacity="0.46" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            @elseif ($themeKey === 'ramadan')
                <svg class="thematic-modal-svg" viewBox="0 0 640 240" preserveAspectRatio="xMidYMid slice" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <defs>
                        <linearGradient id="rsesRamBg" x1="0" y1="0" x2="640" y2="240" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#062b21"/>
                            <stop offset="52%" stop-color="#0d4a3a"/>
                            <stop offset="100%" stop-color="#062b21"/>
                        </linearGradient>
                        <radialGradient id="rsesRamHalo" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(320 118) rotate(90) scale(94 152)">
                            <stop offset="0%" stop-color="#f4d58d" stop-opacity="0.34"/>
                            <stop offset="100%" stop-color="#f4d58d" stop-opacity="0"/>
                        </radialGradient>
                    </defs>
                    <rect width="640" height="240" fill="url(#rsesRamBg)"/>
                    <ellipse cx="320" cy="118" rx="154" ry="94" fill="url(#rsesRamHalo)"/>
                    <rect x="16" y="16" width="608" height="208" rx="14" stroke="#f4d58d" stroke-opacity="0.36" stroke-width="1.2"/>
                    <path d="M224 224V132C224 84 268 48 320 42C372 48 416 84 416 132V224" stroke="#f4d58d" stroke-opacity="0.38" stroke-width="1.3"/>
                    <path d="M332 72C306 76 286 98 288 124C290 152 314 172 342 168C354 166 365 159 372 149C358 154 342 151 331 140C318 128 316 108 324 92C328 84 333 77 340 72C337 72 335 72 332 72Z" fill="#f4d58d"/>
                    <g transform="translate(356 104)">
                        <path d="M0 -16L4 -4L16 0L4 4L0 16L-4 4L-16 0L-4 -4Z" fill="#fffbeb"/>
                    </g>
                    <line x1="128" y1="16" x2="128" y2="66" stroke="#f4d58d" stroke-opacity="0.54" stroke-width="1.3"/>
                    <path d="M116 74L128 64L140 74L146 94L140 124L128 136L116 124L110 94Z" stroke="#f4d58d" stroke-opacity="0.65" stroke-width="1.4" fill="#f4d58d" fill-opacity="0.12"/>
                    <line x1="512" y1="16" x2="512" y2="66" stroke="#f4d58d" stroke-opacity="0.54" stroke-width="1.3"/>
                    <path d="M500 74L512 64L524 74L530 94L524 124L512 136L500 124L494 94Z" stroke="#f4d58d" stroke-opacity="0.65" stroke-width="1.4" fill="#f4d58d" fill-opacity="0.12"/>
                    <circle cx="204" cy="68" r="2.4" fill="#f4d58d" fill-opacity="0.65"/>
                    <circle cx="436" cy="68" r="2.4" fill="#f4d58d" fill-opacity="0.65"/>
                </svg>
            @elseif ($themeKey === 'easter')
                <svg class="thematic-modal-svg" viewBox="0 0 640 240" preserveAspectRatio="xMidYMid slice" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <defs>
                        <linearGradient id="rsesEasBg" x1="0" y1="0" x2="640" y2="240" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#321647"/>
                            <stop offset="52%" stop-color="#4c2669"/>
                            <stop offset="100%" stop-color="#321647"/>
                        </linearGradient>
                        <radialGradient id="rsesEasHalo" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(320 120) rotate(90) scale(96 156)">
                            <stop offset="0%" stop-color="#f5d78e" stop-opacity="0.34"/>
                            <stop offset="100%" stop-color="#f5d78e" stop-opacity="0"/>
                        </radialGradient>
                    </defs>
                    <rect width="640" height="240" fill="url(#rsesEasBg)"/>
                    <ellipse cx="320" cy="120" rx="158" ry="96" fill="url(#rsesEasHalo)"/>
                    <rect x="16" y="16" width="608" height="208" rx="14" stroke="#f5d78e" stroke-opacity="0.36" stroke-width="1.2"/>
                    <g transform="translate(320 120)">
                        <path d="M0 -68V68M-68 0H68M-46 -46L46 46M46 -46L-46 46" stroke="#f5d78e" stroke-opacity="0.28" stroke-width="1.2" stroke-linecap="round"/>
                        <path d="M0 -44C18 -22 18 22 0 44C-18 22 -18 -22 0 -44Z" stroke="#f5d78e" stroke-width="1.6" fill="#fffbeb" fill-opacity="0.16"/>
                        <path d="M-44 0C-22 -18 22 -18 44 0C22 18 -22 18 -44 0Z" stroke="#f5d78e" stroke-width="1.6" fill="#f5d78e" fill-opacity="0.2"/>
                        <circle cx="0" cy="0" r="9" fill="#f5d78e"/>
                        <circle cx="0" cy="0" r="4.5" fill="#fffbeb"/>
                    </g>
                    <path d="M84 196C132 162 178 158 222 178" stroke="#f5d78e" stroke-opacity="0.4" stroke-width="1.4" stroke-linecap="round"/>
                    <path d="M556 196C508 162 462 158 418 178" stroke="#f5d78e" stroke-opacity="0.4" stroke-width="1.4" stroke-linecap="round"/>
                    <circle cx="176" cy="76" r="2.6" fill="#fffbeb" fill-opacity="0.65"/>
                    <circle cx="464" cy="76" r="2.6" fill="#fffbeb" fill-opacity="0.65"/>
                </svg>
            @elseif ($themeKey === 'independence')
                <svg class="thematic-modal-svg" viewBox="0 0 640 240" preserveAspectRatio="xMidYMid slice" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <defs>
                        <linearGradient id="rsesIndBg" x1="0" y1="0" x2="640" y2="240" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#6b0f12"/>
                            <stop offset="52%" stop-color="#991b1b"/>
                            <stop offset="100%" stop-color="#6b0f12"/>
                        </linearGradient>
                        <radialGradient id="rsesIndHalo" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(320 120) rotate(90) scale(92 150)">
                            <stop offset="0%" stop-color="#f5d07a" stop-opacity="0.32"/>
                            <stop offset="100%" stop-color="#f5d07a" stop-opacity="0"/>
                        </radialGradient>
                    </defs>
                    <rect width="640" height="240" fill="url(#rsesIndBg)"/>
                    <ellipse cx="320" cy="120" rx="154" ry="92" fill="url(#rsesIndHalo)"/>
                    <rect x="16" y="16" width="608" height="208" rx="14" stroke="#f5d07a" stroke-opacity="0.38" stroke-width="1.2"/>
                    <path d="M16 176C124 148 214 148 320 172C426 196 516 196 624 166" stroke="#ffffff" stroke-opacity="0.6" stroke-width="7" stroke-linecap="round"/>
                    <path d="M16 190C124 162 214 162 320 186C426 210 516 210 624 180" stroke="#f5d07a" stroke-opacity="0.62" stroke-width="1.8" stroke-linecap="round"/>
                    <circle cx="320" cy="108" r="52" stroke="#f5d07a" stroke-opacity="0.45" stroke-width="1.4" stroke-dasharray="4 5"/>
                    <g transform="translate(320 108)">
                        <path d="M0 -36L9.2 -11.5L35 -11.5L14 4.8L22 30L0 14.8L-22 30L-14 4.8L-35 -11.5L-9.2 -11.5Z" fill="#f5d07a"/>
                        <path d="M0 -20L5.2 -6.5L19.5 -6.5L7.8 2.8L12.2 16.5L0 8.2L-12.2 16.5L-7.8 2.8L-19.5 -6.5L-5.2 -6.5Z" fill="#fffbeb"/>
                    </g>
                    <circle cx="176" cy="76" r="2.8" fill="#ffffff" fill-opacity="0.65"/>
                    <circle cx="464" cy="76" r="2.8" fill="#ffffff" fill-opacity="0.65"/>
                </svg>
            @endif
        </div>
    @endif
@endif

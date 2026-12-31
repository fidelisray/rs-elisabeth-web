<footer id="footer" class="pt-5 pb-3">
    <x-thematic-ornaments zone="footer-accent" />
    <div class="container">
        <div class="row g-4 g-lg-5 mb-5">
            <!-- Bagian 1: Identitas & Kontak -->
            <div class="col-lg-4 col-md-6">
                {{-- <div class="footer-header mb-4">
                    <h4 class="rs-name mb-1">RS St. Elisabeth Semarang</h4>
                    <p class="moto">Pancaran cintanya menyembuhkan derita sesama</p>
                </div> --}}
                
                <h4 class="footer-title mb-4 fs-5">{{ __('Hubungi Kami') }}</h4>
                <ul class="list-unstyled mb-4">
                    <li class="footer-list mb-1 mb-md-3 d-flex align-items-center align-items-md-start gap-3">
                        <i class="fa-solid fa-location-dot mt-md-1" style="color: var(--accent-color);"></i>
                        <a href="https://www.google.com/maps?q=Rumah+Sakit+St.+Elisabeth+Semarang" target="_blank" rel="noopener noreferrer">Jl. Kawi No.1, Semarang, Jawa Tengah</a>
                    </li>
                    <li class="footer-list mb-1 mb-md-3 d-flex align-items-center align-items-md-start gap-3">
                        <i class="fa-solid fa-phone mt-md-1" style="color: var(--accent-color);"></i>
                        <a href="tel:0248502244">(024) 8502244</a>
                    </li>
                    <li class="footer-list mb-1 mb-md-3 d-flex align-items-center align-items-md-start gap-3">
                        <i class="fa-solid fa-headset mt-md-1" style="color: var(--accent-color);"></i>
                        <a href="tel:0248310076">(024) 8310076 / 8310035</a>
                    </li>
                    <li class="footer-list mb-1 mb-md-3 d-flex align-items-center align-items-md-start gap-3">
                        <i class="fa-solid fa-envelope mt-md-1" style="color: var(--accent-color);"></i>
                        <a href="mailto:sekretariat@365.rs-elisabeth.com">sekretariat@365.rs-elisabeth.com</a>
                    </li>
                </ul>

                <div class="social-media d-flex gap-3">
                    @include('components.social-links')
                </div>
            </div>

            <!-- Bagian 2: Tautan Cepat (2 Kolom) -->
            <div class="col-lg-4 col-md-6">
                <h4 class="footer-title mb-4 fs-5">{{ __('Tautan Cepat') }}</h4>
                <div class="row">
                    <div class="col-6">
                        <ul class="list-unstyled">
                            <li class="footer-list mb-1 mb-md-3"><a href="{{{ route('tentang-kami.index') }}}"><i class="fa-solid fa-angle-right me-2" style="color: var(--accent-color); font-size: 0.8rem;"></i> {{ __('Tentang Kami') }}</a></li>
                            <li class="footer-list mb-1 mb-md-3"><a href="{{{ route('news.index') }}}"><i class="fa-solid fa-angle-right me-2" style="color: var(--accent-color); font-size: 0.8rem;"></i> {{ __('ElisaNews') }}</a></li>
                            <li class="footer-list mb-1 mb-md-3"><a href="{{{ route('promotions.index') }}}"><i class="fa-solid fa-angle-right me-2" style="color: var(--accent-color); font-size: 0.8rem;"></i> {{ __('Promo Menarik') }}</a></li>
                            <li class="footer-list mb-1 mb-md-3"><a href="{{{ route('online-library.index') }}}"><i class="fa-solid fa-angle-right me-2" style="color: var(--accent-color); font-size: 0.8rem;"></i> {{ __('Perpustakaan Online') }}</a></li>
                        </ul>
                    </div>
                    <div class="col-6">
                        <ul class="list-unstyled">
                            <li class="footer-list mb-1 mb-md-3"><a href="{{{ route('articles.index') }}}"><i class="fa-solid fa-angle-right me-2" style="color: var(--accent-color); font-size: 0.8rem;"></i> {{ __('Artikel') }}</a></li>
                            <li class="footer-list mb-1 mb-md-3"><a href="{{{ route('customer-information.index') }}}"><i class="fa-solid fa-angle-right me-2" style="color: var(--accent-color); font-size: 0.8rem;"></i> {{ __('Info Pelanggan') }}</a></li>
                            <li class="footer-list mb-1 mb-md-3"><a href="{{{ route('glossary.index') }}}"><i class="fa-solid fa-angle-right me-2" style="color: var(--accent-color); font-size: 0.8rem;"></i> {{ __('Kamus Medis') }}</a></li>
                            <li class="footer-list mb-1 mb-md-3"><a href="{{{ route('feedback.index') }}}"><i class="fa-solid fa-angle-right me-2" style="color: var(--accent-color); font-size: 0.8rem;"></i> {{ __('Kritik & Saran') }}</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Bagian 3: Aplikasi Elisameds -->
            <div class="col-lg-4 col-md-12">
                <h4 class="footer-title mb-4 fs-5">{{ __('Aplikasi Elisameds') }}</h4>
                <div class="elisameds-card p-4 rounded-4">
                    <p class="elisameds-desc mb-4">
                        {{ __('Permudah urusan kesehatan Anda. Unduh aplikasi Mobile RS St. Elisabeth Semarang sekarang juga untuk layanan pendaftaran dan riwayat medis yang lebih cepat & praktis.') }}
                    </p>
                    <div class="footer-store-links">
                        <a
                            href="https://play.google.com/store/apps/details?id=com.elisameds.app"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="{{ __('Unduh aplikasi Elisameds di Google Play Store') }}"
                            class="footer-store-btn google-play-btn"
                        >
                            <i class="fa-brands fa-google-play" aria-hidden="true"></i>
                        </a>
                        <a
                            href="https://apps.apple.com/id/app/elisameds/id6748007776"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="{{ __('Unduh aplikasi Elisameds di App Store') }}"
                            class="footer-store-btn app-store-btn"
                        >
                            <i class="fa-brands fa-apple" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Catatan penggunaan data pribadi -->
        <p class="mb-4 small" style="color: rgba(255,255,255,0.7);">
            {{ __('Data yang Anda kirim melalui formulir di situs ini digunakan untuk menanggapi permintaan Anda dan meningkatkan pelayanan rumah sakit. Pertanyaan tentang data Anda dapat disampaikan ke Layanan Pelanggan (024) 8310076.') }}
        </p>

        <!-- Bagian 4: Copyright & Credits -->
        <div class="row align-items-center py-4" style="border-top: 1px solid rgba(255,255,255,0.1);">
            <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                <p class="mb-0 small" style="color: rgba(255,255,255,0.7);">
                    &copy; 2026 <strong>Rumah Sakit Santa Elisabeth Semarang</strong>. {{ __('Hak Cipta Dilindungi.') }}
                </p>
            </div>
            <div class="col-md-6 text-center text-md-end">
                <p class="mb-0 small" style="color: rgba(255,255,255,0.5); font-size: 0.85rem;">
                    Designed & Developed with <i class="fa-solid fa-heart text-danger mx-1"></i> by <strong>Elisa Softworks</strong>
                </p>
            </div>
        </div>
    </div>
</footer>

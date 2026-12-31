@php
    $pageDescription = __('Kritik, saran, dan masukan Anda sangat berharga bagi kami dalam menjaga komitmen mutu pelayanan medis dan kenyamanan pasien di RS St. Elisabeth Semarang.');
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ ($activeSiteTheme ?? null)?->themeKey ?? 'default' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('components.seo-meta', [
        'title' => __('Kritik & Saran') . ' - RS St. Elisabeth Semarang',
        'seoDescription' => $pageDescription,
    ])
    @vite([
        'resources/css/vendor.css',
        'resources/css/footer.css',
        'resources/js/components/back-to-top.js',
        'resources/css/style.css',
        'resources/css/btn-accent.css',
        'resources/css/navbar-dropdown.css',
        'resources/css/top-bar.css',
        'resources/css/search-and-quick-access.css',
        'resources/css/feedback.css'
    ])
</head>
<body>

    @include('components.navbar')

    <main id="main-content" tabindex="-1" class="feedback-page-wrapper">

        @include('components.hero-section', [
            'badgeIcon' => 'fa-solid fa-comment-medical',
            'badgeText' => __('Suara Pelanggan'),
            'title' => __('Formulir Keluhan & Masukan Pasien'),
            'subtitle' => $pageDescription,
            'breadcrumbs' => [
                ['label' => __('Beranda'), 'url' => url('/')],
                ['label' => __('Kritik & Saran')],
            ],
        ])

        <!-- 2. Form Container Section -->
        <section class="feedback-container">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-10 col-xl-9">

                        {{-- TAMPILAN SUKSES SETELAH SUBMIT --}}
                        @if(session('feedback_success'))
                        <div class="feedback-main-card feedback-success-card">
                            <div class="success-icon-badge">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            <h2 class="fw-bold mb-2 text-dark">{{ __('Terima Kasih Atas Masukan Anda') }}</h2>
                            <p class="text-muted mb-3 mx-auto" style="max-width: 580px;">
                                {{ session('feedback_message') ?? __('Keluhan dan masukan Anda telah berhasil kami terima. Tim Customer Care kami akan segera menindaklanjuti informasi ini dengan penuh perhatian.') }}
                            </p>

                            @if(session('ticket_number'))
                            <div class="success-ticket-box">
                                <div class="ticket-number-label">{{ __('Nomor Tiket Pengaduan') }}</div>
                                <div class="ticket-number-code">{{ session('ticket_number') }}</div>
                                <small class="text-muted d-block mt-1">
                                    {{ __('Simpan nomor tiket ini untuk keperluan pengecekan status atau konfirmasi lebih lanjut.') }}
                                </small>
                            </div>
                            @endif

                            <div class="mt-4 d-flex flex-wrap justify-content-center gap-3">
                                <a href="{{ route('feedback.index') }}" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-semibold">
                                    <i class="fa-solid fa-pen me-2"></i>{{ __('Kirim Masukan Lainnya') }}
                                </a>
                                <a href="https://wa.me/{{ config('services.whatsapp.number') }}" target="_blank" rel="noopener noreferrer" class="btn btn-success rounded-pill px-4 py-2 fw-semibold">
                                    <i class="fa-brands fa-whatsapp me-2"></i>{{ __('Chat Customer Care') }}
                                </a>
                                <a href="{{ url('/') }}" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">
                                    <i class="fa-solid fa-house me-2"></i>{{ __('Kembali ke Beranda') }}
                                </a>
                            </div>
                        </div>

                        {{-- FORMULIR PENGISIAN --}}
                        @else
                        <div class="feedback-main-card">

                            {{-- Pesan Error Global / Flash --}}
                            @if(session('feedback_error'))
                            <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4" role="alert">
                                <i class="fa-solid fa-circle-exclamation me-2"></i>
                                {{ session('feedback_error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Tutup') }}"></button>
                            </div>
                            @endif

                            @if($errors->any())
                            <div class="alert alert-danger rounded-3 mb-4">
                                <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i>{{ __('Mohon periksa kembali isian formulir Anda:') }}</div>
                                <ul class="mb-0 ps-3">
                                    @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            @endif

                            <form
                                action="{{ route('feedback.store') }}"
                                method="POST"
                                id="patientFeedbackForm"
                                novalidate
                                data-msg-reporter-required="{{ __('Nama pelapor wajib diisi.') }}"
                                data-msg-reporter-min="{{ __('Nama pelapor minimal 2 karakter.') }}"
                                data-msg-patient-required="{{ __('Nama pasien wajib diisi.') }}"
                                data-msg-patient-min="{{ __('Nama pasien minimal 2 karakter.') }}"
                                data-msg-name-format="{{ __("Nama hanya boleh berisi huruf, spasi, dan tanda baca nama umum (., '-).") }}"
                                data-msg-phone-required="{{ __('Nomor telepon / WhatsApp wajib diisi.') }}"
                                data-msg-phone-format="{{ __('Nomor telepon / WhatsApp tidak valid. Sertakan kode area untuk telepon rumah (contoh: 024 8310076) atau kode negara untuk nomor luar negeri (contoh: +65).') }}"
                                data-msg-relation-required="{{ __('Hubungan dengan pasien wajib dipilih.') }}"
                                data-msg-relation-other-required="{{ __('Mohon sebutkan jenis hubungan lainnya dengan pasien.') }}"
                                data-msg-categories-required="{{ __('Mohon pilih minimal satu kategori keluhan.') }}"
                                data-msg-detail-required="{{ __('Mohon jelaskan rincian keluhan Anda.') }}"
                                data-msg-detail-min="{{ __('Penjelasan keluhan minimal 10 karakter agar informasi dapat dipahami dengan baik.') }}"
                                data-msg-solution-required="{{ __('Mohon tuliskan solusi yang Anda harapkan dari rumah sakit.') }}"
                                data-msg-solution-min="{{ __('Harapan solusi minimal 5 karakter.') }}"
                                data-msg-unsafe-input="{{ __('Input mengandung pola karakter yang tidak diizinkan. Mohon periksa kembali isian Anda.') }}"
                            >
                                @csrf

                                {{-- Honeypot anti-spam (tidak terlihat oleh manusia) --}}
                                <div style="display: none !important;" aria-hidden="true">
                                    <label for="hp_website">Leave this empty</label>
                                    <input type="text" name="hp_website" id="hp_website" tabindex="-1" autocomplete="off">
                                </div>

                                <!-- BAGIAN 1: IDENTITAS PELAPOR & PASIEN -->
                                <div class="feedback-step-header">
                                    <span class="step-number">1</span>
                                    <h2 class="step-title">{{ __('Identitas Pelapor & Pasien') }}</h2>
                                </div>

                                <div class="row g-3 mb-4">
                                    <!-- Nama Pelapor -->
                                    <div class="col-md-6">
                                        <label for="reporter_name" class="feedback-label">
                                            {{ __('Nama Pelapor') }} <span class="text-danger">*</span>
                                        </label>
                                        <input type="text"
                                               name="reporter_name"
                                               id="reporter_name"
                                               maxlength="150"
                                               autocomplete="name"
                                               class="form-control feedback-input @error('reporter_name') is-invalid @enderror"
                                               placeholder="{{ __('Contoh: Maria Kristina') }}"
                                               value="{{ old('reporter_name') }}"
                                               aria-describedby="reporterNameError"
                                               required>
                                        <div id="reporterNameError" class="invalid-feedback" style="color: #b91c1c;" data-error-for="reporter_name" role="alert">@error('reporter_name'){{ $message }}@enderror</div>
                                    </div>

                                    <!-- No Telepon Pelapor -->
                                    <div class="col-md-6">
                                        <label for="phone_number" class="feedback-label">
                                            {{ __('No Telepon / WhatsApp') }} <span class="text-danger">*</span>
                                        </label>
                                        <input type="tel"
                                               inputmode="tel"
                                               name="phone_number"
                                               id="phone_number"
                                               maxlength="20"
                                               autocomplete="tel"
                                               class="form-control feedback-input @error('phone_number') is-invalid @enderror"
                                               placeholder="{{ __('Contoh: 081234567890') }}"
                                               value="{{ old('phone_number') }}"
                                               aria-describedby="feedbackPhoneHint feedbackPhoneError"
                                               required>
                                        <div id="feedbackPhoneHint" class="feedback-helper-text">{{ __('Gunakan nomor aktif yang bisa dihubungi. Sertakan kode area untuk telepon rumah atau kode negara untuk nomor luar negeri.') }}</div>
                                        <div id="feedbackPhoneError" class="invalid-feedback" style="color: #b91c1c;" data-error-for="phone_number" role="alert">@error('phone_number'){{ $message }}@enderror</div>
                                    </div>

                                    <!-- Hubungan dengan Pasien -->
                                    <div class="col-12 mt-3">
                                        <div class="feedback-label" id="relationLabel">
                                            {{ __('Hubungan dengan Pasien') }} <span class="text-danger">*</span>
                                        </div>
                                        <div class="relation-pills-group" role="radiogroup" aria-labelledby="relationLabel" aria-describedby="relationError" aria-required="true">
                                            @foreach($relations as $rel)
                                            <label class="relation-pill-label">
                                                <input type="radio" 
                                                       name="relation_to_patient" 
                                                       value="{{ $rel }}" 
                                                       class="relation-pill-input"
                                                       {{ old('relation_to_patient') === $rel ? 'checked' : '' }}
                                                       required>
                                                <span class="relation-pill-btn">
                                                    {{ __($rel) }}
                                                </span>
                                            </label>
                                            @endforeach
                                        </div>
                                        <div id="relationError" class="small mt-1 feedback-group-error @if(!$errors->has('relation_to_patient')) d-none @endif" style="color: #b91c1c;" data-error-for="relation_to_patient" role="alert">@error('relation_to_patient'){{ $message }}@enderror</div>

                                        <!-- Input dinamis jika pilih "Lainnya" -->
                                        <div class="mt-2 {{ old('relation_to_patient') === 'Lainnya' ? '' : 'd-none' }}" id="relationOtherContainer">
                                            <input type="text"
                                                   name="relation_other"
                                                   id="relation_other"
                                                   aria-label="{{ __('Sebutkan hubungan lainnya (misal: Kerabat, Tetangga, dll)') }}"
                                                   maxlength="100"
                                                   class="form-control feedback-input @error('relation_other') is-invalid @enderror"
                                                   placeholder="{{ __('Sebutkan hubungan lainnya (misal: Kerabat, Tetangga, dll)') }}"
                                                   value="{{ old('relation_other') }}"
                                                   aria-describedby="relationOtherError">
                                            <div id="relationOtherError" class="invalid-feedback" style="color: #b91c1c;" data-error-for="relation_other" role="alert">@error('relation_other'){{ $message }}@enderror</div>
                                        </div>
                                    </div>

                                    <!-- Nama Pasien -->
                                    <div class="col-12 mt-3">
                                        <label for="patient_name" class="feedback-label">
                                            {{ __('Nama Pasien') }} <span class="text-danger">*</span>
                                        </label>
                                        <input type="text"
                                               name="patient_name"
                                               id="patient_name"
                                               maxlength="150"
                                               class="form-control feedback-input @error('patient_name') is-invalid @enderror"
                                               placeholder="{{ __('Nama lengkap pasien yang menerima pelayanan/dirawat') }}"
                                               value="{{ old('patient_name') }}"
                                               aria-describedby="patientNameError"
                                               required>
                                        <div class="feedback-helper-text">{{ __('Tuliskan nama pasien yang bersangkutan untuk memudahkan penelusuran data.') }}</div>
                                        <div id="patientNameError" class="invalid-feedback" style="color: #b91c1c;" data-error-for="patient_name" role="alert">@error('patient_name'){{ $message }}@enderror</div>
                                    </div>
                                </div>

                                <!-- BAGIAN 2: KATEGORI KELUHAN -->
                                <div class="feedback-step-header mt-5">
                                    <span class="step-number">2</span>
                                    <h2 class="step-title">{{ __('Kategori Keluhan') }}</h2>
                                </div>

                                <div class="mb-4">
                                    <p class="text-muted small mb-3" id="categoryLabel">
                                        <i class="fa-solid fa-circle-info text-primary me-1" aria-hidden="true"></i>
                                        {{ __('Mohon pilih kategori sesuai keluhan Anda (bisa lebih dari satu):') }}
                                    </p>

                                    <div class="category-checkbox-list" role="group" aria-labelledby="categoryLabel" aria-describedby="categoryError">
                                        @foreach($categories as $idx => $cat)
                                        <label class="category-card-label">
                                            <input type="checkbox" 
                                                   name="complaint_categories[]" 
                                                   value="{{ $cat }}" 
                                                   class="category-card-input"
                                                   {{ (is_array(old('complaint_categories')) && in_array($cat, old('complaint_categories'))) ? 'checked' : '' }}>
                                            <div class="category-card-content">
                                                <span class="category-card-icon">
                                                    <i class="fa-solid fa-check"></i>
                                                </span>
                                                <div>
                                                    <div class="category-text-title">{{ __($cat) }}</div>
                                                </div>
                                            </div>
                                        </label>
                                        @endforeach
                                    </div>

                                    <div id="categoryError" class="small mt-2 feedback-group-error @if(!$errors->has('complaint_categories')) d-none @endif" style="color: #b91c1c;" data-error-for="complaint_categories" role="alert">@error('complaint_categories'){{ $message }}@enderror</div>

                                    <!-- Input dinamis jika checkbox 'Lainnya' dicentang -->
                                    <div class="mt-3 {{ (is_array(old('complaint_categories')) && in_array('Lainnya', old('complaint_categories'))) ? '' : 'd-none' }}" id="categoryOtherContainer">
                                        <label for="category_other" class="feedback-label">{{ __('Sebutkan Kategori Lainnya') }}</label>
                                        <input type="text"
                                               name="category_other"
                                               id="category_other"
                                               maxlength="150"
                                               class="form-control feedback-input @error('category_other') is-invalid @enderror"
                                               placeholder="{{ __('Tuliskan kategori keluhan lainnya') }}"
                                               value="{{ old('category_other') }}"
                                               aria-describedby="categoryOtherError">
                                        <div id="categoryOtherError" class="invalid-feedback" style="color: #b91c1c;" data-error-for="category_other" role="alert">@error('category_other'){{ $message }}@enderror</div>
                                    </div>
                                </div>

                                <!-- BAGIAN 3: RINCIAN KELUHAN & SOLUSI -->
                                <div class="feedback-step-header mt-5">
                                    <span class="step-number">3</span>
                                    <h2 class="step-title">{{ __('Uraian Keluhan & Harapan Solusi') }}</h2>
                                </div>

                                <div class="mb-4">
                                    <!-- Rincian Keluhan -->
                                    <div class="mb-4">
                                        <label for="complaint_detail" class="feedback-label">
                                            {{ __('Mohon jelaskan keluhan Anda secara rinci') }} <span class="text-danger">*</span>
                                        </label>
                                        <textarea name="complaint_detail"
                                                  id="complaint_detail"
                                                  rows="5"
                                                  maxlength="3000"
                                                  class="form-control feedback-textarea @error('complaint_detail') is-invalid @enderror"
                                                  placeholder="{{ __('Tuliskan secara detail mengenai kejadian, tanggal/waktu, lokasi/ruangan/poli, petugas terkait (bila ada), serta kronologi kejadian yang Anda alami...') }}"
                                                  aria-describedby="complaintDetailError"
                                                  required>{{ old('complaint_detail') }}</textarea>
                                        <div id="complaintDetailError" class="invalid-feedback" style="color: #b91c1c;" data-error-for="complaint_detail" role="alert">@error('complaint_detail'){{ $message }}@enderror</div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="feedback-helper-text">{{ __('Minimal 10 karakter.') }}</div>
                                            <div class="char-counter" id="complaintDetailCounter">0 / 3000</div>
                                        </div>
                                    </div>

                                    <!-- Solusi yang Diharapkan -->
                                    <div class="mb-4">
                                        <label for="expected_solution" class="feedback-label">
                                            {{ __('Apa solusi yang Anda harapkan dari Rumah Sakit?') }} <span class="text-danger">*</span>
                                        </label>
                                        <textarea name="expected_solution"
                                                  id="expected_solution"
                                                  rows="3"
                                                  maxlength="1500"
                                                  class="form-control feedback-textarea @error('expected_solution') is-invalid @enderror"
                                                  placeholder="{{ __('Contoh: Mohon evaluasi pelayanan di bagian pendaftaran, perbaikan fasilitas ruang tunggu, klarifikasi dari pihak dokter/petugas, dll.') }}"
                                                  aria-describedby="expectedSolutionError"
                                                  required>{{ old('expected_solution') }}</textarea>
                                        <div id="expectedSolutionError" class="invalid-feedback" style="color: #b91c1c;" data-error-for="expected_solution" role="alert">@error('expected_solution'){{ $message }}@enderror</div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="feedback-helper-text">{{ __('Harapan Anda akan menjadi bahan pertimbangan utama dalam evaluasi.') }}</div>
                                            <div class="char-counter" id="expectedSolutionCounter">0 / 1500</div>
                                        </div>
                                    </div>

                                    <!-- Catatan Privasi & Keamanan Data -->
                                    <div class="privacy-notice-box mb-4">
                                        <div class="d-flex gap-2">
                                            <i class="fa-solid fa-shield-halved text-primary fs-5 mt-1 flex-shrink-0"></i>
                                            <div>
                                                <strong>{{ __('Jaminan Kerahasiaan Data:') }}</strong>
                                                {{ __('Seluruh data dan identitas yang Anda cantumkan dalam formulir ini dijaga kerahasiaannya dan hanya dipergunakan untuk keperluan investigasi serta perbaikan mutu pelayanan RS St. Elisabeth Semarang.') }}
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Tombol Kirim Form -->
                                    <div class="text-center mt-4">
                                        <button type="submit" id="btnSubmitFeedback" class="btn btn-submit-feedback">
                                            <span class="btn-text">
                                                <i class="fa-solid fa-paper-plane me-2"></i>{{ __('Kirim Keluhan & Masukan') }}
                                            </span>
                                            <span class="btn-spinner d-none">
                                                <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                                                {{ __('Sedang Mengirim...') }}
                                            </span>
                                        </button>
                                    </div>
                                </div>

                            </form>
                        </div>
                        @endif

                    </div>
                </div>

                @include('components.data-usage-note')
            </div>
        </section>

    </main>

    @include('components.footer')

    @include('components.floating-buttons')

    @vite([
        'resources/js/vendor.js',
        'resources/js/navbar/navbar.js',
        'resources/js/navbar/navbar-dropdown.js',
        'resources/js/feedback/feedback-form.js'
    ])
    @include('components.json-ld')
</body>
</html>

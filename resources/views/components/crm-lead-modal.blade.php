<div
    class="modal fade"
    id="crmLeadModal"
    tabindex="-1"
    aria-labelledby="crmLeadModalLabel"
    aria-hidden="true"
    data-endpoint="{{ route('crm-leads.store') }}"
    data-label-default-context="{{ __('Permintaan Informasi Umum') }}"
    data-label-submitting="{{ __('Mengirim...') }}"
    data-label-submit="{{ __('Kirim Permintaan Informasi') }}"
    data-label-copied="{{ __('Nomor referensi disalin.') }}"
    data-label-network-error="{{ __('Terjadi gangguan jaringan. Silakan periksa koneksi Anda dan coba kembali.') }}"
    data-label-session-error="{{ __('Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba kembali.') }}"
    data-msg-validation-summary="{{ __('Data belum dapat diterima. Periksa kembali isian formulir Anda.') }}"
    data-msg-name-required="{{ __('Nama lengkap wajib diisi.') }}"
    data-msg-name-min="{{ __('Nama lengkap minimal 2 karakter.') }}"
    data-msg-name-format="{{ __("Nama lengkap hanya boleh berisi huruf, spasi, dan tanda baca nama umum (., '-).") }}"
    data-msg-phone-required="{{ __('Nomor telepon / WhatsApp wajib diisi.') }}"
    data-msg-phone-format="{{ __('Nomor telepon / WhatsApp tidak valid. Sertakan kode area untuk telepon rumah (contoh: 024 8310076) atau kode negara untuk nomor luar negeri (contoh: +65).') }}"
    data-msg-email-format="{{ __('Format alamat email tidak valid. Gunakan format seperti nama@domain.com.') }}"
    data-msg-message-required="{{ __('Mohon tuliskan pertanyaan atau kebutuhan informasi Anda.') }}"
    data-msg-message-min="{{ __('Pesan minimal terdiri dari 5 karakter.') }}"
    data-msg-consent-required="{{ __('Mohon beri persetujuan penggunaan data agar kami dapat menghubungi Anda.') }}"
    data-msg-unsafe-input="{{ __('Input mengandung pola karakter yang tidak diizinkan. Mohon periksa kembali isian Anda.') }}"
>
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background-color: #f8fbfe;">
                <div>
                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-1 mb-2 fw-semibold">
                        <i class="fa-regular fa-envelope-open me-1" aria-hidden="true"></i>
                        {{ __('Layanan Informasi RS') }}
                    </span>
                    <h2 class="modal-title h4 fw-bold mb-1" id="crmLeadModalLabel" style="color: #0f2744;">
                        {{ __('Minta Informasi & Dihubungi Tim RS') }}
                    </h2>
                    <p class="text-muted small mb-0">
                        {{ __('Isi data kontak Anda di bawah ini agar tim layanan pelanggan RS St. Elisabeth Semarang dapat menghubungi Anda.') }}
                    </p>
                </div>
                <button type="button" class="btn-close align-self-start" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
            </div>

            <div class="modal-body px-4 py-4">
                <div id="crmLeadContextBanner" class="alert alert-light border rounded-3 py-2 px-3 mb-3 d-flex align-items-center gap-2 small">
                    <i class="fa-solid fa-circle-info text-primary" aria-hidden="true"></i>
                    <span>
                        <span class="text-muted">{{ __('Topik yang ditanyakan:') }}</span>
                        <strong id="crmLeadContextTitle" style="color: #0f2744;">{{ __('Permintaan Informasi Umum') }}</strong>
                    </span>
                </div>

                <div id="crmLeadAlertError" class="alert alert-danger d-none rounded-3 small" role="alert"></div>

                <form id="crmLeadForm" novalidate>
                    @csrf
                    <input type="hidden" name="source_type" id="crmLeadSourceType" value="general">
                    <input type="hidden" name="source_id" id="crmLeadSourceId" value="">
                    <input type="hidden" name="utm_source" id="crmLeadUtmSource" value="">
                    <input type="hidden" name="utm_campaign" id="crmLeadUtmCampaign" value="">

                    <div style="position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden;" aria-hidden="true">
                        <label for="crmLeadHpWebsite">Website</label>
                        <input type="text" id="crmLeadHpWebsite" name="hp_website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="row g-3">
                        <div class="col-12 d-none" id="crmLeadTopicFieldWrapper">
                            <label for="crmLeadTopicId" class="form-label fw-semibold small" style="color: #0f2744;">
                                {{ __('Topik Pertanyaan') }} <span class="text-muted fw-normal">({{ __('Opsional') }})</span>
                            </label>
                            <select
                                class="form-select rounded-3"
                                style="min-height: 44px;"
                                id="crmLeadTopicId"
                                name="lead_topic_id"
                                aria-describedby="crmLeadTopicHint crmLeadTopicError"
                            >
                                <option value="">{{ __('Permintaan Informasi Umum') }}</option>
                                @foreach (($leadTopics ?? []) as $topic)
                                    @if (isset($topic['id'], $topic['name']) && trim((string) $topic['name']) !== '')
                                        <option value="{{ (int) $topic['id'] }}">{{ $topic['name'] }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <div id="crmLeadTopicHint" class="form-text small text-muted">
                                {{ __('Pilih topik agar permintaan Anda langsung diteruskan ke tim terkait, atau biarkan Umum.') }}
                            </div>
                            <div id="crmLeadTopicError" class="invalid-feedback" style="color: #b91c1c;" data-error-for="lead_topic_id" role="alert"></div>
                        </div>

                        <div class="col-md-6">
                            <label for="crmLeadFullName" class="form-label fw-semibold small" style="color: #0f2744;">
                                {{ __('Nama Lengkap') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                class="form-control rounded-3"
                                style="min-height: 44px;"
                                id="crmLeadFullName"
                                name="full_name"
                                maxlength="150"
                                required
                                autocomplete="name"
                                aria-describedby="crmLeadFullNameError"
                                placeholder="{{ __('Masukkan nama lengkap Anda') }}"
                            >
                            <div id="crmLeadFullNameError" class="invalid-feedback" style="color: #b91c1c;" data-error-for="full_name" role="alert"></div>
                        </div>

                        <div class="col-md-6">
                            <label for="crmLeadPhoneNumber" class="form-label fw-semibold small" style="color: #0f2744;">
                                {{ __('Nomor Telepon / WhatsApp') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="tel"
                                inputmode="tel"
                                class="form-control rounded-3"
                                style="min-height: 44px;"
                                id="crmLeadPhoneNumber"
                                name="phone_number"
                                maxlength="20"
                                required
                                autocomplete="tel"
                                aria-describedby="crmLeadPhoneHint crmLeadPhoneError"
                                placeholder="{{ __('Contoh: 081234567890') }}"
                            >
                            <div id="crmLeadPhoneHint" class="form-text small text-muted">
                                {{ __('Gunakan nomor aktif yang bisa dihubungi. Sertakan kode area untuk telepon rumah atau kode negara untuk nomor luar negeri.') }}
                            </div>
                            <div id="crmLeadPhoneError" class="invalid-feedback" style="color: #b91c1c;" data-error-for="phone_number" role="alert"></div>
                        </div>

                        <div class="col-12">
                            <label for="crmLeadEmail" class="form-label fw-semibold small" style="color: #0f2744;">
                                {{ __('Alamat Email') }} <span class="text-muted fw-normal">({{ __('Opsional') }})</span>
                            </label>
                            <input
                                type="email"
                                inputmode="email"
                                autocapitalize="none"
                                spellcheck="false"
                                class="form-control rounded-3"
                                style="min-height: 44px;"
                                id="crmLeadEmail"
                                name="email"
                                maxlength="150"
                                autocomplete="email"
                                aria-describedby="crmLeadEmailError"
                                placeholder="{{ __('nama@email.com') }}"
                            >
                            <div id="crmLeadEmailError" class="invalid-feedback" style="color: #b91c1c;" data-error-for="email" role="alert"></div>
                        </div>

                        <div class="col-12">
                            <label for="crmLeadMessage" class="form-label fw-semibold small" style="color: #0f2744;">
                                {{ __('Pertanyaan / Kebutuhan Informasi') }} <span class="text-danger">*</span>
                            </label>
                            <textarea
                                class="form-control rounded-3"
                                id="crmLeadMessage"
                                name="message"
                                rows="4"
                                maxlength="2000"
                                required
                                aria-describedby="crmLeadMessageError"
                                placeholder="{{ __('Tuliskan pertanyaan Anda (misalnya jadwal, ketersediaan, estimasi biaya, atau persyaratan)...') }}"
                            ></textarea>
                            <div id="crmLeadMessageError" class="invalid-feedback" style="color: #b91c1c;" data-error-for="message" role="alert"></div>
                        </div>

                        <div class="col-12">
                            <div class="form-check">
                                <input
                                    type="checkbox"
                                    class="form-check-input"
                                    id="crmLeadPrivacyConsent"
                                    name="privacy_consent"
                                    value="1"
                                    required
                                    aria-describedby="crmLeadPrivacyHint crmLeadPrivacyConsentError"
                                >
                                <label for="crmLeadPrivacyConsent" class="form-check-label small">
                                    {{ __('Saya setuju RS St. Elisabeth Semarang menggunakan data pada formulir ini untuk menanggapi permintaan saya dan menghubungi saya.') }} <span class="text-danger">*</span>
                                </label>
                                <div id="crmLeadPrivacyConsentError" class="invalid-feedback" style="color: #b91c1c;" data-error-for="privacy_consent" role="alert"></div>
                            </div>
                            <p id="crmLeadPrivacyHint" class="form-text small text-muted mb-0">
                                {{ __('Pertanyaan tentang penggunaan data Anda dapat disampaikan ke Layanan Pelanggan (024) 8310076.') }}
                            </p>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-light rounded-pill px-4 fw-semibold" style="min-height: 44px;" data-bs-dismiss="modal">
                            {{ __('Batal') }}
                        </button>
                        <button type="submit" id="crmLeadSubmitBtn" class="btn btn-primary rounded-pill px-4 fw-bold" style="min-height: 44px;">
                            <i class="fa-solid fa-paper-plane me-2" aria-hidden="true"></i>
                            <span id="crmLeadSubmitLabel">{{ __('Kirim Permintaan Informasi') }}</span>
                        </button>
                    </div>
                </form>

                <div id="crmLeadSuccessBox" class="d-none text-center py-3">
                    <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; background-color: rgba(25, 135, 84, 0.12); color: #198754;">
                        <i class="fa-solid fa-circle-check fs-2" aria-hidden="true"></i>
                    </div>
                    <h3 class="h5 fw-bold mb-2" style="color: #0f2744;">{{ __('Permintaan Informasi Terkirim') }}</h3>
                    <p id="crmLeadSuccessMessage" class="text-muted small mb-3"></p>
                    <div class="bg-light border rounded-3 px-4 py-3 d-inline-block mb-3">
                        <div class="text-muted small mb-1">{{ __('Nomor Referensi Permintaan') }}</div>
                        <div class="d-flex align-items-center justify-content-center gap-2">
                            <code id="crmLeadSuccessCode" class="fs-5 fw-bold" style="color: #026199;"></code>
                            <button type="button" id="crmLeadCopyCodeBtn" class="btn btn-sm btn-outline-primary rounded-pill px-3" style="min-height: 36px;">
                                <i class="fa-regular fa-copy me-1" aria-hidden="true"></i> {{ __('Salin') }}
                            </button>
                        </div>
                        <div id="crmLeadCopyFeedback" class="text-success small mt-1 d-none"></div>
                    </div>
                    <div>
                        <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold" style="min-height: 44px;" data-bs-dismiss="modal">
                            {{ __('Tutup') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

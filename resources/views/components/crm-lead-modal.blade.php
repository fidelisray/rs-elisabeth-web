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
                        <div class="col-md-6">
                            <label for="crmLeadFullName" class="form-label fw-semibold small" style="color: #0f2744;">
                                {{ __('Nama Lengkap') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                class="form-control rounded-3"
                                id="crmLeadFullName"
                                name="full_name"
                                maxlength="150"
                                required
                                autocomplete="name"
                                placeholder="{{ __('Masukkan nama lengkap Anda') }}"
                            >
                            <div class="invalid-feedback" data-error-for="full_name"></div>
                        </div>

                        <div class="col-md-6">
                            <label for="crmLeadPhoneNumber" class="form-label fw-semibold small" style="color: #0f2744;">
                                {{ __('Nomor Telepon / WhatsApp') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="tel"
                                class="form-control rounded-3"
                                id="crmLeadPhoneNumber"
                                name="phone_number"
                                maxlength="20"
                                required
                                autocomplete="tel"
                                placeholder="{{ __('Contoh: 081234567890') }}"
                            >
                            <div class="invalid-feedback" data-error-for="phone_number"></div>
                        </div>

                        <div class="col-12">
                            <label for="crmLeadEmail" class="form-label fw-semibold small" style="color: #0f2744;">
                                {{ __('Alamat Email') }} <span class="text-muted fw-normal">({{ __('Opsional') }})</span>
                            </label>
                            <input
                                type="email"
                                class="form-control rounded-3"
                                id="crmLeadEmail"
                                name="email"
                                maxlength="150"
                                autocomplete="email"
                                placeholder="{{ __('nama@email.com') }}"
                            >
                            <div class="invalid-feedback" data-error-for="email"></div>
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
                                placeholder="{{ __('Tuliskan pertanyaan Anda (misalnya jadwal, ketersediaan, estimasi biaya, atau persyaratan)...') }}"
                            ></textarea>
                            <div class="invalid-feedback" data-error-for="message"></div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-light rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">
                            {{ __('Batal') }}
                        </button>
                        <button type="submit" id="crmLeadSubmitBtn" class="btn btn-primary rounded-pill px-4 fw-bold">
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
                            <button type="button" id="crmLeadCopyCodeBtn" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                <i class="fa-regular fa-copy me-1" aria-hidden="true"></i> {{ __('Salin') }}
                            </button>
                        </div>
                        <div id="crmLeadCopyFeedback" class="text-success small mt-1 d-none"></div>
                    </div>
                    <div>
                        <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">
                            {{ __('Tutup') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

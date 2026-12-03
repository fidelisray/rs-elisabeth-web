import {
    applySanitizedInputValue,
    containsSqlInjectionSignature,
    isValidEmail,
    isValidIndonesianPhone,
    isValidPersonName,
    normalizeEmail,
    normalizeIndonesianPhone,
    normalizeMessage,
    normalizePersonName,
    sanitizeEmailTyping,
    sanitizePhoneTyping,
    sanitizeUtmParam,
} from '../utils/public-form-guard.js';

function initCrmLeadModal() {
    const modalEl = document.getElementById('crmLeadModal');
    if (!modalEl) return;

    const form = document.getElementById('crmLeadForm');
    const sourceTypeInput = document.getElementById('crmLeadSourceType');
    const sourceIdInput = document.getElementById('crmLeadSourceId');
    const utmSourceInput = document.getElementById('crmLeadUtmSource');
    const utmCampaignInput = document.getElementById('crmLeadUtmCampaign');
    const fullNameInput = document.getElementById('crmLeadFullName');
    const phoneInput = document.getElementById('crmLeadPhoneNumber');
    const emailInput = document.getElementById('crmLeadEmail');
    const messageInput = document.getElementById('crmLeadMessage');
    const contextTitleEl = document.getElementById('crmLeadContextTitle');
    const errorAlert = document.getElementById('crmLeadAlertError');
    const submitBtn = document.getElementById('crmLeadSubmitBtn');
    const submitLabel = document.getElementById('crmLeadSubmitLabel');
    const successBox = document.getElementById('crmLeadSuccessBox');
    const successMessageEl = document.getElementById('crmLeadSuccessMessage');
    const successCodeEl = document.getElementById('crmLeadSuccessCode');
    const copyCodeBtn = document.getElementById('crmLeadCopyCodeBtn');
    const copyFeedbackEl = document.getElementById('crmLeadCopyFeedback');

    if (!form || !submitBtn) return;

    const endpoint = modalEl.getAttribute('data-endpoint') || '/permintaan-informasi';
    const defaultContext = modalEl.getAttribute('data-label-default-context') || 'Permintaan Informasi Umum';
    const labelSubmitting = modalEl.getAttribute('data-label-submitting') || 'Mengirim...';
    const labelSubmit = modalEl.getAttribute('data-label-submit') || 'Kirim Permintaan Informasi';
    const labelCopied = modalEl.getAttribute('data-label-copied') || 'Nomor referensi disalin.';
    const labelNetworkError = modalEl.getAttribute('data-label-network-error') || 'Terjadi gangguan jaringan.';
    const labelSessionError = modalEl.getAttribute('data-label-session-error') || 'Sesi halaman kedaluwarsa.';

    const messages = {
        validationSummary: modalEl.getAttribute('data-msg-validation-summary') || 'Data belum dapat diterima. Periksa kembali isian formulir Anda.',
        nameRequired: modalEl.getAttribute('data-msg-name-required') || 'Nama lengkap wajib diisi.',
        nameMin: modalEl.getAttribute('data-msg-name-min') || 'Nama lengkap minimal 2 karakter.',
        nameFormat: modalEl.getAttribute('data-msg-name-format') || "Nama lengkap hanya boleh berisi huruf, spasi, dan tanda baca nama umum (., '-).",
        phoneRequired: modalEl.getAttribute('data-msg-phone-required') || 'Nomor telepon / WhatsApp wajib diisi.',
        phoneFormat: modalEl.getAttribute('data-msg-phone-format') || 'Format nomor telepon / WhatsApp Indonesia tidak valid. Gunakan awalan 08 atau +628 (10-13 digit angka).',
        emailFormat: modalEl.getAttribute('data-msg-email-format') || 'Format alamat email tidak valid. Gunakan format seperti nama@domain.com.',
        messageRequired: modalEl.getAttribute('data-msg-message-required') || 'Mohon tuliskan pertanyaan atau kebutuhan informasi Anda.',
        messageMin: modalEl.getAttribute('data-msg-message-min') || 'Pesan minimal terdiri dari 5 karakter.',
        unsafeInput: modalEl.getAttribute('data-msg-unsafe-input') || 'Input mengandung pola karakter yang tidak diizinkan. Mohon periksa kembali isian Anda.',
    };

    const urlParams = new URLSearchParams(window.location.search);
    const pageUtmSource = sanitizeUtmParam(urlParams.get('utm_source') || '', 100);
    const pageUtmCampaign = sanitizeUtmParam(urlParams.get('utm_campaign') || '', 150);

    function setFieldError(field, message) {
        const input = form.querySelector(`[name="${field}"]`);
        const feedback = form.querySelector(`[data-error-for="${field}"]`);

        if (input) {
            if (message) {
                input.classList.add('is-invalid');
                input.setAttribute('aria-invalid', 'true');
            } else {
                input.classList.remove('is-invalid');
                input.removeAttribute('aria-invalid');
            }
        }

        if (feedback) {
            feedback.textContent = message || '';
        }

        if (!message && errorAlert && !errorAlert.classList.contains('d-none')) {
            const hasRemainingInvalid = form.querySelectorAll('.is-invalid').length > 0;
            if (!hasRemainingInvalid) {
                errorAlert.textContent = '';
                errorAlert.classList.add('d-none');
            }
        }
    }

    function clearErrors() {
        if (errorAlert) {
            errorAlert.textContent = '';
            errorAlert.classList.add('d-none');
        }
        form.querySelectorAll('.is-invalid').forEach((el) => {
            el.classList.remove('is-invalid');
            el.removeAttribute('aria-invalid');
        });
        form.querySelectorAll('[data-error-for]').forEach((el) => {
            el.textContent = '';
        });
    }

    function showGlobalError(message) {
        if (!errorAlert) return;
        errorAlert.textContent = message;
        errorAlert.classList.remove('d-none');
    }

    function showFieldErrors(errors) {
        if (!errors || typeof errors !== 'object') return;
        let firstInvalid = null;

        Object.entries(errors).forEach(([field, fieldMessages]) => {
            const firstMsg = Array.isArray(fieldMessages) ? fieldMessages[0] : String(fieldMessages || '');
            const input = form.querySelector(`[name="${field}"]`);
            setFieldError(field, firstMsg);
            if (input && !firstInvalid) {
                firstInvalid = input;
            }
        });

        if (firstInvalid && typeof firstInvalid.focus === 'function') {
            try {
                firstInvalid.focus({ preventScroll: true });
            } catch {
                firstInvalid.focus();
            }
            if (typeof firstInvalid.scrollIntoView === 'function') {
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    }

    function validateField(fieldName, { requiredCheck = true } = {}) {
        if (fieldName === 'full_name' && fullNameInput) {
            const value = normalizePersonName(fullNameInput.value);
            if (value === '') {
                return requiredCheck ? messages.nameRequired : '';
            }
            if (value.length < 2) {
                return messages.nameMin;
            }
            if (!isValidPersonName(value) || containsSqlInjectionSignature(value)) {
                return messages.nameFormat;
            }
            return '';
        }

        if (fieldName === 'phone_number' && phoneInput) {
            const value = normalizeIndonesianPhone(phoneInput.value);
            if (value === '') {
                return requiredCheck ? messages.phoneRequired : '';
            }
            if (!isValidIndonesianPhone(value)) {
                return messages.phoneFormat;
            }
            return '';
        }

        if (fieldName === 'email' && emailInput) {
            const value = normalizeEmail(emailInput.value);
            if (value === '') {
                return '';
            }
            if (!isValidEmail(value)) {
                return messages.emailFormat;
            }
            return '';
        }

        if (fieldName === 'message' && messageInput) {
            const value = normalizeMessage(messageInput.value);
            if (value === '') {
                return requiredCheck ? messages.messageRequired : '';
            }
            if (value.length < 5) {
                return messages.messageMin;
            }
            if (containsSqlInjectionSignature(value)) {
                return messages.unsafeInput;
            }
            return '';
        }

        return '';
    }

    function normalizeAllInputs() {
        if (fullNameInput) {
            fullNameInput.value = normalizePersonName(fullNameInput.value);
        }
        if (phoneInput) {
            phoneInput.value = normalizeIndonesianPhone(phoneInput.value);
        }
        if (emailInput) {
            emailInput.value = normalizeEmail(emailInput.value);
        }
        if (messageInput) {
            messageInput.value = normalizeMessage(messageInput.value);
        }
    }

    function validateFormBeforeSubmit() {
        const errors = {};
        ['full_name', 'phone_number', 'email', 'message'].forEach((field) => {
            const err = validateField(field, { requiredCheck: true });
            if (err) {
                errors[field] = [err];
            }
        });
        return errors;
    }

    function resetToFormState() {
        clearErrors();
        form.classList.remove('d-none');
        if (successBox) successBox.classList.add('d-none');
        if (copyFeedbackEl) copyFeedbackEl.classList.add('d-none');
        submitBtn.disabled = false;
        if (submitLabel) submitLabel.textContent = labelSubmit;
    }

    function openWithContext(trigger) {
        const sourceType = (trigger.getAttribute('data-lead-source-type') || 'general').trim() || 'general';
        const sourceId = (trigger.getAttribute('data-lead-source-id') || '').trim();
        const contextTitle = (trigger.getAttribute('data-lead-context-title') || '').trim();

        resetToFormState();
        form.reset();

        if (sourceTypeInput) sourceTypeInput.value = sourceType;
        if (sourceIdInput) sourceIdInput.value = sourceType === 'general' ? '' : sourceId;
        if (utmSourceInput) utmSourceInput.value = pageUtmSource;
        if (utmCampaignInput) utmCampaignInput.value = pageUtmCampaign;
        if (contextTitleEl) contextTitleEl.textContent = contextTitle || defaultContext;

        // Tutup promoModal dulu agar backdrop Bootstrap tidak bertumpuk.
        const parentModal = trigger.closest('.modal');
        if (parentModal && parentModal.id !== 'crmLeadModal' && window.bootstrap?.Modal) {
            const parentInstance = window.bootstrap.Modal.getInstance(parentModal);
            if (parentInstance) {
                parentModal.addEventListener(
                    'hidden.bs.modal',
                    () => {
                        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    },
                    { once: true }
                );
                parentInstance.hide();
                return;
            }
        }

        if (window.bootstrap?.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }

    if (phoneInput) {
        phoneInput.addEventListener('input', () => {
            applySanitizedInputValue(phoneInput, sanitizePhoneTyping(phoneInput.value));
            if (phoneInput.classList.contains('is-invalid')) {
                const err = validateField('phone_number', { requiredCheck: false });
                if (!err) setFieldError('phone_number', '');
            }
        });

        phoneInput.addEventListener('paste', () => {
            window.setTimeout(() => {
                const sanitized = sanitizePhoneTyping(phoneInput.value);
                phoneInput.value = normalizeIndonesianPhone(sanitized);
                const err = validateField('phone_number', { requiredCheck: false });
                setFieldError('phone_number', err);
            }, 0);
        });

        phoneInput.addEventListener('blur', (event) => {
            phoneInput.value = normalizeIndonesianPhone(phoneInput.value);
            if (event.relatedTarget === submitBtn) return;
            const hasValue = phoneInput.value !== '';
            const wasInvalid = phoneInput.classList.contains('is-invalid');
            if (hasValue || wasInvalid) {
                setFieldError('phone_number', validateField('phone_number', { requiredCheck: wasInvalid }));
            }
        });
    }

    if (emailInput) {
        emailInput.addEventListener('input', () => {
            applySanitizedInputValue(emailInput, sanitizeEmailTyping(emailInput.value));
            if (emailInput.classList.contains('is-invalid')) {
                const err = validateField('email', { requiredCheck: false });
                if (!err) setFieldError('email', '');
            }
        });

        emailInput.addEventListener('paste', () => {
            window.setTimeout(() => {
                emailInput.value = sanitizeEmailTyping(emailInput.value);
                setFieldError('email', validateField('email', { requiredCheck: false }));
            }, 0);
        });

        emailInput.addEventListener('blur', (event) => {
            emailInput.value = normalizeEmail(emailInput.value);
            if (event.relatedTarget === submitBtn) return;
            setFieldError('email', validateField('email', { requiredCheck: false }));
        });
    }

    if (fullNameInput) {
        fullNameInput.addEventListener('blur', (event) => {
            fullNameInput.value = normalizePersonName(fullNameInput.value);
            if (event.relatedTarget === submitBtn) return;
            const hasValue = fullNameInput.value !== '';
            const wasInvalid = fullNameInput.classList.contains('is-invalid');
            if (hasValue || wasInvalid) {
                setFieldError('full_name', validateField('full_name', { requiredCheck: wasInvalid }));
            }
        });
    }

    if (messageInput) {
        messageInput.addEventListener('blur', (event) => {
            if (event.relatedTarget === submitBtn) return;
            const hasValue = messageInput.value.trim() !== '';
            const wasInvalid = messageInput.classList.contains('is-invalid');
            if (hasValue || wasInvalid) {
                setFieldError('message', validateField('message', { requiredCheck: wasInvalid }));
            }
        });
    }

    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element ? event.target.closest('[data-crm-lead-trigger]') : null;
        if (!trigger) return;

        event.preventDefault();
        event.stopPropagation();
        openWithContext(trigger);
    });

    form.addEventListener('input', (event) => {
        const target = event.target;
        if (target instanceof HTMLElement && target.classList.contains('is-invalid')) {
            const fieldName = target.getAttribute('name');
            if (fieldName && fieldName !== 'phone_number' && fieldName !== 'email') {
                setFieldError(fieldName, '');
            }
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();
        normalizeAllInputs();

        const clientErrors = validateFormBeforeSubmit();
        if (Object.keys(clientErrors).length > 0) {
            showFieldErrors(clientErrors);
            showGlobalError(messages.validationSummary);
            return;
        }

        const tokenInput = form.querySelector('input[name="_token"]');
        const csrfToken = tokenInput ? tokenInput.value : '';

        const payload = {
            full_name: fullNameInput ? fullNameInput.value : '',
            phone_number: phoneInput ? phoneInput.value : '',
            email: emailInput ? emailInput.value : '',
            message: messageInput ? messageInput.value : '',
            source_type: sourceTypeInput ? sourceTypeInput.value : 'general',
            source_id: sourceIdInput && sourceIdInput.value !== '' ? Number(sourceIdInput.value) : null,
            utm_source: utmSourceInput && utmSourceInput.value !== '' ? utmSourceInput.value : null,
            utm_campaign: utmCampaignInput && utmCampaignInput.value !== '' ? utmCampaignInput.value : null,
            hp_website: form.querySelector('[name="hp_website"]')?.value || '',
        };

        submitBtn.disabled = true;
        if (submitLabel) submitLabel.textContent = labelSubmitting;

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });

            if (response.status === 419) {
                showGlobalError(labelSessionError);
                return;
            }

            const body = await response.json().catch(() => ({}));

            if (response.ok && body.success === true) {
                form.classList.add('d-none');
                if (successMessageEl) successMessageEl.textContent = body.message || '';
                if (successCodeEl) successCodeEl.textContent = body.data?.lead_code || '';
                if (successBox) successBox.classList.remove('d-none');
                return;
            }

            if (response.status === 422 && body.errors) {
                showFieldErrors(body.errors);
                showGlobalError(body.message || messages.validationSummary);
                return;
            }

            showGlobalError(body.message || labelNetworkError);
        } catch {
            showGlobalError(labelNetworkError);
        } finally {
            submitBtn.disabled = false;
            if (submitLabel) submitLabel.textContent = labelSubmit;
        }
    });

    if (copyCodeBtn && successCodeEl) {
        copyCodeBtn.addEventListener('click', async () => {
            const code = (successCodeEl.textContent || '').trim();
            if (!code || !navigator.clipboard) return;
            try {
                await navigator.clipboard.writeText(code);
                if (copyFeedbackEl) {
                    copyFeedbackEl.textContent = labelCopied;
                    copyFeedbackEl.classList.remove('d-none');
                }
            } catch {
                // Abaikan jika browser memblokir clipboard.
            }
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCrmLeadModal);
} else {
    initCrmLeadModal();
}

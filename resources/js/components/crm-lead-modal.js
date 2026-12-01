function initCrmLeadModal() {
    const modalEl = document.getElementById('crmLeadModal');
    if (!modalEl) return;

    const form = document.getElementById('crmLeadForm');
    const sourceTypeInput = document.getElementById('crmLeadSourceType');
    const sourceIdInput = document.getElementById('crmLeadSourceId');
    const utmSourceInput = document.getElementById('crmLeadUtmSource');
    const utmCampaignInput = document.getElementById('crmLeadUtmCampaign');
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

    const urlParams = new URLSearchParams(window.location.search);
    const pageUtmSource = (urlParams.get('utm_source') || '').trim();
    const pageUtmCampaign = (urlParams.get('utm_campaign') || '').trim();

    function clearErrors() {
        if (errorAlert) {
            errorAlert.textContent = '';
            errorAlert.classList.add('d-none');
        }
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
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

        Object.entries(errors).forEach(([field, messages]) => {
            const firstMsg = Array.isArray(messages) ? messages[0] : String(messages || '');
            const input = form.querySelector(`[name="${field}"]`);
            const feedback = form.querySelector(`[data-error-for="${field}"]`);

            if (input) {
                input.classList.add('is-invalid');
                if (!firstInvalid) firstInvalid = input;
            }
            if (feedback && firstMsg) {
                feedback.textContent = firstMsg;
            }
        });

        if (firstInvalid && typeof firstInvalid.focus === 'function') {
            firstInvalid.focus();
        }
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

        // Jika dipicu dari dalam promoModal, tutup promoModal dulu agar backdrop tidak bertumpuk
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
            target.classList.remove('is-invalid');
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();

        const tokenInput = form.querySelector('input[name="_token"]');
        const csrfToken = tokenInput ? tokenInput.value : '';

        const payload = {
            full_name: (form.querySelector('[name="full_name"]')?.value || '').trim(),
            phone_number: (form.querySelector('[name="phone_number"]')?.value || '').trim(),
            email: (form.querySelector('[name="email"]')?.value || '').trim(),
            message: (form.querySelector('[name="message"]')?.value || '').trim(),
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
                showGlobalError(body.message || labelNetworkError);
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
                // Abaikan jika browser memblokir clipboard
            }
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCrmLeadModal);
} else {
    initCrmLeadModal();
}

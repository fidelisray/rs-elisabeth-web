import {
    applySanitizedInputValue,
    containsSqlInjectionSignature,
    isValidIndonesianPhone,
    isValidPersonName,
    isValidShortLabel,
    normalizeIndonesianPhone,
    normalizeMessage,
    normalizePersonName,
    sanitizePhoneTyping,
} from '../utils/public-form-guard.js';

function initPatientFeedbackForm() {
    const form = document.getElementById('patientFeedbackForm');
    if (!form) return;

    const reporterNameInput = document.getElementById('reporter_name');
    const patientNameInput = document.getElementById('patient_name');
    const phoneInput = document.getElementById('phone_number');
    const relationInputs = document.querySelectorAll('input[name="relation_to_patient"]');
    const relationOtherContainer = document.getElementById('relationOtherContainer');
    const relationOtherInput = document.getElementById('relation_other');
    const categoryInputs = document.querySelectorAll('input[name="complaint_categories[]"]');
    const categoryOtherContainer = document.getElementById('categoryOtherContainer');
    const categoryOtherInput = document.getElementById('category_other');
    const complaintDetailTextarea = document.getElementById('complaint_detail');
    const complaintDetailCounter = document.getElementById('complaintDetailCounter');
    const expectedSolutionTextarea = document.getElementById('expected_solution');
    const expectedSolutionCounter = document.getElementById('expectedSolutionCounter');
    const submitBtn = document.getElementById('btnSubmitFeedback');
    const btnText = submitBtn ? submitBtn.querySelector('.btn-text') : null;
    const btnSpinner = submitBtn ? submitBtn.querySelector('.btn-spinner') : null;

    const messages = {
        reporterRequired: form.getAttribute('data-msg-reporter-required') || 'Nama pelapor wajib diisi.',
        reporterMin: form.getAttribute('data-msg-reporter-min') || 'Nama pelapor minimal 2 karakter.',
        patientRequired: form.getAttribute('data-msg-patient-required') || 'Nama pasien wajib diisi.',
        patientMin: form.getAttribute('data-msg-patient-min') || 'Nama pasien minimal 2 karakter.',
        nameFormat: form.getAttribute('data-msg-name-format') || "Nama hanya boleh berisi huruf, spasi, dan tanda baca nama umum (., '-).",
        phoneRequired: form.getAttribute('data-msg-phone-required') || 'Nomor telepon / WhatsApp wajib diisi.',
        phoneFormat: form.getAttribute('data-msg-phone-format') || 'Format nomor telepon / WhatsApp Indonesia tidak valid. Gunakan awalan 08 atau +628 (10-13 digit angka).',
        relationRequired: form.getAttribute('data-msg-relation-required') || 'Hubungan dengan pasien wajib dipilih.',
        relationOtherRequired: form.getAttribute('data-msg-relation-other-required') || 'Mohon sebutkan jenis hubungan lainnya dengan pasien.',
        categoriesRequired: form.getAttribute('data-msg-categories-required') || 'Mohon pilih minimal satu kategori keluhan.',
        detailRequired: form.getAttribute('data-msg-detail-required') || 'Mohon jelaskan rincian keluhan Anda.',
        detailMin: form.getAttribute('data-msg-detail-min') || 'Penjelasan keluhan minimal 10 karakter agar informasi dapat dipahami dengan baik.',
        solutionRequired: form.getAttribute('data-msg-solution-required') || 'Mohon tuliskan solusi yang Anda harapkan dari rumah sakit.',
        solutionMin: form.getAttribute('data-msg-solution-min') || 'Harapan solusi minimal 5 karakter.',
        unsafeInput: form.getAttribute('data-msg-unsafe-input') || 'Input mengandung pola karakter yang tidak diizinkan. Mohon periksa kembali isian Anda.',
    };

    function setFieldError(field, message) {
        const input = form.querySelector(`[name="${field}"]`);
        const feedback = form.querySelector(`[data-error-for="${field}"]`);

        if (input && input.type !== 'radio' && input.type !== 'checkbox') {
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
            if (feedback.classList.contains('feedback-group-error')) {
                feedback.classList.toggle('d-none', !message);
            }
        }
    }

    function updateCounter(textarea, counterEl, max) {
        if (!textarea || !counterEl) return;
        const len = textarea.value.length;
        counterEl.textContent = `${len} / ${max}`;
        counterEl.classList.toggle('text-danger', len > max);
    }

    function selectedRelation() {
        const checked = form.querySelector('input[name="relation_to_patient"]:checked');
        return checked ? checked.value : '';
    }

    function selectedCategoriesCount() {
        return form.querySelectorAll('input[name="complaint_categories[]"]:checked').length;
    }

    function validateField(field, { requiredCheck = true } = {}) {
        if (field === 'reporter_name' && reporterNameInput) {
            const value = normalizePersonName(reporterNameInput.value);
            if (value === '') return requiredCheck ? messages.reporterRequired : '';
            if (value.length < 2) return messages.reporterMin;
            if (!isValidPersonName(value) || containsSqlInjectionSignature(value)) return messages.nameFormat;
            return '';
        }

        if (field === 'patient_name' && patientNameInput) {
            const value = normalizePersonName(patientNameInput.value);
            if (value === '') return requiredCheck ? messages.patientRequired : '';
            if (value.length < 2) return messages.patientMin;
            if (!isValidPersonName(value) || containsSqlInjectionSignature(value)) return messages.nameFormat;
            return '';
        }

        if (field === 'phone_number' && phoneInput) {
            const value = normalizeIndonesianPhone(phoneInput.value);
            if (value === '') return requiredCheck ? messages.phoneRequired : '';
            if (!isValidIndonesianPhone(value)) return messages.phoneFormat;
            return '';
        }

        if (field === 'relation_to_patient') {
            return selectedRelation() === '' && requiredCheck ? messages.relationRequired : '';
        }

        if (field === 'relation_other' && relationOtherInput) {
            const isOther = selectedRelation() === 'Lainnya';
            const value = normalizePersonName(relationOtherInput.value);
            if (!isOther && value === '') return '';
            if (isOther && value === '') return requiredCheck ? messages.relationOtherRequired : '';
            if (value !== '' && !isValidShortLabel(value)) return messages.unsafeInput;
            return '';
        }

        if (field === 'complaint_categories') {
            return selectedCategoriesCount() === 0 && requiredCheck ? messages.categoriesRequired : '';
        }

        if (field === 'category_other' && categoryOtherInput) {
            const value = normalizePersonName(categoryOtherInput.value);
            if (value === '') return '';
            if (!isValidShortLabel(value)) return messages.unsafeInput;
            return '';
        }

        if (field === 'complaint_detail' && complaintDetailTextarea) {
            const value = normalizeMessage(complaintDetailTextarea.value);
            if (value === '') return requiredCheck ? messages.detailRequired : '';
            if (value.length < 10) return messages.detailMin;
            if (containsSqlInjectionSignature(value)) return messages.unsafeInput;
            return '';
        }

        if (field === 'expected_solution' && expectedSolutionTextarea) {
            const value = normalizeMessage(expectedSolutionTextarea.value);
            if (value === '') return requiredCheck ? messages.solutionRequired : '';
            if (value.length < 5) return messages.solutionMin;
            if (containsSqlInjectionSignature(value)) return messages.unsafeInput;
            return '';
        }

        return '';
    }

    relationInputs.forEach((input) => {
        input.addEventListener('change', () => {
            setFieldError('relation_to_patient', '');
            if (input.checked && input.value === 'Diri Sendiri' && reporterNameInput && patientNameInput) {
                const name = normalizePersonName(reporterNameInput.value);
                if (name !== '') {
                    patientNameInput.value = name;
                    setFieldError('patient_name', validateField('patient_name', { requiredCheck: false }));
                }
            }

            if (input.checked && input.value === 'Lainnya') {
                if (relationOtherContainer) relationOtherContainer.classList.remove('d-none');
                if (relationOtherInput) relationOtherInput.focus();
            } else {
                if (relationOtherContainer) relationOtherContainer.classList.add('d-none');
                setFieldError('relation_other', '');
            }
        });
    });

    if (reporterNameInput) {
        reporterNameInput.addEventListener('input', () => {
            if (selectedRelation() === 'Diri Sendiri' && patientNameInput) {
                patientNameInput.value = reporterNameInput.value;
            }
            if (reporterNameInput.classList.contains('is-invalid')) {
                setFieldError('reporter_name', '');
            }
        });

        reporterNameInput.addEventListener('blur', (event) => {
            reporterNameInput.value = normalizePersonName(reporterNameInput.value);
            if (event.relatedTarget === submitBtn) return;
            const hasValue = reporterNameInput.value !== '';
            const wasInvalid = reporterNameInput.classList.contains('is-invalid');
            if (hasValue || wasInvalid) {
                setFieldError('reporter_name', validateField('reporter_name', { requiredCheck: wasInvalid }));
            }
        });
    }

    if (patientNameInput) {
        patientNameInput.addEventListener('input', () => {
            if (patientNameInput.classList.contains('is-invalid')) {
                setFieldError('patient_name', '');
            }
        });

        patientNameInput.addEventListener('blur', (event) => {
            patientNameInput.value = normalizePersonName(patientNameInput.value);
            if (event.relatedTarget === submitBtn) return;
            const hasValue = patientNameInput.value !== '';
            const wasInvalid = patientNameInput.classList.contains('is-invalid');
            if (hasValue || wasInvalid) {
                setFieldError('patient_name', validateField('patient_name', { requiredCheck: wasInvalid }));
            }
        });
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
                phoneInput.value = normalizeIndonesianPhone(sanitizePhoneTyping(phoneInput.value));
                setFieldError('phone_number', validateField('phone_number', { requiredCheck: false }));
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

    if (relationOtherInput) {
        relationOtherInput.addEventListener('input', () => {
            if (relationOtherInput.classList.contains('is-invalid')) setFieldError('relation_other', '');
        });
        relationOtherInput.addEventListener('blur', (event) => {
            relationOtherInput.value = normalizePersonName(relationOtherInput.value);
            if (event.relatedTarget === submitBtn) return;
            if (relationOtherInput.value !== '' || relationOtherInput.classList.contains('is-invalid')) {
                setFieldError('relation_other', validateField('relation_other', { requiredCheck: selectedRelation() === 'Lainnya' }));
            }
        });
    }

    categoryInputs.forEach((input) => {
        input.addEventListener('change', () => {
            if (selectedCategoriesCount() > 0) {
                setFieldError('complaint_categories', '');
            }
            if (input.value === 'Lainnya' && categoryOtherContainer) {
                if (input.checked) {
                    categoryOtherContainer.classList.remove('d-none');
                    if (categoryOtherInput) categoryOtherInput.focus();
                } else {
                    categoryOtherContainer.classList.add('d-none');
                    setFieldError('category_other', '');
                }
            }
        });
    });

    if (categoryOtherInput) {
        categoryOtherInput.addEventListener('input', () => {
            if (categoryOtherInput.classList.contains('is-invalid')) setFieldError('category_other', '');
        });
        categoryOtherInput.addEventListener('blur', (event) => {
            categoryOtherInput.value = normalizePersonName(categoryOtherInput.value);
            if (event.relatedTarget === submitBtn) return;
            if (categoryOtherInput.value !== '' || categoryOtherInput.classList.contains('is-invalid')) {
                setFieldError('category_other', validateField('category_other', { requiredCheck: false }));
            }
        });
    }

    if (complaintDetailTextarea) {
        updateCounter(complaintDetailTextarea, complaintDetailCounter, 3000);
        complaintDetailTextarea.addEventListener('input', () => {
            updateCounter(complaintDetailTextarea, complaintDetailCounter, 3000);
            if (complaintDetailTextarea.classList.contains('is-invalid')) setFieldError('complaint_detail', '');
        });
        complaintDetailTextarea.addEventListener('blur', (event) => {
            if (event.relatedTarget === submitBtn) return;
            if (complaintDetailTextarea.value.trim() !== '' || complaintDetailTextarea.classList.contains('is-invalid')) {
                setFieldError('complaint_detail', validateField('complaint_detail', { requiredCheck: complaintDetailTextarea.classList.contains('is-invalid') }));
            }
        });
    }

    if (expectedSolutionTextarea) {
        updateCounter(expectedSolutionTextarea, expectedSolutionCounter, 1500);
        expectedSolutionTextarea.addEventListener('input', () => {
            updateCounter(expectedSolutionTextarea, expectedSolutionCounter, 1500);
            if (expectedSolutionTextarea.classList.contains('is-invalid')) setFieldError('expected_solution', '');
        });
        expectedSolutionTextarea.addEventListener('blur', (event) => {
            if (event.relatedTarget === submitBtn) return;
            if (expectedSolutionTextarea.value.trim() !== '' || expectedSolutionTextarea.classList.contains('is-invalid')) {
                setFieldError('expected_solution', validateField('expected_solution', { requiredCheck: expectedSolutionTextarea.classList.contains('is-invalid') }));
            }
        });
    }

    form.addEventListener('submit', (event) => {
        if (reporterNameInput) reporterNameInput.value = normalizePersonName(reporterNameInput.value);
        if (patientNameInput) patientNameInput.value = normalizePersonName(patientNameInput.value);
        if (phoneInput) phoneInput.value = normalizeIndonesianPhone(phoneInput.value);
        if (relationOtherInput) relationOtherInput.value = normalizePersonName(relationOtherInput.value);
        if (categoryOtherInput) categoryOtherInput.value = normalizePersonName(categoryOtherInput.value);
        if (complaintDetailTextarea) complaintDetailTextarea.value = normalizeMessage(complaintDetailTextarea.value);
        if (expectedSolutionTextarea) expectedSolutionTextarea.value = normalizeMessage(expectedSolutionTextarea.value);

        const fieldOrder = [
            'reporter_name',
            'phone_number',
            'relation_to_patient',
            'relation_other',
            'patient_name',
            'complaint_categories',
            'category_other',
            'complaint_detail',
            'expected_solution',
        ];

        let firstInvalidTarget = null;
        fieldOrder.forEach((field) => {
            const err = validateField(field, { requiredCheck: true });
            setFieldError(field, err);
            if (err && !firstInvalidTarget) {
                firstInvalidTarget = form.querySelector(`[name="${field}"]`)
                    || form.querySelector(`[name="${field}[]"]`)
                    || form.querySelector(`[data-error-for="${field}"]`);
            }
        });

        if (firstInvalidTarget) {
            event.preventDefault();
            if (typeof firstInvalidTarget.focus === 'function') {
                try {
                    firstInvalidTarget.focus({ preventScroll: true });
                } catch {
                    firstInvalidTarget.focus();
                }
            }
            if (typeof firstInvalidTarget.scrollIntoView === 'function') {
                firstInvalidTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            if (btnText) btnText.classList.add('d-none');
            if (btnSpinner) btnSpinner.classList.remove('d-none');
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPatientFeedbackForm);
} else {
    initPatientFeedbackForm();
}

const SQLI_PATTERNS = [
    /(?:'|%27|")\s*(?:or|and)\s*(?:(?:'|")[^'"]*(?:'|")\s*=\s*(?:'|")[^'"]*(?:'|")?|\d+\s*=\s*\d+|true\b)/i,
    /;\s*(?:drop|alter|truncate|delete\s+from|insert\s+into|update\s+\w+\s+set|exec(?:ute)?|select\b)/i,
    /\bunion\s+(?:all\s+)?select\b/i,
    /\b(?:pg_sleep\s*\(|sleep\s*\(\s*\d+|waitfor\s+delay\b|benchmark\s*\(|extractvalue\s*\(|updatexml\s*\(|information_schema\b|xp_cmdshell\b|load_file\s*\(|into\s+outfile\b)/i,
    /(?:'|")\s*(?:--|#|\/\*)/,
];

const PERSON_NAME_REGEX = /^\p{L}[\p{L}\p{M}\s.,'\u2019-]*$/u;
const SHORT_LABEL_REGEX = /^[\p{L}\p{M}0-9\s.,'\u2019\-/()&]+$/u;
const PHONE_ALLOWED_RAW_REGEX = /^\+?[0-9\s\-.]+$/;
const INDONESIAN_MOBILE_REGEX = /^08[1-9][0-9]{7,10}$/;
const STRICT_EMAIL_REGEX = /^[^\s@'"<>()\\,;:`]+@[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/i;
const EMAIL_TLD_REGEX = /\.[a-z]{2,}$/i;
const UTM_REGEX = /^[A-Za-z0-9_.\-\s]+$/;

export function stripControlChars(value, preserveNewlines = false) {
    const str = String(value ?? '');
    if (preserveNewlines) {
        return str
            .replace(/\r\n?/g, '\n')
            .replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F\u007F]/g, '');
    }

    return str.replace(/[\u0000-\u001F\u007F]/g, '');
}

/**
 * Strip letters, quotes, and foreign symbols in real time while typing a phone number.
 */
export function sanitizePhoneTyping(value) {
    const cleaned = stripControlChars(value, false);
    let result = '';

    for (let i = 0; i < cleaned.length; i++) {
        const ch = cleaned[i];
        if (ch === '+' && result.length === 0) {
            result += ch;
        } else if (/[0-9\s\-.]/.test(ch)) {
            if ((ch === '-' && result.endsWith('-')) || (/\s/.test(ch) && result.endsWith(' '))) {
                continue;
            }
            result += /\s/.test(ch) ? ' ' : ch;
        }
    }

    return result.slice(0, 20);
}

/**
 * Convert Indonesian cellular/WhatsApp prefixes (+628 / 628) and separators into canonical 08xxxxxxxxxx.
 * Returns raw trimmed value when disallowed characters are present so validation rejects it.
 */
export function normalizeIndonesianPhone(raw) {
    const cleaned = stripControlChars(raw, false).trim();
    if (cleaned === '' || cleaned.includes('--') || !PHONE_ALLOWED_RAW_REGEX.test(cleaned)) {
        return cleaned;
    }

    const compact = cleaned.replace(/[\s\-.]/g, '');
    if (compact.startsWith('+628')) {
        return `0${compact.slice(3)}`;
    }
    if (compact.startsWith('628')) {
        return `0${compact.slice(2)}`;
    }

    return compact;
}

export function isValidIndonesianPhone(value) {
    return INDONESIAN_MOBILE_REGEX.test(String(value ?? ''));
}

/**
 * Remove spaces, quotes, and angle brackets in real time and force lowercase on email inputs.
 */
export function sanitizeEmailTyping(value) {
    return stripControlChars(value, false)
        .replace(/[\s'"<>()\\,;:`]/g, '')
        .toLowerCase()
        .slice(0, 150);
}

export function normalizeEmail(raw) {
    return stripControlChars(raw, false).trim().toLowerCase();
}

export function isValidEmail(email) {
    const value = String(email ?? '');
    if (value === '' || value.length > 150 || value.includes('..')) {
        return false;
    }
    if (!STRICT_EMAIL_REGEX.test(value)) {
        return false;
    }

    const atIdx = value.lastIndexOf('@');
    if (atIdx < 1) {
        return false;
    }

    return EMAIL_TLD_REGEX.test(value.slice(atIdx + 1));
}

export function normalizePersonName(raw) {
    return stripControlChars(raw, false).replace(/\s+/g, ' ').trim();
}

export function isValidPersonName(name) {
    const trimmed = String(name ?? '').trim();
    if (trimmed === '' || trimmed.includes('--')) {
        return false;
    }

    return PERSON_NAME_REGEX.test(trimmed);
}

export function isValidShortLabel(value) {
    const trimmed = String(value ?? '').trim();
    if (trimmed === '' || trimmed.includes('--') || /^[=+\-@]/.test(trimmed)) {
        return false;
    }
    if (containsSqlInjectionSignature(trimmed)) {
        return false;
    }

    return SHORT_LABEL_REGEX.test(trimmed);
}

export function sanitizeUtmParam(raw, maxLen = 100) {
    const cleaned = stripControlChars(raw, false).trim();
    if (cleaned === '' || cleaned.includes('--') || !UTM_REGEX.test(cleaned)) {
        return '';
    }

    return cleaned.slice(0, maxLen);
}

export function normalizeMessage(raw) {
    return stripControlChars(raw, true).trim();
}

export function containsSqlInjectionSignature(value) {
    const text = String(value ?? '');
    if (text.trim() === '') {
        return false;
    }

    return SQLI_PATTERNS.some((pattern) => pattern.test(text));
}

/**
 * Update an input's value while keeping caret position stable for mid-string edits.
 */
export function applySanitizedInputValue(input, nextValue) {
    if (!input || input.value === nextValue) {
        return;
    }

    const start = typeof input.selectionStart === 'number' ? input.selectionStart : nextValue.length;
    const diff = input.value.length - nextValue.length;
    input.value = nextValue;

    if (typeof input.setSelectionRange === 'function') {
        const nextPos = Math.max(0, Math.min(nextValue.length, start - Math.max(0, diff)));
        try {
            input.setSelectionRange(nextPos, nextPos);
        } catch {
            // Some input types (such as email in certain browsers) do not allow setSelectionRange.
        }
    }
}

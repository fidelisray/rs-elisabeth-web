import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import {
    containsSqlInjectionSignature,
    isValidEmail,
    isValidPhone,
    isValidPersonName,
    isValidShortLabel,
    normalizeEmail,
    normalizePhone,
    normalizeMessage,
    normalizePersonName,
    sanitizeEmailTyping,
    sanitizePhoneTyping,
    sanitizeUtmParam,
} from '../../resources/js/utils/public-form-guard.js';

// Shared with tests/Unit/PublicFormInputGuardTest.php so browser and server rules cannot drift apart.
const cases = JSON.parse(readFileSync(new URL('../Fixtures/public-form-guard.json', import.meta.url), 'utf8'));

test('strips letters and quotes from phone numbers while typing', () => {
    assert.equal(sanitizePhoneTyping("abc+62 812-3456' OR 1=1--7890"), '+62 812-3456 11-7890');
    assert.equal(sanitizePhoneTyping('++62+81234567890'), '+6281234567890');
    assert.equal(sanitizePhoneTyping('(024) 8310076'), '(024) 8310076');
});

test('accepts mobile, landline, and foreign phone numbers and rejects unusable ones', () => {
    for (const [raw, expected] of Object.entries(cases.phones.valid)) {
        assert.equal(normalizePhone(raw), expected, `Normalized: ${raw}`);
        assert.equal(isValidPhone(expected), true, `Expected valid phone: ${raw}`);
        assert.equal(normalizePhone(expected), expected, `Normalized twice: ${raw}`);
    }
    for (const raw of cases.phones.invalid) {
        assert.equal(isValidPhone(normalizePhone(raw)), false, `Expected invalid phone: ${raw}`);
    }
});

test('flags the same messages as the server-side guard', () => {
    for (const message of cases.messages.safe) {
        assert.equal(containsSqlInjectionSignature(message), false, `Unexpected false positive for: ${message}`);
    }
    for (const payload of cases.messages.attacks) {
        assert.equal(containsSqlInjectionSignature(payload), true, `Expected SQLi signature match for: ${payload}`);
    }
});

test('sanitizes email typing, lowercases, and requires valid TLD domain', () => {
    assert.equal(sanitizeEmailTyping("  Budi.Santoso' <script>@GMAIL.COM "), 'budi.santososcript@gmail.com');
    assert.equal(normalizeEmail('  Budi.Santoso@RS-ELISABETH.CO.ID  '), 'budi.santoso@rs-elisabeth.co.id');

    assert.equal(isValidEmail(normalizeEmail('Budi.Santoso@RS-ELISABETH.CO.ID')), true);
    assert.equal(isValidEmail(normalizeEmail('pasien+mcu@gmail.com')), true);
    assert.equal(isValidEmail('budi@localhost'), false);
    assert.equal(isValidEmail('budi@127.0.0.1'), false);
    assert.equal(isValidEmail("admin'--@example.com"), false);
    assert.equal(isValidEmail('budi..santoso@gmail.com'), false);
    assert.equal(isValidEmail('budi santoso@gmail.com'), false);
});

test('validates human names with medical titles while rejecting digits, formulas, and SQL comments', () => {
    assert.equal(normalizePersonName('  dr.   Siti   Nur-Aini,   Sp.PD  '), 'dr. Siti Nur-Aini, Sp.PD');
    assert.equal(isValidPersonName('dr. Siti Nur-Aini, Sp.PD'), true);
    assert.equal(isValidPersonName("Ahmad Syafi'i"), true);
    assert.equal(isValidPersonName('Maria Kristina'), true);

    assert.equal(isValidPersonName('Budi 123'), false);
    assert.equal(isValidPersonName("=CMD|' /C calc'!A0"), false);
    assert.equal(isValidPersonName('Budi -- DROP TABLE users'), false);
    assert.equal(isValidPersonName('<script>alert(1)</script>'), false);
    assert.equal(isValidPersonName("' OR '1'='1"), false);
});

test('detects multi-token SQL injection payloads without false positives on medical prose', () => {
    const exploits = [
        "' OR '1'='1",
        "1' OR 1=1 --",
        "'; DROP TABLE crm_leads; --",
        "1 UNION SELECT username, password FROM users",
        "1 UNION ALL SELECT null, version()",
        "test'; SELECT pg_sleep(5)--",
        "admin'--",
        'WAITFOR DELAY 0:0:5',
        'SELECT * FROM information_schema.tables',
    ];

    for (const payload of exploits) {
        assert.equal(containsSqlInjectionSignature(payload), true, `Expected SQLi signature match for: ${payload}`);
    }

    const legitimateMessages = [
        'Mohon informasi rincian paket MCU jantung dan jadwal tersedia.',
        "Saya ingin update jadwal kontrol dr. Syafi'i atau select paket rawat inap VIP.",
        'Mohon info biaya operasi; apakah bisa menggunakan BPJS Kesehatan?',
        'Antrean poli anak pukul 09:00 - 11:00; mohon perbaikan ruang tunggu.',
    ];

    for (const msg of legitimateMessages) {
        assert.equal(containsSqlInjectionSignature(normalizeMessage(msg)), false, `Unexpected false positive for: ${msg}`);
    }
});

test('sanitizes UTM query values and validates short free-form labels', () => {
    assert.equal(sanitizeUtmParam('instagram_ads-2026'), 'instagram_ads-2026');
    assert.equal(sanitizeUtmParam("' OR 1=1 --"), '');
    assert.equal(sanitizeUtmParam('utm;DROP TABLE'), '');

    assert.equal(isValidShortLabel('Kerabat / Tetangga (Wali)'), true);
    assert.equal(isValidShortLabel('=SUM(A1:A5)'), false);
    assert.equal(isValidShortLabel("Lainnya' OR '1'='1"), false);
});

import test from 'node:test';
import assert from 'node:assert/strict';
import {
    containsSqlInjectionSignature,
    isValidEmail,
    isValidIndonesianPhone,
    isValidPersonName,
    isValidShortLabel,
    normalizeEmail,
    normalizeIndonesianPhone,
    normalizeMessage,
    normalizePersonName,
    sanitizeEmailTyping,
    sanitizePhoneTyping,
    sanitizeUtmParam,
} from '../../resources/js/utils/public-form-guard.js';

test('sanitizes phone typing in real time and normalizes Indonesian numbers to 08xxxxxxxxxx', () => {
    assert.equal(sanitizePhoneTyping("abc+62 812-3456' OR 1=1--7890"), '+62 812-3456 11-7890');
    assert.equal(sanitizePhoneTyping('++62+81234567890'), '+6281234567890');

    assert.equal(normalizeIndonesianPhone('+62 812-3456-7890'), '081234567890');
    assert.equal(normalizeIndonesianPhone('62857.1234.567'), '08571234567');
    assert.equal(normalizeIndonesianPhone('0812-3456-7890'), '081234567890');
    assert.equal(isValidIndonesianPhone(normalizeIndonesianPhone('+62 812-3456-7890')), true);
    assert.equal(isValidIndonesianPhone(normalizeIndonesianPhone('6281234567890')), true);
    assert.equal(isValidIndonesianPhone(normalizeIndonesianPhone('0812345678')), true);
    assert.equal(isValidIndonesianPhone(normalizeIndonesianPhone('0812345678901')), true);

    // Polluted raw input with letters or SQL quotes must not be silently stripped into a valid number.
    const polluted = normalizeIndonesianPhone("081234567890' OR '1'='1");
    assert.equal(isValidIndonesianPhone(polluted), false);
    assert.equal(isValidIndonesianPhone(normalizeIndonesianPhone('0812--34567890')), false);
    assert.equal(isValidIndonesianPhone(normalizeIndonesianPhone('0000000000')), false);
    assert.equal(isValidIndonesianPhone(normalizeIndonesianPhone('0801234567')), false);
    assert.equal(isValidIndonesianPhone(normalizeIndonesianPhone('081234567')), false);
    assert.equal(isValidIndonesianPhone(normalizeIndonesianPhone('08123456789012')), false);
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

import test from 'node:test';
import assert from 'node:assert/strict';

// Pengunjung di Honolulu (UTC-10): tanggal perangkatnya bisa tertinggal sehari dari rumah sakit.
process.env.TZ = 'Pacific/Honolulu';
globalThis.document = { documentElement: { lang: 'id' } };

const { calculateNextDate } = await import('../../resources/js/dokter/dokterUI.js');

const MONDAY = 1;
const TUESDAY = 2;

test('booking date follows the hospital day instead of the device time zone', () => {
    // Senin 28 Desember 2026 pukul 07.00 WIB, masih Minggu siang di Honolulu.
    const mondayMorning = new Date('2026-12-28T07:00:00+07:00');

    const today = calculateNextDate(MONDAY, '08:00 - 12:00', mondayMorning);
    assert.equal(today.dateIso, '2026-12-28');
    assert.equal(today.isToday, true);
    assert.equal(today.formatted, 'Senin, 28 Desember 2026');

    assert.equal(calculateNextDate(TUESDAY, '08:00 - 12:00', mondayMorning).dateIso, '2026-12-29');
});

test('a session that has ended in WIB moves to the following week', () => {
    const mondayAfternoon = new Date('2026-12-28T12:01:00+07:00');

    assert.equal(calculateNextDate(MONDAY, '08:00 - 12:00', mondayAfternoon).dateIso, '2027-01-04');
    assert.equal(calculateNextDate(MONDAY, '16:00 - 18:00', mondayAfternoon).dateIso, '2026-12-28');
});

import test from 'node:test';
import assert from 'node:assert/strict';
import { fetchAllDokter, state } from '../../resources/js/dokter/dokterService.js';
import { createDoctorCard, showError } from '../../resources/js/dokter/dokterUI.js';

const DOCTOR_ROW = { ParamedicCode: 'D1', ParamedicName: 'dr. Uji', DayNumber: 1, SpecialityCode: 'KSM-01', ServiceUnitCode: 'PL-01', OperationalTimeName: '08:00 - 10:00' };

function withDom({ lang = 'id', regOnlineUrl = null } = {}, run) {
    const elements = { 'daftar-dokter': { innerHTML: '' }, doctorPagination: { innerHTML: 'lama' } };
    globalThis.document = {
        documentElement: { lang },
        getElementById: (id) => elements[id] ?? null,
        querySelectorAll: () => [],
        querySelector: (selector) => (selector === 'meta[name="regonline-url"]' && regOnlineUrl ? { content: regOnlineUrl } : null),
    };
    const originalError = console.error;
    console.error = () => {};
    return Promise.resolve(run(elements)).finally(() => {
        console.error = originalError;
        delete globalThis.document;
        delete globalThis.fetch;
    });
}

test('a server failure is reported as unavailable, and a retry can recover', () => withDom({}, async () => {
    globalThis.fetch = async () => ({ ok: false, status: 503 });
    assert.equal(await fetchAllDokter(), false);
    assert.equal(state.loadStatus, 'unavailable');

    globalThis.fetch = async () => ({ ok: true, json: async () => [DOCTOR_ROW] });
    assert.equal(await fetchAllDokter(), true);
    assert.equal(state.loadStatus, 'ready');
    assert.equal(state.fullDoctorList.length, 1);
}));

test('a request that never answers is aborted after the timeout', () => withDom({}, async () => {
    globalThis.fetch = (_url, { signal }) => new Promise((_resolve, reject) => {
        signal.addEventListener('abort', () => reject(new Error('aborted')));
    });
    assert.equal(await fetchAllDokter(20), false);
    assert.equal(state.loadStatus, 'unavailable');
}));

test('the failure message offers a retry and does not claim the doctor does not exist', () => withDom({}, (elements) => {
    showError();
    assert.match(elements['daftar-dokter'].innerHTML, /role="alert"/);
    assert.match(elements['daftar-dokter'].innerHTML, /<button type="button"[^>]*data-retry-doctors/);
    assert.match(elements['daftar-dokter'].innerHTML, /Coba Lagi/);
    assert.doesNotMatch(elements['daftar-dokter'].innerHTML, /Dokter Tidak Ditemukan/);
    assert.equal(elements.doctorPagination.innerHTML, '');
}));

test('the failure message is translated', () => withDom({ lang: 'en' }, (elements) => {
    showError();
    assert.match(elements['daftar-dokter'].innerHTML, /Try Again/);
    assert.doesNotMatch(elements['daftar-dokter'].innerHTML, /Doctor Not Found/);
}));

test('the appointment link uses the configured RegOnline address', () => withDom({ regOnlineUrl: 'https://regonline.uji.test' }, () => {
    const doctor = { entry_id: 'x', paramedicCode: 'D1', paramedicName: 'dr. Uji', specialtyCode: 'KSM-01', schedule: {} };
    assert.match(createDoctorCard(doctor), /href='https:\/\/regonline\.uji\.test'/);
}));

import test from 'node:test';
import assert from 'node:assert/strict';
import { renderProfile } from '../../resources/js/dokter/dokterUI.js';
import { preprocessingApiData } from '../../resources/js/dokter/dokterService.js';

test('CMS text is assigned as text and cleared when a profile is unavailable', () => {
    const ids = ['doctor-profile-status', 'doctor-profile-sections', 'doctor-section-bio', 'doctor-profile-bio', 'doctor-section-education', 'doctor-profile-education', 'namaDokter'];
    const elements = Object.fromEntries(ids.map((id) => [id, { textContent: '', innerHTML: '', hidden: false }]));
    const { 'doctor-profile-status': status, 'doctor-profile-sections': sections, 'doctor-section-bio': bioSection, 'doctor-profile-bio': bio } = elements;
    globalThis.document = { documentElement: { lang: 'en' }, getElementById: (id) => elements[id] ?? null, querySelector: () => null };
    try {
        renderProfile('ready', { name: 'Doctor', bio: '<img src=x onerror=alert(1)>', education: null });
        assert.equal(bio.textContent, '<img src=x onerror=alert(1)>');
        assert.equal(bio.innerHTML, '');
        assert.equal(bioSection.hidden, false);
        assert.equal(sections.hidden, false);
        assert.equal(elements['doctor-section-education'].hidden, true);
        assert.equal(status.hidden, true);

        renderProfile('unavailable');
        assert.equal(bio.textContent, '');
        assert.equal(sections.hidden, true);
        assert.equal(status.hidden, false);
        assert.match(status.textContent, /could not be loaded/);
    } finally { delete globalThis.document; }
});

test('Malformed schedule rows do not crash preprocessing', () => {
    assert.deepEqual(preprocessingApiData(null), []);
    assert.deepEqual(preprocessingApiData([{ ParamedicCode: 'D1', DayNumber: 99 }]), []);
    const result = preprocessingApiData([{ ParamedicCode: 'D1', DayNumber: 1, ParamedicName: 'Doctor' }]);
    assert.equal(result[0].paramedicCode, 'D1');
    assert.deepEqual(result[0].schedule[1][0].jam, []);
});

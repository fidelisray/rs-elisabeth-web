import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Bootstrap hanya mengembalikan fokus bila modal dibuka lewat data-bs-toggle. Modal yang dibuka dari
// JavaScript (profil dokter, booking, promo) mengembalikannya ke elemen yang terakhir dipakai di halaman.
let modalOpener = null;

document.addEventListener('show.bs.modal', () => {
    const active = document.activeElement;
    if (active && active !== document.body && !active.closest('.modal')) {
        modalOpener = active;
    }
});

document.addEventListener('hidden.bs.modal', () => {
    window.requestAnimationFrame(() => {
        // Modal lain langsung menggantikannya, misalnya dari profil dokter ke konfirmasi booking
        if (document.body.classList.contains('modal-open')) return;
        if (modalOpener?.isConnected) modalOpener.focus({ preventScroll: true });
        modalOpener = null;
    });
});

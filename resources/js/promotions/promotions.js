document.addEventListener('DOMContentLoaded', () => {
    const promoModal = document.getElementById('promoModal');
    if (!promoModal) return;

    const modalTitle = promoModal.querySelector('#promoModalTitle');
    const modalDesc = promoModal.querySelector('#promoModalDesc');
    const modalImg = promoModal.querySelector('#promoModalImg');
    const modalWaBtn = promoModal.querySelector('#promoModalWaBtn');
    const modalLeadBtn = promoModal.querySelector('#promoModalLeadBtn');

    function populatePromoModal(triggerCard) {
        if (!triggerCard) return;

        const title = triggerCard.getAttribute('data-title') || '';
        const desc = triggerCard.getAttribute('data-desc') || '';
        const img = triggerCard.getAttribute('data-img') || '';
        const promoId = triggerCard.getAttribute('data-promo-id') || '';
        const waUrl = triggerCard.getAttribute('data-wa-url') || '';

        if (modalTitle) modalTitle.textContent = title;
        if (modalDesc) modalDesc.innerHTML = desc;
        if (modalImg) modalImg.src = img;
        if (modalWaBtn && waUrl) modalWaBtn.setAttribute('href', waUrl);

        if (modalLeadBtn) {
            modalLeadBtn.setAttribute('data-lead-source-id', promoId);
            modalLeadBtn.setAttribute('data-lead-context-title', title);
        }
    }

    promoModal.addEventListener('show.bs.modal', (event) => {
        populatePromoModal(event.relatedTarget);
    });

    // Deep-link ?promo={slug} dari tombol Pratinjau Live CMS atau tautan berbagi
    const params = new URLSearchParams(window.location.search);
    const targetSlug = (params.get('promo') || '').trim();
    if (targetSlug !== '') {
        const cards = Array.from(document.querySelectorAll('[data-promo-slug]'));
        const matchingCard = cards.find((el) => el.getAttribute('data-promo-slug') === targetSlug);
        if (matchingCard && window.bootstrap && typeof window.bootstrap.Modal === 'function') {
            populatePromoModal(matchingCard);
            window.bootstrap.Modal.getOrCreateInstance(promoModal).show(matchingCard);
        }
    }
});

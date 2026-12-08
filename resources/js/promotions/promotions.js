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

    function hasOtherOpenModal() {
        return Array.from(document.querySelectorAll('.modal')).some(
            (el) =>
                el !== promoModal &&
                (el.classList.contains('show') || el.style.display === 'block'),
        );
    }

    promoModal.addEventListener('show.bs.modal', (event) => {
        if (hasOtherOpenModal()) {
            event.preventDefault();
            return;
        }

        if (event.relatedTarget) {
            populatePromoModal(event.relatedTarget);
        }
    });

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        if (!target) return;

        const card = target.closest('[data-promo-card]');
        if (!card) return;

        if (target.closest('a, button, [data-crm-lead-trigger]')) {
            return;
        }

        if (hasOtherOpenModal()) {
            return;
        }

        populatePromoModal(card);
        if (window.bootstrap && typeof window.bootstrap.Modal === 'function') {
            window.bootstrap.Modal.getOrCreateInstance(promoModal).show(card);
        }
    });

    // Deep-link ?promo={slug} dari tombol Pratinjau Live CMS, popup tema, atau tautan berbagi (mendukung slug ID/EN)
    const params = new URLSearchParams(window.location.search);
    const targetSlug = (params.get('promo') || '').trim();
    if (targetSlug !== '') {
        const cards = Array.from(document.querySelectorAll('[data-promo-slug]'));
        const matchingCard = cards.find((el) => {
            if (el.getAttribute('data-promo-slug') === targetSlug) {
                return true;
            }

            const altSlugs = (el.getAttribute('data-promo-alt-slugs') || '')
                .split('|')
                .map((s) => s.trim())
                .filter(Boolean);

            return altSlugs.includes(targetSlug);
        });
        if (matchingCard && window.bootstrap && typeof window.bootstrap.Modal === 'function') {
            populatePromoModal(matchingCard);
            window.bootstrap.Modal.getOrCreateInstance(promoModal).show(matchingCard);
        }
    }
});

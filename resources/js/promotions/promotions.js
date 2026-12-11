document.addEventListener('DOMContentLoaded', () => {
    initPosterSkeletons();
    initPromotionCatalogFilter();
    initPromoQuickViewModal();
});

function initPosterSkeletons() {
    const images = document.querySelectorAll('[data-promo-img]');
    images.forEach((img) => {
        const wrapper = img.closest('[data-promo-skeleton]');
        if (!wrapper) return;

        const markLoaded = () => {
            wrapper.classList.add('is-loaded');
        };

        if (img.complete) {
            markLoaded();
        } else {
            img.addEventListener('load', markLoaded, { once: true });
            img.addEventListener('error', markLoaded, { once: true });
        }
    });
}

function initPromotionCatalogFilter() {
    const root = document.querySelector('[data-promo-catalog]');
    if (!root) return;

    const filterBar = root.querySelector('[data-promo-filter-bar]');
    const chips = Array.from(root.querySelectorAll('[data-promo-filter-chip]'));
    const featuredWrap = root.querySelector('[data-promo-featured-wrap]');
    const featuredCard = root.querySelector('[data-promo-featured]');
    const gridSection = root.querySelector('[data-promo-grid-section]');
    const gridItems = Array.from(root.querySelectorAll('[data-promo-grid-item]'));
    const countEl = root.querySelector('[data-promo-count]');
    const totalCountEl = root.querySelector('[data-promo-total-count]');
    const emptyEl = root.querySelector('[data-promo-filter-empty]');
    const resetBtn = root.querySelector('[data-promo-reset-filter]');

    if (!chips.length) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const countTemplate = countEl ? (countEl.getAttribute('data-count-template') || ':count paket tersedia') : ':count paket tersedia';
    const totalCountTemplate = totalCountEl ? (totalCountEl.getAttribute('data-count-template') || countTemplate) : countTemplate;

    function formatCount(count, template = countTemplate) {
        return template.replace(':count', String(count));
    }

    function updateUrlCategory(categorySlug) {
        try {
            const url = new URL(window.location.href);
            if (categorySlug) {
                url.searchParams.set('kategori', categorySlug);
            } else {
                url.searchParams.delete('kategori');
            }
            window.history.replaceState({ kategori: categorySlug }, '', url.toString());
        } catch {
            // Abaikan bila history API dibatasi pada konteks tertentu
        }
    }

    function applyFilter(rawCategory, syncUrl = true) {
        const category = (rawCategory || '').trim();

        chips.forEach((chip) => {
            const chipCat = (chip.getAttribute('data-category') || '').trim();
            const isActive = chipCat === category;
            chip.classList.toggle('is-active', isActive);
            chip.setAttribute('aria-selected', isActive ? 'true' : 'false');
            chip.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });

        let featuredVisible = false;
        if (featuredWrap && featuredCard) {
            const featuredCat = (featuredCard.getAttribute('data-category') || '').trim();
            featuredVisible = category === '' || (featuredCat !== '' && featuredCat === category);
            featuredWrap.hidden = !featuredVisible;
        }

        let visibleGridCount = 0;
        gridItems.forEach((item) => {
            const itemCat = (item.getAttribute('data-category') || '').trim();
            const match = category === '' || (itemCat !== '' && itemCat === category);
            item.hidden = !match;
            if (match) {
                visibleGridCount += 1;
                if (!reducedMotion) {
                    item.classList.add('is-filtering-out');
                    requestAnimationFrame(() => item.classList.remove('is-filtering-out'));
                }
            }
        });

        if (countEl) {
            countEl.textContent = formatCount(visibleGridCount);
        }

        const totalVisible = visibleGridCount + (featuredVisible ? 1 : 0);

        if (totalCountEl) {
            totalCountEl.textContent = formatCount(totalVisible, totalCountTemplate);
        }

        if (gridSection) {
            gridSection.hidden = visibleGridCount === 0;
        }

        if (emptyEl) {
            emptyEl.hidden = totalVisible > 0;
        }

        if (syncUrl) {
            updateUrlCategory(category);
        }
    }

    chips.forEach((chip) => {
        chip.addEventListener('click', () => {
            const cat = (chip.getAttribute('data-category') || '').trim();
            applyFilter(cat, true);
        });
    });

    if (filterBar) {
        filterBar.addEventListener('keydown', (event) => {
            const currentIndex = chips.indexOf(document.activeElement);
            if (currentIndex === -1) return;

            let nextIndex = null;
            if (event.key === 'ArrowRight') {
                nextIndex = (currentIndex + 1) % chips.length;
            } else if (event.key === 'ArrowLeft') {
                nextIndex = (currentIndex - 1 + chips.length) % chips.length;
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = chips.length - 1;
            }

            if (nextIndex !== null) {
                event.preventDefault();
                const targetChip = chips[nextIndex];
                targetChip.focus();
                applyFilter((targetChip.getAttribute('data-category') || '').trim(), true);
            }
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            applyFilter('', true);
            if (chips[0]) {
                chips[0].focus();
            }
        });
    }

    window.addEventListener('popstate', () => {
        const params = new URLSearchParams(window.location.search);
        applyFilter(params.get('kategori') || '', false);
    });

    const params = new URLSearchParams(window.location.search);
    const initialCategory = params.has('kategori')
        ? (params.get('kategori') || '')
        : (root.getAttribute('data-initial-category') || '');

    applyFilter(initialCategory, false);
}

function initPromoQuickViewModal() {
    const promoModal = document.getElementById('promoModal');
    if (!promoModal) return;

    const modalImg = promoModal.querySelector('#promoModalImg');
    const modalCategory = promoModal.querySelector('#promoModalCategory');
    const modalTitle = promoModal.querySelector('#promoModalTitle');
    const modalDesc = promoModal.querySelector('#promoModalDesc');
    const modalWaBtn = promoModal.querySelector('#promoModalWaBtn');
    const modalDetailBtn = promoModal.querySelector('#promoModalDetailBtn');
    const modalLeadBtn = promoModal.querySelector('#promoModalLeadBtn');
    const defaultCategoryLabel = modalCategory
        ? (modalCategory.getAttribute('data-default-label') || 'Info Spesial')
        : 'Info Spesial';

    function hasOtherOpenModal() {
        return Boolean(document.querySelector('.modal.show:not(#promoModal)'));
    }

    function populatePromoModal(card) {
        if (!card) return;

        const title = card.getAttribute('data-title') || '';
        const desc = card.getAttribute('data-desc') || '';
        const img = card.getAttribute('data-img') || '';
        const categoryName = (card.getAttribute('data-category-name') || '').trim();
        const waUrl = card.getAttribute('data-wa-url') || '';
        const detailUrl = card.getAttribute('data-detail-url') || '';
        const promoId = card.getAttribute('data-promo-id') || '';

        if (modalTitle) {
            modalTitle.textContent = title;
        }
        if (modalCategory) {
            modalCategory.textContent = categoryName || defaultCategoryLabel;
        }
        if (modalDesc) {
            modalDesc.innerHTML = desc;
        }
        if (modalImg) {
            modalImg.src = img;
            modalImg.alt = title || 'Promo';
        }
        if (modalWaBtn && waUrl) {
            modalWaBtn.href = waUrl;
        }
        if (modalDetailBtn && detailUrl) {
            modalDetailBtn.href = detailUrl;
        }
        if (modalLeadBtn) {
            modalLeadBtn.setAttribute('data-lead-source-id', promoId);
            modalLeadBtn.setAttribute('data-lead-context-title', title);
        }
    }

    promoModal.addEventListener('show.bs.modal', (event) => {
        if (hasOtherOpenModal()) {
            event.preventDefault();
            return;
        }

        const trigger = event.relatedTarget;
        if (trigger && trigger.hasAttribute('data-promo-card')) {
            populatePromoModal(trigger);
        }
    });

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const interactive = event.target.closest('a, button, [data-crm-lead-trigger]');
        if (interactive) {
            return;
        }

        const card = event.target.closest('[data-promo-card]');
        if (!card || hasOtherOpenModal()) {
            return;
        }

        populatePromoModal(card);

        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(promoModal).show(card);
        }
    });
}

import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";

gsap.registerPlugin(ScrollTrigger);

/**
 * Facilities & Services interactive controller.
 * Handles tab navigation, real-time search, category filtering,
 * keyboard accessibility, and smooth GSAP fade transitions.
 */
function initFacilitiesShowcase() {
    const facilityButtons = Array.from(document.querySelectorAll(".btn-facility"));
    const facilityDetails = Array.from(document.querySelectorAll(".facility-detail-item"));
    const searchInput = document.getElementById("facility-search-input");
    const searchClearBtn = document.getElementById("facility-search-clear");
    const categoryPills = Array.from(document.querySelectorAll(".facility-cat-pill"));
    const visibleCountEl = document.getElementById("facility-visible-count");
    const sidebarCountBadge = document.getElementById("sidebar-count-badge");
    const emptyFilterState = document.getElementById("facility-filter-empty");
    const resetFilterBtn = document.getElementById("btn-reset-facility-filter");
    const discoveryBar = document.getElementById("facilities-discovery");
    const sidebarNav = document.getElementById("facility-sidebar-nav");
    const detailStage = document.getElementById("facility-detail-stage");
    const facilityListContainer = document.querySelector(".facility-list");

    if (facilityButtons.length === 0) return;

    const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    let activeTargetId = null;
    let activeCategory = "all";
    let searchQuery = "";
    let detailTimeline = null;
    let transitionSeq = 0;

    function centerActiveCardInStrip(activeBtn, smooth = true) {
        if (!activeBtn || !facilityListContainer) return;

        if (window.innerWidth < 992) {
            const containerRect = facilityListContainer.getBoundingClientRect();
            const btnRect = activeBtn.getBoundingClientRect();
            const currentScroll = facilityListContainer.scrollLeft;
            const targetScroll =
                currentScroll +
                (btnRect.left - containerRect.left) -
                containerRect.width / 2 +
                btnRect.width / 2;

            facilityListContainer.scrollTo({
                left: Math.max(0, targetScroll),
                behavior: smooth && !prefersReducedMotion ? "smooth" : "auto",
            });
        } else {
            activeBtn.scrollIntoView({
                block: "nearest",
                behavior: smooth && !prefersReducedMotion ? "smooth" : "auto",
            });
        }
    }

    function hideDetailImmediately(detailEl) {
        if (!detailEl) return;
        gsap.killTweensOf(detailEl);
        // Rapikan sebelum disembunyikan: GSAP memindahkan elemen tersembunyi untuk mengukurnya, dan video di dalamnya ikut termuat ulang.
        if (!detailEl.hasAttribute("hidden")) {
            gsap.set(detailEl, { clearProps: "opacity,transform" });
        }
        detailEl.classList.remove("active");
        detailEl.setAttribute("hidden", "hidden");
    }

    function animateDetailPanel(detailEl) {
        if (!detailEl || prefersReducedMotion) return;

        if (detailTimeline) {
            detailTimeline.kill();
        }

        const img = detailEl.querySelector(".facility-img-wrapper img");
        const tag = detailEl.querySelector(".facility-tag");
        const title = detailEl.querySelector(".facility-name");
        const divider = detailEl.querySelector(".facility-divider");
        const desc = detailEl.querySelector(".facility-desc");
        const highlights = Array.from(detailEl.querySelectorAll(".facility-highlight-badge"));
        const ctaControls = Array.from(detailEl.querySelectorAll(".facility-cta a, .facility-cta button"));

        const contentTargets = [tag, title, divider, desc].filter(Boolean);

        gsap.set(detailEl, { opacity: 1, y: 0 });

        detailTimeline = gsap.timeline({
            defaults: { ease: "power2.out" },
        });

        if (img) {
            detailTimeline.fromTo(
                img,
                { scale: 1.04, opacity: 0.35 },
                { scale: 1, opacity: 1, duration: 0.44, clearProps: "transform,opacity" },
                0
            );
        }

        if (contentTargets.length > 0) {
            detailTimeline.fromTo(
                contentTargets,
                { y: 12, opacity: 0 },
                { y: 0, opacity: 1, duration: 0.34, stagger: 0.045, clearProps: "transform,opacity" },
                0.05
            );
        }

        if (highlights.length > 0) {
            detailTimeline.fromTo(
                highlights,
                { y: 10, opacity: 0, scale: 0.97 },
                { y: 0, opacity: 1, scale: 1, duration: 0.28, stagger: 0.025, clearProps: "transform,opacity" },
                0.15
            );
        }

        if (ctaControls.length > 0) {
            detailTimeline.fromTo(
                ctaControls,
                { y: 10, opacity: 0 },
                { y: 0, opacity: 1, duration: 0.3, stagger: 0.05, clearProps: "transform,opacity" },
                0.2
            );
        }
    }

    function revealDetailPanel(targetEl, animate) {
        if (!targetEl) return;

        if (detailStage) {
            detailStage.classList.remove("is-filter-empty");
        }

        if (emptyFilterState) {
            gsap.killTweensOf(emptyFilterState);
            emptyFilterState.setAttribute("hidden", "hidden");
            gsap.set(emptyFilterState, { clearProps: "opacity,transform" });
        }

        facilityDetails.forEach((detail) => {
            if (detail !== targetEl) {
                hideDetailImmediately(detail);
            }
        });

        targetEl.classList.add("active");
        targetEl.removeAttribute("hidden");
        gsap.set(targetEl, { clearProps: "opacity,transform" });

        if (animate && !prefersReducedMotion) {
            animateDetailPanel(targetEl);
        }
    }

    function activateFacility(targetId, options = {}) {
        const { animate = true, updateHash = false, centerStrip = true } = options;

        const previousDetail = facilityDetails.find(
            (detail) => detail.classList.contains("active") && !detail.hasAttribute("hidden")
        );
        const activeDetail = document.getElementById(targetId);
        const isEmptyVisible = Boolean(emptyFilterState && !emptyFilterState.hasAttribute("hidden"));

        facilityButtons.forEach((btn) => {
            const isMatch = btn.getAttribute("data-target") === targetId;
            btn.classList.toggle("active", isMatch);
            btn.setAttribute("aria-selected", isMatch ? "true" : "false");
            btn.setAttribute("tabindex", isMatch ? "0" : "-1");
        });

        activeTargetId = targetId;

        const activeBtn = facilityButtons.find(
            (btn) => btn.getAttribute("data-target") === targetId
        );

        if (centerStrip && activeBtn) {
            centerActiveCardInStrip(activeBtn, animate);
        }

        if (updateHash && history.replaceState) {
            history.replaceState(null, "", `#${targetId}`);
        }

        if (!activeDetail) return;

        transitionSeq += 1;
        const seq = transitionSeq;

        if (detailTimeline) {
            detailTimeline.kill();
        }
        gsap.killTweensOf(facilityDetails);
        if (emptyFilterState) {
            gsap.killTweensOf(emptyFilterState);
        }

        const outgoingEl = isEmptyVisible
            ? emptyFilterState
            : (previousDetail && previousDetail !== activeDetail ? previousDetail : null);

        if (animate && !prefersReducedMotion && outgoingEl) {
            gsap.to(outgoingEl, {
                opacity: 0,
                y: -6,
                duration: 0.16,
                ease: "power2.in",
                overwrite: "auto",
                onComplete: () => {
                    if (seq !== transitionSeq) return;
                    revealDetailPanel(activeDetail, true);
                },
            });
            return;
        }

        revealDetailPanel(activeDetail, animate);
    }

    function showEmptyFilterPanel() {
        if (!emptyFilterState) return;

        transitionSeq += 1;
        const seq = transitionSeq;

        if (detailTimeline) {
            detailTimeline.kill();
        }
        gsap.killTweensOf(facilityDetails);
        gsap.killTweensOf(emptyFilterState);

        const visibleDetail = facilityDetails.find(
            (detail) => detail.classList.contains("active") && !detail.hasAttribute("hidden")
        );

        const revealEmpty = () => {
            if (seq !== transitionSeq) return;
            facilityDetails.forEach((detail) => hideDetailImmediately(detail));

            if (detailStage) {
                detailStage.classList.add("is-filter-empty");
            }

            const wasHidden = emptyFilterState.hasAttribute("hidden");
            emptyFilterState.removeAttribute("hidden");

            if (prefersReducedMotion) {
                gsap.set(emptyFilterState, { opacity: 1, y: 0 });
                return;
            }

            if (wasHidden) {
                gsap.fromTo(
                    emptyFilterState,
                    { opacity: 0, y: 10 },
                    { opacity: 1, y: 0, duration: 0.28, ease: "power2.out", overwrite: "auto" }
                );
            } else {
                gsap.to(emptyFilterState, {
                    opacity: 1,
                    y: 0,
                    duration: 0.2,
                    ease: "power2.out",
                    overwrite: "auto",
                });
            }
        };

        if (!prefersReducedMotion && visibleDetail) {
            gsap.to(visibleDetail, {
                opacity: 0,
                y: -6,
                duration: 0.16,
                ease: "power2.in",
                overwrite: "auto",
                onComplete: revealEmpty,
            });
            return;
        }

        revealEmpty();
    }

    function getVisibleButtons() {
        return facilityButtons.filter((btn) => !btn.hasAttribute("hidden"));
    }

    function applyFilterAndSearch() {
        const normalizedQuery = searchQuery.trim().toLowerCase();
        let matchCount = 0;
        const newlyVisibleButtons = [];

        facilityButtons.forEach((btn) => {
            const itemCat = (btn.getAttribute("data-category") || "").toLowerCase();
            const itemName = (btn.getAttribute("data-name") || "").toLowerCase();
            const itemKeywords = (btn.getAttribute("data-keywords") || "").toLowerCase();

            const matchesCategory =
                activeCategory === "all" || itemCat === activeCategory;
            const matchesQuery =
                normalizedQuery === "" ||
                itemName.includes(normalizedQuery) ||
                itemCat.includes(normalizedQuery) ||
                itemKeywords.includes(normalizedQuery);

            if (matchesCategory && matchesQuery) {
                btn.removeAttribute("hidden");
                matchCount++;
                newlyVisibleButtons.push(btn);
            } else {
                btn.setAttribute("hidden", "hidden");
            }
        });

        if (visibleCountEl) {
            visibleCountEl.textContent = String(matchCount);
        }
        if (sidebarCountBadge) {
            sidebarCountBadge.textContent = String(matchCount);
        }

        if (searchClearBtn) {
            if (normalizedQuery.length > 0) {
                searchClearBtn.removeAttribute("hidden");
            } else {
                searchClearBtn.setAttribute("hidden", "hidden");
            }
        }

        if (matchCount === 0) {
            showEmptyFilterPanel();
            return;
        }

        const isCurrentActiveStillVisible = newlyVisibleButtons.some(
            (btn) => btn.getAttribute("data-target") === activeTargetId
        );
        const isEmptyCurrentlyVisible = Boolean(
            emptyFilterState && !emptyFilterState.hasAttribute("hidden")
        );

        if ((!isCurrentActiveStillVisible || isEmptyCurrentlyVisible) && newlyVisibleButtons.length > 0) {
            const nextTarget = isCurrentActiveStillVisible
                ? activeTargetId
                : newlyVisibleButtons[0].getAttribute("data-target");
            activateFacility(nextTarget, {
                animate: true,
                updateHash: false,
                centerStrip: true,
            });
        }
    }

    function resetAllFilters() {
        searchQuery = "";
        activeCategory = "all";

        if (searchInput) {
            searchInput.value = "";
        }

        categoryPills.forEach((pill) => {
            const isAll = pill.getAttribute("data-category") === "all";
            pill.classList.toggle("active", isAll);
            pill.setAttribute("aria-pressed", isAll ? "true" : "false");
        });

        applyFilterAndSearch();
    }

    facilityButtons.forEach((btn) => {
        btn.addEventListener("click", () => {
            const targetId = btn.getAttribute("data-target");
            if (targetId === activeTargetId) return;

            activateFacility(targetId, {
                animate: true,
                updateHash: true,
                centerStrip: true,
            });
        });

        btn.addEventListener("keydown", (e) => {
            const visibleBtns = getVisibleButtons();
            const currentIndex = visibleBtns.indexOf(btn);
            if (currentIndex === -1) return;

            let nextIndex = null;

            if (e.key === "ArrowDown" || e.key === "ArrowRight") {
                e.preventDefault();
                nextIndex = (currentIndex + 1) % visibleBtns.length;
            } else if (e.key === "ArrowUp" || e.key === "ArrowLeft") {
                e.preventDefault();
                nextIndex = (currentIndex - 1 + visibleBtns.length) % visibleBtns.length;
            } else if (e.key === "Home") {
                e.preventDefault();
                nextIndex = 0;
            } else if (e.key === "End") {
                e.preventDefault();
                nextIndex = visibleBtns.length - 1;
            }

            if (nextIndex !== null && visibleBtns[nextIndex]) {
                const nextBtn = visibleBtns[nextIndex];
                nextBtn.focus();
                const targetId = nextBtn.getAttribute("data-target");
                activateFacility(targetId, {
                    animate: true,
                    updateHash: true,
                    centerStrip: true,
                });
            }
        });
    });

    if (searchInput) {
        searchInput.addEventListener("input", (e) => {
            searchQuery = e.target.value || "";
            applyFilterAndSearch();
        });

        searchInput.addEventListener("keydown", (e) => {
            if (e.key === "Escape" && searchInput.value !== "") {
                e.preventDefault();
                searchInput.value = "";
                searchQuery = "";
                applyFilterAndSearch();
            }
        });
    }

    if (searchClearBtn) {
        searchClearBtn.addEventListener("click", () => {
            if (searchInput) {
                searchInput.value = "";
                searchInput.focus();
            }
            searchQuery = "";
            applyFilterAndSearch();
        });
    }

    categoryPills.forEach((pill) => {
        pill.addEventListener("click", () => {
            const selectedCat = pill.getAttribute("data-category") || "all";
            if (selectedCat === activeCategory) return;

            activeCategory = selectedCat;
            categoryPills.forEach((p) => {
                const isSelected = p === pill;
                p.classList.toggle("active", isSelected);
                p.setAttribute("aria-pressed", isSelected ? "true" : "false");
            });

            applyFilterAndSearch();
        });
    });

    if (resetFilterBtn) {
        resetFilterBtn.addEventListener("click", () => {
            resetAllFilters();
            if (searchInput) {
                searchInput.focus();
            }
        });
    }

    const queryParams = new URLSearchParams(window.location.search);
    const queryFacility = (queryParams.get("facility") || "").trim();
    const hash = window.location.hash;
    let initialTarget = null;

    if (queryFacility !== "") {
        const normalizedSlug = queryFacility.startsWith("facility-")
            ? queryFacility.slice("facility-".length)
            : queryFacility;
        const candidateId = `facility-${normalizedSlug}`;
        const matchingBtn = facilityButtons.find((btn) => {
            if (btn.getAttribute("data-target") === candidateId) {
                return true;
            }

            const altSlugs = (btn.getAttribute("data-alt-slugs") || "")
                .split("|")
                .map((s) => s.trim())
                .filter(Boolean);

            return altSlugs.includes(normalizedSlug);
        });
        if (matchingBtn) {
            initialTarget = matchingBtn.getAttribute("data-target");
        }
    }

    if (!initialTarget && hash && hash.length > 1) {
        const hashId = decodeURIComponent(hash.substring(1));
        const matchingBtn = facilityButtons.find(
            (btn) => btn.getAttribute("data-target") === hashId
        );
        if (matchingBtn) {
            initialTarget = hashId;
        }
    }

    if (initialTarget) {
        activateFacility(initialTarget, {
            animate: false,
            updateHash: false,
            centerStrip: true,
        });

        setTimeout(() => {
            if (detailStage) {
                const offset = 110;
                const y = detailStage.getBoundingClientRect().top + window.scrollY - offset;
                window.scrollTo({
                    top: y,
                    behavior: prefersReducedMotion ? "auto" : "smooth",
                });
            }
        }, 120);
    } else {
        const firstTargetId = facilityButtons[0].getAttribute("data-target");
        activateFacility(firstTargetId, {
            animate: false,
            updateHash: false,
            centerStrip: false,
        });
    }

    if (!prefersReducedMotion) {
        if (discoveryBar) {
            gsap.from(discoveryBar, {
                y: 20,
                opacity: 0,
                duration: 0.5,
                ease: "power2.out",
                clearProps: "all",
            });
        }

        if (sidebarNav && detailStage) {
            ScrollTrigger.create({
                trigger: "#facilities-workspace",
                start: "top 88%",
                once: true,
                onEnter: () => {
                    gsap.from(facilityButtons.slice(0, 10), {
                        y: 16,
                        opacity: 0,
                        duration: 0.42,
                        stagger: 0.045,
                        ease: "power2.out",
                        clearProps: "transform,opacity",
                    });

                    gsap.from(detailStage, {
                        y: 22,
                        opacity: 0,
                        duration: 0.52,
                        delay: 0.08,
                        ease: "power2.out",
                        clearProps: "transform,opacity",
                    });
                },
            });
        }
    }
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initFacilitiesShowcase);
} else {
    initFacilitiesShowcase();
}

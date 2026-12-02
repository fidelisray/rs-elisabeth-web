import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";

gsap.registerPlugin(ScrollTrigger);

/**
 * Ruang Perawatan interactive controller.
 * Handles real-time multi-attribute room search, counter updates,
 * and smooth GSAP ScrollTrigger reveal/fade-out transitions.
 */
function initRuangPerawatanPage() {
    const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const discoveryBar = document.getElementById("room-discovery-bar");
    const searchInput = document.getElementById("room-search-input");
    const searchClearBtn = document.getElementById("room-search-clear");
    const visibleCountEl = document.getElementById("room-visible-count");
    const roomCols = Array.from(document.querySelectorAll(".room-card-col"));
    const emptyFilterCard = document.getElementById("room-filter-empty");
    const resetSearchBtn = document.getElementById("btn-reset-room-search");
    const ctaCard = document.getElementById("room-cta-card");

    let emptyStateSeq = 0;

    function attachSmoothScrollReveal(el, options = {}) {
        const {
            start = "top 90%",
            delay = 0,
            enterDuration = 0.48,
            exitDuration = 0.28,
            enterY = 24,
            exitY = 18,
            isHidden = () => false,
        } = options;

        gsap.set(el, { opacity: 0, y: enterY });

        const st = ScrollTrigger.create({
            trigger: el,
            start,
            onEnter: () => {
                if (isHidden()) return;
                gsap.to(el, {
                    opacity: 1,
                    y: 0,
                    duration: enterDuration,
                    delay,
                    ease: "power2.out",
                    overwrite: "auto",
                });
            },
            onEnterBack: () => {
                if (isHidden()) return;
                gsap.to(el, {
                    opacity: 1,
                    y: 0,
                    duration: 0.36,
                    ease: "power2.out",
                    overwrite: "auto",
                });
            },
            onLeaveBack: () => {
                if (isHidden()) return;
                gsap.to(el, {
                    opacity: 0,
                    y: exitY,
                    duration: exitDuration,
                    ease: "power2.inOut",
                    overwrite: "auto",
                });
            },
        });

        // Elements already scrolled completely past the viewport stay visible on reload.
        if (st.progress === 1 && !isHidden()) {
            gsap.set(el, { opacity: 1, y: 0 });
        }
    }

    if (!prefersReducedMotion) {
        if (discoveryBar) {
            gsap.fromTo(
                discoveryBar,
                { opacity: 0, y: 20 },
                {
                    opacity: 1,
                    y: 0,
                    duration: 0.5,
                    ease: "power2.out",
                    clearProps: "transform,opacity",
                }
            );
        }

        roomCols.forEach((col, idx) => {
            attachSmoothScrollReveal(col, {
                start: "top 90%",
                delay: (idx % 3) * 0.06,
                enterDuration: 0.48,
                exitDuration: 0.28,
                enterY: 24,
                exitY: 18,
                isHidden: () => col.hasAttribute("hidden"),
            });
        });

        if (ctaCard) {
            attachSmoothScrollReveal(ctaCard, {
                start: "top 92%",
                enterDuration: 0.5,
                exitDuration: 0.28,
                enterY: 24,
                exitY: 18,
            });
        }
    }

    if (roomCols.length === 0) return;

    function showEmptyFilterCard() {
        if (!emptyFilterCard) return;
        const wasHidden = emptyFilterCard.hasAttribute("hidden");
        emptyStateSeq += 1;
        gsap.killTweensOf(emptyFilterCard);
        emptyFilterCard.removeAttribute("hidden");

        if (prefersReducedMotion) {
            gsap.set(emptyFilterCard, { opacity: 1, y: 0 });
            return;
        }

        if (wasHidden) {
            gsap.fromTo(
                emptyFilterCard,
                { opacity: 0, y: 12 },
                { opacity: 1, y: 0, duration: 0.28, ease: "power2.out", overwrite: "auto" }
            );
        } else {
            gsap.to(emptyFilterCard, {
                opacity: 1,
                y: 0,
                duration: 0.2,
                ease: "power2.out",
                overwrite: "auto",
            });
        }
    }

    function hideEmptyFilterCard() {
        if (!emptyFilterCard || emptyFilterCard.hasAttribute("hidden")) return;
        emptyStateSeq += 1;
        const seq = emptyStateSeq;
        gsap.killTweensOf(emptyFilterCard);

        if (prefersReducedMotion) {
            emptyFilterCard.setAttribute("hidden", "hidden");
            gsap.set(emptyFilterCard, { clearProps: "opacity,transform" });
            return;
        }

        gsap.to(emptyFilterCard, {
            opacity: 0,
            y: -8,
            duration: 0.18,
            ease: "power2.in",
            overwrite: "auto",
            onComplete: () => {
                if (seq !== emptyStateSeq) return;
                emptyFilterCard.setAttribute("hidden", "hidden");
                gsap.set(emptyFilterCard, { clearProps: "opacity,transform" });
            },
        });
    }

    function applyRoomSearch(rawQuery) {
        const query = (rawQuery || "").trim().toLowerCase();
        let matchCount = 0;
        const newlyRevealedCols = [];
        const visibleCols = [];

        if (searchClearBtn) {
            if (query.length > 0) {
                searchClearBtn.removeAttribute("hidden");
            } else {
                searchClearBtn.setAttribute("hidden", "hidden");
            }
        }

        roomCols.forEach((col) => {
            const nameText = (col.getAttribute("data-name") || "").toLowerCase();
            const specsText = (col.getAttribute("data-specs") || "").toLowerCase();
            const descText = (col.getAttribute("data-desc") || "").toLowerCase();
            const tagsText = (col.getAttribute("data-tags") || "").toLowerCase();

            const isMatch =
                query === "" ||
                nameText.includes(query) ||
                specsText.includes(query) ||
                descText.includes(query) ||
                tagsText.includes(query);

            const wasHidden = col.hasAttribute("hidden");

            if (isMatch) {
                col.removeAttribute("hidden");
                matchCount++;
                visibleCols.push(col);
                if (wasHidden) {
                    newlyRevealedCols.push(col);
                }
            } else {
                gsap.killTweensOf(col);
                col.setAttribute("hidden", "hidden");
            }
        });

        if (visibleCountEl) {
            visibleCountEl.textContent = String(matchCount);
        }

        if (matchCount === 0) {
            showEmptyFilterCard();
        } else {
            hideEmptyFilterCard();
        }

        if (prefersReducedMotion) {
            visibleCols.forEach((col) => gsap.set(col, { opacity: 1, y: 0 }));
        } else {
            // Only animate cards transitioning from hidden to visible so steady matches never flicker.
            if (newlyRevealedCols.length > 0) {
                gsap.fromTo(
                    newlyRevealedCols,
                    { opacity: 0, y: 12 },
                    {
                        opacity: 1,
                        y: 0,
                        duration: 0.28,
                        stagger: 0.035,
                        ease: "power2.out",
                        overwrite: "auto",
                    }
                );
            }

            // Ensure any matching card now inside the viewport settles visibly after layout reflow.
            const viewportCutoff = window.innerHeight * 0.92;
            visibleCols.forEach((col) => {
                if (newlyRevealedCols.includes(col)) return;
                const rect = col.getBoundingClientRect();
                if (rect.top < viewportCutoff && Number(gsap.getProperty(col, "opacity")) < 0.99) {
                    gsap.to(col, {
                        opacity: 1,
                        y: 0,
                        duration: 0.24,
                        ease: "power2.out",
                        overwrite: "auto",
                    });
                }
            });
        }

        ScrollTrigger.refresh();
    }

    if (searchInput) {
        searchInput.addEventListener("input", (e) => {
            applyRoomSearch(e.target.value);
        });

        searchInput.addEventListener("keydown", (e) => {
            if (e.key === "Escape" && searchInput.value !== "") {
                e.preventDefault();
                searchInput.value = "";
                applyRoomSearch("");
            }
        });
    }

    if (searchClearBtn && searchInput) {
        searchClearBtn.addEventListener("click", () => {
            searchInput.value = "";
            applyRoomSearch("");
            searchInput.focus();
        });
    }

    if (resetSearchBtn && searchInput) {
        resetSearchBtn.addEventListener("click", () => {
            searchInput.value = "";
            applyRoomSearch("");
            searchInput.focus();
        });
    }
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initRuangPerawatanPage);
} else {
    initRuangPerawatanPage();
}

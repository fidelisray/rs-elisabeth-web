import { gsap } from "gsap";

/**
 * navbar.js
 *
 * Bertanggung jawab atas:
 * 1. Smart scroll auto-hide & smooth reveal: menyembunyikan navbar saat scroll ke bawah,
 *    dan memunculkan navbar kembali saat scroll ke atas, dengan elevasi glassmorphism halus.
 * 2. Hover dropdown: mengubah trigger .nav-tentang-kami dari klik ke hover
 *    dengan delay menutup agar user bisa memindahkan kursor ke dalam menu,
 *    dan membukanya saat menerima fokus keyboard (Escape menutup, panah berpindah item).
 * 3. Staggered animasi menu offcanvas mobile.
 * 4. Pembersihan modal backdrop pencarian.
 */

(function () {
    "use strict";

    // Konfigurasi
    const CLOSE_DELAY_MS = 280;

    // 1. Smart Scroll Auto-Hide & Smooth Reveal
    function initSmartScrollNavbar() {
        const navbar = document.getElementById("main-navbar");
        if (!navbar) return;

        let lastScrollY = Math.max(window.pageYOffset || document.documentElement.scrollTop, 0);
        let ticking = false;

        const SCROLL_TOP_THRESHOLD = 80;
        const DELTA_DOWN_THRESHOLD = 10;
        const DELTA_UP_THRESHOLD = 8;

        function isOverlayOpen() {
            return Boolean(
                document.querySelector("#mobileOffcanvas.show") ||
                document.querySelector(".modal.show")
            );
        }

        // Tombol WhatsApp dan IGD yang mengambang disembunyikan selama kolom formulir aktif di ponsel (style.css),
        // jadi navbar yang memuat telepon IGD harus tetap tampil selama itu
        function isFillingMobileForm() {
            return (
                window.matchMedia("(max-width: 767.98px)").matches &&
                Boolean(document.activeElement?.matches("form :is(input, select, textarea)"))
            );
        }

        function isNearBottom(currentScrollY) {
            const scrollHeight = document.documentElement.scrollHeight;
            const clientHeight = window.innerHeight || document.documentElement.clientHeight;
            return (currentScrollY + clientHeight) >= (scrollHeight - 60);
        }

        function updateNavbar() {
            const currentScrollY = Math.max(window.pageYOffset || document.documentElement.scrollTop, 0);
            const delta = currentScrollY - lastScrollY;

            // Efek elevasi / shadow saat discroll
            navbar.classList.toggle("navbar-scrolled", currentScrollY > 15);

            // Jika menu offcanvas atau modal sedang terbuka, atau formulir sedang diisi, navbar tetap terlihat
            if (isOverlayOpen() || isFillingMobileForm()) {
                navbar.classList.remove("navbar-hidden");
                navbar.classList.add("navbar-visible");
                lastScrollY = currentScrollY;
                ticking = false;
                return;
            }

            // Saat berada di area puncak halaman atau menyentuh dasar halaman (bottom-edge guard), navbar selalu tampil
            if (currentScrollY < SCROLL_TOP_THRESHOLD || isNearBottom(currentScrollY)) {
                navbar.classList.remove("navbar-hidden");
                navbar.classList.add("navbar-visible");
            } else {
                // Scroll ke bawah: sembunyikan navbar ke atas
                if (delta > DELTA_DOWN_THRESHOLD) {
                    navbar.classList.add("navbar-hidden");
                    navbar.classList.remove("navbar-visible");
                }
                // Scroll ke atas: munculkan navbar kembali
                else if (delta < -DELTA_UP_THRESHOLD) {
                    navbar.classList.remove("navbar-hidden");
                    navbar.classList.add("navbar-visible");
                }
            }

            lastScrollY = currentScrollY;
            ticking = false;
        }

        // Navbar yang tersembunyi harus terlihat saat pengguna keyboard masuk ke dalamnya
        navbar.addEventListener("focusin", () => {
            navbar.classList.remove("navbar-hidden");
            navbar.classList.add("navbar-visible");
        });

        document.addEventListener("focusin", (event) => {
            if (isOverlayOpen() || !isFillingMobileForm() || !navbar.classList.contains("navbar-hidden")) return;

            navbar.classList.remove("navbar-hidden");
            navbar.classList.add("navbar-visible");

            // Navbar yang baru muncul tidak boleh menutupi kolom yang disentuh
            const overlap = navbar.offsetHeight + 40 - event.target.getBoundingClientRect().top;
            if (overlap > 0) {
                window.scrollBy(0, -overlap);
            }
        });

        window.addEventListener("scroll", () => {
            if (!ticking) {
                window.requestAnimationFrame(updateNavbar);
                ticking = true;
            }
        }, { passive: true });
    }

    // 2. Hover Dropdown
    function disableBootstrapClickToggle(navItem) {
        const toggle = navItem.querySelector(".nav-link.dropdown-toggle");
        if (!toggle) return;
        toggle.removeAttribute("data-bs-toggle");
        toggle.removeAttribute("data-bs-target");
    }

    function attachHoverDropdown(navItem) {
        const menuToggle = navItem.querySelector(".nav-link.dropdown-toggle");
        let closeTimer = null;

        function setOpen(isOpen) {
            navItem.classList.toggle("hover-open", isOpen);
            menuToggle?.setAttribute("aria-expanded", String(isOpen));
        }

        function openDropdown() {
            if (closeTimer) {
                clearTimeout(closeTimer);
                closeTimer = null;
            }
            setOpen(true);
        }

        function scheduleClose() {
            closeTimer = setTimeout(() => {
                setOpen(false);
                closeTimer = null;
            }, CLOSE_DELAY_MS);
        }

        attachKeyboardSupport(navItem, menuToggle, openDropdown, setOpen);

        const canHover = window.matchMedia("(hover: hover)").matches;

        if (canHover) {
            navItem.addEventListener("mouseenter", openDropdown);
            navItem.addEventListener("mouseleave", scheduleClose);
            
            const toggle = navItem.querySelector(".nav-link.dropdown-toggle");
            if (toggle) {
                toggle.addEventListener("click", (e) => {
                    if (toggle.getAttribute("href") === "#") {
                        e.preventDefault();
                    }
                });
            }
        } else {
            const toggle = navItem.querySelector(".nav-link.dropdown-toggle");
            if (toggle) {
                toggle.addEventListener("click", (e) => {
                    if (navItem.classList.contains("hover-open")) {
                        scheduleClose();
                        if (toggle.getAttribute("href") !== "#") return; 
                    } else {
                        openDropdown();
                    }
                    e.preventDefault();
                });
            }
            
            document.addEventListener("click", (e) => {
                if (!navItem.contains(e.target)) scheduleClose();
            });
        }
    }

    function attachKeyboardSupport(navItem, menuToggle, openDropdown, setOpen) {
        // :focus-visible membedakan fokus keyboard dari ketukan, yang punya penanganan klik sendiri
        navItem.addEventListener("focusin", (e) => {
            if (e.target.matches(":focus-visible")) openDropdown();
        });
        navItem.addEventListener("focusout", (e) => {
            if (!navItem.contains(e.relatedTarget)) setOpen(false);
        });

        // Bootstrap menangkap tombol ini di document pada setiap .dropdown-menu dan gagal karena
        // data-bs-toggle sudah dicabut, jadi harus ditangani lebih dulu di window.
        window.addEventListener("keydown", (e) => {
            if (!navItem.contains(e.target) || !navItem.classList.contains("hover-open")) return;
            if (!["Escape", "ArrowDown", "ArrowUp"].includes(e.key)) return;

            e.preventDefault();
            e.stopPropagation();

            if (e.key === "Escape") {
                menuToggle?.focus();
                setOpen(false);
                return;
            }

            const stops = [menuToggle, ...navItem.querySelectorAll(".dropdown-item")].filter(Boolean);
            const step = e.key === "ArrowDown" ? 1 : -1;
            const next = stops.indexOf(document.activeElement) + step;
            stops[Math.min(Math.max(next, 0), stops.length - 1)]?.focus();
        }, true);
    }

    function initHoverDropdown() {
        const navTentangKami = document.querySelector(".nav-tentang-kami");
        if (!navTentangKami) return;
        disableBootstrapClickToggle(navTentangKami);
        attachHoverDropdown(navTentangKami);
    }

    // 3. Staggered Offcanvas Menu Items (GSAP Orchestration)
    function initOffcanvasAnimation() {
        const offcanvas = document.getElementById("mobileOffcanvas");
        if (!offcanvas) return;

        const navLinks = Array.from(offcanvas.querySelectorAll(".offcanvas-nav-link"));
        const ctaWrapper = offcanvas.querySelector(".offcanvas-cta-wrapper");
        const animatedElements = [...navLinks];
        if (ctaWrapper) {
            animatedElements.push(ctaWrapper);
        }

        const isReducedMotion = () => window.matchMedia("(prefers-reduced-motion: reduce)").matches;

        gsap.set(animatedElements, isReducedMotion() ? { opacity: 1, x: 0 } : { opacity: 0, x: 24 });

        offcanvas.addEventListener("show.bs.offcanvas", () => {
            gsap.killTweensOf(animatedElements);

            if (isReducedMotion()) {
                gsap.set(animatedElements, { opacity: 1, x: 0 });
                return;
            }

            gsap.fromTo(
                animatedElements,
                { opacity: 0, x: 24 },
                {
                    opacity: 1,
                    x: 0,
                    duration: 0.36,
                    stagger: 0.035,
                    delay: 0.08,
                    ease: "power2.out",
                    overwrite: "auto",
                }
            );
        });

        offcanvas.addEventListener("hide.bs.offcanvas", () => {
            gsap.killTweensOf(animatedElements);

            if (isReducedMotion()) {
                return;
            }

            gsap.to(animatedElements, {
                opacity: 0,
                x: 16,
                duration: 0.2,
                stagger: { each: 0.015, from: "end" },
                ease: "power2.in",
                overwrite: "auto",
            });
        });

        offcanvas.addEventListener("hidden.bs.offcanvas", () => {
            gsap.killTweensOf(animatedElements);
            gsap.set(
                animatedElements,
                isReducedMotion() ? { opacity: 1, x: 0 } : { opacity: 0, x: 24 }
            );
        });
    }

    // 4. Search Modal Auto-focus & Cleanup Backdrop
    function initSearchModal() {
        const searchModal = document.getElementById("searchModal");
        if (!searchModal) return;

        searchModal.addEventListener("shown.bs.modal", () => {
            const input = searchModal.querySelector(".search-input");
            if (input) input.focus();
        });

        searchModal.addEventListener("hidden.bs.modal", () => {
            document.querySelectorAll(".modal-backdrop").forEach((el) => el.remove());
        });
    }

    // 5. Navbar Padding Normalization
    function normalizeNavbarPadding() {
        const navbar = document.getElementById("main-navbar");
        if (!navbar) return;
        navbar.style.paddingTop = "";
        navbar.style.paddingBottom = "";
        navbar.classList.remove("py-2");
    }

    // Init
    function init() {
        normalizeNavbarPadding();
        initSmartScrollNavbar();
        initHoverDropdown();
        initOffcanvasAnimation();
        initSearchModal();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();
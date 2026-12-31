import { expect, test } from "@playwright/test";

function attachErrorCollector(page) {
    const pageErrors = [];
    const consoleErrors = [];

    page.on("pageerror", (error) => {
        pageErrors.push(error.message);
    });

    page.on("console", (msg) => {
        if (msg.type() === "error") {
            consoleErrors.push(msg.text());
        }
    });

    return { pageErrors, consoleErrors };
}

test.describe("Dynamic Thematic UI - Classic Festive Christmas", () => {
    test("default theme remains untouched with zero thematic assets loaded", async ({ page }) => {
        const { pageErrors, consoleErrors } = attachErrorCollector(page);
        await page.goto("/", { waitUntil: "load" });

        const state = await page.evaluate(() => ({
            theme: document.documentElement.getAttribute("data-theme"),
            primaryToken: window.getComputedStyle(document.documentElement).getPropertyValue("--primary-color").trim(),
            hasModal: Boolean(document.getElementById("thematicGreetingModal")),
            hasSnowCanvas: Boolean(document.querySelector("[data-thematic-snow-canvas]")),
            overflow: document.documentElement.scrollWidth - window.innerWidth,
        }));

        expect(state.theme).toBe("default");
        expect(state.primaryToken.toLowerCase()).toBe("#008fd7");
        expect(state.hasModal).toBe(false);
        expect(state.hasSnowCanvas).toBe(false);
        expect(state.overflow).toBeLessThanOrEqual(1);
        expect(pageErrors).toEqual([]);
        expect(consoleErrors).toEqual([]);
    });

    test("christmas theme renders maroon-gold surfaces, protected IGD pill, greeting modal with 24h cap, and snow toggle", async ({ page }) => {
        const { pageErrors, consoleErrors } = attachErrorCollector(page);
        await page.goto("/?theme_preview=christmas", { waitUntil: "load" });

        // Wait for greeting modal to finish Bootstrap fade transition (delay + 300ms).
        const modal = page.locator("#thematicGreetingModal");
        await expect(modal).toBeVisible({ timeout: 5000 });
        await expect(modal).toHaveAttribute("data-modal-ready", "true", { timeout: 5000 });

        const themeMetrics = await page.evaluate(() => {
            const theme = document.documentElement.getAttribute("data-theme");
            const footer = document.getElementById("footer");
            const footerBg = footer ? window.getComputedStyle(footer).backgroundImage : "";
            const igdPill = document.querySelector(".top-bar-emergency-pill");
            const igdStyle = igdPill ? window.getComputedStyle(igdPill) : null;
            const modalCta = document.querySelector(".thematic-modal-cta");
            const modalDismiss = document.querySelector(".thematic-modal-dismiss");
            const modalActions = document.querySelector(".thematic-modal-actions");
            const modalClose = document.querySelector(".thematic-modal-close");

            return {
                theme,
                footerBg,
                igdBg: igdStyle ? igdStyle.backgroundColor : null,
                igdColor: igdStyle ? igdStyle.color : null,
                hasModalCta: Boolean(modalCta),
                hasModalDismiss: Boolean(modalDismiss),
                hasModalActions: Boolean(modalActions),
                closeHeight: modalClose ? modalClose.getBoundingClientRect().height : 0,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
            };
        });

        expect(themeMetrics.theme).toBe("christmas");
        expect(themeMetrics.footerBg).toContain("rgb(92, 11, 36)");
        expect(themeMetrics.hasModalCta).toBe(false);
        expect(themeMetrics.hasModalDismiss).toBe(false);
        expect(themeMetrics.hasModalActions).toBe(false);
        expect(themeMetrics.closeHeight).toBeGreaterThanOrEqual(43.5);
        expect(themeMetrics.overflow).toBeLessThanOrEqual(1);

        const viewport = page.viewportSize();
        if (viewport && viewport.width >= 1200) {
            expect(themeMetrics.igdBg).toBe("rgb(255, 255, 255)");
            expect(themeMetrics.igdColor).toBe("rgb(185, 28, 28)");
        }

        // Escape closes the modal cleanly and persists 24h frequency cap.
        await page.keyboard.press("Escape");
        await expect(modal).toBeHidden({ timeout: 4000 });

        // Test snow toggle pause/resume persistence.
        const snowToggle = page.locator("[data-thematic-snow-toggle]").first();
        await expect(snowToggle).toBeVisible();
        await expect(snowToggle).toHaveAttribute("aria-pressed", "false");
        await snowToggle.click();
        await expect(snowToggle).toHaveAttribute("aria-pressed", "true");

        // Reload within 24h: snow pause persists and modal does not reopen automatically.
        await page.reload({ waitUntil: "load" });
        await page.waitForTimeout(1600);
        await expect(modal).toBeHidden();
        await expect(page.locator("[data-thematic-snow-toggle]").first()).toHaveAttribute("aria-pressed", "true");

        // Check ultra-narrow 360px phone layout keeps zero horizontal overflow.
        if (viewport && viewport.width < 400) {
            await page.setViewportSize({ width: 360, height: 800 });
            const narrowOverflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
            expect(narrowOverflow).toBeLessThanOrEqual(1);
        }

        expect(pageErrors).toEqual([]);
        expect(consoleErrors).toEqual([]);
    });

    test("christmas theme styles home main-content sections while protecting medical semantic colors", async ({ page }) => {
        const { pageErrors, consoleErrors } = attachErrorCollector(page);
        await page.goto("/?theme_preview=christmas", { waitUntil: "load" });

        // Dismiss the greeting modal before inspecting main sections.
        const modal = page.locator("#thematicGreetingModal");
        await expect(modal).toBeVisible({ timeout: 5000 });
        await expect(modal).toHaveAttribute("data-modal-ready", "true", { timeout: 5000 });
        await page.keyboard.press("Escape");
        await expect(modal).toBeHidden({ timeout: 4000 });

        const contentMetrics = await page.evaluate(() => {
            const root = window.getComputedStyle(document.documentElement);
            const aboutIcon = document.querySelector("#about-us .about-icon-box");
            const akreditasiIcon = document.querySelector(".badge-akreditasi .about-badge-icon");
            const heroOverlay = document.querySelector("#home-hero .hero-overlay");
            const faqHelpCard = document.querySelector("#frequently-ask-question .faq-help-card");
            const faqWaBtn = document.querySelector("#frequently-ask-question .faq-btn-wa");
            const appSection = document.getElementById("app-section");
            const appBadgeIcon = document.querySelector("#app-section .floating-badge .icon-box");
            const backToTop = document.querySelector(".back-to-top-btn");
            const floatingWa = document.querySelector(".floating-whatsapp");
            const floatingEmergency = document.querySelector(".floating-emergency");

            return {
                primaryToken: root.getPropertyValue("--primary-color").trim().toLowerCase(),
                aboutIconColor: aboutIcon ? window.getComputedStyle(aboutIcon).color : null,
                akreditasiBg: akreditasiIcon ? window.getComputedStyle(akreditasiIcon).backgroundImage : "",
                heroOverlayBg: heroOverlay ? window.getComputedStyle(heroOverlay).backgroundImage : "",
                faqHelpBg: faqHelpCard ? window.getComputedStyle(faqHelpCard).backgroundImage : "",
                faqWaBg: faqWaBtn ? window.getComputedStyle(faqWaBtn).backgroundColor : null,
                appSectionBg: appSection ? window.getComputedStyle(appSection).backgroundImage : "",
                appBadgeBg: appBadgeIcon ? window.getComputedStyle(appBadgeIcon).backgroundImage : "",
                backToTopBg: backToTop ? window.getComputedStyle(backToTop).backgroundImage : "",
                floatingWaBg: floatingWa ? window.getComputedStyle(floatingWa).backgroundColor : null,
                floatingEmergencyBg: floatingEmergency ? window.getComputedStyle(floatingEmergency).backgroundColor : null,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
            };
        });

        expect(contentMetrics.primaryToken).toBe("#881337");
        expect(contentMetrics.aboutIconColor).toBe("rgb(136, 19, 55)");
        expect(contentMetrics.akreditasiBg).toContain("rgb(136, 19, 55)");
        expect(contentMetrics.heroOverlayBg).toContain("rgba(92, 11, 36");
        expect(contentMetrics.faqHelpBg).toContain("rgb(136, 19, 55)");
        expect(contentMetrics.faqWaBg).toBe("rgb(37, 211, 102)");
        expect(contentMetrics.appSectionBg).toContain("rgb(247, 230, 222)");
        expect(contentMetrics.appBadgeBg).toContain("rgb(136, 19, 55)");
        expect(contentMetrics.backToTopBg).toContain("rgb(136, 19, 55)");
        expect(contentMetrics.floatingWaBg).toBe("rgb(37, 211, 102)");
        expect(contentMetrics.floatingEmergencyBg).toBe("rgb(229, 62, 62)");
        expect(contentMetrics.overflow).toBeLessThanOrEqual(1);
        expect(pageErrors).toEqual([]);
        expect(consoleErrors).toEqual([]);
    });

    test("sub-pages (/glosarium, /dokter, /ruang-perawatan, /fasilitas) apply full christmas content theme", async ({ page }) => {
        const { pageErrors, consoleErrors } = attachErrorCollector(page);

        // 1. Glosarium explore content
        await page.goto("/glosarium?theme_preview=christmas", { waitUntil: "load" });
        const glossaryMetrics = await page.evaluate(() => {
            const buttons = Array.from(document.querySelectorAll(".letter-btn"));
            const minBtn = buttons.reduce((acc, el) => {
                const r = el.getBoundingClientRect();
                return Math.min(acc, r.width, r.height);
            }, Infinity);
            const hero = document.querySelector("section#hero-section");
            const defaultWrap = document.getElementById("defaultGlossaryContent");
            const ctaPrimary = document.querySelector(".cta-primary");
            const termPill = document.querySelector(".term-pill");
            return {
                theme: document.documentElement.getAttribute("data-theme"),
                hasModal: Boolean(document.getElementById("thematicGreetingModal")),
                heroBg: hero ? window.getComputedStyle(hero).backgroundImage : "",
                defaultWrapBg: defaultWrap ? window.getComputedStyle(defaultWrap).backgroundImage : "",
                ctaPrimaryBg: ctaPrimary ? window.getComputedStyle(ctaPrimary).backgroundImage : "",
                termPillColor: termPill ? window.getComputedStyle(termPill).color : null,
                minBtn,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
            };
        });

        expect(glossaryMetrics.theme).toBe("christmas");
        expect(glossaryMetrics.hasModal).toBe(false);
        expect(glossaryMetrics.heroBg).toContain("rgb(136, 19, 55)");
        expect(glossaryMetrics.defaultWrapBg).toContain("rgb(253, 248, 245)");
        expect(glossaryMetrics.ctaPrimaryBg).toContain("rgb(136, 19, 55)");
        if (glossaryMetrics.termPillColor !== null) {
            expect(glossaryMetrics.termPillColor).toBe("rgb(92, 11, 36)");
        }
        expect(glossaryMetrics.minBtn).toBeGreaterThanOrEqual(43.5);
        expect(glossaryMetrics.overflow).toBeLessThanOrEqual(1);

        // 2. Dokter schedule & action buttons
        await page.goto("/dokter?theme_preview=christmas", { waitUntil: "load" });
        await page.waitForTimeout(800);
        const dokterMetrics = await page.evaluate(() => {
            const canvas = document.querySelector(".doctor-page-canvas");
            const summary = document.querySelector(".doctor-summary");
            const btnJanji = document.querySelector("a.btn-buat-janji");
            const btnProfil = document.querySelector("a.btn-cek-profil");
            const dayHeader = document.querySelector(".jadwal-day-col:not(.today) .jadwal-day-name");
            const todayHeader = document.querySelector(".jadwal-day-col.today .jadwal-day-name");
            return {
                theme: document.documentElement.getAttribute("data-theme"),
                canvasBg: canvas ? window.getComputedStyle(canvas).backgroundImage : "",
                summaryBorder: summary ? window.getComputedStyle(summary).borderLeftColor : null,
                btnJanjiBg: btnJanji ? window.getComputedStyle(btnJanji).backgroundColor : null,
                btnJanjiColor: btnJanji ? window.getComputedStyle(btnJanji).color : null,
                btnProfilBg: btnProfil ? window.getComputedStyle(btnProfil).backgroundColor : null,
                btnProfilColor: btnProfil ? window.getComputedStyle(btnProfil).color : null,
                dayHeaderBg: dayHeader ? window.getComputedStyle(dayHeader).backgroundColor : null,
                todayHeaderBg: todayHeader ? window.getComputedStyle(todayHeader).backgroundColor : null,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
            };
        });

        expect(dokterMetrics.theme).toBe("christmas");
        expect(dokterMetrics.canvasBg).toContain("rgb(253, 248, 245)");
        if (dokterMetrics.summaryBorder !== null) {
            expect(dokterMetrics.summaryBorder).toBe("rgb(136, 19, 55)");
        }
        if (dokterMetrics.btnJanjiBg !== null) {
            expect(dokterMetrics.btnJanjiBg).toBe("rgb(136, 19, 55)");
            expect(dokterMetrics.btnJanjiColor).toBe("rgb(255, 255, 255)");
        }
        if (dokterMetrics.btnProfilBg !== null) {
            expect(dokterMetrics.btnProfilBg).toBe("rgb(246, 217, 142)");
            expect(dokterMetrics.btnProfilColor).toBe("rgb(44, 24, 16)");
        }
        if (dokterMetrics.dayHeaderBg !== null) {
            expect(dokterMetrics.dayHeaderBg).toBe("rgb(136, 19, 55)");
        }
        if (dokterMetrics.todayHeaderBg !== null) {
            expect(dokterMetrics.todayHeaderBg).toBe("rgb(246, 217, 142)");
        }
        expect(dokterMetrics.overflow).toBeLessThanOrEqual(1);

        // 3. Ruang Perawatan & Fasilitas warm canvases + controls
        await page.goto("/ruang-perawatan?theme_preview=christmas", { waitUntil: "load" });
        const roomMetrics = await page.evaluate(() => {
            const canvas = document.querySelector(".ruang-perawatan-canvas");
            const searchIcon = document.querySelector(".room-search-icon");
            return {
                theme: document.documentElement.getAttribute("data-theme"),
                canvasBg: canvas ? window.getComputedStyle(canvas).backgroundImage : "",
                searchIconColor: searchIcon ? window.getComputedStyle(searchIcon).color : null,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
            };
        });
        expect(roomMetrics.theme).toBe("christmas");
        expect(roomMetrics.canvasBg).toContain("rgb(253, 248, 245)");
        if (roomMetrics.searchIconColor !== null) {
            expect(roomMetrics.searchIconColor).toBe("rgb(136, 19, 55)");
        }
        expect(roomMetrics.overflow).toBeLessThanOrEqual(1);

        await page.goto("/fasilitas?theme_preview=christmas", { waitUntil: "load" });
        const facilityMetrics = await page.evaluate(() => {
            const canvas = document.querySelector(".facilities-page-canvas");
            const searchIcon = document.querySelector(".facility-search-icon");
            return {
                theme: document.documentElement.getAttribute("data-theme"),
                canvasBg: canvas ? window.getComputedStyle(canvas).backgroundImage : "",
                searchIconColor: searchIcon ? window.getComputedStyle(searchIcon).color : null,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
            };
        });
        expect(facilityMetrics.theme).toBe("christmas");
        expect(facilityMetrics.canvasBg).toContain("rgb(253, 248, 245)");
        if (facilityMetrics.searchIconColor !== null) {
            expect(facilityMetrics.searchIconColor).toBe("rgb(136, 19, 55)");
        }
        expect(facilityMetrics.overflow).toBeLessThanOrEqual(1);

        expect(pageErrors).toEqual([]);
        expect(consoleErrors).toEqual([]);
    });

    test("prefers-reduced-motion hides ambient snowfall canvas and toggle automatically", async ({ page }) => {
        await page.emulateMedia({ reducedMotion: "reduce" });
        await page.goto("/?theme_preview=christmas", { waitUntil: "load" });

        const snowCanvas = page.locator("[data-thematic-snow-canvas]").first();
        const snowToggle = page.locator("[data-thematic-snow-toggle]").first();
        await expect(snowCanvas).toBeHidden();
        await expect(snowToggle).toBeHidden();
    });
});

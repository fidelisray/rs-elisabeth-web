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
            hasModal: Boolean(document.getElementById("thematicGreetingModal")),
            hasSnowCanvas: Boolean(document.querySelector("[data-thematic-snow-canvas]")),
            overflow: document.documentElement.scrollWidth - window.innerWidth,
        }));

        expect(state.theme).toBe("default");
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
            const modalClose = document.querySelector(".thematic-modal-close");

            return {
                theme,
                footerBg,
                igdBg: igdStyle ? igdStyle.backgroundColor : null,
                igdColor: igdStyle ? igdStyle.color : null,
                ctaHeight: modalCta ? modalCta.getBoundingClientRect().height : 0,
                closeHeight: modalClose ? modalClose.getBoundingClientRect().height : 0,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
            };
        });

        expect(themeMetrics.theme).toBe("christmas");
        expect(themeMetrics.footerBg).toContain("rgb(92, 11, 36)");
        expect(themeMetrics.ctaHeight).toBeGreaterThanOrEqual(44);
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

    test("sub-pages inherit christmas chrome without home greeting modal and preserve responsive ergonomics", async ({ page }) => {
        const { pageErrors, consoleErrors } = attachErrorCollector(page);
        await page.goto("/glosarium?theme_preview=christmas", { waitUntil: "load" });

        const metrics = await page.evaluate(() => {
            const buttons = Array.from(document.querySelectorAll(".letter-btn"));
            const minBtn = buttons.reduce((acc, el) => {
                const r = el.getBoundingClientRect();
                return Math.min(acc, r.width, r.height);
            }, Infinity);
            const hero = document.querySelector("section#hero-section");
            return {
                theme: document.documentElement.getAttribute("data-theme"),
                hasModal: Boolean(document.getElementById("thematicGreetingModal")),
                heroBg: hero ? window.getComputedStyle(hero).backgroundImage : "",
                minBtn,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
            };
        });

        expect(metrics.theme).toBe("christmas");
        expect(metrics.hasModal).toBe(false);
        expect(metrics.heroBg).toContain("rgb(136, 19, 55)");
        expect(metrics.minBtn).toBeGreaterThanOrEqual(43.5);
        expect(metrics.overflow).toBeLessThanOrEqual(1);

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

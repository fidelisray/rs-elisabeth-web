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

async function assertAlphabetGridErgonomics(page) {
    const metrics = await page.evaluate(() => {
        const panel = document.querySelector(".letter-panel-card");
        const buttons = Array.from(document.querySelectorAll(".letter-btn"));
        const rects = buttons.map((btn) => {
            const r = btn.getBoundingClientRect();
            return {
                text: btn.textContent.trim(),
                w: r.width,
                h: r.height,
                left: r.left,
                right: r.right,
                top: r.top,
                bottom: r.bottom,
                muted: btn.classList.contains("btn-muted"),
                tabIndex: btn.getAttribute("tabindex"),
                ariaDisabled: btn.getAttribute("aria-disabled"),
            };
        });

        let minWidth = Infinity;
        let minHeight = Infinity;
        let minHorizontalGap = Infinity;
        let minVerticalGap = Infinity;

        for (let i = 0; i < rects.length; i++) {
            minWidth = Math.min(minWidth, rects[i].w);
            minHeight = Math.min(minHeight, rects[i].h);

            if (i > 0) {
                const prev = rects[i - 1];
                const curr = rects[i];
                if (Math.abs(curr.top - prev.top) < 6) {
                    minHorizontalGap = Math.min(minHorizontalGap, curr.left - prev.right);
                } else {
                    minVerticalGap = Math.min(minVerticalGap, curr.top - prev.bottom);
                }
            }
        }

        const mutedMissingTabIndex = rects.filter(
            (r) => r.muted && (r.tabIndex !== "-1" || r.ariaDisabled !== "true")
        ).length;

        const panelRect = panel ? panel.getBoundingClientRect() : null;
        const panelStyle = panel ? window.getComputedStyle(panel) : null;
        const label = document.querySelector(".letter-panel-label");
        const labelStyle = label ? window.getComputedStyle(label) : null;

        return {
            count: buttons.length,
            minWidth,
            minHeight,
            minHorizontalGap,
            minVerticalGap,
            mutedMissingTabIndex,
            panelWidthRatio: panelRect ? panelRect.width / window.innerWidth : 0,
            panelBg: panelStyle ? panelStyle.backgroundColor : null,
            panelBorderTopWidth: panelStyle ? panelStyle.borderTopWidth : null,
            panelPaddingTop: panelStyle ? panelStyle.paddingTop : null,
            panelRole: panel ? panel.getAttribute("role") : null,
            panelAriaLabel: panel ? panel.getAttribute("aria-label") : null,
            labelDisplay: labelStyle ? labelStyle.display : null,
            overflow: document.documentElement.scrollWidth - window.innerWidth,
        };
    });

    expect(metrics.count).toBe(26);
    expect(metrics.minWidth).toBeGreaterThanOrEqual(43.5);
    expect(metrics.minHeight).toBeGreaterThanOrEqual(43.5);
    expect(metrics.minHorizontalGap).toBeGreaterThanOrEqual(4);
    expect(metrics.minVerticalGap).toBeGreaterThanOrEqual(4);
    expect(metrics.mutedMissingTabIndex).toBe(0);
    expect(metrics.panelRole).toBe("navigation");
    expect(metrics.panelAriaLabel).toBeTruthy();
    expect(metrics.overflow).toBeLessThanOrEqual(1);

    const viewport = page.viewportSize();
    if (viewport && viewport.width < 992) {
        expect(metrics.panelWidthRatio).toBeGreaterThan(0.85);
        expect(metrics.panelBg).toBe("rgba(0, 0, 0, 0)");
        expect(metrics.panelBorderTopWidth).toBe("0px");
        expect(metrics.panelPaddingTop).toBe("0px");
        expect(metrics.labelDisplay).toBe("none");
    } else if (viewport && viewport.width >= 992) {
        expect(metrics.labelDisplay).not.toBe("none");
    }
}

test.describe("Glosarium responsive mobile and tablet ergonomics", () => {
    test("explore landing has comfortable A-Z targets and balanced typography hierarchy", async ({ page }) => {
        const { pageErrors, consoleErrors } = attachErrorCollector(page);
        await page.goto("/glosarium", { waitUntil: "load" });

        await assertAlphabetGridErgonomics(page);

        const typeMetrics = await page.evaluate(() => {
            const h1 = document.querySelector("section#hero-section .hero-title");
            const h2 = document.querySelector(".glossary-explore-title");
            const h3 = document.querySelector(".popular-terms-title");
            const firstPill = document.querySelector(".term-pill");

            return {
                h1Size: h1 ? parseFloat(window.getComputedStyle(h1).fontSize) : 0,
                h2Size: h2 ? parseFloat(window.getComputedStyle(h2).fontSize) : 0,
                h3Size: h3 ? parseFloat(window.getComputedStyle(h3).fontSize) : 0,
                pillHeight: firstPill ? firstPill.getBoundingClientRect().height : 44,
            };
        });

        // Page heading hierarchy must stay strictly ordered across all viewports.
        expect(typeMetrics.h1Size).toBeGreaterThan(typeMetrics.h2Size);
        expect(typeMetrics.h2Size).toBeGreaterThan(typeMetrics.h3Size);

        const viewport = page.viewportSize();
        if (viewport && viewport.width < 768) {
            expect(typeMetrics.h2Size).toBeLessThanOrEqual(24);
            expect(typeMetrics.pillHeight).toBeGreaterThanOrEqual(43.5);
        }

        // Verify ultra-narrow 360px phone layout keeps >= 44px tap targets and zero overflow.
        if (viewport && viewport.width < 400) {
            await page.setViewportSize({ width: 360, height: 800 });
            await assertAlphabetGridErgonomics(page);
        }

        expect(pageErrors).toEqual([]);
        expect(consoleErrors).toEqual([]);
    });

    test("directory view keeps touch targets >= 44px and zero horizontal overflow", async ({ page }) => {
        const { pageErrors, consoleErrors } = attachErrorCollector(page);
        await page.goto("/glosarium?letter=A", { waitUntil: "load" });

        await assertAlphabetGridErgonomics(page);

        const activeLetter = page.locator('.letter-btn[aria-current="page"]');
        await expect(activeLetter).toHaveText("A");

        const dirMetrics = await page.evaluate(() => {
            const viewportWidth = window.innerWidth;
            const prefixPill = document.querySelector(".glossary-mobile-prefix-bar .glossary-prefix-pill");
            const backBtn = document.querySelector(".glossary-back-explore");
            const termCard = document.querySelector(".glossary-term-card");

            return {
                viewportWidth,
                prefixPillHeight: prefixPill ? prefixPill.getBoundingClientRect().height : null,
                backBtnHeight: backBtn ? backBtn.getBoundingClientRect().height : null,
                termCardHeight: termCard ? termCard.getBoundingClientRect().height : null,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
            };
        });

        expect(dirMetrics.overflow).toBeLessThanOrEqual(1);
        if (dirMetrics.viewportWidth < 992) {
            if (dirMetrics.prefixPillHeight !== null) {
                expect(dirMetrics.prefixPillHeight).toBeGreaterThanOrEqual(43.5);
            }
            if (dirMetrics.backBtnHeight !== null) {
                expect(dirMetrics.backBtnHeight).toBeGreaterThanOrEqual(43.5);
            }
            if (dirMetrics.termCardHeight !== null) {
                expect(dirMetrics.termCardHeight).toBeGreaterThanOrEqual(44);
            }
        }

        expect(pageErrors).toEqual([]);
        expect(consoleErrors).toEqual([]);
    });

    test("detail reader has single h1, accessible tap targets, and clean narrow layout", async ({ page }) => {
        const { pageErrors, consoleErrors } = attachErrorCollector(page);
        await page.goto("/glosarium?letter=A", { waitUntil: "load" });

        const firstTerm = page.locator(".glossary-term-card").first();
        test.skip((await firstTerm.count()) === 0, "No glossary terms available to inspect detail view.");

        const termHref = await firstTerm.getAttribute("href");
        await page.goto(termHref, { waitUntil: "load" });

        const detailMetrics = await page.evaluate(() => {
            const h1Count = document.querySelectorAll("h1").length;
            const backLink = document.querySelector(".article-back-link");
            const homeLink = document.querySelector(".article-home-link");
            const viewAll = document.querySelector(".glossary-view-all-link");

            return {
                h1Count,
                viewportWidth: window.innerWidth,
                backHeight: backLink ? backLink.getBoundingClientRect().height : null,
                homeHeight: homeLink ? homeLink.getBoundingClientRect().height : null,
                viewAllHeight: viewAll ? viewAll.getBoundingClientRect().height : null,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
            };
        });

        expect(detailMetrics.h1Count).toBe(1);
        expect(detailMetrics.overflow).toBeLessThanOrEqual(1);

        if (detailMetrics.viewportWidth < 992) {
            expect(detailMetrics.backHeight).toBeGreaterThanOrEqual(43.5);
            expect(detailMetrics.homeHeight).toBeGreaterThanOrEqual(43.5);
            if (detailMetrics.viewAllHeight !== null) {
                expect(detailMetrics.viewAllHeight).toBeGreaterThanOrEqual(43.5);
            }
        }

        expect(pageErrors).toEqual([]);
        expect(consoleErrors).toEqual([]);
    });
});

import { expect, test } from "./fixtures.mjs";

function attachPageErrorCollector(page) {
    const pageErrors = [];
    page.on("pageerror", (error) => {
        pageErrors.push(error.message);
    });
    return pageErrors;
}

test.describe("Smooth fade-out animations across pages", () => {
    test("ruang perawatan ScrollTrigger fades out smoothly on scroll up and avoids search flicker", async ({ page }) => {
        const pageErrors = attachPageErrorCollector(page);
        await page.goto("/ruang-perawatan", { waitUntil: "load" });

        const roomCols = page.locator(".room-card-col");
        const count = await roomCols.count();
        test.skip(count === 0, "No room cards available from CMS to exercise scroll/search animations.");

        const targetIndex = Math.max(0, count - 1);
        const targetCol = roomCols.nth(targetIndex);

        await targetCol.scrollIntoViewIfNeeded();
        await expect
            .poll(async () => targetCol.evaluate((el) => Number(window.getComputedStyle(el).opacity)), {
                timeout: 4_000,
            })
            .toBeGreaterThan(0.95);

        // Sample opacity frames while scrolling back to top so fade-out is progressive instead of a 0ms snap.
        const scrollUpSamples = await page.evaluate(async (idx) => {
            const col = document.querySelectorAll(".room-card-col")[idx];
            if (!col) return [];
            const samples = [];
            const startTime = performance.now();

            window.scrollTo({ top: 0, behavior: "instant" });

            return new Promise((resolve) => {
                function tick() {
                    samples.push(Number(window.getComputedStyle(col).opacity));
                    if (performance.now() - startTime < 420) {
                        requestAnimationFrame(tick);
                    } else {
                        resolve(samples);
                    }
                }
                requestAnimationFrame(tick);
            });
        }, targetIndex);

        // If the card exited below the trigger line, verify it faded out smoothly rather than snapping in 1 frame.
        const endedHidden = scrollUpSamples[scrollUpSamples.length - 1] < 0.05;
        if (endedHidden) {
            const hasIntermediateFrame = scrollUpSamples.some((op) => op > 0.05 && op < 0.95);
            expect(hasIntermediateFrame).toBe(true);
        }

        // Scroll back down to confirm smooth re-entry.
        await targetCol.scrollIntoViewIfNeeded();
        await expect
            .poll(async () => targetCol.evaluate((el) => Number(window.getComputedStyle(el).opacity)), {
                timeout: 4_000,
            })
            .toBeGreaterThan(0.95);

        // Typing a matching query must not dim already-visible cards.
        const firstCardName = await roomCols.first().getAttribute("data-name");
        const prefix = (firstCardName || "a").trim().slice(0, 2);
        await page.evaluate(() => window.scrollTo({ top: 0, behavior: "instant" }));
        await page.locator("#room-search-input").fill(prefix);
        const minOpacityWhileTyping = await page.evaluate(async () => {
            const first = document.querySelector(".room-card-col:not([hidden])");
            if (!first) return 1;
            let min = 1;
            const start = performance.now();
            return new Promise((resolve) => {
                function tick() {
                    const op = Number(window.getComputedStyle(first).opacity);
                    if (op < min) min = op;
                    if (performance.now() - start < 200) {
                        requestAnimationFrame(tick);
                    } else {
                        resolve(min);
                    }
                }
                requestAnimationFrame(tick);
            });
        });
        expect(minOpacityWhileTyping).toBeGreaterThan(0.85);
        expect(pageErrors).toEqual([]);
    });

    test("glosarium ScrollTrigger fades out smoothly on scroll up", async ({ page }) => {
        const pageErrors = attachPageErrorCollector(page);
        await page.goto("/glosarium?letter=A", { waitUntil: "load" });

        const groups = page.locator(".glossary-group-card");
        const count = await groups.count();
        test.skip(count < 2, "Not enough glossary group cards to verify scroll-up fade-out.");

        const targetGroup = groups.last();
        await targetGroup.scrollIntoViewIfNeeded();
        await expect
            .poll(async () => targetGroup.evaluate((el) => Number(window.getComputedStyle(el).opacity)), {
                timeout: 4_000,
            })
            .toBeGreaterThan(0.95);

        const samples = await page.evaluate(async () => {
            const cards = document.querySelectorAll(".glossary-group-card");
            const last = cards[cards.length - 1];
            if (!last) return [];
            const values = [];
            const start = performance.now();
            window.scrollTo({ top: 0, behavior: "instant" });

            return new Promise((resolve) => {
                function tick() {
                    values.push(Number(window.getComputedStyle(last).opacity));
                    if (performance.now() - start < 420) {
                        requestAnimationFrame(tick);
                    } else {
                        resolve(values);
                    }
                }
                requestAnimationFrame(tick);
            });
        });

        const endedHidden = samples[samples.length - 1] < 0.05;
        if (endedHidden) {
            const hasIntermediateFrame = samples.some((op) => op > 0.05 && op < 0.95);
            expect(hasIntermediateFrame).toBe(true);
        }

        // Verify local glossary filter empty state fades in and fades out cleanly on reset.
        const localFilter = page.locator("#glossaryLocalFilter");
        if ((await localFilter.count()) > 0) {
            await localFilter.fill("zzz-istilah-tidak-ada");
            const emptyBox = page.locator("#glossaryFilterEmpty");
            await expect(emptyBox).toBeVisible();
            await page.locator("#glossaryResetFilterBtn").click();
            await expect(emptyBox).toBeHidden();
        }

        expect(pageErrors).toEqual([]);
    });

    test("fasilitas switches tabs cleanly and animates both link and CRM CTA button", async ({ page }) => {
        const pageErrors = attachPageErrorCollector(page);
        await page.goto("/fasilitas", { waitUntil: "load" });

        const buttons = page.locator(".btn-facility");
        const count = await buttons.count();
        test.skip(count < 2, "Need at least two facilities to verify tab switch fade-out.");

        const secondBtn = buttons.nth(1);
        const secondTarget = await secondBtn.getAttribute("data-target");
        await secondBtn.click();

        const nextPanel = page.locator(`#${secondTarget}`);
        await expect(nextPanel).toBeVisible();
        await expect
            .poll(async () => nextPanel.evaluate((el) => Number(window.getComputedStyle(el).opacity)), {
                timeout: 4_000,
            })
            .toBeGreaterThan(0.95);

        const activePanelCount = await page.locator(".facility-detail-item:not([hidden])").count();
        expect(activePanelCount).toBe(1);

        const crmBtn = nextPanel.locator(".facility-cta button[data-crm-lead-trigger]");
        if ((await crmBtn.count()) > 0) {
            await expect
                .poll(async () => crmBtn.evaluate((el) => Number(window.getComputedStyle(el).opacity)), {
                    timeout: 4_000,
                })
                .toBeGreaterThan(0.95);
        }

        expect(pageErrors).toEqual([]);
    });

    test("fasilitas loads an embedded video only when its tab is opened", async ({ page }) => {
        const loadedVideos = [];
        page.on("request", (request) => {
            if (request.url().includes("/embed/tab-")) {
                loadedVideos.push(request.url().split("/embed/").pop());
            }
        });

        // Put a video in every tab so the test does not depend on the CMS content.
        await page.route("**/fasilitas", async (route) => {
            const response = await route.fetch();
            let tab = 0;
            const html = (await response.text()).replace(
                /facility-desc cms-content">/g,
                (match) => `${match}<iframe src="https://www.youtube.com/embed/tab-${++tab}" loading="lazy"></iframe>`,
            );
            await route.fulfill({ response, body: html });
        });

        await page.goto("/fasilitas", { waitUntil: "networkidle" });
        const buttons = page.locator(".btn-facility");
        test.skip((await buttons.count()) < 2, "Need at least two facilities to verify hidden tabs.");

        expect(loadedVideos.filter((video) => video !== "tab-1")).toEqual([]);

        await buttons.nth(1).click();
        await page.locator('iframe[src$="/embed/tab-2"]').scrollIntoViewIfNeeded();
        await expect.poll(() => loadedVideos).toContain("tab-2");
        expect(loadedVideos).not.toContain("tab-3");
    });

    test("back-to-top button fades out smoothly when returning to page top", async ({ page }) => {
        const pageErrors = attachPageErrorCollector(page);
        await page.goto("/", { waitUntil: "load" });

        const backToTop = page.locator("#back-to-top");
        test.skip((await backToTop.count()) === 0, "Back-to-top button not present on home page.");

        await page.evaluate(() => window.scrollTo({ top: 700, behavior: "instant" }));
        await expect(backToTop).toHaveClass(/show/);
        await expect
            .poll(async () => backToTop.evaluate((el) => Number(window.getComputedStyle(el).opacity)), {
                timeout: 3_000,
            })
            .toBeGreaterThan(0.95);

        const exitSamples = await page.evaluate(async () => {
            const btn = document.getElementById("back-to-top");
            const values = [];
            const start = performance.now();
            window.scrollTo({ top: 0, behavior: "instant" });

            return new Promise((resolve) => {
                function tick() {
                    values.push(Number(window.getComputedStyle(btn).opacity));
                    if (performance.now() - start < 350) {
                        requestAnimationFrame(tick);
                    } else {
                        resolve(values);
                    }
                }
                requestAnimationFrame(tick);
            });
        });

        expect(exitSamples.some((op) => op > 0.05 && op < 0.95)).toBe(true);
        await expect
            .poll(async () =>
                backToTop.evaluate((el) => ({
                    opacity: Number(window.getComputedStyle(el).opacity),
                    visibility: window.getComputedStyle(el).visibility,
                    pointerEvents: window.getComputedStyle(el).pointerEvents,
                }))
            )
            .toEqual({ opacity: 0, visibility: "hidden", pointerEvents: "none" });

        expect(pageErrors).toEqual([]);
    });

    test("search modal opens and closes smoothly without leftover backdrop", async ({ page }) => {
        const pageErrors = attachPageErrorCollector(page);
        await page.goto("/", { waitUntil: "load" });

        const modal = page.locator("#searchModal");
        test.skip((await modal.count()) === 0, "Search modal markup is not present on home page.");

        const trigger = page.locator('[data-bs-target="#searchModal"]:visible').first();
        if ((await trigger.count()) > 0) {
            await trigger.click();
        } else {
            await page.evaluate(() => {
                const el = document.getElementById("searchModal");
                if (el && window.bootstrap?.Modal) {
                    window.bootstrap.Modal.getOrCreateInstance(el).show();
                }
            });
        }

        await expect(modal).toHaveClass(/show/);
        await expect(modal.locator(".search-input")).toBeFocused();

        const content = modal.locator(".search-modal-content");
        await expect
            .poll(async () => content.evaluate((el) => Number(window.getComputedStyle(el).opacity)), {
                timeout: 3_000,
            })
            .toBeGreaterThan(0.95);

        await page.keyboard.press("Escape");
        await expect(modal).not.toHaveClass(/show/);
        await expect(page.locator(".modal-backdrop")).toHaveCount(0);
        expect(pageErrors).toEqual([]);
    });

    test("mobile offcanvas menu fades out smoothly instead of vanishing in 0ms", async ({ page }) => {
        const viewport = page.viewportSize();
        test.skip(!viewport || viewport.width >= 1200, "Offcanvas menu only applies below desktop xl breakpoint.");

        const pageErrors = attachPageErrorCollector(page);
        await page.goto("/", { waitUntil: "load" });

        const toggle = page.locator('[data-bs-target="#mobileOffcanvas"]:visible').first();
        await toggle.click();

        const offcanvas = page.locator("#mobileOffcanvas");
        await expect(offcanvas).toHaveClass(/show/);

        const firstLink = offcanvas.locator(".offcanvas-nav-link").first();
        await expect
            .poll(async () => firstLink.evaluate((el) => Number(window.getComputedStyle(el).opacity)), {
                timeout: 3_000,
            })
            .toBeGreaterThan(0.95);

        // Immediately after clicking close, menu items should still be mid-fade instead of snapping to 0.
        const opacityAfterStart = await page.evaluate(async () => {
            const closeBtn = document.querySelector('#mobileOffcanvas [data-bs-dismiss="offcanvas"]');
            const link = document.querySelector("#mobileOffcanvas .offcanvas-nav-link");
            closeBtn.click();
            await new Promise((r) => setTimeout(r, 45));
            return Number(window.getComputedStyle(link).opacity);
        });

        expect(opacityAfterStart).toBeGreaterThan(0.05);
        await expect(offcanvas).not.toHaveClass(/show/);
        expect(pageErrors).toEqual([]);
    });

    test("elisameds mobile crossfade stays stable under rapid dot clicks", async ({ page }) => {
        const viewport = page.viewportSize();
        test.skip(!viewport || viewport.width >= 992, "Elisameds mobile slider only activates below 992px.");

        const pageErrors = attachPageErrorCollector(page);
        await page.goto("/", { waitUntil: "load" });

        const dots = page.locator(".elisameds-dot");
        test.skip((await dots.count()) < 3, "Not enough Elisameds pagination dots.");

        await dots.first().scrollIntoViewIfNeeded();
        await dots.nth(1).click();
        await dots.nth(2).click();
        await dots.nth(3).click();

        const infoBox = page.locator("#elisameds-feature-info");
        await expect
            .poll(async () => infoBox.evaluate((el) => Number(window.getComputedStyle(el).opacity)), {
                timeout: 3_000,
            })
            .toBeGreaterThan(0.95);

        const expectedTitle = await page.locator('.elisameds-stage-card[data-card-index="3"]').getAttribute("data-feature-title");
        await expect(infoBox.locator(".elisameds-info-title")).toHaveText(expectedTitle || "");
        expect(pageErrors).toEqual([]);
    });

    test("dokter detail modal tabs stay synced with Bootstrap fade duration", async ({ page }) => {
        const pageErrors = attachPageErrorCollector(page);
        await page.goto("/dokter", { waitUntil: "load" });

        const trigger = page.locator('[data-bs-target="#detailDokter"]').first();
        await trigger.waitFor({ state: "visible", timeout: 6_000 }).catch(() => {});
        test.skip((await trigger.count()) === 0, "No doctor cards available to open detail modal.");

        await trigger.click();
        const modal = page.locator("#detailDokter");
        await expect(modal).toHaveClass(/show/);

        const tabButtons = modal.locator('[data-bs-toggle="tab"]');
        if ((await tabButtons.count()) >= 2) {
            await tabButtons.nth(1).click();
            const secondPane = modal.locator(".tab-pane").nth(1);
            await expect(secondPane).toHaveClass(/show/);
            await expect
                .poll(async () => secondPane.evaluate((el) => Number(window.getComputedStyle(el).opacity)), {
                    timeout: 3_000,
                })
                .toBeGreaterThan(0.95);
        }

        await modal.locator('[data-bs-dismiss="modal"]').first().click();
        await expect(modal).not.toHaveClass(/show/);
        expect(pageErrors).toEqual([]);
    });

    test("prefers-reduced-motion renders content immediately visible without fade-out blocking", async ({ page }) => {
        const pageErrors = attachPageErrorCollector(page);
        await page.emulateMedia({ reducedMotion: "reduce" });

        for (const path of ["/ruang-perawatan", "/fasilitas", "/glosarium?letter=A"]) {
            await page.goto(path, { waitUntil: "load" });
            const hiddenCards = await page.evaluate(() => {
                const selectors = [".room-card-col:not([hidden])", ".glossary-group-card", ".facility-detail-item.active"];
                return selectors
                    .flatMap((s) => Array.from(document.querySelectorAll(s)))
                    .filter((el) => Number(window.getComputedStyle(el).opacity) < 0.95).length;
            });
            expect(hiddenCards).toBe(0);
        }

        expect(pageErrors).toEqual([]);
    });
});

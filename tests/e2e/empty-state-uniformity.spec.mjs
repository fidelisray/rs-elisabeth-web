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

async function assertUnifiedEmptyStateCard(cardLocator) {
    await expect(cardLocator).toBeVisible();

    const metrics = await cardLocator.evaluate((el) => {
        const style = window.getComputedStyle(el);
        const icon = el.querySelector(".empty-state-icon i, .empty-state-icon svg");
        const title = el.querySelector(".empty-state-title");
        const desc = el.querySelector(".empty-state-desc");
        const btn = el.querySelector(".empty-state-btn");
        const btnStyle = btn ? window.getComputedStyle(btn) : null;
        const btnRect = btn ? btn.getBoundingClientRect() : null;

        return {
            hasCardClass: el.classList.contains("empty-state-card"),
            hasLegacyClass:
                el.classList.contains("facility-empty-state") ||
                Boolean(el.querySelector(".empty-icon-wrapper, .facility-empty-icon")),
            borderTopStyle: style.borderTopStyle,
            borderTopWidth: style.borderTopWidth,
            backgroundColor: style.backgroundColor,
            textAlign: style.textAlign,
            hasIcon: Boolean(icon),
            hasTitle: Boolean(title && title.textContent.trim().length > 0),
            hasDesc: Boolean(desc && desc.textContent.trim().length > 0),
            btnCursor: btnStyle ? btnStyle.cursor : null,
            btnHeight: btnRect ? btnRect.height : null,
        };
    });

    expect(metrics.hasCardClass).toBe(true);
    expect(metrics.hasLegacyClass).toBe(false);
    expect(metrics.borderTopStyle).toBe("dashed");
    expect(metrics.borderTopWidth).toBe("2px");
    expect(metrics.backgroundColor).toBe("rgba(2, 97, 153, 0.03)");
    expect(metrics.textAlign).toBe("center");
    expect(metrics.hasIcon).toBe(true);
    expect(metrics.hasTitle).toBe(true);
    expect(metrics.hasDesc).toBe(true);

    if (metrics.btnHeight !== null) {
        expect(metrics.btnCursor).toBe("pointer");
        expect(metrics.btnHeight).toBeGreaterThanOrEqual(44);
    }
}

async function assertNoHorizontalOverflow(page) {
    const overflow = await page.evaluate(() => {
        return document.documentElement.scrollWidth - window.innerWidth;
    });
    expect(overflow).toBeLessThanOrEqual(1);
}

test.describe("Unified empty state component across pages", () => {
    test("ruang perawatan renders unified dashed empty state without legacy markup", async ({ page }) => {
        const { pageErrors, consoleErrors } = attachErrorCollector(page);

        await page.goto("/ruang-perawatan", { waitUntil: "load" });
        await assertNoHorizontalOverflow(page);

        const searchInput = page.locator("#room-search-input");
        if ((await searchInput.count()) > 0) {
            await searchInput.fill("zzz-kamar-tidak-ditemukan");
            const filterEmpty = page.locator("#room-filter-empty");
            await assertUnifiedEmptyStateCard(filterEmpty);
            await assertNoHorizontalOverflow(page);

            await page.locator("#btn-reset-room-search").click();
            await expect(filterEmpty).toBeHidden();
            await expect(page.locator(".room-card-col").first()).toBeVisible();
        } else {
            const cmsEmpty = page.locator("#inpatient-room-facilities .empty-state-card").first();
            await assertUnifiedEmptyStateCard(cmsEmpty);
            await expect(cmsEmpty.locator("a.empty-state-btn--whatsapp")).toBeVisible();
        }

        expect(pageErrors).toEqual([]);
        expect(consoleErrors).toEqual([]);
    });

    test("fasilitas renders unified dashed empty state without double card wrapper", async ({ page }) => {
        const { pageErrors, consoleErrors } = attachErrorCollector(page);

        await page.goto("/fasilitas", { waitUntil: "load" });
        await assertNoHorizontalOverflow(page);

        const searchInput = page.locator("#facility-search-input");
        if ((await searchInput.count()) > 0) {
            await searchInput.fill("zzz-fasilitas-tidak-ditemukan");
            const filterEmpty = page.locator("#facility-filter-empty");
            await assertUnifiedEmptyStateCard(filterEmpty);

            const stageCollapsed = await page.locator("#facility-detail-stage").evaluate((el) => {
                const style = window.getComputedStyle(el);
                return {
                    hasEmptyClass: el.classList.contains("is-filter-empty"),
                    bg: style.backgroundColor,
                    boxShadow: style.boxShadow,
                };
            });
            expect(stageCollapsed.hasEmptyClass).toBe(true);
            expect(stageCollapsed.bg).toBe("rgba(0, 0, 0, 0)");
            expect(stageCollapsed.boxShadow).toBe("none");
            await assertNoHorizontalOverflow(page);

            await page.locator("#btn-reset-facility-filter").click();
            await expect(filterEmpty).toBeHidden();
            await expect(page.locator("#facility-detail-stage")).not.toHaveClass(/is-filter-empty/);
            await expect(page.locator(".facility-detail-item.active")).toBeVisible();
        } else {
            const cmsEmpty = page.locator("#facilities-main .empty-state-card").first();
            await assertUnifiedEmptyStateCard(cmsEmpty);
            await expect(cmsEmpty.locator("a.empty-state-btn--whatsapp")).toBeVisible();
        }

        expect(pageErrors).toEqual([]);
        expect(consoleErrors).toEqual([]);
    });

    test("reference pages share identical empty state tokens when empty", async ({ page }) => {
        const { pageErrors, consoleErrors } = attachErrorCollector(page);

        await page.goto("/perpustakaan-online", { waitUntil: "load" });
        await assertNoHorizontalOverflow(page);

        const librarySearch = page.locator("#librarySearchInput");
        if ((await librarySearch.count()) > 0) {
            await librarySearch.fill("zzz-dokumen-tidak-ditemukan");
            const emptyCard = page.locator("#libraryFilterEmptyState .empty-state-card");
            await assertUnifiedEmptyStateCard(emptyCard);

            await page.locator("#libraryResetFilterBtn").click();
            await expect(page.locator("#libraryFilterEmptyState")).toBeHidden();
        } else {
            const emptyCard = page.locator(".empty-state-card").first();
            if ((await emptyCard.count()) > 0) {
                await assertUnifiedEmptyStateCard(emptyCard);
            }
        }

        for (const path of ["/promotions", "/news", "/articles"]) {
            await page.goto(path, { waitUntil: "load" });
            await assertNoHorizontalOverflow(page);

            const emptyCards = page.locator(".empty-state-card");
            if ((await emptyCards.count()) > 0) {
                await assertUnifiedEmptyStateCard(emptyCards.first());
            }
        }

        expect(pageErrors).toEqual([]);
        expect(consoleErrors).toEqual([]);
    });
});

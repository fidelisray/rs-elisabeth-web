import { expect, test } from "./fixtures.mjs";

const pages = [
    "/",
    "/dokter",
    "/promotions",
    "/fasilitas",
    "/ruang-perawatan",
    "/news",
    "/articles",
    "/perpustakaan-online",
    "/glosarium",
    "/glosarium/anemia",
    "/informasi-pelanggan",
    "/tentang-kami",
    "/kritik-dan-saran",
    "/kuesioner",
    "/kuesioner/igd",
    "/kuesioner/rawat-jalan",
    "/kuesioner/rawat-inap",
    "/halaman-tidak-ada",
];

// A custom form is only reachable through its private token, for example PLAYWRIGHT_FORM_PATH=/forms/<token>.
if (process.env.PLAYWRIGHT_FORM_PATH) {
    pages.push(process.env.PLAYWRIGHT_FORM_PATH);
}

// Detail pages depend on CMS content, so their address is taken from the list page.
const pagesWithDetails = ["/promotions", "/ruang-perawatan", "/news", "/articles", "/perpustakaan-online"];

// Clicking these only opens a menu, a dialog, or a tab. Nothing is ever submitted.
const interactiveElements = [
    '[data-bs-toggle="dropdown"]',
    '[data-bs-toggle="offcanvas"]',
    '[data-bs-toggle="collapse"]',
    '[data-bs-toggle="tab"]',
    '[data-bs-toggle="modal"]',
    "[data-crm-lead-trigger]",
    ".jadwal-slot-interactive",
    ".btn-facility",
];

async function collectViolations(page) {
    const violations = [];

    await page.exposeFunction("reportCspViolation", (violation) => violations.push(violation));
    await page.addInitScript(() => {
        document.addEventListener("securitypolicyviolation", (event) => {
            const source = `${event.sourceFile || location.href}:${event.lineNumber}`;
            window.reportCspViolation(`${event.effectiveDirective}: ${event.blockedURI || "inline"} (${source})`);
        });
    });

    return violations;
}

async function openPage(page, path, theme) {
    const response = await page.goto(`${path}?theme_preview=${theme}`, { waitUntil: "load" });
    const headers = response.headers();
    const policy = headers["content-security-policy"] ?? headers["content-security-policy-report-only"];

    expect(policy, "The site sends no CSP header. Run `npm run build`, stop Vite, and check CSP_MODE.").toBeTruthy();
}

async function usePage(page) {
    // Lazy images, videos, and maps only load once they are scrolled into view.
    await page.evaluate(async () => {
        for (let top = 0; top < document.documentElement.scrollHeight; top += window.innerHeight) {
            window.scrollTo({ top, behavior: "instant" });
            await new Promise((resolve) => setTimeout(resolve, 50));
        }
    });

    for (const selector of interactiveElements) {
        const element = page.locator(selector).last();
        if ((await element.count()) > 0) {
            await element.dispatchEvent("click");
        }
    }

    const search = page.locator('main input[type="search"], main input[type="text"]').first();
    if (await search.isVisible()) {
        await search.fill("anemia");
    }

    await page.waitForLoadState("networkidle");
}

test.describe("Content Security Policy", () => {
    test("reports a script that does not carry the page nonce", async ({ page }) => {
        const violations = await collectViolations(page);
        await openPage(page, "/", "default");

        await page.evaluate(() => {
            const script = document.createElement("script");
            script.textContent = "window.injected = true";
            document.head.append(script);
        });

        await expect.poll(() => violations).toHaveLength(1);
        expect(violations[0]).toContain("script-src-elem: inline");
    });

    for (const theme of ["default", "christmas"]) {
        for (const path of pages) {
            test(`blocks nothing on ${path} with the ${theme} theme`, async ({ page }) => {
                const violations = await collectViolations(page);

                await openPage(page, path, theme);
                await usePage(page);

                expect(violations).toEqual([]);
            });
        }

        for (const path of pagesWithDetails) {
            test(`blocks nothing on a ${path} detail page with the ${theme} theme`, async ({ page }) => {
                const violations = await collectViolations(page);

                await openPage(page, path, theme);
                const detail = page.locator(`main a[href*="${path}/"]`).first();
                test.skip((await detail.count()) === 0, `The CMS has no content for ${path}.`);

                const { pathname } = new URL(await detail.evaluate((link) => link.href));
                await openPage(page, pathname, theme);
                await usePage(page);

                expect(violations).toEqual([]);
            });
        }
    }

    for (const theme of ["ramadan", "easter", "independence", "lunar_new_year", "new_year"]) {
        test(`blocks nothing on the home page with the ${theme} theme`, async ({ page }) => {
            const violations = await collectViolations(page);

            await openPage(page, "/", theme);
            await usePage(page);

            expect(violations).toEqual([]);
        });
    }
});

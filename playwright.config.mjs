import { defineConfig, devices } from "@playwright/test";

const baseURL = process.env.PLAYWRIGHT_BASE_URL || "http://rs-elisabeth-web.test";

export default defineConfig({
    testDir: "./tests/e2e",
    fullyParallel: true,
    forbidOnly: Boolean(process.env.CI),
    retries: process.env.CI ? 2 : 0,
    workers: process.env.CI ? 2 : undefined,
    timeout: 30_000,
    expect: {
        timeout: 6_000,
    },
    reporter: [
        ["list"],
        ["html", { open: "never" }],
    ],
    use: {
        baseURL,
        trace: "on-first-retry",
        screenshot: "only-on-failure",
        ignoreHTTPSErrors: true,
    },
    projects: [
        {
            name: "desktop-chromium",
            use: {
                ...devices["Desktop Chrome"],
                viewport: { width: 1440, height: 900 },
            },
        },
        {
            name: "tablet-chromium",
            use: {
                ...devices["Desktop Chrome"],
                viewport: { width: 768, height: 1024 },
            },
        },
        {
            name: "mobile-chromium",
            use: {
                ...devices["Desktop Chrome"],
                viewport: { width: 375, height: 812 },
                hasTouch: true,
                isMobile: true,
            },
        },
    ],
});

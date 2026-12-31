import { expect, test as base } from "@playwright/test";

/**
 * Browser tests only open the site under test. Videos, maps, and RegOnline live on other sites, so
 * their documents are replaced with an empty page: a slow or blocked host cannot fail a test, and a
 * test run never opens the real RegOnline.
 */
export const test = base.extend({
    context: async ({ context, baseURL }, use) => {
        const siteOrigin = new URL(baseURL).origin;

        await context.route(
            (url) => url.origin !== siteOrigin,
            (route) =>
                route.request().isNavigationRequest()
                    ? route.fulfill({ contentType: "text/html", body: "" })
                    : route.continue(),
        );
        await use(context);
    },
});

export { expect };

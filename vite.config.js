import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import os from 'os';

function getLocalIp() {
    const interfaces = os.networkInterfaces();
    for (const name of Object.keys(interfaces)) {
        if (/wsl|vEthernet|docker|loopback|virtual|vmware/i.test(name)) continue;
        for (const iface of interfaces[name] || []) {
            if (iface.family === 'IPv4' && !iface.internal) {
                return iface.address;
            }
        }
    }
    return null;
}

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');

    const useLan = env.VITE_LAN === 'true' || Boolean(env.VITE_HOST);
    const port = Number.parseInt(env.VITE_PORT || '5175', 10) || 5175;
    const hmrHost = useLan
        ? (env.VITE_HOST || getLocalIp() || '127.0.0.1')
        : '127.0.0.1';

    return {
        plugins: [
            laravel({
                input: [
                    'resources/css/vendor.css',
                    'resources/css/style.css',
                    'resources/css/btn-accent.css',
                    'resources/css/navbar-dropdown.css',
                    'resources/css/facilities-and-services.css',
                    'resources/css/ruang-perawatan.css',
                    'resources/css/news.css',
                    'resources/css/online-library.css',
                    'resources/css/stats-section.css',
                    'resources/css/app-section.css',
                    'resources/css/glossarium.css',
                    'resources/css/hero.css',
                    'resources/css/home-hero.css',
                    'resources/css/search-and-quick-access.css',
                    'resources/css/dokter.css',
                    'resources/css/jadwal_dokter.css',
                    'resources/css/tentang-kami.css',
                    'resources/css/customer-information.css',
                    'resources/css/customer-info-section.css',
                    'resources/css/faq-section.css',
                    'resources/css/feedback.css',
                    'resources/css/questionnaire.css',
                    'resources/css/dynamic-form.css',
                    'resources/css/top-bar.css',
                    'resources/css/promo-banner.css',
                    'resources/css/promotions.css',
                    'resources/css/footer.css',
                    'resources/css/themes/theme-christmas.css',
                    'resources/css/themes/theme-new-year.css',
                    'resources/css/themes/theme-lunar-new-year.css',
                    'resources/css/themes/theme-ramadan.css',
                    'resources/css/themes/theme-easter.css',
                    'resources/css/themes/theme-independence.css',
                    'resources/js/vendor.js',
                    'resources/js/app.js',
                    'resources/js/dynamic-form-renderer.js',
                    'resources/js/navbar/navbar.js',
                    'resources/js/navbar/navbar-dropdown.js',
                    'resources/js/promotions/promotions.js',
                    'resources/js/facilities-and-services/facilities.js',
                    'resources/js/ruang-perawatan/ruang-perawatan.js',
                    'resources/js/glosarium/glosarium.js',
                    'resources/js/dokter/script.js',
                    'resources/js/components/back-to-top.js',
                    'resources/js/components/crm-lead-modal.js',
                    'resources/js/components/thematic-ui.js',
                    'resources/js/feedback/feedback-form.js',
                    'resources/js/home/elisameds-animation.js',
                ],
                refresh: true,
            }),
        ],
        optimizeDeps: {
            include: [
                'gsap',
                'gsap/ScrollTrigger',
            ],
        },
        server: {
            host: useLan ? '0.0.0.0' : '127.0.0.1',
            port,
            strictPort: true,
            cors: true,
            hmr: {
                host: hmrHost,
                port,
            },
            watch: {
                ignored: ['**/storage/framework/views/**'],
            },
        },
    };
});

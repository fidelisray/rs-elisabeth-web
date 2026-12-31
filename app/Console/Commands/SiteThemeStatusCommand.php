<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\CmsApiService;
use App\Services\SiteThemeService;
use Illuminate\Console\Command;

class SiteThemeStatusCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'theme:status
        {--refresh : Kosongkan cache site_themes lalu tarik ulang konfigurasi langsung dari CMS}';

    /**
     * @var string
     */
    protected $description = 'Tampilkan status resolusi Dynamic Thematic UI, cache CMS, dan jadwal aktif';

    public function handle(SiteThemeService $siteThemeService, CmsApiService $cmsApiService): int
    {
        if ($this->option('refresh')) {
            $this->info('Mengosongkan cache site_themes dan menarik konfigurasi terbaru dari CMS...');
            $cmsApiService->invalidateCache('site_themes');
            $siteThemeService->reset();
        }

        $diagnostics = $siteThemeService->getDiagnostics();

        if ($diagnostics['force_theme'] !== null && $diagnostics['environment'] !== 'production') {
            $this->warn(
                "Perhatian: THEMATIC_UI_FORCE_THEME sedang disetel ke '{$diagnostics['force_theme']}' ".
                'sehingga menimpa respons CMS di environment lokal. Kosongkan nilai ini agar tema 100% mengikuti CMS.'
            );
        }

        if (! $diagnostics['cms_enabled']) {
            $this->warn('THEMATIC_UI_CMS_ENABLED bernilai false. Pengambilan tema otomatis dari CMS sedang nonaktif.');
        } elseif (! $diagnostics['base_url_configured']) {
            $this->warn('CMS_API_BASE_URL belum dikonfigurasi. Aplikasi akan berjalan pada tema default.');
        }

        $this->table(
            ['Parameter', 'Nilai'],
            [
                ['Environment', (string) $diagnostics['environment']],
                ['CMS Thematic Aktif', $diagnostics['cms_enabled'] ? 'Ya' : 'Tidak'],
                ['CMS Base URL', $diagnostics['base_url_configured'] ? 'Terkonfigurasi' : 'Belum diisi'],
                ['Force Theme Override (env)', (string) ($diagnostics['force_theme'] ?? '-')],
                ['Query ?theme_preview= Diizinkan', $diagnostics['allow_query_preview'] ? 'Ya (non-production)' : 'Tidak'],
                ['Sumber Resolusi', (string) $diagnostics['resolved_source']],
                ['Theme Key Terpilih', (string) $diagnostics['theme_key']],
                ['Campaign Version', (string) $diagnostics['campaign_version']],
                ['Dalam Jadwal Aktif', $diagnostics['is_within_schedule'] ? 'Ya' : 'Tidak'],
                ['Mulai Tayang (WIB)', (string) ($diagnostics['starts_at'] ?? '-')],
                ['Akhir Tayang (WIB)', (string) ($diagnostics['ends_at'] ?? '-')],
                ['Ornamen / Salju / Modal', sprintf(
                    '%s / %s / %s',
                    $diagnostics['ornaments_enabled'] ? 'ON' : 'OFF',
                    $diagnostics['snow_enabled'] ? 'ON' : 'OFF',
                    $diagnostics['greeting_modal_enabled'] ? 'ON' : 'OFF'
                )],
                ['Cache Driver & TTL Default', "{$diagnostics['cache_driver']} ({$diagnostics['cache_ttl_default']} detik)"],
                ['Status Cache Fresh', (string) $diagnostics['cache_fresh_status']],
                ['Fallback Cache (7 Hari)', $diagnostics['cache_fallback_exists'] ? 'Tersedia' : 'Kosong'],
            ]
        );

        return self::SUCCESS;
    }
}

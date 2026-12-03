<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Cms\SiteThemeDto;
use Illuminate\Http\Request;

class SiteThemeService
{
    private ?SiteThemeDto $resolvedTheme = null;

    private string $resolvedSource = 'default';

    public function __construct(
        protected CmsApiService $cmsApiService
    ) {}

    public function reset(): void
    {
        $this->resolvedTheme = null;
        $this->resolvedSource = 'default';
    }

    public function resolve(?Request $request = null): SiteThemeDto
    {
        if ($this->resolvedTheme !== null) {
            return $this->resolvedTheme;
        }

        $localOverride = $this->resolveLocalOverride($request);
        if ($localOverride !== null) {
            return $this->resolvedTheme = $localOverride;
        }

        if (! (bool) config('thematic_ui.cms_enabled', true)) {
            $this->resolvedSource = 'cms_disabled';

            return $this->resolvedTheme = SiteThemeDto::defaultTheme();
        }

        $cmsPayload = $this->cmsApiService->getSiteTheme();
        if (! is_array($cmsPayload)) {
            $this->resolvedSource = 'cms_empty_or_unavailable';

            return $this->resolvedTheme = SiteThemeDto::defaultTheme();
        }

        $dto = SiteThemeDto::fromCmsArray($cmsPayload, isPreview: false);
        if (! $dto->isWithinSchedule()) {
            $this->resolvedSource = 'cms_outside_schedule';

            return $this->resolvedTheme = SiteThemeDto::defaultTheme();
        }

        $this->resolvedSource = 'cms_active';

        return $this->resolvedTheme = $dto;
    }

    public function overrideForPreview(SiteThemeDto $theme): SiteThemeDto
    {
        $this->resolvedTheme = $theme;
        $this->resolvedSource = 'signed_preview';

        return $this->resolvedTheme;
    }

    public function current(): SiteThemeDto
    {
        return $this->resolvedTheme ?? SiteThemeDto::defaultTheme();
    }

    public function resolvedSource(): string
    {
        return $this->resolvedSource;
    }

    /**
     * Mengembalikan ringkasan diagnostik lengkap untuk kebutuhan inspeksi CLI.
     *
     * @return array<string, mixed>
     */
    public function getDiagnostics(?Request $request = null): array
    {
        $theme = $this->resolve($request);
        $cmsDiagnostics = $this->cmsApiService->getSiteThemeDiagnostics();
        $forceTheme = config('thematic_ui.force_theme');

        return [
            'cms_enabled' => (bool) config('thematic_ui.cms_enabled', true),
            'base_url_configured' => $cmsDiagnostics['base_url_configured'],
            'force_theme' => is_string($forceTheme) && trim($forceTheme) !== '' ? trim($forceTheme) : null,
            'allow_query_preview' => (bool) config('thematic_ui.allow_query_preview', false),
            'environment' => (string) app()->environment(),
            'timezone' => (string) config('thematic_ui.timezone', 'Asia/Jakarta'),
            'resolved_source' => $this->resolvedSource,
            'theme_key' => $theme->themeKey,
            'campaign_version' => $theme->campaignVersion,
            'is_thematic' => $theme->isThematic(),
            'is_active' => $theme->isActive,
            'is_within_schedule' => $theme->isWithinSchedule(),
            'starts_at' => $theme->startsAt?->toIso8601String(),
            'ends_at' => $theme->endsAt?->toIso8601String(),
            'ornaments_enabled' => $theme->ornamentsEnabled,
            'snow_enabled' => $theme->snowEnabled,
            'greeting_modal_enabled' => $theme->greetingModalEnabled,
            'cache_driver' => $cmsDiagnostics['cache_driver'],
            'cache_ttl_default' => $cmsDiagnostics['cache_ttl_default'],
            'cache_fresh_status' => $cmsDiagnostics['cache_fresh_status'],
            'cache_fallback_exists' => $cmsDiagnostics['cache_fallback_exists'],
        ];
    }

    private function resolveLocalOverride(?Request $request): ?SiteThemeDto
    {
        if (app()->environment('production')) {
            return null;
        }

        $queryAllowed = (bool) config('thematic_ui.allow_query_preview', false);
        if ($queryAllowed && $request !== null) {
            $queryTheme = $request->query('theme_preview');
            if (is_string($queryTheme) && trim($queryTheme) !== '') {
                $normalized = SiteThemeDto::normalizeThemeKey($queryTheme);
                $this->resolvedSource = 'local_query_preview';

                return $normalized === 'default'
                    ? SiteThemeDto::defaultTheme()
                    : SiteThemeDto::fromPreset($normalized, isPreview: false);
            }
        }

        $forcedTheme = config('thematic_ui.force_theme');
        if (is_string($forcedTheme) && trim($forcedTheme) !== '') {
            $normalized = SiteThemeDto::normalizeThemeKey($forcedTheme);
            $this->resolvedSource = 'local_force_env';

            return $normalized === 'default'
                ? SiteThemeDto::defaultTheme()
                : SiteThemeDto::fromPreset($normalized, isPreview: false);
        }

        return null;
    }
}

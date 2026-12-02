<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Cms\SiteThemeDto;
use Illuminate\Http\Request;

class SiteThemeService
{
    private ?SiteThemeDto $resolvedTheme = null;

    public function __construct(
        protected CmsApiService $cmsApiService
    ) {}

    public function reset(): void
    {
        $this->resolvedTheme = null;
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
            return $this->resolvedTheme = SiteThemeDto::defaultTheme();
        }

        $cmsPayload = $this->cmsApiService->getSiteTheme();
        if (! is_array($cmsPayload)) {
            return $this->resolvedTheme = SiteThemeDto::defaultTheme();
        }

        $dto = SiteThemeDto::fromCmsArray($cmsPayload, isPreview: false);
        if (! $dto->isWithinSchedule()) {
            return $this->resolvedTheme = SiteThemeDto::defaultTheme();
        }

        return $this->resolvedTheme = $dto;
    }

    public function overrideForPreview(SiteThemeDto $theme): SiteThemeDto
    {
        $this->resolvedTheme = $theme;

        return $this->resolvedTheme;
    }

    public function current(): SiteThemeDto
    {
        return $this->resolvedTheme ?? SiteThemeDto::defaultTheme();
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

                return $normalized === 'default'
                    ? SiteThemeDto::defaultTheme()
                    : SiteThemeDto::fromPreset($normalized, isPreview: false);
            }
        }

        $forcedTheme = config('thematic_ui.force_theme');
        if (is_string($forcedTheme) && trim($forcedTheme) !== '') {
            $normalized = SiteThemeDto::normalizeThemeKey($forcedTheme);

            return $normalized === 'default'
                ? SiteThemeDto::defaultTheme()
                : SiteThemeDto::fromPreset($normalized, isPreview: false);
        }

        return null;
    }
}

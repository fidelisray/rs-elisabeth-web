<?php

declare(strict_types=1);

namespace App\Support;

final class CrmLeadFeature
{
    /**
     * @var list<string>
     */
    public const ALL_SOURCES = [
        'promotion',
        'facility_service',
        'room_facility',
        'general',
    ];

    public static function isEnabled(): bool
    {
        return (bool) config('cms_api.crm_leads.enabled', true)
            && self::enabledSources() !== [];
    }

    /**
     * @return list<string>
     */
    public static function enabledSources(): array
    {
        $configured = config('cms_api.crm_leads.sources', self::ALL_SOURCES);

        if (is_string($configured)) {
            $configured = explode(',', $configured);
        }

        if (! is_array($configured)) {
            return [];
        }

        $normalized = [];

        foreach ($configured as $source) {
            if (! is_string($source)) {
                continue;
            }

            $key = strtolower(trim($source));

            if (in_array($key, self::ALL_SOURCES, true) && ! in_array($key, $normalized, true)) {
                $normalized[] = $key;
            }
        }

        return $normalized;
    }

    public static function isSourceEnabled(string $sourceType): bool
    {
        if (! (bool) config('cms_api.crm_leads.enabled', true)) {
            return false;
        }

        return in_array(strtolower(trim($sourceType)), self::enabledSources(), true);
    }
}

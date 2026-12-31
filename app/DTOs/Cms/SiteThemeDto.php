<?php

declare(strict_types=1);

namespace App\DTOs\Cms;

use Illuminate\Support\Carbon;

class SiteThemeDto
{
    /**
     * @param  array{
     *     badge: array{id: ?string, en: ?string},
     *     title: array{id: ?string, en: ?string},
     *     message: array{id: ?string, en: ?string},
     *     artwork_url: ?string,
     *     artwork_alt: array{id: ?string, en: ?string},
     *     frequency_hours: int
     * }  $greetingModal
     */
    public function __construct(
        public readonly string $themeKey,
        public readonly string $campaignVersion,
        public readonly bool $isActive,
        public readonly ?Carbon $startsAt,
        public readonly ?Carbon $endsAt,
        public readonly bool $snowEnabled,
        public readonly bool $ornamentsEnabled,
        public readonly bool $greetingModalEnabled,
        public readonly array $greetingModal,
        public readonly bool $isPreview = false,
    ) {}

    public static function defaultTheme(): self
    {
        return new self(
            themeKey: 'default',
            campaignVersion: 'default',
            isActive: false,
            startsAt: null,
            endsAt: null,
            snowEnabled: false,
            ornamentsEnabled: false,
            greetingModalEnabled: false,
            greetingModal: self::emptyModalPayload(),
            isPreview: false,
        );
    }

    public static function fromPreset(string $themeKey, bool $isPreview = false): self
    {
        $normalizedKey = self::normalizeThemeKey($themeKey);
        if ($normalizedKey === 'default') {
            return self::defaultTheme();
        }

        /** @var array<string, mixed> $preset */
        $preset = config("thematic_ui.presets.{$normalizedKey}", []);
        $features = is_array($preset['features'] ?? null) ? $preset['features'] : [];
        $modalDefaults = is_array($preset['greeting_modal'] ?? null) ? $preset['greeting_modal'] : [];

        return new self(
            themeKey: $normalizedKey,
            campaignVersion: "{$normalizedKey}-preset",
            isActive: true,
            startsAt: null,
            endsAt: null,
            snowEnabled: (bool) ($features['snow_enabled'] ?? false),
            ornamentsEnabled: (bool) ($features['ornaments_enabled'] ?? false),
            greetingModalEnabled: (bool) ($features['greeting_modal_enabled'] ?? false),
            greetingModal: [
                'badge' => ['id' => null, 'en' => null],
                'title' => ['id' => null, 'en' => null],
                'message' => ['id' => null, 'en' => null],
                'artwork_url' => null,
                'artwork_alt' => ['id' => null, 'en' => null],
                'frequency_hours' => max(1, (int) ($modalDefaults['frequency_hours'] ?? 24)),
            ],
            isPreview: $isPreview,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromCmsArray(array $data, bool $isPreview = false): self
    {
        $normalizedKey = self::normalizeThemeKey((string) ($data['theme_key'] ?? 'default'));
        if ($normalizedKey === 'default') {
            return self::defaultTheme();
        }

        /** @var array<string, mixed> $preset */
        $preset = config("thematic_ui.presets.{$normalizedKey}", []);
        $presetFeatures = is_array($preset['features'] ?? null) ? $preset['features'] : [];
        $presetModal = is_array($preset['greeting_modal'] ?? null) ? $preset['greeting_modal'] : [];

        $features = is_array($data['features'] ?? null) ? $data['features'] : [];
        $modal = is_array($data['greeting_modal'] ?? null) ? $data['greeting_modal'] : [];

        $rawVersion = trim((string) ($data['campaign_version'] ?? ''));
        $campaignVersion = $rawVersion !== ''
            ? preg_replace('/[^a-zA-Z0-9._-]/', '-', $rawVersion) ?: "{$normalizedKey}-v1"
            : "{$normalizedKey}-".((string) ($data['id'] ?? 'v1'));

        $timezone = (string) config('thematic_ui.timezone', 'Asia/Jakarta');

        return new self(
            themeKey: $normalizedKey,
            campaignVersion: $campaignVersion,
            isActive: array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            startsAt: self::parseDate($data['starts_at'] ?? null, $timezone),
            endsAt: self::parseDate($data['ends_at'] ?? null, $timezone),
            snowEnabled: array_key_exists('snow_enabled', $features)
                ? (bool) $features['snow_enabled']
                : (bool) ($presetFeatures['snow_enabled'] ?? false),
            ornamentsEnabled: array_key_exists('ornaments_enabled', $features)
                ? (bool) $features['ornaments_enabled']
                : (bool) ($presetFeatures['ornaments_enabled'] ?? false),
            greetingModalEnabled: array_key_exists('greeting_modal_enabled', $features)
                ? (bool) $features['greeting_modal_enabled']
                : (bool) ($presetFeatures['greeting_modal_enabled'] ?? false),
            greetingModal: [
                'badge' => self::extractLocalizedPair($modal['badge'] ?? null),
                'title' => self::extractLocalizedPair($modal['title'] ?? null),
                'message' => self::extractLocalizedPair($modal['message'] ?? null),
                'artwork_url' => self::sanitizeUrl($modal['artwork_url'] ?? null),
                'artwork_alt' => self::extractLocalizedPair($modal['artwork_alt'] ?? null),
                'frequency_hours' => max(1, min(720, (int) ($modal['frequency_hours'] ?? ($presetModal['frequency_hours'] ?? 24)))),
            ],
            isPreview: $isPreview,
        );
    }

    public function isThematic(): bool
    {
        return $this->themeKey !== 'default';
    }

    public function stylesheetEntry(): ?string
    {
        if (! $this->isThematic()) {
            return null;
        }

        $entry = config("thematic_ui.presets.{$this->themeKey}.stylesheet");

        return is_string($entry) && trim($entry) !== '' ? trim($entry) : null;
    }

    /**
     * Returns localized particle toggle metadata for the active seasonal preset.
     *
     * @return array{
     *     icon: string,
     *     label_pause: string,
     *     label_play: string,
     *     text_pause: string,
     *     text_play: string
     * }
     */
    public function ambientEffect(?string $locale = null): array
    {
        $targetLocale = in_array($locale, ['id', 'en'], true) ? $locale : app()->getLocale();

        /** @var array<string, mixed> $effect */
        $effect = config("thematic_ui.presets.{$this->themeKey}.ambient_effect", []);

        return [
            'icon' => is_string($effect['icon'] ?? null) && trim($effect['icon']) !== ''
                ? trim($effect['icon'])
                : 'fa-regular fa-snowflake',
            'label_pause' => (string) __((string) ($effect['label_pause_key'] ?? 'Jeda efek salju'), [], $targetLocale),
            'label_play' => (string) __((string) ($effect['label_play_key'] ?? 'Aktifkan efek salju'), [], $targetLocale),
            'text_pause' => (string) __((string) ($effect['text_pause_key'] ?? 'Efek Salju'), [], $targetLocale),
            'text_play' => (string) __((string) ($effect['text_play_key'] ?? 'Salju Dijeda'), [], $targetLocale),
        ];
    }

    public function isWithinSchedule(?Carbon $now = null): bool
    {
        if (! $this->isThematic()) {
            return false;
        }

        if ($this->isPreview) {
            return true;
        }

        if (! $this->isActive) {
            return false;
        }

        $timezone = (string) config('thematic_ui.timezone', 'Asia/Jakarta');
        $reference = ($now ?? Carbon::now($timezone))->copy()->setTimezone($timezone);

        if ($this->startsAt !== null && $reference->lt($this->startsAt)) {
            return false;
        }

        if ($this->endsAt !== null && $reference->gt($this->endsAt)) {
            return false;
        }

        return true;
    }

    /**
     * Mengembalikan teks modal terlokalisasi (locale aktif -> fallback id -> fallback kamus lang/*.json).
     *
     * @return array{
     *     badge: string,
     *     title: string,
     *     message: string,
     *     artwork_url: ?string,
     *     artwork_alt: string,
     *     frequency_hours: int
     * }
     */
    public function localizedModal(?string $locale = null): array
    {
        $targetLocale = in_array($locale, ['id', 'en'], true) ? $locale : app()->getLocale();

        /** @var array<string, mixed> $presetModal */
        $presetModal = config("thematic_ui.presets.{$this->themeKey}.greeting_modal", []);

        return [
            'badge' => $this->resolveLocalizedValue(
                $this->greetingModal['badge'],
                $targetLocale,
                (string) ($presetModal['badge_key'] ?? '')
            ),
            'title' => $this->resolveLocalizedValue(
                $this->greetingModal['title'],
                $targetLocale,
                (string) ($presetModal['title_key'] ?? '')
            ),
            'message' => $this->resolveLocalizedValue(
                $this->greetingModal['message'],
                $targetLocale,
                (string) ($presetModal['message_key'] ?? '')
            ),
            'artwork_url' => $this->greetingModal['artwork_url'],
            'artwork_alt' => $this->resolveLocalizedValue(
                $this->greetingModal['artwork_alt'],
                $targetLocale,
                (string) ($presetModal['artwork_alt_key'] ?? '')
            ),
            'frequency_hours' => $this->greetingModal['frequency_hours'],
        ];
    }

    public static function normalizeThemeKey(string $rawKey): string
    {
        $candidate = strtolower(trim($rawKey));
        /** @var array<string, mixed> $presets */
        $presets = config('thematic_ui.presets', []);

        if ($candidate !== '' && array_key_exists($candidate, $presets)) {
            return $candidate;
        }

        return 'default';
    }

    /**
     * @param  array{id: ?string, en: ?string}  $pair
     */
    private function resolveLocalizedValue(array $pair, string $locale, string $translationKey): string
    {
        $primary = $pair[$locale] ?? null;
        if (is_string($primary) && trim($primary) !== '') {
            return trim($primary);
        }

        $fallbackId = $pair['id'] ?? null;
        if (is_string($fallbackId) && trim($fallbackId) !== '') {
            return trim($fallbackId);
        }

        if ($translationKey !== '') {
            return (string) __($translationKey, [], $locale);
        }

        return '';
    }

    /**
     * @return array{id: ?string, en: ?string}
     */
    private static function extractLocalizedPair(mixed $value): array
    {
        if (is_string($value)) {
            $trimmed = trim($value);

            return ['id' => $trimmed !== '' ? $trimmed : null, 'en' => null];
        }

        if (! is_array($value)) {
            return ['id' => null, 'en' => null];
        }

        $id = is_string($value['id'] ?? null) ? trim($value['id']) : '';
        $en = is_string($value['en'] ?? null) ? trim($value['en']) : '';

        return [
            'id' => $id !== '' ? $id : null,
            'en' => $en !== '' ? $en : null,
        ];
    }

    private static function parseDate(mixed $value, string $timezone): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value, $timezone)->setTimezone($timezone);
        } catch (\Throwable) {
            return null;
        }
    }

    private static function sanitizeUrl(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $url = trim($value);
        if ($url === '') {
            return null;
        }

        // Izinkan path relatif internal yang aman (dimulai satu '/' bukan '//')
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (in_array($scheme, ['http', 'https'], true) && filter_var($url, FILTER_VALIDATE_URL) !== false) {
            return $url;
        }

        return null;
    }

    /**
     * @return array{
     *     badge: array{id: ?string, en: ?string},
     *     title: array{id: ?string, en: ?string},
     *     message: array{id: ?string, en: ?string},
     *     artwork_url: ?string,
     *     artwork_alt: array{id: ?string, en: ?string},
     *     frequency_hours: int
     * }
     */
    private static function emptyModalPayload(): array
    {
        return [
            'badge' => ['id' => null, 'en' => null],
            'title' => ['id' => null, 'en' => null],
            'message' => ['id' => null, 'en' => null],
            'artwork_url' => null,
            'artwork_alt' => ['id' => null, 'en' => null],
            'frequency_hours' => 24,
        ];
    }
}

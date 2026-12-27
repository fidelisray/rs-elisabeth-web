<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Alamat kanonis per bahasa untuk mesin pencari: URL polos berbahasa Indonesia dan `?lang=en`
 * berbahasa Inggris. Bahasa dari session tidak dipakai karena crawler tidak menyimpan cookie.
 */
final class LocalizedUrl
{
    public const DEFAULT_LOCALE = 'id';

    public const LOCALES = ['id', 'en'];

    public static function make(string $url, string $locale): string
    {
        if ($locale === self::DEFAULT_LOCALE) {
            return $url;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').'lang='.$locale;
    }

    /**
     * Buang pilihan bahasa dari URL, misalnya agar bahasa yang baru dipilih tidak ditimpa `?lang=` lama.
     */
    public static function withoutLocale(string $url): string
    {
        [$base, $query] = array_pad(explode('?', $url, 2), 2, '');
        parse_str($query, $parameters);
        unset($parameters['lang']);

        return $parameters === [] ? $base : $base.'?'.http_build_query($parameters);
    }

    /**
     * Alamat halaman yang tersedia di semua bahasa dengan path yang sama.
     *
     * @return array<string, string>
     */
    public static function forPage(string $url): array
    {
        $urls = [];
        foreach (self::LOCALES as $locale) {
            $urls[$locale] = self::make($url, $locale);
        }

        return $urls;
    }

    /**
     * Alamat konten CMS, yang slug-nya berbeda per bahasa. Hanya bahasa yang diterjemahkan yang
     * didaftarkan; tanpa data terjemahan, konten dianggap berbahasa Indonesia.
     *
     * @param  ?array<mixed>  $alternateSlugs
     * @return array<string, string>
     */
    public static function forContent(string $routeName, string $slug, ?array $alternateSlugs): array
    {
        $urls = [];
        foreach (self::LOCALES as $locale) {
            $localizedSlug = $alternateSlugs[$locale] ?? null;
            if (is_string($localizedSlug) && trim($localizedSlug) !== '') {
                $urls[$locale] = self::make(route($routeName, ['slug' => trim($localizedSlug)]), $locale);
            }
        }

        return $urls !== [] ? $urls : [self::DEFAULT_LOCALE => route($routeName, ['slug' => $slug])];
    }
}

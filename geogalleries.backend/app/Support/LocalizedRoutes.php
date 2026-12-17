<?php

namespace App\Support;

use App\Models\Language;
use Illuminate\Routing\Route;

/**
 * Public pages have one address per language ("/geo-galleries/uvac", "/geo-galerije/uvac"). Each translated path word
 * is a route parameter ("p_galleries") limited to the words of every language in lang/{locale}/routes.php, so route
 * names stay the same; SetLocale fills the parameters with the current language's words via URL::defaults().
 * A language without a routes.php file (added by an admin) uses the English words.
 */
class LocalizedRoutes
{
    public const KEYS = ['galleries', 'map', 'competitions', 'faq', 'store'];

    public const FALLBACK = 'en';

    /** @var array<string, array<string, string>|null> */
    private static array $words = [];

    /** @return array<string, string>|null the path words of a language, null when it has none of its own */
    public static function words(string $locale): ?array
    {
        if (! array_key_exists($locale, self::$words)) {
            $path = lang_path(basename($locale).'/routes.php');
            self::$words[$locale] = is_file($path) ? require $path : null;
        }

        return self::$words[$locale];
    }

    /** Languages with their own addresses: every language that has a routes.php file. */
    public static function locales(): array
    {
        $locales = array_map(fn (string $dir) => basename(dirname($dir)), glob(lang_path('*/routes.php')) ?: []);
        sort($locales);

        return $locales;
    }

    /** Route parameters that put a URL in this language. */
    public static function parameters(string $locale): array
    {
        $words = self::words($locale) ?? self::words(self::FALLBACK);

        return array_combine(array_map(fn (string $key) => "p_{$key}", self::KEYS), array_map(fn (string $key) => $words[$key], self::KEYS));
    }

    /** where() pattern for one path word: its spelling in every language. */
    public static function pattern(string $key): string
    {
        return implode('|', array_map(fn (string $locale) => preg_quote(self::words($locale)[$key], '/'), self::locales()));
    }

    /** Drops the path words from the parameters handed to the controller (they only choose the language). */
    public static function forgetWords(Route $route): void
    {
        foreach (self::KEYS as $key) {
            $route->forgetParameter("p_{$key}");
        }
    }

    /** The language a matched route's address is in, or null for routes without translated words. */
    public static function localeOf(?Route $route): ?string
    {
        foreach (self::KEYS as $key) {
            $value = $route?->originalParameter("p_{$key}");
            if (is_string($value)) {
                foreach (self::locales() as $locale) {
                    if (self::words($locale)[$key] === $value) {
                        return $locale;
                    }
                }
            }
        }

        return null;
    }

    /** The same page in another language, or null when the route has no translated address. */
    public static function urlFor(Route $route, string $locale): ?string
    {
        if (! $route->getName() || self::localeOf($route) === null) {
            return null;
        }
        $parameters = array_diff_key($route->originalParameters(), array_flip(array_map(fn ($key) => "p_{$key}", self::KEYS)));

        $words = array_intersect_key(self::parameters($locale), array_flip($route->parameterNames()));

        return route($route->getName(), $parameters + $words);
    }
}

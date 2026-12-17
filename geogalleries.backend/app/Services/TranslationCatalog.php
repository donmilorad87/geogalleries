<?php

namespace App\Services;

use App\Models\Translation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Every translatable term of the site and the admin-entered translations.
 * Terms: the JSON strings (lang/sr.json is the complete list, keys = English text) plus the group keys this app uses
 * (status/competition/scene/users from lang/en, auth/passwords/validation from lang/sr). Full keys: "Galleries", "status.draft".
 */
class TranslationCatalog
{
    private const GROUPS_EN = ['status', 'competition', 'scene', 'users', 'order', 'venue'];

    private const GROUPS_FRAMEWORK = ['auth', 'passwords', 'validation'];

    private ?array $terms = null;

    /** @var array<string, array> decoded lang/{locale}.json, read once per request */
    private array $jsonCache = [];

    /** @return array<string, string> full key => English text */
    public function terms(): array
    {
        if ($this->terms !== null) {
            return $this->terms;
        }
        $terms = [];
        foreach (array_keys($this->json('sr')) as $key) {
            $terms[$key] = $key;
        }
        foreach (self::GROUPS_EN as $group) {
            foreach (Arr::dot(require lang_path("en/{$group}.php")) as $key => $text) {
                $terms["{$group}.{$key}"] = $text;
            }
        }
        foreach (self::GROUPS_FRAMEWORK as $group) {
            foreach (array_keys(self::flatten(require lang_path("sr/{$group}.php"))) as $key) {
                $english = trans("{$group}.{$key}", [], 'en');
                $terms["{$group}.{$key}"] = $english === "{$group}.{$key}" ? self::attributeLabel($key) : $english;
            }
        }

        return $this->terms = $terms;
    }

    /** "status.draft" → ['status', 'draft']; JSON keys → ['*', key]. */
    public function split(string $fullKey): array
    {
        $group = strstr($fullKey, '.', true);
        $isGroup = in_array($group, [...self::GROUPS_EN, ...self::GROUPS_FRAMEWORK], true) && ! array_key_exists($fullKey, $this->json('sr'));

        return $isGroup ? [$group, substr($fullKey, strlen($group) + 1)] : ['*', $fullKey];
    }

    /** Admin translation, else the lang file's, else null (the site then falls back to English). */
    public function translationFor(string $locale, string $fullKey): ?string
    {
        [$group, $key] = $this->split($fullKey);
        $fromDb = $this->overrides($locale)[$group][$key] ?? null;
        if ($fromDb !== null && $fromDb !== '') {
            return $fromDb;
        }
        $fromFile = $group === '*' ? ($this->json($locale)[$key] ?? null) : self::flatten($this->groupFile($locale, $group))[$key] ?? null;

        return is_string($fromFile) && $fromFile !== '' ? $fromFile : null;
    }

    /** @return array<string, array<string, string>> group => [key => value] (cached per locale) */
    public function overrides(string $locale): array
    {
        return Cache::rememberForever("translations.{$locale}", function () use ($locale) {
            $grouped = [];
            foreach (DB::table('translations')->where('locale', $locale)->get(['group', 'key', 'value']) as $row) {
                $grouped[$row->group][$row->key] = $row->value;
            }

            return $grouped;
        });
    }

    /** Saves the submitted values (keyed by sha1 of the full key); empty values remove the translation. */
    public function save(string $locale, array $valuesByHash): void
    {
        $byHash = [];
        foreach (array_keys($this->terms()) as $fullKey) {
            $byHash[sha1($fullKey)] = $fullKey;
        }
        DB::transaction(function () use ($locale, $valuesByHash, $byHash) {
            foreach ($valuesByHash as $hash => $value) {
                $fullKey = $byHash[$hash] ?? null;
                if ($fullKey === null) {
                    continue; // unknown term: ignore rather than store arbitrary keys
                }
                $value = trim((string) $value);
                if ($value === '') {
                    Translation::where('locale', $locale)->where('key_hash', $hash)->delete();

                    continue;
                }
                [$group, $key] = $this->split($fullKey);
                Translation::updateOrCreate(['locale' => $locale, 'key_hash' => $hash], ['group' => $group, 'key' => $key, 'value' => $value]);
            }
        });
        Cache::forget("translations.{$locale}");
    }

    /**
     * Dot-flattens a lang group, except validation `attributes`: their names (e.g. "images.*") are literal keys
     * that Laravel looks up as-is, so they stay one level deep: "attributes.images.*".
     */
    public static function flatten(array $lines): array
    {
        $attributes = $lines['attributes'] ?? [];
        unset($lines['attributes']);
        $flat = Arr::dot($lines);
        foreach ($attributes as $name => $label) {
            $flat["attributes.{$name}"] = $label;
        }

        return $flat;
    }

    /** The inverse of flatten() for one entry. */
    public static function setLine(array &$lines, string $key, string $value): void
    {
        if (str_starts_with($key, 'attributes.')) {
            $lines['attributes'][substr($key, strlen('attributes.'))] = $value;

            return;
        }
        Arr::set($lines, $key, $value);
    }

    /** "attributes.facts.*.label" → "facts label" (English fallback for attribute names). */
    private static function attributeLabel(string $key): string
    {
        return trim(str_replace(['attributes.', '.*.', '.*', '_id', '_', '.'], ['', ' ', '', '', ' ', ' '], $key));
    }

    private function json(string $locale): array
    {
        $path = lang_path("{$locale}.json");

        return $this->jsonCache[$locale] ??= is_file($path) ? json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : [];
    }

    private function groupFile(string $locale, string $group): array
    {
        $path = lang_path("{$locale}/{$group}.php");

        return is_file($path) ? require $path : [];
    }
}

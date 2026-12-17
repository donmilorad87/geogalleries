<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

#[Fillable(['code', 'name', 'is_active'])]
class Language extends Model
{
    public const SOURCE = 'en'; // the keys are English; this language is not translated

    private const CACHE_KEY = 'languages.active';

    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::memo()->forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::memo()->forget(self::CACHE_KEY));
    }

    /** @return array<string, string> code => name of the active languages (cached). English when the table is missing. */
    public static function active(): array
    {
        try {
            return Cache::memo()->rememberForever(self::CACHE_KEY, fn () => static::where('is_active', true)
                ->orderByRaw('code = ? desc', [self::SOURCE])->orderBy('code')->pluck('name', 'code')->all());
        } catch (Throwable $e) {
            report($e); // e.g. before the first migration: the site still works in English

            return [self::SOURCE => 'English'];
        }
    }
}

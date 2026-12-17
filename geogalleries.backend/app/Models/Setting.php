<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Site settings edited in the admin portal; every value is cached until it changes (memoised per request). */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public const CURRENCIES = ['EUR', 'RSD', 'USD'];

    /** Listing pricing for restaurants and places to stay; "paid" is prepared, not offered yet. */
    public const LISTING_FREE = 'free';

    public const LISTING_PAID = 'paid';

    public const DEFAULTS = [
        'store_currency' => 'EUR',
        'author_share_percent' => 30,
        'listing_pricing' => self::LISTING_FREE,
    ];

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public static function get(string $key): mixed
    {
        assert(array_key_exists($key, self::DEFAULTS), "Unknown setting {$key}");

        return Cache::memo()->rememberForever("setting.{$key}", fn () => static::find($key)?->value ?? self::DEFAULTS[$key]);
    }

    public static function put(string $key, mixed $value): void
    {
        assert(array_key_exists($key, self::DEFAULTS), "Unknown setting {$key}");
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::memo()->forget("setting.{$key}");
    }
}

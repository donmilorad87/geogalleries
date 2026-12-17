<?php

namespace App\Support;

use Illuminate\Support\Number;

/** Amounts are stored as integer cents (no float rounding); shown in the visitor's language. */
class Money
{
    public static function format(int $cents, string $currency): string
    {
        return (string) Number::currency($cents / 100, in: $currency, locale: app()->getLocale());
    }

    /** 1250 → "12.50": the plain amount payment providers expect. */
    public static function decimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** "12.50" → 1250; the admin forms take prices as decimal text. */
    public static function toCents(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
}

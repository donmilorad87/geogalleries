<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['locale', 'question', 'answer', 'position'])]
class Faq extends Model
{
    /** The entries for a language in display order; English when that language has none yet. */
    public static function forLocale(string $locale): Collection
    {
        $entries = static::where('locale', $locale)->ordered()->get();

        return $entries->isEmpty() && $locale !== Language::SOURCE ? static::where('locale', Language::SOURCE)->ordered()->get() : $entries;
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }
}

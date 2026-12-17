<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/** A store item: one photo, or several sold together as a bundle. */
#[Fillable(['title', 'description', 'price_cents', 'author_share_percent', 'active'])]
class Product extends Model
{
    protected function casts(): array
    {
        return ['active' => 'boolean', 'price_cents' => 'integer', 'author_share_percent' => 'integer'];
    }

    protected static function booted(): void
    {
        // Same scheme as galleries: title + id is unique without a lookup loop and survives title changes.
        static::creating(fn (Product $product) => $product->slug ??= (string) Str::uuid());
        static::created(function (Product $product) {
            $base = Str::limit(Str::slug($product->title), 180, '') ?: 'photo';
            $product->forceFill(['slug' => "{$base}-{$product->id}"])->saveQuietly();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function photos(): BelongsToMany
    {
        return $this->belongsToMany(StorePhoto::class)->withPivot('position')->orderByPivot('position');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true)->whereHas('photos');
    }

    /** Same rule as scopeActive, for one product. */
    public function isForSale(): bool
    {
        return $this->active && $this->photos()->exists();
    }

    public function isBundle(): bool
    {
        return $this->photos->count() > 1;
    }

    public function price(): string
    {
        return Money::format($this->price_cents, Setting::get('store_currency'));
    }
}

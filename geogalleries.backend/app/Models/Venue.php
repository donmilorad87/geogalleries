<?php

namespace App\Models;

use Database\Factories\VenueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** A restaurant or place to stay, linked to galleries ("I ate here, I slept there"); reviewed like galleries. */
#[Fillable(['type', 'name', 'description', 'address', 'latitude', 'longitude', 'phone', 'website', 'status', 'paid_until'])]
class Venue extends Model
{
    /** @use HasFactory<VenueFactory> */
    use HasFactory;

    public const TYPES = ['restaurant', 'hotel', 'motel', 'lodge'];

    public const STATUSES = [GeoGallery::STATUS_PENDING, GeoGallery::STATUS_PUBLISHED, GeoGallery::STATUS_REJECTED];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float', 'paid_until' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Venue $venue) => DB::afterCommit(function () use ($venue) {
            Storage::disk('public')->deleteDirectory($venue->storageDirectory());
            Storage::disk('local')->deleteDirectory($venue->storageDirectory());
        }));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function galleries(): BelongsToMany
    {
        return $this->belongsToMany(GeoGallery::class);
    }

    /**
     * Shown on the site: published, owner not blocked, and — once listings are paid (Setting listing_pricing) — paid
     * up to a future date.
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', GeoGallery::STATUS_PUBLISHED)
            ->whereHas('user', fn (Builder $user) => $user->whereNull('blocked_at'))
            ->when(Setting::get('listing_pricing') === Setting::LISTING_PAID, fn (Builder $paid) => $paid->where('paid_until', '>', now()));
    }

    public function storageDirectory(): string
    {
        return "venues/{$this->id}";
    }

    public function thumbUrl(): ?string
    {
        return $this->thumb_path ? Storage::disk('public')->url($this->thumb_path) : null;
    }

    /** Owner edits go back to review; admins publish directly (same rule as galleries). */
    public function statusAfterEditBy(User $user): string
    {
        return $user->is_site ? GeoGallery::STATUS_PUBLISHED : GeoGallery::STATUS_PENDING;
    }

    public function toViewerArray(): array
    {
        return [
            'type' => $this->type,
            'typeLabel' => __('venue.'.$this->type),
            'name' => $this->name,
            'description' => $this->description,
            'address' => $this->address,
            'lat' => $this->latitude,
            'lng' => $this->longitude,
            'phone' => $this->phone,
            'website' => $this->website,
            'thumb' => $this->thumbUrl(),
        ];
    }
}

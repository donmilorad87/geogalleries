<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** A licensed photo copied into the store (App\Services\StorePhotoImporter). */
#[Fillable(['place_image_id', 'author_id', 'author_name', 'title', 'original_path', 'preview_path', 'thumb_path', 'width', 'height'])]
class StorePhoto extends Model
{
    public const DIRECTORY = 'store';

    protected static function booted(): void
    {
        static::deleted(fn (StorePhoto $photo) => DB::afterCommit(function () use ($photo) {
            Storage::disk('local')->delete($photo->original_path);
            Storage::disk('public')->delete([$photo->preview_path, $photo->thumb_path]);
        }));
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function placeImage(): BelongsTo
    {
        return $this->belongsTo(PlaceImage::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function previewUrl(): string
    {
        return Storage::disk('public')->url($this->preview_path);
    }

    public function thumbUrl(): string
    {
        return Storage::disk('public')->url($this->thumb_path);
    }
}

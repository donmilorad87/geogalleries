<?php

namespace App\Models;

use Database\Factories\PlaceImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Fillable(['path', 'thumb_path', 'original_path', 'width', 'height', 'position', 'credit'])]
class PlaceImage extends Model
{
    /** @use HasFactory<PlaceImageFactory> */
    use HasFactory;

    protected $touches = ['place'];

    protected function casts(): array
    {
        return ['credit' => 'array'];
    }

    protected static function booted(): void
    {
        // After commit (immediately outside a transaction): a rolled-back delete keeps its files.
        static::deleted(fn (PlaceImage $image) => DB::afterCommit(
            function () use ($image) {
                Storage::disk('public')->delete([$image->path, $image->thumb_path]);
                if ($image->original_path) {
                    Storage::disk('local')->delete($image->original_path);
                }
            }));
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    public function storePhoto(): HasOne
    {
        return $this->hasOne(StorePhoto::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    public function thumbUrl(): string
    {
        return Storage::disk('public')->url($this->thumb_path);
    }
}

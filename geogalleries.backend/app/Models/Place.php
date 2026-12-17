<?php

namespace App\Models;

use Database\Factories\PlaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'latitude', 'longitude', 'altitude', 'facts', 'position'])]
class Place extends Model
{
    /** @use HasFactory<PlaceFactory> */
    use HasFactory;

    /** Any change bumps the gallery's updated_at: the admin approve form detects edits made during review. */
    protected $touches = ['gallery'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'altitude' => 'float',
            'facts' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Database cascades remove the rows; the files must be removed here.
        static::deleting(fn (Place $place) => $place->images->each->delete());
    }

    public function gallery(): BelongsTo
    {
        return $this->belongsTo(GeoGallery::class, 'geo_gallery_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PlaceImage::class)->orderBy('position')->orderBy('id');
    }
}

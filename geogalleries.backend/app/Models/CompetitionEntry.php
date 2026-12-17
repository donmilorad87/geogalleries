<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['geo_gallery_id', 'license_accepted_at', 'license_version'])]
class CompetitionEntry extends Model
{
    /** Bump when resources/views/competitions/license.blade.php changes in substance. */
    public const LICENSE_VERSION = 1;

    protected function casts(): array
    {
        return ['license_accepted_at' => 'datetime'];
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function gallery(): BelongsTo
    {
        return $this->belongsTo(GeoGallery::class, 'geo_gallery_id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }
}

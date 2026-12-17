<?php

namespace App\Models;

use Database\Factories\CompetitionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'description', 'starts_at', 'ends_at'])]
class Competition extends Model
{
    /** @use HasFactory<CompetitionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CompetitionEntry::class);
    }

    public function isOpen(): bool
    {
        return now()->between($this->starts_at, $this->ends_at);
    }

    public function isClosed(): bool
    {
        return now()->greaterThan($this->ends_at);
    }

    /** 'upcoming' | 'open' | 'closed' — also the translation key suffix in the views. */
    public function state(): string
    {
        return $this->isClosed() ? 'closed' : ($this->isOpen() ? 'open' : 'upcoming');
    }
}

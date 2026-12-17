<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A payment gateway's admin settings; credentials are encrypted at rest with APP_KEY and never serialised. */
#[Fillable(['code', 'enabled', 'test_mode', 'credentials'])]
#[Hidden(['credentials'])]
class PaymentGateway extends Model
{
    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'test_mode' => 'boolean', 'credentials' => 'encrypted:array'];
    }

    public function scopeEnabled(Builder $query): void
    {
        $query->where('enabled', true);
    }

    public function credential(string $key): string
    {
        return (string) ($this->credentials[$key] ?? '');
    }
}

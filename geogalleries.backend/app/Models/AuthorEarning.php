<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An author's share of one paid order; the admin pays it out by hand and marks it. */
#[Fillable(['author_id', 'author_name', 'amount_cents', 'currency', 'paid_out_at'])]
class AuthorEarning extends Model
{
    protected function casts(): array
    {
        return ['paid_out_at' => 'datetime', 'amount_cents' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function amount(): string
    {
        return Money::format($this->amount_cents, $this->currency);
    }
}

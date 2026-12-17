<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One product of an order, as it was at checkout (title, price, author share, photos). */
#[Fillable(['product_id', 'title', 'price_cents', 'author_share_percent', 'store_photo_ids'])]
class OrderItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['price_cents' => 'integer', 'author_share_percent' => 'integer', 'store_photo_ids' => 'array'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}

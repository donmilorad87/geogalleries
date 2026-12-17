<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** A purchase of one or more products (items; product_title names them all); paid by one gateway (App\Payments). */
#[Fillable(['user_id', 'product_title', 'amount_cents', 'currency', 'gateway', 'gateway_reference', 'status', 'paid_at', 'refunded_at'])]
class Order extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REFUNDED = 'refunded';

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'refunded_at' => 'datetime', 'amount_cents' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Order $order) => $order->uuid ??= (string) Str::uuid());
    }

    /** Public addresses (gateway return URLs) use the unguessable uuid, never the sequential id. */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function photos(): BelongsToMany
    {
        return $this->belongsToMany(StorePhoto::class);
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(AuthorEarning::class);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function amount(): string
    {
        return Money::format($this->amount_cents, $this->currency);
    }
}

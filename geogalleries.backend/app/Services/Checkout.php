<?php

namespace App\Services;

use App\Models\AuthorEarning;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StorePhoto;
use App\Models\User;
use App\Support\AuthorShares;
use Illuminate\Support\Facades\DB;

/** Orders: a snapshot of the product at checkout, then paid exactly once (with the authors' earnings). */
class Checkout
{
    public function createOrder(User $buyer, Product $product, string $gateway): Order
    {
        $product->loadMissing('photos');
        assert($product->photos->isNotEmpty(), 'Only products with photos are sold.');

        return DB::transaction(function () use ($buyer, $product, $gateway) {
            $order = Order::create([
                'user_id' => $buyer->id,
                'product_id' => $product->id,
                'product_title' => $product->title,
                'amount_cents' => $product->price_cents,
                'currency' => Setting::get('store_currency'),
                'author_share_percent' => $product->author_share_percent,
                'gateway' => $gateway,
                'status' => Order::STATUS_PENDING,
            ]);
            $order->photos()->attach($product->photos->pluck('id'));

            return $order;
        });
    }

    /**
     * Idempotent: the return page and the webhook may both confirm the same payment, possibly at the same time;
     * the row lock lets only the first one record it.
     */
    public function markPaid(Order $order, string $reference): void
    {
        DB::transaction(function () use ($order, $reference) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->isPaid()) {
                return;
            }
            $locked->update(['status' => Order::STATUS_PAID, 'paid_at' => now(), 'gateway_reference' => $reference]);
            $this->recordEarnings($locked);
        });
        $order->refresh();
    }

    private function recordEarnings(Order $order): void
    {
        $photos = $order->photos()->orderBy('store_photos.id')->get(['store_photos.id', 'author_id', 'author_name']);
        $names = $photos->pluck('author_name', 'author_id');
        $shares = AuthorShares::split($order->amount_cents, $order->author_share_percent, $photos->map(fn (StorePhoto $photo) => $photo->author_id)->all());
        foreach ($shares as $authorId => $cents) {
            $order->earnings()->save(new AuthorEarning([
                'author_id' => $authorId, 'author_name' => $names[$authorId], 'amount_cents' => $cents, 'currency' => $order->currency,
            ]));
        }
    }
}

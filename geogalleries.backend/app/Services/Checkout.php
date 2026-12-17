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
use Illuminate\Support\Str;
use RuntimeException;

/** Orders: a snapshot of the products at checkout, then paid exactly once (with the authors' earnings), maybe refunded. */
class Checkout
{
    /** @param  list<Product>  $products */
    public function createOrder(User $buyer, array $products, string $gateway): Order
    {
        assert($products !== [], 'An order has at least one product.');
        $products = collect($products)->each->loadMissing('photos');
        assert($products->every(fn (Product $product) => $product->photos->isNotEmpty()), 'Only products with photos are sold.');

        return DB::transaction(function () use ($buyer, $products, $gateway) {
            $order = Order::create([
                'user_id' => $buyer->id,
                'product_title' => Str::limit($products->pluck('title')->join(', '), 157),
                'amount_cents' => $products->sum('price_cents'),
                'currency' => Setting::get('store_currency'),
                'gateway' => $gateway,
                'status' => Order::STATUS_PENDING,
            ]);
            foreach ($products as $product) {
                $order->items()->create([
                    'product_id' => $product->id, 'title' => $product->title, 'price_cents' => $product->price_cents,
                    'author_share_percent' => $product->author_share_percent, 'store_photo_ids' => $product->photos->pluck('id')->all(),
                ]);
            }
            $order->photos()->attach($products->flatMap(fn (Product $product) => $product->photos->pluck('id'))->unique()->values());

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
            if ($locked->isPaid() || $locked->status === Order::STATUS_REFUNDED) {
                return; // never recorded twice, and a late webhook never reopens a refunded order
            }
            $locked->update(['status' => Order::STATUS_PAID, 'paid_at' => now(), 'gateway_reference' => $reference]);
            $this->recordEarnings($locked);
        });
        $order->refresh();
    }

    /**
     * A pending order that did not go through (failed or cancelled). One conditional UPDATE, so a payment confirmed
     * meanwhile by the webhook or another tab is never overwritten by a request that loaded the order earlier.
     */
    public function markUnpaid(Order $order, string $status): void
    {
        assert(in_array($status, [Order::STATUS_FAILED, Order::STATUS_CANCELLED], true));
        Order::whereKey($order->id)->where('status', Order::STATUS_PENDING)->update(['status' => $status]);
        $order->refresh();
    }

    /** After the money went back (provider API or bank portal): downloads stop, author shares not yet paid out go. */
    public function markRefunded(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isPaid()) {
                throw new RuntimeException("Order {$locked->uuid} is not paid, so it cannot be refunded.");
            }
            $locked->update(['status' => Order::STATUS_REFUNDED, 'refunded_at' => now()]);
            $locked->earnings()->whereNull('paid_out_at')->delete();
        });
        $order->refresh();
    }

    /** Each item pays its own share percent, split over its own photos; one earning row per author. */
    private function recordEarnings(Order $order): void
    {
        $items = $order->items()->orderBy('id')->get();
        $photos = StorePhoto::whereIn('id', $items->flatMap(fn ($item) => $item->store_photo_ids))->get(['id', 'author_id', 'author_name'])->keyBy('id');
        $totals = [];
        foreach ($items as $item) {
            $authors = array_map(fn (int $id) => $photos[$id]->author_id, $item->store_photo_ids);
            foreach (AuthorShares::split($item->price_cents, $item->author_share_percent, $authors) as $authorId => $cents) {
                $totals[$authorId] = ($totals[$authorId] ?? 0) + $cents;
            }
        }
        $names = $photos->pluck('author_name', 'author_id');
        foreach ($totals as $authorId => $cents) {
            $order->earnings()->save(new AuthorEarning([
                'author_id' => $authorId, 'author_name' => $names[$authorId], 'amount_cents' => $cents, 'currency' => $order->currency,
            ]));
        }
    }
}

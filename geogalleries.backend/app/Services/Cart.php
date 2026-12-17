<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

/** The visitor's cart: product ids in the session (no account needed until checkout). Each product at most once. */
class Cart
{
    private const KEY = 'cart';

    public const MAX_ITEMS = 50;

    /** @return list<int> */
    public function ids(): array
    {
        return array_values(array_filter((array) session(self::KEY, []), 'is_int'));
    }

    public function count(): int
    {
        return count($this->ids());
    }

    public function add(Product $product): void
    {
        $ids = $this->ids();
        if (! in_array($product->id, $ids, true) && count($ids) < self::MAX_ITEMS) {
            session([self::KEY => [...$ids, $product->id]]);
        }
    }

    /** @param  iterable<int|null>  $productIds */
    public function remove(iterable $productIds): void
    {
        $remove = collect($productIds)->filter()->all();
        session([self::KEY => array_values(array_diff($this->ids(), $remove))]);
    }

    /** Products still for sale, in the order they were added (ones taken off sale meanwhile drop out). */
    public function products(): Collection
    {
        $ids = $this->ids();

        return Product::active()->whereIn('id', $ids)->with('photos')->get()
            ->sortBy(fn (Product $product) => array_search($product->id, $ids, true))->values();
    }
}

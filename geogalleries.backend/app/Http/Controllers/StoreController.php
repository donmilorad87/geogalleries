<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Payments\Payments;
use Illuminate\View\View;

/** Public photo store: single photos and bundles the admin put on sale. */
class StoreController extends Controller
{
    public const PER_PAGE = 24;

    public function index(): View
    {
        return view('store.index', [
            'products' => Product::active()->with('photos')->latest()->latest('id')->paginate(self::PER_PAGE),
        ]);
    }

    public function show(Product $product, Payments $payments): View
    {
        abort_unless($product->active && $product->photos()->exists(), 404);

        return view('store.show', [
            'product' => $product->load('photos'),
            'gateways' => $payments->available(Setting::get('store_currency'))
                ->map(fn ($settings, string $code) => $payments->gateway($code)->label()),
        ]);
    }
}

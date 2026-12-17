<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Payments\Payments;
use App\Services\Cart;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** The cart page; paying it is CheckoutController::cart. */
class CartController extends Controller
{
    public function __construct(private readonly Cart $cart) {}

    public function index(Payments $payments): View
    {
        $products = $this->cart->products();
        $currency = Setting::get('store_currency');

        return view('store.cart', [
            'products' => $products,
            'total' => Money::format((int) $products->sum('price_cents'), $currency),
            'gateways' => $payments->labels($currency),
        ]);
    }

    public function store(Product $product): RedirectResponse
    {
        abort_unless($product->active && $product->photos()->exists(), 404);
        $this->cart->add($product);

        return redirect()->route('cart.index')->with('status', __('Added to the cart.'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->cart->remove([$product->id]);

        return redirect()->route('cart.index');
    }
}

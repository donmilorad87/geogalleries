<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\Setting;
use App\Payments\PaymentPending;
use App\Payments\Payments;
use App\Services\Cart;
use App\Services\Checkout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Buying a product ("buy now") or the whole cart: order → gateway → back here, where the payment is checked with the gateway itself. */
class CheckoutController extends Controller
{
    public function __construct(private readonly Payments $payments, private readonly Checkout $checkout, private readonly Cart $cart) {}

    public function store(Request $request, Product $product): Response
    {
        abort_unless($product->isForSale(), 404);

        return $this->pay($request, [$product]);
    }

    public function cart(Request $request): Response
    {
        $products = $this->cart->products();
        if ($products->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['gateway' => __('Your cart is empty.')]);
        }

        return $this->pay($request, $products->all());
    }

    /** @param  list<Product>  $products */
    private function pay(Request $request, array $products): Response
    {
        $available = $this->payments->available(Setting::get('store_currency'));
        $code = $request->validate(['gateway' => ['required', 'string', Rule::in($available->keys())]])['gateway'];

        $order = $this->checkout->createOrder($request->user(), $products, $code);
        try {
            return $this->payments->gateway($code)->start($order, $available[$code]);
        } catch (Throwable $e) {
            Log::error('Payment could not start', ['order' => $order->uuid, 'gateway' => $code, 'error' => $e->getMessage()]);
            $this->checkout->markUnpaid($order, Order::STATUS_FAILED);

            return back()->withErrors(['gateway' => __('The payment could not be started. Please try again or choose another payment method.')]);
        }
    }

    /** The buyer is back from the gateway (Stripe, PayPal). */
    public function complete(Request $request, Order $order, string $gateway): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id && $order->gateway === $gateway, 404);
        if (! $order->isPaid()) {
            $this->confirm($request, $order);
        }

        return $this->finish($order);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $this->checkout->markUnpaid($order, Order::STATUS_CANCELLED);

        return redirect()->route('purchases.index')->with('status', __('The payment was cancelled.'));
    }

    /**
     * The bank posts the result here (cross-site POST: no session cookie, no CSRF token). Trust comes from the store
     * key signature only; then the buyer's browser is sent on to their purchases.
     */
    public function nestpay(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->gateway === 'nestpay', 404);
        if (! $order->isPaid()) {
            $this->confirm($request, $order);
        }

        return $this->finish($order);
    }

    private function confirm(Request $request, Order $order): void
    {
        $settings = PaymentGateway::where('code', $order->gateway)->firstOrFail();
        try {
            $reference = $this->payments->gateway($order->gateway)->confirm($request, $order, $settings);
        } catch (PaymentPending) {
            return; // stays pending; the provider's webhook pays it
        } catch (Throwable $e) {
            Log::error('Payment could not be confirmed', ['order' => $order->uuid, 'gateway' => $order->gateway, 'error' => $e->getMessage()]);
            $reference = null;
        }
        if ($reference !== null) {
            $this->checkout->markPaid($order, $reference);
        } else {
            $this->checkout->markUnpaid($order, Order::STATUS_FAILED);
        }
    }

    private function finish(Order $order): RedirectResponse
    {
        if ($order->isPaid()) {
            // shortcut: the bank's cross-site POST (NestPay) carries no session cookie, so there the bought products stay
            // in the cart until removed; fine while carts are small, revisit if buyers report it.
            $this->cart->remove($order->items()->pluck('product_id'));
        }

        return match ($order->status) {
            Order::STATUS_PAID => redirect()->route('purchases.index')->with('status', __('Thank you! Your photos are ready to download.')),
            Order::STATUS_PENDING => redirect()->route('purchases.index')->with('status', __('Your payment is being processed. Your photos appear here as soon as the bank confirms it.')),
            default => redirect()->route('purchases.index')->withErrors(['payment' => __('The payment did not go through. You have not been charged.')]),
        };
    }
}

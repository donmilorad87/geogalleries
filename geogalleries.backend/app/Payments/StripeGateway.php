<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\PaymentGateway;
use Illuminate\Http\Request;
use Laravel\Cashier\Cashier;
use Symfony\Component\HttpFoundation\Response;

/** Stripe Checkout through Laravel Cashier (one-off charge); paid when the session says so (return page or webhook). */
class StripeGateway implements Gateway
{
    public function code(): string
    {
        return 'stripe';
    }

    public function label(): string
    {
        return 'Stripe';
    }

    public function fields(): array
    {
        return [
            'publishable_key' => ['label' => 'Publishable key', 'secret' => false],
            'secret_key' => ['label' => 'Secret key', 'secret' => true],
            'webhook_secret' => ['label' => 'Webhook signing secret', 'secret' => true],
        ];
    }

    public function supports(string $currency): bool
    {
        return in_array($currency, ['EUR', 'RSD', 'USD'], true);
    }

    public function start(Order $order, PaymentGateway $settings): Response
    {
        self::configure($settings, $order->currency);
        $checkout = $order->user->checkoutCharge($order->amount_cents, $order->product_title, 1, [
            'success_url' => route('payments.return', [$order, 'stripe']).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('payments.cancel', $order),
            'client_reference_id' => $order->uuid,
            'metadata' => ['order' => $order->uuid],
        ]);
        $order->update(['gateway_reference' => $checkout->id]);

        return $checkout->redirect();
    }

    public function confirm(Request $request, Order $order, PaymentGateway $settings): ?string
    {
        // Only the session started for this order: a session id from another order or another shop never counts.
        $sessionId = (string) $request->query('session_id');
        if ($sessionId === '' || $sessionId !== $order->gateway_reference) {
            return null;
        }
        self::configure($settings, $order->currency);
        $session = Cashier::stripe()->checkout->sessions->retrieve($sessionId);
        if ($session->status === 'complete' && $session->payment_status === 'unpaid') {
            throw new PaymentPending("Stripe session {$sessionId} is complete, the payment is still on its way.");
        }

        return self::isPaid($session->toArray(), $order) ? $sessionId : null;
    }

    /** The order's reference is its Checkout session; the refund goes to that session's payment. */
    public function refund(Order $order, PaymentGateway $settings): bool
    {
        self::configure($settings, $order->currency);
        $session = Cashier::stripe()->checkout->sessions->retrieve((string) $order->gateway_reference);
        Cashier::stripe()->refunds->create(['payment_intent' => $session->payment_intent], ['idempotency_key' => "refund-{$order->uuid}"]);

        return true;
    }

    /** A completed Checkout session (from the API or a signed webhook) pays exactly this order. */
    public static function isPaid(array $session, Order $order): bool
    {
        return ($session['payment_status'] ?? null) === 'paid'
            && ($session['client_reference_id'] ?? null) === $order->uuid
            && (int) ($session['amount_total'] ?? -1) === $order->amount_cents
            && strtoupper((string) ($session['currency'] ?? '')) === $order->currency;
    }

    /** Cashier reads its keys from config: they come from the admin settings instead of .env. */
    public static function configure(PaymentGateway $settings, string $currency): void
    {
        config([
            'cashier.key' => $settings->credential('publishable_key'),
            'cashier.secret' => $settings->credential('secret_key'),
            'cashier.currency' => strtolower($currency),
        ]);
    }
}

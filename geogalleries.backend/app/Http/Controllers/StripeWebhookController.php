<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentGateway;
use App\Payments\StripeGateway;
use App\Services\Checkout;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

/**
 * Stripe → us: checkout.session.completed (or async_payment_succeeded) pays the order even when the buyer never comes back to the return page.
 * Always signature-checked (Cashier's own webhook skips the check when no secret is configured, so it is off).
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, Checkout $checkout): Response
    {
        $secret = PaymentGateway::where('code', 'stripe')->first()?->credential('webhook_secret') ?? '';
        abort_if($secret === '', 404);
        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $secret);
        } catch (SignatureVerificationException|UnexpectedValueException $e) {
            Log::warning('Rejected a Stripe webhook', ['error' => $e->getMessage()]);

            return response('Invalid signature', 400);
        }

        // Card payments are paid on "completed"; delayed methods (bank debits) only on "async_payment_succeeded".
        if (in_array($event->type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            $session = $event->data->object->toArray();
            $order = Order::where('uuid', $session['client_reference_id'] ?? '')->where('gateway', 'stripe')->first();
            if ($order && StripeGateway::isPaid($session, $order)) {
                $checkout->markPaid($order, (string) $session['id']);
            }
        }

        return response('OK');
    }
}

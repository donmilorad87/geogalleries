<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\PaymentGateway;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/** PayPal Orders v2 (REST, no SDK): create → buyer approves at PayPal → capture on return. */
class PayPalGateway implements Gateway
{
    public function code(): string
    {
        return 'paypal';
    }

    public function label(): string
    {
        return 'PayPal';
    }

    public function fields(): array
    {
        return [
            'client_id' => ['label' => 'Client ID', 'secret' => false],
            'client_secret' => ['label' => 'Client secret', 'secret' => true],
        ];
    }

    /** PayPal does not take RSD. */
    public function supports(string $currency): bool
    {
        return in_array($currency, ['EUR', 'USD'], true);
    }

    public function start(Order $order, PaymentGateway $settings): Response
    {
        $response = $this->api($settings)->post('/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'custom_id' => $order->uuid,
                'description' => mb_substr($order->product_title, 0, 127),
                'amount' => ['currency_code' => $order->currency, 'value' => self::decimal($order->amount_cents)],
            ]],
            'payment_source' => ['paypal' => ['experience_context' => [
                'return_url' => route('payments.return', [$order, 'paypal']),
                'cancel_url' => route('payments.cancel', $order),
                'user_action' => 'PAY_NOW',
            ]]],
        ])->throw()->json();

        $approve = collect($response['links'] ?? [])->first(fn (array $link) => in_array($link['rel'] ?? '', ['payer-action', 'approve'], true));
        abort_if($approve === null, 502, 'PayPal returned no approval link.');
        $order->update(['gateway_reference' => $response['id']]);

        return redirect()->away($approve['href']);
    }

    public function confirm(Request $request, Order $order, PaymentGateway $settings): ?string
    {
        // PayPal returns ?token={its order id}: only the PayPal order created for this order is captured.
        if ((string) $request->query('token') !== (string) $order->gateway_reference) {
            return null;
        }
        $response = $this->api($settings)->post("/v2/checkout/orders/{$order->gateway_reference}/capture", (object) []);
        if ($response->failed()) {
            Log::warning('PayPal capture failed', ['order' => $order->uuid, 'status' => $response->status(), 'body' => $response->json()]);

            return null;
        }
        $capture = $response->json('purchase_units.0.payments.captures.0') ?? [];
        $paid = $response->json('status') === 'COMPLETED'
            && ($capture['status'] ?? null) === 'COMPLETED'
            && ($capture['amount']['currency_code'] ?? null) === $order->currency
            && ($capture['amount']['value'] ?? null) === self::decimal($order->amount_cents);

        if (! $paid && ($capture['status'] ?? null) === 'COMPLETED') {
            Log::error('PayPal captured money that does not match the order: refund it by hand', [
                'order' => $order->uuid, 'capture' => $capture['id'] ?? null, 'amount' => $capture['amount'] ?? null,
            ]);
        }

        return $paid ? (string) $capture['id'] : null;
    }

    /** The order's reference is the capture id; an empty body refunds the full amount. */
    public function refund(Order $order, PaymentGateway $settings): bool
    {
        $this->api($settings)->withHeaders(['PayPal-Request-Id' => "refund-{$order->uuid}"])
            ->post("/v2/payments/captures/{$order->gateway_reference}/refund", (object) [])->throw();

        return true;
    }

    private function api(PaymentGateway $settings): PendingRequest
    {
        $base = $settings->test_mode ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
        $token = Http::asForm()->withBasicAuth($settings->credential('client_id'), $settings->credential('client_secret'))
            ->timeout(20)->post("{$base}/v1/oauth2/token", ['grant_type' => 'client_credentials'])->throw()->json('access_token');

        return Http::baseUrl($base)->withToken((string) $token)->acceptJson()->asJson()->timeout(20);
    }

    public static function decimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}

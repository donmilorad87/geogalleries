<?php

namespace Tests\Feature\Web;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Payments\NestPayGateway;
use App\Services\Checkout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Stripe\ApiRequestor;
use Tests\Support\CreatesStoreProducts;
use Tests\Support\FakeStripeClient;
use Tests\TestCase;

/** Each gateway end to end: start → provider → confirmed only by the provider itself (or its signature). */
class PaymentGatewaysTest extends TestCase
{
    use CreatesStoreProducts, RefreshDatabase;

    private User $buyer;

    private User $author;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buyer = User::factory()->create();
        $this->author = User::factory()->create();
        $this->product = $this->product([$this->storePhoto($this->author)], priceCents: 1250, sharePercent: 40);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);
        parent::tearDown();
    }

    private function buy(string $gateway)
    {
        return $this->actingAs($this->buyer)->post(route('store.checkout', $this->product), ['gateway' => $gateway]);
    }

    /** Return page, cancel link and webhook can race: one that loaded the order while pending must not undo a payment. */
    public function test_a_late_failure_or_cancel_never_overwrites_a_paid_order(): void
    {
        $checkout = app(Checkout::class);
        $order = $checkout->createOrder($this->buyer, [$this->product], 'paypal');
        $stale = Order::findOrFail($order->id); // loaded by a second request while still pending

        $checkout->markPaid($order, 'CAP-1');
        $checkout->markUnpaid($stale, Order::STATUS_FAILED);
        $checkout->markUnpaid($stale, Order::STATUS_CANCELLED);

        $this->assertTrue($order->fresh()->isPaid());
        $this->assertTrue($stale->isPaid());
    }

    public function test_a_pending_order_is_marked_failed_or_cancelled(): void
    {
        $checkout = app(Checkout::class);
        $order = $checkout->createOrder($this->buyer, [$this->product], 'paypal');

        $checkout->markUnpaid($order, Order::STATUS_CANCELLED);
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
    }

    // PayPal

    private function fakePayPal(string $captureValue = '12.50'): void
    {
        $this->enableGateway('paypal', ['client_id' => 'id', 'client_secret' => 'secret']);
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            'api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response(['id' => 'PP-1', 'links' => [['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=PP-1']]]),
            'api-m.sandbox.paypal.com/v2/checkout/orders/PP-1/capture' => Http::response(['status' => 'COMPLETED', 'purchase_units' => [['payments' => ['captures' => [
                ['id' => 'CAP-1', 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'EUR', 'value' => $captureValue]],
            ]]]]]),
        ]);
    }

    public function test_paypal_order_is_paid_after_a_full_capture(): void
    {
        $this->fakePayPal();
        $this->buy('paypal')->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=PP-1');
        $order = Order::firstOrFail();
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v2/checkout/orders')
            && $request['purchase_units'][0]['amount'] === ['currency_code' => 'EUR', 'value' => '12.50']);

        $this->actingAs($this->buyer)->get(route('payments.return', [$order, 'paypal']).'?token=PP-1')->assertRedirect(route('purchases.index'));

        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertSame('CAP-1', $order->gateway_reference);
        $this->assertSame(500, $order->earnings()->sole()->amount_cents); // 40% of 12.50
    }

    public function test_paypal_capture_of_a_different_amount_or_token_does_not_pay(): void
    {
        $this->fakePayPal(captureValue: '0.01');
        $this->buy('paypal');
        $order = Order::firstOrFail();

        $this->actingAs($this->buyer)->get(route('payments.return', [$order, 'paypal']).'?token=OTHER');
        $this->assertSame(Order::STATUS_FAILED, $order->fresh()->status);
        $order->update(['status' => Order::STATUS_PENDING]);
        Log::spy();
        $this->actingAs($this->buyer)->get(route('payments.return', [$order, 'paypal']).'?token=PP-1');
        $this->assertFalse($order->fresh()->isPaid());
        $this->assertDatabaseCount('author_earnings', 0);
        // Money was taken but does not match: never silent, the admin must refund it by hand.
        Log::shouldHaveReceived('error')->withArgs(fn ($message, $context) => str_contains($message, 'does not match') && $context['capture'] === 'CAP-1');
    }

    public function test_paypal_is_not_offered_for_rsd(): void
    {
        Setting::put('store_currency', 'RSD');
        $this->fakePayPal();
        $this->buy('paypal')->assertSessionHasErrors('gateway');
    }

    // Stripe (Laravel Cashier)

    private function fakeStripe(string $paymentStatus = 'paid', int $amount = 1250): FakeStripeClient
    {
        $this->enableGateway('stripe', ['publishable_key' => 'pk_test', 'secret_key' => 'sk_test', 'webhook_secret' => 'whsec_test']);
        $client = new FakeStripeClient([
            'POST /v1/customers' => ['id' => 'cus_1', 'object' => 'customer'],
            'POST /v1/checkout/sessions' => ['id' => 'cs_1', 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.com/c/pay/cs_1'],
            'GET /v1/checkout/sessions/cs_1' => ['id' => 'cs_1', 'object' => 'checkout.session', 'payment_status' => $paymentStatus,
                'amount_total' => $amount, 'currency' => 'eur', 'client_reference_id' => null],
        ]);
        ApiRequestor::setHttpClient($client);

        return $client;
    }

    public function test_stripe_checkout_is_paid_when_the_session_is(): void
    {
        $client = $this->fakeStripe();
        $this->buy('stripe')->assertRedirect('https://checkout.stripe.com/c/pay/cs_1');
        $order = Order::firstOrFail();
        $session = collect($client->requests)->firstWhere('url', '/v1/checkout/sessions')['params'];
        $this->assertSame($order->uuid, $session['client_reference_id']);
        $this->assertSame('eur', $session['line_items'][0]['price_data']['currency']);
        $this->assertEquals(1250, $session['line_items'][0]['price_data']['unit_amount_decimal']);

        // The session the fake returns must name this order.
        $this->fakeStripeSession($order, 'paid');
        $this->actingAs($this->buyer)->get(route('payments.return', [$order, 'stripe']).'?session_id=cs_1')->assertRedirect(route('purchases.index'));
        $this->assertTrue($order->fresh()->isPaid());
    }

    public function test_stripe_unpaid_session_or_foreign_session_id_does_not_pay(): void
    {
        $this->fakeStripe();
        $this->buy('stripe');
        $order = Order::firstOrFail();
        $this->fakeStripeSession($order, 'unpaid');

        $this->actingAs($this->buyer)->get(route('payments.return', [$order, 'stripe']).'?session_id=cs_other');
        $order->update(['status' => Order::STATUS_PENDING]);
        $this->actingAs($this->buyer)->get(route('payments.return', [$order, 'stripe']).'?session_id=cs_1');
        $this->assertFalse($order->fresh()->isPaid());
    }

    public function test_a_delayed_bank_debit_leaves_the_order_waiting_with_a_processing_message(): void
    {
        $this->fakeStripe();
        $this->buy('stripe');
        $order = Order::firstOrFail();
        $this->fakeStripeSession($order, 'unpaid', status: 'complete'); // e.g. SEPA: paid later, by webhook

        $this->actingAs($this->buyer)->get(route('payments.return', [$order, 'stripe']).'?session_id=cs_1')
            ->assertRedirect(route('purchases.index'))->assertSessionHas('status', __('Your payment is being processed. Your photos appear here as soon as the bank confirms it.'))
            ->assertSessionHasNoErrors();
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_signed_stripe_webhook_pays_the_order_and_unsigned_ones_are_rejected(): void
    {
        $this->fakeStripe();
        $this->buy('stripe');
        $order = Order::firstOrFail();
        $payload = json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_1', 'object' => 'checkout.session', 'payment_status' => 'paid', 'amount_total' => 1250, 'currency' => 'eur',
            'client_reference_id' => $order->uuid,
        ]]]);

        $this->call('POST', route('payments.stripe.webhook'), [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't=1,v1=forged', 'CONTENT_TYPE' => 'application/json'], $payload)
            ->assertStatus(400);
        $this->assertFalse($order->fresh()->isPaid());

        $time = time();
        $signature = "t={$time},v1=".hash_hmac('sha256', "{$time}.{$payload}", 'whsec_test');
        $this->call('POST', route('payments.stripe.webhook'), [], [], [], ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], $payload)
            ->assertOk();
        $this->assertTrue($order->fresh()->isPaid());
    }

    /** Delayed methods (bank debits): completed arrives unpaid, the money later as async_payment_succeeded. */
    public function test_signed_stripe_async_payment_succeeded_webhook_pays_the_order(): void
    {
        $this->fakeStripe();
        $this->buy('stripe');
        $order = Order::firstOrFail();
        $payload = json_encode(['id' => 'evt_2', 'object' => 'event', 'type' => 'checkout.session.async_payment_succeeded', 'data' => ['object' => [
            'id' => 'cs_1', 'object' => 'checkout.session', 'payment_status' => 'paid', 'amount_total' => 1250, 'currency' => 'eur',
            'client_reference_id' => $order->uuid,
        ]]]);
        $time = time();
        $signature = "t={$time},v1=".hash_hmac('sha256', "{$time}.{$payload}", 'whsec_test');

        $this->call('POST', route('payments.stripe.webhook'), [], [], [], ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], $payload)
            ->assertOk();
        $this->assertTrue($order->fresh()->isPaid());
    }

    private function fakeStripeSession(Order $order, string $paymentStatus, string $status = 'open'): void
    {
        ApiRequestor::setHttpClient(new FakeStripeClient([
            'GET /v1/checkout/sessions/cs_1' => ['id' => 'cs_1', 'object' => 'checkout.session', 'payment_status' => $paymentStatus, 'status' => $status,
                'amount_total' => 1250, 'currency' => 'eur', 'client_reference_id' => $order->uuid],
        ]));
    }

    // NestPay (Serbian banks)

    private function bankPost(Order $order, array $overrides = [], bool $sign = true): array
    {
        $fields = array_merge(['clientid' => '1300', 'oid' => $order->uuid, 'amount' => '12.50', 'currency' => '978',
            'Response' => 'Approved', 'ProcReturnCode' => '00', 'mdStatus' => '1', 'TransId' => 'T-9', 'rnd' => 'x|y\\z'], $overrides);
        if ($sign) {
            $fields['HASH'] = NestPayGateway::hash($fields, 'storekey');
        }

        return $fields;
    }

    public function test_nestpay_posts_a_signed_form_to_the_bank_and_accepts_only_a_signed_approval(): void
    {
        $this->enableGateway('nestpay', ['bank_name' => 'Banca Intesa', 'client_id' => '1300', 'store_key' => 'storekey', 'gateway_url' => 'https://testsecurepay.eway2pay.com/fim/est3Dgate']);
        $response = $this->buy('nestpay')->assertOk()->assertSee('https://testsecurepay.eway2pay.com/fim/est3Dgate', false);
        $order = Order::firstOrFail();
        $response->assertSee('name="hash"', false)->assertSee('value="12.50"', false)->assertSee('value="978"', false);

        $callback = route('payments.nestpay.callback', $order);
        $this->post($callback, $this->bankPost($order, sign: false))->assertRedirect(route('purchases.index'));
        $this->assertFalse($order->fresh()->isPaid());
        $order->update(['status' => Order::STATUS_PENDING]);
        $tampered = $this->bankPost($order);
        $tampered['amount'] = '0.01';
        $this->post($callback, $tampered);
        $this->assertFalse($order->fresh()->isPaid());
        $order->update(['status' => Order::STATUS_PENDING]);
        $this->post($callback, $this->bankPost($order, ['Response' => 'Declined', 'ProcReturnCode' => '05']));
        $this->assertFalse($order->fresh()->isPaid());

        $order->update(['status' => Order::STATUS_PENDING]);
        $this->post($callback, $this->bankPost($order))->assertRedirect(route('purchases.index'));
        $this->assertTrue($order->fresh()->isPaid());
        $this->assertSame('T-9', $order->fresh()->gateway_reference);
    }

    public function test_nestpay_hash_escapes_pipes_and_backslashes_and_ignores_key_case_order(): void
    {
        $hash = NestPayGateway::hash(['b' => 'x|y', 'A' => 'a\\b', 'encoding' => 'utf-8', 'hash' => 'old'], 'k|ey');

        $this->assertSame(base64_encode(hash('sha512', 'a\\\\b|x\\|y|k\\|ey', true)), $hash);
    }
}

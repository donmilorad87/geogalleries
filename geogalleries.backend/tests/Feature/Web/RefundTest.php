<?php

namespace Tests\Feature\Web;

use App\Models\Admin;
use App\Models\Order;
use App\Models\User;
use App\Services\Checkout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Stripe\ApiRequestor;
use Tests\Support\CreatesStoreProducts;
use Tests\Support\FakeStripeClient;
use Tests\TestCase;

/** Admin refunds a paid order: the provider pays the money back, downloads stop, unpaid author shares are dropped. */
class RefundTest extends TestCase
{
    use CreatesStoreProducts, RefreshDatabase;

    private Admin $admin;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Admin::factory()->create();
        $this->buyer = User::factory()->create();
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);
        parent::tearDown();
    }

    private function paidOrder(string $gateway, string $reference): Order
    {
        $checkout = app(Checkout::class);
        $order = $checkout->createOrder($this->buyer, [$this->product([$this->storePhoto(User::factory()->create())], 1250)], $gateway);
        $checkout->markPaid($order, $reference);

        return $order->fresh();
    }

    public function test_paypal_refund_goes_through_the_api_and_stops_downloads(): void
    {
        $this->enableGateway('paypal', ['client_id' => 'id', 'client_secret' => 'secret']);
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            'api-m.sandbox.paypal.com/v2/payments/captures/CAP-1/refund' => Http::response(['id' => 'RF-1', 'status' => 'COMPLETED']),
        ]);
        $order = $this->paidOrder('paypal', 'CAP-1');
        $photo = $order->photos()->firstOrFail();

        $this->actingAs($this->admin, 'admin')->post(route('admin.orders.refund', $order))->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_REFUNDED, $order->status);
        $this->assertNotNull($order->refunded_at);
        $this->assertSame(0, $order->earnings()->count());
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v2/payments/captures/CAP-1/refund'));
        $this->actingAs($this->buyer)->get(route('purchases.download', [$order, $photo]))->assertNotFound();
    }

    public function test_stripe_refund_uses_the_payment_intent_of_the_checkout_session(): void
    {
        $this->enableGateway('stripe', ['publishable_key' => 'pk', 'secret_key' => 'sk', 'webhook_secret' => 'wh']);
        $fake = new FakeStripeClient([
            'GET /v1/checkout/sessions/cs_1' => ['id' => 'cs_1', 'object' => 'checkout.session', 'payment_intent' => 'pi_1'],
            'POST /v1/refunds' => ['id' => 're_1', 'object' => 'refund', 'status' => 'succeeded'],
        ]);
        ApiRequestor::setHttpClient($fake);
        $order = $this->paidOrder('stripe', 'cs_1');

        $this->actingAs($this->admin, 'admin')->post(route('admin.orders.refund', $order))->assertRedirect();

        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $refund = collect($fake->requests)->firstWhere('url', '/v1/refunds');
        $this->assertSame('pi_1', $refund['params']['payment_intent']);
    }

    public function test_a_failed_provider_refund_changes_nothing(): void
    {
        $this->enableGateway('paypal', ['client_id' => 'id', 'client_secret' => 'secret']);
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            'api-m.sandbox.paypal.com/v2/payments/captures/*' => Http::response(['name' => 'UNPROCESSABLE_ENTITY'], 422),
        ]);
        $order = $this->paidOrder('paypal', 'CAP-1');

        $this->actingAs($this->admin, 'admin')->post(route('admin.orders.refund', $order))->assertSessionHasErrors('refund');

        $this->assertTrue($order->fresh()->isPaid());
        $this->assertSame(1, $order->earnings()->count());
    }

    public function test_bank_card_orders_are_refunded_in_the_bank_portal_and_marked_here(): void
    {
        $this->enableGateway('nestpay', ['client_id' => '1', 'store_key' => 'k', 'gateway_url' => 'https://bank.test/fim/est3Dgate']);
        $order = $this->paidOrder('nestpay', 'T-1');

        $this->actingAs($this->admin, 'admin')->post(route('admin.orders.refund', $order))->assertRedirect();

        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
    }

    public function test_author_shares_already_paid_out_are_kept(): void
    {
        $this->enableGateway('nestpay', ['client_id' => '1', 'store_key' => 'k', 'gateway_url' => 'https://bank.test/fim/est3Dgate']);
        $order = $this->paidOrder('nestpay', 'T-1');
        $order->earnings()->update(['paid_out_at' => now()]);

        $this->actingAs($this->admin, 'admin')->post(route('admin.orders.refund', $order));

        $this->assertSame(1, $order->earnings()->count());
    }

    public function test_only_paid_orders_can_be_refunded_and_only_by_an_admin(): void
    {
        $paid = $this->paidOrder('nestpay', 'T-1');
        $this->actingAs($this->buyer)->post(route('admin.orders.refund', $paid))->assertRedirect(route('admin.login'));
        $this->assertTrue($paid->fresh()->isPaid());

        $order = app(Checkout::class)->createOrder($this->buyer, [$this->product([$this->storePhoto()])], 'paypal');
        $this->actingAs($this->admin, 'admin')->post(route('admin.orders.refund', $order))->assertSessionHasErrors('refund');
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }
}

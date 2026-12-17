<?php

namespace Tests\Feature\Web;

use App\Models\Order;
use App\Models\User;
use App\Services\Checkout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\CreatesStoreProducts;
use Tests\TestCase;

/** The cart: several products, one order, one payment; each product keeps its own author share. */
class CartTest extends TestCase
{
    use CreatesStoreProducts, RefreshDatabase;

    public function test_a_visitor_adds_and_removes_products_and_sees_the_total(): void
    {
        $tara = $this->product([$this->storePhoto()], priceCents: 1000);
        $uvac = $this->product([$this->storePhoto()], priceCents: 2550);
        $uvac->update(['title' => 'Uvac bundle']);

        $this->post(route('cart.store', $tara))->assertRedirect(route('cart.index'));
        $this->post(route('cart.store', $uvac));
        $this->post(route('cart.store', $uvac)); // twice = still once: a licence is bought once

        $this->get(route('cart.index'))->assertOk()->assertSee('Uvac bundle')->assertSee('€35.50');

        $this->delete(route('cart.destroy', $tara))->assertRedirect(route('cart.index'));
        $this->get(route('cart.index'))->assertSee('€25.50');
    }

    public function test_inactive_products_cannot_be_added_and_disappear_from_the_cart(): void
    {
        $hidden = $this->product([$this->storePhoto()], active: false);
        $this->post(route('cart.store', $hidden))->assertNotFound();

        $product = $this->product([$this->storePhoto()], priceCents: 1000);
        $this->post(route('cart.store', $product));
        $product->update(['active' => false]);
        $this->get(route('cart.index'))->assertOk()->assertSee(__('Your cart is empty.'));
    }

    public function test_checkout_pays_the_whole_cart_in_one_order_and_empties_it(): void
    {
        $buyer = User::factory()->create();
        $this->enableGateway('paypal', ['client_id' => 'id', 'client_secret' => 'secret']);
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            'api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response(['id' => 'PP-1', 'links' => [['rel' => 'payer-action', 'href' => 'https://paypal.test/pay']]]),
            'api-m.sandbox.paypal.com/v2/checkout/orders/PP-1/capture' => Http::response(['status' => 'COMPLETED', 'purchase_units' => [['payments' => ['captures' => [
                ['id' => 'CAP-1', 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'EUR', 'value' => '30.00']],
            ]]]]]),
        ]);
        $first = $this->product([$this->storePhoto()], priceCents: 1000);
        $second = $this->product([$this->storePhoto(), $this->storePhoto()], priceCents: 2000);

        $this->actingAs($buyer)->post(route('cart.store', $first));
        $this->actingAs($buyer)->post(route('cart.store', $second));
        $this->actingAs($buyer)->post(route('cart.checkout'), ['gateway' => 'paypal'])->assertRedirect('https://paypal.test/pay');

        $order = Order::sole();
        $this->assertSame(3000, $order->amount_cents);
        $this->assertCount(2, $order->items);
        $this->assertCount(3, $order->photos);

        $this->actingAs($buyer)->get(route('payments.return', [$order, 'paypal']).'?token=PP-1')->assertRedirect(route('purchases.index'));
        $this->assertTrue($order->fresh()->isPaid());
        $this->actingAs($buyer)->get(route('cart.index'))->assertSee(__('Your cart is empty.'));
    }

    public function test_an_empty_cart_cannot_be_checked_out(): void
    {
        $this->enableGateway('paypal', ['client_id' => 'id', 'client_secret' => 'secret']);
        $this->actingAs(User::factory()->create())->post(route('cart.checkout'), ['gateway' => 'paypal'])
            ->assertRedirect(route('cart.index'));
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_guests_must_log_in_to_check_out(): void
    {
        $this->post(route('cart.checkout'), ['gateway' => 'paypal'])->assertRedirect(route('login'));
    }

    public function test_each_product_of_an_order_pays_its_own_author_share(): void
    {
        $ana = User::factory()->create(['username' => 'ana']);
        $marko = User::factory()->create(['username' => 'marko']);
        $checkout = app(Checkout::class);
        $order = $checkout->createOrder(User::factory()->create(), [
            $this->product([$this->storePhoto($ana)], priceCents: 1000, sharePercent: 50),               // ana 500
            $this->product([$this->storePhoto($ana), $this->storePhoto($marko)], 2000, sharePercent: 20), // ana 200, marko 200
        ], 'paypal');

        $checkout->markPaid($order, 'ref');

        $this->assertSame([$ana->id => 700, $marko->id => 200], $order->earnings()->pluck('amount_cents', 'author_id')->all());
    }
}

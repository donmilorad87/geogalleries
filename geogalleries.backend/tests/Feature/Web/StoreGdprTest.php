<?php

namespace Tests\Feature\Web;

use App\Gdpr\StoreSource;
use App\Models\GeoGallery;
use App\Models\Order;
use App\Models\User;
use App\Models\Venue;
use App\Services\Checkout;
use BlazingSun\Gdpr\Facades\Gdpr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesStoreProducts;
use Tests\TestCase;

/** Store and venue data in the GDPR export; erasure keeps accounting records but removes the person from them. */
class StoreGdprTest extends TestCase
{
    use CreatesStoreProducts, RefreshDatabase;

    public function test_export_lists_purchases_earnings_and_venues_without_stripe_ids(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['stripe_id' => 'cus_secret'])->save();
        Venue::factory()->for($user)->create(['name' => 'Kafana Zlatibor']);
        $checkout = app(Checkout::class);
        $order = $checkout->createOrder($user, [$this->product([$this->storePhoto($user)])], 'paypal');
        $checkout->markPaid($order, 'r');

        $export = json_encode(Gdpr::export($user));

        $this->assertStringContainsString('Kafana Zlatibor', $export);
        $this->assertStringContainsString('Uvac at dawn', $export);
        $this->assertStringNotContainsString('cus_secret', $export);
    }

    public function test_erasure_keeps_orders_and_earnings_and_deletes_venues(): void
    {
        $author = User::factory()->create(['username' => 'ana']);
        GeoGallery::factory()->for($author)->create();
        $venue = Venue::factory()->for($author)->create();
        $checkout = app(Checkout::class);
        $photo = $this->storePhoto($author);
        $order = $checkout->createOrder($author, [$this->product([$photo])], 'paypal');
        $checkout->markPaid($order, 'r');

        Gdpr::erase($author);

        $this->assertModelMissing($venue);
        $this->assertSame($author->id, $order->fresh()->user_id); // linked to the anonymised account (accounting law)
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        $this->assertSame("deleted-{$author->id}", $order->earnings()->sole()->author_name);
        $this->assertSame(StoreSource::ANONYMOUS, $photo->fresh()->author_name);
    }
}

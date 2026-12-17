<?php

namespace Tests\Feature\Web;

use App\Models\Competition;
use App\Models\GeoGallery;
use App\Models\Order;
use App\Models\PlaceImage;
use App\Models\User;
use App\Services\Checkout;
use App\Services\StorePhotoImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\CreatesStoreProducts;
use Tests\TestCase;

/** Store catalogue, licensed photo import, downloads and the paid-once rule. Gateways: PaymentGatewaysTest. */
class StoreTest extends TestCase
{
    use CreatesStoreProducts, RefreshDatabase;

    private function photoIn(GeoGallery $gallery): PlaceImage
    {
        $image = $gallery->places()->firstOrFail()->images()->firstOrFail();
        $image->update(['original_path' => 'galleries/'.$gallery->id.'/a-original.jpg']);
        Storage::disk('local')->put($image->original_path, UploadedFile::fake()->image('a.jpg', 40, 30)->getContent());
        Storage::disk('public')->put($image->path, 'preview');
        Storage::disk('public')->put($image->thumb_path, 'thumb');

        return $image;
    }

    public function test_only_licensed_photos_can_be_taken_into_the_store(): void
    {
        $author = User::factory()->create(['username' => 'ana']);
        $entered = GeoGallery::factory()->for($author)->published()->withPlace()->create();
        Competition::factory()->open()->create()->entries()->create(['geo_gallery_id' => $entered->id, 'license_accepted_at' => now(), 'license_version' => 1]);
        $notEntered = GeoGallery::factory()->published()->withPlace()->create();

        $licensed = $this->photoIn($entered);
        $unlicensed = $this->photoIn($notEntered);
        $importer = app(StorePhotoImporter::class);

        $photo = $importer->import($licensed);
        $this->assertSame($author->id, $photo->author_id);
        $this->assertSame('ana', $photo->author_name);
        Storage::disk('local')->assertExists($photo->original_path);

        $this->expectException(HttpException::class);
        $importer->import($unlicensed);
    }

    public function test_site_photos_are_licensed_and_have_no_author_to_pay(): void
    {
        $admin = User::factory()->site()->create();
        $image = $this->photoIn(GeoGallery::factory()->for($admin)->published()->withPlace()->create());

        $photo = app(StorePhotoImporter::class)->import($image);

        $this->assertNull($photo->author_id);
        $this->assertSame('Geo Galleries', $photo->author_name);
    }

    public function test_store_lists_active_products_and_hides_inactive_ones(): void
    {
        $this->product([$this->storePhoto()], active: true)->update(['title' => 'Sunrise on Tara']);
        $hidden = $this->product([$this->storePhoto()], active: false);
        $hidden->update(['title' => 'Secret draft']);

        $this->get('/store')->assertOk()->assertSee('Sunrise on Tara')->assertDontSee('Secret draft');
        $this->get('/prodavnica')->assertOk()->assertSee('Sunrise on Tara');
        $this->get(route('store.show', $hidden))->assertNotFound();
    }

    public function test_guests_must_log_in_to_buy_and_unknown_gateways_are_refused(): void
    {
        $product = $this->product([$this->storePhoto()]);

        $this->get(route('store.show', $product))->assertOk()->assertSee(__('Log in to buy'));
        $this->post(route('store.checkout', $product), ['gateway' => 'paypal'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post(route('store.checkout', $product), ['gateway' => 'paypal'])
            ->assertSessionHasErrors('gateway'); // PayPal is not enabled
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_marking_paid_twice_records_the_authors_earnings_once(): void
    {
        $ana = User::factory()->create(['username' => 'ana']);
        $marko = User::factory()->create(['username' => 'marko']);
        $product = $this->product([$this->storePhoto($ana), $this->storePhoto($marko), $this->storePhoto()], priceCents: 3000, sharePercent: 30);
        $checkout = app(Checkout::class);
        $order = $checkout->createOrder(User::factory()->create(), [$product], 'paypal');

        $checkout->markPaid($order, 'ref-1');
        $checkout->markPaid($order, 'ref-2');

        $this->assertTrue($order->isPaid());
        $this->assertSame('ref-1', $order->gateway_reference);
        // 3000 × 30% = 900 over 3 photos: 300 each; the site's own photo keeps its 300.
        $this->assertSame([$ana->id => 300, $marko->id => 300], $order->earnings()->pluck('amount_cents', 'author_id')->all());
    }

    public function test_only_the_buyer_of_a_paid_order_downloads_the_full_size_photo(): void
    {
        $photo = $this->storePhoto();
        $product = $this->product([$photo]);
        $buyer = User::factory()->create();
        $checkout = app(Checkout::class);
        $order = $checkout->createOrder($buyer, [$product], 'paypal');
        $url = route('purchases.download', [$order, $photo]);

        $this->actingAs($buyer)->get($url)->assertNotFound(); // not paid yet
        $checkout->markPaid($order, 'ref');
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $response = $this->actingAs($buyer)->get($url)->assertOk();
        $this->assertSame('original-bytes', $response->streamedContent());

        $this->actingAs($buyer)->get(route('purchases.index'))->assertOk()->assertSee('Uvac at dawn');
    }

    public function test_cancelling_marks_only_your_pending_order(): void
    {
        $buyer = User::factory()->create();
        $order = app(Checkout::class)->createOrder($buyer, [$this->product([$this->storePhoto()])], 'paypal');

        $this->actingAs(User::factory()->create())->get(route('payments.cancel', $order))->assertNotFound();
        $this->actingAs($buyer)->get(route('payments.cancel', $order))->assertRedirect(route('purchases.index'));
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
    }
}

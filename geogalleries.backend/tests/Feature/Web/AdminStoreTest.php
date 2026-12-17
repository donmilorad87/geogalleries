<?php

namespace Tests\Feature\Web;

use App\Models\Admin;
use App\Models\Competition;
use App\Models\GeoGallery;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StorePhoto;
use App\Models\User;
use App\Models\Venue;
use App\Services\Checkout;
use App\Services\StorePhotoImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesStoreProducts;
use Tests\TestCase;

/** Admin: dashboard, store (photos, products, orders, author earnings), payment settings, venues and listings. */
class AdminStoreTest extends TestCase
{
    use CreatesStoreProducts, RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Admin::factory()->create();
    }

    public function test_admin_pages_use_the_admin_dashboard_layout_and_are_admin_only(): void
    {
        $pages = ['admin.index', 'admin.store.photos', 'admin.products.index', 'admin.products.create', 'admin.orders.index',
            'admin.earnings.index', 'admin.payments.edit', 'admin.venues.index'];
        $user = User::factory()->create();
        foreach ($pages as $page) { // site users first: an admin login in the same browser would let them in
            $this->actingAs($user)->get(route($page))->assertRedirect(route('admin.login'));
        }
        foreach ($pages as $page) {
            $this->actingAs($this->admin, 'admin')->get(route($page))->assertOk()->assertSee('admin-nav__link', false)->assertDontSee('site-header', false)->assertDontSee('@yield', false);
        }
    }

    public function test_a_credited_photo_keeps_its_photographer_and_licence_in_the_store(): void
    {
        $gallery = GeoGallery::factory()->for(User::siteAccount())->published()->withPlace(1, 1)->create();
        $image = $gallery->places()->first()->images->first();
        $image->update([
            'original_path' => "galleries/{$gallery->id}/{$image->id}-original.jpg",
            'credit' => ['author' => 'Ana Fotograf', 'license' => 'CC BY-SA 4.0', 'source' => 'https://commons.wikimedia.org/wiki/File:X.jpg'],
        ]);
        Storage::disk('local')->put($image->original_path, UploadedFile::fake()->image('o.jpg', 60, 40)->getContent());
        Storage::disk('public')->put($image->path, 'p');
        Storage::disk('public')->put($image->thumb_path, 't');

        $photo = app(StorePhotoImporter::class)->import($image);

        // A Creative Commons photo is credited to its photographer with its licence, never to "Geo Galleries".
        $this->assertSame('Ana Fotograf (CC BY-SA 4.0)', $photo->author_name);
        $this->assertNull($photo->author_id); // the site's galleries earn no author share
    }

    public function test_admin_takes_a_licensed_photo_into_the_store_and_sells_it_as_a_bundle(): void
    {
        $author = User::factory()->create();
        $gallery = GeoGallery::factory()->for($author)->published()->withPlace(1, 2)->create();
        Competition::factory()->open()->create()->entries()->create(['geo_gallery_id' => $gallery->id, 'license_accepted_at' => now(), 'license_version' => 1]);
        $images = $gallery->places()->first()->images;
        foreach ($images as $image) {
            $image->update(['original_path' => "galleries/{$gallery->id}/{$image->id}-original.jpg"]);
            Storage::disk('local')->put($image->original_path, UploadedFile::fake()->image('o.jpg', 60, 40)->getContent());
            Storage::disk('public')->put($image->path, 'p');
            Storage::disk('public')->put($image->thumb_path, 't');
        }

        $this->actingAs($this->admin, 'admin')->get(route('admin.store.photos'))->assertOk()->assertSee($gallery->title);
        foreach ($images as $image) {
            $this->actingAs($this->admin, 'admin')->post(route('admin.store.photos.store'), ['place_image_id' => $image->id])->assertRedirect();
        }
        $this->assertSame(2, StorePhoto::count());

        $this->actingAs($this->admin, 'admin')->post(route('admin.products.store'), [
            'title' => 'Uvac bundle', 'description' => 'Two meanders', 'price' => '19.90', 'author_share_percent' => 35, 'active' => '1',
            'photos' => StorePhoto::pluck('id')->all(),
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::sole();
        $this->assertSame(1990, $product->price_cents);
        $this->assertTrue($product->isBundle());
        $this->get(route('store.show', $product))->assertOk()->assertSee('Uvac bundle');
    }

    public function test_product_needs_photos_and_a_valid_price_and_share(): void
    {
        $this->actingAs($this->admin, 'admin')->post(route('admin.products.store'), ['title' => 'Empty', 'price' => '-1', 'author_share_percent' => 120, 'photos' => []])
            ->assertSessionHasErrors(['price', 'author_share_percent', 'photos']);
    }

    public function test_admin_sees_what_each_author_is_owed_and_marks_it_paid_out(): void
    {
        $ana = User::factory()->create(['username' => 'ana']);
        $checkout = app(Checkout::class);
        $order = $checkout->createOrder(User::factory()->create(), [$this->product([$this->storePhoto($ana)], 2000, 50)], 'paypal');
        $checkout->markPaid($order, 'ref');

        $this->actingAs($this->admin, 'admin')->get(route('admin.orders.index'))->assertOk()->assertSee('Uvac at dawn');
        $this->actingAs($this->admin, 'admin')->get(route('admin.earnings.index'))->assertOk()->assertSee('ana');
        $earning = $order->earnings()->sole();
        $this->actingAs($this->admin, 'admin')->post(route('admin.earnings.payout', $ana), ['currency' => 'EUR', 'up_to_id' => $earning->id])->assertRedirect();
        $this->assertNotNull($earning->fresh()->paid_out_at);
    }

    /** The admin transfers the total the page showed: a sale recorded after that, or in another currency, stays owed. */
    public function test_payout_marks_only_the_earnings_the_admin_saw_in_that_currency(): void
    {
        $ana = User::factory()->create(['username' => 'ana']);
        $checkout = app(Checkout::class);
        $sell = function () use ($checkout, $ana) {
            $order = $checkout->createOrder(User::factory()->create(), [$this->product([$this->storePhoto($ana)], 2000, 50)], 'paypal');
            $checkout->markPaid($order, 'ref');

            return $order->earnings()->sole();
        };
        $seen = $sell();
        $this->actingAs($this->admin, 'admin')->get(route('admin.earnings.index'))->assertSee('name="up_to_id" value="'.$seen->id.'"', false);
        $later = $sell();
        $other = $sell();
        $other->update(['currency' => 'RSD']);

        $this->actingAs($this->admin, 'admin')->post(route('admin.earnings.payout', $ana), ['currency' => 'EUR', 'up_to_id' => $seen->id])->assertRedirect();

        $this->assertNotNull($seen->fresh()->paid_out_at);
        $this->assertNull($later->fresh()->paid_out_at);
        $this->assertNull($other->fresh()->paid_out_at);
    }

    public function test_payment_settings_store_encrypted_keys_and_keep_secrets_when_left_blank(): void
    {
        $this->actingAs($this->admin, 'admin')->put(route('admin.payments.update'), [
            'store_currency' => 'EUR', 'author_share_percent' => 25,
            'gateways' => ['paypal' => ['enabled' => '1', 'test_mode' => '1', 'credentials' => ['client_id' => 'abc', 'client_secret' => 's3cret']]],
        ])->assertRedirect();

        $paypal = PaymentGateway::where('code', 'paypal')->sole();
        $this->assertSame('s3cret', $paypal->credential('client_secret'));
        $this->assertStringNotContainsString('s3cret', (string) $paypal->getRawOriginal('credentials'));
        $this->assertSame(25, Setting::get('author_share_percent'));

        // Secrets are never sent back to the browser; a blank secret field keeps the stored one.
        $this->actingAs($this->admin, 'admin')->get(route('admin.payments.edit'))->assertOk()->assertDontSee('s3cret');
        $this->actingAs($this->admin, 'admin')->put(route('admin.payments.update'), [
            'store_currency' => 'EUR', 'author_share_percent' => 25,
            'gateways' => ['paypal' => ['enabled' => '1', 'test_mode' => '0', 'credentials' => ['client_id' => 'abc2', 'client_secret' => '']]],
        ]);
        $this->assertSame('s3cret', $paypal->fresh()->credential('client_secret'));
        $this->assertSame('abc2', $paypal->fresh()->credential('client_id'));

        $this->actingAs($this->admin, 'admin')->put(route('admin.payments.update'), ['store_currency' => 'BTC', 'author_share_percent' => 25])
            ->assertSessionHasErrors('store_currency');
        $this->actingAs($this->admin, 'admin')->put(route('admin.payments.update'), ['store_currency' => 'EUR', 'author_share_percent' => 25,
            'gateways' => ['nestpay' => ['enabled' => '1', 'credentials' => ['gateway_url' => 'http://insecure.example']]]])
            ->assertSessionHasErrors('gateways.nestpay.credentials.gateway_url');
    }

    public function test_admin_reviews_venues_and_listing_pricing_is_free_for_now(): void
    {
        $venue = Venue::factory()->create(['name' => 'Hotel Tara']);

        $this->actingAs($this->admin, 'admin')->get(route('admin.index'))->assertSee('Hotel Tara');
        $this->actingAs($this->admin, 'admin')->post(route('admin.venues.approve', $venue))->assertRedirect();
        $this->assertSame(GeoGallery::STATUS_PUBLISHED, $venue->fresh()->status);
        $this->actingAs($this->admin, 'admin')->post(route('admin.venues.reject', $venue))->assertRedirect();
        $this->assertSame(GeoGallery::STATUS_REJECTED, $venue->fresh()->status);

        $this->actingAs($this->admin, 'admin')->put(route('admin.venues.listing'), ['listing_pricing' => 'paid'])->assertSessionHasErrors('listing_pricing');
        $this->actingAs($this->admin, 'admin')->put(route('admin.venues.listing'), ['listing_pricing' => 'free'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin, 'admin')->put(route('admin.venues.paid', $venue), ['paid_until' => '2027-06-30'])->assertRedirect();
        $this->assertSame('2027-06-30', $venue->fresh()->paid_until->toDateString());
    }

    public function test_dashboard_shows_the_key_numbers(): void
    {
        Venue::factory()->create();
        GeoGallery::factory()->pending()->withPlace()->create();
        $order = app(Checkout::class)->createOrder(User::factory()->create(), [$this->product([$this->storePhoto()], 4200)], 'paypal');
        app(Checkout::class)->markPaid($order, 'r');

        $this->actingAs($this->admin, 'admin')->get(route('admin.index'))->assertOk()
            ->assertSeeInOrder([__('Galleries to review'), '1'])->assertSeeInOrder([__('Venues to review'), '1'])
            ->assertSee(Order::query()->sole()->amount());
    }
}

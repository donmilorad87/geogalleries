<?php

namespace Tests\Feature\Web;

use App\Gdpr\StoreSource;
use App\Models\Admin;
use App\Models\Competition;
use App\Models\CompetitionEntry;
use App\Models\GeoGallery;
use App\Models\User;
use App\Models\Venue;
use App\Models\Vote;
use App\Services\Checkout;
use BlazingSun\Gdpr\Facades\Gdpr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesStoreProducts;
use Tests\TestCase;

/**
 * GDPR erasure keeps the account as an anonymised row: payments stay linked to it (accounting law), the real identity
 * is kept encrypted so an admin can check who it was and restore the account.
 */
class AccountAnonymisationTest extends TestCase
{
    use CreatesStoreProducts, RefreshDatabase;

    private function erasedAuthor(): array
    {
        $author = User::factory()->create(['username' => 'ana', 'email' => 'ana@example.com']);
        $gallery = GeoGallery::factory()->for($author)->create();
        $venue = Venue::factory()->for($author)->create();
        $competition = Competition::factory()->open()->create();
        $entry = CompetitionEntry::forceCreate(['competition_id' => $competition->id, 'geo_gallery_id' => GeoGallery::factory()->published()->withPlace()->create()->id]);
        $vote = Vote::forceCreate(['competition_id' => $competition->id, 'competition_entry_id' => $entry->id, 'user_id' => $author->id]);
        $checkout = app(Checkout::class);
        $photo = $this->storePhoto($author);
        $order = $checkout->createOrder($author, [$this->product([$photo], 2000, 50)], 'paypal');
        $checkout->markPaid($order, 'r');

        Gdpr::erase($author);

        return compact('author', 'gallery', 'venue', 'vote', 'photo', 'order');
    }

    public function test_erasure_anonymises_the_account_and_keeps_payments_linked_to_it(): void
    {
        ['author' => $author, 'gallery' => $gallery, 'venue' => $venue, 'vote' => $vote, 'photo' => $photo, 'order' => $order] = $this->erasedAuthor();

        $author->refresh();
        $this->assertSame("deleted-{$author->id}", $author->username);
        $this->assertStringNotContainsString('ana', $author->email);
        $this->assertNotNull($author->anonymised_at);
        $this->assertNotNull($author->blocked_at);
        $this->assertStringNotContainsString('ana@example.com', (string) $author->getRawOriginal('anonymised_identity')); // encrypted

        $this->assertModelMissing($gallery);
        $this->assertModelMissing($venue);
        $this->assertModelMissing($vote);
        $this->assertSame($author->id, $order->fresh()->user_id);
        $earning = $order->earnings()->sole();
        $this->assertSame($author->id, $earning->author_id); // still owed to (the anonymised) author
        $this->assertSame($author->username, $earning->author_name);
        $this->assertSame(StoreSource::ANONYMOUS, $photo->fresh()->author_name); // public credit goes
    }

    public function test_an_anonymised_account_cannot_log_in(): void
    {
        $this->erasedAuthor();

        $this->post(route('login'), ['login' => 'ana', 'password' => 'Password1!']);
        $this->assertGuest();
    }

    public function test_admin_sees_who_it_was_and_restores_the_account(): void
    {
        ['author' => $author, 'photo' => $photo, 'order' => $order] = $this->erasedAuthor();
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')->get(route('admin.users.show', $author))->assertOk()
            ->assertSee('ana@example.com')->assertSee(__('Anonymised'));

        $this->actingAs($admin, 'admin')->post(route('admin.users.restore', $author))->assertRedirect();

        $author->refresh();
        $this->assertSame(['ana', 'ana@example.com'], [$author->username, $author->email]);
        $this->assertNull($author->anonymised_at);
        $this->assertNull($author->anonymised_identity);
        $this->assertNull($author->blocked_at);
        $this->assertSame('ana', $photo->fresh()->author_name);
        $this->assertSame('ana', $order->earnings()->sole()->author_name);
    }

    public function test_restore_is_refused_when_the_name_or_e_mail_was_taken_meanwhile(): void
    {
        ['author' => $author] = $this->erasedAuthor();
        User::factory()->create(['username' => 'ana2', 'email' => 'ana@example.com']);

        $this->actingAs(Admin::factory()->create(), 'admin')->post(route('admin.users.restore', $author))->assertSessionHasErrors('restore');
        $this->assertNotNull($author->fresh()->anonymised_at);
    }

    public function test_only_admins_restore(): void
    {
        ['author' => $author] = $this->erasedAuthor();

        $this->actingAs(User::factory()->create())->post(route('admin.users.restore', $author))->assertRedirect(route('admin.login'));
        $this->assertNotNull($author->fresh()->anonymised_at);
    }
}

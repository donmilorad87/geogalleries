<?php

namespace Tests\Feature\Web;

use App\Models\Admin;
use App\Models\Competition;
use App\Models\GeoGallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Admin::factory()->create();
    }

    public function test_only_admins_reach_the_admin_pages(): void
    {
        $this->get('/adminportal')->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get('/adminportal')->assertRedirect(route('admin.login'));
        $this->actingAs($this->admin, 'admin')->get('/adminportal')->assertOk()->assertViewIs('admin.index');
    }

    public function test_admin_sees_pending_galleries_and_approves_or_rejects_them(): void
    {
        $toApprove = GeoGallery::factory()->pending()->withPlace()->create(['title' => 'Waiting A']);
        $toReject = GeoGallery::factory()->pending()->withPlace()->create(['title' => 'Waiting B']);

        $this->actingAs($this->admin, 'admin')->get('/adminportal')->assertSee('Waiting A')->assertSee('Waiting B');
        $this->actingAs($this->admin, 'admin')->post(route('admin.galleries.approve', $toApprove), ['reviewed' => $toApprove->updated_at->toIso8601String()])->assertRedirect();
        $this->actingAs($this->admin, 'admin')->post(route('admin.galleries.reject', $toReject))->assertRedirect();

        $this->assertSame(GeoGallery::STATUS_PUBLISHED, $toApprove->fresh()->status);
        $this->assertSame(GeoGallery::STATUS_REJECTED, $toReject->fresh()->status);
    }

    public function test_only_complete_pending_galleries_can_be_approved(): void
    {
        $draft = GeoGallery::factory()->withPlace()->create();
        $incomplete = GeoGallery::factory()->pending()->withPlace(images: 0)->create();

        $this->actingAs($this->admin, 'admin')->post(route('admin.galleries.approve', $draft), ['reviewed' => $draft->updated_at->toIso8601String()])->assertStatus(422);
        $this->actingAs($this->admin, 'admin')->post(route('admin.galleries.approve', $incomplete), ['reviewed' => $incomplete->updated_at->toIso8601String()])->assertStatus(422);

        $this->assertSame(GeoGallery::STATUS_DRAFT, $draft->fresh()->status);
        $this->assertSame(GeoGallery::STATUS_PENDING, $incomplete->fresh()->status);
    }

    public function test_a_gallery_changed_after_the_admin_opened_the_queue_is_not_approved(): void
    {
        $gallery = GeoGallery::factory()->pending()->withPlace()->create();
        $seen = $gallery->updated_at->toIso8601String();
        $this->travel(5)->minutes();
        $gallery->places->first()->update(['name' => 'Changed while under review']); // touches the gallery

        $this->actingAs($this->admin, 'admin')->post(route('admin.galleries.approve', $gallery), ['reviewed' => $seen])
            ->assertRedirect()->assertSessionHasErrors('reviewed');
        $this->assertSame(GeoGallery::STATUS_PENDING, $gallery->fresh()->status);
    }

    public function test_admin_creates_a_competition_with_valid_dates(): void
    {
        $this->actingAs($this->admin, 'admin')->post('/adminportal/competitions', [
            'title' => 'Summer 2027', 'description' => 'Best summer places',
            'starts_at' => '2027-06-01T00:00', 'ends_at' => '2027-05-01T00:00',
        ])->assertSessionHasErrors('ends_at');

        $this->actingAs($this->admin, 'admin')->post('/adminportal/competitions', [
            'title' => 'Summer 2027', 'description' => 'Best summer places',
            'starts_at' => '2027-06-01T00:00', 'ends_at' => '2027-08-31T23:59',
        ])->assertRedirect();

        $this->assertSame('Summer 2027', Competition::sole()->title);
    }

    public function test_admin_sees_a_competitions_galleries_with_votes_and_can_remove_an_entry(): void
    {
        $competition = Competition::factory()->open()->create();
        $gallery = GeoGallery::factory()->published()->withPlace()->create(['title' => 'Entered gallery']);
        $entry = $competition->entries()->create(['geo_gallery_id' => $gallery->id]);
        $entry->votes()->create(['competition_id' => $competition->id, 'user_id' => User::factory()->create()->id]);

        $this->actingAs($this->admin, 'admin')->get(route('admin.competitions.show', $competition))
            ->assertOk()->assertSee('Entered gallery')
            ->assertViewHas('entries', fn ($entries) => $entries->first()->votes_count === 1);

        $this->actingAs($this->admin, 'admin')->delete(route('admin.competitions.entries.destroy', [$competition, $entry]))->assertRedirect();
        $this->assertModelMissing($entry);
        $this->assertDatabaseCount('votes', 0);
    }

    public function test_admin_can_delete_any_gallery(): void
    {
        $gallery = GeoGallery::factory()->published()->create();

        $this->actingAs($this->admin, 'admin')->delete(route('galleries.destroy', $gallery));

        $this->assertModelMissing($gallery);
    }

    public function test_admin_lists_and_edits_competitions(): void
    {
        $competition = Competition::create(['title' => 'Old name', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]);

        $this->actingAs($this->admin, 'admin')->get(route('admin.competitions.index'))->assertOk()->assertSee('Old name');
        $this->actingAs($this->admin, 'admin')->get(route('admin.competitions.edit', $competition))->assertOk()->assertSee('Old name');
        $this->actingAs($this->admin, 'admin')->put(route('admin.competitions.update', $competition), [
            'title' => 'New name', 'description' => 'Rules.', 'starts_at' => '2026-12-01T10:00', 'ends_at' => '2026-12-31T10:00',
        ])->assertRedirect(route('admin.competitions.show', $competition));

        $fresh = $competition->fresh();
        $this->assertSame('New name', $fresh->title);
        $this->assertSame('2026-12-31 10:00', $fresh->ends_at->format('Y-m-d H:i'));
        $this->actingAs($this->admin, 'admin')->put(route('admin.competitions.update', $competition), ['title' => 'X', 'starts_at' => '2026-12-31T10:00', 'ends_at' => '2026-12-01T10:00'])
            ->assertSessionHasErrors('ends_at');
    }
}

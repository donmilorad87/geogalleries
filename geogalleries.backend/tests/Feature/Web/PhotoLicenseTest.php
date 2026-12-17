<?php

namespace Tests\Feature\Web;

use App\Models\Competition;
use App\Models\CompetitionEntry;
use App\Models\GeoGallery;
use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Full-size originals are kept privately (for the store); entering a competition grants the photo licence. */
class PhotoLicenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_keeps_a_full_size_private_original_and_a_small_public_copy(): void
    {
        $user = User::factory()->create();
        $gallery = GeoGallery::factory()->for($user)->create();

        $this->actingAs($user)->post(route('places.store', $gallery), [
            'name' => 'Spring', 'latitude' => 43.5, 'longitude' => 19.9,
            'images' => [UploadedFile::fake()->image('river.jpg', 3000, 2000)],
        ])->assertSessionHasNoErrors();

        $image = Place::firstOrFail()->images()->firstOrFail();
        $this->assertNotNull($image->original_path);
        Storage::disk('local')->assertExists($image->original_path);
        Storage::disk('public')->assertMissing($image->original_path);
        [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($image->original_path));
        $this->assertSame([3000, 2000], [$width, $height]);
        $this->assertSame(1920, $image->width);

        $image->delete();
        Storage::disk('local')->assertMissing($image->original_path);
    }

    public function test_entering_a_competition_requires_accepting_the_photo_licence(): void
    {
        $owner = User::factory()->create();
        $competition = Competition::factory()->open()->create();
        $gallery = GeoGallery::factory()->for($owner)->published()->withPlace()->create();

        $this->actingAs($owner)->post(route('competitions.entries.store', $competition), ['geo_gallery_id' => $gallery->id])
            ->assertSessionHasErrors('license');
        $this->assertDatabaseCount('competition_entries', 0);

        $this->actingAs($owner)->post(route('competitions.entries.store', $competition), ['geo_gallery_id' => $gallery->id, 'license' => '1'])
            ->assertSessionHasNoErrors();
        $entry = CompetitionEntry::firstOrFail();
        $this->assertNotNull($entry->license_accepted_at);
        $this->assertSame(CompetitionEntry::LICENSE_VERSION, $entry->license_version);
    }

    public function test_the_competition_page_shows_the_licence_with_the_entry_form(): void
    {
        $owner = User::factory()->create();
        $competition = Competition::factory()->open()->create();
        GeoGallery::factory()->for($owner)->published()->withPlace()->create();

        $this->actingAs($owner)->get(route('competitions.show', $competition))
            ->assertOk()->assertSee('name="license"', false)->assertSee(__('Photo licence'));
    }
}

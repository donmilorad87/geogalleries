<?php

namespace Tests\Feature\Web;

use App\Models\GeoGallery;
use App\Models\Place;
use App\Models\PlaceImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlaceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private GeoGallery $gallery;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->user = User::factory()->create();
        $this->gallery = GeoGallery::factory()->for($this->user)->create();
    }

    private function form(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Vladikine ploče',
            'description' => 'Canyon of the Visočica river',
            'latitude' => '43.150156',
            'longitude' => '22.855170',
            'altitude' => '762.3',
            'facts' => [
                ['label' => 'Water depth', 'value' => '~2.3 m'],
                ['label' => '', 'value' => ''], // empty form row: ignored
            ],
            'images' => [UploadedFile::fake()->image('river.jpg', 3000, 2000)],
        ];
    }

    public function test_adding_a_place_stores_location_facts_and_resized_webp_photos(): void
    {
        $this->actingAs($this->user)->post(route('places.store', $this->gallery), $this->form())
            ->assertRedirect(route('galleries.edit', $this->gallery));

        $place = Place::with('images')->firstOrFail();
        $this->assertSame('Vladikine ploče', $place->name);
        $this->assertEqualsWithDelta(43.150156, $place->latitude, 0.000001);
        $this->assertEqualsWithDelta(22.85517, $place->longitude, 0.000001);
        $this->assertEqualsWithDelta(762.3, $place->altitude, 0.01);
        $this->assertSame([['label' => 'Water depth', 'value' => '~2.3 m']], $place->facts);

        $image = $place->images->sole();
        $this->assertStringEndsWith('.webp', $image->path);
        Storage::disk('public')->assertExists([$image->path, $image->thumb_path]);
        $this->assertSame([1920, 1280], [$image->width, $image->height]); // longest side capped at 1920
        $this->assertSame('image/webp', getimagesizefromstring(Storage::disk('public')->get($image->path))['mime']);
        $this->assertLessThanOrEqual(480, getimagesizefromstring(Storage::disk('public')->get($image->thumb_path))[0]);
    }

    public function test_location_and_photos_are_validated(): void
    {
        $cases = [
            'latitude' => ['latitude' => '91'],
            'longitude' => ['longitude' => 'east'],
            'name' => ['name' => ''],
            'images' => ['images' => []],
            'images.0' => ['images' => [UploadedFile::fake()->create('evil.svg', 10, 'image/svg+xml')]],
            'facts.0.label' => ['facts' => [['label' => '', 'value' => 'orphan value']]],
        ];

        foreach ($cases as $field => $override) {
            $this->actingAs($this->user)->post(route('places.store', $this->gallery), $this->form($override))
                ->assertSessionHasErrors($field);
        }
        $this->assertDatabaseCount('places', 0);
    }

    public function test_a_failing_photo_saves_nothing_and_leaves_no_files(): void
    {
        $corrupt = UploadedFile::fake()->createWithContent('broken.jpg', "\xFF\xD8\xFF\xE0 not really a jpeg");

        $this->actingAs($this->user)->post(route('places.store', $this->gallery), $this->form([
            'images' => [UploadedFile::fake()->image('good.jpg', 800, 600), $corrupt],
        ]))->assertSessionHasErrors();

        $this->assertDatabaseCount('places', 0);
        $this->assertDatabaseCount('place_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_failed_edit_of_a_published_gallery_changes_nothing_public(): void
    {
        $this->actingAs($this->user)->post(route('places.store', $this->gallery), $this->form());
        $this->gallery->update(['status' => GeoGallery::STATUS_PUBLISHED]);
        $place = Place::firstOrFail();
        $corrupt = UploadedFile::fake()->createWithContent('broken.jpg', "\xFF\xD8\xFF\xE0 not really a jpeg");

        $this->actingAs($this->user)->put(route('places.update', $place), $this->form([
            'name' => 'Offensive rename', 'images' => [UploadedFile::fake()->image('ok.jpg', 50, 50), $corrupt],
        ]))->assertSessionHasErrors();

        $this->assertSame('Vladikine ploče', $place->fresh()->name);
        $this->assertCount(1, $place->fresh()->images);
    }

    public function test_malformed_facts_are_a_validation_error_not_a_crash(): void
    {
        $this->actingAs($this->user)->post(route('places.store', $this->gallery), $this->form(['facts' => ['x']]))
            ->assertSessionHasErrors('facts.0');
    }

    public function test_photos_are_capped_per_place_and_places_per_gallery(): void
    {
        $this->actingAs($this->user)->post(route('places.store', $this->gallery), $this->form());
        $place = Place::firstOrFail();
        PlaceImage::factory()->for($place)->count(59)->create(); // 60 with the uploaded one

        $this->actingAs($this->user)->put(route('places.update', $place), $this->form(['images' => [UploadedFile::fake()->image('more.jpg', 10, 10)]]))
            ->assertSessionHasErrors('images');

        Place::factory()->for($this->gallery, 'gallery')->count(49)->create(); // 50 places
        $this->actingAs($this->user)->post(route('places.store', $this->gallery), $this->form())->assertSessionHasErrors('name');
    }

    public function test_at_most_20_photos_per_upload(): void
    {
        $images = array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg", 10, 10), range(1, 21));

        $this->actingAs($this->user)->post(route('places.store', $this->gallery), $this->form(['images' => $images]))
            ->assertSessionHasErrors('images');
    }

    public function test_others_cannot_add_places(): void
    {
        $this->actingAs(User::factory()->create())->post(route('places.store', $this->gallery), $this->form())->assertNotFound();
    }

    public function test_editing_a_place_can_add_and_remove_photos(): void
    {
        $this->actingAs($this->user)->post(route('places.store', $this->gallery), $this->form());
        $place = Place::firstOrFail();
        $old = $place->images->sole();

        $this->actingAs($this->user)->put(route('places.update', $place), $this->form([
            'name' => 'Renamed',
            'images' => [UploadedFile::fake()->image('new.png', 800, 600)],
            'remove_images' => [$old->id],
        ]))->assertRedirect(route('galleries.edit', $this->gallery));

        $place->refresh();
        $this->assertSame('Renamed', $place->name);
        $this->assertCount(1, $place->images);
        $this->assertNotSame($old->id, $place->images->first()->id);
        Storage::disk('public')->assertMissing([$old->path, $old->thumb_path]);
    }

    public function test_a_place_cannot_remove_another_places_photo(): void
    {
        $other = GeoGallery::factory()->withPlace()->create();
        $foreignImage = $other->places->first()->images->first();
        $this->actingAs($this->user)->post(route('places.store', $this->gallery), $this->form());

        $this->actingAs($this->user)->put(route('places.update', Place::where('geo_gallery_id', $this->gallery->id)->first()),
            $this->form(['images' => [], 'remove_images' => [$foreignImage->id]]));

        $this->assertModelExists($foreignImage);
    }

    public function test_deleting_a_place(): void
    {
        $this->actingAs($this->user)->post(route('places.store', $this->gallery), $this->form());
        $place = Place::firstOrFail();
        $image = $place->images->sole();

        $this->actingAs($this->user)->delete(route('places.destroy', $place))->assertRedirect(route('galleries.edit', $this->gallery));

        $this->assertModelMissing($place);
        Storage::disk('public')->assertMissing($image->path);
    }
}

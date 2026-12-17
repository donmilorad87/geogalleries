<?php

namespace App\Http\Controllers;

use App\Models\GeoGallery;
use App\Models\Place;
use App\Services\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PlaceController extends Controller
{
    // PHP's max_file_uploads is 20 on the production host: more files would be dropped silently.
    private const MAX_UPLOADS = 20;

    // 20 × 12 MB = 240 MB stays under post_max_size / client_max_body_size (256 MB): no silent 413/419.
    private const MAX_FILE_KB = 12288;

    // Storage quotas per account: a single user cannot fill the shared host's disk.
    private const MAX_PHOTOS_PER_PLACE = 60;

    private const MAX_PLACES_PER_GALLERY = 50;

    public function __construct(private readonly ImageStore $images) {}

    public function create(GeoGallery $gallery): View
    {
        Gate::authorize('update', $gallery);

        return view('places.form', ['gallery' => $gallery, 'place' => new Place(['facts' => []])]);
    }

    public function store(Request $request, GeoGallery $gallery): RedirectResponse
    {
        Gate::authorize('update', $gallery);
        $data = $this->validated($request, imagesRequired: true);
        if ($gallery->places()->count() >= self::MAX_PLACES_PER_GALLERY) {
            throw ValidationException::withMessages(['name' => __('A gallery can have at most :count places.', ['count' => self::MAX_PLACES_PER_GALLERY])]);
        }

        $this->atomically($request, function (array &$stored) use ($request, $gallery, $data) {
            $gallery->markChangedBy($request->user());
            $place = $gallery->places()->create($data + ['position' => $gallery->places()->count()]);
            $this->storeImages($request, $place, $stored);
        });

        return redirect()->route('galleries.edit', $gallery)->with('status', __('Place added.'));
    }

    public function edit(Place $place): View
    {
        Gate::authorize('update', $place->gallery);

        return view('places.form', ['gallery' => $place->gallery, 'place' => $place->load('images')]);
    }

    public function update(Request $request, Place $place): RedirectResponse
    {
        Gate::authorize('update', $place->gallery);
        $data = $this->validated($request, imagesRequired: false);
        // Scoped to this place's images, so foreign ids in the request are ignored.
        $removed = $place->images()->whereIn('id', $request->input('remove_images', []))->get();
        if ($place->images()->count() - $removed->count() + count($request->file('images', [])) > self::MAX_PHOTOS_PER_PLACE) {
            throw ValidationException::withMessages(['images' => __('A place can have at most :count photos.', ['count' => self::MAX_PHOTOS_PER_PLACE])]);
        }

        $this->atomically($request, function (array &$stored) use ($request, $place, $data, $removed) {
            $place->gallery->markChangedBy($request->user());
            $place->update($data);
            $removed->each->delete(); // their files go after commit (PlaceImage::booted)
            $this->storeImages($request, $place, $stored);
        });

        return redirect()->route('galleries.edit', $place->gallery)->with('status', __('Place saved.'));
    }

    public function destroy(Request $request, Place $place): RedirectResponse
    {
        Gate::authorize('update', $place->gallery);
        $place->delete();
        $place->gallery->markChangedBy($request->user());

        return redirect()->route('galleries.edit', $place->gallery)->with('status', __('Place deleted.'));
    }

    /**
     * All-or-nothing: the place, its photos and the gallery's review status change together. If any photo fails
     * (undecodable, too large), the database rolls back and the files already written are deleted, so a published
     * gallery never shows half-saved, unreviewed changes and a retry never creates a duplicate place.
     */
    private function atomically(Request $request, callable $work): void
    {
        $stored = [];
        try {
            DB::transaction(function () use ($work, &$stored) {
                $work($stored);
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($stored);
            Storage::disk('local')->delete($stored); // the private originals
            throw $e;
        }
    }

    /** @param  list<string>  $stored  collects every written file, for cleanup on failure */
    private function storeImages(Request $request, Place $place, array &$stored): void
    {
        $position = (int) $place->images()->max('position');
        foreach ($request->file('images', []) as $file) {
            $attributes = $this->images->store($file, $place->gallery->storageDirectory());
            array_push($stored, $attributes['path'], $attributes['thumb_path'], $attributes['original_path']);
            $place->images()->create($attributes + ['position' => ++$position]);
        }
    }

    private function validated(Request $request, bool $imagesRequired): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'altitude' => ['nullable', 'numeric', 'between:-500,9000'],
            'facts' => ['nullable', 'array', 'max:12'],
            'facts.*' => ['array'],
            'facts.*.label' => ['nullable', 'required_with:facts.*.value', 'string', 'max:60'],
            'facts.*.value' => ['nullable', 'string', 'max:120'],
            'images' => [$imagesRequired ? 'required' : 'nullable', 'array', 'max:'.self::MAX_UPLOADS],
            'images.*' => ['image', 'mimes:jpeg,png,webp', 'max:'.self::MAX_FILE_KB],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
        ]);

        // Blank form rows are ignored; only label/value pairs are stored.
        $data['facts'] = collect($data['facts'] ?? [])
            ->filter(fn (array $fact) => filled($fact['label'] ?? null))
            ->map(fn (array $fact) => ['label' => $fact['label'], 'value' => (string) ($fact['value'] ?? '')])
            ->values()->all();

        return array_diff_key($data, array_flip(['images', 'remove_images']));
    }
}

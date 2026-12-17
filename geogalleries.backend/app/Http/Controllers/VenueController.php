<?php

namespace App\Http\Controllers;

use App\Models\GeoGallery;
use App\Models\Venue;
use App\Services\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/** Gallery owners add restaurants and places to stay and link them to their galleries; every change is reviewed. */
class VenueController extends Controller
{
    private const MAX_VENUES_PER_USER = 50;

    public function __construct(private readonly ImageStore $images) {}

    public function create(Request $request): View
    {
        abort_unless($request->user()->galleries()->exists(), 403, __('Create a gallery first; places to eat and stay are linked to galleries.'));

        return view('venues.form', ['venue' => new Venue(['type' => 'restaurant']), 'galleries' => $this->ownGalleries($request), 'linked' => []]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->galleries()->exists(), 403);
        abort_if($request->user()->venues()->count() >= self::MAX_VENUES_PER_USER, 422, __('You can add at most :count places to eat and stay.', ['count' => self::MAX_VENUES_PER_USER]));
        $data = $this->validated($request, $request->user()->id);
        $this->save($request, new Venue, $data, $request->user()->id);

        return redirect()->route('dashboard')->with('status', __('Saved. It appears on the site once an admin has approved it.'));
    }

    public function edit(Request $request, Venue $venue): View
    {
        $this->authorizeOwner($request, $venue);

        return view('venues.form', [
            'venue' => $venue, 'galleries' => $this->ownGalleries($request, $venue->user_id), 'linked' => $venue->galleries()->pluck('geo_galleries.id')->all(),
        ]);
    }

    public function update(Request $request, Venue $venue): RedirectResponse
    {
        $this->authorizeOwner($request, $venue);
        $this->save($request, $venue, $this->validated($request, $venue->user_id), $venue->user_id);

        return redirect()->to($request->user()->is_site ? route('admin.venues.index') : route('dashboard'))->with('status', __('Saved.'));
    }

    public function destroy(Request $request, Venue $venue): RedirectResponse
    {
        $this->authorizeOwner($request, $venue);
        $venue->delete();

        return back()->with('status', __('Deleted.'));
    }

    /** Row, gallery links and photo together; a failed photo rolls everything back and removes written files. */
    private function save(Request $request, Venue $venue, array $data, int $ownerId): void
    {
        $written = [];
        try {
            DB::transaction(function () use ($request, $venue, $data, $ownerId, &$written) {
                $venue->fill(collect($data)->except(['galleries', 'image'])->all());
                $venue->status = $venue->statusAfterEditBy($request->user());
                $venue->user_id ??= $ownerId;
                $venue->save();
                $venue->galleries()->sync($data['galleries'] ?? []);
                if ($request->hasFile('image')) {
                    $old = [$venue->image_path, $venue->thumb_path];
                    $stored = $this->images->store($request->file('image'), $venue->storageDirectory());
                    $written = [$stored['path'], $stored['thumb_path']];
                    // Venues show only the WebP copies; the private full-size original (kept for the store) is not needed.
                    Storage::disk('local')->delete($stored['original_path']);
                    $venue->forceFill(['image_path' => $stored['path'], 'thumb_path' => $stored['thumb_path']])->save();
                    DB::afterCommit(fn () => Storage::disk('public')->delete(array_filter($old)));
                }
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($written);
            throw $e;
        }
    }

    private function validated(Request $request, int $ownerId): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(Venue::TYPES)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:3000'],
            'address' => ['nullable', 'string', 'max:200'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9 +()\/.-]+$/'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:12288'],
            'galleries' => ['nullable', 'array', 'max:50'],
            // Only the owner's own galleries can be linked (also when an admin edits someone else's venue).
            'galleries.*' => ['integer', Rule::exists('geo_galleries', 'id')->where('user_id', $ownerId)],
        ]);
    }

    private function ownGalleries(Request $request, ?int $ownerId = null)
    {
        return GeoGallery::where('user_id', $ownerId ?? $request->user()->id)->orderBy('title')->get(['id', 'title']);
    }

    private function authorizeOwner(Request $request, Venue $venue): void
    {
        abort_unless($venue->user_id === $request->user()->id || $request->user()->is_site, 404);
    }
}

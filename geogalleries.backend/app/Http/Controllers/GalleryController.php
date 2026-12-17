<?php

namespace App\Http\Controllers;

use App\Models\GeoGallery;
use BlazingSun\Gdpr\Facades\Gdpr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GalleryController extends Controller
{
    // Drafts are never reviewed or cleaned up: cap them so one account cannot fill the disk.
    private const MAX_UNPUBLISHED = 20;

    /** The owner's galleries in every status. */
    public function dashboard(Request $request): View
    {
        $galleries = $request->user()->galleries()->withCover()->withCount('places')->latest()->get();

        return view('dashboard', ['galleries' => $galleries, 'venues' => $request->user()->venues()->withCount('galleries')->latest()->get()]);
    }

    public function create(): View
    {
        return view('galleries.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $site = $request->user()->is_site; // the site does not accept its own terms (no made-up consent record)
        if (! $site) {
            $request->validate(['accept_terms' => ['accepted']]);
        }
        if ($request->user()->galleries()->where('status', '!=', GeoGallery::STATUS_PUBLISHED)->count() >= self::MAX_UNPUBLISHED) {
            throw ValidationException::withMessages(['title' => __('You can have at most :count unpublished galleries. Finish or delete one first.', ['count' => self::MAX_UNPUBLISHED])]);
        }
        $gallery = DB::transaction(function () use ($request, $data, $site) {
            $site || Gdpr::recordAcceptance($request->user(), $request, ['terms']); // proof: which terms version, when

            return $request->user()->galleries()->create($data);
        });

        return redirect()->route('galleries.edit', $gallery)->with('status', __('Gallery created. Now add its first place.'));
    }

    /**
     * The gallery page. The viewer's story carousel shows one page of published galleries (12, newest first) — the
     * page that holds this gallery — and fetches other pages from api.galleries.index; this gallery's data is embedded.
     * An owner/admin previewing an unpublished gallery sees it alone.
     */
    public function show(GeoGallery $gallery): View
    {
        Gate::authorize('view', $gallery);

        $perPage = GeoGallery::STORY_PER_PAGE;
        if ($gallery->isPublic()) {
            $page = intdiv($gallery->storyPosition(), $perPage) + 1;
            $items = GeoGallery::storyOrder()->forPage($page, $perPage)->get();
            $total = GeoGallery::published()->count();
            // Located by id in what was loaded: a gallery published in between cannot shift it onto another slide.
            $start = $items->search(fn (GeoGallery $item) => $item->is($gallery));
            if ($start === false) {
                $items->prepend(GeoGallery::withCover()->findOrFail($gallery->id));
                $start = 0;
            }
        } else {
            $items = collect([GeoGallery::withCover()->findOrFail($gallery->id)]);
            [$page, $total, $start] = [1, 1, 0];
        }
        $list = $items->map(fn (GeoGallery $item) => $item->toStoryItem())->all();
        $list[$start]['data'] = $gallery->toViewerArray();

        return view('galleries.show', ['gallery' => $gallery, 'viewer' => [
            'galleries' => $list,
            'start' => $start,
            'paging' => ['page' => $page, 'last_page' => max(1, (int) ceil($total / $perPage)), 'total' => $total,
                'per_page' => $perPage, 'api' => route('api.galleries.index')],
        ]]);
    }

    public function edit(GeoGallery $gallery): View
    {
        Gate::authorize('update', $gallery);

        return view('galleries.edit', ['gallery' => $gallery->load('places.images')]);
    }

    public function update(Request $request, GeoGallery $gallery): RedirectResponse
    {
        Gate::authorize('update', $gallery);
        $gallery->update($this->validated($request));
        $gallery->markChangedBy($request->user());

        return redirect()->route('galleries.edit', $gallery)->with('status', __('Gallery saved.'));
    }

    /** Owner sends a complete gallery to the admins for review. */
    public function submit(Request $request, GeoGallery $gallery): RedirectResponse
    {
        Gate::authorize('update', $gallery);
        if (! $gallery->isComplete()) {
            throw ValidationException::withMessages(['places' => __('Add at least one place, and at least one photo to every place, before submitting.')]);
        }
        if ($request->user()->is_site) { // admins (working as the site account) are their own reviewers
            $gallery->update(['status' => GeoGallery::STATUS_PUBLISHED]);

            return redirect()->route('galleries.edit', $gallery)->with('status', __('Gallery published.'));
        }
        if (! $gallery->isPublished()) {
            $gallery->update(['status' => GeoGallery::STATUS_PENDING]);
        }

        return redirect()->route('galleries.edit', $gallery)->with('status', __('Submitted for review. An admin will publish it soon.'));
    }

    public function destroy(GeoGallery $gallery): RedirectResponse
    {
        Gate::authorize('delete', $gallery);
        $gallery->delete(); // places/images cascade in the database; the photo folder is removed after commit

        return redirect()->route('dashboard')->with('status', __('Gallery deleted.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'scene' => ['nullable', Rule::in(GeoGallery::SCENES)],
        ]);

        // No scene sent: keep the current one (the column defaults to 'river' for new galleries).
        return array_filter($data, fn ($value, $key) => $key !== 'scene' || $value !== null, ARRAY_FILTER_USE_BOTH);
    }
}

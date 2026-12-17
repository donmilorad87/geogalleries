<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionEntry;
use App\Models\GeoGallery;
use App\Models\Vote;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CompetitionController extends Controller
{
    public function index(): View
    {
        return view('competitions.index', [
            'competitions' => Competition::withCount('entries')->orderByDesc('ends_at')->paginate(20),
        ]);
    }

    /** Entries of published galleries; vote counts and ranking only once voting has ended. */
    public function show(Request $request, Competition $competition): View
    {
        $showResults = $competition->isClosed();
        // While voting: only published galleries. Final results keep every entry, so the ranking never changes when
        // a winner edits their gallery afterwards (it is listed without a link while under review).
        $entries = $competition->entries()
            ->when(! $showResults, fn ($query) => $query->whereHas('gallery', fn ($gallery) => $gallery->published()))
            ->with(['gallery' => fn ($query) => $query->withCover()->withCount('places')->with('user:id,username,is_site')])
            ->withCount('votes')
            ->when($showResults, fn ($query) => $query->orderByDesc('votes_count'))
            ->orderBy('id')
            ->get();
        $user = $request->user();

        return view('competitions.show', [
            'competition' => $competition,
            'entries' => $entries,
            'showResults' => $showResults,
            'myVote' => $user ? Vote::where('competition_id', $competition->id)->where('user_id', $user->id)->value('competition_entry_id') : null,
            'enterable' => $user && ! $competition->isClosed()
                ? $user->galleries()->published()->whereNotIn('id', $competition->entries()->select('geo_gallery_id'))->get(['id', 'title'])
                : collect(),
        ]);
    }

    public function enter(Request $request, Competition $competition): RedirectResponse
    {
        abort_if($competition->isClosed(), 403);
        $data = $request->validate([
            'geo_gallery_id' => [
                'required', 'integer',
                Rule::exists('geo_galleries', 'id')->where('user_id', $request->user()->id)->where('status', GeoGallery::STATUS_PUBLISHED),
                Rule::unique('competition_entries', 'geo_gallery_id')->where('competition_id', $competition->id),
            ],
            'license' => ['accepted'],
        ]);
        try {
            // The licence is what lets the store sell these photos: record which version was accepted, and when.
            $competition->entries()->create([
                'geo_gallery_id' => $data['geo_gallery_id'],
                'license_accepted_at' => now(),
                'license_version' => CompetitionEntry::LICENSE_VERSION,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Double submit: the unique (competition_id, geo_gallery_id) index caught what validation could not.
            throw ValidationException::withMessages(['geo_gallery_id' => __('validation.unique', ['attribute' => __('validation.attributes.geo_gallery_id')])]);
        }

        return redirect()->route('competitions.show', $competition)->with('status', __('Your gallery is in the competition.'));
    }

    public function vote(Request $request, Competition $competition): RedirectResponse
    {
        abort_unless($competition->isOpen(), 403);
        $data = $request->validate(['entry_id' => ['required', 'integer']]);
        $user = $request->user();

        $entry = CompetitionEntry::where('competition_id', $competition->id)->whereKey($data['entry_id'])
            ->whereHas('gallery', fn ($query) => $query->published())
            ->with('gallery:id,user_id')->first();
        $error = match (true) {
            $entry === null => __('That gallery is not in this competition.'),
            (int) $entry->gallery->user_id === (int) $user->id => __('You cannot vote for your own gallery.'),
            default => null,
        };
        if ($error) {
            throw ValidationException::withMessages(['entry_id' => $error]);
        }

        try {
            $entry->votes()->create(['competition_id' => $competition->id, 'user_id' => $user->id]);
        } catch (UniqueConstraintViolationException) {
            // The unique (competition_id, user_id) index is the real guard, also against double-clicks.
            throw ValidationException::withMessages(['entry_id' => __('You have already voted in this competition.')]);
        }

        return redirect()->route('competitions.show', $competition)->with('status', __('Thank you for voting!'));
    }

    /**
     * A gallery opened from a competition: the viewer's story holds only this competition's published entries (in entry
     * order, all at once) and every slide keeps the competition address, so the arrows never leave the competition.
     */
    public function gallery(Competition $competition, GeoGallery $gallery): View
    {
        $order = $competition->entries()->orderBy('id')->pluck('geo_gallery_id')->all();
        $items = GeoGallery::published()->withCover()->whereIn('id', $order)->get()
            ->sortBy(fn (GeoGallery $item) => array_search($item->id, $order, true))->values();
        $start = $items->search(fn (GeoGallery $item) => $item->is($gallery));
        abort_if($start === false, 404);

        $list = $items->map(fn (GeoGallery $item) => $item->toStoryItem(route('competitions.galleries.show', [$competition, $item])))->all();
        $list[$start]['data'] = $gallery->toViewerArray();

        return view('galleries.show', ['gallery' => $gallery, 'competition' => $competition, 'viewer' => [
            'galleries' => $list, 'start' => $start, 'paging' => null,
        ]]);
    }
}

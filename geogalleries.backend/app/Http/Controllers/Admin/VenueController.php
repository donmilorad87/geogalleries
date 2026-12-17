<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeoGallery;
use App\Models\Setting;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Restaurants and places to stay: review, paid-until dates, and how listings are priced (free for now). */
class VenueController extends Controller
{
    /** Offered listing pricing modes; "paid" exists in Setting and Venue::scopeVisible but is switched on later. */
    public const LISTING_MODES = [Setting::LISTING_FREE];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Venue::STATUSES)],
            'type' => ['nullable', Rule::in(Venue::TYPES)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        return view('admin.venues.index', [
            'venues' => Venue::with('user:id,username')->withCount('galleries')
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
                ->when($filters['q'] ?? null, fn ($query, $q) => $query->where('name', 'like', '%'.addcslashes($q, '%_\\').'%'))
                ->latest('id')->paginate(30)->withQueryString(),
            'filters' => $filters,
            'listing' => Setting::get('listing_pricing'),
        ]);
    }

    public function approve(Venue $venue): RedirectResponse
    {
        $venue->update(['status' => GeoGallery::STATUS_PUBLISHED]);

        return back()->with('status', __('Published.'));
    }

    public function reject(Venue $venue): RedirectResponse
    {
        $venue->update(['status' => GeoGallery::STATUS_REJECTED]);

        return back()->with('status', __('Rejected.'));
    }

    public function paid(Request $request, Venue $venue): RedirectResponse
    {
        $venue->update($request->validate(['paid_until' => ['nullable', 'date']]));

        return back()->with('status', __('Saved.'));
    }

    public function listing(Request $request): RedirectResponse
    {
        Setting::put('listing_pricing', $request->validate(['listing_pricing' => ['required', Rule::in(self::LISTING_MODES)]])['listing_pricing']);

        return back()->with('status', __('Saved.'));
    }
}

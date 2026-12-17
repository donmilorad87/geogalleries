<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthorEarning;
use App\Models\GeoGallery;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Models\Venue;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Admin dashboard: key numbers and the review queue (galleries and places to eat and stay). */
class AdminController extends Controller
{
    public function index(): View
    {
        return view('admin.index', [
            'stats' => $this->stats(),
            'pending' => GeoGallery::where('status', GeoGallery::STATUS_PENDING)->with('user:id,username,is_site')
                ->withCover()->withCount('places')->oldest('updated_at')->get(),
            'pendingVenues' => Venue::where('status', GeoGallery::STATUS_PENDING)->with('user:id,username')->withCount('galleries')->oldest('updated_at')->get(),
        ]);
    }

    /** The dashboard tiles: what waits for the admin, and the store's takings this month (store currency). */
    private function stats(): array
    {
        $currency = Setting::get('store_currency');
        $paidThisMonth = Order::where('status', Order::STATUS_PAID)->where('currency', $currency)->where('paid_at', '>=', now()->startOfMonth());

        return [
            'galleries_pending' => GeoGallery::where('status', GeoGallery::STATUS_PENDING)->count(),
            'venues_pending' => Venue::where('status', GeoGallery::STATUS_PENDING)->count(),
            'galleries_published' => GeoGallery::where('status', GeoGallery::STATUS_PUBLISHED)->count(),
            'users' => User::count(),
            'orders_month' => (clone $paidThisMonth)->count(),
            'revenue_month' => Money::format((int) (clone $paidThisMonth)->sum('amount_cents'), $currency),
            'owed' => Money::format((int) AuthorEarning::whereNull('paid_out_at')->where('currency', $currency)->sum('amount_cents'), $currency),
        ];
    }

    /**
     * Publishes exactly what the admin reviewed: only pending, complete galleries, and only if nothing changed since
     * the queue was opened (`reviewed` = the gallery's updated_at shown to the admin; places/photos touch it).
     */
    public function approve(Request $request, GeoGallery $gallery): RedirectResponse
    {
        abort_unless($gallery->status === GeoGallery::STATUS_PENDING && $gallery->isComplete(), 422, 'Only complete galleries waiting for review can be published.');
        $reviewed = $request->validate(['reviewed' => ['required', 'date']])['reviewed'];
        if ($gallery->updated_at->greaterThan(Carbon::parse($reviewed)->addSecond())) {
            return back()->withErrors(['reviewed' => __('“:title” changed while you were reviewing it. Look at it again before publishing.', ['title' => $gallery->title])]);
        }
        $gallery->update(['status' => GeoGallery::STATUS_PUBLISHED]);

        return back()->with('status', __('Gallery published.'));
    }

    public function reject(GeoGallery $gallery): RedirectResponse
    {
        $gallery->update(['status' => GeoGallery::STATUS_REJECTED]);

        return back()->with('status', __('Gallery rejected.'));
    }
}

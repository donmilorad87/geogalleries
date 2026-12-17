<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeoGallery;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Every gallery, any status, with a status filter and a title/author search. Editing uses the owner's forms. */
class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(GeoGallery::STATUSES)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = $filters['q'] ?? null;
        $galleries = GeoGallery::query()
            ->with('user:id,username,is_site')->withCover()->withCount('places')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($search, fn ($query) => $query->where(fn ($match) => $match
                ->where('title', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhereHas('user', fn ($user) => $user->where('username', 'like', '%'.addcslashes($search, '%_\\').'%'))))
            ->latest()->latest('id')
            ->paginate(30)->withQueryString();

        return view('admin.galleries.index', ['galleries' => $galleries, 'filters' => $filters]);
    }
}

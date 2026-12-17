<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GeoGallery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GalleryController extends Controller
{
    /** One page of the story carousel: published galleries, newest first (out-of-range pages are clamped). */
    public function index(Request $request): JsonResponse
    {
        $perPage = GeoGallery::STORY_PER_PAGE;
        $total = GeoGallery::published()->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $request->integer('page', 1)), $lastPage);

        return response()->json([
            'page' => $page,
            'last_page' => $lastPage,
            'total' => $total,
            'per_page' => $perPage,
            'galleries' => GeoGallery::storyOrder()->forPage($page, $perPage)->get()->map->toStoryItem()->all(),
        ]);
    }

    public function show(GeoGallery $gallery): JsonResponse
    {
        Gate::authorize('view', $gallery);

        return response()->json($gallery->toViewerArray());
    }
}

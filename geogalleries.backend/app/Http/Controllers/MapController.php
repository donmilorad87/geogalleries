<?php

namespace App\Http\Controllers;

use App\Models\Language;
use App\Models\Place;
use App\Models\PlaceImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MapController extends Controller
{
    public function show(): View
    {
        return view('map');
    }

    /**
     * Every place of every published gallery, one marker each.
     * Markers are clustered client-side (Leaflet.markercluster).
     * shortcut: no paging or viewport filtering; switch to bounding-box queries past ~10,000 places.
     */
    public function places(): JsonResponse
    {
        // Cached 5 minutes server-side: every /map visitor would otherwise run the full query (new galleries appear
        // within 5 minutes). `private`: the response carries session cookies, so shared caches must not store it.
        // One cache per language: the payload holds gallery links in the visitor's language.
        $payload = Cache::remember('map.places.'.app()->getLocale(), 300, fn () => $this->placesPayload());

        return response()->json($payload)->header('Cache-Control', 'private, max-age=300');
    }

    /** Drops the cached map in every language (e.g. when an admin blocks or deletes an account). */
    public static function forgetCache(): void
    {
        foreach (array_keys(Language::active()) as $locale) {
            Cache::forget("map.places.{$locale}");
        }
    }

    private function placesPayload(): array
    {
        $places = Place::query()
            ->select(['id', 'geo_gallery_id', 'name', 'latitude', 'longitude'])
            ->addSelect(['thumb' => PlaceImage::select('thumb_path')->whereColumn('place_id', 'places.id')
                ->orderBy('position')->orderBy('id')->limit(1)])
            ->whereHas('gallery', fn ($query) => $query->published())
            ->with('gallery:id,slug,title')
            ->orderBy('id')
            ->get();

        return $places->map(fn (Place $place) => [
            'name' => $place->name,
            'lat' => $place->latitude,
            'lng' => $place->longitude,
            'thumb' => $place->thumb ? Storage::disk('public')->url($place->thumb) : null,
            'gallery' => [
                'slug' => $place->gallery->slug,
                'title' => $place->gallery->title,
                'url' => route('galleries.show', $place->gallery),
            ],
        ])->all();
    }
}

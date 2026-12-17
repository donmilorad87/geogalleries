<?php

namespace App\Http\Controllers;

use App\Models\GeoGallery;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $galleries = GeoGallery::storyOrder()->with('user:id,username,is_site')->withCount('places')
            ->paginate(GeoGallery::STORY_PER_PAGE);

        return view('home', ['galleries' => $galleries]);
    }
}

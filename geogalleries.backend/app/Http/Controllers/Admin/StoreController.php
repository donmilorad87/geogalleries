<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlaceImage;
use App\Models\StorePhoto;
use App\Services\StorePhotoImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Store photos: the admin picks licensed gallery photos and takes them into the store. */
class StoreController extends Controller
{
    public function photos(): View
    {
        return view('admin.store.photos', [
            'candidates' => StorePhotoImporter::candidates()->with('place:id,name,geo_gallery_id', 'place.gallery:id,title,slug,user_id', 'place.gallery.user:id,username,is_site')
                ->latest('id')->paginate(30, ['*'], 'candidates'),
            'photos' => StorePhoto::withCount('products')->latest('id')->paginate(30, ['*'], 'photos'),
        ]);
    }

    public function import(Request $request, StorePhotoImporter $importer): RedirectResponse
    {
        $data = $request->validate(['place_image_id' => ['required', 'integer']]);
        $importer->import(PlaceImage::findOrFail($data['place_image_id']));

        return back()->with('status', __('Photo added to the store.'));
    }

    public function destroy(StorePhoto $photo): RedirectResponse
    {
        // Sold photos stay: buyers keep their downloads (order_store_photo restricts the delete).
        if ($photo->products()->exists() || $photo->getConnection()->table('order_store_photo')->where('store_photo_id', $photo->id)->exists()) {
            return back()->withErrors(['photo' => __('This photo is in a product or was sold, so it stays in the store.')]);
        }
        $photo->delete();

        return back()->with('status', __('Photo removed from the store.'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\StorePhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The buyer's orders and the full-size downloads of paid ones. */
class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        return view('store.purchases', [
            'orders' => $request->user()->orders()->with('photos')->latest()->latest('id')->paginate(20),
        ]);
    }

    public function download(Request $request, Order $order, StorePhoto $photo): StreamedResponse
    {
        abort_unless($order->user_id === $request->user()->id && $order->isPaid(), 404);
        abort_unless($order->photos()->whereKey($photo->id)->exists(), 404);

        return Storage::disk('local')->download($photo->original_path, Str::slug($photo->title).'-'.$photo->id.'.jpg');
    }
}

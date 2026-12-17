<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StorePhoto;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Store products: one photo, or several as a bundle. */
class ProductController extends Controller
{
    public function index(): View
    {
        return view('admin.products.index', [
            'products' => Product::with('photos')->withCount('photos')->latest('id')->paginate(30),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Product(['author_share_percent' => Setting::get('author_share_percent'), 'active' => true]));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, new Product);

        return redirect()->route('admin.products.index')->with('status', __('Product saved.'));
    }

    public function edit(Product $product): View
    {
        return $this->form($product->load('photos'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->save($request, $product);

        return redirect()->route('admin.products.index')->with('status', __('Product saved.'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete(); // orders keep their snapshot and photos

        return redirect()->route('admin.products.index')->with('status', __('Product deleted.'));
    }

    private function form(Product $product): View
    {
        return view('admin.products.form', ['product' => $product, 'photos' => StorePhoto::latest('id')->get()]);
    }

    private function save(Request $request, Product $product): void
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:3000'],
            'price' => ['required', 'decimal:0,2', 'min:0.5', 'max:100000'],
            'author_share_percent' => ['required', 'integer', 'between:0,100'],
            'active' => ['nullable', 'boolean'],
            'photos' => ['required', 'array', 'min:1', 'max:100'],
            'photos.*' => ['integer', 'distinct', 'exists:store_photos,id'],
        ]);

        DB::transaction(function () use ($product, $data) {
            $product->fill([
                'title' => $data['title'], 'description' => $data['description'] ?? null, 'price_cents' => Money::toCents((string) $data['price']),
                'author_share_percent' => (int) $data['author_share_percent'], 'active' => (bool) ($data['active'] ?? false),
            ])->save();
            $product->photos()->sync(collect($data['photos'])->values()->mapWithKeys(fn ($id, $position) => [(int) $id => ['position' => $position]])->all());
        });
    }
}

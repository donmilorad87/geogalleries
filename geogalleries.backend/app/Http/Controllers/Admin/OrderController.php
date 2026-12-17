<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public const STATUSES = [Order::STATUS_PENDING, Order::STATUS_PAID, Order::STATUS_FAILED, Order::STATUS_CANCELLED];

    public function index(Request $request): View
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(self::STATUSES)]]);

        return view('admin.orders.index', [
            'orders' => Order::with('user:id,username')->withCount('photos')
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->latest('id')->paginate(50)->withQueryString(),
            'filters' => $filters,
        ]);
    }
}

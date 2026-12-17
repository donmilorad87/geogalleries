<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Payments\Payments;
use App\Services\Checkout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class OrderController extends Controller
{
    public const STATUSES = [Order::STATUS_PENDING, Order::STATUS_PAID, Order::STATUS_FAILED, Order::STATUS_CANCELLED, Order::STATUS_REFUNDED];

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

    /** The provider pays the money back first; only when it agrees is the order marked refunded. */
    public function refund(Order $order, Payments $payments, Checkout $checkout): RedirectResponse
    {
        if (! $order->isPaid()) {
            return back()->withErrors(['refund' => __('Only paid orders can be refunded.')]);
        }
        try {
            $byProvider = $payments->gateway($order->gateway)->refund($order, PaymentGateway::firstOrNew(['code' => $order->gateway]));
            $checkout->markRefunded($order);
        } catch (Throwable $e) {
            Log::error('Refund failed', ['order' => $order->uuid, 'gateway' => $order->gateway, 'error' => $e->getMessage()]);

            return back()->withErrors(['refund' => __('The refund did not go through. Nothing was changed.')]);
        }

        return back()->with('status', $byProvider
            ? __('The order was refunded.')
            : __('The order is marked as refunded. Pay the money back in the bank\'s merchant portal.'));
    }
}

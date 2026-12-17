@extends('layouts.admin')

@section('title', __('Orders'))

@section('content')
    <x-status />
    @error('refund') <p class="alert alert--error" role="alert">{{ $message }}</p> @enderror
    <form class="form form--inline admin-filter" method="GET" action="{{ route('admin.orders.index') }}">
        <div class="field">
            <label class="field__label" for="status">{{ __('Status') }}</label>
            <select class="field__input" id="status" name="status">
                <option value="">{{ __('All') }}</option>
                @foreach (\App\Http\Controllers\Admin\OrderController::STATUSES as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('order.'.$status) }}</option>
                @endforeach
            </select>
        </div>
        <button class="button button--ghost" type="submit">{{ __('Filter') }}</button>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('Date') }}</th>
                    <th scope="col">{{ __('Product') }}</th>
                    <th scope="col">{{ __('Buyer') }}</th>
                    <th scope="col">{{ __('Amount') }}</th>
                    <th scope="col">{{ __('Payment') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                    <th scope="col">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td><time datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->format('Y-m-d H:i') }}</time></td>
                        <td>{{ $order->product_title }} ({{ $order->photos_count }})</td>
                        <td>{{ $order->user?->username ?? __('Deleted account') }}</td>
                        <td>{{ $order->amount() }}</td>
                        <td>{{ $order->gateway }} <small>{{ $order->gateway_reference }}</small></td>
                        <td><span class="badge badge--{{ $order->status }}">{{ __('order.'.$order->status) }}</span></td>
                        <td>
                            @if ($order->isPaid())
                                {{-- NestPay has no refund API here: the admin pays back in the bank's portal, then marks it. --}}
                                <form method="POST" action="{{ route('admin.orders.refund', $order) }}"
                                    data-confirm="{{ $order->gateway === 'nestpay' ? __('Refund :amount in the bank\'s merchant portal first. Mark this order as refunded?', ['amount' => $order->amount()]) : __('Refund :amount to the buyer? Their downloads stop.', ['amount' => $order->amount()]) }}">
                                    @csrf
                                    <button class="button button--small button--ghost" type="submit">{{ $order->gateway === 'nestpay' ? __('Mark refunded') : __('Refund') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">{{ __('No orders yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['paginator' => $orders])
@endsection

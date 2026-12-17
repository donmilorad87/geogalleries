@extends('layouts.admin')

@section('title', __('Orders'))

@section('content')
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
                    </tr>
                @empty
                    <tr><td colspan="6">{{ __('No orders yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['paginator' => $orders])
@endsection

@extends('layouts.app')

@section('title', __('My purchases'))

@section('content')
    <header class="page-header">
        <h2 class="page-header__title">{{ __('My purchases') }}</h2>
        <a class="button button--small button--ghost" href="{{ route('store.index') }}">{{ __('Photo store') }}</a>
    </header>
    <x-status />
    @error('payment') <p class="alert alert--error" role="alert">{{ $message }}</p> @enderror

    @forelse ($orders as $order)
        <section class="card" aria-labelledby="order-{{ $order->id }}">
            <h3 class="card__title" id="order-{{ $order->id }}">{{ $order->product_title }}</h3>
            <p>
                <time datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->format('Y-m-d') }}</time>
                · {{ $order->amount() }} · <span class="badge badge--{{ $order->status }}">{{ __('order.'.$order->status) }}</span>
            </p>
            @if ($order->isPaid())
                <ul class="row-list">
                    @foreach ($order->photos as $photo)
                        <li class="row-list__item">
                            <img class="row-list__thumb" src="{{ $photo->thumbUrl() }}" alt="" width="96" height="64" loading="lazy">
                            <div class="row-list__main">
                                <span class="row-list__title">{{ $photo->title }}</span>
                                <span class="row-list__meta">{{ $photo->width }} × {{ $photo->height }} px · {{ $photo->author_name }}</span>
                            </div>
                            <a class="button button--small" href="{{ route('purchases.download', [$order, $photo]) }}" download>{{ __('Download') }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @empty
        <p>{{ __('You have not bought anything yet.') }}</p>
    @endforelse
    @include('partials.pager', ['paginator' => $orders])
@endsection

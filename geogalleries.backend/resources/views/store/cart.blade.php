@extends('layouts.app')

@section('title', __('Cart'))

@section('content')
    <header class="page-header">
        <h2 class="page-header__title">{{ __('Cart') }}</h2>
        <a class="button button--small button--ghost" href="{{ route('store.index') }}">{{ __('Photo store') }}</a>
    </header>
    <x-status />
    @error('gateway') <p class="alert alert--error" role="alert">{{ $message }}</p> @enderror

    @if ($products->isEmpty())
        <p>{{ __('Your cart is empty.') }}</p>
    @else
        <section class="card" aria-labelledby="cart-title">
            <h3 class="card__title" id="cart-title">{{ trans_choice(':count product|:count products', $products->count(), ['count' => $products->count()]) }}</h3>
            <ul class="row-list">
                @foreach ($products as $product)
                    <li class="row-list__item">
                        <img class="row-list__thumb" src="{{ $product->photos->first()->thumbUrl() }}" alt="" width="96" height="64" loading="lazy">
                        <div class="row-list__main">
                            <a class="row-list__title" href="{{ route('store.show', $product) }}">{{ $product->title }}</a>
                            <span class="row-list__meta">{{ trans_choice(':count photo|:count photos', $product->photos->count(), ['count' => $product->photos->count()]) }} · {{ $product->price() }}</span>
                        </div>
                        <form method="POST" action="{{ route('cart.destroy', $product) }}">
                            @csrf
                            @method('DELETE')
                            <button class="button button--small button--ghost" type="submit" aria-label="{{ __('Remove :name from the cart', ['name' => $product->title]) }}">{{ __('Remove') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <p class="product__price">{{ __('Total: :price', ['price' => $total]) }}</p>
            @auth
                @include('store.pay-form', ['action' => route('cart.checkout'), 'label' => __('Pay :price', ['price' => $total])])
            @else
                <a class="button button--block" href="{{ route('login') }}">{{ __('Log in to buy') }}</a>
            @endauth
        </section>
    @endif
@endsection

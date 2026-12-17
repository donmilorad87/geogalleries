@extends('layouts.app')

@section('title', __('Photo store'))
@section('description', __('Buy full-size photos of places from Geo Galleries competitions, alone or in bundles.'))

@section('content')
    <header class="page-header">
        <h2 class="page-header__title">{{ __('Photo store') }}</h2>
        @include('store.cart-link')
        @auth <a class="button button--small button--ghost" href="{{ route('purchases.index') }}">{{ __('My purchases') }}</a> @endauth
    </header>
    @if ($products->isEmpty())
        <p>{{ __('No photos are for sale yet.') }}</p>
    @else
        <div class="gallery-grid">
            @foreach ($products as $product)
                @php($cover = $product->photos->first())
                <article class="gallery-card">
                    <img class="gallery-card__image" src="{{ $cover->thumbUrl() }}" alt="" width="480" height="320" loading="lazy" decoding="async">
                    <div class="gallery-card__body">
                        <h3 class="gallery-card__title"><a class="gallery-card__link" href="{{ route('store.show', $product) }}">{{ $product->title }}</a></h3>
                        <p class="gallery-card__meta">
                            {{ $product->isBundle() ? trans_choice('Bundle of :count photo|Bundle of :count photos', $product->photos->count(), ['count' => $product->photos->count()]) : __('by :author', ['author' => $cover->author_name]) }}
                            · <strong>{{ $product->price() }}</strong>
                        </p>
                        <a class="button button--small" href="{{ route('store.show', $product) }}">{{ __('View') }}</a>
                    </div>
                </article>
            @endforeach
        </div>
        @include('partials.pager', ['paginator' => $products])
    @endif
@endsection

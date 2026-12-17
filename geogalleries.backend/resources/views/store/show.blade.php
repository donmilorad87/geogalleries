@extends('layouts.app')

@section('title', $product->title)
@section('description', \Illuminate\Support\Str::limit((string) $product->description, 155))

@section('content')
    <header class="page-header">
        <h2 class="page-header__title">{{ $product->title }}</h2>
        <a class="button button--small button--ghost" href="{{ route('store.index') }}">{{ __('Photo store') }}</a>
    </header>
    <x-status />
    @error('gateway') <p class="alert alert--error" role="alert">{{ $message }}</p> @enderror

    <div class="product">
        <ul class="product__photos">
            @foreach ($product->photos as $photo)
                <li class="product__photo">
                    <img src="{{ $photo->previewUrl() }}" alt="{{ $photo->title }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async">
                    <p class="product__caption">{{ $photo->title }} · {{ __('Photo:') }} {{ $photo->author_name }} · {{ $photo->width }} × {{ $photo->height }} px</p>
                </li>
            @endforeach
        </ul>
        <aside class="product__buy card" aria-labelledby="buy-title">
            <h3 class="card__title" id="buy-title">{{ $product->isBundle() ? trans_choice('Bundle of :count photo|Bundle of :count photos', $product->photos->count(), ['count' => $product->photos->count()]) : __('Single photo') }}</h3>
            <p class="product__price">{{ $product->price() }}</p>
            @if ($product->description)
                <p>{!! nl2br(e($product->description)) !!}</p>
            @endif
            <p class="product__note">{{ __('Full-size JPEG download, licensed for personal and commercial use. The preview here is reduced.') }}</p>
            @auth
                @if ($gateways->isEmpty())
                    <p>{{ __('Online payment is not available at the moment.') }}</p>
                @else
                    <form class="form" method="POST" action="{{ route('store.checkout', $product) }}">
                        @csrf
                        <fieldset class="form__group">
                            <legend>{{ __('Pay with') }}</legend>
                            @foreach ($gateways as $code => $label)
                                <label class="form__choice"><input type="radio" name="gateway" value="{{ $code }}" required @checked($loop->first)> {{ __($label) }}</label>
                            @endforeach
                        </fieldset>
                        <button class="button button--block" type="submit">{{ __('Buy for :price', ['price' => $product->price()]) }}</button>
                    </form>
                @endif
            @else
                <a class="button button--block" href="{{ route('login') }}">{{ __('Log in to buy') }}</a>
            @endauth
        </aside>
    </div>
@endsection

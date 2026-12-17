@extends('layouts.admin')

@php($editing = $product->exists)
@section('title', $editing ? $product->title : __('New product'))

@section('content')
    <p><a href="{{ route('admin.products.index') }}">&larr; {{ __('Products') }}</a></p>
    <form class="form" method="POST" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        <fieldset class="card">
            <legend class="card__title">{{ __('Product') }}</legend>
            <x-field name="title" :label="__('Title')" :value="$product->title" required maxlength="160" />
            <x-textarea name="description" :label="__('Description')" :value="$product->description" maxlength="3000" />
            <div class="form__row">
                <x-field name="price" :label="__('Price (:currency)', ['currency' => \App\Models\Setting::get('store_currency')])" type="number" step="0.01" min="0.5"
                    :value="$product->exists ? number_format($product->price_cents / 100, 2, '.', '') : ''" required />
                <x-field name="author_share_percent" :label="__('Author share (%)')" type="number" min="0" max="100" :value="$product->author_share_percent" required
                    :hint="__('Split evenly between the photos of the product; each author gets the share of their photos.')" />
            </div>
            <label class="checkbox">
                <input type="hidden" name="active" value="0">
                <input class="checkbox__input" type="checkbox" name="active" value="1" @checked(old('active', $product->active))>
                <span>{{ __('On sale in the store') }}</span>
            </label>
        </fieldset>

        <fieldset class="card">
            <legend class="card__title">{{ __('Photos') }}</legend>
            <p class="field__hint">{{ __('One photo sells as a single photo; several make a bundle.') }}</p>
            @error('photos') <p class="field__error">{{ $message }}</p> @enderror
            @php($selected = array_map('intval', (array) old('photos', $product->photos->pluck('id')->all())))
            @if ($photos->isEmpty())
                <p><a href="{{ route('admin.store.photos') }}">{{ __('Add licensed photos to the store first.') }}</a></p>
            @endif
            <ul class="pick-grid">
                @foreach ($photos as $photo)
                    <li class="pick-grid__item">
                        <img class="pick-grid__image" src="{{ $photo->thumbUrl() }}" alt="" loading="lazy">
                        <label class="checkbox">
                            <input class="checkbox__input" type="checkbox" name="photos[]" value="{{ $photo->id }}" @checked(in_array($photo->id, $selected, true))>
                            <span>{{ $photo->title }} · {{ $photo->author_name }}</span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </fieldset>
        <button class="button" type="submit">{{ __('Save') }}</button>
    </form>

    @if ($editing)
        <form class="form form--inline" method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="{{ __('Delete this product? Orders already paid keep their downloads.') }}">
            @csrf
            @method('DELETE')
            <button class="button button--danger" type="submit">{{ __('Delete product') }}</button>
        </form>
    @endif
@endsection

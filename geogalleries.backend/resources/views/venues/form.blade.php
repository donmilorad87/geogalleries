@extends('layouts.app')

@php($editing = $venue->exists)
@section('title', $editing ? $venue->name : __('Add a place to eat or stay'))

@push('vite')
    @vite('resources/js/place-form.js')
@endpush

@section('content')
    <p><a href="{{ route('dashboard') }}">&larr; {{ __('My galleries') }}</a></p>
    <h2>{{ $editing ? $venue->name : __('Add a place to eat or stay') }}</h2>
    <p class="field__hint">{{ __('A restaurant where you ate or a hotel, motel or lodge where you slept on the trip. An admin reviews it before it appears with your galleries.') }}</p>

    <form class="form place-form" method="POST" enctype="multipart/form-data" action="{{ $editing ? route('venues.update', $venue) : route('venues.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="split">
            <fieldset class="card place-form__section">
                <legend class="card__title">{{ __('Place to eat or stay') }}</legend>
                <div class="field">
                    <label class="field__label" for="type">{{ __('Type') }}</label>
                    <select class="field__input" id="type" name="type" required>
                        @foreach (\App\Models\Venue::TYPES as $type)
                            <option value="{{ $type }}" @selected(old('type', $venue->type) === $type)>{{ __('venue.'.$type) }}</option>
                        @endforeach
                    </select>
                </div>
                <x-field name="name" :label="__('Name')" :value="$venue->name" required maxlength="120" />
                <x-textarea name="description" :label="__('Description')" :value="$venue->description" maxlength="3000" />
                <x-field name="address" :label="__('Address')" :value="$venue->address" maxlength="200" />
                <x-field name="phone" :label="__('Phone')" type="tel" :value="$venue->phone" maxlength="40" />
                <x-field name="website" :label="__('Website')" type="url" :value="$venue->website" maxlength="255" placeholder="https://" />
            </fieldset>

            <fieldset class="card place-form__section">
                <legend class="card__title">{{ __('Location') }}</legend>
                <p class="field__hint" id="map-hint">{{ __('Click the map to set the location, or type the coordinates.') }}</p>
                <div class="place-form__map" data-location-map aria-describedby="map-hint"></div>
                <div class="form__row">
                    <x-field name="latitude" :label="__('Latitude')" type="number" step="0.000001" min="-90" max="90" :value="$venue->latitude" data-location-lat />
                    <x-field name="longitude" :label="__('Longitude')" type="number" step="0.000001" min="-180" max="180" :value="$venue->longitude" data-location-lng />
                </div>
                <button class="button button--ghost button--small" type="button" data-location-gps>{{ __('Use my current location') }}</button>
                <p class="field__error" data-location-error hidden></p>
            </fieldset>
        </div>

        <fieldset class="card place-form__section">
            <legend class="card__title">{{ __('Linked galleries') }}</legend>
            @error('galleries') <p class="field__error">{{ $message }}</p> @enderror
            @php($checked = old('galleries', $linked))
            @foreach ($galleries as $gallery)
                <label class="checkbox">
                    <input class="checkbox__input" type="checkbox" name="galleries[]" value="{{ $gallery->id }}" @checked(in_array($gallery->id, array_map('intval', (array) $checked), true))>
                    <span>{{ $gallery->title }}</span>
                </label>
            @endforeach
        </fieldset>

        <fieldset class="card place-form__section">
            <legend class="card__title">{{ __('Photo') }}</legend>
            @if ($venue->thumbUrl())
                <img class="photo-grid__image" src="{{ $venue->thumbUrl() }}" alt="" width="160" height="107" loading="lazy">
            @endif
            <div class="field">
                <label class="field__label" for="image">{{ $venue->thumbUrl() ? __('Replace photo') : __('Photo (optional)') }}</label>
                <input class="field__input" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
                @error('image') <p class="field__error">{{ $message }}</p> @enderror
            </div>
        </fieldset>

        <button class="button" type="submit">{{ __('Save') }}</button>
    </form>

    @if ($editing)
        <form class="form form--inline" method="POST" action="{{ route('venues.destroy', $venue) }}" data-confirm="{{ __('Delete this place to eat or stay?') }}">
            @csrf
            @method('DELETE')
            <button class="button button--danger" type="submit">{{ __('Delete') }}</button>
        </form>
    @endif
@endsection

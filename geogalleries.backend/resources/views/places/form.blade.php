@extends('layouts.app')

@php($editing = $place->exists)
@section('title', $editing ? $place->name : __('Add a place'))

@push('vite')
    @vite('resources/js/place-form.js')
@endpush

@section('content')
    <p><a href="{{ route('galleries.edit', $gallery) }}">&larr; {{ $gallery->title }}</a></p>
    <h2>{{ $editing ? $place->name : __('Add a place') }}</h2>

    <form class="form place-form" method="POST" enctype="multipart/form-data"
        action="{{ $editing ? route('places.update', $place) : route('places.store', $gallery) }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="split">
            <fieldset class="card place-form__section">
                <legend class="card__title">{{ __('Place') }}</legend>
                <x-field name="name" :label="__('Name')" :value="$place->name" required maxlength="120" />
                <x-textarea name="description" :label="__('Description')" :value="$place->description" maxlength="5000" />
                <x-field name="altitude" :label="__('Altitude (m, optional)')" type="number" step="0.1" min="-500" max="9000" :value="$place->altitude" />
            </fieldset>

            <fieldset class="card place-form__section">
                <legend class="card__title">{{ __('Location') }}</legend>
                <p class="field__hint" id="map-hint">{{ __('Click the map to set the location, or type the coordinates.') }}</p>
                <div class="place-form__map" data-location-map aria-describedby="map-hint"></div>
                <div class="form__row">
                    <x-field name="latitude" :label="__('Latitude')" type="number" step="0.000001" min="-90" max="90" :value="$place->latitude" required data-location-lat />
                    <x-field name="longitude" :label="__('Longitude')" type="number" step="0.000001" min="-180" max="180" :value="$place->longitude" required data-location-lng />
                </div>
                <button class="button button--ghost button--small" type="button" data-location-gps>{{ __('Use my current location') }}</button>
                <p class="field__error" data-location-error hidden></p>
            </fieldset>
        </div>

        <fieldset class="card place-form__section">
            <legend class="card__title">{{ __('Custom fields') }}</legend>
            <p class="field__hint">{{ __('Anything worth knowing about this place, e.g. "Water depth" — "~2.3 m" or "River width" — "16 m".') }}</p>
            @error('facts') <p class="field__error">{{ $message }}</p> @enderror
            @php($facts = old('facts', $place->facts ?: [['label' => '', 'value' => '']]))
            <ol class="facts" data-facts data-next-index="{{ count($facts) }}">
                @foreach ($facts as $i => $fact)
                    @include('places.fact-row', ['i' => $i, 'fact' => $fact])
                @endforeach
            </ol>
            <template data-fact-template>
                @include('places.fact-row', ['i' => '__INDEX__', 'fact' => ['label' => '', 'value' => '']])
            </template>
            <button class="button button--ghost button--small" type="button" data-fact-add>{{ __('Add a field') }}</button>
        </fieldset>

        <fieldset class="card place-form__section">
            <legend class="card__title">{{ __('Photos') }}</legend>
            @if ($editing && $place->images->isNotEmpty())
                <ul class="photo-grid">
                    @foreach ($place->images as $image)
                        <li class="photo-grid__item">
                            <img class="photo-grid__image" src="{{ $image->thumbUrl() }}" alt="" width="160" height="107" loading="lazy">
                            <label class="checkbox">
                                <input class="checkbox__input" type="checkbox" name="remove_images[]" value="{{ $image->id }}">
                                <span>{{ __('Remove') }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="field">
                <label class="field__label" for="images">{{ $editing ? __('Add photos') : __('Photos') }}</label>
                <input class="field__input" id="images" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp"
                    @unless ($editing) required @endunless aria-describedby="images-hint">
                <p class="field__hint" id="images-hint">{{ __('JPEG, PNG or WebP, up to 20 photos at a time, 12 MB each. Photos are resized and their location data (EXIF) is removed.') }}</p>
                @error('images') <p class="field__error">{{ $message }}</p> @enderror
                @foreach ($errors->get('images.*') as $messages)
                    <p class="field__error">{{ $messages[0] }}</p>
                @endforeach
            </div>
        </fieldset>

        <button class="button" type="submit">{{ $editing ? __('Save place') : __('Add place') }}</button>
    </form>

    @if ($editing)
        <form class="form form--inline" method="POST" action="{{ route('places.destroy', $place) }}" data-confirm="{{ __('Delete this place and its photos?') }}">
            @csrf
            @method('DELETE')
            <button class="button button--danger" type="submit">{{ __('Delete place') }}</button>
        </form>
    @endif
@endsection

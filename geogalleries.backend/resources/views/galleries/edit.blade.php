@extends('layouts.app')

@section('title', $gallery->title)

@section('content')
    <header class="page-header">
        <div>
            <h2 class="page-header__title">{{ $gallery->title }}</h2>
            @include('partials.status-badge', ['status' => $gallery->status])
        </div>
        <a class="button button--ghost" href="{{ route('galleries.show', $gallery) }}">{{ __('Preview') }}</a>
    </header>
    <x-status />
    @error('places')
        <p class="alert alert--error" role="alert">{{ $message }}</p>
    @enderror
    @if ($gallery->status === \App\Models\GeoGallery::STATUS_PENDING)
        <p class="alert alert--info">{{ __('Waiting for an admin to review it. Changes to a published gallery are reviewed again.') }}</p>
    @elseif ($gallery->status === \App\Models\GeoGallery::STATUS_REJECTED)
        <p class="alert alert--error">{{ __('An admin rejected this gallery. Edit it and submit it again.') }}</p>
    @endif

    <div class="split">
        <section class="card" aria-labelledby="places-title">
            <h2 class="card__title" id="places-title">{{ __('Places') }}</h2>
            @if ($gallery->places->isEmpty())
                <p>{{ __('No places yet. Every gallery needs at least one place with photos.') }}</p>
            @else
                <ol class="row-list">
                    @foreach ($gallery->places as $place)
                        <li class="row-list__item">
                            @if ($place->images->first())
                                <img class="row-list__thumb" src="{{ $place->images->first()->thumbUrl() }}" alt="" width="96" height="64" loading="lazy">
                            @endif
                            <div class="row-list__main">
                                <a class="row-list__title" href="{{ route('places.edit', $place) }}">{{ $place->name }}</a>
                                <span class="row-list__meta">
                                    {{ number_format($place->latitude, 5) }}, {{ number_format($place->longitude, 5) }} ·
                                    {{ trans_choice(':count photo|:count photos', $place->images->count(), ['count' => $place->images->count()]) }}
                                </span>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
            <a class="button" href="{{ route('places.create', $gallery) }}">{{ __('Add a place') }}</a>

            @if (auth()->user()->is_site ? ! $gallery->isPublished() : in_array($gallery->status, [\App\Models\GeoGallery::STATUS_DRAFT, \App\Models\GeoGallery::STATUS_REJECTED], true))
                <form class="form form--inline" method="POST" action="{{ route('galleries.submit', $gallery) }}">
                    @csrf
                    <button class="button button--success" type="submit">{{ auth()->user()->is_site ? __('Publish') : __('Submit for review') }}</button>
                </form>
            @endif
        </section>

        <section class="card" aria-labelledby="details-title">
            <h2 class="card__title" id="details-title">{{ __('Details') }}</h2>
            <form class="form" method="POST" action="{{ route('galleries.update', $gallery) }}">
                @csrf
                @method('PUT')
                <x-field name="title" :label="__('Title')" :value="$gallery->title" required maxlength="120" />
                <x-textarea name="description" :label="__('Description')" :value="$gallery->description" maxlength="5000" />
                @include('galleries.scene-field', ['scene' => $gallery->scene])
                <button class="button" type="submit">{{ __('Save') }}</button>
            </form>
            <form class="form form--inline" method="POST" action="{{ route('galleries.destroy', $gallery) }}" data-confirm="{{ __('Delete this gallery with all its places and photos?') }}">
                @csrf
                @method('DELETE')
                <button class="button button--danger" type="submit">{{ __('Delete gallery') }}</button>
            </form>
        </section>
    </div>
@endsection

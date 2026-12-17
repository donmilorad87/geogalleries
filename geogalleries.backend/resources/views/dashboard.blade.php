@extends('layouts.app')

@section('title', __('My galleries'))

@section('content')
    <header class="page-header">
        <h2 class="page-header__title">{{ __('My galleries') }}</h2>
        <a class="button" href="{{ route('galleries.create') }}">{{ __('Create a gallery') }}</a>
    </header>
    <x-status />

    @if ($galleries->isEmpty())
        <p>{{ __('You have no galleries yet. A gallery holds one or more places, each with its photos and location.') }}</p>
    @else
        <ul class="row-list">
            @foreach ($galleries as $gallery)
                <li class="row-list__item">
                    @if ($gallery->coverUrl())
                        <img class="row-list__thumb" src="{{ $gallery->coverUrl() }}" alt="" width="96" height="64" loading="lazy">
                    @endif
                    <div class="row-list__main">
                        <a class="row-list__title" href="{{ route('galleries.edit', $gallery) }}">{{ $gallery->title }}</a>
                        <span class="row-list__meta">{{ trans_choice(':count place|:count places', $gallery->places_count, ['count' => $gallery->places_count]) }}</span>
                    </div>
                    @include('partials.status-badge', ['status' => $gallery->status])
                </li>
            @endforeach
        </ul>
    @endif

    <header class="page-header">
        <h2 class="page-header__title">{{ __('Places to eat and stay') }}</h2>
        @if ($galleries->isNotEmpty())
            <a class="button" href="{{ route('venues.create') }}">{{ __('Add a place to eat or stay') }}</a>
        @endif
    </header>
    @if ($venues->isEmpty())
        <p>{{ __('Where did you eat or sleep on the trip? Add the restaurant, hotel, motel or lodge and link it to your galleries.') }}</p>
    @else
        <ul class="row-list">
            @foreach ($venues as $venue)
                <li class="row-list__item">
                    @if ($venue->thumbUrl())
                        <img class="row-list__thumb" src="{{ $venue->thumbUrl() }}" alt="" width="96" height="64" loading="lazy">
                    @endif
                    <div class="row-list__main">
                        <a class="row-list__title" href="{{ route('venues.edit', $venue) }}">{{ $venue->name }}</a>
                        <span class="row-list__meta">{{ __('venue.'.$venue->type) }} · {{ trans_choice(':count gallery|:count galleries', $venue->galleries_count, ['count' => $venue->galleries_count]) }}</span>
                    </div>
                    @include('partials.status-badge', ['status' => $venue->status])
                </li>
            @endforeach
        </ul>
    @endif
@endsection

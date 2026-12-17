@extends('layouts.admin')

@section('title', __('Dashboard'))

@section('content')
    <x-status />
    <ul class="stats" aria-label="{{ __('Key numbers') }}">
        @foreach ([
            ['Galleries to review', $stats['galleries_pending'], '#review-title'],
            ['Venues to review', $stats['venues_pending'], '#venues-review-title'],
            ['Published galleries', $stats['galleries_published'], route('admin.galleries.index')],
            ['Users', $stats['users'], route('admin.users.index')],
            ['Sales this month', $stats['orders_month'], route('admin.orders.index', ['status' => 'paid'])],
            ['Revenue this month', $stats['revenue_month'], route('admin.orders.index', ['status' => 'paid'])],
            ['Owed to authors', $stats['owed'], route('admin.earnings.index')],
        ] as [$label, $value, $href])
            <li class="stats__item">
                <span class="stats__label">{{ __($label) }}</span>
                <a class="stats__value" href="{{ $href }}">{{ $value }}</a>
            </li>
        @endforeach
    </ul>
    @error('reviewed') <p class="alert alert--error" role="alert">{{ $message }}</p> @enderror

    <section class="card" aria-labelledby="review-title">
        <h2 class="card__title" id="review-title">{{ __('Waiting for review') }} ({{ $pending->count() }})</h2>
        @if ($pending->isEmpty())
            <p>{{ __('Nothing to review.') }}</p>
        @else
            <ul class="row-list">
                @foreach ($pending as $gallery)
                    <li class="row-list__item">
                        @if ($gallery->coverUrl())
                            <img class="row-list__thumb" src="{{ $gallery->coverUrl() }}" alt="" width="96" height="64" loading="lazy">
                        @endif
                        <div class="row-list__main">
                            <a class="row-list__title" href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a>
                            <span class="row-list__meta">{{ __('by :author', ['author' => $gallery->authorName()]) }} · {{ trans_choice(':count place|:count places', $gallery->places_count, ['count' => $gallery->places_count]) }}</span>
                        </div>
                        <form method="POST" action="{{ route('admin.galleries.approve', $gallery) }}">
                            @csrf
                            <input type="hidden" name="reviewed" value="{{ $gallery->updated_at->toIso8601String() }}">
                            <button class="button button--success button--small" type="submit">{{ __('Publish') }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.galleries.reject', $gallery) }}">
                            @csrf
                            <button class="button button--danger button--small" type="submit">{{ __('Reject') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="card" aria-labelledby="venues-review-title">
        <h2 class="card__title" id="venues-review-title">{{ __('Places to eat and stay waiting for review') }} ({{ $pendingVenues->count() }})</h2>
        @if ($pendingVenues->isEmpty())
            <p>{{ __('Nothing to review.') }}</p>
        @else
            <ul class="row-list">
                @foreach ($pendingVenues as $venue)
                    @include('admin.venues.row')
                @endforeach
            </ul>
        @endif
    </section>
@endsection

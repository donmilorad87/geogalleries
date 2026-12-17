@extends('layouts.admin')

@section('title', __('Galleries'))

@section('content')
    <header class="page-header">
        <h2 class="page-header__title">{{ __('Galleries') }} ({{ $galleries->total() }})</h2>
        <a class="button" href="{{ route('galleries.create') }}">{{ __('New gallery') }}</a>
    </header>
    <x-status />

    <form class="form form--inline admin-filter" method="GET" action="{{ route('admin.galleries.index') }}" role="search">
        <x-field name="q" :label="__('Search title or author')" type="search" :value="$filters['q'] ?? ''" maxlength="100" />
        <div class="field">
            <label class="field__label" for="status">{{ __('Status') }}</label>
            <select class="field__input" id="status" name="status">
                <option value="">{{ __('All') }}</option>
                @foreach (\App\Models\GeoGallery::STATUSES as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('status.'.$status) }}</option>
                @endforeach
            </select>
            @error('status') <p class="field__error">{{ $message }}</p> @enderror
        </div>
        <button class="button button--ghost" type="submit">{{ __('Filter') }}</button>
    </form>

    <ul class="row-list">
        @forelse ($galleries as $gallery)
            <li class="row-list__item">
                @if ($gallery->coverUrl())
                    <img class="row-list__thumb" src="{{ $gallery->coverUrl() }}" alt="" width="96" height="64" loading="lazy">
                @endif
                <div class="row-list__main">
                    <a class="row-list__title" href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a>
                    <span class="row-list__meta">{{ __('by :author', ['author' => $gallery->authorName()]) }} · {{ trans_choice(':count place|:count places', $gallery->places_count, ['count' => $gallery->places_count]) }}</span>
                </div>
                @include('partials.status-badge', ['status' => $gallery->status])
                <a class="button button--ghost button--small" href="{{ route('galleries.edit', $gallery) }}">{{ __('Edit') }}</a>
                <form method="POST" action="{{ route('galleries.destroy', $gallery) }}" data-confirm="{{ __('Delete this gallery with all its places and photos?') }}">
                    @csrf
                    @method('DELETE')
                    <button class="button button--danger button--small" type="submit">{{ __('Delete') }}</button>
                </form>
            </li>
        @empty
            <li>{{ __('No galleries match.') }}</li>
        @endforelse
    </ul>
    @include('partials.pager', ['paginator' => $galleries])
@endsection

@extends('layouts.app')

@section('title', $competition->title)

@section('content')
    <header class="page-header">
        <div>
            <h2 class="page-header__title">{{ $competition->title }}</h2>
            <p class="row-list__meta">@include('competitions.dates')</p>
        </div>
        <span class="badge badge--{{ $competition->state() }}">{{ __('competition.'.$competition->state()) }}</span>
    </header>
    @if ($competition->description)
        <p class="prose">{{ $competition->description }}</p>
    @endif
    <x-status />
    @foreach (['entry_id', 'geo_gallery_id', 'license'] as $field)
        @error($field) <p class="alert alert--error" role="alert">{{ $message }}</p> @enderror
    @endforeach

    @if ($enterable->isNotEmpty())
        <form class="form card" method="POST" action="{{ route('competitions.entries.store', $competition) }}">
            @csrf
            <div class="field">
                <label class="field__label" for="geo_gallery_id">{{ __('Enter one of your galleries') }}</label>
                <select class="field__input" id="geo_gallery_id" name="geo_gallery_id" required>
                    @foreach ($enterable as $gallery)
                        <option value="{{ $gallery->id }}">{{ $gallery->title }}</option>
                    @endforeach
                </select>
            </div>
            <details class="license">
                <summary class="license__title">{{ __('Photo licence') }}</summary>
                @include('competitions.license')
            </details>
            <label class="checkbox">
                <input class="checkbox__input" type="checkbox" name="license" value="1" required>
                <span>{{ __('I accept the photo licence: the photos of this gallery become shared property with Geo Galleries, which may sell them; I receive a share of every sale.') }}</span>
            </label>
            <button class="button" type="submit">{{ __('Enter competition') }}</button>
        </form>
    @endif

    @if ($competition->isOpen())
        <p>
            @auth
                {{ $myVote ? __('You have voted. Thank you!') : __('You have one vote in this competition. You cannot vote for your own gallery.') }}
            @else
                <a href="{{ route('login') }}">{{ __('Log in to vote.') }}</a>
            @endauth
        </p>
    @endif

    @if ($entries->isEmpty())
        <p>{{ __('No galleries have entered yet.') }}</p>
    @else
        <div class="gallery-grid">
            @foreach ($entries as $entry)
                <div class="entry @if ($myVote === $entry->id) entry--voted @endif">
                    @if ($showResults)
                        <p class="entry__rank">#{{ $loop->iteration }} · {{ trans_choice(':count vote|:count votes', $entry->votes_count, ['count' => $entry->votes_count]) }}</p>
                    @endif
                    @include('partials.gallery-card', ['gallery' => $entry->gallery, 'url' => route('competitions.galleries.show', [$competition, $entry->gallery])])
                    @if ($competition->isOpen() && auth()->check() && ! $myVote && $entry->gallery->user_id !== auth()->id())
                        <form method="POST" action="{{ route('competitions.votes.store', $competition) }}">
                            @csrf
                            <input type="hidden" name="entry_id" value="{{ $entry->id }}">
                            <button class="button button--success button--block" type="submit">{{ __('Vote for :title', ['title' => $entry->gallery->title]) }}</button>
                        </form>
                    @elseif ($myVote === $entry->id)
                        <p class="entry__voted">{{ __('Your vote') }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
@endsection

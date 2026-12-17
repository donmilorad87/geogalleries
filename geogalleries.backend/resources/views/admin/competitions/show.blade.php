@extends('layouts.admin')

@section('title', $competition->title)

@section('content')
    <p><a href="{{ route('admin.competitions.index') }}">&larr; {{ __('Competitions') }}</a></p>
    <header class="page-header">
        <div>
            <h2 class="page-header__title">{{ $competition->title }}</h2>
            <p class="row-list__meta">@include('competitions.dates')</p>
        </div>
        <span class="badge badge--{{ $competition->state() }}">{{ __('competition.'.$competition->state()) }}</span>
        <a class="button button--ghost" href="{{ route('admin.competitions.edit', $competition) }}">{{ __('Edit') }}</a>
    </header>
    <x-status />

    <table class="table">
        <caption class="visually-hidden">{{ __('Galleries in this competition') }}</caption>
        <thead>
            <tr><th scope="col">#</th><th scope="col">{{ __('Gallery') }}</th><th scope="col">{{ __('Author') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col">{{ __('Votes') }}</th><th scope="col"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr>
        </thead>
        <tbody>
            @forelse ($entries as $entry)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td><a href="{{ route('galleries.show', $entry->gallery) }}">{{ $entry->gallery->title }}</a></td>
                    <td>{{ $entry->gallery->user->username }}</td>
                    <td>@include('partials.status-badge', ['status' => $entry->gallery->status])</td>
                    <td>{{ $entry->votes_count }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.competitions.entries.destroy', [$competition, $entry]) }}" data-confirm="{{ __('Remove this gallery and its votes from the competition?') }}">
                            @csrf
                            @method('DELETE')
                            <button class="button button--danger button--small" type="submit">{{ __('Remove') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">{{ __('No galleries have entered yet.') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <form class="form form--inline" method="POST" action="{{ route('admin.competitions.destroy', $competition) }}" data-confirm="{{ __('Delete this competition with all its entries and votes?') }}">
        @csrf
        @method('DELETE')
        <button class="button button--danger" type="submit">{{ __('Delete competition') }}</button>
    </form>
@endsection

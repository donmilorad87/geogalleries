@extends('layouts.admin')

@section('title', __('Competitions'))

@section('content')
    <x-status />
    <section class="card" aria-labelledby="competitions-title">
        <header class="page-header">
            <h2 class="card__title page-header__title" id="competitions-title">{{ __('Competitions') }}</h2>
            <a class="button" href="{{ route('admin.competitions.create') }}">{{ __('New competition') }}</a>
        </header>
        <ul class="row-list">
            @forelse ($competitions as $competition)
                <li class="row-list__item">
                    <div class="row-list__main">
                        <a class="row-list__title" href="{{ route('admin.competitions.show', $competition) }}">{{ $competition->title }}</a>
                        <span class="row-list__meta">@include('competitions.dates') · {{ trans_choice(':count gallery|:count galleries', $competition->entries_count, ['count' => $competition->entries_count]) }}</span>
                    </div>
                    <span class="badge badge--{{ $competition->state() }}">{{ __('competition.'.$competition->state()) }}</span>
                </li>
            @empty
                <li>{{ __('No competitions yet.') }}</li>
            @endforelse
        </ul>
    </section>
@endsection

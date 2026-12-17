@extends('layouts.app')

@section('title', __('Competitions'))

@section('content')
    <h2>{{ __('Competitions') }}</h2>
    @if ($competitions->isEmpty())
        <p>{{ __('No competitions yet.') }}</p>
    @else
        <ul class="row-list">
            @foreach ($competitions as $competition)
                <li class="row-list__item">
                    <div class="row-list__main">
                        <a class="row-list__title" href="{{ route('competitions.show', $competition) }}">{{ $competition->title }}</a>
                        <span class="row-list__meta">
                            @include('competitions.dates')
                            · {{ trans_choice(':count gallery|:count galleries', $competition->entries_count, ['count' => $competition->entries_count]) }}
                        </span>
                    </div>
                    <span class="badge badge--{{ $competition->state() }}">{{ __('competition.'.$competition->state()) }}</span>
                </li>
            @endforeach
        </ul>
        @include('partials.pager', ['paginator' => $competitions])
    @endif
@endsection

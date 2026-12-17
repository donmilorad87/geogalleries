@extends('layouts.app')

@section('title', __('Galleries'))
@section('heading', __('Geo Galleries').' — '.__('Photo galleries of places, each pinned on the map.'))
@section('description', __('Photo galleries of places, each pinned on the map.'))

@section('content')
    @if ($galleries->isEmpty())
        <p>{{ __('No galleries have been published yet.') }}</p>
    @else
        <div class="gallery-grid">
            @foreach ($galleries as $gallery)
                @include('partials.gallery-card')
            @endforeach
        </div>
        @include('partials.pager', ['paginator' => $galleries])
    @endif
@endsection

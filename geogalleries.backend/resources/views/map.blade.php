@extends('layouts.app')

@section('title', __('Map'))
@section('description', __('Every place of every gallery on one map.'))
@section('main-class', 'site-main--wide site-main--flush')

@push('vite')
    @vite('resources/js/map.js')
@endpush

@section('content')
    <div class="big-map" data-big-map data-source="{{ route('api.map') }}" role="region" aria-label="{{ __('Map of all galleries') }}"></div>
    <p class="big-map__status" data-big-map-status aria-live="polite"></p>
@endsection

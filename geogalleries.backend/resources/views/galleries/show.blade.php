@extends('layouts.app')

@section('title', $gallery->title)
@section('description', \Illuminate\Support\Str::limit((string) $gallery->description, 155))
@section('main-class', 'site-main--wide')

@section('content')
    @isset($competition)
        <p><a href="{{ route('competitions.show', $competition) }}">&larr; {{ $competition->title }}</a></p>
    @endisset
    @unless ($gallery->isPublished())
        <p class="alert alert--info">{{ __('Preview: only you and the admins can see this gallery until it is published.') }}</p>
    @endunless
    {{-- The viewer starts on this gallery; its story carousel moves between all published galleries. --}}
    <div class="geo-inline" data-geoviewer data-start="{{ $viewer['start'] }}"></div>
    <script type="application/json" id="viewer-paging">{!! json_encode($viewer['paging'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) !!}</script>
    <script type="application/json" id="viewer-galleries">{!! json_encode($viewer['galleries'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

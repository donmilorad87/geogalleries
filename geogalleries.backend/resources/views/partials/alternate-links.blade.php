{{-- Pages with an address per language: canonical (this language) + hreflang for every language version. --}}
@php($route = request()->route())
@if ($route && ($canonical = \App\Support\LocalizedRoutes::urlFor($route, app()->getLocale())))
    <link rel="canonical" href="{{ $canonical }}">
    @foreach (\App\Support\LocalizedRoutes::locales() as $locale)
        @if (array_key_exists($locale, \App\Models\Language::active()))
            <link rel="alternate" hreflang="{{ $locale }}" href="{{ \App\Support\LocalizedRoutes::urlFor($route, $locale) }}">
        @endif
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ \App\Support\LocalizedRoutes::urlFor($route, \App\Support\LocalizedRoutes::FALLBACK) }}">
@endif

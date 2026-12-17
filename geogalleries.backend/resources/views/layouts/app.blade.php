<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Before first paint, so the page never flashes the other theme: saved choice, else the OS setting. --}}
    <script>
        try {
            document.documentElement.dataset.theme = localStorage.getItem('theme')
                || (matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
        } catch (error) {
            document.documentElement.dataset.theme = 'dark';
        }
    </script>
    @include('partials.alternate-links')
    <title>@hasSection('title')@yield('title') · @endif{{ __('Geo Galleries') }}</title>
    @hasSection('description')<meta name="description" content="@yield('description')">@endif
    <x-gdpr::consent-mode />
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('vite')
</head>
<body class="page @yield('body-class')">
    {{-- Background photo (body::before): "Reka Temštica" by Bojana Matić, CC BY-SA 4.0, https://commons.wikimedia.org/wiki/File:Reka_Tem%C5%A1tica.jpg --}}
    <a class="skip-link" href="#main">{{ __('Skip to content') }}</a>

    <header class="site-header">
        <div class="site-header__inner">
            <a class="site-header__brand" href="{{ route('galleries.index') }}">{{ __('Geo Galleries') }}</a>
            <nav class="site-nav" aria-label="{{ __('Main') }}">
                <ul class="site-nav__list">
                    <li><a class="site-nav__link" href="{{ route('galleries.index') }}" @if (request()->routeIs('home', 'galleries.index')) aria-current="page" @endif>{{ __('Galleries') }}</a></li>
                    <li><a class="site-nav__link" href="{{ route('map') }}" @if (request()->routeIs('map')) aria-current="page" @endif>{{ __('Map') }}</a></li>
                    <li><a class="site-nav__link" href="{{ route('competitions.index') }}" @if (request()->routeIs('competitions.*')) aria-current="page" @endif>{{ __('Competitions') }}</a></li>
                    <li><a class="site-nav__link" href="{{ route('store.index') }}" @if (request()->routeIs('store.*', 'purchases.*')) aria-current="page" @endif>{{ __('Store') }}</a></li>
                    @auth
                        <li><a class="site-nav__link" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard', 'galleries.edit', 'galleries.create', 'places.*')) aria-current="page" @endif>{{ __('My galleries') }}</a></li>
                        @unless (auth()->user()->is_site) {{-- an admin working as the site account (ActAsSiteAccount) --}}
                            <li><a class="site-nav__link" href="{{ route('gdpr.privacy.index') }}" @if (request()->routeIs('gdpr.privacy.*')) aria-current="page" @endif>{{ __('Privacy') }}</a></li>
                            <li>
                                <form class="site-nav__form" method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="site-nav__link site-nav__button" type="submit">{{ __('Log out') }}</button>
                                </form>
                            </li>
                        @endunless
                    @elseauth('admin')
                    @else
                        <li><a class="site-nav__link" href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>{{ __('Log in') }}</a></li>
                        <li><a class="site-nav__link" href="{{ route('register') }}" @if (request()->routeIs('register')) aria-current="page" @endif>{{ __('Register') }}</a></li>
                    @endauth
                    @auth('admin')
                        <li><a class="site-nav__link" href="{{ route('admin.index') }}">{{ __('Admin') }}</a></li>
                    @endauth
                    <li>
                        <button class="site-nav__link site-nav__button theme-toggle" type="button" data-theme-toggle
                            data-label-light="{{ __('Switch to light theme') }}" data-label-dark="{{ __('Switch to dark theme') }}"
                            aria-label="{{ __('Switch to light theme') }}" title="{{ __('Switch to light theme') }}"></button>
                    </li>
                    <li>@include('partials.language-menu')</li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="main" class="site-main @yield('main-class')" tabindex="-1">
        {{-- One h1 per page, for SEO and screen readers; visually hidden (display:none would hide it from both). --}}
        <h1 class="hero__title">@hasSection('heading')@yield('heading')@elseif (View::hasSection('title'))@yield('title')@else{{ __('Geo Galleries') }}@endif</h1>
        @yield('content')
    </main>

    <footer class="site-footer">
        <p class="site-footer__text">&copy; {{ date('Y') }} <span class="site-footer__brand">{{ __('Geo Galleries') }}</span></p>
        <nav class="site-footer__links" aria-label="{{ __('Legal') }}">
            <a href="{{ route('faq') }}">{{ __('FAQ') }}</a>
            <a href="{{ route('gdpr.policy.show', 'terms') }}">{{ __('Terms and Conditions') }}</a>
            <a href="{{ route('gdpr.policy.show', 'privacy') }}">{{ __('Privacy policy') }}</a>
            <a href="{{ route('gdpr.policy.show', 'cookies') }}">{{ __('Cookie policy') }}</a>
            <button class="site-footer__link-button" type="button" data-gdpr-consent-open>{{ __('Cookie settings') }}</button>
            <a href="{{ route('gdpr.request.create') }}">{{ __('Privacy request') }}</a>
        </nav>

    </footer>

    <x-gdpr::banner />

    {{-- Strings for the vanilla JS components (resources/js/lib/i18n.js). --}}
    @php
        $i18n = [
            'close' => __('Close'),
            'previous' => __('Previous'),
            'next' => __('Next'),
            'photoOf' => __('Photo :current of :total'),
            'places' => __('Places'),
            'photos' => __('Photos'),
            'galleries' => __('Galleries'),
            'map' => __('Map'),
            'by' => __('by :author'),
            'altitude' => __('Altitude'),
            'coordinates' => __('Coordinates'),
            'loading' => __('Loading…'),
            'loadFailed' => __('Could not load this gallery. Please try again.'),
            'openGallery' => __('Open gallery page'),
            'noPhotos' => __('No photos yet.'),
            'locationUnavailable' => __('Your location is not available.'),
            'counter' => __(':current / :total'),
            'download' => __('Download'),
            'slideshow' => __('Slideshow'),
            'fullscreen' => __('Full screen'),
            'exitFullscreen' => __('Exit full screen'),
            'uploadTooLarge' => __('These photos are too large together (:size MB). Upload at most 240 MB at a time.'),
            'previousGallery' => __('Previous gallery: :title'),
            'nextGallery' => __('Next gallery: :title'),
            'zoom' => __('Zoom'),
            'thumbnails' => __('Thumbnails'),
            'share' => __('Share'),
            'linkCopied' => __('Link copied.'),
            'photoBy' => __('Photo:'),
            'photoCredits' => __('Photo credits'),
            'photoSource' => __('Photo :number by :author on Wikimedia Commons'),
            'latitude' => __('Latitude'),
            'longitude' => __('Longitude'),
            'venues' => __('Where to eat and stay'),
            'website' => __('Website'),
        ];
    @endphp
    <script type="application/json" id="i18n">{!! json_encode($i18n, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
</body>
</html>

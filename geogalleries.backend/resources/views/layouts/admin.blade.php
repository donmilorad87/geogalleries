<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <script>
        try {
            document.documentElement.dataset.theme = localStorage.getItem('theme')
                || (matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
        } catch (error) {
            document.documentElement.dataset.theme = 'dark';
        }
    </script>
    <title>@hasSection('title')@yield('title') · @endif{{ __('Admin') }} · {{ __('Geo Galleries') }}</title>
    @vite(['resources/scss/admin.scss', 'resources/js/admin.js'])
    @stack('vite')
</head>
{{-- The admin portal: its own clean dashboard (sidebar + topbar), not the public site's look. --}}
<body class="admin">
    <a class="skip-link" href="#main">{{ __('Skip to content') }}</a>

    <aside class="admin-sidebar" id="admin-sidebar" data-admin-sidebar>
        <a class="admin-sidebar__brand" href="{{ route('admin.index') }}">{{ __('Geo Galleries') }} <span class="admin-sidebar__tag">{{ __('Admin') }}</span></a>
        @include('admin.nav')
    </aside>

    <div class="admin-shell">
        <header class="admin-topbar">
            <button class="admin-topbar__menu" type="button" aria-controls="admin-sidebar" aria-expanded="false" data-admin-menu>
                <span class="visually-hidden">{{ __('Menu') }}</span>
            </button>
            <p class="admin-topbar__title">@yield('title', __('Admin'))</p>
            <div class="admin-topbar__actions">
                <a class="admin-topbar__link" href="{{ route('galleries.index') }}">{{ __('View site') }}</a>
                <button class="admin-topbar__link theme-toggle" type="button" data-theme-toggle
                    data-label-light="{{ __('Switch to light theme') }}" data-label-dark="{{ __('Switch to dark theme') }}"
                    aria-label="{{ __('Switch to light theme') }}" title="{{ __('Switch to light theme') }}"></button>
                <span class="admin-topbar__user">{{ auth('admin')->user()->username }}</span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="admin-topbar__link" type="submit">{{ __('Log out') }}</button>
                </form>
            </div>
        </header>

        <main id="main" class="admin-main" tabindex="-1">
            <h1 class="admin-main__title">@hasSection('heading') @yield('heading') @else @yield('title', __('Admin')) @endif</h1>
            @yield('content')
        </main>
    </div>
</body>
</html>

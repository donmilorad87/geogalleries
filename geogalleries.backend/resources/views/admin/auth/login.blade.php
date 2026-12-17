<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <script>
        try {
            document.documentElement.dataset.theme = localStorage.getItem('theme')
                || (matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
        } catch (error) {
            document.documentElement.dataset.theme = 'dark';
        }
    </script>
    <title>{{ __('Log in') }} · {{ __('Admin') }} · {{ __('Geo Galleries') }}</title>
    @vite(['resources/scss/admin.scss', 'resources/js/admin.js'])
</head>
{{-- The admin portal's own sign-in (guard "admin"): not the site's login, and no site navigation. --}}
<body class="admin admin-login">
    <main id="main" class="admin-login__main">
        <section class="card admin-login__card" aria-labelledby="admin-login-title">
            <p class="admin-login__brand">{{ __('Geo Galleries') }} <span class="admin-sidebar__tag">{{ __('Admin') }}</span></p>
            <h1 class="card__title" id="admin-login-title">{{ __('Log in') }}</h1>
            <x-status />
            <form class="form" method="POST" action="{{ route('admin.login.store') }}">
                @csrf
                <x-field name="login" :label="__('Username or email')" required autocomplete="username" />
                <x-field name="password" :label="__('Password')" type="password" required autocomplete="current-password" />
                <label class="checkbox">
                    <input class="checkbox__input" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>{{ __('Remember me') }}</span>
                </label>
                <button class="button button--block" type="submit">{{ __('Log in') }}</button>
            </form>
            <p class="card__footer"><a href="{{ route('galleries.index') }}">&larr; {{ __('View site') }}</a></p>
        </section>
    </main>
</body>
</html>

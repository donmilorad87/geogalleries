@extends('layouts.app')

@section('title', __('Login'))
@section('main-class', 'site-main--narrow')

@section('content')
    <section class="card" aria-labelledby="login-title">
        <h2 class="card__title" id="login-title">{{ __('Log in') }}</h2>
        <x-status />
        <form class="form" method="POST" action="{{ route('login') }}">
            @csrf
            <x-field name="login" :label="__('Username or email')" required autocomplete="username" />
            <x-field name="password" :label="__('Password')" type="password" required autocomplete="current-password" />
            <div class="form__row">
                <label class="checkbox">
                    <input class="checkbox__input" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>{{ __('Remember me') }}</span>
                </label>
                <a href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
            </div>
            <button class="button button--block" type="submit">{{ __('Log in') }}</button>
        </form>
        <p class="card__footer">{{ __('No account yet?') }} <a href="{{ route('register') }}">{{ __('Register') }}</a></p>
    </section>
@endsection

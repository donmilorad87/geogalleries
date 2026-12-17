@extends('layouts.app')

@section('title', __('Register'))
@section('main-class', 'site-main--narrow')

@section('content')
    <section class="card" aria-labelledby="register-title">
        <h2 class="card__title" id="register-title">{{ __('Create your account') }}</h2>
        <form class="form" method="POST" action="{{ route('register') }}" novalidate>
            @csrf
            <x-field name="username" :label="__('Username')" required autocomplete="username" minlength="3" maxlength="32"
                :hint="__('3–32 characters: letters, numbers, dot, dash or underscore. Shown as the author of your galleries.')" />
            <x-field name="email" :label="__('Email')" type="email" required autocomplete="email" />
            <x-field name="password" :label="__('Password')" type="password" required autocomplete="new-password" />
            <x-field name="password_confirmation" :label="__('Confirm password')" type="password" required autocomplete="new-password" />
            <x-gdpr::registration-consents />
            <button class="button button--block" type="submit">{{ __('Register') }}</button>
        </form>
        <p class="card__footer">{{ __('Already registered?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a></p>
    </section>
@endsection

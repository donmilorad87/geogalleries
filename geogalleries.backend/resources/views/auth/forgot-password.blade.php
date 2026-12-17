@extends('layouts.app')

@section('title', __('Forgot password'))
@section('main-class', 'site-main--narrow')

@section('content')
    <section class="card" aria-labelledby="forgot-title">
        <h2 class="card__title" id="forgot-title">{{ __('Reset your password') }}</h2>
        <p>{{ __('Enter your email and we will send you a link to choose a new password.') }}</p>
        <x-status />
        <form class="form" method="POST" action="{{ route('password.email') }}">
            @csrf
            <x-field name="email" :label="__('Email')" type="email" required autocomplete="email" />
            <button class="button button--block" type="submit">{{ __('Email reset link') }}</button>
        </form>
        <p class="card__footer"><a href="{{ route('login') }}">{{ __('Back to login') }}</a></p>
    </section>
@endsection

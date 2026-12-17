@extends('layouts.app')

@section('title', __('Choose a new password'))
@section('main-class', 'site-main--narrow')

@section('content')
    <section class="card" aria-labelledby="reset-title">
        <h2 class="card__title" id="reset-title">{{ __('Choose a new password') }}</h2>
        <form class="form" method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-field name="email" :label="__('Email')" type="email" :value="$email" required autocomplete="email" />
            <x-field name="password" :label="__('New password')" type="password" required autocomplete="new-password" />
            <x-field name="password_confirmation" :label="__('Confirm new password')" type="password" required autocomplete="new-password" />
            <button class="button button--block" type="submit">{{ __('Reset password') }}</button>
        </form>
    </section>
@endsection

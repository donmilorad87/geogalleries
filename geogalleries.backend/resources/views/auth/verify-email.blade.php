@extends('layouts.app')

@section('title', __('Activate your account'))
@section('main-class', 'site-main--narrow')

@section('content')
    <section class="card" aria-labelledby="verify-title">
        <h2 class="card__title" id="verify-title">{{ __('Activate your account') }}</h2>
        <p>{{ __('We sent an activation link to :email. Click it to start creating galleries.', ['email' => auth()->user()->email]) }}</p>
        <x-status />
        <form class="form" method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="button button--block" type="submit">{{ __('Send the link again') }}</button>
        </form>
    </section>
@endsection

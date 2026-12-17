@extends('layouts.admin')

@section('title', __('Admins'))

@section('content')
    <x-status />
    <p class="field__hint">{{ __('Admin accounts sign in only to the admin portal, at :url. They are not site accounts: the site\'s own galleries belong to the Geo Galleries account.', ['url' => route('admin.login')]) }}</p>

    <ol class="row-list">
        @foreach ($admins as $admin)
            <li class="row-list__item">
                <div class="row-list__main">
                    <span class="row-list__title">{{ $admin->username }}</span>
                    <span class="row-list__meta">{{ $admin->email }}</span>
                </div>
                @unless (auth('admin')->user()->is($admin))
                    <form method="POST" action="{{ route('admin.admins.destroy', $admin) }}" data-confirm="{{ __('Remove the admin :name?', ['name' => $admin->username]) }}">
                        @csrf @method('DELETE')
                        <button class="button button--danger button--small" type="submit">{{ __('Remove') }}</button>
                    </form>
                @endunless
            </li>
        @endforeach
    </ol>

    <section class="card" aria-labelledby="add-admin-title">
        <h2 class="card__title" id="add-admin-title">{{ __('Add an admin') }}</h2>
        <form class="form" method="POST" action="{{ route('admin.admins.store') }}">
            @csrf
            <x-field name="username" :label="__('Username')" required autocomplete="off" />
            <x-field name="email" :label="__('Email')" type="email" required autocomplete="off" />
            <x-field name="password" :label="__('Password')" type="password" required autocomplete="new-password" />
            <x-field name="password_confirmation" :label="__('Confirm password')" type="password" required autocomplete="new-password" />
            <button class="button" type="submit">{{ __('Add admin') }}</button>
        </form>
    </section>
@endsection

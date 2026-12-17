@extends('layouts.admin')

@section('title', $user->username)

@section('content')
    <p><a href="{{ route('admin.users.index') }}">&larr; {{ __('Users') }}</a></p>
    <header class="page-header">
        <h2 class="page-header__title">{{ $user->username }}</h2>
        @include('admin.users.badges')
    </header>
    <x-status />
    @error('restore') <p class="alert alert--error" role="alert">{{ $message }}</p> @enderror

    @if ($user->anonymised_at)
        {{-- GDPR erasure kept the row for the payment records; the real identity is decrypted for admins only. --}}
        <section class="card" aria-labelledby="anonymised-title">
            <h3 class="card__title" id="anonymised-title">{{ __('Anonymised') }} {{ $user->anonymised_at->format('Y-m-d H:i') }}</h3>
            <dl class="details">
                <dt>{{ __('Username') }}</dt><dd>{{ $user->anonymised_identity['username'] ?? '' }}</dd>
                <dt>{{ __('E-mail') }}</dt><dd>{{ $user->anonymised_identity['email'] ?? '' }}</dd>
            </dl>
            <form method="POST" action="{{ route('admin.users.restore', $user) }}" data-confirm="{{ __('Restore this account with its real name and e-mail? Its erased galleries, places to eat or stay and votes do not come back.') }}">
                @csrf
                <button class="button button--ghost" type="submit">{{ __('Restore account') }}</button>
            </form>
        </section>
    @endif

    <section class="card" aria-labelledby="account-title">
        <h3 class="card__title" id="account-title">{{ __('Account') }}</h3>
        <dl class="details">
            <dt>{{ __('E-mail') }}</dt><dd>{{ $user->email }}</dd>
            <dt>{{ __('Registered') }}</dt><dd>{{ $user->created_at->format('Y-m-d H:i') }}</dd>
            <dt>{{ __('E-mail verified') }}</dt><dd>{{ $user->email_verified_at?->format('Y-m-d H:i') ?? __('No') }}</dd>
            <dt>{{ __('Votes') }}</dt><dd>{{ $user->votes_count }}</dd>
            @if ($user->blocked_at)
                <dt>{{ __('Blocked') }}</dt><dd>{{ $user->blocked_at->format('Y-m-d H:i') }}</dd>
            @endif
        </dl>

        @unless ($user->is_site || $user->anonymised_at) {{-- the site account owns the site's galleries: never blocked or deleted --}}
            <div class="table__actions">
                @if ($user->blocked_at)
                    <form method="POST" action="{{ route('admin.users.unblock', $user) }}">
                        @csrf @method('DELETE')
                        <button class="button button--ghost" type="submit">{{ __('Unblock') }}</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.users.block', $user) }}" data-confirm="{{ __('Block :name? They cannot log in and their galleries are hidden.', ['name' => $user->username]) }}">
                        @csrf
                        <button class="button button--ghost" type="submit">{{ __('Block') }}</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="{{ __('Delete :name with all their galleries, photos and votes? This cannot be undone.', ['name' => $user->username]) }}">
                    @csrf @method('DELETE')
                    <button class="button button--danger" type="submit">{{ __('Delete account') }}</button>
                </form>
            </div>
        @endunless
    </section>

    <section class="card" aria-labelledby="user-galleries-title">
        <h3 class="card__title" id="user-galleries-title">{{ __('Galleries') }} ({{ $galleries->count() }})</h3>
        <ul class="row-list">
            @forelse ($galleries as $gallery)
                <li class="row-list__item">
                    <div class="row-list__main">
                        <a class="row-list__title" href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a>
                        <span class="row-list__meta">{{ trans_choice(':count place|:count places', $gallery->places_count, ['count' => $gallery->places_count]) }}</span>
                    </div>
                    @include('partials.status-badge', ['status' => $gallery->status])
                    <a class="button button--ghost button--small" href="{{ route('galleries.edit', $gallery) }}">{{ __('Edit') }}</a>
                </li>
            @empty
                <li>{{ __('No galleries yet.') }}</li>
            @endforelse
        </ul>
    </section>
@endsection

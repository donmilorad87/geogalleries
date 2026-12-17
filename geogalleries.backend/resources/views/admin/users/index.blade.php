@extends('layouts.admin')

@section('title', __('Users'))

@section('content')
    <header class="page-header">
        <h2 class="page-header__title">{{ __('Users') }} ({{ $users->total() }})</h2>
    </header>
    <x-status />

    <form class="form form--inline admin-filter" method="GET" action="{{ route('admin.users.index') }}" role="search">
        <x-field name="q" :label="__('Search username or e-mail')" type="search" :value="$filters['q'] ?? ''" maxlength="100" />
        <div class="field">
            <label class="field__label" for="filter">{{ __('Show') }}</label>
            <select class="field__input" id="filter" name="filter">
                <option value="">{{ __('All') }}</option>
                @foreach ($filterOptions as $option)
                    <option value="{{ $option }}" @selected(($filters['filter'] ?? '') === $option)>{{ __('users.'.$option) }}</option>
                @endforeach
            </select>
        </div>
        <button class="button button--ghost" type="submit">{{ __('Filter') }}</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('Username') }}</th>
                    <th scope="col">{{ __('E-mail') }}</th>
                    <th scope="col">{{ __('Registered') }}</th>
                    <th scope="col">{{ __('Galleries') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td><a href="{{ route('admin.users.show', $user) }}">{{ $user->username }}</a></td>
                        <td>{{ $user->email }}</td>
                        <td><time datetime="{{ $user->created_at->toIso8601String() }}">{{ $user->created_at->format('Y-m-d') }}</time></td>
                        <td>{{ $user->galleries_count }}</td>
                        <td>@include('admin.users.badges')</td>
                    </tr>
                @empty
                    <tr><td colspan="5">{{ __('No users match.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['paginator' => $users])
@endsection

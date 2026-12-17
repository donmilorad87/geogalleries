@extends('layouts.admin')

@section('title', __('Places to eat and stay'))

@section('content')
    <x-status />
    @foreach (['listing_pricing', 'paid_until'] as $field)
        @error($field) <p class="alert alert--error" role="alert">{{ $message }}</p> @enderror
    @endforeach

    <section class="card" aria-labelledby="listing-title">
        <h2 class="card__title" id="listing-title">{{ __('Listing pricing') }}</h2>
        <form class="form form--inline" method="POST" action="{{ route('admin.venues.listing') }}">
            @csrf
            @method('PUT')
            <div class="field">
                <label class="field__label" for="listing_pricing">{{ __('Restaurants and places to stay are listed') }}</label>
                <select class="field__input" id="listing_pricing" name="listing_pricing">
                    <option value="free" @selected($listing === 'free')>{{ __('Free') }}</option>
                    {{-- Prepared: when paid listings start, only venues with a future "paid until" date are shown. --}}
                    <option value="paid" disabled>{{ __('Paid (coming later)') }}</option>
                </select>
            </div>
            <button class="button button--ghost" type="submit">{{ __('Save') }}</button>
        </form>
    </section>

    <form class="form form--inline admin-filter" method="GET" action="{{ route('admin.venues.index') }}" role="search">
        <x-field name="q" :label="__('Search name')" type="search" :value="$filters['q'] ?? ''" maxlength="100" />
        <div class="field">
            <label class="field__label" for="status">{{ __('Status') }}</label>
            <select class="field__input" id="status" name="status">
                <option value="">{{ __('All') }}</option>
                @foreach (\App\Models\Venue::STATUSES as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('status.'.$status) }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label class="field__label" for="type">{{ __('Type') }}</label>
            <select class="field__input" id="type" name="type">
                <option value="">{{ __('All') }}</option>
                @foreach (\App\Models\Venue::TYPES as $type)
                    <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ __('venue.'.$type) }}</option>
                @endforeach
            </select>
        </div>
        <button class="button button--ghost" type="submit">{{ __('Filter') }}</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('Name') }}</th>
                    <th scope="col">{{ __('Type') }}</th>
                    <th scope="col">{{ __('Owner') }}</th>
                    <th scope="col">{{ __('Galleries') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                    <th scope="col">{{ __('Paid until') }}</th>
                    <th scope="col">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($venues as $venue)
                    <tr>
                        <td><a href="{{ route('venues.edit', $venue) }}">{{ $venue->name }}</a></td>
                        <td>{{ __('venue.'.$venue->type) }}</td>
                        <td><a href="{{ route('admin.users.show', $venue->user) }}">{{ $venue->user->username }}</a></td>
                        <td>{{ $venue->galleries_count }}</td>
                        <td>@include('partials.status-badge', ['status' => $venue->status])</td>
                        <td>
                            <form class="form--inline" method="POST" action="{{ route('admin.venues.paid', $venue) }}">
                                @csrf
                                @method('PUT')
                                <label class="visually-hidden" for="paid-{{ $venue->id }}">{{ __('Paid until') }}</label>
                                <input class="field__input" id="paid-{{ $venue->id }}" type="date" name="paid_until" value="{{ $venue->paid_until?->toDateString() }}">
                                <button class="button button--ghost button--small" type="submit">{{ __('Save') }}</button>
                            </form>
                        </td>
                        <td class="table__actions">
                            @if ($venue->status !== 'published')
                                <form method="POST" action="{{ route('admin.venues.approve', $venue) }}">@csrf<button class="button button--success button--small" type="submit">{{ __('Publish') }}</button></form>
                            @endif
                            @if ($venue->status !== 'rejected')
                                <form method="POST" action="{{ route('admin.venues.reject', $venue) }}">@csrf<button class="button button--danger button--small" type="submit">{{ __('Reject') }}</button></form>
                            @endif
                            <form method="POST" action="{{ route('venues.destroy', $venue) }}" data-confirm="{{ __('Delete this place to eat or stay?') }}">
                                @csrf
                                @method('DELETE')
                                <button class="button button--ghost button--small" type="submit">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">{{ __('No places to eat and stay yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['paginator' => $venues])
@endsection

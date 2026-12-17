@extends('layouts.admin')

@php($editing = $competition->exists)
@section('title', $editing ? $competition->title : __('New competition'))
@section('main-class', 'site-main--narrow')

@section('content')
    <section class="card" aria-labelledby="competition-form-title">
        <h2 class="card__title" id="competition-form-title">{{ $editing ? __('Edit competition') : __('New competition') }}</h2>
        <form class="form" method="POST" action="{{ $editing ? route('admin.competitions.update', $competition) : route('admin.competitions.store') }}">
            @csrf
            @if ($editing) @method('PUT') @endif
            <x-field name="title" :label="__('Title')" :value="$competition->title" required maxlength="120" />
            <x-textarea name="description" :label="__('Description')" :value="$competition->description" maxlength="5000" />
            <x-field name="starts_at" :label="__('Voting starts (UTC)')" type="datetime-local" :value="$competition->starts_at?->format('Y-m-d\TH:i')" required />
            <x-field name="ends_at" :label="__('Voting ends (UTC)')" type="datetime-local" :value="$competition->ends_at?->format('Y-m-d\TH:i')" required />
            <button class="button button--block" type="submit">{{ $editing ? __('Save') : __('Create competition') }}</button>
        </form>
    </section>
@endsection

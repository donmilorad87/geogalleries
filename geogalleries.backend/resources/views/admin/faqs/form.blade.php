@extends('layouts.admin')

@php($editing = $faq->exists)
@section('title', $editing ? __('Edit question') : __('Add a question'))
@section('main-class', 'site-main--narrow')

@section('content')
    <section class="card" aria-labelledby="faq-form-title">
        <h2 class="card__title" id="faq-form-title">{{ $editing ? __('Edit question') : __('Add a question') }}</h2>
        <form class="form" method="POST" action="{{ $editing ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="field">
                <label class="field__label" for="locale">{{ __('Language') }}</label>
                <select class="field__input" id="locale" name="locale" required>
                    @foreach ($languages as $code => $name)
                        <option value="{{ $code }}" @selected(old('locale', $faq->locale) === $code)>{{ $name }}</option>
                    @endforeach
                </select>
                @error('locale') <p class="field__error">{{ $message }}</p> @enderror
            </div>
            <x-field name="question" :label="__('Question')" :value="$faq->question" required maxlength="255" />
            <x-textarea name="answer" :label="__('Answer')" :value="$faq->answer" required maxlength="10000" />
            <x-field name="position" :label="__('Position (lower comes first)')" type="number" min="0" max="65535" :value="$faq->position ?? 0" />
            <button class="button button--block" type="submit">{{ __('Save') }}</button>
        </form>
    </section>
@endsection

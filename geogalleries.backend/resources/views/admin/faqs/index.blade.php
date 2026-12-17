@extends('layouts.admin')

@section('title', __('FAQ'))

@section('content')
    <header class="page-header">
        <h2 class="page-header__title">{{ __('FAQ') }}</h2>
        <a class="button" href="{{ route('admin.faqs.create', ['locale' => $locale]) }}">{{ __('Add a question') }}</a>
    </header>
    <x-status />

    <form class="form form--inline admin-filter" method="GET" action="{{ route('admin.faqs.index') }}">
        <div class="field">
            <label class="field__label" for="locale">{{ __('Language') }}</label>
            <select class="field__input" id="locale" name="locale">
                @foreach ($languages as $code => $name)
                    <option value="{{ $code }}" @selected($code === $locale)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <button class="button button--ghost" type="submit">{{ __('Show') }}</button>
    </form>
    <p class="field__hint">{{ __('Visitors whose language has no questions see the English ones.') }}</p>

    <ol class="row-list">
        @forelse ($faqs as $faq)
            <li class="row-list__item">
                <div class="row-list__main">
                    <span class="row-list__title">{{ $faq->question }}</span>
                    <span class="row-list__meta">{{ \Illuminate\Support\Str::limit($faq->answer, 140) }}</span>
                </div>
                <a class="button button--ghost button--small" href="{{ route('admin.faqs.edit', $faq) }}">{{ __('Edit') }}</a>
                <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" data-confirm="{{ __('Delete this question?') }}">
                    @csrf @method('DELETE')
                    <button class="button button--danger button--small" type="submit">{{ __('Delete') }}</button>
                </form>
            </li>
        @empty
            <li>{{ __('No questions yet.') }}</li>
        @endforelse
    </ol>
@endsection

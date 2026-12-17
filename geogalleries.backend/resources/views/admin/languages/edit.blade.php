@extends('layouts.admin')

@section('title', __('Translate: :language', ['language' => $language->name]))

@section('content')
    <p><a href="{{ route('admin.languages.index') }}">&larr; {{ __('Languages') }}</a></p>
    <header class="page-header">
        <h2 class="page-header__title">{{ __('Translate: :language', ['language' => $language->name]) }}</h2>
        <a class="button button--ghost button--small" href="{{ route('admin.languages.edit', ['language' => $language, 'missing' => $missingOnly ? null : 1]) }}">
            {{ $missingOnly ? __('Show all terms') : __('Show missing only') }}
        </a>
    </header>
    <x-status />
    <p class="field__hint">{{ __('Keep placeholders such as :name unchanged. Plural terms use | between forms, e.g. ":count place|:count places".') }}</p>

    @if ($rows->isEmpty())
        <p>{{ __('Everything is translated.') }}</p>
    @else
        <form class="form" method="POST" action="{{ route('admin.languages.update', $language) }}">
            @csrf
            @method('PUT')
            <table class="table translations">
                <thead><tr><th scope="col">{{ __('English') }}</th><th scope="col" lang="{{ $language->code }}">{{ $language->name }}</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td><label for="t-{{ $row['hash'] }}">{{ $row['english'] }}</label><br><small class="translations__key">{{ $row['key'] }}</small></td>
                            <td>
                                <textarea class="field__input translations__input" id="t-{{ $row['hash'] }}" name="translations[{{ $row['hash'] }}]"
                                    rows="{{ mb_strlen($row['english']) > 70 ? 3 : 1 }}" lang="{{ $language->code }}">{{ $row['value'] }}</textarea>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <button class="button" type="submit">{{ __('Save translations') }}</button>
        </form>
    @endif
@endsection

@extends('layouts.admin')

@section('title', __('Languages'))

@section('content')
    <p><a href="{{ route('admin.index') }}">&larr; {{ __('Admin') }}</a></p>
    <h2>{{ __('Languages') }}</h2>
    <x-status />

    <table class="table">
        <caption class="visually-hidden">{{ __('Languages') }}</caption>
        <thead>
            <tr><th scope="col">{{ __('Code') }}</th><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Translated') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr>
        </thead>
        <tbody>
            @foreach ($languages as $language)
                <tr>
                    <td>{{ $language->code }}</td>
                    <td lang="{{ $language->code }}">{{ $language->name }}</td>
                    <td>{{ $language->progress }}% <span class="visually-hidden">{{ __('of :count terms', ['count' => $total]) }}</span></td>
                    <td>{{ $language->is_active ? __('Active') : __('Inactive') }}</td>
                    <td class="table__actions">
                        @if ($language->code !== \App\Models\Language::SOURCE)
                            <a class="button button--small" href="{{ route('admin.languages.edit', $language) }}">{{ __('Translate') }}</a>
                            <form method="POST" action="{{ route('admin.languages.toggle', $language) }}">
                                @csrf
                                @method('PATCH')
                                <button class="button button--ghost button--small" type="submit">{{ $language->is_active ? __('Deactivate') : __('Activate') }}</button>
                            </form>
                            @unless ($language->code === config('app.locale'))
                                <form method="POST" action="{{ route('admin.languages.destroy', $language) }}" data-confirm="{{ __('Delete this language and all its translations?') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button button--danger button--small" type="submit">{{ __('Delete') }}</button>
                                </form>
                            @endunless
                        @else
                            {{ __('Source language') }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <section class="card" aria-labelledby="add-language">
        <h2 class="card__title" id="add-language">{{ __('Add a language') }}</h2>
        <form class="form" method="POST" action="{{ route('admin.languages.store') }}">
            @csrf
            <div class="form__row">
                <x-field name="code" :label="__('Code')" required maxlength="6" pattern="[a-z]{2,3}(-[A-Z]{2})?" :hint="__('ISO code, e.g. de, it, pt-BR')" />
                <x-field name="name" :label="__('Name')" required maxlength="60" :hint="__('In the language itself, e.g. Deutsch')" />
            </div>
            <button class="button" type="submit">{{ __('Add language') }}</button>
        </form>
    </section>
@endsection

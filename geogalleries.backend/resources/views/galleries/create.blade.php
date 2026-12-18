@extends('layouts.app')

@section('title', __('Create a gallery'))
@section('main-class', 'site-main--narrow')

@section('content')
    <section class="card" aria-labelledby="create-title">
        <h2 class="card__title" id="create-title">{{ __('Create a gallery') }}</h2>
        <p>{{ __('Start with a name, e.g. a mountain or a river. Next you add its places: each with photos and a spot on the map.') }}</p>
        <form class="form" method="POST" action="{{ route('galleries.store') }}">
            @csrf
            <x-field name="title" :label="__('Title')" required maxlength="120" />
            <x-textarea name="description" :label="__('Description')" maxlength="5000" />
            @include('galleries.scene-field')
            @unless (auth()->user()->is_site)
                <div class="field">
                    <label class="checkbox">
                        <input class="checkbox__input" type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms'))
                            @error('accept_terms') aria-invalid="true" aria-describedby="accept_terms-error" @enderror>
                        {{-- The sentence can be an admin-entered translation: escape it, then put in only our own link. --}}
                        <span>{!! str_replace(':terms', '<a href="'.e(route('gdpr.policy.show', 'terms')).'" target="_blank" rel="noopener">'.e(__('Terms and Conditions')).'</a>', e(__('I accept the :terms and confirm that I took the photos I upload or have the right to publish them.'))) !!}</span>
                    </label>
                    @error('accept_terms') <p class="field__error" id="accept_terms-error">{{ $message }}</p> @enderror
                </div>
            @endunless
            <button class="button button--block" type="submit">{{ __('Create and add places') }}</button>
        </form>
    </section>
@endsection

@extends('layouts.admin')

@section('title', __('Store photos'))

@section('content')
    <x-status />
    @error('photo') <p class="alert alert--error" role="alert">{{ $message }}</p> @enderror

    <section class="card" aria-labelledby="store-photos-title">
        <h2 class="card__title" id="store-photos-title">{{ __('In the store') }} ({{ $photos->total() }})</h2>
        <p>
            <a class="button button--small" href="{{ route('admin.products.create') }}">{{ __('New product') }}</a>
        </p>
        @if ($photos->isEmpty())
            <p>{{ __('No photos in the store yet. Add licensed photos below.') }}</p>
        @else
            <ul class="pick-grid">
                @foreach ($photos as $photo)
                    <li class="pick-grid__item">
                        <img class="pick-grid__image" src="{{ $photo->thumbUrl() }}" alt="" loading="lazy">
                        <strong>{{ $photo->title }}</strong>
                        <span>{{ $photo->author_name }} · {{ $photo->width }} × {{ $photo->height }}</span>
                        <span>{{ trans_choice('In :count product|In :count products', $photo->products_count, ['count' => $photo->products_count]) }}</span>
                        @if ($photo->products_count === 0)
                            <form method="POST" action="{{ route('admin.store.photos.destroy', $photo) }}" data-confirm="{{ __('Remove this photo from the store?') }}">
                                @csrf
                                @method('DELETE')
                                <button class="button button--ghost button--small" type="submit">{{ __('Remove') }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
            @include('partials.pager', ['paginator' => $photos])
        @endif
    </section>

    <section class="card" aria-labelledby="candidates-title">
        <h2 class="card__title" id="candidates-title">{{ __('Licensed photos') }} ({{ $candidates->total() }})</h2>
        <p class="field__hint">{{ __('Photos of galleries entered in a competition with the photo licence accepted, and of the site\'s own galleries. Only photos uploaded with their full-size original can be sold.') }}</p>
        @if ($candidates->isEmpty())
            <p>{{ __('No licensed photos waiting.') }}</p>
        @else
            <ul class="pick-grid">
                @foreach ($candidates as $image)
                    <li class="pick-grid__item">
                        <img class="pick-grid__image" src="{{ $image->thumbUrl() }}" alt="" loading="lazy">
                        <strong>{{ $image->place->name }}</strong>
                        <span>{{ $image->place->gallery->title }} · {{ $image->place->gallery->authorName() }}</span>
                        <form method="POST" action="{{ route('admin.store.photos.store') }}">
                            @csrf
                            <input type="hidden" name="place_image_id" value="{{ $image->id }}">
                            <button class="button button--small" type="submit">{{ __('Add to store') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            @include('partials.pager', ['paginator' => $candidates])
        @endif
    </section>
@endsection

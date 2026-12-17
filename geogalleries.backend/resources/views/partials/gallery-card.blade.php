{{-- $gallery (withCover, places_count, user) --}}
<article class="gallery-card">
    @if ($gallery->coverUrl())
        <img class="gallery-card__image" src="{{ $gallery->coverUrl() }}" alt="" width="480" height="320" loading="lazy" decoding="async">
    @else
        <div class="gallery-card__image gallery-card__image--empty" aria-hidden="true"></div>
    @endif
    <div class="gallery-card__body">
        <h3 class="gallery-card__title">
            @if ($gallery->isPublished())
                <a class="gallery-card__link" href="{{ ($url ?? route('galleries.show', $gallery)) }}">{{ $gallery->title }}</a>
            @else
                {{ $gallery->title }}
            @endif
        </h3>
        <p class="gallery-card__meta">
            {{ __('by :author', ['author' => $gallery->authorName()]) }} ·
            {{ trans_choice(':count place|:count places', $gallery->places_count, ['count' => $gallery->places_count]) }}
        </p>
        @if ($gallery->isPublished())
            <a class="button button--small" href="{{ ($url ?? route('galleries.show', $gallery)) }}">{{ __('View gallery') }}</a>
        @endif
    </div>
</article>

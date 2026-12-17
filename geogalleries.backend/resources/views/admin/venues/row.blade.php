{{-- One venue in the review queue and the venues list: $venue (user, galleries_count). --}}
<li class="row-list__item">
    @if ($venue->thumbUrl())
        <img class="row-list__thumb" src="{{ $venue->thumbUrl() }}" alt="" width="96" height="64" loading="lazy">
    @endif
    <div class="row-list__main">
        <a class="row-list__title" href="{{ route('venues.edit', $venue) }}">{{ $venue->name }}</a>
        <span class="row-list__meta">
            {{ __('venue.'.$venue->type) }} · {{ __('by :author', ['author' => $venue->user->username]) }}
            · {{ trans_choice(':count gallery|:count galleries', $venue->galleries_count, ['count' => $venue->galleries_count]) }}
            @if ($venue->address) · {{ $venue->address }} @endif
        </span>
    </div>
    @include('partials.status-badge', ['status' => $venue->status])
    @if ($venue->status !== 'published')
        <form method="POST" action="{{ route('admin.venues.approve', $venue) }}">
            @csrf
            <button class="button button--success button--small" type="submit">{{ __('Publish') }}</button>
        </form>
    @endif
    @if ($venue->status !== 'rejected')
        <form method="POST" action="{{ route('admin.venues.reject', $venue) }}">
            @csrf
            <button class="button button--danger button--small" type="submit">{{ __('Reject') }}</button>
        </form>
    @endif
</li>

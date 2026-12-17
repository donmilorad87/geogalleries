@if ($user->is_site) <span class="badge badge--published">{{ __('Geo Galleries') }}</span> @endif
@if ($user->anonymised_at)
    <span class="badge">{{ __('Anonymised') }}</span>
@else
    @if ($user->blocked_at) <span class="badge badge--rejected">{{ __('Blocked') }}</span> @endif
    @unless ($user->email_verified_at) <span class="badge badge--pending">{{ __('Unverified') }}</span> @endunless
@endif

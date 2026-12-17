{{-- Admin sidebar sections; the current page is marked for screen readers and styled as active. --}}
<nav class="admin-nav" aria-label="{{ __('Admin sections') }}">
    @foreach ([
        __('Overview') => ['admin.index' => __('Dashboard')],
        __('Content') => [
            'admin.galleries.index' => __('Galleries'),
            'admin.venues.index' => __('Places to eat and stay'),
            'admin.competitions.index' => __('Competitions'),
            'admin.faqs.index' => __('FAQ'),
        ],
        __('Store') => [
            'admin.products.index' => __('Products'),
            'admin.store.photos' => __('Store photos'),
            'admin.orders.index' => __('Orders'),
            'admin.earnings.index' => __('Author earnings'),
        ],
        __('Settings') => [
            'admin.payments.edit' => __('Payments'),
            'admin.users.index' => __('Users'),
            'admin.admins.index' => __('Admins'),
            'admin.languages.index' => __('Languages'),
            'gdpr.admin.dashboard' => __('GDPR'),
        ],
    ] as $group => $links)
        <p class="admin-nav__group">{{ $group }}</p>
        <ul class="admin-nav__list">
            @foreach ($links as $route => $label)
                @if (Route::has($route))
                    @php($prefix = \Illuminate\Support\Str::beforeLast($route, '.'))
                    @php($current = request()->routeIs(in_array($route, ['admin.index', 'admin.store.photos'], true) ? $route.'*' : $prefix.'.*'))
                    <li><a class="admin-nav__link" href="{{ route($route) }}" @if ($current) aria-current="page" @endif>{{ $label }}</a></li>
                @endif
            @endforeach
        </ul>
    @endforeach
</nav>

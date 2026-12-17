{{-- Numbered pager: Previous · 1 2 … 5 6 7 … 19 20 · Next, plus "Go to page". Query strings are kept. --}}
@if ($paginator->hasPages())
    @php($pageName = $paginator->getPageName())
    <nav class="pager" aria-label="{{ __('Pages') }}">
        @if ($paginator->onFirstPage())
            <span class="pager__link pager__link--disabled" aria-disabled="true">{{ __('Previous') }}</span>
        @else
            <a class="pager__link" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('Previous') }}</a>
        @endif

        <ol class="pager__pages">
            @foreach (\App\Support\PageLinks::make($paginator->currentPage(), $paginator->lastPage()) as $page)
                <li>
                    @if ($page === null)
                        <span class="pager__gap" aria-hidden="true">…</span>
                    @elseif ($page === $paginator->currentPage())
                        <span class="pager__link pager__link--current" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pager__link" href="{{ $paginator->url($page) }}" aria-label="{{ __('Page :current of :last', ['current' => $page, 'last' => $paginator->lastPage()]) }}">{{ $page }}</a>
                    @endif
                </li>
            @endforeach
        </ol>

        @if ($paginator->hasMorePages())
            <a class="pager__link" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Next') }}</a>
        @else
            <span class="pager__link pager__link--disabled" aria-disabled="true">{{ __('Next') }}</span>
        @endif

        <form class="pager__goto" method="GET" action="{{ url()->current() }}">
            @foreach (request()->except($pageName) as $key => $value)
                @if (is_string($value)) <input type="hidden" name="{{ $key }}" value="{{ $value }}"> @endif
            @endforeach
            <label class="pager__goto-label" for="pager-goto">{{ __('Go to page') }}</label>
            <input class="field__input pager__goto-input" id="pager-goto" type="number" name="{{ $pageName }}"
                min="1" max="{{ $paginator->lastPage() }}" value="{{ $paginator->currentPage() }}" required>
            <button class="button button--small" type="submit">{{ __('Go') }}</button>
        </form>
        <p class="pager__status">{{ __('Page :current of :last', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</p>
    </nav>
@endif

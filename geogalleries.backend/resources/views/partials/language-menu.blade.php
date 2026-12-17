{{-- Language dropdown (flags: Wikimedia Commons, public domain; public/images/flags/{code}.webp). --}}
@php
    $languages = \App\Models\Language::active();
    $current = app()->getLocale();
    $flag = fn (string $code) => is_file(public_path("images/flags/{$code}.webp")) ? asset("images/flags/{$code}.webp") : null;
@endphp
<details class="lang-menu" data-lang-menu>
    <summary class="lang-menu__toggle site-nav__link" aria-label="{{ __('Language') }}: {{ $languages[$current] ?? $current }}">
        @if ($flag($current))
            <img class="lang-menu__flag" src="{{ $flag($current) }}" alt="" width="24" height="16">
        @endif
        <span>{{ strtoupper($current) }}</span>
    </summary>
    <ul class="lang-menu__list">
        @foreach ($languages as $code => $name)
            <li>
                <form method="POST" action="{{ route('locale', $code) }}">
                    @csrf
                    <button class="lang-menu__option" type="submit" lang="{{ $code }}" @if ($code === $current) aria-current="true" @endif>
                        @if ($flag($code))
                            <img class="lang-menu__flag" src="{{ $flag($code) }}" alt="" width="24" height="16" loading="lazy">
                        @else
                            <span class="lang-menu__code">{{ strtoupper($code) }}</span>
                        @endif
                        {{ $name }}
                    </button>
                </form>
            </li>
        @endforeach
    </ul>
</details>

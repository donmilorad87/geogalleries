@php($cartCount = app(\App\Services\Cart::class)->count())
<a class="button button--small button--ghost" href="{{ route('cart.index') }}">{{ __('Cart') }}@if ($cartCount) ({{ $cartCount }})@endif</a>

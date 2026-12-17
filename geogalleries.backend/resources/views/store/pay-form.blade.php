{{-- Payment method choice + pay button; $action = where to post, $label = button text, $gateways = Payments::labels(). --}}
@if ($gateways->isEmpty())
    <p>{{ __('Online payment is not available at the moment.') }}</p>
@else
    <form class="form" method="POST" action="{{ $action }}">
        @csrf
        <fieldset class="form__group">
            <legend>{{ __('Pay with') }}</legend>
            @foreach ($gateways as $code => $gatewayLabel)
                <label class="form__choice"><input type="radio" name="gateway" value="{{ $code }}" required @checked($loop->first)> {{ __($gatewayLabel) }}</label>
            @endforeach
        </fieldset>
        <button class="button button--block" type="submit">{{ $label }}</button>
    </form>
@endif

@extends('layouts.admin')

@section('title', __('Payments'))

@section('content')
    <x-status />
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="form" method="POST" action="{{ route('admin.payments.update') }}" autocomplete="off">
        @csrf
        @method('PUT')
        <fieldset class="card">
            <legend class="card__title">{{ __('Store') }}</legend>
            <div class="form__row">
                <div class="field">
                    <label class="field__label" for="store_currency">{{ __('Currency') }}</label>
                    <select class="field__input" id="store_currency" name="store_currency">
                        @foreach (\App\Models\Setting::CURRENCIES as $code)
                            <option value="{{ $code }}" @selected(old('store_currency', $currency) === $code)>{{ $code }}</option>
                        @endforeach
                    </select>
                </div>
                <x-field name="author_share_percent" :label="__('Default author share (%)')" type="number" min="0" max="100" :value="$share" required />
            </div>
        </fieldset>

        @foreach ($gateways as $item)
            @php($code = $item['code'])
            @php($settings = $item['settings'])
            <fieldset class="card">
                <legend class="card__title">{{ __($item['gateway']->label()) }}</legend>
                <input type="hidden" name="gateways[{{ $code }}][enabled]" value="0">
                <label class="checkbox">
                    <input class="checkbox__input" type="checkbox" name="gateways[{{ $code }}][enabled]" value="1" @checked($settings->enabled)>
                    <span>{{ __('Enabled') }}</span>
                </label>
                <input type="hidden" name="gateways[{{ $code }}][test_mode]" value="0">
                <label class="checkbox">
                    <input class="checkbox__input" type="checkbox" name="gateways[{{ $code }}][test_mode]" value="1" @checked($settings->test_mode)>
                    <span>{{ __('Test mode (sandbox)') }}</span>
                </label>
                @foreach ($item['gateway']->fields() as $key => $field)
                    @php($id = "{$code}-{$key}")
                    <div class="field">
                        <label class="field__label" for="{{ $id }}">{{ __($field['label']) }}</label>
                        @if ($field['secret'])
                            <input class="field__input" id="{{ $id }}" type="password" name="gateways[{{ $code }}][credentials][{{ $key }}]" value="" autocomplete="new-password"
                                placeholder="{{ $settings->credential($key) !== '' ? __('Saved — leave blank to keep') : '' }}">
                        @else
                            <input class="field__input" id="{{ $id }}" type="text" name="gateways[{{ $code }}][credentials][{{ $key }}]" value="{{ $settings->credential($key) }}">
                        @endif
                    </div>
                @endforeach
                @if ($code === 'stripe')
                    <p class="field__hint">{{ __('Stripe webhook (event checkout.session.completed):') }} <code>{{ $webhookUrl }}</code></p>
                @elseif ($code === 'paypal')
                    <p class="field__hint">{{ __('PayPal does not accept RSD; it is offered only for EUR and USD.') }}</p>
                @elseif ($code === 'nestpay')
                    <p class="field__hint">{{ __('Serbian banks on the NestPay / Payten platform (Banca Intesa, OTP, AIK, Raiffeisen…). The bank gives you the merchant ID, store key and 3D gateway URL. Test before going live.') }}</p>
                @endif
            </fieldset>
        @endforeach
        <button class="button" type="submit">{{ __('Save') }}</button>
    </form>
@endsection

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('Redirecting to the bank…') }}</title>
</head>
<body>
    {{-- Signed form for the bank's 3-D Secure payment page; sent automatically, the button is the no-JS fallback. --}}
    <form id="bank-form" method="POST" action="{{ $action }}">
        @foreach ($fields as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <p>{{ __('Redirecting to the bank…') }}</p>
        <button type="submit">{{ __('Continue to payment') }}</button>
    </form>
    <script>document.getElementById('bank-form').submit();</script>
</body>
</html>

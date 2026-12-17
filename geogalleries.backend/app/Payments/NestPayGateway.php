<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\PaymentGateway;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serbian bank card payments: NestPay / Payten "3D Pay Hosting" (Banca Intesa, OTP, AIK, Raiffeisen and other banks
 * on the eway2pay platform). The buyer's browser posts a signed form to the bank; the bank posts the result back to
 * okUrl/failUrl, signed with the same store key (hash version 3: SHA-512 over the sorted, escaped parameters).
 * shortcut: built from the public NestPay ver3 spec, not yet run against a bank's test terminal — do that before going live.
 */
class NestPayGateway implements Gateway
{
    /** ISO 4217 numeric codes, as NestPay expects. */
    private const CURRENCY_CODES = ['RSD' => '941', 'EUR' => '978', 'USD' => '840'];

    public function code(): string
    {
        return 'nestpay';
    }

    public function label(): string
    {
        return 'Payment card (bank)';
    }

    public function fields(): array
    {
        return [
            'bank_name' => ['label' => 'Bank', 'secret' => false],
            'client_id' => ['label' => 'Merchant ID (clientid)', 'secret' => false],
            'store_key' => ['label' => 'Store key', 'secret' => true],
            'gateway_url' => ['label' => '3D gateway URL (…/fim/est3Dgate)', 'secret' => false],
        ];
    }

    public function supports(string $currency): bool
    {
        return isset(self::CURRENCY_CODES[$currency]);
    }

    public function start(Order $order, PaymentGateway $settings): Response
    {
        $fields = [
            'clientid' => $settings->credential('client_id'),
            'storetype' => '3d_pay_hosting',
            'hashAlgorithm' => 'ver3',
            'TranType' => 'Auth',
            'amount' => Money::decimal($order->amount_cents),
            'currency' => self::CURRENCY_CODES[$order->currency],
            'oid' => $order->uuid,
            'okUrl' => route('payments.nestpay.callback', $order),
            'failUrl' => route('payments.nestpay.callback', $order),
            'lang' => app()->getLocale() === 'sr' ? 'sr' : 'en',
            'rnd' => Str::random(20),
            'encoding' => 'utf-8',
        ];
        $fields['hash'] = self::hash($fields, $settings->credential('store_key'));
        $order->update(['gateway_reference' => $order->uuid]);

        return response()->view('payments.nestpay-redirect', ['action' => $settings->credential('gateway_url'), 'fields' => $fields]);
    }

    /** The bank's POST: valid signature, approved, 3-D Secure passed, and the amount/currency of this order. */
    public function confirm(Request $request, Order $order, PaymentGateway $settings): ?string
    {
        $posted = $request->except([]);
        $signature = (string) ($posted['HASH'] ?? '');
        $expected = self::hash($posted, $settings->credential('store_key'));
        $paid = $signature !== '' && hash_equals($expected, $signature)
            && ($posted['oid'] ?? null) === $order->uuid
            && ($posted['Response'] ?? null) === 'Approved'
            && ($posted['ProcReturnCode'] ?? null) === '00'
            && in_array((string) ($posted['mdStatus'] ?? ''), ['1', '2', '3', '4'], true)
            && ($posted['amount'] ?? null) === Money::decimal($order->amount_cents)
            && ($posted['currency'] ?? null) === self::CURRENCY_CODES[$order->currency];

        return $paid ? (string) ($posted['TransId'] ?? $order->uuid) : null;
    }

    // shortcut: no refund API call (it needs the bank's separate API user); the admin refunds in the bank's merchant
    // portal and marks the order refunded here. Add the CC5 API "Credit" call once a bank issues API credentials.
    public function refund(Order $order, PaymentGateway $settings): bool
    {
        return false;
    }

    /** Hash ver3: every parameter except hash/encoding, keys sorted case-insensitively, "\" and "|" escaped, "|"-joined. */
    public static function hash(array $parameters, string $storeKey): string
    {
        $values = array_filter($parameters, fn ($key) => ! in_array(strtolower((string) $key), ['hash', 'encoding'], true), ARRAY_FILTER_USE_KEY);
        uksort($values, fn ($a, $b) => strnatcasecmp((string) $a, (string) $b));
        $escape = fn ($value) => str_replace(['\\', '|'], ['\\\\', '\\|'], (string) $value);
        $plain = implode('|', array_map($escape, $values)).'|'.$escape($storeKey);

        return base64_encode(hash('sha512', $plain, true));
    }
}

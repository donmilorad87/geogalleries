<?php

namespace App\Payments;

use App\Models\PaymentGateway;
use Illuminate\Support\Collection;

/** The payment gateways the store knows; the admin enables them and enters their keys (/adminportal/payments). */
class Payments
{
    public const GATEWAYS = [
        'stripe' => StripeGateway::class,
        'paypal' => PayPalGateway::class,
        'nestpay' => NestPayGateway::class,
    ];

    public function gateway(string $code): Gateway
    {
        abort_unless(isset(self::GATEWAYS[$code]), 404);

        return app(self::GATEWAYS[$code]);
    }

    /** Enabled gateways that have their keys and accept this currency, keyed by code. */
    public function available(string $currency): Collection
    {
        return PaymentGateway::enabled()->whereIn('code', array_keys(self::GATEWAYS))->get()
            ->filter(fn (PaymentGateway $settings) => $this->isReady($settings, $currency))
            ->keyBy('code');
    }

    /** Labels of the gateways a buyer can choose now, keyed by code (store and cart pay forms). */
    public function labels(string $currency): Collection
    {
        return $this->available($currency)->map(fn (PaymentGateway $settings, string $code) => $this->gateway($code)->label());
    }

    private function isReady(PaymentGateway $settings, string $currency): bool
    {
        $gateway = $this->gateway($settings->code);
        $required = array_keys($gateway->fields());

        return $gateway->supports($currency)
            && collect($required)->every(fn (string $key) => $settings->credential($key) !== '');
    }
}

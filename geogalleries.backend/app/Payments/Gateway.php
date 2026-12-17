<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\PaymentGateway;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * One payment provider. start() sends the buyer to the provider; confirm() checks with the provider (or a signed
 * callback) that the order was really paid — the full amount in the right currency — and returns its reference.
 * Nothing the browser sends is trusted on its own.
 */
interface Gateway
{
    public function code(): string;

    public function label(): string;

    /** @return array<string, array{label: string, secret: bool}> credential fields of the admin form */
    public function fields(): array;

    public function supports(string $currency): bool;

    public function start(Order $order, PaymentGateway $settings): Response;

    /** @return string|null the provider's payment reference when the order is verifiably paid */
    public function confirm(Request $request, Order $order, PaymentGateway $settings): ?string;

    /**
     * Pays the whole order back. Throws when the provider refuses.
     *
     * @return bool true = refunded by the provider; false = this provider has no refund API here, the admin refunds it
     *              in the provider's own portal
     */
    public function refund(Order $order, PaymentGateway $settings): bool;
}

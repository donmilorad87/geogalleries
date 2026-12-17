<?php

namespace App\Payments;

use RuntimeException;

/** confirm(): the buyer finished, but the money arrives later (e.g. a SEPA debit); the provider's webhook pays the order. */
class PaymentPending extends RuntimeException {}

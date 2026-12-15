<?php

namespace App\Contracts;

interface StripeRefundGatewayInterface
{
    /**
     * @return array{id: string, status: string, payment_intent: ?string, response: array}
     */
    public function createRefund(
        string $paymentIntentId,
        int $amountInMinorUnits,
        string $idempotencyKey,
        array $metadata
    ): array;
}

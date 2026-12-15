<?php

namespace App\Services;

use App\Contracts\StripeRefundGatewayInterface;
use RuntimeException;
use Stripe\StripeClient;

class StripeRefundGateway implements StripeRefundGatewayInterface
{
    public function createRefund(
        string $paymentIntentId,
        int $amountInMinorUnits,
        string $idempotencyKey,
        array $metadata
    ): array {
        if ($amountInMinorUnits < 1) {
            throw new RuntimeException('Stripe refunds require a positive amount.');
        }

        $secret = config('services.stripe.secret');
        if (! is_string($secret) || ! str_starts_with($secret, 'sk_')) {
            throw new RuntimeException('A Stripe secret key is required to process refunds.');
        }

        $refund = (new StripeClient($secret))->refunds->create([
            'payment_intent' => $paymentIntentId,
            'amount' => $amountInMinorUnits,
            'metadata' => $metadata,
        ], [
            'idempotency_key' => $idempotencyKey,
        ]);

        return [
            'id' => (string) $refund->id,
            'status' => (string) $refund->status,
            'payment_intent' => $refund->payment_intent === null
                ? null
                : (string) $refund->payment_intent,
            'response' => $refund->toArray(),
        ];
    }
}

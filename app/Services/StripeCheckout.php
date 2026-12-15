<?php

namespace App\Services;

use RuntimeException;
use Stripe\Checkout\Session;
use Stripe\StripeClient;
use Stripe\Event;
use Stripe\Webhook;

class StripeCheckout
{
    public function createSession(array $parameters): Session
    {
        return $this->client()->checkout->sessions->create($parameters);
    }

    public function retrieveSession(string $sessionId): Session
    {
        return $this->client()->checkout->sessions->retrieve($sessionId);
    }

    public function constructWebhookEvent(string $payload, string $signature): Event
    {
        $secret = config('services.stripe.webhook_secret');

        if (! is_string($secret) || $secret === '') {
            throw new RuntimeException('A Stripe webhook secret is required.');
        }

        return Webhook::constructEvent($payload, $signature, $secret);
    }

    private function client(): StripeClient
    {
        $secret = config('services.stripe.secret');

        if (! is_string($secret) || ! str_starts_with($secret, 'sk_test_')) {
            throw new RuntimeException('A Stripe test secret key is required for test payments.');
        }

        return new StripeClient($secret);
    }
}

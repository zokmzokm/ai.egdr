<?php

namespace App\Contracts;

interface PaymentGateway
{
    /**
     * Initiate payment transaction for a user subscription or credit pack.
     *
     * @return array ['redirect_url' => ?string, 'payment_id' => string, 'gateway_ref' => ?string]
     */
    public function initiatePayment(float $amountEgp, array $customerDetails, array $meta = []): array;

    /**
     * Verify incoming webhook payload from payment provider.
     *
     * @return array ['verified' => bool, 'payment_id' => ?string, 'status' => string, 'raw' => array]
     */
    public function verifyWebhook(array $payload, ?string $signature = null): array;
}

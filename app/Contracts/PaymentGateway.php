<?php

namespace App\Contracts;

interface PaymentGateway
{
    /**
     * Initiate payment transaction for a user subscription or credit pack.
     *
     * @param float $amountEgp
     * @param array $customerDetails
     * @param array $meta
     * @return array ['redirect_url' => ?string, 'payment_id' => string, 'gateway_ref' => ?string]
     */
    public function initiatePayment(float $amountEgp, array $customerDetails, array $meta = []): array;

    /**
     * Verify incoming webhook payload from payment provider.
     *
     * @param array $payload
     * @param string|null $signature
     * @return array ['verified' => bool, 'payment_id' => ?string, 'status' => string, 'raw' => array]
     */
    public function verifyWebhook(array $payload, ?string $signature = null): array;
}

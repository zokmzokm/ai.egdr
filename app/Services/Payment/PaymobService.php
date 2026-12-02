<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGateway;
use App\Models\Gateway;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaymobService implements PaymentGateway
{
    protected string $apiKey;

    protected string $hmacSecret;

    protected int $cardIntegrationId;

    protected int $walletIntegrationId;

    public function __construct(?array $credentials = null, ?array $settings = null)
    {
        if ($credentials) {
            $this->apiKey = $credentials['api_key'] ?? '';
            $this->hmacSecret = $credentials['api_secret'] ?? ($credentials['hmac_secret'] ?? '');
            $this->cardIntegrationId = (int) ($settings['card_integration_id'] ?? 0);
            $this->walletIntegrationId = (int) ($settings['wallet_integration_id'] ?? 0);
        } else {
            $gw = Gateway::where('type', 'payment')->where('driver', 'paymob')->where('is_active', true)->first();
            $creds = $gw?->credentials ?? [];
            $st = $gw?->settings ?? [];

            $this->apiKey = $creds['api_key'] ?? env('PAYMOB_API_KEY', '');
            $this->hmacSecret = $creds['api_secret'] ?? env('PAYMOB_HMAC_SECRET', '');
            $this->cardIntegrationId = (int) ($st['card_integration_id'] ?? env('PAYMOB_CARD_INTEGRATION_ID', 0));
            $this->walletIntegrationId = (int) ($st['wallet_integration_id'] ?? env('PAYMOB_WALLET_INTEGRATION_ID', 0));
        }
    }

    public function initiatePayment(float $amountEgp, array $customerDetails, array $meta = []): array
    {
        if (empty($this->apiKey)) {
            if (app()->isProduction()) {
                throw new RuntimeException('بوابة الدفع Paymob غير مفعلة في بيئة الإنتاج.');
            }

            // Mock checkout response for local testing / development without live credentials
            return [
                'redirect_url' => url('/billing/mock-paymob?amount='.$amountEgp),
                'payment_id' => 'mock_paymob_'.uniqid(),
                'gateway_ref' => 'ref_'.rand(100000, 999999),
            ];
        }

        // 1. Auth step
        $authRes = Http::post('https://accept.paymob.com/api/auth/tokens', [
            'api_key' => $this->apiKey,
        ]);

        if (! $authRes->successful()) {
            throw new RuntimeException('Paymob Auth Failed: '.$authRes->body());
        }

        $token = $authRes->json('token');

        // 2. Order step
        $orderRes = Http::post('https://accept.paymob.com/api/ecommerce/orders', [
            'auth_token' => $token,
            'delivery_needed' => 'false',
            'amount_cents' => (int) ($amountEgp * 100),
            'currency' => 'EGP',
            'items' => [],
        ]);

        if (! $orderRes->successful()) {
            throw new RuntimeException('Paymob Order Creation Failed: '.$orderRes->body());
        }

        $orderId = $orderRes->json('id');

        // 3. Payment Key step
        $integrationId = ($meta['method'] ?? 'card') === 'wallet' ? $this->walletIntegrationId : $this->cardIntegrationId;

        $keyRes = Http::post('https://accept.paymob.com/api/acceptance/payment_keys', [
            'auth_token' => $token,
            'amount_cents' => (int) ($amountEgp * 100),
            'expiration' => 3600,
            'order_id' => $orderId,
            'billing_data' => [
                'first_name' => $customerDetails['name'] ?? 'Customer',
                'last_name' => 'Eyes',
                'email' => $customerDetails['email'] ?? 'customer@example.com',
                'phone_number' => $customerDetails['phone'] ?? '01000000000',
                'apartment' => 'NA',
                'floor' => 'NA',
                'street' => 'NA',
                'building' => 'NA',
                'shipping_method' => 'NA',
                'postal_code' => 'NA',
                'city' => 'Cairo',
                'country' => 'EG',
                'state' => 'Cairo',
            ],
            'currency' => 'EGP',
            'integration_id' => $integrationId,
        ]);

        if (! $keyRes->successful()) {
            throw new RuntimeException('Paymob Payment Key Failed: '.$keyRes->body());
        }

        $paymentToken = $keyRes->json('token');
        $iframeId = $meta['iframe_id'] ?? env('PAYMOB_IFRAME_ID', '123456');

        return [
            'redirect_url' => "https://accept.paymob.com/api/acceptance/iframes/{$iframeId}?payment_token={$paymentToken}",
            'payment_id' => (string) $orderId,
            'gateway_ref' => (string) $orderId,
        ];
    }

    public function verifyWebhook(array $payload, ?string $signature = null): array
    {
        $obj = $payload['obj'] ?? $payload;
        $isPaidFlag = ($obj['success'] ?? false) === true;
        $isPending = ($obj['pending'] ?? false) === true;
        $isRefunded = ($obj['is_refunded'] ?? false) === true;
        $isVoided = ($obj['is_voided'] ?? false) === true;
        $orderId = $obj['order']['id'] ?? ($obj['order_id'] ?? null);
        $merchantId = $obj['owner'] ?? ($obj['order']['merchant']['id'] ?? null);

        // Calculate and verify HMAC strictly (fail-closed)
        $verified = false;
        if (! empty($this->hmacSecret) && ! empty($signature)) {
            $concatenated = ($obj['amount_cents'] ?? '').
                            ($obj['created_at'] ?? '').
                            ($obj['currency'] ?? '').
                            ($obj['error_occured'] ?? '').
                            ($obj['has_parent_transaction'] ?? '').
                            ($obj['id'] ?? '').
                            ($obj['integration_id'] ?? '').
                            ($obj['is_3d_secure'] ?? '').
                            ($obj['is_auth'] ?? '').
                            ($obj['is_capture'] ?? '').
                            ($obj['is_refunded'] ?? '').
                            ($obj['is_standalone_payment'] ?? '').
                            ($obj['is_voided'] ?? '').
                            ($obj['order']['id'] ?? '').
                            ($obj['owner'] ?? '').
                            ($obj['pending'] ?? '').
                            ($obj['source_data']['pan'] ?? '').
                            ($obj['source_data']['sub_type'] ?? '').
                            ($obj['source_data']['type'] ?? '').
                            ($obj['success'] ?? '');

            $computedHmac = hash_hmac('sha512', $concatenated, $this->hmacSecret);
            $verified = hash_equals($computedHmac, $signature);
        }

        $status = 'failed';
        if ($verified) {
            if ($isRefunded) {
                $status = 'refunded';
            } elseif ($isVoided) {
                $status = 'voided';
            } elseif ($isPending) {
                $status = 'pending';
            } elseif ($isPaidFlag) {
                $status = 'paid';
            }
        }

        return [
            'verified' => $verified && $status === 'paid',
            'payment_id' => (string) $orderId,
            'merchant_id' => $merchantId !== null ? (string) $merchantId : null,
            'amount_egp' => isset($obj['amount_cents']) ? round(((float) $obj['amount_cents']) / 100, 2) : null,
            'currency' => isset($obj['currency']) && $obj['currency'] !== '' ? (string) $obj['currency'] : null,
            'status' => $status,
            'raw' => $payload,
        ];
    }

    /**
     * Complete payment activation for a user and plan atomically and idempotently.
     */
    public static function fulfillSubscription(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $lockedPayment = Payment::where('id', $payment->id)->lockForUpdate()->first();
            // Never reactivate a refunded or already-paid payment
            if (! $lockedPayment || in_array($lockedPayment->status, ['paid', 'refunded'], true)) {
                return;
            }

            $lockedPayment->status = 'paid';
            $lockedPayment->paid_at = now();
            $lockedPayment->save();

            $user = $lockedPayment->user;
            $plan = $lockedPayment->plan;

            if ($plan && $user) {
                $subscription = Subscription::create([
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                    'status' => 'active',
                    'starts_at' => now(),
                    'ends_at' => now()->addDays($plan->billing_cycle_days ?: 30),
                    'auto_renew' => true,
                ]);

                $lockedPayment->subscription_id = $subscription->id;
                $lockedPayment->save();

                $user->increment('ai_credits_balance', $plan->ai_credits_limit);
            }
        });
    }
}

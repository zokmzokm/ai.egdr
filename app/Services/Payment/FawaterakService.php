<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGateway;
use App\Models\Gateway;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FawaterakService implements PaymentGateway
{
    protected string $apiToken;

    protected bool $isSandbox;

    protected string $baseUrl;

    public function __construct(?array $credentials = null, ?array $settings = null)
    {
        if ($credentials) {
            $this->apiToken = $credentials['api_key'] ?? ($credentials['token'] ?? '');
            $this->isSandbox = (bool) ($settings['sandbox'] ?? false);
        } else {
            $gw = Gateway::where('type', 'payment')
                ->where('driver', 'fawaterak')
                ->where('is_active', true)
                ->first();

            $creds = $gw?->credentials ?? [];
            $st = $gw?->settings ?? [];

            $this->apiToken = $creds['api_key'] ?? ($creds['token'] ?? env('FAWATERAK_API_TOKEN', ''));
            $this->isSandbox = (bool) ($st['sandbox'] ?? env('FAWATERAK_SANDBOX', false));
        }

        $this->baseUrl = $this->isSandbox
            ? 'https://staging.fawaterk.com/api/v2'
            : 'https://app.fawaterk.com/api/v2';
    }

    /**
     * Test connection to Fawaterak API by querying payment methods.
     */
    public function testConnection(): array
    {
        if (empty($this->apiToken)) {
            throw new RuntimeException('مفتاح Fawaterak API Token غير محدد.');
        }

        $response = Http::withToken($this->apiToken)
            ->acceptJson()
            ->timeout(10)
            ->get("{$this->baseUrl}/getPaymentmethods");

        if (! $response->successful()) {
            throw new RuntimeException('فشل الاتصال بفواتيرك: '.$response->body());
        }

        $data = $response->json();
        $methods = $data['data'] ?? [];

        return [
            'success' => true,
            'methods_count' => count($methods),
            'methods' => array_column($methods, 'name_ar'),
        ];
    }

    /**
     * Initiate payment transaction for a user subscription via hosted invoice link.
     */
    public function initiatePayment(float $amountEgp, array $customerDetails, array $meta = []): array
    {
        if (empty($this->apiToken)) {
            if (app()->isProduction()) {
                throw new RuntimeException('بوابة الدفع Fawaterak غير مفعلة في بيئة الإنتاج.');
            }

            // Mock checkout response for local testing / development without live credentials
            $mockInvoiceId = rand(100000, 999999);

            return [
                'redirect_url' => url('/billing/mock-fawaterak?amount='.$amountEgp.'&invoice_id='.$mockInvoiceId),
                'payment_id' => (string) $mockInvoiceId,
                'gateway_ref' => (string) $mockInvoiceId,
                'invoice_key' => 'mock_key_'.uniqid(),
            ];
        }

        // Split customer name
        $nameParts = explode(' ', trim($customerDetails['name'] ?? 'Customer Eyes'), 2);
        $firstName = $nameParts[0] ?: 'Customer';
        $lastName = $nameParts[1] ?? 'Eyes';

        $payload = [
            'cartTotal' => (string) round($amountEgp, 2),
            'currency' => 'EGP',
            'customer' => [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $customerDetails['email'] ?? 'customer@example.com',
                'phone' => $customerDetails['phone'] ?? '01000000000',
                'address' => 'Egypt',
            ],
            'redirectionUrls' => [
                'successUrl' => $meta['success_url'] ?? url('/billing/fawaterak/callback?status=success'),
                'failUrl' => $meta['fail_url'] ?? url('/pricing?payment=failed'),
                'pendingUrl' => $meta['pending_url'] ?? url('/pricing?payment=pending'),
            ],
            'cartItems' => [
                [
                    'name' => $meta['plan_name'] ?? 'اشتراك باقة Eyes',
                    'price' => (string) round($amountEgp, 2),
                    'quantity' => '1',
                ],
            ],
        ];

        $response = Http::withToken($this->apiToken)
            ->acceptJson()
            ->timeout(15)
            ->post("{$this->baseUrl}/createInvoiceLink", $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Fawaterak Invoice Creation Failed: '.$response->body());
        }

        $resData = $response->json();
        $invoiceData = $resData['data'] ?? [];

        $invoiceId = $invoiceData['invoiceId'] ?? ($invoiceData['invoice_id'] ?? null);
        $invoiceUrl = $invoiceData['url'] ?? null;
        $invoiceKey = $invoiceData['invoiceKey'] ?? ($invoiceData['invoice_key'] ?? null);

        if (! $invoiceUrl) {
            throw new RuntimeException('لم يتم استلام رابط الدفع من فواتيرك: '.$response->body());
        }

        return [
            'redirect_url' => $invoiceUrl,
            'payment_id' => (string) $invoiceId,
            'gateway_ref' => (string) $invoiceId,
            'invoice_key' => $invoiceKey,
        ];
    }

    /**
     * Verify incoming webhook / IPN payload from Fawaterak.
     */
    public function verifyWebhook(array $payload, ?string $signature = null): array
    {
        $invoiceId = $payload['invoice_id'] ?? ($payload['invoiceId'] ?? null);
        $status = strtolower($payload['invoice_status'] ?? ($payload['status'] ?? ''));

        if (! $invoiceId) {
            return [
                'verified' => false,
                'payment_id' => null,
                'status' => 'failed',
                'raw' => $payload,
            ];
        }

        $isPaid = in_array($status, ['paid', 'success', 'captured']);

        $remoteAmount = null;
        $remoteCurrency = null;

        // Double-check with Fawaterak API server if token is configured
        $verified = false;
        if (! empty($this->apiToken)) {
            try {
                $checkRes = Http::withToken($this->apiToken)
                    ->acceptJson()
                    ->timeout(10)
                    ->get("{$this->baseUrl}/getInvoiceData/{$invoiceId}");

                if ($checkRes->successful()) {
                    $remoteData = $checkRes->json('data') ?? [];
                    $remotePaid = ($remoteData['paid'] ?? 0) == 1 || strtolower($remoteData['status'] ?? '') === 'paid';
                    $remoteAmount = isset($remoteData['total']) ? (float) $remoteData['total'] : null;
                    $remoteCurrency = $remoteData['currency'] ?? null;
                    $verified = $remotePaid;
                    if ($remotePaid) {
                        $isPaid = true;
                    }
                }
            } catch (\Exception $e) {
                // Fail-closed: never accept unverified payment if gateway verification fails
                $verified = false;
            }
        } else {
            // Fail-closed in production; allow local/testing without live token
            $verified = ! app()->isProduction() && $isPaid;
            $remoteAmount = isset($payload['paidAmount']) ? (float) $payload['paidAmount'] : null;
            $remoteCurrency = $payload['currency'] ?? null;
        }

        return [
            'verified' => $verified && $isPaid,
            'payment_id' => (string) $invoiceId,
            'amount_egp' => $remoteAmount !== null ? (float) $remoteAmount : null,
            'currency' => $remoteCurrency !== null ? (string) $remoteCurrency : null,
            'status' => ($verified && $isPaid) ? 'paid' : 'failed',
            'raw' => $payload,
        ];
    }
}

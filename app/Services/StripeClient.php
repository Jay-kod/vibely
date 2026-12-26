<?php

namespace App\Services;

use App\Exceptions\InvalidStripeSignatureException;
use App\Models\ApiKey;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class StripeClient
{
    public function secretKey(): ?string
    {
        $record = $this->apiKeyRecord();
        $secret = trim((string) ($record?->api_key ?: config('services.stripe.secret', '')));

        return $secret !== '' ? $secret : null;
    }

    public function webhookSecret(): ?string
    {
        $record = $this->apiKeyRecord();
        $secret = trim((string) ($record?->client_secret ?: config('services.stripe.webhook_secret', '')));

        return $secret !== '' ? $secret : null;
    }

    public function configuredPriceId(): ?string
    {
        $record = $this->apiKeyRecord();
        $priceId = trim((string) ($record?->client_id ?: config('services.stripe.price_id', '')));

        return $priceId !== '' ? $priceId : null;
    }

    public function apiBase(): string
    {
        return rtrim((string) config('services.stripe.api_base', 'https://api.stripe.com/v1'), '/');
    }

    public function isConfigured(): bool
    {
        return $this->secretKey() !== null;
    }

    public function readiness(): array
    {
        return [
            'secret_configured' => $this->secretKey() !== null,
            'webhook_secret_configured' => $this->webhookSecret() !== null,
            'publishable_key_configured' => trim((string) config('services.stripe.publishable_key', '')) !== '',
            'price_id_configured' => $this->configuredPriceId() !== null,
            'webhook_url' => url('/webhooks/stripe'),
        ];
    }

    public function createCustomer(User $user): array
    {
        return $this->post('/customers', [
            'email' => $user->email,
            'name' => $user->name,
            'metadata' => [
                'user_id' => (string) $user->id,
            ],
        ]);
    }

    public function createCheckoutSession(
        User $user,
        Payment $payment,
        array $planConfig,
        string $successUrl,
        string $cancelUrl
    ): array {
        $customerId = $user->stripe_customer_id;

        if (! $customerId) {
            $customer = $this->createCustomer($user);
            $customerId = (string) ($customer['id'] ?? '');

            if ($customerId === '') {
                throw new RuntimeException('Stripe did not return a customer ID.');
            }

            $user->forceFill(['stripe_customer_id' => $customerId])->save();
        }

        $priceId = trim((string) ($planConfig['stripe_price_id'] ?? $this->configuredPriceId() ?? ''));

        $lineItem = $priceId !== ''
            ? [
                'price' => $priceId,
                'quantity' => 1,
            ]
            : [
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($payment->currency),
                    'unit_amount' => $payment->quoted_amount_cents,
                    'recurring' => [
                        'interval' => 'month',
                    ],
                    'product_data' => [
                        'name' => 'Vibely Premium',
                        'description' => mb_substr((string) ($planConfig['description'] ?? 'Vibely Premium monthly subscription'), 0, 200),
                    ],
                ],
            ];

        return $this->post('/checkout/sessions', [
            'mode' => 'subscription',
            'customer' => $customerId,
            'client_reference_id' => (string) $payment->id,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'line_items' => [$lineItem],
            'metadata' => [
                'user_id' => (string) $user->id,
                'payment_id' => (string) $payment->id,
            ],
            'subscription_data' => [
                'metadata' => [
                    'user_id' => (string) $user->id,
                    'payment_id' => (string) $payment->id,
                ],
            ],
        ]);
    }

    public function createBillingPortalSession(string $customerId, string $returnUrl): array
    {
        return $this->post('/billing_portal/sessions', [
            'customer' => $customerId,
            'return_url' => $returnUrl,
        ]);
    }

    public function updateSubscription(string $subscriptionId, array $params): array
    {
        return $this->post('/subscriptions/' . urlencode($subscriptionId), $params);
    }

    public function verifyWebhookSignature(string $payload, ?string $signatureHeader, int $toleranceSeconds = 300): array
    {
        $secret = $this->webhookSecret();

        if (! $secret) {
            throw new InvalidStripeSignatureException('Stripe webhook secret is not configured.');
        }

        if (! $signatureHeader || trim($signatureHeader) === '') {
            throw new InvalidStripeSignatureException('Missing Stripe-Signature header.');
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $signatureHeader) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) !== 2) {
                continue;
            }
            [$key, $value] = $kv;
            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1' && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === []) {
            throw new InvalidStripeSignatureException('Malformed Stripe-Signature header.');
        }

        if (abs(now()->timestamp - $timestamp) > $toleranceSeconds) {
            throw new InvalidStripeSignatureException('Stripe webhook signature timestamp is outside the allowed tolerance.');
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
        $matched = false;

        foreach ($signatures as $candidate) {
            if (hash_equals($expected, $candidate)) {
                $matched = true;
                break;
            }
        }

        if (! $matched) {
            throw new InvalidStripeSignatureException('Stripe webhook signature verification failed.');
        }

        $decoded = json_decode($payload, true);
        if (! is_array($decoded) || empty($decoded['id']) || empty($decoded['type'])) {
            throw new InvalidStripeSignatureException('Invalid Stripe webhook JSON payload.');
        }

        return $decoded;
    }

    protected function post(string $path, array $data): array
    {
        $secret = $this->secretKey();
        if (! $secret) {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        /** @var Response $response */
        $response = Http::withToken($secret)
            ->timeout(15)
            ->asForm()
            ->post($this->apiBase() . $path, $this->normalizeParams($data));

        if (! $response->successful()) {
            $message = (string) ($response->json('error.message') ?? 'Stripe API request failed.');
            throw new RuntimeException($message, $response->status());
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('Stripe API returned an unexpected response.');
        }

        return $json;
    }

    private function normalizeParams(array $data): array
    {
        $normalized = [];

        foreach ($data as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (is_bool($value)) {
                $normalized[$key] = $value ? 'true' : 'false';
            } elseif (is_array($value)) {
                $normalized[$key] = $this->normalizeParams($value);
            } else {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    private function apiKeyRecord(): ?ApiKey
    {
        try {
            return ApiKey::query()->where('service', 'stripe')->first();
        } catch (\Throwable) {
            return null;
        }
    }
}

<?php
namespace PayChangu\Services;

use PayChangu\Client;
use PayChangu\Exceptions\ApiException;

class PaymentService
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    private function tryMultipleEndpoints(string $method, array $paths, array $data = []): array
    {
        $lastException = null;

        foreach ($paths as $path) {
            try {
                return $this->client->request($method, $path, $data);
            } catch (ApiException $e) {
                // For client-side errors on the primary entrypoint, bubble up immediately.
                if ($path === '/payment' && $e->getCode() >= 400 && $e->getCode() < 500) {
                    throw $e;
                }

                // Fallback on not found or method not allowed only.
                if (in_array($e->getCode(), [404, 405], true)) {
                    $lastException = $e;
                    continue;
                }

                // For other client errors (401, 403, 422), fail early.
                if ($e->getCode() >= 400 && $e->getCode() < 500) {
                    throw $e;
                }

                $lastException = $e;
            } catch (\Exception $e) {
                $lastException = $e;
            }
        }

        throw $lastException ?: new \Exception('No valid payment endpoint found.');
    }

    /**
     * Normalizes incoming payment initialization payload to the PayChangu API shape.
     */
    private function normalizeInitializeData(array $data): array
    {
        $payload = [
            'tx_ref' => $data['tx_ref'] ?? $data['reference'] ?? null,
            'amount' => isset($data['amount']) ? (int) $data['amount'] : null,
            'currency' => $data['currency'] ?? null,
            'callback_url' => $data['callback_url'] ?? $data['callbackUrl'] ?? null,
            'return_url' => $data['return_url'] ?? $data['returnUrl'] ?? null,
            'customer' => $data['customer'] ?? null,
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'meta' => $data['meta'] ?? null,
            'uuid' => $data['uuid'] ?? null,
        ];

        // Convert object enums to primitive values where needed.
        if (is_object($payload['currency']) && method_exists($payload['currency'], 'value')) {
            $payload['currency'] = $payload['currency']->value;
        }

        $required = ['tx_ref', 'amount', 'currency', 'callback_url', 'return_url'];
        foreach ($required as $key) {
            if (empty($payload[$key])) {
                throw new \InvalidArgumentException("Payment initialization requires '$key'.");
            }
        }

        return array_filter($payload, static fn ($value) => $value !== null && $value !== '');
    }

    public function initializePayment(array $data): array
    {
        $normalized = $this->normalizeInitializeData($data);

        return $this->tryMultipleEndpoints('POST', [
            '/payment',
            '/v1/payments',
            '/payments',
        ], $normalized);
    }

    public function verifyPayment(string $reference): array
    {
        if (trim($reference) === '') {
            throw new \InvalidArgumentException('Payment reference is required for verification.');
        }

        $reference = rawurlencode($reference);

        return $this->tryMultipleEndpoints('GET', [
            '/v1/payments/verify/' . $reference,
            '/verify-payment/' . $reference,
            '/payments/verify/' . $reference,
        ]);
    }
}
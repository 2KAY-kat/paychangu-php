<?php
namespace PayChangu\Services;

use PayChangu\Client;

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
            } catch (\Exception $e) {
                $lastException = $e;
            }
        }

        throw $lastException ?: new \Exception('No valid payment endpoint found.');
    }

    public function initializePayment(array $data): array
    {
        $required = ['tx_ref', 'amount', 'currency', 'callback_url', 'return_url', 'customer'];

        foreach ($required as $key) {
            if (empty($data[$key])) {
                throw new \InvalidArgumentException("Payment initialization requires '$key'.");
            }
        }

        return $this->tryMultipleEndpoints('POST', [
            '/v1/payments',
            '/payment',
            '/payments',
        ], $data);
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
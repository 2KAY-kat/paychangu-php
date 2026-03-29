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

    public function initializePayment(array $data): array
    {
        $required = ['tx_ref', 'amount', 'currency', 'callback_url', 'return_url', 'customer'];

        foreach ($required as $key) {
            if (empty($data[$key])) {
                throw new \InvalidArgumentException("Payment initialization requires '$key'.");
            }
        }

        return $this->client->request('POST', '/payments', $data);
    }

    public function verifyPayment(string $reference): array
    {
        if (trim($reference) === '') {
            throw new \InvalidArgumentException('Payment reference is required for verification.');
        }

        return $this->client->request('GET', '/payments/verify/' . rawurlencode($reference));
    }
}
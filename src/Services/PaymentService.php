<?php
namespace PayChangu\Services;

use PayChangu\Client;

class PaymentService {
    private $client;

    public function __construct(Client $client) {
        $this->client = $client;
    }

    public function initializePayment($data) {
        return $this->client->request("POST", "/payments", $data);
    }

    public function verifyPayment($reference) {
        return $this->client->request("GET", "/payments/verify/" . $reference);
    }
}
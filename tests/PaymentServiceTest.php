<?php

use PHPUnit\Framework\TestCase;
use PayChangu\Client;
use PayChangu\Services\PaymentService;

final class PaymentServiceTest extends TestCase
{
    private PaymentService $service;

    protected function setUp(): void
    {
        // Ensure test mode SSL behavior in unit tests for local CA situations.
        putenv('PAYCHANGU_SKIP_SSL_VERIFY=true');
        $_ENV['PAYCHANGU_SKIP_SSL_VERIFY'] = 'true';

        $baseUrl = getenv('PAYCHANGU_API_URL') ?: 'https://api.paychangu.com';
        $client = new Client(getenv('PAYCHANGU_API_KEY') ?: 'DUMMY_API_KEY', $baseUrl);
        $this->service = new PaymentService($client);
    }

    public function testInitializePayment(): void
    {
        $response = $this->service->initializePayment([
            'tx_ref' => 'TEST_REF_123',
            'amount' => 5000,
            'currency' => 'MWK',
            'callback_url' => 'https://example.com/callback',
            'return_url' => 'https://example.com/return',
            'customer' => ['name' => 'Integration', 'email' => '2kay@katoya.com'],
        ]);

        $this->assertIsArray($response);
        $this->assertSame('success', $response['status']);
        $this->assertArrayHasKey('data', $response);
        $this->assertSame('TEST_REF_123', $response['data']['reference']);
        $this->assertArrayHasKey('checkout_url', $response['data']);
    }

    public function testVerifyPayment(): void
    {
        $response = $this->service->verifyPayment('TEST_REF_123');

        $this->assertIsArray($response);
        $this->assertSame('success', $response['status']);
        $this->assertSame('TEST_REF_123', $response['data']['reference']);
        $this->assertSame(5000, $response['data']['amount']);
        $this->assertSame('successful', $response['data']['status']);
    }
}

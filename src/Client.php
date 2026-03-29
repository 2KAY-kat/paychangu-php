<?php 
namespace PayChangu;

class Client {
    private string $apiKey;
    private string $baseUrl;

    public function __construct(?string $apiKey = null, ?string $baseUrl = null)
    {
        $apiKey = $apiKey ?: getenv('PAYCHANGU_API_KEY') ?: getenv('DUMMY_API_KEY');
        if (!$apiKey) {
            throw new \InvalidArgumentException('PayChangu API key is required (set PAYCHANGU_API_KEY).');
        }

        $this->apiKey = $apiKey;

        $this->baseUrl = $baseUrl
            ?: getenv('PAYCHANGU_API_URL')
            ?: 'https://api.sandbox.paychangu.com';

        $this->baseUrl = rtrim($this->baseUrl, '/');
    }

    public function request(string $method, string $endpoint, array $data = []): array
    {
        $ch = curl_init();

        $url = $this->baseUrl . $endpoint;

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer {$this->apiKey}",
                "Content-Type: application/json"
            ],        
            CURLOPT_POSTFIELDS => !empty($data) ? json_encode($data) : null
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);

        if ($error) {
            throw new \Exception("Curl error: " . $error);
        }

        return json_decode($response, true);
    }
}
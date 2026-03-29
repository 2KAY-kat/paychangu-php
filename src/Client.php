<?php 
namespace PayChangu;

class Client {
    private string $apiKey;
    private string $baseUrl;
    private ?string $publicKey;

    public function __construct(?string $apiKey = null, ?string $baseUrl = null, ?string $publicKey = null)
    {
        $apiKey = $apiKey ?: getenv('PAYCHANGU_API_KEY') ?: getenv('DUMMY_API_KEY');
        if (!$apiKey) {
            throw new \InvalidArgumentException('PayChangu API key is required (set PAYCHANGU_API_KEY).');
        }

        $this->apiKey = $apiKey;
        $this->publicKey = $publicKey ?: getenv('PAYCHANGU_PUBLIC_KEY');

        // Respect explicit URL, then env URL, then fallback to official PayChangu endpoint.
        $this->baseUrl = $baseUrl
            ?: getenv('PAYCHANGU_API_URL')
            ?: 'https://api.paychangu.com';

        // If test env key is explicitly set, ensure it uses live API URL; provider drives test vs prod via credential.
        $this->baseUrl = rtrim($this->baseUrl, '/');
    }

    public function getPublicKey(): ?string
    {
        return $this->publicKey;
    }

    public function request(string $method, string $endpoint, array $data = []): array
    {
        $ch = curl_init();

        $url = $this->baseUrl . $endpoint;

        $skipSslVerify = getenv('PAYCHANGU_SKIP_SSL_VERIFY') === 'true';

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer {$this->apiKey}",
                "Content-Type: application/json"
            ],        
            CURLOPT_POSTFIELDS => !empty($data) ? json_encode($data) : null,
            CURLOPT_SSL_VERIFYPEER => $skipSslVerify ? false : true,
            CURLOPT_SSL_VERIFYHOST => $skipSslVerify ? false : 2,
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);

        if ($error) {
            throw new \Exception("Curl error: " . $error);
        }

        return json_decode($response, true);
    }
}
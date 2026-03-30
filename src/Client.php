<?php 
namespace PayChangu;

class Client {
    private string $apiKey;
    private string $baseUrl;
    private ?string $publicKey;

    public function __construct(?string $apiKey = null, ?string $baseUrl = null, ?string $publicKey = null)
    {
        // Load .env values for local testing if not already in PHP environment variables.
        $envPath = dirname(__DIR__, 2) . '/.env';
        if (file_exists($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                    continue;
                }

                [$key, $value] = array_map('trim', explode('=', $line, 2));
                if ($key !== '' && getenv($key) === false) {
                    putenv("{$key}={$value}");
                    $_ENV[$key] = $value;
                    $_SERVER[$key] = $value;
                }
            }
        }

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

        $envSkip = getenv('PAYCHANGU_SKIP_SSL_VERIFY');
        $isTestEnv = strtolower((string)getenv('PAYCHANGU_ENV')) === 'test';
        $skipSslVerify = in_array(strtolower((string)$envSkip), ['1', 'true', 'yes'], true) || $isTestEnv;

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
            CURLOPT_SSL_VERIFYHOST => $skipSslVerify ? 0 : 2,
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($error) {
            throw new \Exception("Curl error: " . $error);
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            $message = "HTTP error {$statusCode}: " . ($response ?: 'Empty response');

            throw new \PayChangu\Exceptions\ApiException($message, (int) $statusCode);
        }

        $decoded = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \PayChangu\Exceptions\ApiException(
                "JSON decode error: " . json_last_error_msg() . " (response: " . substr($response, 0, 500) . ")",
                $statusCode
            );
        }

        if (!is_array($decoded)) {
            throw new \PayChangu\Exceptions\ApiException('PayChangu response is not an array.', $statusCode);
        }

        return $decoded;
    }
}
<?php 
namespace PayChangu;

class Client {
    private $apiKey;
    private $baseUrl;
    
    public function __construct($apiKey, $baseUrl = "https://api.paychangu.com") {
        $this->apiKey = $apiKey;
        $this->baseUrl = $baseUrl;
    }

    public function request($method, $endpoint, $data = []) {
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
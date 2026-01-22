<?php

declare(strict_types=1);

class PerplexityAPI
{
    private string $apiKey;
    private string $model;
    private float $temperature;

    public function __construct(string $apiKey, string $model = 'sonar-pro', float $temperature = 0.7)
    {
        $this->apiKey = $apiKey;
        $this->model = $model;
        $this->temperature = $temperature;
    }

    public function chat(array $messages, ?float $temperature = null): ?array
    {
        if ($this->apiKey === '') {
            return null;
        }

        $payload = [
            'model' => $this->model,
            'temperature' => $temperature ?? $this->temperature,
            'messages' => $messages,
        ];

        $ch = curl_init('https://api.perplexity.ai/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || $response === false) {
            error_log("Perplexity API Error: {$httpCode} - {$response}");
            return null;
        }

        return json_decode($response, true);
    }
}

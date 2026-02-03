<?php

namespace CommonBackendUtils\thirdparty\fetching\pubapi;

class PublicApiFetcher
{
    public function __construct(
        private readonly int $timeout = 30
    ) {}

    public function fetch(string $url, string $method = 'GET', array $data = [], array $headers = []): array
    {
        $ch = curl_init();

        $defaults = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $this->formatHeaders($headers),
        ];

        if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
            $defaults[CURLOPT_POSTFIELDS] = is_array($data) ? http_build_query($data) : $data;
        } elseif (!empty($data)) {
            $defaults[CURLOPT_URL] .= '?' . http_build_query($data);
        }

        curl_setopt_array($ch, $defaults);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($error) {
            throw new \RuntimeException("cURL Network Error: $error", $httpCode);
        }

        if ($httpCode >= 400) {
            // Logic to handle 4xx and 5xx errors specifically if needed, or just expose them
            // Here we provide a detailed error array instead of just body
             return [
                'status' => $httpCode,
                'error' => true,
                'message' => "HTTP Error $httpCode",
                'body' => $response,
                'json' => json_decode($response, true)
            ];
        }

        return [
            'status' => $httpCode,
            'error' => false,
            'body' => $response,
            'json' => json_decode($response, true)
        ];
    }

    private function formatHeaders(array $headers): array
    {
        $formatted = [];
        foreach ($headers as $key => $value) {
            if (is_numeric($key)) {
                $formatted[] = $value;
            } else {
                $formatted[] = "$key: $value";
            }
        }
        return $formatted;
    }
}

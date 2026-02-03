<?php

namespace CommonBackendUtils\thirdparty\clients;

class HttpClient
{
    public function __construct(
        private readonly array $defaultConfig = []
    ) {}

    public function request(string $method, string $url, array $options = []): array
    {
        $config = array_merge($this->defaultConfig, $options);
        
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        
        if (isset($config['headers'])) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $this->formatHeaders($config['headers']));
        }
        
        if (isset($config['body'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $config['body']);
        }
        
        if (isset($config['timeout'])) {
            curl_setopt($ch, CURLOPT_TIMEOUT, $config['timeout']);
        }

        if (isset($config['auth'])) {
            curl_setopt($ch, CURLOPT_USERPWD, $config['auth'][0] . ':' . $config['auth'][1]);
        }

        $response = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            throw new \RuntimeException("HTTP request failed: $error");
        }
        
        return [
            'statusCode' => $statusCode,
            'body' => $response,
            'json' => json_decode($response, true)
        ];
    }

    private function formatHeaders(array $headers): array
    {
        $formatted = [];
        foreach ($headers as $key => $value) {
            $formatted[] = is_numeric($key) ? $value : "$key: $value";
        }
        return $formatted;
    }
}

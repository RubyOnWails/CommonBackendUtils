<?php

namespace CommonBackendUtils\thirdparty\clients;

class ClientFactory
{
    public static function create(string $type, array $config): object
    {
        return match ($type) {
            'http' => new HttpClient($config),
            'smtp' => new SmtpClient(
                host: $config['host'],
                port: (int)($config['port'] ?? 587),
                username: $config['username'],
                password: $config['password'],
                encryption: $config['encryption'] ?? 'tls',
                timeout: (int)($config['timeout'] ?? 30)
            ),
            default => throw new \InvalidArgumentException("Unknown client type: $type. Supported types: http, smtp."),
        };
    }
}

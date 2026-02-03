<?php

namespace CommonBackendUtils\thirdparty\servers;

class ServerLoader
{
    private array $servers = [];

    public function __construct(string $configPath = null)
    {
        if ($configPath && file_exists($configPath)) {
            $this->loadFromFile($configPath);
        }
    }

    public function loadFromFile(string $path): void
    {
        $content = file_get_contents($path);
        $data = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
            $this->servers = array_merge($this->servers, $data);
        }
    }

    public function addServer(string $name, array $config): void
    {
        $this->servers[$name] = $config;
    }

    public function getServer(string $name): ?array
    {
        return $this->servers[$name] ?? null;
    }

    public function getAllServers(): array
    {
        return $this->servers;
    }
}

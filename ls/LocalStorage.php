<?php

namespace CommonBackendUtils\ls;

class LocalStorage
{
    public function __construct(
        private readonly string $storagePath
    ) {
        if (!is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0755, true);
        }
    }

    public function set(string $key, mixed $value): void
    {
        $file = $this->getFilePath($key);
        file_put_contents($file, serialize($value));
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $file = $this->getFilePath($key);
        if (!file_exists($file)) {
            return $default;
        }
        return unserialize(file_get_contents($file));
    }

    public function delete(string $key): void
    {
        $file = $this->getFilePath($key);
        if (file_exists($file)) {
            unlink($file);
        }
    }

    public function has(string $key): bool
    {
        return file_exists($this->getFilePath($key));
    }

    public function clear(): void
    {
        $files = glob($this->storagePath . '/*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    private function getFilePath(string $key): string
    {
        return $this->storagePath . '/' . md5($key) . '.store';
    }
}

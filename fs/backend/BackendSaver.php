<?php

namespace CommonBackendUtils\fs\backend;

class BackendSaver
{
    public function __construct(
        private readonly string $basePath
    ) {
        if (!is_dir($this->basePath)) {
            mkdir($this->basePath, 0755, true);
        }
    }

    public function save(string $filename, string $content): bool
    {
        $path = $this->getSafePath($filename);
        return file_put_contents($path, $content) !== false;
    }

    public function append(string $filename, string $content): bool
    {
        $path = $this->getSafePath($filename);
        return file_put_contents($path, $content, FILE_APPEND) !== false;
    }

    /**
     * Ensures the filename cannot traverse up directories.
     */
    private function getSafePath(string $filename): string
    {
        $filename = basename($filename); // Remove path info
        return $this->basePath . '/' . $filename;
    }
}

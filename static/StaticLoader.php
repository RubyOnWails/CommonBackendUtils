<?php

namespace CommonBackendUtils\static;

class StaticLoader
{
    public function serve(string $filePath): void
    {
        if (!file_exists($filePath)) {
            http_response_code(404);
            echo "404 Not Found";
            return;
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeTypes = [
            'css' => 'text/css',
            'js' => 'application/javascript',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'json' => 'application/json',
            'html' => 'text/html',
        ];

        $contentType = $mimeTypes[$ext] ?? 'application/octet-stream';
        
        header('Content-Type: ' . $contentType);
        readfile($filePath);
        exit;
    }
}

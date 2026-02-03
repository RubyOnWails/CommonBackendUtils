<?php

namespace CommonBackendUtils\etc;

class Installer
{
    public static function install(): void
    {
        echo "Starting CommonBackendUtils Installation...\n";
        
        self::checkPhpVersion();
        self::checkExtensions();
        self::createDirectories();
        self::setupConfiguration();
        self::initializeDatabase();
        
        echo "\nInstallation completed successfully!\n";
    }

    private static function checkPhpVersion(): void
    {
        if (version_compare(PHP_VERSION, '8.2.0', '<')) {
            throw new \RuntimeException("PHP 8.2+ is required. Current version: " . PHP_VERSION);
        }
        echo "[x] PHP Version Check (" . PHP_VERSION . ")\n";
    }

    private static function checkExtensions(): void
    {
        $required = ['pdo', 'pdo_mysql', 'json', 'curl', 'mbstring', 'openssl'];
        $missing = [];
        
        foreach ($required as $ext) {
            if (!extension_loaded($ext)) {
                $missing[] = $ext;
            }
        }
        
        if (!empty($missing)) {
            throw new \RuntimeException("Missing required PHP extensions: " . implode(', ', $missing));
        }
        echo "[x] Required Extensions Loaded\n";
    }

    private static function createDirectories(): void
    {
        $dirs = [
            'storage/logs',
            'storage/cache',
            'storage/uploads',
            'storage/sessions',
            'public'
        ];
        
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                if (!mkdir($dir, 0755, true)) {
                    throw new \RuntimeException("Failed to create directory: $dir");
                }
                echo "[+] Created directory: $dir\n";
            }
            
            if (!is_writable($dir)) {
                echo "[!] Warning: Directory $dir is not writable\n";
            }
        }
    }

    private static function setupConfiguration(): void
    {
        $envFile = '.env';
        if (!file_exists($envFile)) {
            if (file_exists('.env.example')) {
                copy('.env.example', $envFile);
                echo "[+] Created .env from example\n";
            } else {
                // Generate a basic .env
                $key = bin2hex(random_bytes(32));
                $content = "APP_ENV=local\nAPP_KEY=$key\nDB_HOST=127.0.0.1\nDB_NAME=common_utils\nDB_USER=root\nDB_PASS=\n";
                file_put_contents($envFile, $content);
                echo "[+] Created default .env\n";
            }
        } else {
            echo "[ ] .env already exists\n";
        }
    }

    private static function initializeDatabase(): void
    {
        self::loadEnv();
        
        try {
            $config = \CommonBackendUtils\databases\DatabaseConfig::fromEnv();
            // Allow failure if envs are empty/default
            if (empty($config->password) && $config->username === 'root') {
                 // Try anyway, local dev
            }
            
            $db = new \CommonBackendUtils\databases\DatabaseService($config);
            $db->connect();
            
            $mh = new \CommonBackendUtils\databases\mh\MigrationHandler($db, __DIR__ . '/../../databases/migrations');
            if (is_dir(__DIR__ . '/../../databases/migrations')) {
                $count = $mh->migrate();
                echo "[+] Database initialized. Migrations run: " . count($count) . "\n";
            } else {
                 echo "[ ] No migrations directory found, skipping migrations.\n";
            }
            
        } catch (\Throwable $e) {
            echo "[!] Database initialization failed: " . $e->getMessage() . "\n";
            echo "    Make sure to configure .env and create the database.\n";
        }
    }

    private static function loadEnv(): void
    {
        if (file_exists('.env')) {
            $lines = file('.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (str_starts_with(trim($line), '#')) continue;
                if (str_contains($line, '=')) {
                    [$name, $value] = explode('=', $line, 2);
                    $name = trim($name);
                    $value = trim($value);
                    if (!getenv($name)) {
                        putenv("$name=$value");
                        $_ENV[$name] = $value;
                    }
                }
            }
        }
    }
}

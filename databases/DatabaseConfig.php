<?php

namespace CommonBackendUtils\databases;

class DatabaseConfig
{
    public function __construct(
        public readonly string $host,
        public readonly string $database,
        public readonly string $username,
        public readonly string $password,
        public readonly int $port = 3306,
        public readonly string $driver = 'mysql',
        public readonly array $options = []
    ) {}

    public function getDsn(): string
    {
        return sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $this->driver,
            $this->host,
            $this->port,
            $this->database
        );
    }

    public static function fromEnv(): self
    {
        return new self(
            host: getenv('DB_HOST') ?: 'localhost',
            database: getenv('DB_NAME') ?: 'test',
            username: getenv('DB_USER') ?: 'root',
            password: getenv('DB_PASS') ?: '',
            port: (int)(getenv('DB_PORT') ?: 3306),
            driver: getenv('DB_DRIVER') ?: 'mysql'
        );
    }
}

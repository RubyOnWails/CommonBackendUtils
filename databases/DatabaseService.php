<?php

namespace CommonBackendUtils\databases;

use PDO;
use PDOException;

class DatabaseService
{
    private ?PDO $pdo = null;

    public function __construct(
        private readonly DatabaseConfig $config
    ) {}

    public function connect(): void
    {
        if ($this->pdo !== null) {
            return;
        }

        try {
            $this->pdo = new PDO(
                $this->config->getDsn(),
                $this->config->username,
                $this->config->password,
                array_merge([
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ], $this->config->options)
            );
        } catch (PDOException $e) {
            throw new \RuntimeException("Database connection failed: " . $e->getMessage(), 0, $e);
        }
    }

    public function getConnection(): PDO
    {
        $this->connect();
        return $this->pdo;
    }

    public function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function fetchOne(string $sql, array $params = []): mixed
    {
        return $this->query($sql, $params)->fetch();
    }

    public function insert(string $table, array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        
        $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
        
        $this->query($sql, array_values($data));
        
        return (int)$this->getConnection()->lastInsertId();
    }

    public function update(string $table, array $data, array $where): int
    {
        $set = [];
        $values = [];
        
        foreach ($data as $col => $val) {
            $set[] = "$col = ?";
            $values[] = $val;
        }
        
        $whereClause = [];
        foreach ($where as $col => $val) {
            $whereClause[] = "$col = ?";
            $values[] = $val;
        }
        
        $sql = "UPDATE $table SET " . implode(', ', $set) . " WHERE " . implode(' AND ', $whereClause);
        
        $stmt = $this->query($sql, $values);
        return $stmt->rowCount();
    }
    
    public function beginTransaction(): void
    {
        $this->getConnection()->beginTransaction();
    }

    public function commit(): void
    {
        $this->getConnection()->commit();
    }

    public function rollBack(): void
    {
        $this->getConnection()->rollBack();
    }
}

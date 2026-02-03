<?php

namespace CommonBackendUtils\databases\mh;

use CommonBackendUtils\databases\DatabaseService;

class MigrationHandler
{
    public function __construct(
        private readonly DatabaseService $db,
        private readonly string $migrationsPath
    ) {}

    public function initMigrationTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS migrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL,
            batch INT NOT NULL,
            executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $this->db->query($sql);
    }

    public function getAppliedMigrations(): array
    {
        $this->initMigrationTable();
        $rows = $this->db->fetchAll("SELECT migration FROM migrations");
        return array_column($rows, 'migration');
    }

    public function migrate(): array
    {
        $applied = $this->getAppliedMigrations();
        $files = glob($this->migrationsPath . '/*.php');
        $batch = $this->getNextBatchNumber();
        $executed = [];

        foreach ($files as $file) {
            $migrationName = basename($file, '.php');
            if (in_array($migrationName, $applied)) {
                continue;
            }

            require_once $file;
            $className = $this->getClassNameFromFile($file);
            
            if ($className && class_exists($className) && method_exists($className, 'up')) {
                $instance = new $className($this->db);
                $instance->up();
                
                $this->logMigration($migrationName, $batch);
                $executed[] = $migrationName;
            }
        }

        return $executed;
    }

    public function rollback(int $steps = 1): array
    {
        $this->initMigrationTable();
        $migrations = $this->db->fetchAll("SELECT * FROM migrations ORDER BY id DESC LIMIT ?", [$steps]);
        $rolledBack = [];

        foreach ($migrations as $migration) {
            $file = $this->migrationsPath . '/' . $migration['migration'] . '.php';
            if (file_exists($file)) {
                require_once $file;
                $className = $this->getClassNameFromFile($file);
                
                if ($className && class_exists($className) && method_exists($className, 'down')) {
                    $instance = new $className($this->db);
                    $instance->down();
                    
                    $this->removeMigration($migration['id']);
                    $rolledBack[] = $migration['migration'];
                }
            }
        }

        return $rolledBack;
    }

    private function getNextBatchNumber(): int
    {
        $result = $this->db->fetchOne("SELECT MAX(batch) as max_batch FROM migrations");
        return ($result['max_batch'] ?? 0) + 1;
    }

    private function logMigration(string $migration, int $batch): void
    {
        $this->db->insert('migrations', [
            'migration' => $migration,
            'batch' => $batch
        ]);
    }

    private function removeMigration(int $id): void
    {
        $this->db->query("DELETE FROM migrations WHERE id = ?", [$id]);
    }

    private function getClassNameFromFile(string $file): ?string
    {
        $content = file_get_contents($file);
        $tokens = token_get_all($content);
        $namespace = '';
        $class = '';
        
        for ($i = 0; $i < count($tokens); $i++) {
            if ($tokens[$i][0] === T_NAMESPACE) {
                for ($j = $i + 1; $j < count($tokens); $j++) {
                    if ($tokens[$j][0] === T_STRING) {
                        $namespace .= $tokens[$j][1] . '\\';
                    } else if ($tokens[$j] === '{' || $tokens[$j] === ';') {
                        break;
                    }
                }
            }

            if ($tokens[$i][0] === T_CLASS) {
                for ($j = $i + 1; $j < count($tokens); $j++) {
                    if ($tokens[$j][0] === T_WHITESPACE) {
                        continue;
                    }

                    if ($tokens[$j][0] === T_STRING) {
                        $class = $tokens[$j][1];
                        break;
                    }
                }
            }
        }
        
        $fullClassName = trim($namespace, '\\') . '\\' . $class;
        return class_exists($fullClassName) ? $fullClassName : null;
    }
}

<?php

declare(strict_types=1);

/** Remembers which SQL files of a plugin's migrations/ folder have run. Creates its own table when needed. */
final class PluginMigrationRepository
{
    /** @return list<string> file names */
    public function applied(string $plugin): array
    {
        try {
            $stmt = Database::pdo()->prepare('SELECT migration FROM plugin_migrations WHERE plugin = ?');
            $stmt->execute([$plugin]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $error) {
            if ($error->getCode() === '42S02') { // no such table: no plugin has run a migration yet
                return [];
            }
            throw $error;
        }
    }

    public function record(string $plugin, string $migration): void
    {
        $stmt = Database::pdo()->prepare('INSERT INTO plugin_migrations (plugin, migration) VALUES (?, ?)');
        $stmt->execute([$plugin, $migration]);
    }

    public function createTable(): void
    {
        Database::pdo()->exec(
            'CREATE TABLE IF NOT EXISTS plugin_migrations (
               plugin VARCHAR(100) NOT NULL,
               migration VARCHAR(150) NOT NULL,
               applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
               PRIMARY KEY (plugin, migration)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /** Makes simultaneous requests wait, so that no migration runs twice. */
    public function lock(): void
    {
        if ((int) Database::pdo()->query("SELECT GET_LOCK(MD5(CONCAT(DATABASE(), '.plugins')), 30)")->fetchColumn() !== 1) {
            throw new RuntimeException('Another request is still updating the database.');
        }
    }

    public function unlock(): void
    {
        Database::pdo()->query("SELECT RELEASE_LOCK(MD5(CONCAT(DATABASE(), '.plugins')))")->fetchColumn();
    }
}

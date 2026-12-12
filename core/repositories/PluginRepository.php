<?php

declare(strict_types=1);

/** Which plugins are active. A row means active, no row means inactive. */
final class PluginRepository
{
    /** @return list<string> */
    public function activeSlugs(): array
    {
        return Database::pdo()
            ->query('SELECT slug FROM plugins ORDER BY slug ASC')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function activate(string $slug): void
    {
        $stmt = Database::pdo()->prepare('INSERT IGNORE INTO plugins (slug) VALUES (?)');
        $stmt->execute([$slug]);
    }

    public function deactivate(string $slug): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM plugins WHERE slug = ?');
        $stmt->execute([$slug]);
    }
}

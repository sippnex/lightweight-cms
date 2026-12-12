<?php

declare(strict_types=1);

/** Entries of all plugin collections, for example calendar events. */
final class PluginItemRepository
{
    public function all(string $plugin, string $collection): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM plugin_items WHERE plugin = ? AND collection = ? ORDER BY id ASC');
        $stmt->execute([$plugin, $collection]);
        return array_map([$this, 'decode'], $stmt->fetchAll());
    }

    public function find(string $plugin, string $collection, int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM plugin_items WHERE plugin = ? AND collection = ? AND id = ?');
        $stmt->execute([$plugin, $collection, $id]);
        $row = $stmt->fetch();
        return $row ? $this->decode($row) : null;
    }

    public function create(string $plugin, string $collection, array $data): int
    {
        $stmt = Database::pdo()->prepare('INSERT INTO plugin_items (plugin, collection, data_json) VALUES (?, ?, ?)');
        $stmt->execute([$plugin, $collection, $this->encode($data)]);
        return (int) Database::pdo()->lastInsertId();
    }

    public function update(string $plugin, string $collection, int $id, array $data): void
    {
        $stmt = Database::pdo()->prepare('UPDATE plugin_items SET data_json = ? WHERE plugin = ? AND collection = ? AND id = ?');
        $stmt->execute([$this->encode($data), $plugin, $collection, $id]);
    }

    public function delete(string $plugin, string $collection, int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM plugin_items WHERE plugin = ? AND collection = ? AND id = ?');
        $stmt->execute([$plugin, $collection, $id]);
    }

    private function encode(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }

    private function decode(array $row): array
    {
        $data = json_decode((string) $row['data_json'], true);
        $row['data'] = is_array($data) ? $data : [];
        return $row;
    }
}

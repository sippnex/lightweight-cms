<?php

declare(strict_types=1);

final class MediaRepository
{
    public function all(): array
    {
        return Database::pdo()
            ->query('SELECT * FROM media ORDER BY created_at DESC, id DESC')
            ->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM media WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO media (original_name, stored_name, path, mime, size, alt)
             VALUES (:original_name, :stored_name, :path, :mime, :size, :alt)'
        );
        $stmt->execute($data);
        return (int) Database::pdo()->lastInsertId();
    }

    public function updateAlt(int $id, ?string $alt): void
    {
        $stmt = Database::pdo()->prepare('UPDATE media SET alt = :alt WHERE id = :id');
        $stmt->execute(['alt' => $alt, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM media WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function count(): int
    {
        return (int) Database::pdo()->query('SELECT COUNT(*) FROM media')->fetchColumn();
    }
}

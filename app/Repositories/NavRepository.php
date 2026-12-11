<?php

declare(strict_types=1);

final class NavRepository
{
    public function all(?string $location = null): array
    {
        if ($location) {
            $stmt = Database::pdo()->prepare(
                'SELECT * FROM nav_items WHERE location = ? ORDER BY sort_order ASC, id ASC'
            );
            $stmt->execute([$location]);
            return $stmt->fetchAll();
        }
        return Database::pdo()
            ->query('SELECT * FROM nav_items ORDER BY location ASC, sort_order ASC, id ASC')
            ->fetchAll();
    }

    public function active(string $location): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM nav_items WHERE location = ? AND is_active = 1 ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute([$location]);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM nav_items WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO nav_items (label, href, location, sort_order, is_active, exact_match, active_prefix)
             VALUES (:label, :href, :location, :sort_order, :is_active, :exact_match, :active_prefix)'
        );
        $stmt->execute($data);
        return (int) Database::pdo()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $stmt = Database::pdo()->prepare(
            'UPDATE nav_items SET label = :label, href = :href, location = :location, sort_order = :sort_order,
             is_active = :is_active, exact_match = :exact_match, active_prefix = :active_prefix WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM nav_items WHERE id = ?');
        $stmt->execute([$id]);
    }
}

<?php

declare(strict_types=1);

final class HomeSectionRepository
{
    public function all(): array
    {
        $rows = Database::pdo()
            ->query('SELECT * FROM home_sections ORDER BY sort_order ASC, id ASC')
            ->fetchAll();
        return array_map([$this, 'decode'], $rows);
    }

    public function active(): array
    {
        $rows = Database::pdo()
            ->query('SELECT * FROM home_sections WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')
            ->fetchAll();
        return array_map([$this, 'decode'], $rows);
    }

    public function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM home_sections WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $this->decode($row) : null;
    }

    public function create(array $data): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO home_sections (type, title, settings_json, sort_order, is_active)
             VALUES (:type, :title, :settings_json, :sort_order, :is_active)'
        );
        $stmt->execute($data);
        return (int) Database::pdo()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $stmt = Database::pdo()->prepare(
            'UPDATE home_sections SET type = :type, title = :title, settings_json = :settings_json,
             sort_order = :sort_order, is_active = :is_active WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM home_sections WHERE id = ?');
        $stmt->execute([$id]);
    }

    private function decode(array $row): array
    {
        $settings = $row['settings_json'] ?? '{}';
        if (is_string($settings)) {
            $decoded = json_decode($settings, true);
            $row['settings'] = is_array($decoded) ? $decoded : [];
        } else {
            $row['settings'] = [];
        }
        return $row;
    }
}

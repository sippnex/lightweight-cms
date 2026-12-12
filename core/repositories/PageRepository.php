<?php

declare(strict_types=1);

final class PageRepository
{
    public function all(): array
    {
        return Database::pdo()
            ->query('SELECT * FROM pages ORDER BY title ASC')
            ->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM pages WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findBySlug(string $slug, bool $publishedOnly = true): ?array
    {
        $sql = 'SELECT * FROM pages WHERE slug = ?';
        if ($publishedOnly) {
            $sql .= " AND status = 'published'";
        }
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO pages (title, slug, meta_description, body_html, status, template)
             VALUES (:title, :slug, :meta_description, :body_html, :status, :template)'
        );
        $stmt->execute($data);
        return (int) Database::pdo()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $stmt = Database::pdo()->prepare(
            'UPDATE pages SET title = :title, slug = :slug, meta_description = :meta_description,
             body_html = :body_html, status = :status, template = :template WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM pages WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        if ($exceptId) {
            $stmt = Database::pdo()->prepare('SELECT id FROM pages WHERE slug = ? AND id != ?');
            $stmt->execute([$slug, $exceptId]);
        } else {
            $stmt = Database::pdo()->prepare('SELECT id FROM pages WHERE slug = ?');
            $stmt->execute([$slug]);
        }
        return (bool) $stmt->fetch();
    }
}

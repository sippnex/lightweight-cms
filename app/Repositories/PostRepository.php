<?php

declare(strict_types=1);

final class PostRepository
{
    public function all(): array
    {
        return Database::pdo()
            ->query('SELECT * FROM posts ORDER BY COALESCE(published_at, created_at) DESC')
            ->fetchAll();
    }

    public function published(int $limit = 0): array
    {
        $sql = "SELECT * FROM posts WHERE status = 'published' AND published_at IS NOT NULL
                ORDER BY published_at DESC";
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }
        return Database::pdo()->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM posts WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findBySlug(string $slug, bool $publishedOnly = true): ?array
    {
        $sql = 'SELECT * FROM posts WHERE slug = ?';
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
            'INSERT INTO posts (title, slug, teaser, body_html, image_path, image_alt, status, published_at)
             VALUES (:title, :slug, :teaser, :body_html, :image_path, :image_alt, :status, :published_at)'
        );
        $stmt->execute($data);
        return (int) Database::pdo()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $stmt = Database::pdo()->prepare(
            'UPDATE posts SET title = :title, slug = :slug, teaser = :teaser, body_html = :body_html,
             image_path = :image_path, image_alt = :image_alt, status = :status, published_at = :published_at
             WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM posts WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        if ($exceptId) {
            $stmt = Database::pdo()->prepare('SELECT id FROM posts WHERE slug = ? AND id != ?');
            $stmt->execute([$slug, $exceptId]);
        } else {
            $stmt = Database::pdo()->prepare('SELECT id FROM posts WHERE slug = ?');
            $stmt->execute([$slug]);
        }
        return (bool) $stmt->fetch();
    }

    public function countPublished(): int
    {
        return (int) Database::pdo()
            ->query("SELECT COUNT(*) FROM posts WHERE status = 'published'")
            ->fetchColumn();
    }
}

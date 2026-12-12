<?php

declare(strict_types=1);

final class ContactFormMessageRepository
{
    /** Newest first. */
    public function page(int $page, int $perPage): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM contact_form_messages ORDER BY id DESC LIMIT ? OFFSET ?');
        $stmt->bindValue(1, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(2, ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function count(): int
    {
        return (int) Database::pdo()->query('SELECT COUNT(*) FROM contact_form_messages')->fetchColumn();
    }

    public function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM contact_form_messages WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO contact_form_messages (name, email, message, page) VALUES (:name, :email, :message, :page)'
        );
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM contact_form_messages WHERE id = ?');
        $stmt->execute([$id]);
    }
}

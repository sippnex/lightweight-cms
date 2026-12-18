<?php

declare(strict_types=1);

/**
 * Submissions. "data" is a list of key, label, type and value (for inserted forms: the number of entries,
 * and "multiple"). The labels are stored too, so that old submissions stay readable after a form was
 * changed. "values" is the same list with the keys as index.
 */
final class FormsSubmissionRepository
{
    /** Newest first, including entries that were sent as part of another form. */
    public function page(int $formId, int $page, int $perPage): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM forms_submissions WHERE form_id = ? ORDER BY id DESC LIMIT ? OFFSET ?');
        $stmt->bindValue(1, $formId, PDO::PARAM_INT);
        $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(3, ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([$this, 'decode'], $stmt->fetchAll());
    }

    /** @return array<int, int> form id => number of submissions */
    public function counts(): array
    {
        return Database::pdo()
            ->query('SELECT form_id, COUNT(*) FROM forms_submissions GROUP BY form_id')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM forms_submissions WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $this->decode($row) : null;
    }

    /** Entries of repeated forms: parent field key => submissions. */
    public function entries(int $id): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM forms_submissions WHERE parent_id = ? ORDER BY id ASC');
        $stmt->execute([$id]);
        $entries = [];
        foreach ($stmt->fetchAll() as $row) {
            $entries[$row['parent_field']][] = $this->decode($row);
        }
        return $entries;
    }

    /** Store a submission and all its entries, or nothing at all. $values come from FormsValidator. */
    public function create(array $form, array $repeated, array $values, string $page): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $id = $this->insert($form, $values, $page, null, null);
            foreach ($form['fields'] as $field) {
                if ($field['type'] !== 'form') {
                    continue;
                }
                foreach ($values[$field['key']] as $entry) {
                    $this->insert($repeated[$field['form_id']], $entry, $page, $id, $field['key']);
                }
            }
            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }

    /** Also deletes the entries that were sent with the submission. */
    public function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM forms_submissions WHERE id = ? OR parent_id = ?');
        $stmt->execute([$id, $id]);
    }

    /** Deletes all submissions of a form and the entries that were sent with them. */
    public function deleteForForm(int $formId): void
    {
        $stmt = Database::pdo()->prepare(
            'DELETE entry FROM forms_submissions entry
             JOIN forms_submissions parent ON parent.id = entry.parent_id WHERE parent.form_id = ?'
        );
        $stmt->execute([$formId]);
        $stmt = Database::pdo()->prepare('DELETE FROM forms_submissions WHERE form_id = ?');
        $stmt->execute([$formId]);
    }

    /** A stored value as text for the admin. Not escaped. */
    public static function text(?array $item): string
    {
        return match ($item['type'] ?? null) {
            null => '',
            'checkbox' => $item['value'] ? t('common.yes') : t('common.no'),
            'checkboxes' => implode(', ', (array) $item['value']),
            'date' => format_date($item['value']),
            default => (string) $item['value'],
        };
    }

    private function insert(array $form, array $values, string $page, ?int $parentId, ?string $parentField): int
    {
        $data = [];
        foreach ($form['fields'] as $field) {
            $value = $values[$field['key']];
            $item = [
                'key' => $field['key'],
                'label' => $field['label'],
                'type' => $field['type'],
                'value' => $field['type'] === 'form' ? count($value) : $value,
            ];
            $data[] = $field['type'] === 'form' ? $item + ['multiple' => $field['multiple']] : $item;
        }
        $stmt = Database::pdo()->prepare(
            'INSERT INTO forms_submissions (form_id, parent_id, parent_field, data_json, page) VALUES (?, ?, ?, ?, ?)'
        );
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $stmt->execute([$form['id'], $parentId, $parentField, $json, $page]);
        return (int) Database::pdo()->lastInsertId();
    }

    private function decode(array $row): array
    {
        $row['data'] = json_decode((string) $row['data_json'], true) ?: [];
        $row['values'] = array_column($row['data'], null, 'key');
        return $row;
    }
}

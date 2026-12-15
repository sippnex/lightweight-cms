<?php

declare(strict_types=1);

/**
 * The forms built in the admin. Each field is an array with: key (never changes), type, label,
 * required, key_field (shown in lists and collapsed entries), options (select), and for the type
 * "form": form_id, multiple (repeatable or inserted once), entry_label, min and max.
 */
final class FormsRepository
{
    public function all(): array
    {
        $rows = Database::pdo()->query('SELECT * FROM forms_definitions ORDER BY name ASC, id ASC')->fetchAll();
        return array_map([$this, 'decode'], $rows);
    }

    /** @return array<int, string> id => name */
    public function names(): array
    {
        return Database::pdo()
            ->query('SELECT id, name FROM forms_definitions ORDER BY name ASC, id ASC')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM forms_definitions WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $this->decode($row) : null;
    }

    /** The forms that a form inserts (once or repeated): id => form. */
    public function repeated(array $form): array
    {
        $forms = [];
        foreach ($form['fields'] as $field) {
            if ($field['type'] === 'form') {
                $forms[$field['form_id']] ??= $this->find($field['form_id']);
            }
        }
        return array_filter($forms);
    }

    /** Names of the forms that insert this form. @return list<string> */
    public function usedBy(int $id): array
    {
        $names = [];
        foreach ($this->all() as $form) {
            foreach ($form['fields'] as $field) {
                if ($field['type'] === 'form' && $field['form_id'] === $id) {
                    $names[$form['id']] = $form['name'];
                }
            }
        }
        return array_values($names);
    }

    public function create(array $data): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO forms_definitions (name, fields_json, submit_label, success_message)
             VALUES (:name, :fields_json, :submit_label, :success_message)'
        );
        $stmt->execute($this->encode($data));
    }

    public function update(int $id, array $data): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE forms_definitions SET name = :name, fields_json = :fields_json, submit_label = :submit_label,
             success_message = :success_message WHERE id = :id'
        );
        $stmt->execute($this->encode($data) + ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM forms_definitions WHERE id = ?');
        $stmt->execute([$id]);
    }

    private function encode(array $data): array
    {
        $data['fields_json'] = json_encode($data['fields'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        unset($data['fields']);
        return $data;
    }

    private function decode(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $fields = json_decode((string) $row['fields_json'], true) ?: [];
        // Forms saved before these settings existed repeated other forms and had no key fields.
        $row['fields'] = array_map(static fn (array $field): array => $field + ['multiple' => true, 'key_field' => false], $fields);
        return $row;
    }
}

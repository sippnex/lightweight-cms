<?php

declare(strict_types=1);

/** Checks the input of a visitor against the fields of a form. */
final class FormsValidator
{
    public const TYPES = ['text', 'textarea', 'email', 'phone', 'number', 'date', 'select', 'checkbox', 'form'];
    public const MAX_ENTRIES = 100;

    /**
     * Returns "values" (field key => value, for repeated forms a list of such arrays) and "errors"
     * (path => message, where a path is "key" or "key.entry.key").
     */
    public static function check(array $form, array $repeated, array $input): array
    {
        $values = [];
        $errors = [];
        foreach ($form['fields'] as $field) {
            $key = $field['key'];
            $raw = $input[$key] ?? null;
            if ($field['type'] !== 'form') {
                $values[$key] = self::value($field, $raw);
                $errors[$key] = self::error($field, $values[$key]);
                continue;
            }

            $values[$key] = [];
            $entryFields = $repeated[$field['form_id']]['fields'] ?? [];
            foreach (is_array($raw) ? array_values(array_filter($raw, 'is_array')) : [] as $i => $entry) {
                foreach ($entryFields as $entryField) {
                    $value = self::value($entryField, $entry[$entryField['key']] ?? null);
                    $values[$key][$i][$entryField['key']] = $value;
                    $errors["{$key}.{$i}.{$entryField['key']}"] = self::error($entryField, $value);
                }
            }
            $count = count($values[$key]);
            $min = self::minEntries($field);
            $max = self::maxEntries($form, $field, $repeated);
            if ($count < $min || $count > $max) {
                $errors[$key] = t('forms.error_count', ['min' => $min, 'max' => $max]);
            }
        }
        return ['values' => $values, 'errors' => array_filter($errors)];
    }

    /** How many entries a visitor must add. A form that is inserted once has exactly one. */
    public static function minEntries(array $field): int
    {
        return $field['multiple'] ? $field['min'] : 1;
    }

    /**
     * How many entries a visitor can add. PHP silently drops everything after max_input_vars inputs
     * (1000 by default), so big forms allow fewer entries than set in the admin.
     */
    public static function maxEntries(array $form, array $field, array $repeated): int
    {
        if (!$field['multiple']) {
            return 1;
        }
        $blocks = count(array_filter($form['fields'], static fn (array $f): bool => $f['type'] === 'form'));
        $inputs = (int) (ini_get('max_input_vars') ?: 1000) - count($form['fields']) - 10;
        $perEntry = count($repeated[$field['form_id']]['fields'] ?? []) + 1; // + the hidden "_entry" input
        return max(1, min($field['max'], intdiv(intdiv($inputs, $blocks), $perEntry)));
    }

    private static function value(array $field, mixed $raw): string|bool
    {
        if ($field['type'] === 'checkbox') {
            return $raw === '1';
        }
        $text = is_string($raw) ? trim(str_replace("\r\n", "\n", $raw)) : '';
        return preg_match('//u', $text) === 1 ? $text : ''; // drop invalid UTF-8
    }

    private static function error(array $field, string|bool $value): ?string
    {
        if ($value === '' || $value === false) {
            return $field['required'] ? t('forms.error_required') : null;
        }
        $isValid = match ($field['type']) {
            'checkbox' => true,
            'textarea' => preg_match('/^.{1,5000}$/Dsu', $value) === 1,
            'email' => strlen($value) <= 190 && filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'phone' => preg_match('~^[0-9+()/ .\-]{3,40}$~D', $value) === 1,
            'number' => strlen($value) <= 30 && is_numeric($value),
            'date' => preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D', $value, $m) === 1
                && checkdate((int) $m[2], (int) $m[3], (int) $m[1]),
            'select' => in_array($value, $field['options'], true),
            default => preg_match('/^.{1,500}$/Du', $value) === 1,
        };
        return $isValid ? null : t('forms.error_' . $field['type']);
    }
}

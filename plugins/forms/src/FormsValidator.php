<?php

declare(strict_types=1);

/** Checks the input of a visitor against the fields of a form. js/forms.js checks the same in the browser. */
final class FormsValidator
{
    public const TYPES = ['text', 'textarea', 'email', 'phone', 'number', 'date', 'select', 'checkbox', 'checkboxes', 'form'];
    public const MAX_ENTRIES = 100;
    /** The longest text a field accepts, also when no maximum is set in the admin. */
    public const MAX_LENGTH = ['text' => 500, 'textarea' => 5000, 'email' => 190, 'phone' => 40];

    /**
     * Returns "values" (field key => value, for inserted forms a list of such arrays) and "errors"
     * (path => message, where a path is "key" or "key.entry.key"). Hidden and deactivated fields
     * (see FormsRules) are not checked, and their value is empty.
     */
    public static function check(array $form, array $repeated, array $input): array
    {
        $errors = [];
        $values = self::checkFields($form, $form['fields'], $form['rules'], $repeated, $input, '', $errors);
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
        $inputs = (int) (ini_get('max_input_vars') ?: 1000) - self::inputCount($form['fields']) - 10;
        $perEntry = self::inputCount($repeated[$field['form_id']]['fields'] ?? []) + 1; // + the hidden "_entry" input
        return max(1, min($field['max'], intdiv(intdiv($inputs, $blocks), $perEntry)));
    }

    /** How many inputs the fields send at most: a checkbox group sends one per option. */
    private static function inputCount(array $fields): int
    {
        $count = 0;
        foreach ($fields as $field) {
            $count += $field['type'] === 'checkboxes' ? max(1, count($field['options'])) : 1;
        }
        return $count;
    }

    /**
     * The fields of a form or of one entry. The rules of that form decide which fields are visible,
     * required and active; hidden and deactivated fields are empty and not checked.
     */
    private static function checkFields(array $form, array $fields, array $rules, array $repeated, array $input, string $path, array &$errors): array
    {
        $raw = [];
        foreach ($fields as $field) {
            if ($field['type'] !== 'form') {
                $raw[$field['key']] = self::value($field, $input[$field['key']] ?? null);
            }
        }
        $states = FormsRules::states($rules, $fields, $raw);
        $values = FormsRules::effectiveValues($raw, $states, array_column($fields, null, 'key'));
        foreach ($fields as $field) {
            $key = $field['key'];
            $state = $states[$key];
            $isActive = $state['visible'] && $state['enabled'];
            if ($field['type'] === 'form') {
                $values[$key] = $isActive ? self::entries($form, $field, $repeated, $input[$key] ?? null, $errors) : [];
            } elseif ($isActive) {
                $errors[$path . $key] = self::error($field, $values[$key], $state['required']);
            }
        }
        // In the order of the fields, as before.
        return array_merge(array_flip(array_column($fields, 'key')), $values);
    }

    /** The entries of an inserted form. Each entry is checked like a form of its own. */
    private static function entries(array $form, array $field, array $repeated, mixed $raw, array &$errors): array
    {
        $key = $field['key'];
        $entryFields = $repeated[$field['form_id']]['fields'] ?? [];
        $entries = [];
        foreach (is_array($raw) ? array_values(array_filter($raw, 'is_array')) : [] as $i => $entry) {
            $entries[] = self::checkFields($form, $entryFields, $repeated[$field['form_id']]['rules'] ?? [], $repeated, $entry, "{$key}.{$i}.", $errors);
        }
        $min = self::minEntries($field);
        $max = self::maxEntries($form, $field, $repeated);
        if (count($entries) < $min || count($entries) > $max) {
            $errors[$key] = t('forms.error_count', ['min' => $min, 'max' => $max]);
        }
        return $entries;
    }

    /** A text, true or false for a checkbox, or the checked options of a checkbox group (in their order). */
    private static function value(array $field, mixed $raw): string|bool|array
    {
        if ($field['type'] === 'checkbox') {
            return $raw === '1';
        }
        if ($field['type'] === 'checkboxes') {
            $checked = is_array($raw) ? array_filter($raw, 'is_string') : [];
            return array_values(array_intersect($field['options'], $checked));
        }
        $text = is_string($raw) ? trim(str_replace("\r\n", "\n", $raw)) : '';
        return preg_match('//u', $text) === 1 ? $text : ''; // drop invalid UTF-8
    }

    private static function error(array $field, string|bool|array $value, bool $required): ?string
    {
        if ($value === '' || $value === false || $value === []) {
            return $required ? t('forms.error_required') : null;
        }
        if ($value === true) {
            return null;
        }
        if (is_array($value)) {
            return self::countError($field, count($value));
        }
        $isValid = match ($field['type']) {
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'phone' => preg_match('~^[0-9+()/ .\-]{3,40}$~D', $value) === 1,
            'number' => strlen($value) <= 30 && is_numeric($value),
            'date' => self::isDate($value),
            'select' => in_array($value, $field['options'], true),
            'text' => !str_contains($value, "\n"),
            default => true,
        };
        if (!$isValid || mb_strlen($value) > (self::MAX_LENGTH[$field['type']] ?? 500)) {
            return t('forms.error_' . $field['type']);
        }
        return self::limitError($field, $value);
    }

    /** The limits set under "Validation" in the admin. */
    private static function limitError(array $field, string $value): ?string
    {
        ['min' => $min, 'max' => $max, 'integer' => $integer] = $field['validation'];
        switch ($field['type']) {
            case 'text':
            case 'textarea':
                $length = mb_strlen($value);
                return match (true) {
                    $min !== '' && $length < (int) $min => t('forms.error_min_length', ['min' => $min]),
                    $max !== '' && $length > (int) $max => t('forms.error_max_length', ['max' => $max]),
                    default => null,
                };
            case 'number':
                return match (true) {
                    $integer && preg_match('/^[+-]?\d+$/D', $value) !== 1 => t('forms.error_integer'),
                    $min !== '' && (float) $value < (float) $min => t('forms.error_min_number', ['min' => $min]),
                    $max !== '' && (float) $value > (float) $max => t('forms.error_max_number', ['max' => $max]),
                    default => null,
                };
            case 'date':
                return match (true) {
                    $min !== '' && $value < $min => t('forms.error_min_date', ['min' => format_date($min)]),
                    $max !== '' && $value > $max => t('forms.error_max_date', ['max' => format_date($max)]),
                    default => null,
                };
        }
        return null;
    }

    /** The number of checked boxes of a checkbox group, as set under "Validation". */
    private static function countError(array $field, int $count): ?string
    {
        ['min' => $min, 'max' => $max] = $field['validation'];
        return match (true) {
            $min !== '' && $count < (int) $min => t('forms.error_min_checked', ['min' => $min]),
            $max !== '' && $count > (int) $max => t('forms.error_max_checked', ['max' => $max]),
            default => null,
        };
    }

    public static function isDate(string $value): bool
    {
        return preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D', $value, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}

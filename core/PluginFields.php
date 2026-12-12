<?php

declare(strict_types=1);

/**
 * Cleans the values of plugin fields (widget settings and collection entries) by field type.
 * Used when saving and again when rendering, so plugin views always get complete, typed values.
 */
final class PluginFields
{
    /** Widget settings also have to fit into a one-line shortcode, so they cannot use textarea. */
    public const WIDGET_TYPES = ['text', 'number', 'checkbox', 'select', 'url', 'date'];
    public const TYPES = [...self::WIDGET_TYPES, 'textarea'];

    /** Returns exactly the declared fields. Missing or invalid values become the default. */
    public static function clean(array $fields, array $input): array
    {
        $values = [];
        foreach ($fields as $name => $field) {
            $raw = $input[$name] ?? null;
            $values[$name] = is_scalar($raw) ? self::cleanValue($field, $raw) : $field['default'];
        }
        return $values;
    }

    /** Label of the first field that is required but empty, or filled in with an invalid value. */
    public static function firstInvalid(array $fields, array $input): ?string
    {
        $values = self::clean($fields, $input);
        foreach ($fields as $name => $field) {
            $raw = is_scalar($input[$name] ?? null) ? trim((string) $input[$name]) : '';
            if ($values[$name] === '' && ($raw !== '' || $field['required'])) {
                return $field['label'];
            }
        }
        return null;
    }

    private static function cleanValue(array $field, string|int|float|bool $raw): string|int|bool
    {
        $text = trim((string) $raw);
        switch ($field['type']) {
            case 'number':
                if (!is_numeric($text)) {
                    return (int) $field['default'];
                }
                $number = (int) $text;
                $number = $field['min'] === null ? $number : max((int) $field['min'], $number);
                return $field['max'] === null ? $number : min((int) $field['max'], $number);
            case 'checkbox':
                return filter_var($text, FILTER_VALIDATE_BOOLEAN);
            case 'select':
                return array_key_exists($text, $field['options']) ? $text : (string) $field['default'];
            case 'url':
                return preg_match('~^(https?://|mailto:|tel:|/|\./|\.\./|#)~i', $text) === 1 ? $text : '';
            case 'date':
                return preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $text, $m) === 1
                    && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $text : '';
            default:
                return $text;
        }
    }
}

<?php

declare(strict_types=1);

/**
 * The "if" part of a rule (see FormsRules). A condition is a group or a check:
 * - group: ['match' => 'all'|'any'|'none', 'items' => [condition, ...]] (AND, OR, NOT),
 * - check: ['field' => key, 'op' => one of OPERATORS, 'value' => text].
 * The rule's top condition is a group. Groups can contain groups, but only one level deep.
 * js/forms.js evaluates conditions in the same way.
 */
final class FormsCondition
{
    public const MATCHES = ['all', 'any', 'none'];

    /** The operators that fit the type of the field a check looks at. */
    public const OPERATORS = [
        'text' => ['eq', 'neq', 'contains', 'filled', 'empty'],
        'textarea' => ['eq', 'neq', 'contains', 'filled', 'empty'],
        'email' => ['eq', 'neq', 'contains', 'filled', 'empty'],
        'phone' => ['eq', 'neq', 'contains', 'filled', 'empty'],
        'number' => ['eq', 'neq', 'lt', 'gt', 'filled', 'empty'],
        'date' => ['eq', 'neq', 'lt', 'gt', 'filled', 'empty'],
        'select' => ['eq', 'neq', 'filled', 'empty'],
        'checkbox' => ['filled', 'empty'],
        // "contains": this option is checked; filled and empty: at least one or no box is checked.
        'checkboxes' => ['contains', 'filled', 'empty'],
    ];

    /** Operators that compare with a value. The others only look whether the field is filled in. */
    public const WITH_VALUE = ['eq', 'neq', 'contains', 'lt', 'gt'];

    /**
     * Whether the condition is met. $values: field key => value, where hidden and deactivated fields
     * are empty. $fields: all fields of the form by key.
     */
    public static function met(array $condition, array $values, array $fields): bool
    {
        if (isset($condition['match'])) {
            $results = array_map(static fn (array $item): bool => self::met($item, $values, $fields), $condition['items']);
            return match ($condition['match']) {
                'all' => !in_array(false, $results, true),
                'any' => in_array(true, $results, true),
                default => !in_array(true, $results, true), // none
            };
        }

        $type = $fields[$condition['field']]['type'] ?? null;
        $value = $values[$condition['field']] ?? '';
        if ($type === null) {
            return false;
        }
        if (is_array($value)) { // the checked options of a checkbox group
            return match ($condition['op']) {
                'filled' => $value !== [],
                'empty' => $value === [],
                'contains' => in_array((string) $condition['value'], $value, true),
                default => false,
            };
        }
        $value = $value === true ? '1' : ($value === false ? '' : $value);
        $expected = (string) $condition['value'];
        return match ($condition['op']) {
            'filled' => $value !== '',
            'empty' => $value === '',
            'eq' => self::compare($type, $value, $expected) === 0,
            'neq' => self::compare($type, $value, $expected) !== 0,
            'contains' => $expected !== '' && mb_stripos($value, $expected) !== false,
            'lt' => $value !== '' && self::compare($type, $value, $expected) === -1,
            'gt' => $value !== '' && self::compare($type, $value, $expected) === 1,
            default => false,
        };
    }

    /** -1, 0 or 1, or null if the values cannot be compared (for example a text in a number field). */
    private static function compare(string $type, string $a, string $b): ?int
    {
        return match ($type) {
            'number' => is_numeric($a) && is_numeric($b) ? ((float) $a <=> (float) $b) : null,
            'date' => $a <=> $b, // YYYY-MM-DD sorts like a date
            default => mb_strtolower($a) <=> mb_strtolower($b),
        };
    }
}

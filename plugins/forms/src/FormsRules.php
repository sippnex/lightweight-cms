<?php

declare(strict_types=1);

/**
 * The logic of a form: rules "if <condition> then <actions>", edited under "Logic" in the admin.
 * A rule is ['when' => group (see FormsCondition), 'then' => [['action' => ..., 'field' => key], ...]].
 *
 * Each action has an opposite, and the "else" follows from the rules (see decide()):
 * - a field with only "show" rules is hidden until one of them matches,
 * - a field with only "hide" rules is visible until one of them matches,
 * - the same for require/optional and enable/disable. "required" starts from the field's own setting.
 * If rules disagree, hide, optional and disable win.
 *
 * Hidden and deactivated fields are not checked, their value is empty, and conditions see them as empty.
 * js/forms.js does exactly the same in the browser.
 */
final class FormsRules
{
    /** state => [action that sets it, action that clears it] */
    public const STATES = [
        'visible' => ['show', 'hide'],
        'required' => ['require', 'optional'],
        'enabled' => ['enable', 'disable'],
    ];
    public const ACTIONS = ['show', 'hide', 'require', 'optional', 'enable', 'disable'];
    /** An inserted form can be shown, hidden, activated and deactivated, but not required. */
    public const FORM_ACTIONS = ['show', 'hide', 'enable', 'disable'];

    public const MAX_RULES = 100;
    public const MAX_ITEMS = 20;
    /** Rules can depend on each other. This many rounds are enough for every sensible form. */
    private const ROUNDS = 10;

    /**
     * visible, required and enabled for every field: key => ['visible' => bool, ...].
     * $raw are the values as entered (field key => value), inserted forms excluded.
     */
    public static function states(array $rules, array $fields, array $raw): array
    {
        $byKey = array_column($fields, null, 'key');
        $states = array_map(static fn (array $f): array => ['visible' => true, 'required' => $f['required'], 'enabled' => true], $byKey);
        for ($round = 0; $round < self::ROUNDS; $round++) {
            $next = self::resolve($rules, $byKey, self::effectiveValues($raw, $states, $byKey));
            if ($next === $states) {
                break;
            }
            $states = $next;
        }
        return $states;
    }

    /** The values that count: empty for hidden and deactivated fields. */
    public static function effectiveValues(array $raw, array $states, array $byKey): array
    {
        $values = [];
        foreach ($byKey as $key => $field) {
            if ($field['type'] === 'form') {
                continue;
            }
            $active = ($states[$key]['visible'] ?? true) && ($states[$key]['enabled'] ?? true);
            $values[$key] = $active ? ($raw[$key] ?? '') : match ($field['type']) {
                'checkbox' => false,
                'checkboxes' => [],
                default => '',
            };
        }
        return $values;
    }

    private static function resolve(array $rules, array $byKey, array $values): array
    {
        $has = [];
        $matched = [];
        foreach ($rules as $rule) {
            $isMet = FormsCondition::met($rule['when'], $values, $byKey);
            foreach ($rule['then'] as $action) {
                $has[$action['field']][$action['action']] = true;
                if ($isMet) {
                    $matched[$action['field']][$action['action']] = true;
                }
            }
        }
        $states = [];
        foreach ($byKey as $key => $field) {
            $base = ['visible' => true, 'required' => $field['required'], 'enabled' => true];
            foreach (self::STATES as $state => [$on, $off]) {
                $states[$key][$state] = self::decide(
                    $base[$state],
                    isset($has[$key][$on]),
                    isset($has[$key][$off]),
                    isset($matched[$key][$on]),
                    isset($matched[$key][$off]),
                );
            }
        }
        return $states;
    }

    /** The "if" wins over the "else". Without a matching rule, the "else" follows from which rules exist. */
    private static function decide(bool $base, bool $hasOn, bool $hasOff, bool $on, bool $off): bool
    {
        return match (true) {
            $off => false,
            $on => true,
            $hasOn && !$hasOff => false,
            $hasOff && !$hasOn => true,
            default => $base,
        };
    }

    /**
     * Rules from the editor (JSON), checked against the fields of the form.
     * @return array{0: array, 1: ?int} the rules and the number of the first invalid rule (1-based), or null
     */
    public static function clean(mixed $json, array $fields): array
    {
        $input = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($input) || !array_is_list($input)) {
            return [[], null];
        }
        $byKey = array_column($fields, null, 'key');
        $rules = [];
        $invalid = null;
        foreach (array_slice($input, 0, self::MAX_RULES) as $i => $rule) {
            $rule = is_array($rule) ? $rule : [];
            [$when, $whenValid] = self::cleanGroup($rule['when'] ?? null, $byKey, 1);
            [$then, $thenValid] = self::cleanActions($rule['then'] ?? null, $byKey);
            $rules[] = ['when' => $when, 'then' => $then];
            if (!$whenValid || !$thenValid) {
                $invalid ??= $i + 1;
            }
        }
        return [$rules, $invalid];
    }

    private static function cleanGroup(mixed $group, array $byKey, int $depth): array
    {
        $group = is_array($group) ? $group : [];
        $match = in_array($group['match'] ?? null, FormsCondition::MATCHES, true) ? $group['match'] : 'all';
        $items = [];
        $isValid = is_array($group['items'] ?? null) && $group['items'] !== [];
        foreach (array_slice(is_array($group['items'] ?? null) ? $group['items'] : [], 0, self::MAX_ITEMS) as $item) {
            $item = is_array($item) ? $item : [];
            [$cleaned, $itemValid] = isset($item['match'])
                ? ($depth < 2 ? self::cleanGroup($item, $byKey, $depth + 1) : [null, false])
                : self::cleanCheck($item, $byKey);
            if ($cleaned !== null) {
                $items[] = $cleaned;
            }
            $isValid = $isValid && $itemValid;
        }
        return [['match' => $match, 'items' => $items], $isValid];
    }

    private static function cleanCheck(array $check, array $byKey): array
    {
        $check = array_filter($check, 'is_string');
        $field = $byKey[$check['field'] ?? ''] ?? null;
        $cleaned = [
            'field' => $check['field'] ?? '',
            'op' => $check['op'] ?? '',
            'value' => in_array($check['op'] ?? '', FormsCondition::WITH_VALUE, true) ? trim($check['value'] ?? '') : '',
        ];
        $value = $cleaned['value'];
        $isValid = $field !== null
            && in_array($cleaned['op'], FormsCondition::OPERATORS[$field['type']] ?? [], true)
            && match (true) {
                $value === '' => !in_array($cleaned['op'], FormsCondition::WITH_VALUE, true),
                in_array($field['type'], ['select', 'checkboxes'], true) => in_array($value, $field['options'], true),
                $field['type'] === 'number' => is_numeric($value),
                $field['type'] === 'date' => FormsValidator::isDate($value),
                default => mb_strlen($value) <= 500,
            };
        return [$cleaned, $isValid];
    }

    private static function cleanActions(mixed $actions, array $byKey): array
    {
        $cleaned = [];
        $isValid = is_array($actions) && $actions !== [];
        foreach (array_slice(is_array($actions) ? $actions : [], 0, self::MAX_ITEMS) as $action) {
            $action = array_filter(is_array($action) ? $action : [], 'is_string');
            $item = ['action' => $action['action'] ?? '', 'field' => $action['field'] ?? ''];
            $field = $byKey[$item['field']] ?? null;
            $allowed = ($field['type'] ?? null) === 'form' ? self::FORM_ACTIONS : self::ACTIONS;
            $isValid = $isValid && $field !== null && in_array($item['action'], $allowed, true);
            $cleaned[] = $item;
        }
        return [$cleaned, $isValid];
    }
}

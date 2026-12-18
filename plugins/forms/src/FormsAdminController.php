<?php

declare(strict_types=1);

/** Admin page "Forms": the form builder. The CMS has already checked the login and the CSRF token. */
final class FormsAdminController
{
    public const URL = '/admin/plugins/forms/forms';

    private FormsRepository $forms;

    public function __construct()
    {
        $this->forms = new FormsRepository();
    }

    public function index(): void
    {
        render('plugins/forms/admin/index', [
            'title' => t('forms.title'),
            'forms' => $this->forms->all(),
            'counts' => (new FormsSubmissionRepository())->counts(),
            'baseUrl' => self::URL,
            'success' => flash('success'),
            'error' => flash('error'),
        ], 'admin/layouts/admin');
    }

    public function create(): void
    {
        $this->form(null, ['name' => '', 'fields' => [], 'rules' => [], 'submit_label' => '', 'success_message' => '']);
    }

    public function store(): void
    {
        [$data, $error] = $this->validated(null);
        if ($error !== null) {
            $this->form(null, $data, $error);
            return;
        }
        $this->forms->create($data);
        flash('success', t('forms.saved'));
        redirect(self::URL);
    }

    public function edit(int $id): void
    {
        $form = $this->forms->find($id);
        if (!$form) {
            redirect(self::URL);
        }
        $this->form($id, $form);
    }

    public function update(int $id): void
    {
        $form = $this->forms->find($id);
        if (!$form) {
            redirect(self::URL);
        }
        [$data, $error] = $this->validated($form);
        if ($error !== null) {
            $this->form($id, $data, $error);
            return;
        }
        $this->forms->update($id, $data);
        flash('success', t('forms.saved'));
        redirect(self::URL);
    }

    public function destroy(int $id): void
    {
        $usedBy = $this->forms->usedBy($id);
        if ($usedBy) {
            flash('error', t('forms.delete_used', ['forms' => implode(', ', $usedBy)]));
            redirect(self::URL);
        }
        (new FormsSubmissionRepository())->deleteForForm($id);
        $this->forms->delete($id);
        flash('success', t('forms.deleted'));
        redirect(self::URL);
    }

    /** Invalid input is shown again right away, so that no work in the builder is lost. */
    private function form(?int $id, array $form, ?string $error = null): void
    {
        render('plugins/forms/admin/form', [
            'title' => $id === null ? t('forms.create') : t('forms.edit'),
            'id' => $id,
            'form' => $form,
            'repeatable' => $this->repeatable($id),
            'baseUrl' => self::URL,
            'error' => $error,
        ], 'admin/layouts/admin');
    }

    /**
     * Forms that this form can insert: all others that do not insert a form, because there is only one
     * level. A form that is inserted itself cannot insert others. @return array<int, string>
     */
    private function repeatable(?int $id): array
    {
        if ($id !== null && $this->forms->usedBy($id)) {
            return [];
        }
        $names = [];
        foreach ($this->forms->all() as $form) {
            if ($form['id'] !== $id && !in_array('form', array_column($form['fields'], 'type'), true)) {
                $names[$form['id']] = $form['name'];
            }
        }
        return $names;
    }

    /** @return array{0: array, 1: ?string} the cleaned input and an error message */
    private function validated(?array $form): array
    {
        $repeatable = $this->repeatable($form['id'] ?? null);
        $error = null;
        $fields = [];
        $keys = [];
        $knownKeys = array_column($form['fields'] ?? [], 'key');
        foreach ((array) ($_POST['fields'] ?? []) as $raw) {
            $raw = (array) $raw;
            $input = array_filter($raw, 'is_string');
            $type = $input['type'] ?? '';
            $label = trim($input['label'] ?? '');
            $key = $input['key'] ?? '';
            if (!in_array($type, FormsValidator::TYPES, true)) {
                continue;
            }
            $min = min(FormsValidator::MAX_ENTRIES, max(0, (int) ($input['min'] ?? 1)));
            $options = array_map('trim', explode("\n", $input['options'] ?? ''));
            $options = array_values(array_unique(array_filter($options, static fn (string $o): bool => $o !== '')));
            [$validation, $limitError] = $this->limits($type, $raw['validation'] ?? null, count($options));
            $field = [
                // Submissions refer to the key, so it stays the same when the label changes. The builder
                // makes keys for new fields, so that rules can refer to them before they are saved.
                'key' => (preg_match('/^f[0-9a-f]{10}$/D', $key) === 1 || in_array($key, $knownKeys, true)) && !isset($keys[$key])
                    ? $key
                    : 'f' . bin2hex(random_bytes(5)),
                'type' => $type,
                'label' => $label,
                // The default. Rules under "Logic" can change it.
                'required' => $type !== 'form' && isset($input['required']),
                'validation' => $validation,
                'key_field' => $type !== 'form' && isset($input['key_field']),
                'options' => $options,
                'form_id' => (int) ($input['form_id'] ?? 0),
                // Unchecked: the other form is inserted once, and entry_label, min and max are not used.
                'multiple' => isset($input['multiple']),
                'entry_label' => trim($input['entry_label'] ?? ''),
                'min' => $min,
                'max' => min(FormsValidator::MAX_ENTRIES, max(1, $min, (int) ($input['max'] ?? 20))),
            ];
            $keys[$field['key']] = true;
            $fields[] = $field;
            $error ??= match (true) {
                $label === '' => t('forms.error_label'),
                in_array($type, ['select', 'checkboxes'], true) && !$field['options'] => t('forms.error_options', ['field' => $label]),
                $type === 'form' && !isset($repeatable[$field['form_id']]) => t('forms.error_repeat', ['field' => $label]),
                $limitError => t('forms.error_limits', ['field' => $label]),
                default => null,
            };
        }

        // Rules come as JSON from the editor under "Logic" (js/admin.js).
        [$rules, $invalidRule] = FormsRules::clean($_POST['rules'] ?? null, $fields);
        $error ??= $invalidRule !== null ? t('forms.error_rule', ['rule' => $invalidRule]) : null;
        $data = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'fields' => $fields,
            'rules' => $rules,
            'submit_label' => trim((string) ($_POST['submit_label'] ?? '')),
            'success_message' => trim((string) ($_POST['success_message'] ?? '')),
        ];
        if ($invalidRule !== null) {
            $data['invalid_rule'] = $invalidRule; // only shown in the editor, never saved
        }
        $error = match (true) {
            $data['name'] === '' => t('forms.error_name'),
            $fields === [] => t('forms.error_no_fields'),
            default => $error,
        };
        return [$data, $error];
    }

    /**
     * The limits under "Validation", which depend on the type: length of a text, number, date, or number
     * of checked boxes (at most the number of options). @return array{0: array, 1: bool} the limits and whether they are invalid
     */
    private function limits(string $type, mixed $input, int $options): array
    {
        $input = array_filter(is_array($input) ? $input : [], 'is_string');
        $limits = [
            'min' => trim($input['min'] ?? ''),
            'max' => trim($input['max'] ?? ''),
            'integer' => $type === 'number' && isset($input['integer']),
        ];
        $isLimit = match ($type) {
            'text', 'textarea' => static fn (string $v): bool => ctype_digit($v) && (int) $v <= FormsValidator::MAX_LENGTH[$type],
            'number' => static fn (string $v): bool => is_numeric($v) && strlen($v) <= 30,
            'date' => FormsValidator::isDate(...),
            'checkboxes' => static fn (string $v): bool => ctype_digit($v) && (int) $v <= $options,
            default => null,
        };
        if ($isLimit === null) {
            return [FormsRepository::NO_LIMITS, false];
        }
        $isInvalid = ($limits['min'] !== '' && !$isLimit($limits['min']))
            || ($limits['max'] !== '' && !$isLimit($limits['max']));
        if (!$isInvalid && $limits['min'] !== '' && $limits['max'] !== '') {
            $isInvalid = $type === 'date' ? $limits['min'] > $limits['max'] : (float) $limits['min'] > (float) $limits['max'];
        }
        return [$limits, $isInvalid];
    }
}

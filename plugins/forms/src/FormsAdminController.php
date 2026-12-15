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
        $this->form(null, ['name' => '', 'fields' => [], 'submit_label' => '', 'success_message' => '']);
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
        $knownKeys = array_column($form['fields'] ?? [], 'key');
        $repeatable = $this->repeatable($form['id'] ?? null);
        $error = null;
        $fields = [];
        foreach ((array) ($_POST['fields'] ?? []) as $input) {
            $input = array_filter((array) $input, 'is_string');
            $type = $input['type'] ?? '';
            $label = trim($input['label'] ?? '');
            $key = $input['key'] ?? '';
            if (!in_array($type, FormsValidator::TYPES, true)) {
                continue;
            }
            $min = min(FormsValidator::MAX_ENTRIES, max(0, (int) ($input['min'] ?? 1)));
            $options = array_map('trim', explode("\n", $input['options'] ?? ''));
            $field = [
                // Submissions refer to the key, so it stays the same when the label changes.
                'key' => in_array($key, $knownKeys, true) ? $key : 'f' . bin2hex(random_bytes(5)),
                'type' => $type,
                'label' => $label,
                'required' => isset($input['required']),
                'key_field' => $type !== 'form' && isset($input['key_field']),
                'options' => array_values(array_unique(array_filter($options, static fn (string $o): bool => $o !== ''))),
                'form_id' => (int) ($input['form_id'] ?? 0),
                // Unchecked: the other form is inserted once, and entry_label, min and max are not used.
                'multiple' => isset($input['multiple']),
                'entry_label' => trim($input['entry_label'] ?? ''),
                'min' => $min,
                'max' => min(FormsValidator::MAX_ENTRIES, max(1, $min, (int) ($input['max'] ?? 20))),
            ];
            $knownKeys = array_diff($knownKeys, [$key]);
            $fields[] = $field;
            $error ??= match (true) {
                $label === '' => t('forms.error_label'),
                $type === 'select' && !$field['options'] => t('forms.error_options', ['field' => $label]),
                $type === 'form' && !isset($repeatable[$field['form_id']]) => t('forms.error_repeat', ['field' => $label]),
                default => null,
            };
        }

        $data = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'fields' => $fields,
            'submit_label' => trim((string) ($_POST['submit_label'] ?? '')),
            'success_message' => trim((string) ($_POST['success_message'] ?? '')),
        ];
        $error = match (true) {
            $data['name'] === '' => t('forms.error_name'),
            $fields === [] => t('forms.error_no_fields'),
            default => $error,
        };
        return [$data, $error];
    }
}

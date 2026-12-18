<?php
// One entry of a repeated form: a row with the values of the key fields ($columns) that opens to show
// all fields. js/forms.js copies it with the index "__index__" from a <template>, shows the toggle
// and keeps the cells up to date. The rules of the inserted form work inside each entry (data-forms-scope).
$prefix = "{$widgetId}-{$field['key']}-{$index}";
$entryName = $field['entry_label'] ?: $entryForm['name'];
$states = FormsRules::states($entryForm['rules'], $entryForm['fields'], $values);
$hasErrors = array_filter(array_keys($errors), static fn (string $path): bool => str_starts_with($path, "{$field['key']}.{$index}.")) !== [];
?>
<fieldset class="forms-entry" data-forms-entry>
  <legend class="forms-sr"><?= e($entryName) ?> <span data-forms-number><?= e((string) $number) ?></span></legend>
  <?php // Keeps an entry whose checkboxes are all unchecked: those send nothing. ?>
  <input type="hidden" name="fields[<?= e($field['key']) ?>][<?= e($index) ?>][_entry]" value="1" />
  <div class="forms-entry-head" data-forms-head>
    <button type="button" class="forms-icon forms-entry-toggle" data-forms-toggle aria-expanded="true" aria-controls="<?= e($prefix) ?>-body" aria-label="<?= e(t('forms.collapse')) ?>" hidden>
      <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="m9 6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
    </button>
    <span class="forms-entry-number" aria-hidden="true" data-forms-number><?= e((string) $number) ?></span>
    <?php // The row of an entry with errors is red. This tells screen readers. ?>
    <span class="forms-sr" data-forms-entry-status><?= $hasErrors ? e(t('forms.entry_invalid')) : '' ?></span>
    <span class="forms-entry-cells">
      <?php foreach ($columns as $column): ?>
        <?php
        $value = $values[$column['key']] ?? '';
        $text = match (true) {
            $column['type'] === 'checkbox' => $value === true ? '✓' : '',
            $column['type'] === 'checkboxes' => is_array($value) ? implode(', ', $value) : '',
            $column['type'] === 'date' && $value !== '' => format_date((string) $value),
            default => (string) $value,
        };
        ?>
        <span class="forms-entry-cell"><span class="forms-sr"><?= e($column['label']) ?>: </span><span data-forms-cell="<?= e($column['key']) ?>"><?= e($text) ?></span></span>
      <?php endforeach; ?>
    </span>
    <button type="button" class="forms-icon forms-entry-remove" data-forms-remove aria-label="<?= e(t('forms.remove_entry')) ?>" title="<?= e(t('forms.remove_entry')) ?>">
      <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
    </button>
  </div>
  <div class="forms-entry-body" id="<?= e($prefix) ?>-body" data-forms-body data-forms-scope data-forms-rules="<?= e(json_encode($entryForm['rules'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>">
    <?php foreach ($entryForm['fields'] as $entryField): ?>
      <?php view('plugins/forms/field', [
          'field' => $entryField,
          'inputName' => "fields[{$field['key']}][{$index}][{$entryField['key']}]",
          'inputId' => "{$prefix}-{$entryField['key']}",
          'value' => $values[$entryField['key']] ?? '',
          'error' => $errors["{$field['key']}.{$index}.{$entryField['key']}"] ?? null,
          'state' => $states[$entryField['key']],
      ]); ?>
    <?php endforeach; ?>
  </div>
</fieldset>

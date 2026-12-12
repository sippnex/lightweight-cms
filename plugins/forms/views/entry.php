<?php // One entry of a repeated form. js/forms.js copies it with the index "__index__" from a <template>. ?>
<fieldset class="forms-entry">
  <legend><?= e($field['entry_label'] ?: $entryForm['name']) ?> <span data-forms-number><?= e((string) $number) ?></span></legend>
  <?php foreach ($entryForm['fields'] as $entryField): ?>
    <?php view('plugins/forms/field', [
        'field' => $entryField,
        'inputName' => "fields[{$field['key']}][{$index}][{$entryField['key']}]",
        'inputId' => "{$widgetId}-{$field['key']}-{$index}-{$entryField['key']}",
        'value' => $values[$entryField['key']] ?? '',
        'error' => $errors["{$field['key']}.{$index}.{$entryField['key']}"] ?? null,
    ]); ?>
  <?php endforeach; ?>
  <button type="button" class="forms-secondary" data-forms-remove><?= e(t('forms.remove_entry')) ?></button>
</fieldset>

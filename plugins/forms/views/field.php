<?php
// One input with label and error message. Expects $field, $inputName, $inputId, $value and $error.
$attributes = 'id="' . e($inputId) . '" name="' . e($inputName) . '"'
    . ($field['required'] ? ' required' : '')
    . ($error !== null ? ' aria-invalid="true" aria-describedby="' . e($inputId) . '-error"' : '');
$inputTypes = ['email' => 'email', 'phone' => 'tel', 'number' => 'number', 'date' => 'date'];
$autocomplete = ['email' => 'email', 'phone' => 'tel'][$field['type']] ?? null;
?>
<div class="forms-field">
  <?php if ($field['type'] === 'checkbox'): ?>
    <label class="forms-check">
      <input type="checkbox" value="1" <?= $attributes ?> <?= $value === true ? 'checked' : '' ?> />
      <span><?= e($field['label']) ?><?php if (!$field['required']): ?> <small><?= e(t('forms.optional')) ?></small><?php endif; ?></span>
    </label>
  <?php else: ?>
    <label for="<?= e($inputId) ?>"><?= e($field['label']) ?><?php if (!$field['required']): ?> <small><?= e(t('forms.optional')) ?></small><?php endif; ?></label>
    <?php if ($field['type'] === 'textarea'): ?>
      <textarea rows="5" maxlength="5000" <?= $attributes ?>><?= e($value) ?></textarea>
    <?php elseif ($field['type'] === 'select'): ?>
      <select <?= $attributes ?>>
        <option value=""><?= e(t('forms.choose')) ?></option>
        <?php foreach ($field['options'] as $option): ?>
          <option value="<?= e($option) ?>" <?= $option === $value ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    <?php else: ?>
      <input
        type="<?= $inputTypes[$field['type']] ?? 'text' ?>"
        value="<?= e($value) ?>"
        <?= $field['type'] === 'number' ? 'step="any"' : '' ?>
        <?= in_array($field['type'], ['text', 'email', 'phone'], true) ? 'maxlength="' . ['text' => 500, 'email' => 190, 'phone' => 40][$field['type']] . '"' : '' ?>
        <?= $autocomplete !== null ? 'autocomplete="' . $autocomplete . '"' : '' ?>
        <?= $attributes ?>
      />
    <?php endif; ?>
  <?php endif; ?>
  <?php if ($error !== null): ?>
    <p class="forms-error" id="<?= e($inputId) ?>-error"><?= e($error) ?></p>
  <?php endif; ?>
</div>

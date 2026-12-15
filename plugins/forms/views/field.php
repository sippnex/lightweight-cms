<?php
// One input with label and error message. Expects $field, $inputName, $inputId, $value and $error.
// js/forms.js checks the input in the browser and fills the error message (data-forms-error) itself.
$attributes = 'id="' . e($inputId) . '" name="' . e($inputName) . '"'
    . ($field['required'] ? ' required' : '')
    . ($error !== null ? ' aria-invalid="true" aria-describedby="' . e($inputId) . '-error"' : '');
$inputTypes = ['email' => 'email', 'phone' => 'tel', 'number' => 'number', 'date' => 'date'];
$autocomplete = ['email' => 'email', 'phone' => 'tel'][$field['type']] ?? null;
// The same rules as in FormsValidator, so that the browser can tell the visitor before sending.
$limits = match ($field['type']) {
    'text' => 'maxlength="500"',
    'email' => 'maxlength="190"',
    'phone' => 'maxlength="40" pattern="[0-9+\(\)\/ .\-]{3,40}"',
    'number' => 'step="any"',
    default => '',
};
// Required fields are marked with a star. Screen readers announce "required" from the input instead.
$star = $field['required'] ? ' <span class="forms-required" aria-hidden="true">*</span>' : '';
?>
<div class="forms-field" data-forms-field data-forms-type="<?= e($field['type']) ?>" data-forms-label="<?= e($field['label']) ?>">
  <?php if ($field['type'] === 'checkbox'): ?>
    <label class="forms-check">
      <input type="checkbox" value="1" <?= $attributes ?> <?= $value === true ? 'checked' : '' ?> />
      <span><?= e($field['label']) ?><?= $star ?></span>
    </label>
  <?php else: ?>
    <label for="<?= e($inputId) ?>"><?= e($field['label']) ?><?= $star ?></label>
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
        <?= $limits ?>
        <?= $autocomplete !== null ? 'autocomplete="' . $autocomplete . '"' : '' ?>
        <?= $attributes ?>
      />
    <?php endif; ?>
  <?php endif; ?>
  <p class="forms-error" id="<?= e($inputId) ?>-error" data-forms-error <?= $error === null ? 'hidden' : '' ?>><?= e($error ?? '') ?></p>
</div>

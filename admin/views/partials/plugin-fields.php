<?php
// Inputs for the fields a plugin declares. Expects $fields, $values (stored values) and $prefix:
// with the prefix "options", the field "limit" is posted as options[limit].
$values = PluginFields::clean($fields, $values);
?>
<?php foreach ($fields as $fieldName => $field): ?>
  <?php
  $inputName = $prefix === '' ? $fieldName : $prefix . '[' . $fieldName . ']';
  $value = $values[$fieldName];
  $required = $field['required'] ? 'required' : '';
  ?>
  <?php if ($field['type'] === 'checkbox'): ?>
    <label class="form-check">
      <input type="hidden" name="<?= e($inputName) ?>" value="0" />
      <input type="checkbox" name="<?= e($inputName) ?>" value="1" <?= $value ? 'checked' : '' ?> />
      <?= e($field['label']) ?>
    </label>
  <?php else: ?>
    <label>
      <?= e($field['label']) ?>
      <?php if ($field['type'] === 'select'): ?>
        <select name="<?= e($inputName) ?>" <?= $required ?>>
          <?php foreach ($field['options'] as $optionValue => $optionLabel): ?>
            <option value="<?= e((string) $optionValue) ?>" <?= (string) $optionValue === $value ? 'selected' : '' ?>><?= e((string) $optionLabel) ?></option>
          <?php endforeach; ?>
        </select>
      <?php elseif ($field['type'] === 'textarea'): ?>
        <textarea name="<?= e($inputName) ?>" rows="6" <?= $required ?>><?= e($value) ?></textarea>
      <?php else: ?>
        <input
          type="<?= in_array($field['type'], ['number', 'date'], true) ? $field['type'] : 'text' ?>"
          name="<?= e($inputName) ?>"
          value="<?= e((string) $value) ?>"
          placeholder="<?= e($field['hint']) ?>"
          <?php if ($field['min'] !== null): ?>min="<?= e((string) $field['min']) ?>"<?php endif; ?>
          <?php if ($field['max'] !== null): ?>max="<?= e((string) $field['max']) ?>"<?php endif; ?>
          <?= $required ?>
        />
      <?php endif; ?>
    </label>
  <?php endif; ?>
<?php endforeach; ?>

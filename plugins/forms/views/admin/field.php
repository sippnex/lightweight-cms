<?php
// One field in the form builder. js/admin.js shows the settings that fit the type.
$name = "fields[{$index}]";
// The type "form" needs another form to repeat. Keep it if it is already selected.
$types = array_filter(
    FormsValidator::TYPES,
    static fn (string $type): bool => $type !== 'form' || $repeatable || $field['type'] === 'form'
);
?>
<fieldset class="forms-row" data-forms-row>
  <legend><?= e(t('forms.field')) ?> <span data-forms-number></span></legend>
  <input type="hidden" name="<?= e($name) ?>[key]" value="<?= e($field['key']) ?>" />
  <div class="forms-row-main">
    <label>
      <?= e(t('forms.label')) ?>
      <input type="text" name="<?= e($name) ?>[label]" value="<?= e($field['label']) ?>" maxlength="300" required />
    </label>
    <label>
      <?= e(t('forms.type')) ?>
      <select name="<?= e($name) ?>[type]" data-forms-type>
        <?php foreach ($types as $type): ?>
          <option value="<?= e($type) ?>" <?= $field['type'] === $type ? 'selected' : '' ?>><?= e(t('forms.type_' . $type)) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
  <label class="form-check" data-forms-unless="form">
    <input type="checkbox" name="<?= e($name) ?>[required]" value="1" <?= $field['required'] ? 'checked' : '' ?> />
    <?= e(t('forms.required')) ?>
  </label>
  <label class="form-check" data-forms-unless="form">
    <input type="checkbox" name="<?= e($name) ?>[key_field]" value="1" <?= $field['key_field'] ? 'checked' : '' ?> />
    <?= e(t('forms.key_field')) ?>
  </label>
  <label data-forms-if="select">
    <?= e(t('forms.options')) ?>
    <textarea name="<?= e($name) ?>[options]" rows="4"><?= e(implode("\n", $field['options'])) ?></textarea>
  </label>
  <div class="form-grid" data-forms-if="form">
    <p class="hint"><?= e(t('forms.repeat_hint')) ?></p>
    <div class="forms-row-main">
      <label>
        <?= e(t('forms.repeat_form')) ?>
        <select name="<?= e($name) ?>[form_id]">
          <option value=""><?= e(t('forms.choose')) ?></option>
          <?php foreach ($repeatable as $formId => $formName): ?>
            <option value="<?= (int) $formId ?>" <?= $field['form_id'] === $formId ? 'selected' : '' ?>><?= e($formName) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <label class="form-check">
      <input type="checkbox" name="<?= e($name) ?>[multiple]" value="1" <?= $field['multiple'] ? 'checked' : '' ?> data-forms-multiple />
      <?= e(t('forms.multiple')) ?>
    </label>
    <div class="forms-row-main" data-forms-if-multiple>
      <label>
        <?= e(t('forms.entry_label')) ?>
        <input type="text" name="<?= e($name) ?>[entry_label]" value="<?= e($field['entry_label']) ?>" maxlength="100" placeholder="<?= e(t('forms.entry_label_example')) ?>" />
      </label>
      <label>
        <?= e(t('forms.min')) ?>
        <input type="number" name="<?= e($name) ?>[min]" value="<?= (int) $field['min'] ?>" min="0" max="<?= FormsValidator::MAX_ENTRIES ?>" />
      </label>
      <label>
        <?= e(t('forms.max')) ?>
        <input type="number" name="<?= e($name) ?>[max]" value="<?= (int) $field['max'] ?>" min="1" max="<?= FormsValidator::MAX_ENTRIES ?>" />
      </label>
    </div>
  </div>
  <div class="admin-actions">
    <button class="btn btn-secondary" type="button" data-forms-up aria-label="<?= e(t('forms.move_up')) ?>">↑</button>
    <button class="btn btn-secondary" type="button" data-forms-down aria-label="<?= e(t('forms.move_down')) ?>">↓</button>
    <button class="btn btn-secondary" type="button" data-forms-delete><?= e(t('forms.delete_field')) ?></button>
  </div>
</fieldset>

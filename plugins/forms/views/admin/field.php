<?php
// One field in the form builder: a header with the buttons to move and remove it, the main settings,
// the options Required and Key field, and the limits folded below. js/admin.js shows the settings that fit the type (data-forms-if and
// data-forms-unless take a list of types). Conditions are rules of the whole form, under "Logic".
$name = "fields[{$index}]";
// The type "form" needs another form to insert. Keep it if it is already selected.
$types = array_filter(
    FormsValidator::TYPES,
    static fn (string $type): bool => $type !== 'form' || $repeatable || $field['type'] === 'form'
);
$limits = $field['validation'];
// Folded until a limit is set.
$hasLimits = $limits['min'] !== '' || $limits['max'] !== '' || $limits['integer'];
?>
<fieldset class="forms-row" data-forms-row>
  <legend><?= e(t('forms.field')) ?> <span data-forms-number></span></legend>
  <div class="forms-row-tools">
    <button class="forms-tool" type="button" data-forms-up aria-label="<?= e(t('forms.move_up')) ?>" title="<?= e(t('forms.move_up')) ?>">↑</button>
    <button class="forms-tool" type="button" data-forms-down aria-label="<?= e(t('forms.move_down')) ?>" title="<?= e(t('forms.move_down')) ?>">↓</button>
    <button class="forms-tool forms-tool-danger" type="button" data-forms-delete><?= e(t('forms.delete_field')) ?></button>
  </div>
  <input type="hidden" name="<?= e($name) ?>[key]" value="<?= e($field['key']) ?>" data-forms-key />
  <div class="forms-row-body">
    <div class="forms-row-main">
      <label>
        <?= e(t('forms.label')) ?>
        <input type="text" name="<?= e($name) ?>[label]" value="<?= e($field['label']) ?>" maxlength="300" required data-forms-label />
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
    <label data-forms-if="select checkboxes">
      <?= e(t('forms.options')) ?>
      <textarea name="<?= e($name) ?>[options]" rows="4" data-forms-options><?= e(implode("\n", $field['options'])) ?></textarea>
    </label>

    <div class="forms-flags" data-forms-unless="form">
      <label class="forms-flag">
        <input type="checkbox" name="<?= e($name) ?>[required]" value="1" <?= $field['required'] ? 'checked' : '' ?> />
        <span><?= e(t('forms.required')) ?></span>
      </label>
      <label class="forms-flag">
        <input type="checkbox" name="<?= e($name) ?>[key_field]" value="1" <?= $field['key_field'] ? 'checked' : '' ?> />
        <span><?= e(t('forms.key_field')) ?> <span class="hint"><?= e(t('forms.key_field_hint')) ?></span></span>
      </label>
    </div>

    <div class="forms-insert" data-forms-if="form">
      <p class="hint"><?= e(t('forms.repeat_hint')) ?></p>
      <label>
        <?= e(t('forms.repeat_form')) ?>
        <select name="<?= e($name) ?>[form_id]">
          <option value=""><?= e(t('forms.choose')) ?></option>
          <?php foreach ($repeatable as $formId => $formName): ?>
            <option value="<?= (int) $formId ?>" <?= $field['form_id'] === $formId ? 'selected' : '' ?>><?= e($formName) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="forms-flag">
        <input type="checkbox" name="<?= e($name) ?>[multiple]" value="1" <?= $field['multiple'] ? 'checked' : '' ?> data-forms-multiple />
        <span><?= e(t('forms.multiple')) ?></span>
      </label>
      <div class="forms-row-main forms-row-entries" data-forms-if-multiple>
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

    <details class="forms-section" data-forms-if="text textarea number date checkboxes" <?= $hasLimits ? 'open' : '' ?>>
      <summary><?= e(t('forms.validation')) ?></summary>
      <div class="forms-section-body">
        <div class="forms-row-main" data-forms-if="text textarea">
          <label>
            <?= e(t('forms.min_length')) ?>
            <input type="number" name="<?= e($name) ?>[validation][min]" value="<?= e($limits['min']) ?>" min="0" max="5000" />
          </label>
          <label>
            <?= e(t('forms.max_length')) ?>
            <input type="number" name="<?= e($name) ?>[validation][max]" value="<?= e($limits['max']) ?>" min="1" max="5000" />
          </label>
        </div>
        <div class="forms-row-main" data-forms-if="number">
          <label>
            <?= e(t('forms.min_value')) ?>
            <input type="number" step="any" name="<?= e($name) ?>[validation][min]" value="<?= e($limits['min']) ?>" />
          </label>
          <label>
            <?= e(t('forms.max_value')) ?>
            <input type="number" step="any" name="<?= e($name) ?>[validation][max]" value="<?= e($limits['max']) ?>" />
          </label>
        </div>
        <label class="forms-flag" data-forms-if="number">
          <input type="checkbox" name="<?= e($name) ?>[validation][integer]" value="1" <?= $limits['integer'] ? 'checked' : '' ?> />
          <span><?= e(t('forms.integer')) ?></span>
        </label>
        <div class="forms-row-main" data-forms-if="date">
          <label>
            <?= e(t('forms.min_date')) ?>
            <input type="date" name="<?= e($name) ?>[validation][min]" value="<?= e($limits['min']) ?>" />
          </label>
          <label>
            <?= e(t('forms.max_date')) ?>
            <input type="date" name="<?= e($name) ?>[validation][max]" value="<?= e($limits['max']) ?>" />
          </label>
        </div>
        <div class="forms-row-main" data-forms-if="checkboxes">
          <label>
            <?= e(t('forms.min_checked')) ?>
            <input type="number" name="<?= e($name) ?>[validation][min]" value="<?= e($limits['min']) ?>" min="0" />
          </label>
          <label>
            <?= e(t('forms.max_checked')) ?>
            <input type="number" name="<?= e($name) ?>[validation][max]" value="<?= e($limits['max']) ?>" min="1" />
          </label>
        </div>
        <p class="hint"><?= e(t('forms.limits_hint')) ?></p>
      </div>
    </details>
  </div>
</fieldset>

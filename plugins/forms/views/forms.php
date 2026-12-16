<?php
$repository = new FormsRepository();
$form = $repository->find((int) $settings['form']);
if ($form === null) {
    return;
}
$repeated = $repository->repeated($form);

// Result of the last submit, stored by FormsController::back().
$result = json_decode((string) flash('forms.' . $widgetId), true) ?: [];
$result = ($result['form'] ?? null) === $form['id'] ? $result : [];
$values = $result['values'] ?? [];
$errors = $result['errors'] ?? [];
// Which fields are visible, required and active (see FormsRules). js/forms.js updates this while typing.
$states = FormsRules::states($form['rules'], $form['fields'], $values);
$rulesJson = static fn (array $rules): string => e(json_encode($rules, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
// A rule can make a field required.
$requires = static fn (array $rules): bool => in_array('require', array_column(array_merge(...array_column($rules, 'then') ?: [[]]), 'action'), true);

// The list of errors above the form, in the order of the fields: [link target, name, message, group].
// js/forms.js builds the same list in the browser; names must match (see fieldName() there).
$summary = [];
$hasRequired = $requires($form['rules']);
foreach ($form['fields'] as $field) {
    $key = $field['key'];
    $hasRequired = $hasRequired || $field['required'];
    if (isset($errors[$key])) {
        $summary[] = ["{$widgetId}-{$key}", $field['label'], $errors[$key], $field['type'] === 'form'];
    }
    $entryForm = $field['type'] === 'form' ? ($repeated[$field['form_id']] ?? null) : null;
    if ($entryForm === null) {
        continue;
    }
    $hasRequired = $hasRequired || $requires($entryForm['rules']) || in_array(true, array_column($entryForm['fields'], 'required'), true);
    foreach (array_keys($values[$key] ?? []) as $i) {
        $prefix = $field['multiple'] ? ($field['entry_label'] ?: $entryForm['name']) . ' ' . ($i + 1) : $field['label'];
        foreach ($entryForm['fields'] as $entryField) {
            $path = "{$key}.{$i}.{$entryField['key']}";
            if (isset($errors[$path])) {
                $summary[] = ["{$widgetId}-{$key}-{$i}-{$entryField['key']}", "{$prefix} – {$entryField['label']}", $errors[$path], false];
            }
        }
    }
}
// Messages for the checks in the browser: one per field type, as in FormsValidator.
$messages = ['summary' => t('forms.invalid'), 'required' => t('forms.error_required'), 'entry' => t('forms.entry_invalid')];
foreach (['text', 'textarea', 'email', 'phone', 'number', 'date', 'select'] as $type) {
    $messages[$type] = t('forms.error_' . $type);
}
?>
<div id="<?= e($widgetId) ?>" class="forms">
  <?php if (!empty($result['sent'])): ?>
    <p class="forms-success" role="status"><?= e($form['success_message'] ?: t('forms.sent')) ?></p>
  <?php else: ?>
    <form method="post" action="/plugin/forms/<?= (int) $form['id'] ?>" data-forms data-forms-scope data-forms-rules="<?= $rulesJson($form['rules']) ?>" data-forms-messages="<?= e(json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>">
      <div class="forms-summary" role="alert" tabindex="-1" data-forms-summary <?= $errors ? '' : 'hidden' ?>>
        <p class="forms-summary-title"><?= e($errors[''] ?? t('forms.invalid')) ?></p>
        <ul data-forms-summary-list>
          <?php foreach ($summary as [$target, $name, $message, $isGroup]): ?>
            <li <?= $isGroup ? 'data-forms-static' : '' ?>><a href="#<?= e($target) ?>"><?= e($name) ?>: <?= e($message) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php if ($hasRequired): ?>
        <p class="forms-hint"><?= e(t('forms.required_hint')) ?></p>
      <?php endif; ?>
      <?= csrf_field() ?>
      <input type="hidden" name="page" value="<?= e(request_path()) ?>" />
      <input type="hidden" name="widget" value="<?= e($widgetId) ?>" />
      <label class="forms-website" aria-hidden="true">
        Website
        <input type="text" name="website" tabindex="-1" autocomplete="off" />
      </label>

      <?php foreach ($form['fields'] as $field): ?>
        <?php $key = $field['key']; ?>
        <?php if ($field['type'] !== 'form'): ?>
          <?php view('plugins/forms/field', [
              'field' => $field,
              'inputName' => "fields[{$key}]",
              'inputId' => "{$widgetId}-{$key}",
              'value' => $values[$key] ?? '',
              'error' => $errors[$key] ?? null,
              'state' => $states[$key],
          ]); ?>
          <?php continue; ?>
        <?php endif; ?>
        <?php
        $entryForm = $repeated[$field['form_id']] ?? null;
        if ($entryForm === null) {
            continue;
        }
        // Rules can hide or deactivate an inserted form as a whole, like a field (see js/forms.js).
        $groupAttributes = 'id="' . e("{$widgetId}-{$key}") . '" data-forms-field data-forms-key="' . e($key) . '" data-forms-type="form" data-forms-label="' . e($field['label']) . '"'
            . ($states[$key]['visible'] ? '' : ' hidden')
            . ($states[$key]['enabled'] ? '' : ' disabled');
        $entryStates = FormsRules::states($entryForm['rules'], $entryForm['fields'], $values[$key][0] ?? []);
        ?>
        <?php if (!$field['multiple']): ?>
          <?php // Inserted once: the fields of the other form, sent as its only entry. ?>
          <fieldset class="forms-group" <?= $groupAttributes ?> data-forms-scope data-forms-rules="<?= $rulesJson($entryForm['rules']) ?>">
            <legend><?= e($field['label']) ?></legend>
            <?php if (isset($errors[$key])): ?>
              <p class="forms-error" data-forms-group-error><?= e($errors[$key]) ?></p>
            <?php endif; ?>
            <input type="hidden" name="fields[<?= e($key) ?>][0][_entry]" value="1" />
            <?php foreach ($entryForm['fields'] as $entryField): ?>
              <?php view('plugins/forms/field', [
                  'field' => $entryField,
                  'inputName' => "fields[{$key}][0][{$entryField['key']}]",
                  'inputId' => "{$widgetId}-{$key}-0-{$entryField['key']}",
                  'value' => $values[$key][0][$entryField['key']] ?? '',
                  'error' => $errors["{$key}.0.{$entryField['key']}"] ?? null,
                  'state' => $entryStates[$entryField['key']],
              ]); ?>
            <?php endforeach; ?>
          </fieldset>
          <?php continue; ?>
        <?php endif; ?>
        <?php
        $max = FormsValidator::maxEntries($form, $field, $repeated);
        $entries = $values ? ($values[$key] ?? []) : array_fill(0, max(1, $field['min']), []);
        // The columns of the rows: the key fields, or else the first field.
        $columns = array_values(array_filter($entryForm['fields'], static fn (array $f): bool => $f['key_field']))
            ?: array_slice($entryForm['fields'], 0, 1);
        $entryData = ['field' => $field, 'entryForm' => $entryForm, 'columns' => $columns, 'widgetId' => $widgetId, 'errors' => $errors];
        ?>
        <fieldset
          class="forms-group"
          <?= $groupAttributes ?>
          data-forms-group
          data-min="<?= (int) $field['min'] ?>"
          data-max="<?= $max ?>"
          data-label-collapse="<?= e(t('forms.collapse')) ?>"
          data-label-expand="<?= e(t('forms.expand')) ?>"
        >
          <legend><?= e($field['label']) ?></legend>
          <?php if (isset($errors[$key])): ?>
            <p class="forms-error" data-forms-group-error><?= e($errors[$key]) ?></p>
          <?php endif; ?>
          <div class="forms-group-tools" data-forms-tools hidden>
            <button type="button" class="forms-link" data-forms-expand-all><?= e(t('forms.expand_all')) ?></button>
            <button type="button" class="forms-link" data-forms-collapse-all><?= e(t('forms.collapse_all')) ?></button>
          </div>
          <div class="forms-table" style="--forms-columns: <?= count($columns) ?>">
            <div class="forms-table-head" aria-hidden="true">
              <span class="forms-table-labels">
                <?php foreach ($columns as $column): ?>
                  <span><?= e($column['label']) ?></span>
                <?php endforeach; ?>
              </span>
            </div>
            <div class="forms-entries" data-forms-entries>
              <?php foreach ($entries as $i => $entryValues): ?>
                <?php view('plugins/forms/entry', $entryData + ['index' => (string) $i, 'number' => $i + 1, 'values' => $entryValues]); ?>
              <?php endforeach; ?>
            </div>
            <button type="button" class="forms-add" data-forms-add>
              <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
              <?= e(t('forms.add_entry', ['entry' => $field['entry_label'] ?: $entryForm['name']])) ?>
            </button>
          </div>
          <template><?php view('plugins/forms/entry', $entryData + ['index' => '__index__', 'number' => '', 'values' => []]); ?></template>
          <p class="forms-hint" data-forms-full hidden><?= e(t('forms.entries_full', ['max' => $max])) ?></p>
        </fieldset>
      <?php endforeach; ?>

      <button type="submit"><?= e($form['submit_label'] ?: t('forms.send')) ?></button>
      <?php // Must stay the last input, see FormsController::submit(). ?>
      <input type="hidden" name="complete" value="1" />
    </form>
  <?php endif; ?>
</div>

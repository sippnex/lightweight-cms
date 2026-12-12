<?php
$repository = new FormsRepository();
$form = $repository->find((int) $settings['form']);
if ($form === null) {
    return;
}
$repeated = $repository->repeated($form);

// Result of the last submit, stored by FormsController::back().
$state = json_decode((string) flash('forms.' . $widgetId), true) ?: [];
$state = ($state['form'] ?? null) === $form['id'] ? $state : [];
$values = $state['values'] ?? [];
$errors = $state['errors'] ?? [];
?>
<div id="<?= e($widgetId) ?>" class="forms">
  <?php if (!empty($state['sent'])): ?>
    <p class="forms-success" role="status"><?= e($form['success_message'] ?: t('forms.sent')) ?></p>
  <?php else: ?>
    <?php if ($errors): ?>
      <p class="forms-alert" role="alert"><?= e($errors[''] ?? t('forms.invalid')) ?></p>
    <?php endif; ?>
    <form method="post" action="/plugin/forms/<?= (int) $form['id'] ?>" data-forms>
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
          ]); ?>
          <?php continue; ?>
        <?php endif; ?>
        <?php
        $max = FormsValidator::maxEntries($form, $field, $repeated);
        $entryForm = $repeated[$field['form_id']] ?? null;
        if ($entryForm === null) {
            continue;
        }
        $entries = $values ? ($values[$key] ?? []) : array_fill(0, max(1, $field['min']), []);
        $entryData = ['field' => $field, 'entryForm' => $entryForm, 'widgetId' => $widgetId, 'errors' => $errors];
        ?>
        <fieldset class="forms-group" data-forms-group data-min="<?= (int) $field['min'] ?>" data-max="<?= $max ?>">
          <legend><?= e($field['label']) ?></legend>
          <?php if (isset($errors[$key])): ?>
            <p class="forms-error"><?= e($errors[$key]) ?></p>
          <?php endif; ?>
          <div class="forms-entries" data-forms-entries>
            <?php foreach ($entries as $i => $entryValues): ?>
              <?php view('plugins/forms/entry', $entryData + ['index' => (string) $i, 'number' => $i + 1, 'values' => $entryValues]); ?>
            <?php endforeach; ?>
          </div>
          <template><?php view('plugins/forms/entry', $entryData + ['index' => '__index__', 'number' => '', 'values' => []]); ?></template>
          <button type="button" class="forms-secondary" data-forms-add>+ <?= e(t('forms.add_entry', ['entry' => $field['entry_label'] ?: $entryForm['name']])) ?></button>
          <p class="forms-hint" data-forms-full hidden><?= e(t('forms.entries_full', ['max' => $max])) ?></p>
        </fieldset>
      <?php endforeach; ?>

      <button type="submit"><?= e($form['submit_label'] ?: t('forms.send')) ?></button>
      <?php // Must stay the last input, see FormsController::submit(). ?>
      <input type="hidden" name="complete" value="1" />
    </form>
  <?php endif; ?>
</div>

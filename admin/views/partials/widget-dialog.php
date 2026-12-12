<?php // "Insert widget" dialog of the rich text editor, opened by public/js/admin-editor.js. ?>
<dialog
  id="widget-dialog"
  class="admin-dialog"
  aria-labelledby="widget-dialog-title"
  data-button="<?= e(t('plugins.insert_widget')) ?>"
  data-no-quotes="<?= e(t('plugins.no_quotes')) ?>"
>
  <form class="form-grid" method="dialog">
    <h2 id="widget-dialog-title"><?= e(t('plugins.insert_widget')) ?></h2>
    <label>
      <?= e(t('plugins.widget')) ?>
      <select data-widget-select>
        <?php foreach ($widgets as $name => $widget): ?>
          <option value="<?= e($name) ?>"><?= e($widget['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <?php foreach ($widgets as $name => $widget): ?>
      <fieldset class="form-grid" data-widget="<?= e($name) ?>">
        <legend><?= e($widget['label']) ?></legend>
        <?php if ($widget['fields']): ?>
          <?php view('admin/partials/plugin-fields', ['fields' => $widget['fields'], 'values' => [], 'prefix' => '']); ?>
        <?php else: ?>
          <p class="hint"><?= e(t('plugins.no_settings')) ?></p>
        <?php endif; ?>
      </fieldset>
    <?php endforeach; ?>
    <div class="admin-actions">
      <button class="btn" type="submit"><?= e(t('plugins.insert')) ?></button>
      <button class="btn btn-secondary" type="button" data-widget-cancel><?= e(t('action.cancel')) ?></button>
    </div>
  </form>
</dialog>

<?php
plugin_assets('forms', css: ['css/admin.css'], js: ['js/admin.js']);
$newField = [
    'key' => '', 'type' => 'text', 'label' => '', 'required' => false, 'key_field' => false, 'options' => [],
    'form_id' => 0, 'multiple' => true, 'entry_label' => '', 'min' => 1, 'max' => 20,
];
?>
<div class="admin-card">
  <form class="form-grid" method="post" action="<?= e($baseUrl) ?><?= $id !== null ? '/' . $id : '' ?>" data-forms-builder>
    <?= csrf_field() ?>
    <label>
      <?= e(t('forms.name')) ?>
      <input type="text" name="name" value="<?= e($form['name']) ?>" maxlength="190" required />
    </label>

    <h2><?= e(t('forms.fields')) ?></h2>
    <div class="forms-builder" data-forms-rows>
      <?php foreach ($form['fields'] ?: [$newField] as $i => $field): ?>
        <?php view('plugins/forms/admin/field', ['field' => $field, 'index' => (string) $i, 'repeatable' => $repeatable]); ?>
      <?php endforeach; ?>
    </div>
    <template data-forms-template><?php view('plugins/forms/admin/field', ['field' => $newField, 'index' => '__index__', 'repeatable' => $repeatable]); ?></template>
    <div><button class="btn btn-secondary" type="button" data-forms-add>+ <?= e(t('forms.add_field')) ?></button></div>

    <h2><?= e(t('forms.texts')) ?></h2>
    <label>
      <?= e(t('forms.submit_label')) ?>
      <input type="text" name="submit_label" value="<?= e($form['submit_label']) ?>" maxlength="190" placeholder="<?= e(t('forms.send')) ?>" />
    </label>
    <label>
      <?= e(t('forms.success_message')) ?>
      <input type="text" name="success_message" value="<?= e($form['success_message']) ?>" maxlength="500" placeholder="<?= e(t('forms.sent')) ?>" />
    </label>

    <div class="admin-actions">
      <button class="btn" type="submit"><?= e($id !== null ? t('action.save') : t('action.create')) ?></button>
      <a class="btn btn-secondary" href="<?= e($baseUrl) ?>"><?= e(t('action.cancel')) ?></a>
    </div>
  </form>
</div>

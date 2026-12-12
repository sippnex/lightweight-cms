<?php
// Long texts are only shown in the form.
$columns = array_filter($fields, static fn (array $field): bool => $field['type'] !== 'textarea');
$display = static fn (array $field, mixed $value): string => match ($field['type']) {
    'checkbox' => $value ? t('common.yes') : t('common.no'),
    'date' => format_date($value),
    'select' => (string) ($field['options'][$value] ?? $value),
    default => (string) $value,
};
?>
<div class="admin-actions" style="margin-bottom: 1rem">
  <a class="btn" href="<?= e($baseUrl) ?>/create"><?= e(t('plugins.item_new')) ?></a>
</div>
<div class="admin-card">
  <?php if (!$items): ?>
    <p><?= e(t('plugins.item_empty')) ?></p>
  <?php else: ?>
    <table class="admin-table">
      <thead>
        <tr>
          <?php foreach ($columns as $field): ?>
            <th><?= e($field['label']) ?></th>
          <?php endforeach; ?>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <?php foreach ($columns as $fieldName => $field): ?>
              <td><?= e($display($field, $item[$fieldName])) ?></td>
            <?php endforeach; ?>
            <td class="admin-actions">
              <a class="btn btn-secondary" href="<?= e($baseUrl) ?>/<?= (int) $item['id'] ?>/edit"><?= e(t('action.edit')) ?></a>
              <form method="post" action="<?= e($baseUrl) ?>/<?= (int) $item['id'] ?>/delete" data-confirm="<?= e(t('plugins.item_confirm_delete')) ?>" onsubmit="return confirm(this.dataset.confirm);">
                <?= csrf_field() ?>
                <button class="btn btn-danger" type="submit"><?= e(t('action.delete')) ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

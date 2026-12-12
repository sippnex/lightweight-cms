<div class="admin-actions" style="margin-bottom: 1rem">
  <a class="btn" href="/admin/nav/create"><?= e(t('nav.new')) ?></a>
</div>
<div class="admin-card">
  <table class="admin-table">
    <thead>
      <tr>
        <th><?= e(t('field.label')) ?></th>
        <th><?= e(t('field.link')) ?></th>
        <th><?= e(t('field.location')) ?></th>
        <th><?= e(t('field.sort_order')) ?></th>
        <th><?= e(t('field.active')) ?></th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= e($item['label']) ?></td>
          <td><?= e($item['href']) ?></td>
          <td><?= e(t('nav.location_' . $item['location'])) ?></td>
          <td><?= (int) $item['sort_order'] ?></td>
          <td><?= e(!empty($item['is_active']) ? t('common.yes') : t('common.no')) ?></td>
          <td class="admin-actions">
            <a class="btn btn-secondary" href="/admin/nav/<?= (int) $item['id'] ?>/edit"><?= e(t('action.edit')) ?></a>
            <form method="post" action="/admin/nav/<?= (int) $item['id'] ?>/delete" data-confirm="<?= e(t('nav.confirm_delete')) ?>" onsubmit="return confirm(this.dataset.confirm);">
              <?= csrf_field() ?>
              <button class="btn btn-danger" type="submit"><?= e(t('action.delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

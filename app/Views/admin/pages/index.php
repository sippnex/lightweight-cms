<div class="admin-actions" style="margin-bottom: 1rem">
  <a class="btn" href="/admin/pages/create"><?= e(t('pages.new')) ?></a>
</div>
<div class="admin-card">
  <table class="admin-table">
    <thead>
      <tr>
        <th><?= e(t('field.title')) ?></th>
        <th><?= e(t('field.slug')) ?></th>
        <th><?= e(t('field.status')) ?></th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($pages as $page): ?>
        <tr>
          <td><?= e($page['title']) ?></td>
          <td><a href="/seite/<?= e($page['slug']) ?>" target="_blank" rel="noopener">/seite/<?= e($page['slug']) ?></a></td>
          <td><?= e(t('status.' . $page['status'])) ?></td>
          <td class="admin-actions">
            <a class="btn btn-secondary" href="/admin/pages/<?= (int) $page['id'] ?>/edit"><?= e(t('action.edit')) ?></a>
            <form method="post" action="/admin/pages/<?= (int) $page['id'] ?>/delete" data-confirm="<?= e(t('pages.confirm_delete')) ?>" onsubmit="return confirm(this.dataset.confirm);">
              <?= csrf_field() ?>
              <button class="btn btn-danger" type="submit"><?= e(t('action.delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

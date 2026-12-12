<div class="admin-actions" style="margin-bottom: 1rem">
  <a class="btn" href="/admin/posts/create"><?= e(t('posts.new')) ?></a>
</div>
<div class="admin-card">
  <table class="admin-table">
    <thead>
      <tr>
        <th><?= e(t('field.title')) ?></th>
        <th><?= e(t('field.date')) ?></th>
        <th><?= e(t('field.status')) ?></th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($posts as $post): ?>
        <tr>
          <td><?= e($post['title']) ?></td>
          <td><?= e(format_date_admin($post['published_at'] ?? $post['created_at'])) ?></td>
          <td><?= e(t('status.' . $post['status'])) ?></td>
          <td class="admin-actions">
            <a class="btn btn-secondary" href="/admin/posts/<?= (int) $post['id'] ?>/edit"><?= e(t('action.edit')) ?></a>
            <form method="post" action="/admin/posts/<?= (int) $post['id'] ?>/delete" data-confirm="<?= e(t('posts.confirm_delete')) ?>" onsubmit="return confirm(this.dataset.confirm);">
              <?= csrf_field() ?>
              <button class="btn btn-danger" type="submit"><?= e(t('action.delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

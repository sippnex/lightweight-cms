<div class="admin-card">
  <p class="hint"><?= e(t('plugins.hint')) ?></p>
  <?php if (!$plugins): ?>
    <p><?= e(t('plugins.empty')) ?></p>
  <?php else: ?>
    <table class="admin-table">
      <thead>
        <tr>
          <th><?= e(t('field.label')) ?></th>
          <th><?= e(t('plugins.description')) ?></th>
          <th><?= e(t('plugins.version')) ?></th>
          <th><?= e(t('field.active')) ?></th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($plugins as $slug => $plugin): ?>
          <?php $isActive = in_array($slug, $active, true); ?>
          <tr>
            <td><?= e($plugin['name']) ?><br /><span class="hint"><?= e($slug) ?></span></td>
            <td>
              <?= e($plugin['description']) ?>
              <?php if (isset($errors[$slug])): ?>
                <div class="flash flash-error"><?= e(t('plugins.load_error', ['error' => $errors[$slug]])) ?></div>
              <?php endif; ?>
            </td>
            <td><?= e($plugin['version']) ?></td>
            <td><?= e($isActive ? t('common.yes') : t('common.no')) ?></td>
            <td>
              <form method="post" action="/admin/plugins/<?= $isActive ? 'deactivate' : 'activate' ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="slug" value="<?= e($slug) ?>" />
                <button class="btn <?= $isActive ? 'btn-secondary' : '' ?>" type="submit"><?= e($isActive ? t('plugins.deactivate') : t('plugins.activate')) ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

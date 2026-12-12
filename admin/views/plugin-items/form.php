<div class="admin-card">
  <form class="form-grid" method="post" action="<?= e($baseUrl) ?><?= $item ? '/' . (int) $item['id'] : '' ?>">
    <?= csrf_field() ?>
    <?php view('admin/partials/plugin-fields', ['fields' => $fields, 'values' => $item['data'] ?? [], 'prefix' => 'fields']); ?>
    <div class="admin-actions">
      <button class="btn" type="submit"><?= e($item ? t('action.save') : t('action.create')) ?></button>
      <a class="btn btn-secondary" href="<?= e($baseUrl) ?>"><?= e(t('action.cancel')) ?></a>
    </div>
  </form>
</div>

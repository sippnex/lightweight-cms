<div class="admin-actions" style="margin-bottom: 1rem">
  <a class="btn" href="/admin/home/create"><?= e(t('home.new')) ?></a>
</div>
<div class="admin-card">
  <p class="hint"><?= e(t('home.hint')) ?></p>
  <table class="admin-table">
    <thead>
      <tr>
        <th><?= e(t('field.title')) ?></th>
        <th><?= e(t('field.type')) ?></th>
        <th><?= e(t('field.sort_order')) ?></th>
        <th><?= e(t('field.active')) ?></th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($sections as $section): ?>
        <tr>
          <td><?= e($section['title']) ?></td>
          <?php $widgetName = (string) ($section['settings']['widget'] ?? ''); ?>
          <td><?= e($section['type'] === 'widget'
              ? Plugins::widgets()[$widgetName]['label'] ?? t('plugins.widget_inactive', ['widget' => $widgetName])
              : t('home.type_' . $section['type'])) ?></td>
          <td><?= (int) $section['sort_order'] ?></td>
          <td><?= e(!empty($section['is_active']) ? t('common.yes') : t('common.no')) ?></td>
          <td class="admin-actions">
            <a class="btn btn-secondary" href="/admin/home/<?= (int) $section['id'] ?>/edit"><?= e(t('action.edit')) ?></a>
            <form method="post" action="/admin/home/<?= (int) $section['id'] ?>/delete" data-confirm="<?= e(t('home.confirm_delete')) ?>" onsubmit="return confirm(this.dataset.confirm);">
              <?= csrf_field() ?>
              <button class="btn btn-danger" type="submit"><?= e(t('action.delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="admin-actions" style="margin-bottom: 1rem">
  <a class="btn" href="<?= e($baseUrl) ?>/create"><?= e(t('forms.new')) ?></a>
</div>
<div class="admin-card">
  <p class="hint"><?= e(t('forms.hint')) ?></p>
  <?php if ($forms): ?>
    <table class="admin-table">
      <thead>
        <tr>
          <th><?= e(t('forms.name')) ?></th>
          <th><?= e(t('forms.submissions')) ?></th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($forms as $form): ?>
          <tr>
            <td><?= e($form['name']) ?></td>
            <td><a href="<?= e($baseUrl) ?>/<?= $form['id'] ?>/submissions"><?= (int) ($counts[$form['id']] ?? 0) ?> <?= e(t('forms.submissions')) ?></a></td>
            <td class="admin-actions">
              <a class="btn btn-secondary" href="<?= e($baseUrl) ?>/<?= $form['id'] ?>/edit"><?= e(t('action.edit')) ?></a>
              <form method="post" action="<?= e($baseUrl) ?>/<?= $form['id'] ?>/delete" data-confirm="<?= e(t('forms.confirm_delete')) ?>" onsubmit="return confirm(this.dataset.confirm);">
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

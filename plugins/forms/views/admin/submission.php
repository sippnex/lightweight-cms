<?php $text = FormsSubmissionRepository::text(...); ?>
<div class="admin-actions" style="margin-bottom: 1rem">
  <a class="btn btn-secondary" href="<?= e($baseUrl) ?>/<?= (int) $submission['form_id'] ?>/submissions"><?= e(t('forms.back')) ?></a>
  <form method="post" action="<?= e($baseUrl) ?>/submissions/<?= (int) $submission['id'] ?>/delete" data-confirm="<?= e(t($entries ? 'forms.confirm_delete_entries' : 'forms.confirm_delete_submission')) ?>" onsubmit="return confirm(this.dataset.confirm);">
    <?= csrf_field() ?>
    <button class="btn btn-danger" type="submit"><?= e(t('action.delete')) ?></button>
  </form>
</div>
<div class="admin-card">
  <p class="hint">
    <?= e(t('forms.submission')) ?> #<?= (int) $submission['id'] ?> · <?= e(format_date($submission['created_at'])) ?>, <?= e(substr((string) $submission['created_at'], 11, 5)) ?> · <?= e($submission['page']) ?>
    <?php if ($submission['parent_id'] !== null): ?>
      <br /><?= e(t('forms.sent_with')) ?> <a href="<?= e($baseUrl) ?>/submissions/<?= (int) $submission['parent_id'] ?>"><?= e(t('forms.submission')) ?> #<?= (int) $submission['parent_id'] ?></a>
    <?php endif; ?>
  </p>
  <?php foreach ($submission['data'] as $item): ?>
    <?php if ($item['type'] !== 'form'): ?>
      <p><strong><?= e($item['label']) ?></strong><br /><?= nl2br(e($text($item))) ?: '–' ?></p>
      <?php continue; ?>
    <?php endif; ?>
    <?php $rows = $entries[$item['key']] ?? []; ?>
    <?php if (!($item['multiple'] ?? true)): ?>
      <h2><?= e($item['label']) ?></h2>
      <?php foreach ($rows[0]['data'] ?? [] as $cell): ?>
        <p><strong><?= e($cell['label']) ?></strong><br /><?= nl2br(e($text($cell))) ?: '–' ?></p>
      <?php endforeach; ?>
      <?php continue; ?>
    <?php endif; ?>
    <h2><?= e($item['label']) ?> (<?= count($rows) ?>)</h2>
    <?php if ($rows): ?>
      <div style="overflow-x: auto">
        <table class="admin-table">
          <thead>
            <tr>
              <?php foreach ($rows[0]['data'] as $column): ?>
                <th><?= e($column['label']) ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $row): ?>
              <tr>
                <?php foreach ($row['data'] as $cell): ?>
                  <td><?= nl2br(e($text($cell))) ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>
</div>

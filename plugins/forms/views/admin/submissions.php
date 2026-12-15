<?php
$text = FormsSubmissionRepository::text(...);
// The key fields, or else the first five. Long texts and forms inserted once are only shown in the detail view.
$columns = array_filter(
    $form['fields'],
    static fn (array $f): bool => $f['type'] !== 'textarea' && ($f['type'] !== 'form' || $f['multiple'])
);
$keyColumns = array_filter($columns, static fn (array $f): bool => $f['key_field']);
$columns = $keyColumns ?: array_slice($columns, 0, 5);
$hasParents = array_filter(array_column($submissions, 'parent_id')) !== [];
?>
<div class="admin-actions" style="margin-bottom: 1rem">
  <a class="btn btn-secondary" href="<?= e($baseUrl) ?>"><?= e(t('forms.back')) ?></a>
  <span><?= (int) $count ?> <?= e(t('forms.submissions')) ?></span>
</div>
<div class="admin-card">
  <?php if (!$submissions): ?>
    <p><?= e(t('forms.no_submissions')) ?></p>
  <?php else: ?>
    <table class="admin-table">
      <thead>
        <tr>
          <th><?= e(t('forms.date')) ?></th>
          <?php foreach ($columns as $field): ?>
            <th><?= e($field['label']) ?></th>
          <?php endforeach; ?>
          <?php if ($hasParents): ?>
            <th><?= e(t('forms.sent_with')) ?></th>
          <?php endif; ?>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($submissions as $submission): ?>
          <tr>
            <td><?= e(format_date($submission['created_at'])) ?></td>
            <?php foreach ($columns as $field): ?>
              <td><?= e($text($submission['values'][$field['key']] ?? null)) ?></td>
            <?php endforeach; ?>
            <?php if ($hasParents): ?>
              <td>
                <?php if ($submission['parent_id'] !== null): ?>
                  <a href="<?= e($baseUrl) ?>/submissions/<?= (int) $submission['parent_id'] ?>"><?= e(t('forms.submission')) ?> #<?= (int) $submission['parent_id'] ?></a>
                <?php endif; ?>
              </td>
            <?php endif; ?>
            <td><a class="btn btn-secondary" href="<?= e($baseUrl) ?>/submissions/<?= (int) $submission['id'] ?>"><?= e(t('forms.show')) ?></a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php if ($pages > 1): ?>
      <?php $pageUrl = $baseUrl . '/' . $form['id'] . '/submissions?page='; ?>
      <nav class="admin-actions" style="margin-top: 1rem" aria-label="<?= e(t('forms.pagination')) ?>">
        <?php if ($page > 1): ?>
          <a class="btn btn-secondary" href="<?= e($pageUrl) ?><?= $page - 1 ?>"><?= e(t('forms.newer')) ?></a>
        <?php endif; ?>
        <span><?= e(t('forms.page_of', ['page' => $page, 'pages' => $pages])) ?></span>
        <?php if ($page < $pages): ?>
          <a class="btn btn-secondary" href="<?= e($pageUrl) ?><?= $page + 1 ?>"><?= e(t('forms.older')) ?></a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>

<div class="admin-card">
  <?php if (!$messages): ?>
    <p><?= e(t('contact-form.empty')) ?></p>
  <?php else: ?>
    <table class="admin-table">
      <thead>
        <tr>
          <th><?= e(t('contact-form.date')) ?></th>
          <th><?= e(t('contact-form.name')) ?></th>
          <th><?= e(t('contact-form.email')) ?></th>
          <th><?= e(t('contact-form.page')) ?></th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($messages as $message): ?>
          <tr>
            <td><?= e(format_date($message['created_at'])) ?></td>
            <td><?= e($message['name']) ?></td>
            <td><?= e($message['email']) ?></td>
            <td><?= e($message['page']) ?></td>
            <td><a class="btn btn-secondary" href="<?= e($baseUrl) ?>/<?= (int) $message['id'] ?>"><?= e(t('contact-form.read')) ?></a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php if ($pages > 1): ?>
      <nav class="admin-actions" style="margin-top: 1rem" aria-label="<?= e(t('contact-form.pagination')) ?>">
        <?php if ($page > 1): ?>
          <a class="btn btn-secondary" href="<?= e($baseUrl) ?>?page=<?= $page - 1 ?>"><?= e(t('contact-form.newer')) ?></a>
        <?php endif; ?>
        <span><?= e(t('contact-form.page_of', ['page' => $page, 'pages' => $pages])) ?></span>
        <?php if ($page < $pages): ?>
          <a class="btn btn-secondary" href="<?= e($baseUrl) ?>?page=<?= $page + 1 ?>"><?= e(t('contact-form.older')) ?></a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>

<div class="admin-card">
  <p>
    <strong><?= e($message['name']) ?></strong>
    &lt;<a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>&gt;<br />
    <span class="hint"><?= e(format_date($message['created_at'])) ?> · <?= e($message['page']) ?></span>
  </p>
  <p><?= nl2br(e($message['message'])) ?></p>
  <div class="admin-actions">
    <a class="btn btn-secondary" href="<?= e($baseUrl) ?>"><?= e(t('contact-form.back')) ?></a>
    <form method="post" action="<?= e($baseUrl) ?>/<?= (int) $message['id'] ?>/delete" data-confirm="<?= e(t('contact-form.confirm_delete')) ?>" onsubmit="return confirm(this.dataset.confirm);">
      <?= csrf_field() ?>
      <button class="btn btn-danger" type="submit"><?= e(t('action.delete')) ?></button>
    </form>
  </div>
</div>

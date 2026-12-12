<?php
$maxLabel = $maxBytes >= 1048576
    ? round($maxBytes / 1048576, 1) . ' MB'
    : (string) round($maxBytes / 1024) . ' KB';
?>
<div class="admin-card" style="margin-bottom: 1rem">
  <form class="form-grid" method="post" action="/admin/media/upload" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>
      <?= e(t('media.upload_image')) ?>
      <input type="file" name="file" accept="image/jpeg,image/png,image/webp,image/gif" required />
      <span class="hint"><?= e(t('media.upload_hint', ['size' => $maxLabel])) ?></span>
    </label>
    <label>
      <?= e(t('media.alt_optional')) ?>
      <input type="text" name="alt" placeholder="<?= e(t('media.alt_placeholder')) ?>" />
    </label>
    <div class="admin-actions">
      <button class="btn" type="submit"><?= e(t('media.upload')) ?></button>
    </div>
  </form>
</div>

<div class="admin-card">
  <?php if (!$items): ?>
    <p class="hint"><?= e(t('media.empty')) ?></p>
  <?php else: ?>
    <div class="media-grid">
      <?php foreach ($items as $item): ?>
        <article class="media-card">
          <a href="<?= e($item['path']) ?>" target="_blank" rel="noopener" class="media-card-preview">
            <img src="<?= e($item['path']) ?>" alt="<?= e($item['alt'] ?? $item['original_name']) ?>" loading="lazy" />
          </a>
          <div class="media-card-body">
            <p class="media-name" title="<?= e($item['original_name']) ?>"><?= e($item['original_name']) ?></p>
            <p class="hint"><?= e($item['path']) ?></p>
            <form method="post" action="/admin/media/<?= (int) $item['id'] ?>" class="form-grid media-alt-form">
              <?= csrf_field() ?>
              <label>
                <?= e(t('media.alt')) ?>
                <input type="text" name="alt" value="<?= e($item['alt'] ?? '') ?>" />
              </label>
              <div class="admin-actions">
                <button class="btn btn-secondary" type="submit"><?= e(t('action.save')) ?></button>
                <button
                  class="btn btn-secondary"
                  type="button"
                  data-copy-url="<?= e($item['path']) ?>"
                  data-copied-label="<?= e(t('media.copied')) ?>"
                ><?= e(t('media.copy_url')) ?></button>
              </div>
            </form>
            <form method="post" action="/admin/media/<?= (int) $item['id'] ?>/delete" data-confirm="<?= e(t('media.confirm_delete')) ?>" onsubmit="return confirm(this.dataset.confirm);">
              <?= csrf_field() ?>
              <button class="btn btn-danger" type="submit"><?= e(t('action.delete')) ?></button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<script>
  document.querySelectorAll('[data-copy-url]').forEach((btn) => {
    const label = btn.textContent;
    btn.addEventListener('click', async () => {
      const url = btn.getAttribute('data-copy-url') || '';
      try {
        await navigator.clipboard.writeText(url);
        btn.textContent = btn.dataset.copiedLabel;
        setTimeout(() => { btn.textContent = label; }, 1200);
      } catch (e) {
        prompt(label + ':', url);
      }
    });
  });
</script>

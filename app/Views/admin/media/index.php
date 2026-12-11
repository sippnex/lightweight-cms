<?php
$maxLabel = $maxBytes >= 1048576
    ? round($maxBytes / 1048576, 1) . ' MB'
    : (string) round($maxBytes / 1024) . ' KB';
?>
<div class="admin-card" style="margin-bottom: 1rem">
  <form class="form-grid" method="post" action="/admin/media/upload" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>
      Bild hochladen
      <input type="file" name="file" accept="image/jpeg,image/png,image/webp,image/gif" required />
      <span class="hint">JPEG, PNG, WebP oder GIF · max. <?= e($maxLabel) ?></span>
    </label>
    <label>
      Alternativtext (optional)
      <input type="text" name="alt" placeholder="Kurzbeschreibung des Bildes" />
    </label>
    <div class="admin-actions">
      <button class="btn" type="submit">Hochladen</button>
    </div>
  </form>
</div>

<div class="admin-card">
  <?php if (!$items): ?>
    <p class="hint">Noch keine Dateien. Laden Sie ein Bild hoch, um es in Seiten und Beiträgen zu verwenden.</p>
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
                Alt-Text
                <input type="text" name="alt" value="<?= e($item['alt'] ?? '') ?>" />
              </label>
              <div class="admin-actions">
                <button class="btn btn-secondary" type="submit">Speichern</button>
                <button
                  class="btn btn-secondary"
                  type="button"
                  data-copy-url="<?= e($item['path']) ?>"
                >URL kopieren</button>
              </div>
            </form>
            <form method="post" action="/admin/media/<?= (int) $item['id'] ?>/delete" onsubmit="return confirm('Datei wirklich löschen?');">
              <?= csrf_field() ?>
              <button class="btn btn-danger" type="submit">Löschen</button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<script>
  document.querySelectorAll('[data-copy-url]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const url = btn.getAttribute('data-copy-url') || '';
      try {
        await navigator.clipboard.writeText(url);
        btn.textContent = 'Kopiert';
        setTimeout(() => { btn.textContent = 'URL kopieren'; }, 1200);
      } catch (e) {
        prompt('URL kopieren:', url);
      }
    });
  });
</script>

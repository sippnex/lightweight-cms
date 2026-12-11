<?php
$isEdit = $post !== null;
$publishedValue = '';
if (!empty($post['published_at'])) {
    $publishedValue = date('Y-m-d\TH:i', strtotime($post['published_at']));
}
?>
<div class="admin-card">
  <form class="form-grid" method="post" action="<?= $isEdit ? '/admin/posts/' . (int) $post['id'] : '/admin/posts' ?>">
    <?= csrf_field() ?>
    <label>
      Titel
      <input type="text" name="title" required value="<?= e($post['title'] ?? '') ?>" />
    </label>
    <label>
      Slug
      <input type="text" name="slug" value="<?= e($post['slug'] ?? '') ?>" placeholder="wird aus Titel erzeugt" />
    </label>
    <label>
      Teaser
      <textarea name="teaser" rows="3"><?= e($post['teaser'] ?? '') ?></textarea>
    </label>
    <label>
      Bild-Pfad
      <input type="text" name="image_path" value="<?= e($post['image_path'] ?? '') ?>" placeholder="/images/beispiel.svg" />
    </label>
    <label>
      Bild-Alternativtext
      <input type="text" name="image_alt" value="<?= e($post['image_alt'] ?? '') ?>" />
    </label>
    <label>
      Status
      <select name="status">
        <option value="draft" <?= (($post['status'] ?? '') === 'draft') ? 'selected' : '' ?>>Entwurf</option>
        <option value="published" <?= (($post['status'] ?? 'published') === 'published') ? 'selected' : '' ?>>Veröffentlicht</option>
      </select>
    </label>
    <label>
      Veröffentlichungsdatum
      <input type="datetime-local" name="published_at" value="<?= e($publishedValue) ?>" />
    </label>
    <div class="editor-field">
      <span class="editor-label">Inhalt</span>
      <textarea name="body_html" data-quill rows="16"><?= e($post['body_html'] ?? '') ?></textarea>
      <span class="hint">Überschriften, Listen und Links über die Toolbar.</span>
    </div>
    <div class="admin-actions">
      <button class="btn" type="submit"><?= $isEdit ? 'Speichern' : 'Anlegen' ?></button>
      <a class="btn btn-secondary" href="/admin/posts">Abbrechen</a>
    </div>
  </form>
</div>

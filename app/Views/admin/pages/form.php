<?php $isEdit = $page !== null; ?>
<div class="admin-card">
  <form class="form-grid" method="post" action="<?= $isEdit ? '/admin/pages/' . (int) $page['id'] : '/admin/pages' ?>">
    <?= csrf_field() ?>
    <label>
      Titel
      <input type="text" name="title" required value="<?= e($page['title'] ?? '') ?>" />
    </label>
    <label>
      Slug
      <input type="text" name="slug" value="<?= e($page['slug'] ?? '') ?>" placeholder="wird aus Titel erzeugt" />
    </label>
    <label>
      Meta-Beschreibung
      <input type="text" name="meta_description" value="<?= e($page['meta_description'] ?? '') ?>" />
    </label>
    <label>
      Status
      <select name="status">
        <option value="draft" <?= (($page['status'] ?? '') === 'draft') ? 'selected' : '' ?>>Entwurf</option>
        <option value="published" <?= (($page['status'] ?? 'published') === 'published') ? 'selected' : '' ?>>Veröffentlicht</option>
      </select>
    </label>
    <label>
      Vorlage
      <select name="template">
        <option value="default" <?= (($page['template'] ?? '') === 'default') ? 'selected' : '' ?>>Standard</option>
        <option value="calendar" <?= (($page['template'] ?? '') === 'calendar') ? 'selected' : '' ?>>Mit Kalender</option>
      </select>
    </label>
    <div class="editor-field">
      <span class="editor-label">Inhalt</span>
      <textarea name="body_html" data-quill rows="16"><?= e($page['body_html'] ?? '') ?></textarea>
      <span class="hint">Überschriften, Listen und Links über die Toolbar.</span>
    </div>
    <div class="admin-actions">
      <button class="btn" type="submit"><?= $isEdit ? 'Speichern' : 'Anlegen' ?></button>
      <a class="btn btn-secondary" href="/admin/pages">Abbrechen</a>
    </div>
  </form>
</div>

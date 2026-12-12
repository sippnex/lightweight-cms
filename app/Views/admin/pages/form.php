<?php $isEdit = $page !== null; ?>
<div class="admin-card">
  <form class="form-grid" method="post" action="<?= $isEdit ? '/admin/pages/' . (int) $page['id'] : '/admin/pages' ?>">
    <?= csrf_field() ?>
    <label>
      <?= e(t('field.title')) ?>
      <input type="text" name="title" required value="<?= e($page['title'] ?? '') ?>" />
    </label>
    <label>
      <?= e(t('field.slug')) ?>
      <input type="text" name="slug" value="<?= e($page['slug'] ?? '') ?>" placeholder="<?= e(t('field.slug_placeholder')) ?>" />
    </label>
    <label>
      <?= e(t('pages.meta_description')) ?>
      <input type="text" name="meta_description" value="<?= e($page['meta_description'] ?? '') ?>" />
    </label>
    <label>
      <?= e(t('field.status')) ?>
      <select name="status">
        <option value="draft" <?= (($page['status'] ?? '') === 'draft') ? 'selected' : '' ?>><?= e(t('status.draft')) ?></option>
        <option value="published" <?= (($page['status'] ?? 'published') === 'published') ? 'selected' : '' ?>><?= e(t('status.published')) ?></option>
      </select>
    </label>
    <label>
      <?= e(t('pages.template')) ?>
      <select name="template">
        <option value="default" <?= (($page['template'] ?? '') === 'default') ? 'selected' : '' ?>><?= e(t('pages.template_default')) ?></option>
        <option value="calendar" <?= (($page['template'] ?? '') === 'calendar') ? 'selected' : '' ?>><?= e(t('pages.template_calendar')) ?></option>
      </select>
    </label>
    <div class="editor-field">
      <span class="editor-label"><?= e(t('field.content')) ?></span>
      <textarea name="body_html" data-quill rows="16"><?= e($page['body_html'] ?? '') ?></textarea>
      <span class="hint"><?= e(t('field.content_hint')) ?></span>
    </div>
    <div class="admin-actions">
      <button class="btn" type="submit"><?= e($isEdit ? t('action.save') : t('action.create')) ?></button>
      <a class="btn btn-secondary" href="/admin/pages"><?= e(t('action.cancel')) ?></a>
    </div>
  </form>
</div>

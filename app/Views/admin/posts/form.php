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
      <?= e(t('field.title')) ?>
      <input type="text" name="title" required value="<?= e($post['title'] ?? '') ?>" />
    </label>
    <label>
      <?= e(t('field.slug')) ?>
      <input type="text" name="slug" value="<?= e($post['slug'] ?? '') ?>" placeholder="<?= e(t('field.slug_placeholder')) ?>" />
    </label>
    <label>
      <?= e(t('posts.teaser')) ?>
      <textarea name="teaser" rows="3"><?= e($post['teaser'] ?? '') ?></textarea>
    </label>
    <label>
      <?= e(t('posts.image_path')) ?>
      <input type="text" name="image_path" value="<?= e($post['image_path'] ?? '') ?>" placeholder="/images/beispiel.svg" />
    </label>
    <label>
      <?= e(t('posts.image_alt')) ?>
      <input type="text" name="image_alt" value="<?= e($post['image_alt'] ?? '') ?>" />
    </label>
    <label>
      <?= e(t('field.status')) ?>
      <select name="status">
        <option value="draft" <?= (($post['status'] ?? '') === 'draft') ? 'selected' : '' ?>><?= e(t('status.draft')) ?></option>
        <option value="published" <?= (($post['status'] ?? 'published') === 'published') ? 'selected' : '' ?>><?= e(t('status.published')) ?></option>
      </select>
    </label>
    <label>
      <?= e(t('posts.published_at')) ?>
      <input type="datetime-local" name="published_at" value="<?= e($publishedValue) ?>" />
    </label>
    <div class="editor-field">
      <span class="editor-label"><?= e(t('field.content')) ?></span>
      <textarea name="body_html" data-quill rows="16"><?= e($post['body_html'] ?? '') ?></textarea>
      <span class="hint"><?= e(t('field.content_hint')) ?></span>
    </div>
    <div class="admin-actions">
      <button class="btn" type="submit"><?= e($isEdit ? t('action.save') : t('action.create')) ?></button>
      <a class="btn btn-secondary" href="/admin/posts"><?= e(t('action.cancel')) ?></a>
    </div>
  </form>
</div>

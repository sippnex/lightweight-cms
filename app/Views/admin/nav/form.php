<?php $isEdit = $item !== null; ?>
<div class="admin-card">
  <form class="form-grid" method="post" action="<?= $isEdit ? '/admin/nav/' . (int) $item['id'] : '/admin/nav' ?>">
    <?= csrf_field() ?>
    <label>
      <?= e(t('field.label')) ?>
      <input type="text" name="label" required value="<?= e($item['label'] ?? '') ?>" />
    </label>
    <label>
      <?= e(t('field.link')) ?>
      <input type="text" name="href" required value="<?= e($item['href'] ?? '') ?>" placeholder="/seite/infos" />
      <span class="hint"><?= e(t('nav.href_hint')) ?></span>
    </label>
    <label>
      <?= e(t('field.location')) ?>
      <select name="location">
        <option value="main" <?= (($item['location'] ?? 'main') === 'main') ? 'selected' : '' ?>><?= e(t('nav.location_main')) ?></option>
        <option value="footer" <?= (($item['location'] ?? '') === 'footer') ? 'selected' : '' ?>><?= e(t('nav.location_footer')) ?></option>
      </select>
    </label>
    <label>
      <?= e(t('field.sort_order')) ?>
      <input type="number" name="sort_order" value="<?= e((string) ($item['sort_order'] ?? 0)) ?>" />
    </label>
    <label>
      <?= e(t('nav.active_prefix')) ?>
      <input type="text" name="active_prefix" value="<?= e($item['active_prefix'] ?? '') ?>" placeholder="/beitrag" />
    </label>
    <label class="form-check">
      <input type="checkbox" name="is_active" value="1" <?= !isset($item) || !empty($item['is_active']) ? 'checked' : '' ?> />
      <?= e(t('field.active')) ?>
    </label>
    <label class="form-check">
      <input type="checkbox" name="exact_match" value="1" <?= !empty($item['exact_match']) ? 'checked' : '' ?> />
      <?= e(t('nav.exact_match')) ?>
    </label>
    <div class="admin-actions">
      <button class="btn" type="submit"><?= e($isEdit ? t('action.save') : t('action.create')) ?></button>
      <a class="btn btn-secondary" href="/admin/nav"><?= e(t('action.cancel')) ?></a>
    </div>
  </form>
</div>

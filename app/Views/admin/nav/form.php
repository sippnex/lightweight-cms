<?php $isEdit = $item !== null; ?>
<div class="admin-card">
  <form class="form-grid" method="post" action="<?= $isEdit ? '/admin/nav/' . (int) $item['id'] : '/admin/nav' ?>">
    <?= csrf_field() ?>
    <label>
      Label
      <input type="text" name="label" required value="<?= e($item['label'] ?? '') ?>" />
    </label>
    <label>
      Link
      <input type="text" name="href" required value="<?= e($item['href'] ?? '') ?>" placeholder="/seite/infos" />
      <span class="hint">Beispiele: /, /aktuelles, /seite/infos, /beitrag/mein-slug</span>
    </label>
    <label>
      Ort
      <select name="location">
        <option value="main" <?= (($item['location'] ?? 'main') === 'main') ? 'selected' : '' ?>>Hauptnavigation</option>
        <option value="footer" <?= (($item['location'] ?? '') === 'footer') ? 'selected' : '' ?>>Fußzeile</option>
      </select>
    </label>
    <label>
      Reihenfolge
      <input type="number" name="sort_order" value="<?= e((string) ($item['sort_order'] ?? 0)) ?>" />
    </label>
    <label>
      Active-Prefix (optional)
      <input type="text" name="active_prefix" value="<?= e($item['active_prefix'] ?? '') ?>" placeholder="/beitrag" />
    </label>
    <label class="form-check">
      <input type="checkbox" name="is_active" value="1" <?= !isset($item) || !empty($item['is_active']) ? 'checked' : '' ?> />
      Aktiv
    </label>
    <label class="form-check">
      <input type="checkbox" name="exact_match" value="1" <?= !empty($item['exact_match']) ? 'checked' : '' ?> />
      Exakter Pfad-Match (z. B. Startseite)
    </label>
    <div class="admin-actions">
      <button class="btn" type="submit"><?= $isEdit ? 'Speichern' : 'Anlegen' ?></button>
      <a class="btn btn-secondary" href="/admin/nav">Abbrechen</a>
    </div>
  </form>
</div>

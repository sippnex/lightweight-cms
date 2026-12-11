<?php
$isEdit = $section !== null;
$type = $section['type'] ?? ($_GET['type'] ?? 'hero');
$settings = $section['settings'] ?? [];
$discoverLines = '';
foreach (($settings['items'] ?? []) as $item) {
    $discoverLines .= ($item['title'] ?? '') . '|' . ($item['text'] ?? '') . '|' . ($item['href'] ?? '') . "\n";
}
?>
<div class="admin-card">
  <form class="form-grid" method="post" action="<?= $isEdit ? '/admin/home/' . (int) $section['id'] : '/admin/home' ?>">
    <?= csrf_field() ?>
    <label>
      Interner Titel
      <input type="text" name="title" value="<?= e($section['title'] ?? '') ?>" />
    </label>
    <label>
      Typ
      <select name="type" id="section-type">
        <?php foreach (['hero', 'news', 'calendar', 'discover', 'html'] as $option): ?>
          <option value="<?= $option ?>" <?= $type === $option ? 'selected' : '' ?>><?= $option ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>
      Reihenfolge
      <input type="number" name="sort_order" value="<?= e((string) ($section['sort_order'] ?? 0)) ?>" />
    </label>
    <label class="form-check">
      <input type="checkbox" name="is_active" value="1" <?= !isset($section) || !empty($section['is_active']) ? 'checked' : '' ?> />
      Aktiv
    </label>

    <fieldset class="form-grid" data-type-fields="hero">
      <legend>Hero</legend>
      <label>Marke <input type="text" name="brand" value="<?= e($settings['brand'] ?? '') ?>" /></label>
      <label>Überschrift <input type="text" name="heading" value="<?= e($settings['heading'] ?? '') ?>" /></label>
      <label>Lead <textarea name="lead" rows="3"><?= e($settings['lead'] ?? '') ?></textarea></label>
      <label>Bild <input type="text" name="image" value="<?= e($settings['image'] ?? '') ?>" /></label>
      <label>Primary Label <input type="text" name="primary_label" value="<?= e($settings['primary_label'] ?? '') ?>" /></label>
      <label>Primary Link <input type="text" name="primary_href" value="<?= e($settings['primary_href'] ?? '') ?>" /></label>
      <label>Secondary Label <input type="text" name="secondary_label" value="<?= e($settings['secondary_label'] ?? '') ?>" /></label>
      <label>Secondary Link <input type="text" name="secondary_href" value="<?= e($settings['secondary_href'] ?? '') ?>" /></label>
    </fieldset>

    <fieldset class="form-grid" data-type-fields="news">
      <legend>News</legend>
      <label>Untertitel <input type="text" name="subtitle" value="<?= e($settings['subtitle'] ?? '') ?>" /></label>
      <label>Anzahl <input type="number" name="limit" value="<?= e((string) ($settings['limit'] ?? 3)) ?>" /></label>
      <label>Mehr-Label <input type="text" name="more_label" value="<?= e($settings['more_label'] ?? '') ?>" /></label>
      <label>Mehr-Link <input type="text" name="more_href" value="<?= e($settings['more_href'] ?? '/aktuelles') ?>" /></label>
    </fieldset>

    <fieldset class="form-grid" data-type-fields="calendar">
      <legend>Kalender</legend>
      <label>Untertitel <input type="text" name="subtitle" value="<?= e($settings['subtitle'] ?? '') ?>" /></label>
      <label>Anzahl Termine <input type="number" name="upcoming_limit" value="<?= e((string) ($settings['upcoming_limit'] ?? 4)) ?>" /></label>
      <label>Link „Alle Termine“ (optional) <input type="text" name="more_href" value="<?= e($settings['more_href'] ?? '') ?>" placeholder="/seite/termine" /></label>
    </fieldset>

    <fieldset class="form-grid" data-type-fields="discover">
      <legend>Entdecken</legend>
      <label>Untertitel <input type="text" name="subtitle" value="<?= e($settings['subtitle'] ?? '') ?>" /></label>
      <label>
        Einträge (eine Zeile: Titel|Text|Link)
        <textarea name="discover_items" rows="6"><?= e(trim($discoverLines)) ?></textarea>
      </label>
    </fieldset>

    <fieldset class="form-grid" data-type-fields="html">
      <legend>Freier Inhalt</legend>
      <div class="editor-field">
        <span class="editor-label">Inhalt</span>
        <textarea name="html" data-quill rows="10"><?= e($settings['html'] ?? '') ?></textarea>
      </div>
    </fieldset>

    <div class="admin-actions">
      <button class="btn" type="submit"><?= $isEdit ? 'Speichern' : 'Anlegen' ?></button>
      <a class="btn btn-secondary" href="/admin/home">Abbrechen</a>
    </div>
  </form>
</div>
<script>
  (function () {
    const select = document.getElementById('section-type');
    const blocks = document.querySelectorAll('[data-type-fields]');
    function sync() {
      blocks.forEach((block) => {
        const active = block.getAttribute('data-type-fields') === select.value;
        block.hidden = !active;
        block.querySelectorAll('input, textarea, select').forEach((el) => {
          el.disabled = !active;
        });
      });
      select.dispatchEvent(new Event('quill-refresh'));
    }
    select.addEventListener('change', sync);
    sync();
  })();
</script>

<?php
$isEdit = $section !== null;
$type = $section['type'] ?? ($_GET['type'] ?? 'hero');
$settings = $section['settings'] ?? [];
$widgets = Plugins::widgets();
if ($type === 'widget') {
    $type = 'widget:' . ($settings['widget'] ?? '');
}
$widgetMissing = str_starts_with($type, 'widget:') && !isset($widgets[substr($type, strlen('widget:'))]);
$discoverLines = '';
foreach (($settings['items'] ?? []) as $item) {
    $discoverLines .= ($item['title'] ?? '') . '|' . ($item['text'] ?? '') . '|' . ($item['href'] ?? '') . "\n";
}
?>
<div class="admin-card">
  <form class="form-grid" method="post" action="<?= $isEdit ? '/admin/home/' . (int) $section['id'] : '/admin/home' ?>">
    <?= csrf_field() ?>
    <label>
      <?= e(t('home.internal_title')) ?>
      <input type="text" name="title" value="<?= e($section['title'] ?? '') ?>" />
    </label>
    <label>
      <?= e(t('field.type')) ?>
      <select name="type" id="section-type">
        <?php foreach (['hero', 'news', 'discover', 'html'] as $option): ?>
          <option value="<?= $option ?>" <?= $type === $option ? 'selected' : '' ?>><?= e(t('home.type_' . $option)) ?></option>
        <?php endforeach; ?>
        <?php if ($widgets): ?>
          <optgroup label="<?= e(t('plugins.widgets')) ?>">
            <?php foreach ($widgets as $name => $widget): ?>
              <option value="widget:<?= e($name) ?>" <?= $type === 'widget:' . $name ? 'selected' : '' ?>><?= e($widget['label']) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endif; ?>
        <?php if ($widgetMissing): ?>
          <option value="<?= e($type) ?>" selected><?= e(t('plugins.widget_inactive', ['widget' => substr($type, strlen('widget:'))])) ?></option>
        <?php endif; ?>
      </select>
    </label>
    <label>
      <?= e(t('field.sort_order')) ?>
      <input type="number" name="sort_order" value="<?= e((string) ($section['sort_order'] ?? 0)) ?>" />
    </label>
    <label class="form-check">
      <input type="checkbox" name="is_active" value="1" <?= !isset($section) || !empty($section['is_active']) ? 'checked' : '' ?> />
      <?= e(t('field.active')) ?>
    </label>

    <fieldset class="form-grid" data-type-fields="hero">
      <legend><?= e(t('home.type_hero')) ?></legend>
      <label><?= e(t('home.hero_brand')) ?> <input type="text" name="brand" value="<?= e($settings['brand'] ?? '') ?>" /></label>
      <label><?= e(t('home.hero_heading')) ?> <input type="text" name="heading" value="<?= e($settings['heading'] ?? '') ?>" /></label>
      <label><?= e(t('home.hero_lead')) ?> <textarea name="lead" rows="3"><?= e($settings['lead'] ?? '') ?></textarea></label>
      <label><?= e(t('home.hero_image')) ?> <input type="text" name="image" value="<?= e($settings['image'] ?? '') ?>" /></label>
      <label><?= e(t('home.hero_primary_label')) ?> <input type="text" name="primary_label" value="<?= e($settings['primary_label'] ?? '') ?>" /></label>
      <label><?= e(t('home.hero_primary_link')) ?> <input type="text" name="primary_href" value="<?= e($settings['primary_href'] ?? '') ?>" /></label>
      <label><?= e(t('home.hero_secondary_label')) ?> <input type="text" name="secondary_label" value="<?= e($settings['secondary_label'] ?? '') ?>" /></label>
      <label><?= e(t('home.hero_secondary_link')) ?> <input type="text" name="secondary_href" value="<?= e($settings['secondary_href'] ?? '') ?>" /></label>
    </fieldset>

    <fieldset class="form-grid" data-type-fields="news">
      <legend><?= e(t('home.type_news')) ?></legend>
      <label><?= e(t('field.subtitle')) ?> <input type="text" name="subtitle" value="<?= e($settings['subtitle'] ?? '') ?>" /></label>
      <label><?= e(t('home.news_limit')) ?> <input type="number" name="limit" value="<?= e((string) ($settings['limit'] ?? 3)) ?>" /></label>
      <label><?= e(t('home.news_more_label')) ?> <input type="text" name="more_label" value="<?= e($settings['more_label'] ?? '') ?>" /></label>
      <label><?= e(t('home.news_more_link')) ?> <input type="text" name="more_href" value="<?= e($settings['more_href'] ?? '/news') ?>" /></label>
    </fieldset>

    <fieldset class="form-grid" data-type-fields="discover">
      <legend><?= e(t('home.type_discover')) ?></legend>
      <label><?= e(t('field.subtitle')) ?> <input type="text" name="subtitle" value="<?= e($settings['subtitle'] ?? '') ?>" /></label>
      <label>
        <?= e(t('home.discover_items')) ?>
        <textarea name="discover_items" rows="6"><?= e(trim($discoverLines)) ?></textarea>
      </label>
    </fieldset>

    <fieldset class="form-grid" data-type-fields="html">
      <legend><?= e(t('home.type_html')) ?></legend>
      <div class="editor-field">
        <span class="editor-label"><?= e(t('field.content')) ?></span>
        <textarea name="html" data-quill rows="10"><?= e($settings['html'] ?? '') ?></textarea>
      </div>
    </fieldset>

    <?php foreach ($widgets as $name => $widget): ?>
      <fieldset class="form-grid" data-type-fields="widget:<?= e($name) ?>">
        <legend><?= e($widget['label']) ?></legend>
        <label><?= e(t('field.subtitle')) ?> <input type="text" name="subtitle" value="<?= e($settings['subtitle'] ?? '') ?>" /></label>
        <label class="form-check">
          <input type="checkbox" name="full_width" value="1" <?= !empty($settings['full_width']) ? 'checked' : '' ?> />
          <?= e(t('home.full_width')) ?>
        </label>
        <?php view('admin/partials/plugin-fields', [
            'fields' => $widget['fields'],
            'values' => $type === 'widget:' . $name ? (array) ($settings['options'] ?? []) : [],
            'prefix' => 'options',
        ]); ?>
      </fieldset>
    <?php endforeach; ?>

    <div class="admin-actions">
      <button class="btn" type="submit"><?= e($isEdit ? t('action.save') : t('action.create')) ?></button>
      <a class="btn btn-secondary" href="/admin/home"><?= e(t('action.cancel')) ?></a>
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

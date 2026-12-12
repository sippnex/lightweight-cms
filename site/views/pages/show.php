<div class="content-inner content-inner--prose">
  <header class="content-header">
    <p class="eyebrow"><?= e(t('site.page')) ?></p>
    <h1><?= e($page['title']) ?></h1>
  </header>

  <?php if ($page['template'] === 'calendar'): ?>
    <div
      id="page-calendar"
      data-calendar
      data-calendar-texts="<?= e(calendar_texts()) ?>"
      data-upcoming-limit="20"
    ></div>
  <?php endif; ?>

  <div class="prose">
    <?= $page['body_html'] ?>
  </div>
</div>

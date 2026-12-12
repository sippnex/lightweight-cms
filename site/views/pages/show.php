<div class="content-inner content-inner--prose">
  <header class="content-header">
    <p class="eyebrow"><?= e(t('site.page')) ?></p>
    <h1><?= e($page['title']) ?></h1>
  </header>

  <div class="prose">
    <?= $page['body_html'] ?>
  </div>
</div>

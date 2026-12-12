<article class="content-inner content-inner--prose">
  <header class="content-header">
    <p class="eyebrow"><a href="/news"><?= e(t('site.news')) ?></a></p>
    <h1><?= e($post['title']) ?></h1>
    <time datetime="<?= e(substr((string) $post['published_at'], 0, 10)) ?>"><?= e(format_date($post['published_at'])) ?></time>
  </header>

  <?php if (!empty($post['image_path'])): ?>
    <figure class="featured-figure">
      <img
        class="featured-image"
        src="<?= e($post['image_path']) ?>"
        width="1200"
        height="800"
        alt="<?= e($post['image_alt'] ?? '') ?>"
      />
    </figure>
  <?php endif; ?>

  <div class="prose">
    <?= $post['body_html'] ?>
  </div>
</article>

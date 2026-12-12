<div class="content-inner">
  <header class="list-header">
    <h1><?= e(t('site.news')) ?></h1>
    <p><?= e(t('site.news_intro')) ?></p>
  </header>

  <ul class="posts">
    <?php foreach ($posts as $post): ?>
      <li>
        <article>
          <a href="/post/<?= e($post['slug']) ?>" class="post-teaser-link">
            <?php if (!empty($post['image_path'])): ?>
              <img
                class="post-teaser-image"
                src="<?= e($post['image_path']) ?>"
                width="600"
                height="400"
                alt="<?= e($post['image_alt'] ?? '') ?>"
              />
            <?php endif; ?>
            <div class="post-teaser-body">
              <time datetime="<?= e(substr((string) $post['published_at'], 0, 10)) ?>"><?= e(format_date($post['published_at'])) ?></time>
              <h2><?= e($post['title']) ?></h2>
              <p><?= e($post['teaser']) ?></p>
              <span class="read-more"><?= e(t('site.read_more')) ?></span>
            </div>
          </a>
        </article>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
